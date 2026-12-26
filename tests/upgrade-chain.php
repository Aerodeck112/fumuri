<?php
/**
 * Test de actualizare reala, in lant: instaleaza v1.0.0 din arhiva de instalare originala (luata din istoricul git),
 * apoi aplica pe rand pachetele de actualizare din dist/ (1.1.0 → … → versiunea curenta) prin Control Center,
 * exact cum o face administratorul. Verifica dupa fiecare pas versiunea, migratiile, pastrarea datelor si site-ul.
 *
 *   php tests/upgrade-chain.php
 */
declare(strict_types=1);

$repo = dirname(__DIR__);
$work = '/tmp/fumuri-upgrade';
$site = $work . '/site';
$base = 'http://127.0.0.1:8096';
$pass = 'Parola-Lant-2026';
$ok = 0;
$fail = 0;
$check = static function (bool $cond, string $what, string $detail = '') use (&$ok, &$fail): void {
    $cond ? $ok++ : $fail++;
    echo ($cond ? "  \033[32m✓\033[0m " : "  \033[31m✗\033[0m ") . $what . (!$cond && $detail !== '' ? "\n      " . $detail : '') . "\n";
};
$sh = static fn(string $c): string => (string)shell_exec($c . ' 2>&1');

$sh("rm -rf $work && mkdir -p $site");
$sh('git -C ' . escapeshellarg($repo) . ' show 5753492:dist/FUMURI-v1.0.0-install.zip > ' . $work . '/install-1.0.0.zip');
$sh("cd $site && unzip -q $work/install-1.0.0.zip");
$pdo = new PDO('mysql:host=127.0.0.1', 'fumuri', 'devpass', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('DROP DATABASE IF EXISTS fumuri_upgrade');
$pdo->exec('CREATE DATABASE fumuri_upgrade CHARACTER SET utf8mb4');
$proc = proc_open(['php', '-S', '127.0.0.1:8096', '-t', $site, $repo . '/tools/dev-router.php'], [0 => ['pipe', 'r'], 1 => ['file', $work . '/server.log', 'a'], 2 => ['file', $work . '/server.log', 'a']], $pp, null,
    ['PHP_CLI_SERVER_WORKERS' => '4', 'PATH' => getenv('PATH')]);
usleep(900000);

$jar = $work . '/jar.txt';
$http = static function (string $method, string $path, array|null $fields = null) use ($base, $jar): array {
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar, CURLOPT_HTTPHEADER => ['Origin: ' . $base], CURLOPT_TIMEOUT => 180]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        $hasFile = (bool)array_filter($fields ?? [], static fn($v) => $v instanceof CURLFile);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields ?? []));
    }
    $raw = (string)curl_exec($ch);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => substr($raw, $hs), 'location' => preg_match('/^Location:\s*(.+)$/mi', substr($raw, 0, $hs), $m) ? trim($m[1]) : ''];
};
$csrf = static fn(string $html): string => preg_match('/name="_csrf" value="([^"]+)"/', $html, $m) ? $m[1] : '';
$version = static fn(): string => trim((string)shell_exec('php -r ' . escapeshellarg('echo require "' . $site . '/app/version.php";')));

echo "\n\033[1mInstalare v1.0.0 din arhiva originală\033[0m\n";
$p = $http('GET', '/install/');
$t = $csrf($p['body']);
$http('POST', '/install/', ['_csrf' => $t, 'step' => 2]);
$http('POST', '/install/', ['_csrf' => $t, 'step' => 3, 'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_name' => 'fumuri_upgrade', 'db_user' => 'fumuri', 'db_pass' => 'devpass']);
$r = $http('POST', '/install/', ['_csrf' => $t, 'step' => 4, 'app_url' => $base, 'admin_name' => 'Proprietar', 'admin_email' => 'owner@fumuri.test', 'admin_pass' => $pass, 'admin_pass2' => $pass]);
$check(str_contains($r['body'], 'Instalare finalizată') && $version() === '1.0.0', 'v1.0.0 instalată prin installerul web');
$pdo->exec('USE fumuri_upgrade');
$val = static fn(string $sql) => $pdo->query($sql)->fetchColumn();

// date reale care trebuie sa supravietuiasca tuturor actualizarilor
$pdo->exec("INSERT INTO customers (email, name, phone, created_at) VALUES ('client.vechi@example.com', 'Client Vechi', '0749841894', NOW())");
$pdo->exec("UPDATE products SET price_cents = 18900 WHERE slug = 'southern-combo'");
$pdo->exec("UPDATE campaigns SET is_active = 1, order_deadline = '2026-12-21 20:00:00' WHERE slug = 'platouri-craciun'"); // campania activata de administrator, cu termenul-limita trecut
$xmasActive = 1;
$pdo->exec("INSERT INTO settings (`key`, `value`, updated_at) VALUES ('business.address', '\"Adresa de test 1\"', NOW()) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
file_put_contents($site . '/uploads/media/marker-client.txt', 'fisier incarcat de client');
$cfg = md5_file($site . '/storage/config.php');
$products = (int)$val('SELECT COUNT(*) FROM products');

$p = $http('GET', '/control/login');
$http('POST', '/control/login', ['_csrf' => $csrf($p['body']), 'email' => 'owner@fumuri.test', 'password' => $pass]);
$check($http('GET', '/control')['code'] === 200, 'Autentificare în Control Center');

$packages = glob($repo . '/dist/FUMURI-v*-update.zip');
usort($packages, static fn($a, $b) => version_compare(preg_replace('/.*-v([\d.]+)-update\.zip/', '$1', $a), preg_replace('/.*-v([\d.]+)-update\.zip/', '$1', $b)));
foreach ($packages as $pkg) {
    $to = preg_replace('/.*-v([\d.]+)-update\.zip/', '$1', $pkg);
    $from = $version();
    echo "\n\033[1mActualizare $from → $to\033[0m (" . basename($pkg) . ")\n";
    $page = $http('GET', '/control/actualizari');
    $http('POST', '/control/actualizari/incarca', ['_csrf' => $csrf($page['body']), 'package' => new CURLFile($pkg, 'application/zip', basename($pkg))]);
    $page = $http('GET', '/control/actualizari');
    $check(is_file($site . '/storage/updates/pending.zip') && str_contains($page['body'], $to), 'Pachetul este acceptat (semnătură și integritate verificate)', mb_substr(trim(strip_tags($page['body'])), 0, 300));
    $http('POST', '/control/actualizari/aplica', ['_csrf' => $csrf($page['body']), 'current' => $pass]);
    $check($version() === $to, "Versiunea instalată este $to", 'versiune: ' . $version());
    $check($val("SELECT status FROM update_log ORDER BY id DESC LIMIT 1") === 'success' && !is_file($site . '/storage/maintenance.flag'), 'Actualizare consemnată ca reușită; mentenanța este oprită la final');
    $pendingMig = trim($sh('cd ' . $site . ' && php -r ' . escapeshellarg('define("FUMURI_ROOT", "' . $site . '"); require "vendor/autoload.php"; \Fumuri\Core\App::boot(require "storage/config.php"); echo count((new \Fumuri\Core\Migrator(\Fumuri\Core\App::db()))->pending());')));
    $check($pendingMig === '0', 'Toate migrațiile au fost aplicate', 'restante: ' . $pendingMig);
    if ($to === '1.9.0') {
        $products += 12; // 13 preparate de Craciun adaugate, produsul provizoriu "Ciolan afumat" inlocuit
    }
    if ($to === '1.10.0') {
        $products += 3; // cele trei garnituri din oferta de Revelion
    }
    if ($to === '1.10.1') {
        $xmasActive = 0; // campania de Craciun, incheiata, este scoasa de pe site
    }
    $check((int)$val("SELECT price_cents FROM products WHERE slug = 'southern-combo'") === 18900 && (int)$val('SELECT COUNT(*) FROM products') === $products
        && $val("SELECT name FROM customers WHERE email = 'client.vechi@example.com'") === 'Client Vechi' && $val("SELECT `value` FROM settings WHERE `key` = 'business.address'") === '"Adresa de test 1"'
        && (int)$val("SELECT is_active FROM campaigns WHERE slug = 'platouri-craciun'") === $xmasActive && (int)$val("SELECT is_active FROM campaigns WHERE slug = 'platouri-revelion'") === 0
        && is_file($site . '/uploads/media/marker-client.txt') && md5_file($site . '/storage/config.php') === $cfg, 'Prețul modificat, clientul, setările, starea campaniilor, fișierele încărcate și configurația au rămas neatinse');
    $bad = [];
    foreach (array_merge(['/', '/meniu', '/contact', '/cos', '/sitemap.xml', '/control', '/control/comenzi', '/control/produse', '/control/actualizari'], $xmasActive ? ['/platouri-craciun/'] : []) as $u) {
        $r = $http('GET', $u);
        if ($r['code'] !== 200 || preg_match('/Fatal error|Uncaught|Warning<\/b>/', $r['body'])) {
            $bad[] = $u . ' → ' . $r['code'];
        }
    }
    $check(!$bad, 'Site-ul și Control Center funcționează după actualizare', implode(', ', $bad));
}

echo "\n\033[1mVersiunea finală\033[0m\n";
$final = trim((string)(require $repo . '/src/app/version.php'));
$check($version() === $final, "Instalarea actualizată în lanț a ajuns la versiunea curentă ($final)");
$tablesChain = $pdo->query('SELECT table_name, GROUP_CONCAT(CONCAT(column_name, ":", column_type) ORDER BY ordinal_position) FROM information_schema.columns WHERE table_schema = "fumuri_upgrade" GROUP BY table_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$tablesDev = $pdo->query('SELECT table_name, GROUP_CONCAT(CONCAT(column_name, ":", column_type) ORDER BY ordinal_position) FROM information_schema.columns WHERE table_schema = "fumuri_test" GROUP BY table_name')->fetchAll(PDO::FETCH_KEY_PAIR);
if ($tablesDev) {
    $diff = array_merge(array_keys(array_diff_key($tablesDev, $tablesChain)), array_keys(array_diff_key($tablesChain, $tablesDev)), array_keys(array_filter($tablesChain, static fn($v, $k) => isset($tablesDev[$k]) && $tablesDev[$k] !== $v, ARRAY_FILTER_USE_BOTH)));
    $check(!$diff, 'Structura bazei de date după actualizările în lanț este identică cu cea a unei instalări noi (' . count($tablesChain) . ' tabele)', implode(', ', $diff));
}
foreach (['/club' => 404, '/rezervari' => 404, '/catering' => 404, '/meat-atlas' => 200, '/control/club' => 200, '/control/mentenanta' => 200, '/control/rezervari' => 200, '/control/catering' => 200] as $u => $code) {
    $r = $http('GET', $u);
    $check($r['code'] === $code, "$u → $code" . ($code === 404 ? ' (modul oprit implicit)' : ''), 'cod ' . $r['code']);
}

// v1.11.0: SEO si asistenti AI ajung prin actualizare (cheie IndexNow, robots.txt, llms.txt, intrebari frecvente).
$inKey = (string)json_decode((string)$pdo->query("SELECT value FROM fumuri_upgrade.settings WHERE `key` = 'seo.indexnow_key'")->fetchColumn(), true);
$check((bool)preg_match('/^[a-f0-9]{32}$/', $inKey) && trim($http('GET', '/indexnow-' . $inKey . '.txt')['body']) === $inKey, 'Actualizarea 1.11.0 a generat cheia IndexNow și fișierul ei răspunde');
$rb = $http('GET', '/robots.txt')['body'];
$lt = $http('GET', '/llms.txt');
$check(str_contains($rb, 'User-agent: OAI-SearchBot') && str_contains($rb, 'User-agent: GPTBot') && str_contains($rb, 'Disallow: /control') && !preg_match('/^Disallow: \/$/m', $rb), 'robots.txt permite explicit roboții asistenților AI pe paginile publice');
$check($lt['code'] === 200 && str_starts_with($lt['body'], '# FUMURI') && str_contains($lt['body'], '/meniu') && str_contains($http('GET', '/llms-full.txt')['body'], ' lei'), 'Rezumatul pentru asistenții AI (llms.txt) și meniul complet răspund după actualizare');
$hm = $http('GET', '/')['body'];
$check(str_contains($hm, '"@type":"FAQPage"') && str_contains($hm, 'band--faq'), 'Prima pagină are întrebările frecvente și datele structurate după actualizare');

$winterSeason = (int)date('n') === 12 || date('md') <= '0115';
$check(str_contains($hm, 'is-winter') === $winterSeason && is_file($site . '/assets/app.js') && count(glob($site . '/assets/chunks/snow-*.js') ?: []) === 1 && count(glob($site . '/assets/chunks/motion-*.js') ?: []) >= 1,
    'Decorul de iarnă a ajuns prin actualizare (activ doar în sezon), cu scripturile lui');
foreach (glob($site . '/assets/chunks/*.js') ?: [] as $chunk) {
    $chunks[] = basename($chunk);
}
preg_match_all('#chunks/([a-z]+-[A-Z0-9]+\.js)#', (string)file_get_contents($site . '/assets/app.js'), $refs);
$check(!array_diff(array_unique($refs[1]), $chunks ?? []), 'Toate bucățile de script cerute de app.js există după actualizare', implode(',', array_diff(array_unique($refs[1]), $chunks ?? [])));

// v1.10.0: oferta de Revelion ajunge si pe un site instalat la 1.0.0 (preparatele de Craciun + 3 garnituri in campanie).
$nyeRows = $pdo->query("SELECT p.slug, p.price_cents, p.unit_type, p.weight_grams FROM fumuri_upgrade.campaign_products cp JOIN fumuri_upgrade.products p ON p.id = cp.product_id JOIN fumuri_upgrade.campaigns c ON c.id = cp.campaign_id WHERE c.slug = 'platouri-revelion' ORDER BY cp.sort")->fetchAll(PDO::FETCH_ASSOC);
$nyeBySlug = array_column($nyeRows, null, 'slug');
$check(count($nyeRows) === 16 && (int)($nyeBySlug['brisket']['price_cents'] ?? 0) === 21900 && ($nyeBySlug['brisket']['unit_type'] ?? '') === 'kg'
    && (int)($nyeBySlug['varza-calita-cu-bacon']['price_cents'] ?? 0) === 1900 && (int)($nyeBySlug['piure-de-cartofi-cu-usturoi-copt-si-afumat']['price_cents'] ?? 0) === 1700
    && ($nyeBySlug['iahnie-de-fasole-in-stil-chicago']['unit_type'] ?? '') === 'portie' && (int)($nyeBySlug['iahnie-de-fasole-in-stil-chicago']['weight_grams'] ?? 0) === 200,
    'Actualizarea 1.10.0 a pus în campania de Revelion cele 13 preparate de Crăciun (la kilogram și la bucată) și cele 3 garnituri la 200 g (' . count($nyeRows) . ')');
$check((int)$pdo->query("SELECT COUNT(*) FROM fumuri_upgrade.content_translations t JOIN fumuri_upgrade.products p ON p.id = t.entity_id AND t.entity = 'product' WHERE p.slug = 'varza-calita-cu-bacon' AND t.field = 'name'")->fetchColumn() === 2,
    'Garniturile au primit traducerile în maghiară și engleză');
$check($pdo->query("SELECT intro_title FROM fumuri_upgrade.campaigns WHERE slug = 'platouri-revelion'")->fetchColumn() === 'Petrecerea ta, preparatele noastre'
    && (int)$pdo->query("SELECT is_active FROM fumuri_upgrade.campaigns WHERE slug = 'platouri-revelion'")->fetchColumn() === 0, 'Textele campaniei de Revelion vorbesc despre preparate; campania rămâne oprită până o pornește administratorul');

// v1.9.1: corecturile de aspect si de robustete ajung prin actualizare.
$cssChain = preg_replace('/\s+/', '', (string)file_get_contents($site . '/assets/admin.css'));
$check(str_contains($cssChain, '.is-bare.main{padding:0;max-width:none') && is_file($site . '/assets/manifest.json'), 'Actualizarea 1.9.1 a instalat foaia de stil corectată a Control Center (pagina de autentificare pe tot ecranul)');
$r = $http('GET', '/control/comenzi?p=99999999999999999999&status[]=1');
$check($r['code'] === 200, 'După actualizare, lista de comenzi suportă parametri neașteptați fără eroare', 'cod ' . $r['code']);

// v1.9.0: oferta de Craciun ajunge si pe un site instalat la 1.0.0 (produse, preturi, fotografii, campanie).
$xmasRows = $pdo->query("SELECT p.slug, p.price_cents, p.unit_type, p.image, p.is_active FROM fumuri_upgrade.campaign_products cp JOIN fumuri_upgrade.products p ON p.id = cp.product_id JOIN fumuri_upgrade.campaigns c ON c.id = cp.campaign_id JOIN fumuri_upgrade.categories cat ON cat.id = p.category_id WHERE c.slug = 'platouri-craciun' AND cat.kind = 'seasonal' ORDER BY cp.sort")->fetchAll(PDO::FETCH_ASSOC);
$bySlug = array_column($xmasRows, null, 'slug');
$check(count($xmasRows) === 13 && (int)($bySlug['brisket']['price_cents'] ?? 0) === 21900 && ($bySlug['brisket']['unit_type'] ?? '') === 'kg' && (int)($bySlug['thors-hammer']['price_cents'] ?? 0) === 39900 && (int)($bySlug['pastrav']['price_cents'] ?? 0) === 3400,
    'Actualizarea 1.9.0 a pus cele 13 preparate de Crăciun în campanie, cu prețurile din ofertă (' . count($xmasRows) . ')');
$missing = array_filter($xmasRows, static fn($r) => (string)$r['image'] === '' || !is_file($site . '/uploads/' . $r['image']));
$check(!$missing, 'Fotografiile preparatelor au fost instalate în uploads/ de actualizare (pachetul de actualizare nu scrie direct în uploads/)', implode(',', array_column($missing, 'slug')));
$check((int)$pdo->query("SELECT COUNT(*) FROM fumuri_upgrade.content_translations t JOIN fumuri_upgrade.products p ON p.id = t.entity_id AND t.entity = 'product' WHERE p.slug = 'obrajori-de-vita' AND t.field = 'name'")->fetchColumn() === 2,
    'Preparatele noi au primit traducerile în maghiară și engleză');
$check((int)$pdo->query("SELECT is_active FROM fumuri_upgrade.campaigns WHERE slug = 'platouri-craciun'")->fetchColumn() === 0 && $http('GET', '/platouri-craciun/')['code'] === 404
    && (int)$pdo->query("SELECT COUNT(*) FROM fumuri_upgrade.campaign_products cp JOIN fumuri_upgrade.campaigns c ON c.id = cp.campaign_id WHERE c.slug = 'platouri-craciun'")->fetchColumn() >= 13,
    'Actualizarea 1.10.1 a scos de pe site campania de Crăciun încheiată (rămasă activă până atunci), fără să îi șteargă preparatele');

// v1.8.0: un site instalat la 1.0.0 primeste, prin actualizari, toate traducerile implicite.
$trCount = $pdo->query("SELECT locale, COUNT(*) FROM fumuri_upgrade.content_translations GROUP BY locale")->fetchAll(PDO::FETCH_KEY_PAIR);
$check(($trCount['hu'] ?? 0) >= 200 && ($trCount['en'] ?? 0) >= 200, 'Actualizarea 1.8.0 a instalat traducerile de conținut pe site-ul vechi (HU ' . ($trCount['hu'] ?? 0) . ', EN ' . ($trCount['en'] ?? 0) . ')');
$locales = (string)$pdo->query("SELECT `value` FROM fumuri_upgrade.settings WHERE `key` = 'i18n.locales'")->fetchColumn();
if (str_contains($locales, 'hu') && str_contains($locales, 'en')) {
    $huMenu = $http('GET', '/hu/meniu');
    $enTerms = $http('GET', '/en/termeni-si-conditii');
    $check($huMenu['code'] === 200 && str_contains($huMenu['body'], 'Hasábburgonya') && !str_contains($huMenu['body'], 'Cartofi prăjiți'), 'Meniul în maghiară este tradus după actualizarea în lanț');
    $check($enTerms['code'] === 200 && str_contains($enTerms['body'], 'Terms and conditions') && str_contains($http('GET', '/en/smoke-lab')['body'], 'smoke ring'), 'Paginile juridice și paginile de brand în engleză sunt traduse după actualizarea în lanț');
}

proc_terminate($proc);
$sh('pkill -f "php -S 127.0.0.1:8096"');
$pdo->exec('DROP DATABASE fumuri_upgrade');
echo "\n" . ($fail ? "\033[31m$fail EȘUATE\033[0m" : "\033[32mTOATE VERIFICĂRILE AU TRECUT\033[0m") . ": $ok reușite, $fail eșuate\n";
exit($fail ? 1 : 0);
