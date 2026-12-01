<?php
/**
 * FUMURI v1.4.0 - indecsi pentru FUMURI Club: cautarea tokenului de intrare blocheaza un singur rand,
 * iar verificarea "comanda a primit deja puncte" nu parcurge tot istoricul.
 */
declare(strict_types=1);

use Fumuri\Core\Db;

return static function (Db $db): void {
    $has = static fn(string $t, string $i): bool => (bool)$db->val('SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1', [$t, $i]);
    if (!$has('loyalty_accounts', 'uq_la_token')) {
        $db->pdo->exec('ALTER TABLE loyalty_accounts ADD UNIQUE KEY uq_la_token (login_token_hash)');
    }
    if (!$has('loyalty_transactions', 'idx_lt_order')) {
        $db->pdo->exec('ALTER TABLE loyalty_transactions ADD KEY idx_lt_order (order_id, kind)');
    }
    if (!$has('orders', 'idx_orders_club')) {
        $db->pdo->exec('ALTER TABLE orders ADD KEY idx_orders_club (club_account_id)');
    }
};
