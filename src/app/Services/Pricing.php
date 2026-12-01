<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Settings;

/**
 * Calculul totalurilor: promotii automate (ex. reducere la ridicare personala),
 * cupoane, reguli de cumul, comanda minima, taxa de livrare, avans.
 */
final class Pricing
{
    /**
     * @param array $summary rezultatul Cart::summary()
     * @return array totaluri + lista reducerilor aplicate + erori (comanda minima, cupon invalid)
     */
    public static function quote(array $summary, string $fulfillment = 'pickup', ?string $couponCode = null, ?string $email = null, string $paymentMethod = 'pay_at_pickup', int $walletAvailable = 0): array
    {
        $subtotal = (int)$summary['subtotal_cents'];
        $campaignId = $summary['campaign_id'] ?? null;
        $now = now();
        $candidates = [];
        $couponError = null;
        $coupon = null;

        // --- promotii automate
        $promos = App::db()->all(
            'SELECT * FROM promotions WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at >= ?) ORDER BY sort, id',
            [$now, $now]
        );
        foreach ($promos as $pr) {
            if ($pr['applies_to'] !== 'all' && $pr['applies_to'] !== $fulfillment) {
                continue;
            }
            if ($pr['campaign_id'] && (int)$pr['campaign_id'] !== (int)$campaignId) {
                continue;
            }
            if ($subtotal < (int)$pr['min_order_cents']) {
                continue;
            }
            $candidates[] = [
                'kind' => 'promotion', 'id' => (int)$pr['id'], 'code' => $pr['code'], 'label' => $pr['name'],
                'type' => $pr['type'], 'value' => (int)$pr['value'], 'max' => $pr['max_discount_cents'] !== null ? (int)$pr['max_discount_cents'] : null,
                'stackable' => (int)$pr['stackable'] === 1, 'excl_products' => [], 'excl_categories' => [],
            ];
        }

        // --- cupon
        if ($couponCode) {
            [$coupon, $couponError] = self::validateCoupon($couponCode, $subtotal, $fulfillment, $campaignId, $email);
            if ($coupon) {
                $candidates[] = [
                    'kind' => 'coupon', 'id' => (int)$coupon['id'], 'code' => $coupon['code'], 'label' => t('checkout.coupon') . ' ' . $coupon['code'],
                    'type' => $coupon['type'], 'value' => (int)$coupon['value'], 'max' => $coupon['max_discount_cents'] !== null ? (int)$coupon['max_discount_cents'] : null,
                    'stackable' => (int)$coupon['stackable'] === 1,
                    'excl_products' => self::idList($coupon['excluded_product_ids']),
                    'excl_categories' => self::idList($coupon['excluded_category_ids']),
                ];
            }
        }

        // --- reguli de cumul
        $applied = self::resolve($candidates, $summary['lines']);
        $discount = array_sum(array_column($applied, 'amount'));
        $afterDiscount = max(0, $subtotal - $discount);

        // --- livrare
        $deliveryFee = 0;
        if ($fulfillment === 'delivery') {
            $fee = Settings::int('delivery.fee_cents', 0);
            $freeOver = Settings::int('delivery.free_over_cents', 0);
            $deliveryFee = ($freeOver > 0 && $afterDiscount >= $freeOver) ? 0 : $fee;
        }
        $total = $afterDiscount + $deliveryFee;

        // --- comanda minima
        $errors = [];
        $min = max(Settings::int('orders.min_order_cents', 0), (int)($summary['campaign']['min_order_cents'] ?? 0));
        if ($fulfillment === 'delivery') {
            $min = max($min, Settings::int('delivery.min_order_cents', 0));
        }
        if ($min > 0 && $subtotal < $min) {
            $errors[] = t('checkout.err.min_order', ['amount' => money($min)]);
        }

        // --- portofel FUMURI Club (se scade din suma de plata, nu din total)
        $wallet = max(0, min($walletAvailable, $total));
        if ($paymentMethod === 'card' && $wallet > 0 && $total - $wallet > 0 && $total - $wallet < 200) {
            // Stripe nu accepta sume sub 2 lei: lasam cel putin 2 lei pentru card.
            $wallet = max(0, $total - 200);
        }
        $payable = $total - $wallet;

        // --- suma de plata acum (integral / avans)
        $dueNow = 0;
        $mode = 'full';
        if ($paymentMethod === 'card') {
            $mode = Settings::get('pay.mode', 'full') === 'deposit' ? 'deposit' : 'full';
            $pct = min(100, max(1, Settings::int('pay.deposit_percent', 30)));
            $dueNow = $mode === 'deposit' ? (int)ceil($payable * $pct / 100) : $payable;
            // Stripe nu accepta sume sub 2 lei.
            if ($dueNow > 0 && $dueNow < 200) {
                $dueNow = min($payable, 200);
            }
        }

        return [
            'subtotal_cents' => $subtotal,
            'discounts' => $applied,
            'discount_cents' => $discount,
            'delivery_fee_cents' => $deliveryFee,
            'total_cents' => $total,
            'due_now_cents' => $dueNow,
            'due_later_cents' => $payable - $dueNow,
            'wallet_cents' => $wallet,
            'payable_cents' => $payable,
            'payment_mode' => $mode,
            'coupon' => $coupon,
            'coupon_error' => $couponError,
            'errors' => $errors,
            'min_order_cents' => $min,
        ];
    }

    private static function idList(?string $json): array
    {
        $a = json_decode((string)$json, true);
        return is_array($a) ? array_map('intval', $a) : [];
    }

    /** Linia este eligibila pentru reducerea data (nu este exclusa din promotii / din cupon). */
    private static function eligible(array $line, array $cand): bool
    {
        return $line['promo_eligible']
            && !in_array((int)$line['product']['id'], $cand['excl_products'], true)
            && !in_array((int)$line['product']['category_id'], $cand['excl_categories'], true);
    }

    /**
     * Baza de calcul a unei reduceri: suma ramasa pe liniile eligibile.
     * @param array<int,int> $remaining suma ramasa (bani) pe fiecare linie, dupa reducerile deja aplicate
     */
    private static function base(array $lines, array $cand, array $remaining): int
    {
        $sum = 0;
        foreach ($lines as $i => $l) {
            if (self::eligible($l, $cand)) {
                $sum += $remaining[$i];
            }
        }
        return $sum;
    }

    private static function amount(array $cand, int $base): int
    {
        if ($base <= 0) {
            return 0;
        }
        $a = $cand['type'] === 'percent' ? (int)round($base * min(100, $cand['value']) / 100) : (int)$cand['value'];
        if ($cand['max'] !== null) {
            $a = min($a, $cand['max']);
        }
        return max(0, min($a, $base));
    }

    /** Repartizeaza o reducere pe liniile eligibile, proportional cu suma ramasa pe fiecare. */
    private static function allocate(array $lines, array $cand, array $remaining, int $amount): array
    {
        $base = self::base($lines, $cand, $remaining);
        if ($base <= 0 || $amount <= 0) {
            return $remaining;
        }
        $left = $amount;
        $last = null;
        foreach ($lines as $i => $l) {
            if (!self::eligible($l, $cand) || $remaining[$i] <= 0) {
                continue;
            }
            $part = min($remaining[$i], (int)floor($amount * $remaining[$i] / $base));
            $remaining[$i] -= $part;
            $left -= $part;
            $last = $i;
        }
        // restul din rotunjiri se scade de pe liniile eligibile care mai au sold
        foreach ($lines as $i => $l) {
            if ($left <= 0) {
                break;
            }
            if (self::eligible($l, $cand) && $remaining[$i] > 0) {
                $take = min($left, $remaining[$i]);
                $remaining[$i] -= $take;
                $left -= $take;
            }
        }
        return $remaining;
    }

    /**
     * Aplica regulile de cumul:
     *  - setarea "promo.stacking" = best  -> se aplica doar cea mai mare reducere;
     *  - setarea = stack -> reducerile "cumulabile" se aduna: fiecare se calculeaza pe suma ramasa
     *    dupa reducerile anterioare (promotiile automate intai, apoi cuponul);
     *    o reducere necumulabila se aplica singura, doar daca este mai avantajoasa pentru client.
     */
    private static function resolve(array $candidates, array $lines): array
    {
        if (!$candidates) {
            return [];
        }
        $full = array_map(static fn($l) => (int)$l['total_cents'], $lines);
        $single = [];
        foreach ($candidates as $c) {
            $amt = self::amount($c, self::base($lines, $c, $full));
            if ($amt > 0) {
                $single[] = $c + ['amount' => $amt];
            }
        }
        if (!$single) {
            return [];
        }
        usort($single, static fn($a, $b) => $b['amount'] <=> $a['amount']);
        $best = [$single[0]];
        if (Settings::get('promo.stacking', 'stack') === 'best') {
            return self::strip($best);
        }
        $stack = [];
        $remaining = $full;
        $total = 0;
        foreach ($candidates as $c) {
            if (!$c['stackable']) {
                continue;
            }
            $amt = self::amount($c, self::base($lines, $c, $remaining));
            if ($amt > 0) {
                $remaining = self::allocate($lines, $c, $remaining, $amt);
                $stack[] = $c + ['amount' => $amt];
                $total += $amt;
            }
        }
        $bestNonStack = null;
        foreach ($single as $s) {
            if (!$s['stackable']) {
                $bestNonStack = $s;
                break;
            }
        }
        if ($bestNonStack && $bestNonStack['amount'] > $total) {
            return self::strip([$bestNonStack]);
        }
        return self::strip($stack ?: $best);
    }

    private static function strip(array $list): array
    {
        return array_map(static fn($d) => [
            'kind' => $d['kind'], 'id' => $d['id'], 'code' => $d['code'], 'label' => $d['label'],
            'type' => $d['type'], 'value' => $d['value'], 'amount' => $d['amount'],
        ], $list);
    }

    /** @return array{0:?array,1:?string} [cupon, eroare] */
    public static function validateCoupon(string $code, int $subtotal, string $fulfillment, ?int $campaignId, ?string $email = null, bool $forUpdate = false): array
    {
        $code = mb_strtoupper(trim($code));
        if ($code === '' || mb_strlen($code) > 40) {
            return [null, t('coupon.err.invalid')];
        }
        $c = App::db()->one('SELECT * FROM coupons WHERE code = ?' . ($forUpdate ? ' FOR UPDATE' : ''), [$code]);
        $now = now();
        if (!$c || !(int)$c['is_active']) {
            return [null, t('coupon.err.invalid')];
        }
        if (($c['starts_at'] && $c['starts_at'] > $now) || ($c['ends_at'] && $c['ends_at'] < $now)) {
            return [null, t('coupon.err.expired')];
        }
        if ($c['usage_limit'] !== null && (int)$c['used_count'] >= (int)$c['usage_limit']) {
            return [null, t('coupon.err.used_up')];
        }
        if ($c['applies_to'] !== 'all' && $c['applies_to'] !== $fulfillment) {
            return [null, t('coupon.err.fulfillment_' . $c['applies_to'])];
        }
        if ($c['campaign_id'] && (int)$c['campaign_id'] !== (int)$campaignId) {
            return [null, t('coupon.err.campaign')];
        }
        if ($subtotal < (int)$c['min_order_cents']) {
            return [null, t('coupon.err.min_order', ['amount' => money((int)$c['min_order_cents'])])];
        }
        if ($email && $c['usage_per_customer'] !== null) {
            $used = (int)App::db()->val(
                "SELECT COUNT(*) FROM coupon_redemptions r JOIN orders o ON o.id = r.order_id
                 WHERE r.coupon_id = ? AND r.customer_email = ? AND o.status NOT IN ('cancelled','expired')",
                [(int)$c['id'], mb_strtolower($email)]
            );
            if ($used >= (int)$c['usage_per_customer']) {
                return [null, t('coupon.err.customer_limit')];
            }
        }
        return [$c, null];
    }
}
