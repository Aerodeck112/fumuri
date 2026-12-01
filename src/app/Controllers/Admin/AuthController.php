<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\View;

final class AuthController extends AdminController
{
    private function bare(string $tpl, array $data = []): string
    {
        return View::render('admin/' . $tpl, $data + ['flashes' => Session::pullFlash(), 'bare' => true, 'me' => null], 'layouts/admin');
    }

    public function loginForm(Request $req): string
    {
        if (Auth::check()) {
            Response::redirect(admin_url());
        }
        return $this->bare('auth/login', ['title' => 'Autentificare', 'email' => (string)(Session::pullOld()['email'] ?? '')]);
    }

    public function login(Request $req): never
    {
        $email = $req->str('email', 190);
        $res = Auth::attempt($email, (string)$req->post('password', ''), $req);
        if ($res === 'ok') {
            $ret = (string)Session::get('admin_return', '');
            Session::forget('admin_return');
            Response::redirect(base_path() . (preg_match('#^/control(/[A-Za-z0-9/_-]*)?$#', $ret) ? $ret : '/control'));
        }
        if ($res === '2fa') {
            Response::redirect(admin_url('login/2fa'));
        }
        Session::flashInput(['email' => $email]);
        Session::flash('error', match ($res) {
            'throttled' => 'Prea multe încercări. Așteaptă 15 minute și încearcă din nou.',
            'locked' => 'Contul este blocat temporar. Încearcă mai târziu.',
            default => 'Adresa de email sau parola nu sunt corecte.',
        });
        Response::redirect(admin_url('login'));
    }

    public function twoFactorForm(Request $req): string
    {
        if (!Session::get('admin_pending')) {
            Response::redirect(admin_url('login'));
        }
        return $this->bare('auth/twofactor', ['title' => 'Verificare în doi pași']);
    }

    public function twoFactor(Request $req): never
    {
        if (Auth::verifySecondFactor($req->str('code', 20), $req)) {
            $ret = (string)Session::get('admin_return', '');
            Session::forget('admin_return');
            Response::redirect(base_path() . (preg_match('#^/control(/[A-Za-z0-9/_-]*)?$#', $ret) ? $ret : '/control'));
        }
        Session::flash('error', 'Codul nu este corect sau a expirat.');
        Response::redirect(admin_url(Session::get('admin_pending') ? 'login/2fa' : 'login'));
    }

    public function logout(Request $req): never
    {
        Auth::logout();
        Response::redirect(admin_url('login'));
    }
}
