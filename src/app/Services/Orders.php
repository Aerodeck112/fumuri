<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;

/**
 * Comenzi si precomenzi: plasare (tranzactional, cu blocarea capacitatii si a stocului),
 * confirmarea platilor (idempotent), expirarea rezervarilor neplatite, schimbari de status.
 *
 * Ordinea de blocare a randurilor este mereu: comanda -> zi -> interval -> produse -> stoc campanie -> cupon -> cont FUMURI Club.
 */
final class Orders
{
    public const STATUSES = [
        'pending_payment' => 'Plată în așteptare',
        'new' => 'Nouă',
        'confirmed' => 'Confirmată',
        'preparing' => 'În pregătire',
        'ready' => 'Gata',
        'completed' => 'Finalizată',
        'cancelled' => 'Anulată',
        'expired' => 'Expirată',
    ];
    public const PAYMENT_STATUSES = [
        'unpaid' => 'Neachitată',
        'deposit_paid' => 'Avans achitat',
        'paid' => 'Achitată',
        'refunded' => 'Rambursată',
    ];
    public const METHODS = [
        'card' => 'Card online',
        'pay_at_pickup' => 'Plată la ridicare',
        'cod' => 'Ramburs la livrare',
    ];
    public const TRANSITIONS = [
        'pending_payment' => ['new', 'cancelled'],
        'new' => ['confirmed', 'preparing', 'ready', 'completed', 'cancelled'],
        'confirmed' => ['preparing', 'ready', 'completed', 'cancelled'],
        'preparing' => ['ready', 'completed', 'cancelled'],
        'ready' => ['preparing', 'completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
        'expired' => [],
    ];
    /** Statusuri care reprezinta comenzi reale de pregatit. */
    public const ACTIVE = ['new', 'confirmed', 'preparing', 'ready', 'completed'];

    public static function fulfillments(): array
    {
        $out = [];
        if (Settings::bool('pickup.enabled', true)) {
            $out[] = 'pickup';
        }
        if (Settings::bool('delivery.enabled', false)) {
            $out[] = 'delivery';
        }
        return $out;
    }

    /** Metodele de plata disponibile pentru modul de predare ales. */
    public static function paymentMethods(string $fulfillment): array
    {
        $out = [];
        if (Settings::bool('pay.card.enabled', false) && Stripe::configured()) {
            $out[] = 'card';
        }
        if ($fulfillment === 'pickup' && Settings::bool('pay.pickup.enabled', true)) {
            $out[] = 'pay_at_pickup';
        }
        if ($fulfillment === 'delivery' && Settings::bool('pay.cod.enabled', false)) {
            $out[] = 'cod';
        }
        return $out;
    }

    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[^\d+]/', '', $phone) ?? '';
        if (str_starts_with($p, '00')) {
            $p = '+' . substr($p, 2);
        }
        if (preg_match('/^0[237]\d{8}$/', $p)) {
            $p = '+4' . $p;
        }
        return $p;
    }

    /** Valideaza datele clientului. @return array<string,string> erori pe camp */
    public static function validate(array &$in, array $summary): array
    {
        $err = [];
        $in['name'] = trim((string)preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
        if (mb_strlen($in['name']) < 3 || mb_strlen($in['name']) > 150 || !preg_match('/^[\p{L}][\p{L}\s.\'-]+$/u', $in['name'])) {
            $err['name'] = t('checkout.err.name');
        }
        $in['email'] = mb_strtolower(trim((string)($in['email'] ?? '')));
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['email']) > 190) {
            $err['email'] = t('checkout.err.email');
        }
        $in['phone'] = self::normalizePhone((string)($in['phone'] ?? ''));
        if (!preg_match('/^\+?\d{9,15}$/', $in['phone'])) {
            $err['phone'] = t('checkout.err.phone');
        }
        $in['fulfillment'] = (string)($in['fulfillment'] ?? 'pickup');
        if (!in_array($in['fulfillment'], self::fulfillments(), true)) {
            $err['fulfillment'] = t('checkout.err.fulfillment');
        }
        if ($in['fulfillment'] === 'delivery') {
            $in['address'] = trim((string)($in['address'] ?? ''));
            $in['city'] = trim((string)($in['city'] ?? ''));
            if (mb_strlen($in['address']) < 6) {
                $err['address'] = t('checkout.err.address');
            }
            if (mb_strlen($in['city']) < 2) {
                $err['city'] = t('checkout.err.city');
            }
        }
        if (!in_array((string)($in['payment_method'] ?? ''), self::paymentMethods($in['fulfillment']), true)) {
            $err['payment_method'] = t('checkout.err.payment');
        }
        if ((int)($in['slot_id'] ?? 0) <= 0) {
            $err['slot'] = t('checkout.err.slot_required');
        }
        if (empty($in['terms'])) {
            $err['terms'] = t('checkout.err.terms');
        }
        if (!$summary['lines']) {
            $err['cart'] = t('cart.empty');
        }
        $in['notes'] = mb_substr(trim((string)($in['notes'] ?? '')), 0, 1000);
        return $err;
    }

    /**
     * Plaseaza comanda pe baza cosului curent.
     * @throws OrderException la indisponibilitate (interval plin, stoc epuizat, cupon invalid...)
     */
    public static function place(array $in, array $summary): array
    {
        $db = App::db();
        $fulfillment = $in['fulfillment'];
        $method = $in['payment_method'];
        // Portofelul FUMURI Club: doar pentru membrul autentificat care a bifat folosirea lui.
        $clubId = (int)($in['club_account_id'] ?? 0);
        $walletAvailable = 0;
        if ($clubId > 0 && !empty($in['use_wallet']) && Club::enabled()) {
            $walletAvailable = max(0, (int)$db->val('SELECT wallet_cents FROM loyalty_accounts WHERE id = ?', [$clubId]));
        }
        $quote = Pricing::quote($summary, $fulfillment, $summary['coupon'], $in['email'], $method, $walletAvailable);
        if ($quote['errors']) {
            throw new OrderException($quote['errors'][0], 'cart');
        }
        if ($summary['coupon'] && $quote['coupon_error']) {
            throw new OrderException($quote['coupon_error'], 'coupon');
        }
        if ($quote['total_cents'] <= 0) {
            throw new OrderException(t('cart.empty'), 'cart');
        }
        $wallet = (int)$quote['wallet_cents'];
        // Plata cu cardul asteapta confirmarea doar daca ramane ceva de platit cu cardul.
        $isCard = $method === 'card' && (int)$quote['due_now_cents'] > 0;
        $holdMinutes = max(31, Settings::int('orders.hold_minutes', 20) + 11);
        $allowedDays = Slots::candidateDays($summary);
        $lead = Slots::leadHours($summary);
        $units = (float)$summary['units'];
        $campaignId = $summary['campaign_id'];
        $now = now();

        $orderId = $db->tx(static function (Db $db) use ($in, $summary, $quote, $fulfillment, $method, $isCard, $holdMinutes, $allowedDays, $lead, $units, $campaignId, $now, $wallet, $clubId): int {
            // 1) capacitate pe zi / interval
            $slot = Slots::reserve($db, (int)$in['slot_id'], $units, $fulfillment, $allowedDays, $lead);

            // 2) stoc (produsele se blocheaza in ordinea ID-ului)
            $need = [];
            foreach ($summary['lines'] as $l) {
                $pid = (int)$l['product']['id'];
                $need[$pid] = ($need[$pid] ?? 0) + $l['qty'];
            }
            ksort($need);
            foreach ($need as $pid => $qty) {
                $p = $db->one('SELECT id, name, price_cents, is_active, is_orderable, stock_mode, stock_qty FROM products WHERE id = ? FOR UPDATE', [$pid]);
                if (!$p || !(int)$p['is_active'] || !(int)$p['is_orderable']) {
                    throw new OrderException(t('cart.err.unavailable'), 'cart');
                }
                foreach ($summary['lines'] as $l) {
                    if ((int)$l['product']['id'] === $pid && (int)$l['unit_cents'] !== (int)$p['price_cents']) {
                        throw new OrderException(t('checkout.err.price_changed'), 'cart');
                    }
                }
                if ($p['stock_mode'] === 'tracked') {
                    if ((float)$p['stock_qty'] + 0.0005 < $qty) {
                        throw new OrderException(t('cart.err.sold_out', ['name' => $p['name']]), 'cart');
                    }
                    $db->run('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?', [$qty, $pid]);
                }
            }
            if ($campaignId) {
                foreach ($need as $pid => $qty) {
                    $cp = $db->one('SELECT stock_limit, stock_sold FROM campaign_products WHERE campaign_id = ? AND product_id = ? FOR UPDATE', [$campaignId, $pid]);
                    if (!$cp) {
                        continue;
                    }
                    if ($cp['stock_limit'] !== null && (float)$cp['stock_sold'] + $qty > (float)$cp['stock_limit'] + 0.0005) {
                        $name = (string)$db->val('SELECT name FROM products WHERE id = ?', [$pid]);
                        throw new OrderException(t('cart.err.sold_out', ['name' => $name]), 'cart');
                    }
                    $db->run('UPDATE campaign_products SET stock_sold = stock_sold + ? WHERE campaign_id = ? AND product_id = ?', [$qty, $campaignId, $pid]);
                }
            }

            // 3) cupon (reverificat sub blocare - limita de utilizari)
            $couponId = null;
            $couponCode = null;
            $couponAmount = 0;
            foreach ($quote['discounts'] as $d) {
                if ($d['kind'] === 'coupon') {
                    [$c, $cerr] = Pricing::validateCoupon($d['code'], (int)$summary['subtotal_cents'], $fulfillment, $campaignId, $in['email'], true);
                    if (!$c) {
                        throw new OrderException((string)$cerr, 'coupon');
                    }
                    $couponId = (int)$c['id'];
                    $couponCode = $c['code'];
                    $couponAmount = (int)$d['amount'];
                    $db->run('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$couponId]);
                }
            }

            // 4) comanda
            $id = $db->insert('orders', [
                'number' => 'TMP' . random_token(8),
                'token' => random_token(20),
                'status' => $isCard ? 'pending_payment' : 'new',
                'payment_status' => $wallet <= 0 ? 'unpaid' : ($wallet >= (int)$quote['total_cents'] ? 'paid' : 'deposit_paid'),
                'paid_cents' => $wallet,
                'wallet_cents' => $wallet,
                'club_account_id' => $clubId > 0 ? $clubId : null,
                'paid_at' => $wallet >= (int)$quote['total_cents'] ? $now : null,
                'payment_method' => $method,
                'payment_mode' => $quote['payment_mode'],
                'fulfillment' => $fulfillment,
                'slot_id' => (int)$slot['id'],
                'pickup_day' => $slot['day'],
                'slot_start' => $slot['start_time'],
                'slot_end' => $slot['end_time'],
                'customer_name' => $in['name'],
                'customer_email' => $in['email'],
                'customer_phone' => $in['phone'],
                'delivery_address' => $fulfillment === 'delivery' ? mb_substr((string)$in['address'], 0, 255) : null,
                'delivery_city' => $fulfillment === 'delivery' ? mb_substr((string)$in['city'], 0, 100) : null,
                'delivery_notes' => $fulfillment === 'delivery' ? mb_substr((string)($in['delivery_notes'] ?? ''), 0, 255) : null,
                'notes' => $in['notes'] !== '' ? $in['notes'] : null,
                'subtotal_cents' => (int)$quote['subtotal_cents'],
                'discount_cents' => (int)$quote['discount_cents'],
                'delivery_fee_cents' => (int)$quote['delivery_fee_cents'],
                'total_cents' => (int)$quote['total_cents'],
                'due_now_cents' => (int)$quote['due_now_cents'],
                'discounts' => $quote['discounts'] ? json_encode($quote['discounts'], JSON_UNESCAPED_UNICODE) : null,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'capacity_units' => $units,
                'holds_capacity' => 1,
                'hold_expires_at' => $isCard ? date('Y-m-d H:i:s', time() + $holdMinutes * 60) : null,
                'campaign_id' => $campaignId,
                'locale' => I18n::locale(),
                'terms_accepted_at' => $now,
                'marketing_opt_in' => !empty($in['marketing']) ? 1 : 0,
                'created_at' => $now,
            ]);
            $number = sprintf('%s%s-%05d', preg_replace('/[^A-Z0-9]/', '', strtoupper((string)Settings::get('orders.number_prefix', 'FM'))) ?: 'FM', date('y'), $id);
            $db->update('orders', ['number' => $number], 'id = ?', [$id]);
            // Bucataria lucreaza in romana: comanda pastreaza denumirile romanesti, in orice limba ar fi fost plasata.
            // Clientul le vede traduse la afisare (Orders::items cu $localize).
            $ro = self::romanianNames($db, $summary['lines']);
            foreach ($summary['lines'] as $l) {
                $p = $l['product'];
                $rp = $ro['products'][(int)$p['id']] ?? null;
                $opts = array_map(static fn(array $o) => ['name' => $ro['options'][(int)$o['id']]['name'] ?? $o['name'], 'group' => $ro['options'][(int)$o['id']]['group'] ?? ($o['group'] ?? '')] + $o, $l['options']);
                $db->insert('order_items', [
                    'order_id' => $id,
                    'product_id' => (int)$p['id'],
                    'campaign_id' => $campaignId,
                    'name' => $rp['name'] ?? $p['name'],
                    'sku' => $p['sku'],
                    'unit_type' => $p['unit_type'],
                    'unit_label' => $rp ? (($rp['unit_label'] ?? '') !== '' ? (string)$rp['unit_label'] : (Catalog::UNITS[$rp['unit_type']][0] ?? 'buc.')) : Catalog::unitLabel($p),
                    'weight_grams' => $p['weight_grams'],
                    'qty' => $l['qty'],
                    'unit_price_cents' => (int)$l['unit_cents'],
                    'options' => json_encode(['category' => $rp['category_name'] ?? $p['category_name'], 'category_id' => (int)($rp['category_id'] ?? 0), 'items' => $opts], JSON_UNESCAPED_UNICODE),
                    'options_cents' => (int)$l['options_cents'],
                    'line_total_cents' => (int)$l['total_cents'],
                    'capacity_units' => $l['units'],
                ]);
            }
            if ($couponId) {
                $db->insert('coupon_redemptions', ['coupon_id' => $couponId, 'order_id' => $id, 'customer_email' => $in['email'], 'amount_cents' => $couponAmount, 'created_at' => $now]);
            }
            // 5) portofel FUMURI Club (contul se blocheaza ultimul; soldul se verifica din nou)
            if ($wallet > 0) {
                Club::spendWallet($db, $clubId, $wallet, $id, $number);
            }
            $db->insert('order_history', ['order_id' => $id, 'from_status' => null, 'to_status' => $isCard ? 'pending_payment' : 'new', 'note' => 'Comandă plasată pe site' . ($wallet > 0 ? ' (' . money($wallet) . ' din portofelul FUMURI Club)' : ''), 'created_at' => $now]);
            return $id;
        });

        $order = self::find($orderId);
        Customers::sync($order);
        if (!empty($in['club_join']) && Club::enabled()) {
            try {
                Club::join($order['customer_email'], $order['customer_name'], $order['customer_phone'], $in['club_ref'] ?? null);
            } catch (\Throwable $e) {
                App::log('error', 'Club::join la comanda: ' . $e->getMessage());
            }
        }
        if (!$isCard) {
            Notifications::orderPlaced($order);
        }
        return $order;
    }

    public static function find(int $id): ?array
    {
        return App::db()->one('SELECT * FROM orders WHERE id = ?', [$id]);
    }

    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
            return null;
        }
        return App::db()->one('SELECT * FROM orders WHERE token = ?', [$token]);
    }

    /**
     * Produsele unei comenzi. In baza de date denumirile sunt in romana (pentru bucatarie);
     * cu $localize sunt traduse in limba curenta, pentru pagina si emailurile clientului.
     */
    public static function items(int $orderId, bool $localize = false): array
    {
        $rows = App::db()->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
        $localize = $localize && I18n::locale() !== I18n::DEFAULT;
        foreach ($rows as &$r) {
            $o = json_decode((string)$r['options'], true) ?: [];
            $r['category'] = (string)($o['category'] ?? '');
            $r['option_items'] = $o['items'] ?? [];
            if ($localize) {
                if ($r['product_id']) {
                    $r['name'] = I18n::content('product', (int)$r['product_id'], 'name', $r['name']);
                }
                if (!empty($o['category_id'])) {
                    $r['category'] = I18n::content('category', (int)$o['category_id'], 'name', $r['category']);
                }
                foreach ($r['option_items'] as &$op) {
                    if (!empty($op['id'])) {
                        $op['name'] = I18n::content('option', (int)$op['id'], 'name', (string)$op['name']);
                    }
                }
                unset($op);
            }
        }
        return $rows;
    }

    /** Denumirile in romana ale produselor, categoriilor si optiunilor din cos. */
    private static function romanianNames(Db $db, array $lines): array
    {
        $pids = $oids = [];
        foreach ($lines as $l) {
            $pids[] = (int)$l['product']['id'];
            foreach ($l['options'] as $o) {
                $oids[] = (int)($o['id'] ?? 0);
            }
        }
        $out = ['products' => [], 'options' => []];
        if (I18n::locale() === I18n::DEFAULT) {
            return $out;
        }
        if ($pids) {
            foreach ($db->all('SELECT p.id, p.name, p.unit_type, p.unit_label, c.id AS category_id, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.id IN (' . implode(',', array_fill(0, count($pids), '?')) . ')', $pids) as $r) {
                $out['products'][(int)$r['id']] = $r;
            }
        }
        $oids = array_values(array_filter(array_unique($oids)));
        if ($oids) {
            foreach ($db->all('SELECT o.id, o.name, g.name AS `group` FROM options o JOIN option_groups g ON g.id = o.group_id
                WHERE o.id IN (' . implode(',', array_fill(0, count($oids), '?')) . ')', $oids) as $r) {
                $out['options'][(int)$r['id']] = $r;
            }
        }
        return $out;
    }

    public static function history(int $orderId): array
    {
        return App::db()->all('SELECT h.*, a.name AS admin_name FROM order_history h LEFT JOIN admins a ON a.id = h.admin_id WHERE h.order_id = ? ORDER BY h.id', [$orderId]);
    }

    public static function payments(int $orderId): array
    {
        return App::db()->all('SELECT p.*, a.name AS admin_name FROM payments p LEFT JOIN admins a ON a.id = p.admin_id WHERE p.order_id = ? ORDER BY p.id', [$orderId]);
    }

    /** Elibereaza capacitatea, stocul si cuponul unei comenzi. Se apeleaza in tranzactie, cu randul comenzii blocat. */
    private static function release(Db $db, array $o): void
    {
        if ((int)$o['holds_capacity'] !== 1) {
            return;
        }
        Slots::release($db, $o['slot_id'] ? (int)$o['slot_id'] : null, $o['pickup_day'], (float)$o['capacity_units']);
        $items = $db->all('SELECT product_id, campaign_id, SUM(qty) AS qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL GROUP BY product_id, campaign_id ORDER BY product_id', [(int)$o['id']]);
        foreach ($items as $it) {
            $db->run("UPDATE products SET stock_qty = stock_qty + ? WHERE id = ? AND stock_mode = 'tracked'", [(float)$it['qty'], (int)$it['product_id']]);
        }
        foreach ($items as $it) {
            if ($it['campaign_id']) {
                $db->run('UPDATE campaign_products SET stock_sold = GREATEST(0, stock_sold - ?) WHERE campaign_id = ? AND product_id = ?', [(float)$it['qty'], (int)$it['campaign_id'], (int)$it['product_id']]);
            }
        }
        if ($o['coupon_id']) {
            $db->run('UPDATE coupons SET used_count = GREATEST(0, CAST(used_count AS SIGNED) - 1) WHERE id = ?', [(int)$o['coupon_id']]);
        }
        $db->update('orders', ['holds_capacity' => 0], 'id = ?', [(int)$o['id']]);
    }

    /** Reincearca rezervarea capacitatii pentru o comanda deja eliberata (plata sosita tarziu). */
    private static function reacquire(Db $db, array $o): bool
    {
        try {
            if ($o['slot_id']) {
                Slots::reserve($db, (int)$o['slot_id'], (float)$o['capacity_units'], $o['fulfillment'], [$o['pickup_day']], 0);
            }
        } catch (OrderException) {
            return false;
        }
        $items = $db->all('SELECT product_id, campaign_id, SUM(qty) AS qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL GROUP BY product_id, campaign_id ORDER BY product_id', [(int)$o['id']]);
        foreach ($items as $it) {
            $db->run("UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ? AND stock_mode = 'tracked'", [(float)$it['qty'], (int)$it['product_id']]);
            if ($it['campaign_id']) {
                $db->run('UPDATE campaign_products SET stock_sold = stock_sold + ? WHERE campaign_id = ? AND product_id = ?', [(float)$it['qty'], (int)$it['campaign_id'], (int)$it['product_id']]);
            }
        }
        if ($o['coupon_id']) {
            $db->run('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [(int)$o['coupon_id']]);
        }
        $db->update('orders', ['holds_capacity' => 1], 'id = ?', [(int)$o['id']]);
        return true;
    }

    /**
     * Inregistreaza o plata confirmata. Idempotent: aceeasi referinta de plata nu se proceseaza de doua ori.
     * @return array{order:?array,duplicate:bool}
     */
    public static function markPaid(int $orderId, int $amountCents, string $provider, string $ref, bool $livemode = false, ?string $note = null, ?int $adminId = null): array
    {
        $db = App::db();
        $res = $db->tx(static function (Db $db) use ($orderId, $amountCents, $provider, $ref, $livemode, $note, $adminId): array {
            $o = $db->one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$o) {
                return ['order' => null, 'duplicate' => false, 'first' => false];
            }
            if ($db->val("SELECT 1 FROM payments WHERE provider = ? AND provider_ref = ? AND kind = 'charge'", [$provider, $ref])) {
                return ['order' => $o, 'duplicate' => true, 'first' => false];
            }
            $now = now();
            $db->insert('payments', [
                'order_id' => $orderId, 'provider' => $provider, 'provider_ref' => $ref, 'kind' => 'charge',
                'amount_cents' => $amountCents, 'status' => 'succeeded', 'livemode' => $livemode ? 1 : 0,
                'note' => $note, 'admin_id' => $adminId, 'created_at' => $now,
            ]);
            $paid = (int)$o['paid_cents'] + $amountCents;
            $upd = [
                'paid_cents' => $paid,
                'payment_status' => $paid >= (int)$o['total_cents'] ? 'paid' : 'deposit_paid',
                'paid_at' => $o['paid_at'] ?: $now,
                'hold_expires_at' => null,
                'updated_at' => $now,
            ];
            $first = false;
            if (in_array($o['status'], ['pending_payment', 'expired'], true) || ($o['status'] === 'cancelled' && $provider === 'stripe')) {
                $first = true;
                $msg = 'Plată confirmată (' . $provider . ')';
                if ((int)$o['holds_capacity'] !== 1) {
                    if (self::reacquire($db, $o)) {
                        $msg .= '. Rezervarea expirase și a fost refăcută.';
                    } else {
                        $msg .= '. ATENȚIE: plata a sosit după expirarea rezervării, iar intervalul este între timp ocupat. Contactați clientul.';
                        $upd['internal_notes'] = trim((string)$o['internal_notes'] . "\n[" . $now . '] Plată primită după expirarea rezervării – intervalul era deja ocupat.');
                    }
                }
                // Comanda fusese platita partial din portofel, iar suma a fost returnata la expirare / anulare.
                $walletBack = (int)$db->val("SELECT COALESCE(-SUM(amount_cents),0) FROM payments WHERE order_id = ? AND provider = 'wallet' AND kind = 'refund'", [$orderId]);
                if ($walletBack > 0 && (int)$o['wallet_cents'] === 0 && $paid < (int)$o['total_cents']) {
                    $rest = (int)$o['total_cents'] - $paid;
                    $msg .= '. ATENȚIE: suma de ' . money($walletBack) . ' plătită inițial din portofelul FUMURI Club a fost returnată clientului; rest de încasat la predare: ' . money($rest) . '.';
                    $upd['internal_notes'] = trim((string)($upd['internal_notes'] ?? $o['internal_notes']) . "\n[" . $now . '] Rest de încasat la predare: ' . money($rest) . ' (portofelul FUMURI Club a fost returnat la expirarea plății).');
                }
                $upd['status'] = 'new';
                $upd['cancelled_at'] = null;
                $db->insert('order_history', ['order_id' => $orderId, 'from_status' => $o['status'], 'to_status' => 'new', 'note' => $msg, 'admin_id' => $adminId, 'created_at' => $now]);
            } else {
                $db->insert('order_history', ['order_id' => $orderId, 'from_status' => $o['status'], 'to_status' => $o['status'], 'note' => 'Plată înregistrată: ' . money($amountCents) . ($note ? ' – ' . $note : ''), 'admin_id' => $adminId, 'created_at' => $now]);
            }
            $db->update('orders', $upd, 'id = ?', [$orderId]);
            return ['order' => $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]), 'duplicate' => false, 'first' => $first];
        });
        if ($res['order'] && !$res['duplicate']) {
            Customers::sync($res['order']);
            if ($res['first']) {
                Notifications::orderPaid($res['order'], $amountCents);
            }
        }
        return ['order' => $res['order'], 'duplicate' => $res['duplicate']];
    }

    /** Inregistreaza o rambursare (informativ; rambursarea efectiva se face in contul procesatorului). */
    public static function recordRefund(int $orderId, int $amountCents, string $provider, string $ref, ?string $note = null, ?int $adminId = null): bool
    {
        $db = App::db();
        return (bool)$db->tx(static function (Db $db) use ($orderId, $amountCents, $provider, $ref, $note, $adminId): bool {
            $o = $db->one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$o || $amountCents <= 0) {
                return false;
            }
            if ($db->val("SELECT 1 FROM payments WHERE provider = ? AND provider_ref = ? AND kind = 'refund'", [$provider, $ref])) {
                return false;
            }
            $now = now();
            $db->insert('payments', ['order_id' => $orderId, 'provider' => $provider, 'provider_ref' => $ref, 'kind' => 'refund', 'amount_cents' => -$amountCents, 'status' => 'succeeded', 'note' => $note, 'admin_id' => $adminId, 'created_at' => $now]);
            $paid = max(0, (int)$o['paid_cents'] - $amountCents);
            $db->update('orders', [
                'paid_cents' => $paid,
                'payment_status' => $paid <= 0 ? 'refunded' : ($paid >= (int)$o['total_cents'] ? 'paid' : 'deposit_paid'),
                'updated_at' => $now,
            ], 'id = ?', [$orderId]);
            $db->insert('order_history', ['order_id' => $orderId, 'from_status' => $o['status'], 'to_status' => $o['status'], 'note' => 'Rambursare înregistrată: ' . money($amountCents) . ($note ? ' – ' . $note : ''), 'admin_id' => $adminId, 'created_at' => $now]);
            return true;
        });
    }

    /**
     * Schimba statusul unei comenzi. Anularea elibereaza capacitatea si stocul.
     * @throws OrderException pentru tranzitii nepermise
     */
    public static function changeStatus(int $orderId, string $to, ?string $note = null, ?int $adminId = null, bool $notify = true): array
    {
        if (!isset(self::STATUSES[$to])) {
            throw new OrderException('Status necunoscut.');
        }
        $db = App::db();
        [$order, $from] = $db->tx(static function (Db $db) use ($orderId, $to, $note, $adminId): array {
            $o = $db->one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$o) {
                throw new OrderException('Comanda nu există.');
            }
            if ($o['status'] === $to) {
                return [$o, $to];
            }
            if (!in_array($to, self::TRANSITIONS[$o['status']] ?? [], true)) {
                throw new OrderException('Comanda nu poate trece din „' . self::STATUSES[$o['status']] . '” în „' . self::STATUSES[$to] . '”.');
            }
            $now = now();
            $upd = ['status' => $to, 'updated_at' => $now];
            if ($to === 'cancelled') {
                self::release($db, $o);
                Club::refundWallet($db, $o);
                $upd['cancelled_at'] = $now;
                $upd['hold_expires_at'] = null;
            }
            if ($to === 'completed') {
                $upd['completed_at'] = $now;
            }
            if ($to === 'new' && $o['status'] === 'pending_payment') {
                $upd['hold_expires_at'] = null;
            }
            $db->update('orders', $upd, 'id = ?', [$orderId]);
            $db->insert('order_history', ['order_id' => $orderId, 'from_status' => $o['status'], 'to_status' => $to, 'note' => $note ? mb_substr($note, 0, 500) : null, 'admin_id' => $adminId, 'created_at' => $now]);
            return [$db->one('SELECT * FROM orders WHERE id = ?', [$orderId]), $o['status']];
        });
        if ($from !== $to) {
            Customers::sync($order);
            if ($to === 'completed') {
                Club::onOrderCompleted($order);
            }
            if ($notify) {
                Notifications::statusChanged($order, $from, $to, $note);
            }
        }
        return $order;
    }

    /**
     * Expira comenzile cu plata in asteptare a caror rezervare a depasit termenul
     * si elibereaza capacitatea. Inainte de expirare, verifica la procesator daca
     * plata nu a fost totusi incasata (webhook intarziat).
     * @return int numarul comenzilor expirate
     */
    public static function expireHolds(int $limit = 10): int
    {
        $db = App::db();
        $ids = $db->col("SELECT id FROM orders WHERE status = 'pending_payment' AND hold_expires_at IS NOT NULL AND hold_expires_at < ? ORDER BY hold_expires_at LIMIT " . (int)$limit, [now()]);
        $n = 0;
        foreach ($ids as $id) {
            $id = (int)$id;
            $o = self::find($id);
            if (!$o) {
                continue;
            }
            if ($o['stripe_session_id'] && Stripe::configured()) {
                try {
                    $s = Stripe::retrieveSession($o['stripe_session_id']);
                    if (($s['payment_status'] ?? '') === 'paid') {
                        Stripe::applyPaidSession($s);
                        continue;
                    }
                    if (($s['status'] ?? '') === 'open') {
                        Stripe::expireSession($o['stripe_session_id']);
                    }
                } catch (\Throwable $e) {
                    App::log('payments', 'Verificare sesiune la expirare esuata: ' . $e->getMessage(), ['order' => $o['number']]);
                    // Daca procesatorul nu raspunde, nu expiram inca (maxim 2 ore peste termen).
                    if (strtotime($o['hold_expires_at']) > time() - 7200) {
                        continue;
                    }
                }
            }
            $done = self::expireOne($id);
            $n += $done ? 1 : 0;
        }
        return $n;
    }

    /** Expira o singura comanda neplatita si elibereaza capacitatea. */
    private static function expireOne(int $id, string $note = 'Plata nu a fost finalizată la timp; rezervarea a fost eliberată.'): bool
    {
        return (bool)App::db()->tx(static function (Db $db) use ($id, $note): bool {
            $o = $db->one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$o || $o['status'] !== 'pending_payment' || !$o['hold_expires_at'] || strtotime($o['hold_expires_at']) > time()) {
                return false;
            }
            self::release($db, $o);
            Club::refundWallet($db, $o);
            $now = now();
            $db->update('orders', ['status' => 'expired', 'hold_expires_at' => null, 'updated_at' => $now], 'id = ?', [$id]);
            $db->insert('order_history', ['order_id' => $id, 'from_status' => 'pending_payment', 'to_status' => 'expired', 'note' => $note, 'created_at' => $now]);
            return true;
        });
    }

    /** Expirare ceruta explicit de procesator (sesiune expirata / plata esuata). */
    public static function expireHoldsFor(int $orderId, string $note): bool
    {
        return self::expireOne($orderId, $note);
    }

    /** Intretinere usoara rulata din cand in cand la cererile publice (fara cron obligatoriu). */
    public static function lazyMaintenance(): void
    {
        $f = App::storage('cache/maintenance.touch');
        if (is_file($f) && time() - (int)@filemtime($f) < 120) {
            return;
        }
        is_dir(dirname($f)) || @mkdir(dirname($f), 0750, true);
        @touch($f);
        try {
            self::expireHolds(5);
        } catch (\Throwable $e) {
            App::log('error', 'lazyMaintenance: ' . $e->getMessage());
        }
    }

    public static function whenLabel(array $o, bool $short = false): string
    {
        $d = $short ? date('d.m', strtotime($o['pickup_day'])) : date_ro($o['pickup_day']);
        return $d . ($o['slot_start'] ? ($short ? ' ' : ', ') . time_hm($o['slot_start']) . '–' . time_hm($o['slot_end']) : '');
    }

    public static function paymentInfo(array $o): string
    {
        $m = t('pay.method.' . $o['payment_method']);
        if ((int)($o['wallet_cents'] ?? 0) > 0) {
            $m .= ' + ' . t('club.checkout.wallet') . ' ' . money((int)$o['wallet_cents']);
        }
        $total = (int)$o['total_cents'];
        $paid = (int)$o['paid_cents'];
        if ($o['payment_status'] === 'paid') {
            return $m . ' – ' . t('pay.info.paid', ['amount' => money($paid)]);
        }
        if ($o['payment_status'] === 'deposit_paid') {
            return $m . ' – ' . t('pay.info.deposit', ['paid' => money($paid), 'rest' => money($total - $paid)]);
        }
        if ($o['payment_status'] === 'refunded') {
            return $m . ' – ' . t('pay.info.refunded');
        }
        if ($o['payment_method'] === 'card') {
            return $m . ' – ' . t('pay.info.pending', ['amount' => money((int)$o['due_now_cents'])]);
        }
        return $m . ' – ' . t('pay.info.due', ['amount' => money($total)]);
    }
}
