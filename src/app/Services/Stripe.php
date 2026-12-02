<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Settings;

/**
 * Integrare Stripe Checkout prin API-ul HTTP oficial (fara SDK).
 *  - datele cardului nu ajung niciodata pe serverul nostru (pagina de plata este gazduita de Stripe);
 *  - webhook-urile sunt verificate criptografic (HMAC-SHA256, toleranta 5 minute);
 *  - procesarea este idempotenta (tabelele webhook_events si payments).
 */
final class Stripe
{
    private const API = 'https://api.stripe.com/v1';
    public const API_VERSION = '2024-06-20';

    public static function mode(): string
    {
        return Settings::get('stripe.mode', 'test') === 'live' ? 'live' : 'test';
    }

    public static function secretKey(): string
    {
        return Settings::secret('stripe.' . self::mode() . '_secret');
    }

    public static function webhookSecret(): string
    {
        return Settings::secret('stripe.' . self::mode() . '_webhook_secret');
    }

    public static function configured(): bool
    {
        $k = self::secretKey();
        return $k !== '' && str_starts_with($k, self::mode() === 'live' ? 'sk_live_' : 'sk_test_')
            || ($k !== '' && str_starts_with($k, self::mode() === 'live' ? 'rk_live_' : 'rk_test_'));
    }

    /** @throws \RuntimeException la eroare de retea sau raspuns de eroare Stripe */
    public static function request(string $method, string $path, array $params = [], ?string $idempotencyKey = null): array
    {
        $key = self::secretKey();
        if ($key === '') {
            throw new \RuntimeException('Stripe nu este configurat.');
        }
        $url = (string)(App::config('stripe_api_base') ?: self::API) . $path;
        $ch = curl_init();
        $headers = ['Authorization: Bearer ' . $key, 'Stripe-Version: ' . self::API_VERSION];
        if ($idempotencyKey) {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }
        if ($method === 'GET' && $params) {
            $url .= '?' . http_build_query($params);
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new \RuntimeException('Conexiunea cu Stripe a eșuat: ' . $err);
        }
        $data = json_decode((string)$body, true);
        if ($code >= 400 || !is_array($data)) {
            $msg = is_array($data) ? (string)($data['error']['message'] ?? 'eroare necunoscută') : 'răspuns invalid';
            throw new \RuntimeException('Stripe: ' . $msg . ' (HTTP ' . $code . ')');
        }
        return $data;
    }

    /** Creeaza sesiunea de plata pentru o comanda si returneaza URL-ul de redirectionare. */
    public static function createCheckoutSession(array $order, string $salt = ''): string
    {
        $amount = (int)$order['due_now_cents'];
        $deposit = $order['payment_mode'] === 'deposit' && $amount < (int)$order['total_cents'];
        $label = ($deposit ? 'Avans comanda ' : 'Comanda ') . $order['number'] . ' FUMURI';
        $expires = max(time() + 31 * 60, strtotime((string)$order['hold_expires_at']) - 60);
        $params = [
            'mode' => 'payment',
            'locale' => in_array($order['locale'], ['ro', 'hu', 'en'], true) ? $order['locale'] : 'ro',
            'client_reference_id' => $order['number'],
            'customer_email' => $order['customer_email'],
            'success_url' => abs_url('/plata/succes', [], $order['locale']) . '?o=' . $order['token'] . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => abs_url('/plata/anulata', ['o' => $order['token']], $order['locale']),
            'expires_at' => $expires,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'ron',
                    'unit_amount' => $amount,
                    'product_data' => ['name' => $label, 'description' => Orders::whenLabel($order)],
                ],
            ]],
            'metadata' => ['order_id' => (string)$order['id'], 'order_number' => $order['number']],
            'payment_intent_data' => [
                'description' => $label,
                'metadata' => ['order_id' => (string)$order['id'], 'order_number' => $order['number']],
            ],
        ];
        $s = self::request('POST', '/checkout/sessions', $params, 'fumuri-order-' . $order['id'] . '-' . substr(md5($order['token'] . $salt), 0, 16));
        App::db()->update('orders', ['stripe_session_id' => $s['id']], 'id = ?', [(int)$order['id']]);
        return (string)$s['url'];
    }

    public static function retrieveSession(string $sessionId): array
    {
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) {
            throw new \RuntimeException('Sesiune de plată invalidă.');
        }
        return self::request('GET', '/checkout/sessions/' . $sessionId);
    }

    public static function expireSession(string $sessionId): void
    {
        try {
            self::request('POST', '/checkout/sessions/' . $sessionId . '/expire');
        } catch (\Throwable $e) {
            App::log('payments', 'Expirare sesiune Stripe esuata: ' . $e->getMessage());
        }
    }

    /**
     * Verifica semnatura unui webhook (antetul Stripe-Signature).
     * @return array|null evenimentul decodat sau null daca semnatura este invalida
     */
    public static function verifyWebhook(string $payload, string $sigHeader, string $secret, int $tolerance = 300): ?array
    {
        if ($secret === '' || $sigHeader === '') {
            return null;
        }
        $t = null;
        $sigs = [];
        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $t = $kv[1];
            } elseif ($kv[0] === 'v1') {
                $sigs[] = $kv[1];
            }
        }
        if ($t === null || !ctype_digit($t) || !$sigs || abs(time() - (int)$t) > $tolerance) {
            return null;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        $ok = false;
        foreach ($sigs as $s) {
            if (hash_equals($expected, $s)) {
                $ok = true;
            }
        }
        if (!$ok) {
            return null;
        }
        $event = json_decode($payload, true);
        return is_array($event) && isset($event['id'], $event['type']) ? $event : null;
    }

    /**
     * Proceseaza un eveniment verificat. Idempotent.
     * @return string mesaj pentru jurnal
     */
    public static function handleEvent(array $event): string
    {
        $db = App::db();
        $eventId = (string)$event['id'];
        $type = (string)$event['type'];
        $existing = $db->one("SELECT id, status FROM webhook_events WHERE provider = 'stripe' AND event_id = ?", [$eventId]);
        if ($existing && $existing['status'] === 'processed') {
            return 'duplicate';
        }
        if (!$existing) {
            try {
                $db->insert('webhook_events', ['provider' => 'stripe', 'event_id' => $eventId, 'type' => mb_substr($type, 0, 100), 'status' => 'received', 'created_at' => now()]);
            } catch (\PDOException) {
                // inserat concomitent de o alta cerere; continuam - markPaid este idempotent
            }
        }
        $obj = $event['data']['object'] ?? [];
        $msg = 'ignored';
        if ((bool)($event['livemode'] ?? false) !== (self::mode() === 'live')) {
            $msg = 'livemode mismatch';
        } elseif (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $msg = ($obj['payment_status'] ?? '') === 'paid' ? self::applyPaidSession($obj) : 'session not paid yet';
        } elseif ($type === 'checkout.session.expired') {
            $msg = self::applyExpiredSession($obj);
        } elseif ($type === 'checkout.session.async_payment_failed') {
            $msg = self::applyExpiredSession($obj, 'Plata a eșuat la procesator.');
        } elseif ($type === 'charge.refunded') {
            $msg = self::applyRefund($obj);
        }
        $db->run("UPDATE webhook_events SET status = 'processed', message = ?, processed_at = ? WHERE provider = 'stripe' AND event_id = ?", [mb_substr($msg, 0, 500), now(), $eventId]);
        return $msg;
    }

    /** Marcheaza comanda ca platita pe baza unei sesiuni Checkout platite (din webhook sau din pagina de succes). */
    public static function applyPaidSession(array $session): string
    {
        if (!empty($session['metadata']['gift_order_id'])) {
            return GiftCards::applyPaidSession($session);
        }
        $orderId = (int)($session['metadata']['order_id'] ?? 0);
        $o = $orderId ? Orders::find($orderId) : null;
        if (!$o || ($o['stripe_session_id'] && $o['stripe_session_id'] !== ($session['id'] ?? ''))) {
            return 'order not found for session';
        }
        if (($session['payment_status'] ?? '') !== 'paid') {
            return 'session not paid';
        }
        $amount = (int)($session['amount_total'] ?? 0);
        if (strtolower((string)($session['currency'] ?? '')) !== 'ron' || $amount !== (int)$o['due_now_cents']) {
            App::log('payments', 'Suma platita nu corespunde comenzii', ['order' => $o['number'], 'paid' => $amount, 'expected' => $o['due_now_cents']]);
            App::db()->insert('order_history', ['order_id' => $orderId, 'from_status' => $o['status'], 'to_status' => $o['status'], 'note' => 'ATENȚIE: suma primită de la procesator (' . money($amount) . ') diferă de suma așteptată. Verificați manual.', 'created_at' => now()]);
            return 'amount mismatch';
        }
        $ref = (string)($session['payment_intent'] ?? $session['id']);
        if ($ref !== '' && !$o['stripe_payment_intent']) {
            App::db()->update('orders', ['stripe_payment_intent' => $ref], 'id = ?', [$orderId]);
        }
        $r = Orders::markPaid($orderId, $amount, 'stripe', $ref, (bool)($session['livemode'] ?? false));
        return $r['duplicate'] ? 'already paid' : 'paid';
    }

    private static function applyExpiredSession(array $session, string $note = 'Sesiunea de plată a expirat.'): string
    {
        if (!empty($session['metadata']['gift_order_id'])) {
            return GiftCards::applyExpiredSession($session);
        }
        $orderId = (int)($session['metadata']['order_id'] ?? 0);
        $o = $orderId ? Orders::find($orderId) : null;
        if (!$o || $o['status'] !== 'pending_payment' || $o['stripe_session_id'] !== ($session['id'] ?? '')) {
            return 'nothing to expire';
        }
        App::db()->update('orders', ['hold_expires_at' => date('Y-m-d H:i:s', time() - 1)], "id = ? AND status = 'pending_payment'", [$orderId]);
        Orders::expireHoldsFor($orderId, $note);
        return 'expired';
    }

    private static function applyRefund(array $charge): string
    {
        $pi = (string)($charge['payment_intent'] ?? '');
        $o = $pi !== '' ? App::db()->one('SELECT * FROM orders WHERE stripe_payment_intent = ?', [$pi]) : null;
        if (!$o) {
            return GiftCards::applyRefund($charge) ?? 'refund: order not found';
        }
        $total = (int)($charge['amount_refunded'] ?? 0);
        $already = -(int)App::db()->val("SELECT COALESCE(SUM(amount_cents),0) FROM payments WHERE order_id = ? AND provider = 'stripe' AND kind = 'refund'", [(int)$o['id']]);
        $delta = $total - $already;
        if ($delta <= 0) {
            return 'refund: nothing new';
        }
        Orders::recordRefund((int)$o['id'], $delta, 'stripe', $pi . ':' . $total, 'Rambursare din contul Stripe');
        return 'refund recorded';
    }
}
