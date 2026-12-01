<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Limitare de rata pe baza de date (functioneaza pe orice hosting, fara Redis).
 */
final class RateLimiter
{
    /** Inregistreaza o incercare; returneaza false daca limita a fost depasita. */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $db = App::db();
        $k = hash('sha256', $key);
        $now = time();
        try {
            $db->run(
                'INSERT INTO rate_limits (`key`, hits, expires_at) VALUES (?, 1, ?)
                 ON DUPLICATE KEY UPDATE
                   hits = IF(expires_at < ?, 1, hits + 1),
                   expires_at = IF(expires_at < ?, VALUES(expires_at), expires_at)',
                [$k, $now + $windowSeconds, $now, $now]
            );
            $hits = (int)$db->val('SELECT hits FROM rate_limits WHERE `key` = ?', [$k]);
            if (random_int(1, 200) === 1) {
                $db->run('DELETE FROM rate_limits WHERE expires_at < ?', [$now - 3600]);
            }
            return $hits <= $max;
        } catch (\Throwable) {
            return true;
        }
    }

    public static function tooMany(string $key, int $max): bool
    {
        $r = App::db()->one('SELECT hits, expires_at FROM rate_limits WHERE `key` = ?', [hash('sha256', $key)]);
        return $r !== null && (int)$r['expires_at'] >= time() && (int)$r['hits'] >= $max;
    }

    public static function clear(string $key): void
    {
        App::db()->run('DELETE FROM rate_limits WHERE `key` = ?', [hash('sha256', $key)]);
    }
}
