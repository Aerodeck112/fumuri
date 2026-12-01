<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Sesiune securizata, pornita doar la nevoie (vizitatorii fara cos nu primesc cookie).
 */
final class Session
{
    private const NAME = 'fumuri_sid';
    private static bool $started = false;

    public static function exists(): bool
    {
        return self::$started || isset($_COOKIE[self::NAME]);
    }

    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        $dir = App::storage('sessions');
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        ini_set('session.save_path', $dir);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '86400');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        session_name(self::NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (App::basePath() ?: '') . '/',
            'secure' => App::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::$started = true;
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - (int)$_SESSION['_created'] > 3600) {
            // Rotire periodica a identificatorului de sesiune.
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::exists()) {
            return $default;
        }
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        if (self::exists()) {
            self::start();
            unset($_SESSION[$key]);
        }
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    public static function destroy(): void
    {
        if (!self::exists()) {
            return;
        }
        self::start();
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(self::NAME, '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
        self::$started = false;
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        if (!self::exists()) {
            return [];
        }
        self::start();
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Pastreaza valorile formularului pentru reafisare dupa eroare. */
    public static function flashInput(array $input): void
    {
        self::start();
        unset($input['_csrf'], $input['password'], $input['password_confirm']);
        $_SESSION['_old'] = $input;
    }

    public static function pullOld(): array
    {
        if (!self::exists()) {
            return [];
        }
        self::start();
        $o = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return is_array($o) ? $o : [];
    }
}
