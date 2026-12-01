<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;

/** Operatiuni comune instalarii (installer web si scripturi de dezvoltare). */
final class Setup
{
    public const DIRS = ['storage', 'storage/logs', 'storage/sessions', 'storage/cache', 'storage/backups', 'storage/updates', 'uploads'];

    /** Scrie storage/config.php (protejat: fisier PHP care nu afiseaza nimic + .htaccess). */
    public static function writeConfig(string $root, array $config): void
    {
        $config += ['installed' => true, 'debug' => false, 'timezone' => 'Europe/Bucharest', 'trust_proxy' => false];
        $php = "<?php\n// FUMURI - configuratie generata la instalare. NU distribuiti acest fisier.\n"
            . "if (!defined('FUMURI_ROOT')) { http_response_code(403); exit; }\n"
            . 'return ' . var_export($config, true) . ";\n";
        $file = $root . '/storage/config.php';
        if (file_put_contents($file, $php, LOCK_EX) === false) {
            throw new \RuntimeException('Nu pot scrie fișierul de configurare (storage/config.php).');
        }
        @chmod($file, 0640);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

    public static function ensureDirs(string $root): array
    {
        $problems = [];
        foreach (self::DIRS as $d) {
            $p = $root . '/' . $d;
            if (!is_dir($p) && !@mkdir($p, 0755, true)) {
                $problems[] = $d;
                continue;
            }
            if (!is_writable($p)) {
                $problems[] = $d;
            }
        }
        return $problems;
    }

    public static function createAdmin(Db $db, string $name, string $email, string $password, string $role = 'owner'): int
    {
        $email = mb_strtolower(trim($email));
        $existing = $db->val('SELECT id FROM admins WHERE email = ?', [$email]);
        if ($existing) {
            $db->update('admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'name' => $name, 'role' => $role, 'is_active' => 1], 'id = ?', [(int)$existing]);
            return (int)$existing;
        }
        return $db->insert('admins', [
            'email' => $email, 'name' => $name, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role, 'is_active' => 1, 'created_at' => now(),
        ]);
    }
}
