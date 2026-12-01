<?php
declare(strict_types=1);

namespace Fumuri\Core;

final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || strlen($t) < 32) {
            $t = random_token(32);
            Session::set('_csrf', $t);
        }
        return $t;
    }

    public static function check(Request $req): bool
    {
        $sent = (string)($_POST['_csrf'] ?? $req->header('X-CSRF-Token'));
        $real = Session::get('_csrf');
        return is_string($real) && $sent !== '' && hash_equals($real, $sent);
    }
}
