<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;

/**
 * Evidenta clientilor (fara cont obligatoriu). Se pastreaza strictul necesar:
 * nume, email, telefon, acord de marketing, statistici de comenzi.
 */
final class Customers
{
    /** Segmente calculate din comenzi (nu se salveaza nimic in plus despre client). */
    public const SEGMENTS = [
        'noi' => 'Noi (prima comandă în ultimele 30 de zile)',
        'fideli' => 'Fideli (3 comenzi sau mai multe)',
        'inactivi' => 'Inactivi (fără comandă de 90 de zile)',
        'club' => 'Membri FUMURI Club',
    ];

    /** Conditia SQL a unui segment (aliasul tabelei customers este "c"). @return array{0:string,1:array} */
    public static function segmentWhere(string $segment): array
    {
        return match ($segment) {
            'noi' => ['c.orders_count = 1 AND c.last_order_at >= ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]],
            'fideli' => ['c.orders_count >= 3', []],
            'inactivi' => ['c.orders_count >= 1 AND c.last_order_at < ?', [date('Y-m-d H:i:s', time() - 90 * 86400)]],
            'club' => ['EXISTS (SELECT 1 FROM loyalty_accounts la WHERE la.customer_id = c.id)', []],
            default => ['1=1', []],
        };
    }

    /** Creeaza/actualizeaza clientul unei comenzi si recalculeaza statisticile. */
    public static function sync(array $order): void
    {
        $db = App::db();
        $email = mb_strtolower((string)$order['customer_email']);
        if ($email === '') {
            return;
        }
        try {
            $stats = $db->one(
                "SELECT COUNT(*) AS n, COALESCE(SUM(total_cents),0) AS total, MAX(created_at) AS last_at
                 FROM orders WHERE customer_email = ? AND status IN ('new','confirmed','preparing','ready','completed')",
                [$email]
            );
            $c = $db->one('SELECT * FROM customers WHERE email = ?', [$email]);
            $optIn = (int)$order['marketing_opt_in'] === 1;
            if ($c) {
                $upd = [
                    'name' => $order['customer_name'],
                    'phone' => $order['customer_phone'],
                    'orders_count' => (int)$stats['n'],
                    'total_spent_cents' => (int)$stats['total'],
                    'last_order_at' => $stats['last_at'],
                ];
                if ($optIn && !(int)$c['marketing_opt_in']) {
                    $upd['marketing_opt_in'] = 1;
                    $upd['marketing_opt_in_at'] = now();
                }
                $db->update('customers', $upd, 'id = ?', [(int)$c['id']]);
                $cid = (int)$c['id'];
            } else {
                $cid = $db->insert('customers', [
                    'email' => $email,
                    'name' => $order['customer_name'],
                    'phone' => $order['customer_phone'],
                    'marketing_opt_in' => $optIn ? 1 : 0,
                    'marketing_opt_in_at' => $optIn ? now() : null,
                    'orders_count' => (int)$stats['n'],
                    'total_spent_cents' => (int)$stats['total'],
                    'last_order_at' => $stats['last_at'],
                    'created_at' => now(),
                ]);
            }
            if (!$order['customer_id']) {
                $db->update('orders', ['customer_id' => $cid], 'id = ?', [(int)$order['id']]);
            }
        } catch (\Throwable $e) {
            App::log('error', 'Customers::sync: ' . $e->getMessage());
        }
    }

    /** Sterge datele personale ale unui client (cerere GDPR), pastrand comenzile anonimizate. */
    public static function anonymize(int $customerId): void
    {
        $db = App::db();
        $c = $db->one('SELECT * FROM customers WHERE id = ?', [$customerId]);
        if (!$c) {
            return;
        }
        $anon = 'sters-' . $customerId . '@anonim.invalid';
        $db->tx(static function ($db) use ($c, $customerId, $anon): void {
            $db->run(
                "UPDATE orders SET customer_name = 'Client șters', customer_email = ?, customer_phone = '', delivery_address = NULL, delivery_notes = NULL, notes = NULL
                 WHERE customer_email = ?",
                [$anon, $c['email']]
            );
            $db->run('UPDATE coupon_redemptions SET customer_email = ? WHERE customer_email = ?', [$anon, $c['email']]);
            $db->run('DELETE FROM email_log WHERE recipient = ?', [$c['email']]);
            Club::deleteForCustomer($db, $customerId);
            $db->delete('email_campaign_recipients', 'customer_id = ?', [$customerId]);
            $db->run("UPDATE gift_orders SET buyer_name = 'Client șters', buyer_email = ? WHERE buyer_email = ?", [$anon, $c['email']]);
            $db->run('UPDATE gift_orders SET recipient_name = NULL, recipient_email = NULL, message = NULL WHERE recipient_email = ?', [$c['email']]);
            $db->delete('customers', 'id = ?', [$customerId]);
        });
    }
}
