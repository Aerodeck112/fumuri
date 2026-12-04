<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\Cart;
use Fumuri\Services\Catalog;
use Fumuri\Services\Orders;
use Fumuri\Services\Pricing;

final class CartController extends Controller
{
    /** Starea cosului in format JSON (pentru sertarul de cos si pagina de cos). */
    public static function payload(?array $summary = null): array
    {
        $summary ??= Cart::summary();
        $fulfillments = Orders::fulfillments();
        $f = in_array('pickup', $fulfillments, true) ? 'pickup' : ($fulfillments[0] ?? 'pickup');
        $quote = Pricing::quote($summary, $f, $summary['coupon']);
        $lines = [];
        foreach ($summary['lines'] as $l) {
            $p = $l['product'];
            $lines[] = [
                'key' => $l['key'],
                'id' => (int)$p['id'],
                'name' => $p['name'],
                'category' => (string)($p['category_name'] ?? ''),
                'url' => url('/produs/' . $p['slug']),
                'image' => $p['image'] ? \Fumuri\Services\Media::bestUrl($p['image'], 480) : null,
                'qty' => $l['qty'],
                'qty_label' => qty_fmt($l['qty']),
                'step' => (float)$p['qty_step'],
                'min' => (float)$p['min_qty'],
                'unit' => Catalog::unitLabel($p),
                'by_weight' => $p['unit_type'] === 'kg',
                'size' => Catalog::sizeLabel($p),
                'options' => array_map(static fn($o) => ['name' => $o['name'], 'price' => $o['price_cents'] ? '+' . money($o['price_cents']) : ''], $l['options']),
                'unit_price' => money($l['unit_cents'] + $l['options_cents']),
                'total' => money($l['total_cents']),
                'total_cents' => $l['total_cents'],
            ];
        }
        return [
            'ok' => true,
            'count' => $summary['count'],
            'count_label' => qty_fmt($summary['count']),
            'lines' => $lines,
            'campaign' => $summary['campaign'] ? ['id' => (int)$summary['campaign']['id'], 'name' => $summary['campaign']['name'], 'url' => url('/' . $summary['campaign']['slug'] . '/')] : null,
            'subtotal' => money($summary['subtotal_cents']),
            'subtotal_cents' => $summary['subtotal_cents'],
            'discounts' => array_map(static fn($d) => ['label' => $d['label'], 'amount' => '−' . money($d['amount'])], $quote['discounts']),
            'total' => money($quote['total_cents']),
            'total_cents' => $quote['total_cents'],
            'fulfillment' => $f,
            'coupon' => $summary['coupon'],
            'coupon_error' => $quote['coupon_error'],
            'errors' => $quote['errors'],
            'removed' => $summary['removed'],
            'checkout_url' => url('/comanda'),
            'cart_url' => url('/cos'),
        ];
    }

    public function state(Request $req): never
    {
        Response::json(self::payload());
    }

    public function add(Request $req): never
    {
        if (!RateLimiter::hit('cart:' . $req->ip(), 120, 60)) {
            Response::json(['ok' => false, 'error' => t('err.too_many')], 429);
        }
        $j = $req->json();
        $pid = (int)($j['product_id'] ?? 0);
        $qty = (float)($j['qty'] ?? 1);
        $options = is_array($j['options'] ?? null) ? array_map('intval', $j['options']) : [];
        $campaign = (int)($j['campaign_id'] ?? 0) ?: null;
        if ($pid <= 0 || $qty <= 0 || $qty > 999) {
            Response::json(['ok' => false, 'error' => t('cart.err.unavailable')], 422);
        }
        $res = Cart::add($pid, $qty, $options, $campaign, !empty($j['replace']));
        if (!$res['ok']) {
            Response::json(['ok' => false, 'error' => $res['error'], 'conflict' => !empty($res['conflict'])], 409);
        }
        $p = Catalog::find($pid);
        Response::json(self::payload() + ['added' => [
            'id' => $pid, 'name' => $p['name'] ?? '', 'category' => $p['category_name'] ?? '',
            'price' => ((int)($p['price_cents'] ?? 0)) / 100, 'qty' => $qty,
        ]]);
    }

    public function update(Request $req): never
    {
        $j = $req->json();
        $res = Cart::setQty((string)($j['key'] ?? ''), (float)($j['qty'] ?? 0));
        $payload = self::payload();
        if (!$res['ok']) {
            $payload['notice'] = $res['error'];
        }
        Response::json($payload);
    }

    public function remove(Request $req): never
    {
        Cart::remove((string)($req->json()['key'] ?? ''));
        Response::json(self::payload());
    }

    public function coupon(Request $req): never
    {
        if (!RateLimiter::hit('coupon:' . $req->ip(), 12, 600)) {
            Response::json(['ok' => false, 'error' => t('err.too_many')], 429);
        }
        $code = mb_substr(trim((string)($req->json()['code'] ?? '')), 0, 40);
        Cart::setCoupon($code !== '' ? $code : null);
        $payload = self::payload();
        if ($code !== '' && $payload['coupon_error']) {
            $err = $payload['coupon_error'];
            Cart::setCoupon(null);
            $payload = self::payload();
            $payload['ok'] = false;
            $payload['error'] = $err;
        }
        Response::json($payload);
    }

    public function page(Request $req): string
    {
        $summary = Cart::summary();
        $inCart = array_map(static fn($l) => (int)$l['product']['id'], $summary['lines']);
        $extras = $summary['lines'] ? array_values(array_filter(Catalog::extras(), static fn($p) => !in_array((int)$p['id'], $inCart, true))) : [];
        return $this->render('public/cart', [
            'summary' => $summary,
            'cart' => self::payload($summary),
            'extras' => array_slice($extras, 0, 12),
            'seo' => ['title' => t('cart.title'), 'path' => '/cos', 'noindex' => true],
        ]);
    }
}
