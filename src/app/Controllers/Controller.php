<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\View;

abstract class Controller
{
    /** Pagina publica in sablonul principal. */
    protected function render(string $template, array $data = []): string
    {
        return View::render($template, $data, 'layouts/public');
    }

    protected function back(string $fallback): never
    {
        $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string)parse_url($ref, PHP_URL_HOST);
        $own = (string)parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        if ($ref !== '' && $host !== '' && $host === $own) {
            Response::redirect($ref);
        }
        Response::redirect($fallback);
    }

    protected function flash(string $type, string $msg): void
    {
        Session::flash($type, $msg);
    }
}
