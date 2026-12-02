<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Autentificarea administratorilor, roluri si permisiuni (RBAC).
 */
final class Auth
{
    public const ROLES = [
        'owner' => 'Proprietar (acces complet)',
        'manager' => 'Manager',
        'marketing' => 'Marketing',
        'staff' => 'Personal restaurant',
    ];

    /** Permisiunile fiecarui rol. "owner" are implicit toate permisiunile. */
    public const PERMISSIONS = [
        'manager' => ['dashboard', 'orders', 'staff', 'reservations', 'catering', 'catalog', 'promotions', 'club', 'reports', 'schedule', 'customers', 'content', 'emails', 'seo', 'marketing', 'payments', 'settings'],
        'marketing' => ['dashboard', 'catalog', 'promotions', 'customers', 'content', 'seo', 'marketing'],
        'staff' => ['staff', 'reservations'],
    ];

    public const PERMISSION_LABELS = [
        'dashboard' => 'Panou principal',
        'orders' => 'Comenzi și precomenzi',
        'staff' => 'Comenzile zilei (personal)',
        'reservations' => 'Rezervări de mese și evenimente',
        'catering' => 'Cereri de catering',
        'catalog' => 'Produse, categorii, fotografii',
        'promotions' => 'Promoții și cupoane',
        'club' => 'FUMURI Club',
        'reports' => 'Rapoarte de vânzări',
        'schedule' => 'Program, intervale, capacitate',
        'customers' => 'Clienți',
        'content' => 'Pagini și conținut',
        'emails' => 'Emailuri și notificări',
        'seo' => 'SEO',
        'marketing' => 'Marketing și tracking',
        'payments' => 'Plăți',
        'settings' => 'Setări generale',
        'users' => 'Utilizatori și roluri',
        'security' => 'Securitate și jurnal',
        'maintenance' => 'Mentenanță',
        'backup' => 'Backup',
        'updates' => 'Actualizări',
    ];

    private const IDLE_TIMEOUT = 7200;
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;
        $id = (int)Session::get('admin_id', 0);
        if ($id <= 0) {
            return null;
        }
        if (time() - (int)Session::get('admin_seen', 0) > self::IDLE_TIMEOUT) {
            self::logout();
            return null;
        }
        $u = App::db()->one('SELECT * FROM admins WHERE id = ? AND is_active = 1', [$id]);
        if (!$u || !hash_equals((string)Session::get('admin_pwv', ''), self::passwordVersion($u))) {
            // Cont dezactivat sau parola schimbata intre timp: sesiunea este invalidata.
            self::logout();
            return null;
        }
        Session::set('admin_seen', time());
        return self::$user = $u;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int)self::user()['id'] : null;
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        if ($u['role'] === 'owner') {
            return true;
        }
        return in_array($permission, self::PERMISSIONS[$u['role']] ?? [], true);
    }

    private static function passwordVersion(array $u): string
    {
        return substr(hash('sha256', $u['password_hash'] . '|' . App::config('app_key')), 0, 32);
    }

    /**
     * Pasul 1 al autentificarii. Returneaza: 'ok' | '2fa' | 'invalid' | 'locked' | 'throttled'.
     */
    public static function attempt(string $email, string $password, Request $req): string
    {
        $email = mb_strtolower(trim($email));
        $ipKey = 'login:ip:' . $req->ip();
        if (!RateLimiter::hit($ipKey, 20, 900) || !RateLimiter::hit('login:acct:' . $email, 8, 900)) {
            return 'throttled';
        }
        $u = App::db()->one('SELECT * FROM admins WHERE email = ?', [$email]);
        // Verificare in timp constant chiar daca nu exista contul.
        $hash = $u['password_hash'] ?? '$2y$12$C6UzMDM.H6dfI/f/IKcEe.6mP3nB7VXl1rT8jE9gYz5oPzQkqJq9K';
        $valid = password_verify($password, $hash);
        if (!$u || !$valid || !(int)$u['is_active']) {
            if ($u) {
                Audit::log('auth.login_failed', 'admin', (int)$u['id'], [], (int)$u['id']);
            }
            return 'invalid';
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            return 'locked';
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            App::db()->update('admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [(int)$u['id']]);
            $u = App::db()->one('SELECT * FROM admins WHERE id = ?', [(int)$u['id']]);
        }
        Session::regenerate();
        if ((int)$u['totp_enabled'] === 1) {
            Session::set('admin_pending', (int)$u['id']);
            Session::set('admin_pending_at', time());
            return '2fa';
        }
        self::establish($u);
        return 'ok';
    }

    /** Pasul 2: cod TOTP sau cod de recuperare. */
    public static function verifySecondFactor(string $code, Request $req): bool
    {
        $id = (int)Session::get('admin_pending', 0);
        if ($id <= 0 || time() - (int)Session::get('admin_pending_at', 0) > 600) {
            return false;
        }
        if (!RateLimiter::hit('2fa:' . $id, 6, 600)) {
            return false;
        }
        $u = App::db()->one('SELECT * FROM admins WHERE id = ? AND is_active = 1', [$id]);
        if (!$u) {
            return false;
        }
        $ok = Totp::verify(Settings::decrypt($u['totp_secret']), $code);
        if (!$ok) {
            $codes = json_decode((string)$u['recovery_codes'], true) ?: [];
            $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
            foreach ($codes as $i => $h) {
                if ($clean !== '' && password_verify($clean, $h)) {
                    unset($codes[$i]);
                    App::db()->update('admins', ['recovery_codes' => json_encode(array_values($codes))], 'id = ?', [$id]);
                    Audit::log('auth.recovery_code_used', 'admin', $id, [], $id);
                    $ok = true;
                    break;
                }
            }
        }
        if (!$ok) {
            Audit::log('auth.2fa_failed', 'admin', $id, [], $id);
            return false;
        }
        Session::forget('admin_pending');
        Session::forget('admin_pending_at');
        RateLimiter::clear('2fa:' . $id);
        self::establish($u);
        return true;
    }

    private static function establish(array $u): void
    {
        Session::regenerate();
        Session::set('admin_id', (int)$u['id']);
        Session::set('admin_seen', time());
        Session::set('admin_pwv', self::passwordVersion($u));
        App::db()->update('admins', ['last_login_at' => now(), 'locked_until' => null], 'id = ?', [(int)$u['id']]);
        RateLimiter::clear('login:acct:' . mb_strtolower($u['email']));
        self::$resolved = false;
        Audit::log('auth.login', 'admin', (int)$u['id'], [], (int)$u['id']);
    }

    public static function logout(): void
    {
        $id = (int)Session::get('admin_id', 0);
        if ($id > 0) {
            Audit::log('auth.logout', 'admin', $id, [], $id);
        }
        Session::forget('admin_id');
        Session::forget('admin_seen');
        Session::forget('admin_pwv');
        Session::forget('admin_pending');
        self::$user = null;
        self::$resolved = true;
        if (Session::exists()) {
            Session::regenerate();
        }
    }

    /** Dupa schimbarea parolei utilizatorului curent, pastreaza sesiunea activa. */
    public static function refreshPasswordVersion(): void
    {
        $id = (int)Session::get('admin_id', 0);
        $u = $id ? App::db()->one('SELECT * FROM admins WHERE id = ?', [$id]) : null;
        if ($u) {
            Session::set('admin_pwv', self::passwordVersion($u));
            self::$resolved = false;
        }
    }

    /** Reguli de parola pentru conturile de administrare. */
    public static function passwordError(string $password): ?string
    {
        if (mb_strlen($password) < 12) {
            return 'Parola trebuie să aibă cel puțin 12 caractere.';
        }
        if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            return 'Parola trebuie să conțină litere mici, litere mari și cifre.';
        }
        return null;
    }

    public static function generateRecoveryCodes(int $n = 8): array
    {
        $plain = [];
        for ($i = 0; $i < $n; $i++) {
            $plain[] = strtoupper(bin2hex(random_bytes(5)));
        }
        return $plain;
    }
}
