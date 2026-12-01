<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Setari cheie-valoare pastrate in baza de date (editabile din administrare).
 * Valorile sunt stocate ca JSON pentru a pastra tipul.
 */
final class Settings
{
    private static ?array $cache = null;

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }
        self::$cache = [];
        try {
            foreach (App::db()->all('SELECT `key`, `value` FROM settings') as $r) {
                self::$cache[$r['key']] = json_decode((string)$r['value'], true);
            }
        } catch (\Throwable) {
            // Baza de date indisponibila (ex. in timpul instalarii).
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::load();
        $v = self::$cache[$key] ?? null;
        return $v === null || $v === '' ? $default : $v;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        self::load();
        return array_key_exists($key, self::$cache) ? (bool)self::$cache[$key] : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        self::load();
        return array_key_exists($key, self::$cache) && is_numeric(self::$cache[$key]) ? (int)self::$cache[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::load();
        self::$cache[$key] = $value;
        App::db()->run(
            'INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = VALUES(updated_at)',
            [$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), now()]
        );
    }

    /** Seteaza valoarea doar daca nu exista (folosit de migratii - nu suprascrie datele administratorului). */
    public static function setDefault(string $key, mixed $value): void
    {
        App::db()->run(
            'INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)',
            [$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), now()]
        );
        self::$cache = null;
    }

    public static function all(): array
    {
        self::load();
        return self::$cache;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** Criptare simetrica pentru chei API pastrate in DB (cheia aplicatiei sta in config.php). */
    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $key = sodium_crypto_generichash((string)App::config('app_key'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'enc:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
    }

    public static function decrypt(?string $stored): string
    {
        if (!$stored) {
            return '';
        }
        if (!str_starts_with($stored, 'enc:')) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $key = sodium_crypto_generichash((string)App::config('app_key'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        return $plain === false ? '' : $plain;
    }

    public static function secret(string $key): string
    {
        return self::decrypt((string)self::get($key, ''));
    }

    public static function setSecret(string $key, string $plain): void
    {
        self::set($key, self::encrypt($plain));
    }
}
