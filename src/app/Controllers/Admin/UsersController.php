<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Conturile de administrare si rolurile lor. */
final class UsersController extends AdminController
{
    public function index(Request $req): string
    {
        $db = App::db();
        $e = $req->get('editeaza', 0);
        $editId = is_scalar($e) && preg_match('/^\d{1,9}$/', (string)$e) ? (int)$e : 0;
        $edit = $editId > 0 ? $db->one('SELECT id, name, email, role, is_active, totp_enabled FROM admins WHERE id = ?', [$editId]) : null;
        $old = $this->old();
        return $this->view('users', [
            'title' => 'Utilizatori și roluri',
            'rows' => $db->all('SELECT id, name, email, role, is_active, totp_enabled, last_login_at, locked_until, created_at FROM admins ORDER BY is_active DESC, name, id'),
            'edit' => $edit,
            'f' => array_filter($old, 'is_string') + ($edit ? array_map('strval', $edit) : ['name' => '', 'email' => '', 'role' => 'staff', 'is_active' => '1']),
            'require2fa' => Settings::bool('security.require_2fa'),
        ]);
    }

    public function save(Request $req): never
    {
        $db = App::db();
        $me = Auth::user();
        $id = $req->int('id');
        $back = 'utilizatori' . ($id > 0 ? '?editeaza=' . $id : '') . '#formular';
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM admins WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('utilizatori', 'Utilizatorul nu mai există.');
            }
        }
        $isSelf = $existing && (int)$existing['id'] === (int)$me['id'];

        $name = trim((string)preg_replace('/\s+/u', ' ', $req->str('name', 121)));
        if ($name === '' || mb_strlen($name) > 120) {
            $this->fail($back, 'Scrie numele utilizatorului (cel mult 120 de caractere).', $_POST);
        }
        $email = mb_strtolower($req->str('email', 191));
        if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail($back, 'Adresa de email nu este validă.', $_POST);
        }
        if ($db->val('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, $id])) {
            $this->fail($back, 'Există deja un utilizator cu această adresă de email.', $_POST);
        }
        $role = $req->str('role', 20);
        if (!isset(Auth::ROLES[$role])) {
            $this->fail($back, 'Alege rolul utilizatorului.', $_POST);
        }
        $active = $req->bool('is_active') ? 1 : 0;

        if ($isSelf && ($role !== $existing['role'] || !$active)) {
            $this->fail($back, 'Nu îți poți schimba rolul și nu îți poți dezactiva propriul cont. Roagă un alt proprietar să facă modificarea.', $_POST);
        }

        $password = (string)(is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if ($isSelf && $password !== '') {
            $this->fail($back, 'Parola propriului cont se schimbă din „Contul meu”, unde se cere și parola actuală.', $_POST);
        }
        if (!$existing && $password === '') {
            $this->fail($back, 'Stabilește o parolă pentru noul utilizator.', $_POST);
        }
        if ($password !== '') {
            if ($err = Auth::passwordError($password)) {
                $this->fail($back, $err, $_POST);
            }
            if (strlen($password) > 200) {
                $this->fail($back, 'Parola este prea lungă (maximum 200 de caractere).', $_POST);
            }
            if ($password !== (string)($_POST['password_confirm'] ?? '')) {
                $this->fail($back, 'Cele două parole nu coincid.', $_POST);
            }
        }

        $data = ['name' => $name, 'email' => $email, 'role' => $role, 'is_active' => $active, 'updated_at' => now()];
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($existing) {
            if ($active && !(int)$existing['is_active']) {
                $data['locked_until'] = null;
            }
            try {
                $ok = $this->keepingAnOwner(static fn($db) => $db->update('admins', $data, 'id = ?', [$id]));
            } catch (\PDOException $e) {
                if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $this->fail($back, 'Există deja un utilizator cu această adresă de email.', $_POST);
            }
            if (!$ok) {
                $this->fail($back, 'Acesta este singurul proprietar activ. Numește mai întâi un alt proprietar, altfel nimeni nu ar mai putea administra utilizatorii.', $_POST);
            }
            $this->audit('user.saved', 'admin', $id, [
                'role' => $role, 'is_active' => $active, 'password_changed' => $password !== '',
                'role_before' => $existing['role'], 'active_before' => (int)$existing['is_active'],
            ]);
            $this->to('utilizatori', 'Utilizatorul ' . $name . ' a fost salvat.' . ($password !== '' ? ' Parola a fost schimbată: sesiunile lui deschise au fost închise.' : ''));
        }
        try {
            $newId = $db->insert('admins', $data + ['created_at' => now()]);
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            $this->fail($back, 'Există deja un utilizator cu această adresă de email.', $_POST);
        }
        $this->audit('user.created', 'admin', $newId, ['role' => $role, 'is_active' => $active]);
        $this->to('utilizatori', 'Am creat contul pentru ' . $name . '. Transmite-i parola pe un canal sigur și roagă-l să o schimbe și să activeze autentificarea în doi pași din „Contul meu”.');
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $u = $db->one('SELECT id, name, role, is_active FROM admins WHERE id = ?', [$id]);
        if (!$u) {
            $this->fail('utilizatori', 'Utilizatorul nu mai există.');
        }
        if ($id === (int)Auth::id()) {
            $this->fail('utilizatori', 'Nu îți poți șterge propriul cont.');
        }
        if (!$this->keepingAnOwner(static fn($db) => $db->delete('admins', 'id = ?', [$id]))) {
            $this->fail('utilizatori', 'Acesta este singurul proprietar activ și nu poate fi șters.');
        }
        $this->audit('user.deleted', 'admin', $id, ['name' => $u['name'], 'role' => $u['role']]);
        $this->to('utilizatori', 'Contul utilizatorului ' . $u['name'] . ' a fost șters. Acțiunile lui rămân în jurnalul de audit.');
    }

    /** Sterge configurarea 2FA a unui utilizator care si-a pierdut telefonul. */
    public function reset2fa(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $u = $db->one('SELECT id, name, totp_enabled FROM admins WHERE id = ?', [$id]);
        if (!$u) {
            $this->fail('utilizatori', 'Utilizatorul nu mai există.');
        }
        if ($id === (int)Auth::id()) {
            $this->fail('utilizatori', 'Pentru propriul cont, folosește pagina „Contul meu” (se cere parola).');
        }
        $db->update('admins', ['totp_secret' => null, 'totp_enabled' => 0, 'recovery_codes' => null, 'updated_at' => now()], 'id = ?', [$id]);
        $this->audit('user.2fa_reset', 'admin', $id, ['was_enabled' => (int)$u['totp_enabled']]);
        $this->to(
            'utilizatori',
            'Autentificarea în doi pași a fost resetată pentru ' . $u['name'] . '.'
            . (Settings::bool('security.require_2fa') ? ' La următoarea autentificare va trebui să o configureze din nou.' : ' Roagă-l să o activeze din nou din „Contul meu”.'),
            'warning'
        );
    }

    /**
     * Aplica o modificare asupra conturilor doar daca dupa ea ramane cel putin un proprietar activ.
     * Ruleaza in tranzactie, cu proprietarii blocati, ca doua modificari simultane sa nu lase site-ul fara proprietar.
     */
    private function keepingAnOwner(callable $change): bool
    {
        try {
            App::db()->tx(static function ($db) use ($change): void {
                $db->all("SELECT id FROM admins WHERE role = 'owner' FOR UPDATE");
                $change($db);
                if ((int)$db->val("SELECT COUNT(*) FROM admins WHERE role = 'owner' AND is_active = 1") === 0) {
                    throw new \DomainException('fara proprietar activ');
                }
            });
        } catch (\DomainException) {
            return false;
        }
        return true;
    }
}
