<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Container minimal al aplicatiei: configuratie, conexiune DB, cai.
 */
final class App
{
    private static array $config = [];
    private static ?Db $db = null;
    private static ?string $version = null;
    private static ?string $nonce = null;

    public static function boot(array $config): void
    {
        self::$config = $config;
        date_default_timezone_set($config['timezone'] ?? 'Europe/Bucharest');
        mb_internal_encoding('UTF-8');
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    public static function installed(): bool
    {
        return !empty(self::$config['installed']);
    }

    public static function db(): Db
    {
        return self::$db ??= new Db(self::$config['db'] ?? []);
    }

    public static function setDb(Db $db): void
    {
        self::$db = $db;
    }

    public static function root(string $path = ''): string
    {
        return FUMURI_ROOT . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }

    public static function storage(string $path = ''): string
    {
        return self::root('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    public static function version(): string
    {
        return self::$version ??= (string)(require self::root('app/version.php'));
    }

    /** Schema + host, fara slash final: https://restaurantfumuri.ro */
    public static function origin(): string
    {
        $url = (string)(self::$config['app_url'] ?? '');
        if ($url !== '') {
            $p = parse_url($url);
            if (!empty($p['host'])) {
                return ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
            }
        }
        $https = self::isHttps();
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    /** Subfolderul in care este instalata aplicatia ("" pentru radacina domeniului). */
    public static function basePath(): string
    {
        static $base = null;
        if ($base === null) {
            $url = (string)(self::$config['app_url'] ?? '');
            $path = $url !== '' ? (string)(parse_url($url, PHP_URL_PATH) ?? '') : '';
            if ($url === '') {
                $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            }
            $base = rtrim($path, '/');
        }
        return $base;
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && self::config('trust_proxy', false))
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function debug(): bool
    {
        return (bool)self::config('debug', false);
    }

    /** Nonce CSP pentru scripturile inline permise (per cerere). */
    public static function nonce(): string
    {
        return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }

    /**
     * Ruleaza o sarcina dupa ce raspunsul a ajuns la vizitator (acolo unde serverul permite),
     * altfel la sfarsitul cererii.
     */
    public static function afterResponse(callable $fn): void
    {
        register_shutdown_function(static function () use ($fn): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }
            try {
                $fn();
            } catch (\Throwable $e) {
                self::log('error', 'afterResponse: ' . $e->getMessage());
            }
        });
    }

    public static function log(string $channel, string $message, array $context = []): void
    {
        $dir = self::storage('logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message
            . ($context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : '') . "\n";
        @file_put_contents($dir . '/' . preg_replace('/[^a-z0-9_-]/', '', $channel) . '-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
