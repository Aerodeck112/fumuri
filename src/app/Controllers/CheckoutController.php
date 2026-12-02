<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Cart;
use Fumuri\Services\Club;
use Fumuri\Services\OrderException;
use Fumuri\Services\Orders;
use Fumuri\Services\Pricing;
use Fumuri\Services\Slots;
use Fumuri\Services\Stripe;

final class CheckoutController extends Controller
{
    /** Datele comune pentru pagina de comanda si pentru recalcularea prin API. */
    private function context(array $summary, string $fulfillment, string $method, ?string $email = null, bool $useWallet = false): array
    {
        $member = Club::current();
        $useWallet = $useWallet && $member && (int)$member['wallet_cents'] > 0;
        $fulfillments = Orders::fulfillments();
        if (!in_array($fulfillment, $fulfillments, true)) {
            $fulfillment = $fulfillments[0] ?? 'pickup';
        }
        $methods = Orders::paymentMethods($fulfillment);
        if (!in_array($method, $methods, true)) {
            $method = $methods[0] ?? '';
        }
        return [
            'summary' => $summary,
            'fulfillments' => $fulfillments,
            'fulfillment' => $fulfillment,
            'methods' => $methods,
            'method' => $method,
            'days' => Slots::availability($summary, $fulfillment),
            'quote' => Pricing::quote($summary, $fulfillment, $summary['coupon'], $email, $method ?: 'pay_at_pickup', $useWallet ? (int)$member['wallet_cents'] : 0),
            'club' => ['enabled' => Club::enabled(), 'member' => $member, 'use_wallet' => $useWallet],
        ];
    }

    public function show(Request $req): string
    {
        $summary = Cart::summary();
        if (!$summary['lines']) {
            Response::redirect(url('/cos'));
        }
        $old = Session::pullOld();
        $ctx = $this->context($summary, (string)($old['fulfillment'] ?? 'pickup'), (string)($old['payment_method'] ?? ''), $old['email'] ?? null, !empty($old['use_wallet']));
        return $this->render('public/checkout', $ctx + [
            'old' => $old,
            'errors' => Session::get('_errors', []),
            'seo' => ['title' => t('checkout.title'), 'path' => '/comanda', 'noindex' => true],
            'bodyClass' => 'page-checkout',
            'hideCartButton' => true,
        ]) . $this->clearErrors();
    }

    private function clearErrors(): string
    {
        Session::forget('_errors');
        return '';
    }

    /** Recalculeaza intervalele, metodele de plata si totalurile la schimbarea optiunilor. */
    public function quote(Request $req): never
    {
        $summary = Cart::summary();
        if (!$summary['lines']) {
            Response::json(['ok' => false, 'redirect' => url('/cos')], 409);
        }
        $j = $req->json();
        $ctx = $this->context($summary, (string)($j['fulfillment'] ?? 'pickup'), (string)($j['payment_method'] ?? ''), isset($j['email']) ? (string)$j['email'] : null, !empty($j['use_wallet']));
        $ctx['old'] = ['slot_id' => (int)($j['slot_id'] ?? 0)];
        Response::json([
            'ok' => true,
            'fulfillment' => $ctx['fulfillment'],
            'method' => $ctx['method'],
            'slots_html' => View::partial('public/partials/checkout-slots', $ctx),
            'payment_html' => View::partial('public/partials/checkout-payment', $ctx),
            'totals_html' => View::partial('public/partials/checkout-totals', $ctx),
            'submit_label' => $this->submitLabel($ctx),
        ]);
    }

    public static function submitLabelFor(array $ctx): string
    {
        if ((int)$ctx['quote']['wallet_cents'] > 0 && (int)$ctx['quote']['payable_cents'] === 0) {
            return t('club.checkout.submit_wallet');
        }
        if ($ctx['method'] === 'card') {
            return t('checkout.submit_pay', ['amount' => money($ctx['quote']['due_now_cents'])]);
        }
        return t('checkout.submit', ['amount' => money($ctx['quote']['payable_cents'])]);
    }

    private function submitLabel(array $ctx): string
    {
        return self::submitLabelFor($ctx);
    }

    public function place(Request $req): never
    {
        $in = [
            'name' => $req->str('name', 150),
            'email' => $req->str('email', 190),
            'phone' => $req->str('phone', 30),
            'fulfillment' => $req->str('fulfillment', 10, 'pickup'),
            'slot_id' => $req->int('slot_id'),
            'payment_method' => $req->str('payment_method', 20),
            'address' => $req->str('address', 255),
            'city' => $req->str('city', 100),
            'delivery_notes' => $req->str('delivery_notes', 255),
            'notes' => $req->str('notes', 1000),
            'terms' => $req->bool('terms'),
            'marketing' => $req->bool('marketing'),
            'use_wallet' => $req->bool('use_wallet'),
            'club_join' => $req->bool('club_join'),
        ];
        $member = Club::current();
        $in['club_account_id'] = $member ? (int)$member['id'] : 0;
        $in['club_ref'] = (string)Session::get('club_ref', '');
        $fail = static function (array $errors) use ($in): never {
            unset($in['club_account_id'], $in['club_ref']);
            Session::flashInput($in);
            Session::set('_errors', $errors);
            Response::redirect(url('/comanda') . '#formular');
        };
        if (!RateLimiter::hit('order:' . $req->ip(), max(3, Settings::int('orders.rate_per_hour', 20)), 3600)) {
            $fail(['cart' => t('err.too_many')]);
        }
        $summary = Cart::summary();
        if (!$summary['lines']) {
            Response::redirect(url('/cos'));
        }
        if ($summary['removed']) {
            $fail(['cart' => t('checkout.err.cart_changed')]);
        }
        $errors = Orders::validate($in, $summary);
        if ($errors) {
            $fail($errors);
        }
        try {
            $order = Orders::place($in, $summary);
        } catch (OrderException $e) {
            if ($e->field === 'coupon') {
                Cart::setCoupon(null);
            }
            $fail([in_array($e->field, [null, 'club'], true) ? 'cart' : $e->field => $e->getMessage()]);
        }
        Cart::clear();
        Session::set('last_order', $order['token']);
        if ($order['status'] === 'pending_payment') {
            try {
                Response::redirect(Stripe::createCheckoutSession($order));
            } catch (\Throwable $e) {
                App::log('payments', 'Creare sesiune Stripe esuata: ' . $e->getMessage(), ['order' => $order['number']]);
                Session::flash('error', t('pay.err.start'));
            }
        }
        Response::redirect(url('/comanda/' . $order['token']));
    }

    /** Pagina comenzii (confirmare + stare). Accesul se face cu tokenul secret al comenzii. */
    public function order(Request $req): string
    {
        $o = Orders::findByToken((string)$req->params['token']);
        if (!$o) {
            Response::notFound();
        }
        $items = Orders::items((int)$o['id'], true);
        $track = null;
        if (in_array($o['status'], Orders::ACTIVE, true) && !$o['analytics_tracked_at'] && strtotime($o['created_at']) > time() - 86400) {
            // Evenimentul de achizitie se emite o singura data per comanda (ID unic de tranzactie).
            $track = [
                'transaction_id' => $o['number'],
                'value' => (int)$o['total_cents'] / 100,
                'currency' => 'RON',
                'shipping' => (int)$o['delivery_fee_cents'] / 100,
                'coupon' => (string)$o['coupon_code'],
                'items' => array_map(static fn($it) => [
                    'item_id' => (string)$it['product_id'], 'item_name' => $it['name'], 'item_category' => $it['category'],
                    'price' => ((int)$it['unit_price_cents'] + (int)$it['options_cents']) / 100, 'quantity' => (float)$it['qty'],
                ], $items),
            ];
        }
        $canPay = $o['status'] === 'pending_payment' && $o['hold_expires_at'] && strtotime($o['hold_expires_at']) > time() + 60 && Stripe::configured();
        return $this->render('public/order', [
            'o' => $o,
            'items' => $items,
            'track' => $track,
            'canPay' => $canPay,
            'clubPoints' => Club::enabled() && in_array($o['status'], ['new', 'confirmed', 'preparing', 'ready'], true) && Club::accountForOrder($o) ? Club::pointsFor(Club::earnBase($o)) : 0,
            'seo' => ['title' => t('order.title', ['number' => $o['number']]), 'path' => '/comanda/' . $o['token'], 'noindex' => true],
            'hideCartButton' => true,
        ]);
    }

    /** Confirmare ca evenimentul de achizitie a fost trimis (previne raportarea dubla). */
    public function tracked(Request $req): never
    {
        $o = Orders::findByToken((string)$req->params['token']);
        if ($o && !$o['analytics_tracked_at']) {
            App::db()->update('orders', ['analytics_tracked_at' => now()], 'id = ? AND analytics_tracked_at IS NULL', [(int)$o['id']]);
        }
        Response::json(['ok' => true]);
    }

    /** Reia plata pentru o comanda cu plata in asteptare. */
    public function pay(Request $req): never
    {
        $o = Orders::findByToken((string)$req->params['token']);
        if (!$o) {
            Response::notFound();
        }
        $back = url('/comanda/' . $o['token']);
        if ($o['status'] !== 'pending_payment' || !$o['hold_expires_at'] || strtotime($o['hold_expires_at']) < time() + 60) {
            Response::redirect($back);
        }
        try {
            if ($o['stripe_session_id']) {
                $s = Stripe::retrieveSession($o['stripe_session_id']);
                if (($s['payment_status'] ?? '') === 'paid') {
                    Stripe::applyPaidSession($s);
                    Response::redirect($back);
                }
                if (($s['status'] ?? '') === 'open' && !empty($s['url'])) {
                    Response::redirect((string)$s['url']);
                }
                // Sesiunea veche nu mai este valabila: cream una noua.
                $salt = (string)$o['stripe_session_id'];
                $o['stripe_session_id'] = null;
                Response::redirect(Stripe::createCheckoutSession($o, $salt));
            }
            Response::redirect(Stripe::createCheckoutSession($o));
        } catch (\Throwable $e) {
            App::log('payments', 'Reluare plata esuata: ' . $e->getMessage(), ['order' => $o['number']]);
            Session::flash('error', t('pay.err.start'));
            Response::redirect($back);
        }
    }

    /** Intoarcerea de la procesator dupa plata reusita. Confirmarea reala vine din sesiunea verificata la Stripe. */
    public function paySuccess(Request $req): never
    {
        $o = Orders::findByToken((string)$req->get('o', ''));
        if (!$o) {
            Response::notFound();
        }
        $sid = (string)$req->get('session_id', '');
        if ($o['status'] === 'pending_payment' && $sid !== '' && hash_equals((string)$o['stripe_session_id'], $sid)) {
            try {
                $s = Stripe::retrieveSession($sid);
                if (($s['payment_status'] ?? '') === 'paid') {
                    Stripe::applyPaidSession($s);
                }
            } catch (\Throwable $e) {
                App::log('payments', 'Verificare plata la intoarcere esuata: ' . $e->getMessage(), ['order' => $o['number']]);
            }
        }
        Response::redirect(url('/comanda/' . $o['token']));
    }

    public function payCancelled(Request $req): never
    {
        $o = Orders::findByToken((string)$req->get('o', ''));
        if (!$o) {
            Response::notFound();
        }
        if ($o['status'] === 'pending_payment') {
            Session::flash('warning', t('pay.cancelled'));
        }
        Response::redirect(url('/comanda/' . $o['token']));
    }
}
