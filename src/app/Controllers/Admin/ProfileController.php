<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Core\Totp;

/** Contul propriu: parola si autentificarea in doi pasi. */
final class ProfileController extends AdminController
{
    public function show(Request $req): string
    {
        $me = Auth::user();
        $pending = Session::get('totp_setup');
        return $this->view('profile', [
            'title' => 'Contul meu',
            'setupSecret' => is_string($pending) ? $pending : null,
            'setupUri' => is_string($pending) ? Totp::uri($pending, $me['email']) : null,
            'recovery' => Session::get('recovery_plain'),
        ]) . $this->forgetRecovery();
    }

    private function forgetRecovery(): string
    {
        Session::forget('recovery_plain');
        return '';
    }

    public function password(Request $req): never
    {
        $me = Auth::user();
        $current = (string)$req->post('current', '');
        $new = (string)$req->post('password', '');
        if (!password_verify($current, $me['password_hash'])) {
            $this->fail('profil', 'Parola actuală nu este corectă.');
        }
        if ($new !== (string)$req->post('password_confirm', '')) {
            $this->fail('profil', 'Cele două parole noi nu coincid.');
        }
        if ($err = Auth::passwordError($new)) {
            $this->fail('profil', $err);
        }
        App::db()->update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'updated_at' => now()], 'id = ?', [(int)$me['id']]);
        Auth::refreshPasswordVersion();
        $this->audit('profile.password_changed', 'admin', (int)$me['id']);
        $this->to('profil', 'Parola a fost schimbată.');
    }

    public function twoFactorStart(Request $req): never
    {
        Session::set('totp_setup', Totp::generateSecret());
        $this->to('profil#doi-pasi');
    }

    public function twoFactorConfirm(Request $req): never
    {
        $me = Auth::user();
        $secret = Session::get('totp_setup');
        if (!is_string($secret) || !Totp::verify($secret, $req->str('code', 10))) {
            $this->fail('profil#doi-pasi', 'Codul nu este corect. Verifică ora telefonului și încearcă din nou.');
        }
        $codes = Auth::generateRecoveryCodes();
        App::db()->update('admins', [
            'totp_secret' => Settings::encrypt($secret),
            'totp_enabled' => 1,
            'recovery_codes' => json_encode(array_map(static fn($c) => password_hash($c, PASSWORD_DEFAULT), $codes)),
            'updated_at' => now(),
        ], 'id = ?', [(int)$me['id']]);
        Session::forget('totp_setup');
        Session::set('recovery_plain', $codes);
        $this->audit('profile.2fa_enabled', 'admin', (int)$me['id']);
        $this->to('profil#doi-pasi', 'Autentificarea în doi pași este activă. Salvează codurile de recuperare de mai jos.');
    }

    public function twoFactorDisable(Request $req): never
    {
        $me = Auth::user();
        if (!password_verify((string)$req->post('current', ''), $me['password_hash'])) {
            $this->fail('profil#doi-pasi', 'Parola nu este corectă.');
        }
        if (Settings::bool('security.require_2fa')) {
            $this->fail('profil#doi-pasi', 'Autentificarea în doi pași este obligatorie pentru toți utilizatorii și nu poate fi dezactivată.');
        }
        App::db()->update('admins', ['totp_secret' => null, 'totp_enabled' => 0, 'recovery_codes' => null, 'updated_at' => now()], 'id = ?', [(int)$me['id']]);
        $this->audit('profile.2fa_disabled', 'admin', (int)$me['id']);
        $this->to('profil#doi-pasi', 'Autentificarea în doi pași a fost dezactivată.', 'warning');
    }
}
