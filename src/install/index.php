<?php
/**
 * FUMURI - installer web.
 * Ruleaza o singura data: dupa crearea fisierului storage/config.php installerul refuza orice cerere.
 */
declare(strict_types=1);

define('FUMURI_ROOT', dirname(__DIR__));

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Robots-Tag: noindex, nofollow');

function h(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443 ? 'https' : 'http';
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');
$detectedUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath;

function page(string $title, string $body, int $step = 0): never
{
    $steps = ['Verificare server', 'Baza de date', 'Site și administrator', 'Instalare'];
    echo '<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        . '<title>' . h($title) . ' – Instalare FUMURI</title><style>'
        . '*{box-sizing:border-box}body{margin:0;font:17px/1.55 "Segoe UI",system-ui,-apple-system,Arial,sans-serif;color:#1b1715;background:#141110;padding:24px 14px 48px}'
        . '.box{max-width:720px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 30px 80px -20px rgba(0,0,0,.7)}'
        . 'header{background:#141110;color:#f3eadb;padding:22px 28px;border-bottom:3px solid #c41f10}header strong{letter-spacing:.3em;font-size:22px}header span{display:block;color:#a39a90;font-size:14px;margin-top:2px}'
        . 'main{padding:26px 28px 30px}h1{font-size:24px;margin:0 0 14px;line-height:1.25}h2{font-size:18px;margin:22px 0 8px}p{margin:0 0 12px}'
        . 'ol.steps{display:flex;gap:6px;list-style:none;padding:0;margin:0 0 22px;font-size:13.5px}ol.steps li{flex:1;padding:7px 8px;border-radius:5px;background:#f1ebe0;color:#6e655e;text-align:center}ol.steps li.on{background:#141110;color:#fff;font-weight:600}ol.steps li.done{background:#e2f1e4;color:#1f6b32}'
        . 'label{display:block;font-weight:600;font-size:15px;margin:14px 0 4px}input[type=text],input[type=password],input[type=email],input[type=url],input[type=number]{width:100%;min-height:44px;padding:9px 12px;border:1px solid #b9ad9c;border-radius:6px;font:inherit}'
        . 'input:focus{outline:none;border-color:#a3130d;box-shadow:0 0 0 3px rgba(163,19,13,.18)}.hint{font-size:14px;color:#6e655e;margin:4px 0 0}'
        . '.row{display:grid;gap:0 16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}'
        . 'button,.btn{display:inline-block;margin-top:22px;min-height:48px;padding:11px 24px;border:0;border-radius:6px;background:#a3130d;color:#fff;font:600 17px/1.2 inherit;cursor:pointer;text-decoration:none}button:hover,.btn:hover{background:#7d0c08}'
        . '.alert{padding:12px 16px;border-radius:6px;margin:0 0 16px;border:1px solid}.err{background:#fbe3df;border-color:#e7b3ac;color:#7d0c08}.ok{background:#e2f1e4;border-color:#b3d6b8;color:#144a22}.warn{background:#fbeecb;border-color:#e6cf8d;color:#5e3d00}'
        . 'table{width:100%;border-collapse:collapse;margin:6px 0 4px}td{padding:8px 4px;border-bottom:1px solid #ebe4d8;vertical-align:top}td:last-child{text-align:right;white-space:nowrap;font-weight:600}'
        . '.y{color:#1f6b32}.n{color:#a3130d}.o{color:#8a5a00}code{background:#f1ebe0;padding:1px 5px;border-radius:3px;font-size:.92em}.check{display:flex;gap:9px;align-items:flex-start;font-weight:500;margin-top:14px}.check input{width:18px;height:18px;margin-top:3px}'
        . '</style></head><body><div class="box"><header><strong>FUMURI</strong><span>Instalarea platformei</span></header><main>';
    if ($step > 0) {
        echo '<ol class="steps">';
        foreach ($steps as $i => $s) {
            echo '<li class="' . ($i + 1 === $step ? 'on' : ($i + 1 < $step ? 'done' : '')) . '">' . ($i + 1) . '. ' . h($s) . '</li>';
        }
        echo '</ol>';
    }
    echo '<h1>' . h($title) . '</h1>' . $body . '</main></div></body></html>';
    exit;
}

// ------------------------------------------------------------ deja instalat?
if (is_file(FUMURI_ROOT . '/storage/config.php') || is_file(FUMURI_ROOT . '/storage/installed.lock')) {
    http_response_code(403);
    page('Aplicația este deja instalată', '<p>Installerul este dezactivat. Din motive de securitate, nu poate fi rulat din nou.</p>'
        . '<p>Pentru o reinstalare completă trebuie șterse manual fișierele <code>storage/config.php</code> și <code>storage/installed.lock</code> (prin File Manager sau FTP).</p>'
        . '<a class="btn" href="' . h($basePath . '/') . '">Mergi la site</a> &nbsp; <a class="btn" href="' . h($basePath . '/control') . '">Control Center</a>');
}

if (PHP_VERSION_ID < 80300) {
    page('Versiune PHP prea veche', '<div class="alert err">FUMURI necesită PHP 8.3 sau mai nou. Serverul rulează PHP ' . h(PHP_VERSION) . '.</div>'
        . '<p>În cPanel deschide <strong>Select PHP Version</strong> (sau <strong>MultiPHP Manager</strong>), alege PHP 8.3 pentru acest domeniu, apoi reîncarcă pagina.</p>');
}
if (!is_file(FUMURI_ROOT . '/vendor/autoload.php')) {
    page('Pachet incomplet', '<div class="alert err">Lipsește directorul <code>vendor/</code>. Arhiva de instalare nu a fost dezarhivată complet.</div><p>Încarcă din nou arhiva <code>FUMURI-v…-install.zip</code> și dezarhiveaz-o integral în directorul site-ului.</p>');
}
require FUMURI_ROOT . '/vendor/autoload.php';

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Db;
use Fumuri\Core\Migrator;
use Fumuri\Services\Setup;

session_name('fumuri_install');
session_set_cookie_params(['lifetime' => 0, 'path' => ($basePath ?: '') . '/', 'secure' => $scheme === 'https', 'httponly' => true, 'samesite' => 'Strict']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$csrf = '<input type="hidden" name="_csrf" value="' . h($_SESSION['csrf']) . '">';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($isPost && !hash_equals($_SESSION['csrf'], (string)($_POST['_csrf'] ?? ''))) {
    http_response_code(419);
    page('Sesiune expirată', '<p>Reîncarcă pagina și încearcă din nou.</p><a class="btn" href="' . h($basePath . '/install/') . '">Reîncepe</a>');
}
$step = $isPost ? (int)($_POST['step'] ?? 1) : 1;
$self = $basePath . '/install/';

// ------------------------------------------------------------ cerinte
function requirements(): array
{
    $problems = Setup::ensureDirs(FUMURI_ROOT);
    $gd = function_exists('gd_info') ? gd_info() : [];
    $rows = [
        ['PHP 8.3 sau mai nou', PHP_VERSION_ID >= 80300, PHP_VERSION, true],
        ['Extensia pdo_mysql (baza de date)', extension_loaded('pdo_mysql'), '', true],
        ['Extensia mbstring', extension_loaded('mbstring'), '', true],
        ['Extensia json', extension_loaded('json'), '', true],
        ['Extensia curl (plăți online)', extension_loaded('curl'), '', true],
        ['Extensia openssl', extension_loaded('openssl'), '', true],
        ['Extensia sodium (criptare, verificarea actualizărilor)', extension_loaded('sodium'), '', true],
        ['Extensia zip (backup și actualizări)', class_exists('ZipArchive'), '', true],
        ['Extensia fileinfo (validarea fișierelor încărcate)', extension_loaded('fileinfo'), '', true],
        ['Extensia gd (prelucrarea fotografiilor)', extension_loaded('gd'), '', true],
        ['GD cu suport WebP', !empty($gd['WebP Support']), 'recomandat', false],
        ['Extensia intl', extension_loaded('intl'), 'recomandat', false],
        ['Extensia exif (orientarea fotografiilor)', extension_loaded('exif'), 'recomandat', false],
        ['Drept de scriere în storage/ și uploads/', !$problems, $problems ? 'de corectat: ' . implode(', ', $problems) : '', true],
    ];
    $ok = true;
    foreach ($rows as $r) {
        if ($r[3] && !$r[1]) {
            $ok = false;
        }
    }
    return [$rows, $ok];
}

[$reqRows, $reqOk] = requirements();
$error = null;

// ------------------------------------------------------------ pasul 2: baza de date (validare)
if ($isPost && $step === 3) {
    $db = [
        'host' => trim((string)($_POST['db_host'] ?? 'localhost')) ?: 'localhost',
        'port' => max(1, min(65535, (int)($_POST['db_port'] ?? 3306))),
        'name' => trim((string)($_POST['db_name'] ?? '')),
        'user' => trim((string)($_POST['db_user'] ?? '')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
    ];
    try {
        if ($db['name'] === '' || $db['user'] === '' || !preg_match('/^[A-Za-z0-9_.\-]+$/', $db['host']) || !preg_match('/^[A-Za-z0-9_\-$]+$/', $db['name'])) {
            throw new RuntimeException('Completează numele bazei de date și utilizatorul (fără spații sau caractere speciale).');
        }
        $conn = new Db($db);
        $ver = (string)$conn->val('SELECT VERSION()');
        $conn->pdo->exec('CREATE TABLE IF NOT EXISTS `_fumuri_install_test` (id INT) ENGINE=InnoDB');
        $conn->pdo->exec('DROP TABLE `_fumuri_install_test`');
        $existing = (bool)$conn->tableExists('migrations') || (bool)$conn->tableExists('orders');
        if ($existing && empty($_POST['keep_existing'])) {
            $_SESSION['db_existing'] = true;
            throw new RuntimeException('Baza de date conține deja o instalare FUMURI. Bifează opțiunea de mai jos pentru a o păstra (datele existente rămân neschimbate, se aplică doar migrațiile lipsă) sau alege o bază de date goală.');
        }
        $_SESSION['db'] = $db;
        $_SESSION['db_version'] = $ver;
    } catch (Throwable $e) {
        $error = $e instanceof PDOException ? 'Conexiunea a eșuat. Verifică numele bazei de date, utilizatorul și parola (în cPanel: MySQL Databases; utilizatorul trebuie adăugat la baza de date cu toate privilegiile). Detaliu: ' . preg_replace('/\(using password: (YES|NO)\)/', '', $e->getMessage()) : $e->getMessage();
        $step = 2;
    }
}

// ------------------------------------------------------------ pasul 4: instalare
if ($isPost && $step === 4) {
    $in = [
        'url' => rtrim(trim((string)($_POST['app_url'] ?? '')), '/'),
        'name' => trim((string)($_POST['admin_name'] ?? '')),
        'email' => mb_strtolower(trim((string)($_POST['admin_email'] ?? ''))),
        'pass' => (string)($_POST['admin_pass'] ?? ''),
        'pass2' => (string)($_POST['admin_pass2'] ?? ''),
    ];
    try {
        if (empty($_SESSION['db'])) {
            throw new RuntimeException('Datele bazei de date s-au pierdut. Reia instalarea de la pasul 2.');
        }
        $p = parse_url($in['url']);
        if (!$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) {
            throw new RuntimeException('Adresa site-ului trebuie să fie de forma https://restaurantfumuri.ro');
        }
        if (mb_strlen($in['name']) < 2) {
            throw new RuntimeException('Scrie numele administratorului.');
        }
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresa de email a administratorului nu este validă.');
        }
        if ($in['pass'] !== $in['pass2']) {
            throw new RuntimeException('Cele două parole nu coincid.');
        }
        if ($err = Auth::passwordError($in['pass'])) {
            throw new RuntimeException($err);
        }
        if (Setup::ensureDirs(FUMURI_ROOT)) {
            throw new RuntimeException('Directoarele storage/ și uploads/ trebuie să permită scrierea (permisiuni 755).');
        }
        @set_time_limit(180);
        $config = [
            'db' => $_SESSION['db'],
            'app_url' => $in['url'],
            'app_key' => bin2hex(random_bytes(32)),
            'debug' => false,
            'force_https' => ($p['scheme'] === 'https'),
            'installed_at' => date('c'),
        ];
        App::boot($config);
        $conn = new Db($config['db']);
        App::setDb($conn);
        // 1) structura si datele initiale  2) contul de administrator  3) abia apoi fisierul de configurare
        $done = (new Migrator($conn))->migrate();
        Setup::createAdmin($conn, $in['name'], $in['email'], $in['pass'], 'owner');
        Setup::writeConfig(FUMURI_ROOT, $config);
        file_put_contents(FUMURI_ROOT . '/storage/installed.lock', date('c') . "\n");
        $_SESSION = [];
        session_destroy();
        $base = (string)($p['path'] ?? '');
        page('Instalare finalizată', '<div class="alert ok">FUMURI ' . h(App::version()) . ' a fost instalat. ' . count($done) . ' migrații aplicate.</div>'
            . '<p>Installerul este acum dezactivat. Pentru siguranță suplimentară poți șterge directorul <code>install/</code> din File Manager.</p>'
            . '<h2>Ce urmează</h2><ol><li>Intră în <strong>Control Center</strong> cu emailul și parola alese.</li>'
            . '<li>Parcurge lista <strong>„Înainte de lansare”</strong> din panoul principal: datele firmei, programul, intervalele de ridicare, emailul, plățile.</li>'
            . '<li>Verifică produsele și activează campania de Crăciun când totul este pregătit.</li></ol>'
            . '<a class="btn" href="' . h($in['url'] . '/control') . '">Deschide Control Center</a>');
    } catch (Throwable $e) {
        $error = $e instanceof PDOException ? 'Eroare la baza de date: ' . $e->getMessage() : $e->getMessage();
        $step = 3;
    }
}

$alert = $error ? '<div class="alert err" role="alert">' . h($error) . '</div>' : '';

// ------------------------------------------------------------ afisarea pasilor
if ($step <= 1 || !$reqOk) {
    $t = '<p>Înainte de instalare verificăm dacă serverul are tot ce îi trebuie.</p><table>';
    foreach ($reqRows as [$label, $ok, $note, $required]) {
        $t .= '<tr><td>' . h($label) . '</td><td class="' . ($ok ? 'y' : ($required ? 'n' : 'o')) . '">' . ($ok ? 'OK' : ($required ? 'LIPSEȘTE' : 'lipsește')) . ($note !== '' ? ' <span style="font-weight:400;color:#6e655e">(' . h($note) . ')</span>' : '') . '</td></tr>';
    }
    $t .= '</table>';
    if (!$reqOk) {
        $t .= '<div class="alert err" style="margin-top:14px">Rezolvă punctele marcate „LIPSEȘTE”, apoi reîncarcă pagina. Extensiile PHP se activează din cPanel → <strong>Select PHP Version → Extensions</strong>.</div>'
            . '<a class="btn" href="' . h($self) . '">Verifică din nou</a>';
    } else {
        $t .= '<p class="hint" style="margin-top:12px">Site-ul are nevoie și de <code>mod_rewrite</code> cu fișiere <code>.htaccess</code> active (standard pe hostingul cPanel).</p>'
            . '<form method="post" action="' . h($self) . '">' . $csrf . '<input type="hidden" name="step" value="2"><button type="submit">Continuă</button></form>';
    }
    page('Verificarea serverului', $t, 1);
}

if ($step === 2) {
    $d = $_SESSION['db'] ?? [];
    $val = static fn(string $k, string $def = '') => h($_POST[$k] ?? ($d[str_replace('db_', '', $k)] ?? $def));
    $f = $alert . '<p>Creează din cPanel (<strong>MySQL Databases</strong>) o bază de date și un utilizator cu <strong>toate privilegiile</strong> pe ea, apoi completează datele aici.</p>'
        . '<form method="post" action="' . h($self) . '" autocomplete="off">' . $csrf . '<input type="hidden" name="step" value="3">'
        . '<div class="row"><div><label for="db_name">Numele bazei de date</label><input type="text" id="db_name" name="db_name" value="' . $val('db_name') . '" required placeholder="cont_fumuri"></div>'
        . '<div><label for="db_user">Utilizator</label><input type="text" id="db_user" name="db_user" value="' . $val('db_user') . '" required placeholder="cont_fumuri"></div></div>'
        . '<label for="db_pass">Parola utilizatorului</label><input type="password" id="db_pass" name="db_pass" autocomplete="new-password">'
        . '<div class="row"><div><label for="db_host">Server</label><input type="text" id="db_host" name="db_host" value="' . $val('db_host', 'localhost') . '" required><p class="hint">De obicei <code>localhost</code>.</p></div>'
        . '<div><label for="db_port">Port</label><input type="number" id="db_port" name="db_port" value="' . $val('db_port', '3306') . '" required></div></div>'
        . (!empty($_SESSION['db_existing']) ? '<label class="check"><input type="checkbox" name="keep_existing" value="1"> <span>Păstrează instalarea FUMURI existentă în această bază de date (datele nu se șterg).</span></label>' : '')
        . '<button type="submit">Testează conexiunea și continuă</button></form>';
    page('Baza de date', $f, 2);
}

if ($step === 3) {
    $f = $alert . '<div class="alert ok">Conexiune reușită' . (!empty($_SESSION['db_version']) ? ' (' . h($_SESSION['db_version']) . ')' : '') . '.</div>'
        . '<form method="post" action="' . h($self) . '" autocomplete="off">' . $csrf . '<input type="hidden" name="step" value="4">'
        . '<h2>Site</h2><label for="app_url">Adresa site-ului</label><input type="url" id="app_url" name="app_url" value="' . h($_POST['app_url'] ?? $detectedUrl) . '" required>'
        . '<p class="hint">Fără slash la final. Folosește <code>https://</code> dacă certificatul SSL este activ (recomandat: activează AutoSSL din cPanel înainte de lansare).</p>'
        . ($scheme !== 'https' ? '<div class="alert warn" style="margin-top:10px">Instalezi prin HTTP. Parola administratorului este transmisă necriptat. Activează SSL și reinstalează sau schimbă parola după activarea HTTPS.</div>' : '')
        . '<h2>Cont de administrator (proprietar)</h2>'
        . '<div class="row"><div><label for="admin_name">Nume</label><input type="text" id="admin_name" name="admin_name" value="' . h($_POST['admin_name'] ?? '') . '" required></div>'
        . '<div><label for="admin_email">Email</label><input type="email" id="admin_email" name="admin_email" value="' . h($_POST['admin_email'] ?? '') . '" required autocomplete="username"></div></div>'
        . '<div class="row"><div><label for="admin_pass">Parolă</label><input type="password" id="admin_pass" name="admin_pass" required minlength="12" autocomplete="new-password"><p class="hint">Minimum 12 caractere, cu litere mici, litere mari și cifre.</p></div>'
        . '<div><label for="admin_pass2">Repetă parola</label><input type="password" id="admin_pass2" name="admin_pass2" required minlength="12" autocomplete="new-password"></div></div>'
        . '<p class="hint" style="margin-top:14px">La instalare se creează tabelele și se încarcă meniul FUMURI (produse, prețuri, gramaje), paginile-model și campaniile de Crăciun și Revelion în stare <strong>inactivă</strong>. Le activezi din Control Center după verificare.</p>'
        . '<button type="submit">Instalează FUMURI</button></form>';
    page('Site și administrator', $f, 3);
}

page('Instalare', '<a class="btn" href="' . h($self) . '">Reîncepe</a>', 1);
