<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Starea de securitate a instalarii, 2FA obligatoriu si jurnalul de audit. */
final class SecurityController extends AdminController
{
    private const PER_PAGE = 50;

    public function index(Request $req): string
    {
        $db = App::db();
        $a = $req->get('actiune', '');
        $u = $req->get('utilizator', '');
        $p = $req->get('pagina', 1);
        $f = [
            'actiune' => is_scalar($a) && preg_match('/^[a-z0-9_.-]{1,80}$/i', trim((string)$a)) ? strtolower(trim((string)$a)) : '',
            'utilizator' => is_scalar($u) && preg_match('/^\d{1,9}$/', (string)$u) ? (int)$u : 0,
        ];
        $w = ['1=1'];
        $params = [];
        if ($f['actiune'] !== '') {
            $w[] = 'l.action LIKE ?';
            $params[] = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $f['actiune']) . '%';
        }
        if ($f['utilizator'] > 0) {
            $w[] = 'l.admin_id = ?';
            $params[] = $f['utilizator'];
        }
        $where = implode(' AND ', $w);
        $total = (int)$db->val("SELECT COUNT(*) FROM audit_log l WHERE $where", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, is_scalar($p) ? (int)$p : 1));

        $admins = $db->all('SELECT id, name, email, role, is_active, totp_enabled FROM admins ORDER BY name');
        $active = array_filter($admins, static fn($x) => (int)$x['is_active'] === 1);
        $appUrl = (string)App::config('app_url', '');
        return $this->view('security', [
            'title' => 'Securitate',
            'require2fa' => Settings::bool('security.require_2fa'),
            'my2fa' => (int)(Auth::user()['totp_enabled'] ?? 0) === 1,
            'checks' => [
                'https' => str_starts_with($appUrl, 'https://'),
                'appUrl' => $appUrl,
                'debug' => App::debug(),
                'installDir' => is_dir(App::root('install')),
                'installed' => is_file(App::storage('installed.lock')) || is_file(App::storage('config.php')),
                'no2fa' => array_values(array_filter($active, static fn($x) => (int)$x['totp_enabled'] !== 1)),
                'activeAdmins' => count($active),
                'owners' => count(array_filter($active, static fn($x) => $x['role'] === 'owner')),
                'php' => PHP_VERSION,
                'phpOk' => version_compare(PHP_VERSION, '8.3.0', '>='),
                'failedLogins' => (int)$db->val("SELECT COUNT(*) FROM audit_log WHERE action IN ('auth.login_failed','auth.2fa_failed') AND created_at >= ?", [date('Y-m-d H:i:s', time() - 86400)]),
            ],
            'f' => $f,
            'query' => array_filter($f, static fn($v) => $v !== '' && $v !== 0),
            'rows' => $db->all(
                "SELECT l.*, a.name AS admin_name FROM audit_log l LEFT JOIN admins a ON a.id = l.admin_id
                 WHERE $where ORDER BY l.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
                $params
            ),
            'admins' => $admins,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public function save(Request $req): never
    {
        $on = $req->bool('require_2fa');
        $was = Settings::bool('security.require_2fa');
        if ($on && !$was && (int)(Auth::user()['totp_enabled'] ?? 0) !== 1) {
            $this->fail('securitate', 'Activează mai întâi autentificarea în doi pași pe contul tău (din „Contul meu”). Altfel ai rămâne tu însuți blocat în afara administrării.');
        }
        if ($on === $was) {
            $this->to('securitate', 'Nu ai modificat nimic.', 'info');
        }
        Settings::set('security.require_2fa', $on);
        $this->audit('security.require_2fa', 'setting', 'security.require_2fa', ['enabled' => $on]);
        if ($on) {
            $this->to('securitate', 'Autentificarea în doi pași este acum obligatorie. Utilizatorii care nu o au vor fi obligați să o configureze la următoarea accesare.', 'warning');
        }
        $this->to('securitate', 'Autentificarea în doi pași nu mai este obligatorie. Rămâne activă pentru conturile care o au deja.', 'warning');
    }
}
