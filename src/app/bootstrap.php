<?php
declare(strict_types=1);

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Csrf;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Router;
use Fumuri\Core\Session;
use Fumuri\Core\View;

require FUMURI_ROOT . '/vendor/autoload.php';

// ------------------------------------------------------------------ Configuratie
$configFile = FUMURI_ROOT . '/storage/config.php';
if (!is_file($configFile)) {
    // Aplicatia nu este instalata: trimitem catre installer.
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    header('Location: ' . $base . '/install/', true, 302);
    exit;
}
$config = require $configFile;
App::boot(is_array($config) ? $config : []);

error_reporting(E_ALL);
ini_set('display_errors', App::debug() ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', App::storage('logs/php-' . date('Y-m') . '.log'));

set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    App::log('error', get_class($e) . ': ' . $e->getMessage(), ['file' => $e->getFile() . ':' . $e->getLine(), 'uri' => $_SERVER['REQUEST_URI'] ?? '']);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (App::debug()) {
        echo '<pre style="white-space:pre-wrap;font:14px monospace;padding:20px">' . htmlspecialchars((string)$e) . '</pre>';
        return;
    }
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        echo json_encode(['ok' => false, 'error' => 'A apărut o eroare. Încearcă din nou.']);
        return;
    }
    echo '<!doctype html><html lang="ro"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Eroare | FUMURI</title>'
        . '<body style="margin:0;background:#141110;color:#f3eadb;font:17px/1.6 system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;text-align:center;padding:24px">'
        . '<div><h1 style="font-size:28px;margin:0 0 12px">Ceva nu a mers bine.</h1><p style="margin:0 0 20px;opacity:.8">Am notat eroarea. Reîncarcă pagina sau revino în câteva minute.</p>'
        . '<a href="./" style="color:#f3eadb">Înapoi la prima pagină</a></div></body></html>';
});

if (App::config('force_https') && !App::isHttps() && PHP_SAPI !== 'cli') {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

// Adresa canonica: perechea cu/fara "www" a domeniului configurat trimite permanent la adresa site-ului,
// ca motoarele de cautare sa vada o singura varianta. Sarcina cron si webhook-urile raman pe adresa apelata.
$canonHost = strtolower((string)parse_url((string)App::config('app_url', ''), PHP_URL_HOST));
$reqHost = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
if ($canonHost !== '' && $reqHost !== '' && $reqHost !== $canonHost && ($reqHost === 'www.' . $canonHost || 'www.' . $reqHost === $canonHost)
    && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
    && !preg_match('#/(cron|webhooks)/#', (string)($_SERVER['REQUEST_URI'] ?? ''))) {
    header('Location: ' . App::origin() . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

$req = new Request();
$isAdmin = $req->path === '/control' || str_starts_with($req->path, '/control/');
Response::securityHeaders($isAdmin);

// ------------------------------------------------------------------ Mentenanta
// Raman accesibile: administrarea, webhook-urile de plata si sarcina cron.
// Administratorii autentificati vad site-ul normal, ca sa il poata verifica inainte de redeschidere.
$maintenanceFlag = App::storage('maintenance.flag');
$maintenanceLocked = is_file($maintenanceFlag) && str_contains((string)@file_get_contents($maintenanceFlag), '"lock":true');
if (is_file($maintenanceFlag) && !$isAdmin && !str_starts_with($req->path, '/webhooks/') && ($maintenanceLocked || !str_starts_with($req->path, '/cron/'))) {
    $bypass = false;
    try {
        $bypass = !$maintenanceLocked && Session::exists() && Auth::check();
    } catch (Throwable) {
        // baza de date indisponibila (de exemplu in timpul unei actualizari): pagina de asteptare
    }
    if (!$bypass) {
        $mt = json_decode((string)@file_get_contents($maintenanceFlag), true);
        $mTitle = is_array($mt) && !empty($mt['title']) ? (string)$mt['title'] : 'Aprindem focul. Revenim în câteva minute.';
        $mText = is_array($mt) && isset($mt['message']) ? (string)$mt['message'] : 'Site-ul este în curs de actualizare.';
        http_response_code(503);
        header('Retry-After: 600');
        header('Cache-Control: no-store');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ro"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Revenim imediat | FUMURI</title>'
            . '<body style="margin:0;background:#141110;color:#f3eadb;font:17px/1.6 system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;text-align:center;padding:24px">'
            . '<div style="max-width:560px"><p style="margin:0 0 18px;letter-spacing:.3em;font-weight:700">FUMURI</p><h1 style="font-size:28px;line-height:1.25;margin:0 0 12px">' . htmlspecialchars($mTitle, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p style="margin:0;opacity:.8">' . nl2br(htmlspecialchars($mText, ENT_QUOTES, 'UTF-8')) . '</p></div></body></html>';
        exit;
    }
    define('FUMURI_MAINTENANCE_PREVIEW', true);
}

// ------------------------------------------------------------------ Limba
if (!$isAdmin && preg_match('#^/(hu|en)(/.*)?$#', $req->path, $m)) {
    if (in_array($m[1], I18n::enabled(), true)) {
        I18n::setLocale($m[1]);
        $req->path = ($m[2] ?? '') === '' ? '/' : rtrim($m[2], '/');
        if ($req->path === '') {
            $req->path = '/';
        }
        if ($req->path === '/') {
            $req->trailingSlash = false;
        }
    }
}

// ------------------------------------------------------------------ Rute
$router = new Router();
(require FUMURI_ROOT . '/app/routes.php')($router);

$match = $router->match($req->method, $req->path);
if ($match !== null && $req->trailingSlash && $req->method === 'GET' && !$isAdmin) {
    // URL canonic fara slash final (campaniile, rezolvate mai jos, folosesc slash final).
    Response::redirect(url($req->path) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
}
if ($match === null) {
    // Pagini de continut si campanii cu URL de prim nivel: /platouri-craciun, /termeni-si-conditii
    $match = \Fumuri\Controllers\PageController::resolve($req);
}
if ($match === null) {
    if ($isAdmin && !Auth::check()) {
        Response::redirect(admin_url('login'));
    }
    Response::notFound();
}
[$handler, $params, $mw] = $match;
$req->params = $params;

// ------------------------------------------------------------------ Middleware
foreach ($mw as $rule) {
    if ($rule === 'admin') {
        if (!Auth::check()) {
            if ($req->wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Sesiunea a expirat. Autentifică-te din nou.'], 401);
            }
            Session::set('admin_return', $req->rawPath);
            Response::redirect(admin_url('login'));
        }
        // 2FA obligatoriu (daca este activat din Securitate).
        $u = Auth::user();
        if (\Fumuri\Core\Settings::bool('security.require_2fa') && !(int)$u['totp_enabled']
            && !str_starts_with($req->path, '/control/profil') && $req->path !== '/control/logout') {
            Session::flash('warning', 'Activează autentificarea în doi pași pentru a continua.');
            Response::redirect(admin_url('profil'));
        }
    } elseif (str_starts_with($rule, 'perm:')) {
        if (!Auth::can(substr($rule, 5))) {
            http_response_code(403);
            echo View::render('admin/forbidden', ['title' => 'Acces restricționat'], 'layouts/admin');
            exit;
        }
    } elseif ($rule === 'api') {
        if ($req->isPost() && !$req->sameOrigin()) {
            Response::json(['ok' => false, 'error' => 'Cerere respinsă.'], 403);
        }
    }
}
// CSRF: toate cererile POST, cu exceptia API-ului same-origin si a webhook-urilor semnate.
if ($req->isPost() && !in_array('api', $mw, true) && !in_array('nocsrf', $mw, true)) {
    // Un formular mai mare decat limita serverului (post_max_size) ajunge gol: explicam cauza reala.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
        Session::flash('error', 'Fișierul trimis depășește limita serverului (' . ini_get('post_max_size') . '). Alege un fișier mai mic sau mărește limita din cPanel (MultiPHP INI Editor).');
        Response::redirect($_SERVER['HTTP_REFERER'] ?? ($isAdmin ? admin_url() : url('/')));
    }
    if (!Csrf::check($req)) {
        if ($req->wantsJson()) {
            Response::json(['ok' => false, 'error' => 'Sesiunea a expirat. Reîncarcă pagina.'], 419);
        }
        Session::flash('error', 'Sesiunea a expirat. Te rugăm să trimiți din nou formularul.');
        Response::redirect($_SERVER['HTTP_REFERER'] ?? ($isAdmin ? admin_url() : url('/')));
    }
}

if (!$isAdmin && $req->method === 'GET') {
    \Fumuri\Services\Orders::lazyMaintenance();
}

[$class, $method] = $handler;
$out = (new $class())->$method($req);
if (is_string($out)) {
    header('Content-Type: text/html; charset=utf-8');
    echo $out;
}
