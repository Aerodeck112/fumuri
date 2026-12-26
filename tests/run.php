<?php
/**
 * FUMURI - suita de teste automate pentru fluxurile comerciale si de securitate.
 *
 *   php tests/run.php            ruleaza toate testele
 *   php tests/run.php plati      ruleaza doar sectiunile al caror nume contine "plati"
 *
 * Testele ruleaza pe o COPIE a aplicatiei (in /tmp), cu o baza de date separata (fumuri_test),
 * un server PHP local si un server Stripe simulat. Nu ating instalarea de dezvoltare sau de productie.
 * Necesita: MariaDB/MySQL local cu utilizatorul fumuri/devpass avand drepturi pe bazele fumuri_%.
 */
declare(strict_types=1);

const SITE = '/tmp/fumuri-test/site';
const WORK = '/tmp/fumuri-test';
const BASE = 'http://127.0.0.1:8092';
const MOCK = 'http://127.0.0.1:8093';
const DBN = 'fumuri_test';
const ADMIN_EMAIL = 'owner@fumuri.test';
const ADMIN_PASS = 'Test-Owner-2026-Pass';
const WH_SECRET = 'whsec_test_0123456789abcdef0123456789abcdef';

$repo = dirname(__DIR__);
$only = $argv[1] ?? '';

// ------------------------------------------------------------------ infrastructura
final class T
{
    public static int $pass = 0;
    public static int $fail = 0;
    public static array $failures = [];
    public static array $report = [];
    public static string $section = '';

    public static function section(string $name): void
    {
        self::$section = $name;
        self::$report[$name] = [];
        echo "\n\033[1m" . $name . "\033[0m\n";
    }

    public static function ok(bool $cond, string $what, string $detail = ''): bool
    {
        if ($cond) {
            self::$pass++;
            echo "  \033[32m✓\033[0m $what\n";
        } else {
            self::$fail++;
            self::$failures[] = self::$section . ': ' . $what . ($detail !== '' ? ' — ' . $detail : '');
            echo "  \033[31m✗ $what\033[0m" . ($detail !== '' ? "\n      " . mb_substr($detail, 0, 400) : '') . "\n";
        }
        self::$report[self::$section][] = [$cond, $what];
        return $cond;
    }

    public static function eq(mixed $actual, mixed $expected, string $what): bool
    {
        return self::ok($actual == $expected, $what, 'așteptat ' . json_encode($expected, JSON_UNESCAPED_UNICODE) . ', obținut ' . json_encode($actual, JSON_UNESCAPED_UNICODE));
    }
}

final class Client
{
    public string $jar;
    public string $base;

    public function __construct(string $base = BASE)
    {
        $this->base = $base;
        $this->jar = tempnam(WORK . '/jars', 'j');
    }

    public function handle(string $method, string $path, array|string|null $body = null, array $headers = []): \CurlHandle
    {
        $ch = curl_init($this->base . $path);
        $hasOrigin = (bool)array_filter($headers, static fn($x) => stripos($x, 'origin:') === 0);
        $h = array_merge($hasOrigin ? [] : ['Origin: ' . $this->base], $headers);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 60,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : (string)$body);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
        return $ch;
    }

    public static function parse(\CurlHandle $ch, string $raw): array
    {
        $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $size);
        preg_match('/^Location:\s*(.+)$/mi', $head, $m);
        return ['code' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => substr($raw, $size), 'head' => $head, 'location' => trim($m[1] ?? '')];
    }

    public function req(string $method, string $path, array|string|null $body = null, array $headers = []): array
    {
        $ch = $this->handle($method, $path, $body, $headers);
        $raw = (string)curl_exec($ch);
        $r = self::parse($ch, $raw);
        curl_close($ch);
        return $r;
    }

    public function get(string $path, array $headers = []): array
    {
        return $this->req('GET', $path, null, $headers);
    }

    public function post(string $path, array $fields, array $headers = []): array
    {
        return $this->req('POST', $path, $fields, $headers);
    }

    public function json(string $path, array $data, array $headers = []): array
    {
        $r = $this->req('POST', $path, json_encode($data), array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers));
        $r['json'] = json_decode($r['body'], true) ?: [];
        return $r;
    }

    public static function csrf(string $html): string
    {
        return preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : '';
    }

    /** Autentificare in Control Center. */
    public function login(string $email = ADMIN_EMAIL, string $pass = ADMIN_PASS): array
    {
        $page = $this->get('/control/login');
        return $this->post('/control/login', ['_csrf' => self::csrf($page['body']), 'email' => $email, 'password' => $pass]);
    }

    /** POST in administrare cu token CSRF luat dintr-o pagina. */
    public function adminPost(string $path, array $fields, string $tokenPage = '/control/profil'): array
    {
        $page = $this->get($tokenPage);
        return $this->post($path, ['_csrf' => self::csrf($page['body'])] + $fields);
    }
}

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO('mysql:host=127.0.0.1;dbname=' . DBN . ';charset=utf8mb4', 'fumuri', 'devpass', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
function q(string $sql, array $p = []): array
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}
function val(string $sql, array $p = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($p);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}
function setv(string $key, mixed $value): void
{
    q('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$key, json_encode($value)]);
}
function sh(string $cmd): string
{
    return (string)shell_exec($cmd . ' 2>&1');
}
function resetLimits(): void
{
    q('DELETE FROM rate_limits');
}
/** Sterge comenzile si readuce contoarele la zero (intre sectiuni). */
function resetOrders(): void
{
    q('DELETE FROM coupon_redemptions');
    q('DELETE FROM payments');
    q('DELETE FROM orders');
    q('DELETE FROM webhook_events');
    q('UPDATE slots SET reserved_orders = 0, reserved_units = 0, is_blocked = 0, capacity_orders = 8, capacity_units = NULL');
    q('UPDATE order_days SET reserved_units = 0, is_blocked = 0, capacity_units = NULL');
    q('UPDATE campaign_products SET stock_sold = 0, stock_limit = NULL');
    q('UPDATE coupons SET used_count = 0');
    q("UPDATE products SET stock_mode = 'none', stock_qty = 0");
    resetLimits();
}

$pid = static fn(string $slug): int => (int)val('SELECT id FROM products WHERE slug = ?', [$slug]);

/**
 * Pune produse in cos si incarca pagina de finalizare.
 * @return array{client:Client,csrf:string,slots:int[],html:string}
 */
function prepare(array $items, ?int $campaignId, ?Client $c = null): array
{
    $c ??= new Client();
    foreach ($items as [$productId, $qty]) {
        $r = $c->json('/api/cart/add', ['product_id' => $productId, 'qty' => $qty, 'campaign_id' => $campaignId]);
        if (empty($r['json']['ok'])) {
            return ['client' => $c, 'csrf' => '', 'slots' => [], 'html' => '', 'error' => $r['json']['error'] ?? 'add failed'];
        }
    }
    $page = $c->get('/comanda');
    preg_match_all('/name="slot_id" value="(\d+)"(?![^>]*disabled)/', $page['body'], $m);
    return ['client' => $c, 'csrf' => Client::csrf($page['body']), 'slots' => array_map('intval', $m[1]), 'html' => $page['body']];
}

function orderFields(array $prep, array $over = []): array
{
    return $over + [
        '_csrf' => $prep['csrf'], 'name' => 'Ana Testescu', 'phone' => '0749 841 894', 'email' => 'ana.' . bin2hex(random_bytes(3)) . '@example.com',
        'fulfillment' => 'pickup', 'slot_id' => $prep['slots'][0] ?? 0, 'payment_method' => 'pay_at_pickup', 'terms' => '1', 'notes' => '',
    ];
}

/** Plaseaza comanda. @return array{ok:bool,token:?string,location:string,error:string,order:?array} */
function place(array $prep, array $over = []): array
{
    $c = $prep['client'];
    $r = $c->post('/comanda', orderFields($prep, $over));
    $token = preg_match('#/comanda/([a-f0-9]{40})#', $r['location'], $m) ? $m[1] : null;
    if ($token === null && str_contains($r['location'], '127.0.0.1:8093/pay/')) {
        $o = q('SELECT * FROM orders ORDER BY id DESC LIMIT 1')[0] ?? null;
        return ['ok' => true, 'token' => $o['token'] ?? null, 'location' => $r['location'], 'error' => '', 'order' => $o];
    }
    $error = '';
    if ($token === null) {
        $page = $c->get('/comanda');
        if (preg_match_all('/class="(?:field-error|notice notice--error)"[^>]*>(.*?)<\/p>/s', $page['body'], $mm)) {
            $error = trim(strip_tags(implode(' | ', $mm[1])));
        }
    }
    return ['ok' => $token !== null, 'token' => $token, 'location' => $r['location'], 'error' => $error,
        'order' => $token ? (q('SELECT * FROM orders WHERE token = ?', [$token])[0] ?? null) : null];
}

function webhook(array $event, ?string $secret = WH_SECRET, ?int $time = null): array
{
    $payload = json_encode($event);
    $t = $time ?? time();
    $sig = 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $payload, (string)$secret);
    $ch = curl_init(BASE . '/webhooks/stripe');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Stripe-Signature: ' . $sig]]);
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['code' => $code, 'json' => json_decode($body, true) ?: []];
}

function mock(string $path): array
{
    return json_decode((string)file_get_contents(MOCK . $path), true) ?: [];
}

function sessionEvent(array $session, string $type = 'checkout.session.completed'): array
{
    return ['id' => 'evt_test_' . bin2hex(random_bytes(8)), 'type' => $type, 'livemode' => false, 'data' => ['object' => $session]];
}

function totp(string $secret): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($secret) as $ch) {
        $bits .= str_pad(decbin((int)strpos($alphabet, $ch)), 5, '0', STR_PAD_LEFT);
    }
    $key = '';
    foreach (str_split($bits, 8) as $b) {
        if (strlen($b) === 8) {
            $key .= chr(bindec($b));
        }
    }
    $h = hash_hmac('sha1', pack('N*', 0, intdiv(time(), 30)), $key, true);
    $o = ord($h[19]) & 0x0F;
    $v = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string)($v % 1000000), 6, '0', STR_PAD_LEFT);
}

// ------------------------------------------------------------------ pregatirea mediului
echo "Pregătesc mediul de test…\n";
sh('pkill -f "php -S 127.0.0.1:8092"; pkill -f "php -S 127.0.0.1:8093"');
sh('rm -rf ' . WORK . ' && mkdir -p ' . SITE . ' ' . WORK . '/jars');
sh('rsync -a --exclude "/storage/*" --exclude "/uploads/media/*" ' . escapeshellarg($repo . '/src/') . ' ' . SITE . '/');
sh('cp ' . escapeshellarg($repo . '/src/storage/.htaccess') . ' ' . SITE . '/storage/');
$root = new PDO('mysql:host=127.0.0.1', 'fumuri', 'devpass');
$root->exec('DROP DATABASE IF EXISTS ' . DBN);
$root->exec('CREATE DATABASE ' . DBN . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
// cheie de semnare proprie testelor (cea reala ramane la dezvoltator)
$kp = sodium_crypto_sign_keypair();
file_put_contents(WORK . '/signing.key', base64_encode(sodium_crypto_sign_secretkey($kp)));
file_put_contents(SITE . '/app/update_key.php', "<?php\nreturn '" . base64_encode(sodium_crypto_sign_publickey($kp)) . "';\n");

define('FUMURI_ROOT', SITE);
require SITE . '/vendor/autoload.php';
$config = [
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => DBN, 'user' => 'fumuri', 'pass' => 'devpass'],
    'app_url' => BASE, 'app_key' => bin2hex(random_bytes(32)), 'debug' => false, 'stripe_api_base' => MOCK . '/v1', 'indexnow_endpoint' => MOCK . '/indexnow',
];
\Fumuri\Services\Setup::ensureDirs(SITE);
\Fumuri\Services\Setup::writeConfig(SITE, $config);
\Fumuri\Core\App::boot($config + ['installed' => true]);
(new \Fumuri\Core\Migrator(\Fumuri\Core\App::db()))->migrate();
\Fumuri\Services\Setup::createAdmin(\Fumuri\Core\App::db(), 'Proprietar Test', ADMIN_EMAIL, ADMIN_PASS, 'owner');
\Fumuri\Services\Setup::createAdmin(\Fumuri\Core\App::db(), 'Bucătar Test', 'staff@fumuri.test', 'Test-Staff-2026-Pass', 'staff');
setv('mail.driver', 'log');
setv('orders.rate_per_hour', 100000);
// Starea de dupa instalare, pentru testele ofertelor de Craciun (sectiunea 29) si de Revelion (sectiunea 31).
$afterInstall = [
    'xmas' => array_column(q("SELECT p.slug FROM campaign_products cp JOIN products p ON p.id = cp.product_id JOIN campaigns c ON c.id = cp.campaign_id WHERE c.slug = 'platouri-craciun' ORDER BY cp.sort"), 'slug'),
    'placeholder' => (int)val("SELECT COUNT(*) FROM products WHERE slug = 'ciolan-afumat'"),
    'active' => (int)val("SELECT is_active FROM campaigns WHERE slug = 'platouri-craciun'"),
    'nye' => array_column(q("SELECT p.slug FROM campaign_products cp JOIN products p ON p.id = cp.product_id JOIN campaigns c ON c.id = cp.campaign_id WHERE c.slug = 'platouri-revelion' ORDER BY cp.sort"), 'slug'),
    'nye_active' => (int)val("SELECT is_active FROM campaigns WHERE slug = 'platouri-revelion'"),
    'winter' => [json_decode((string)val("SELECT value FROM settings WHERE `key` = 'site.winter'"), true), json_decode((string)val("SELECT value FROM settings WHERE `key` = 'site.winter_until'"), true)],
];
// Scenariile existente comanda platourile din meniu prin campania de Craciun si folosesc un produs "de completat":
// le punem la loc, langa oferta de sarbatori.
foreach (['southern-combo' => [10, 1], 'smoked-bbq-ribs-memphis' => [20, 1], 'buffalo-chicken-wings' => [30, 0], 'kentucky-combo' => [40, 0]] as $slug => [$sort, $hl]) {
    q("INSERT IGNORE INTO campaign_products (campaign_id, product_id, sort, is_highlight) SELECT c.id, p.id, ?, ? FROM campaigns c, products p WHERE c.slug = 'platouri-craciun' AND p.slug = ?", [$sort, $hl, $slug]);
}
q("INSERT INTO products (category_id, slug, name, unit_type, price_cents, is_active, is_orderable, needs_review, sort, created_at) SELECT id, 'ciolan-afumat', 'Ciolan afumat', 'bucata', 0, 0, 1, 1, 1230, NOW() FROM categories WHERE slug = 'platouri'");
q("INSERT IGNORE INTO campaign_products (campaign_id, product_id, sort) SELECT c.id, p.id, 50 FROM campaigns c, products p WHERE p.slug = 'ciolan-afumat'");
q('UPDATE campaigns SET is_active = 1');
$year = (int)date('Y');
// campania de test are zile de ridicare in viitor, indiferent de data rularii
$d1 = date('Y-m-d', strtotime('+5 days'));
$d2 = date('Y-m-d', strtotime('+6 days'));
q("UPDATE campaigns SET order_deadline = ?, pickup_from = ?, pickup_until = ? WHERE slug = 'platouri-craciun'", [date('Y-m-d H:i:s', strtotime('+3 days')), $d1, $d2]);
q("UPDATE campaigns SET order_deadline = ?, pickup_from = ?, pickup_until = ? WHERE slug = 'platouri-revelion'", [date('Y-m-d H:i:s', strtotime('+10 days')), date('Y-m-d', strtotime('+12 days')), date('Y-m-d', strtotime('+13 days'))]);

$spec = [0 => ['pipe', 'r'], 1 => ['file', WORK . '/server.log', 'a'], 2 => ['file', WORK . '/server.log', 'a']];
$procs = [];
$procs[] = proc_open(['php', '-S', '127.0.0.1:8092', '-t', SITE, $repo . '/tools/dev-router.php'], $spec, $p1, null, ['PHP_CLI_SERVER_WORKERS' => '24', 'PATH' => getenv('PATH')]);
$procs[] = proc_open(['php', '-S', '127.0.0.1:8093', $repo . '/tests/mock-stripe.php'], $spec, $p2, null, ['PHP_CLI_SERVER_WORKERS' => '4', 'PATH' => getenv('PATH')]);
register_shutdown_function(static function () use (&$procs): void {
    foreach ($procs as $p) {
        if (is_resource($p)) {
            proc_terminate($p);
        }
    }
    sh('pkill -f "php -S 127.0.0.1:8092"; pkill -f "php -S 127.0.0.1:8093"');
});
for ($i = 0; $i < 40; $i++) {
    usleep(150000);
    if (@file_get_contents(BASE . '/robots.txt') !== false && @file_get_contents(MOCK . '/_test/reset') !== false) {
        break;
    }
}

$xmas = (int)val("SELECT id FROM campaigns WHERE slug = 'platouri-craciun'");
$nye = (int)val("SELECT id FROM campaigns WHERE slug = 'platouri-revelion'");
$combo = $pid('southern-combo');
$ribs = $pid('smoked-bbq-ribs-memphis');
$sauce = $pid('sos-fumuri');
$burger = $pid('sweet-smoke');

$sections = [];
$section = static function (string $name, callable $fn) use (&$sections): void {
    $sections[$name] = $fn;
};

// ================================================================== TESTE
$section('1. Pagini publice și protecția fișierelor', static function () use ($xmas) {
    $c = new Client();
    foreach (['/', '/meniu', '/platouri-craciun/', '/platouri-revelion/', '/produs/southern-combo', '/contact', '/termeni-si-conditii', '/alergeni', '/cos', '/sitemap.xml', '/robots.txt', '/feed/google-merchant.xml', '/site.webmanifest'] as $u) {
        $r = $c->get($u);
        T::ok($r['code'] === 200 && !preg_match('/Fatal error|Warning<\/b>|Notice<\/b>|Deprecated<\/b>/', $r['body']), "GET $u răspunde 200 fără erori PHP", 'cod ' . $r['code']);
    }
    $r = $c->get('/platouri-craciun');
    T::ok($r['code'] === 301 && str_ends_with($r['location'], '/platouri-craciun/'), 'URL-ul campaniei fără slash final este redirecționat (301) către forma canonică');
    T::eq($c->get('/pagina-inexistenta')['code'], 404, 'Adresă inexistentă → 404');
    foreach (['/storage/config.php', '/app/bootstrap.php', '/app/migrations/0001_schema.php', '/vendor/autoload.php', '/.htaccess', '/composer.json', '/storage/logs/'] as $u) {
        T::eq($c->get($u)['code'], 403, "Acces interzis la $u");
    }
    $home = $c->get('/');
    T::ok(str_contains($home['head'], 'Content-Security-Policy:') && str_contains($home['head'], "frame-ancestors 'none'"), 'Antet Content-Security-Policy prezent');
    T::ok(str_contains($home['head'], 'X-Content-Type-Options: nosniff') && str_contains($home['head'], 'X-Frame-Options: DENY') && str_contains($home['head'], 'Referrer-Policy:'), 'Antete de securitate (nosniff, X-Frame-Options, Referrer-Policy)');
    T::ok(!str_contains($home['head'], 'Set-Cookie'), 'Vizitatorul fără coș nu primește cookie de sesiune');
    T::ok(str_contains($home['body'], '"@type":"Restaurant"') && str_contains($home['body'], '<link rel="canonical"'), 'Prima pagină conține date structurate Restaurant și URL canonic');
    $camp = $c->get('/platouri-craciun/');
    T::ok(str_contains($camp['body'], '"@type":"FAQPage"') && str_contains($camp['body'], '"@type":"BreadcrumbList"') && str_contains($camp['body'], '"@type":"Product"'), 'Pagina de campanie conține FAQPage, BreadcrumbList și Product/Offer');
    $prod = $c->get('/produs/southern-combo');
    T::ok(str_contains($prod['body'], '"priceCurrency":"RON"') && str_contains($prod['body'], '"price":"175.00"'), 'Pagina de produs conține Offer cu preț 175.00 RON (din meniu)');
    $sm = $c->get('/sitemap.xml');
    T::ok(str_contains($sm['body'], '/platouri-craciun/</loc>') && str_contains($sm['body'], '/produs/southern-combo</loc>'), 'Sitemap-ul include campania și produsele');
    T::ok(str_contains($c->get('/robots.txt')['body'], 'Disallow: /control') && str_contains($c->get('/robots.txt')['body'], 'Sitemap: '), 'robots.txt blochează administrarea și indică sitemap-ul');
    $order = $c->get('/cos');
    T::ok(str_contains($order['body'], 'noindex'), 'Coșul are meta robots noindex');
});

$section('2. Coș și reguli de comandare', static function () use ($xmas, $nye, $combo, $ribs, $sauce, $burger) {
    resetOrders();
    $c = new Client();
    $r = $c->json('/api/cart/add', ['product_id' => $combo, 'qty' => 2, 'campaign_id' => $xmas]);
    T::ok(!empty($r['json']['ok']) && $r['json']['subtotal_cents'] === 35000, '2 × Southern Combo = 350 lei (preț citit din baza de date)');
    T::ok(($r['json']['discounts'][0]['amount'] ?? '') === "−17,50\u{00A0}lei" && $r['json']['total_cents'] === 33250, 'Reducerea de 5% la ridicare personală se aplică automat (332,50 lei)');
    $r = $c->json('/api/cart/add', ['product_id' => $sauce, 'qty' => 3]);
    T::ok(!empty($r['json']['ok']) && count($r['json']['lines']) === 2, 'Produsele suplimentare (sosuri) se pot adăuga la precomandă');
    $r = $c->json('/api/cart/add', ['product_id' => $burger, 'qty' => 1]);
    T::ok(empty($r['json']['ok']), 'Un produs din afara campaniei este refuzat cât timp meniul zilnic nu acceptă comenzi', (string)($r['json']['error'] ?? ''));
    $r = $c->json('/api/cart/add', ['product_id' => 999999, 'qty' => 1]);
    T::ok(empty($r['json']['ok']), 'Produs inexistent → refuzat');
    $r = $c->json('/api/cart/add', ['product_id' => $combo, 'qty' => -5]);
    T::ok(empty($r['json']['ok']), 'Cantitate negativă → refuzată');
    $evil = new Client();
    $r = $evil->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1], ['Origin: https://evil.example']);
    T::eq($r['code'], 403, 'Cerere către API-ul coșului de pe alt site (CSRF) → 403');
    $key = $c->json('/api/cart/add', ['product_id' => $ribs, 'qty' => 1, 'campaign_id' => $xmas])['json']['lines'][0]['key'] ?? '';
    $r = $c->json('/api/cart/update', ['key' => $key, 'qty' => 0]);
    T::ok(!empty($r['json']['ok']), 'Cantitatea 0 scoate produsul din coș');
    // produs inactiv / fara pret
    $ciolan = (int)val("SELECT id FROM products WHERE slug = 'ciolan-afumat'");
    $r = (new Client())->json('/api/cart/add', ['product_id' => $ciolan, 'qty' => 1, 'campaign_id' => $xmas]);
    T::ok(empty($r['json']['ok']), 'Produsul „de completat” (fără preț, inactiv) nu poate fi comandat');
    // campanie cu termen-limita depasit
    q("UPDATE campaigns SET order_deadline = ? WHERE id = ?", [date('Y-m-d H:i:s', time() - 3600), $nye]);
    $r = (new Client())->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => $nye]);
    $ctx = $r['json']['campaign']['id'] ?? null;
    T::ok($ctx !== $nye, 'După termenul-limită, campania nu mai primește produse în coș');
    $page = (new Client())->get('/platouri-revelion/');
    T::ok(str_contains($page['body'], 'Precomenzile pentru această campanie s-au încheiat') && !str_contains($page['body'], 'data-add data-product'), 'Pagina campaniei încheiate afișează mesajul de închidere, fără butoane de comandă');
    q("UPDATE campaigns SET order_deadline = ? WHERE id = ?", [date('Y-m-d H:i:s', strtotime('+10 days')), $nye]);
});

$section('3. Finalizarea comenzii (plată la ridicare)', static function () use ($xmas, $combo, $sauce) {
    resetOrders();
    $prep = prepare([[$combo, 2], [$sauce, 3]], $xmas);
    T::ok(count($prep['slots']) >= 4, 'Pagina de finalizare oferă intervale orare în zilele campaniei', count($prep['slots']) . ' intervale');
    $bad = place($prep, ['terms' => '']);
    T::ok(!$bad['ok'] && str_contains($bad['error'], 'Termenii'), 'Fără acceptarea termenilor → comandă refuzată cu mesaj clar', $bad['error']);
    $bad = place($prep, ['phone' => '123']);
    T::ok(!$bad['ok'] && str_contains($bad['error'], 'telefon'), 'Telefon invalid → refuzat', $bad['error']);
    $bad = place($prep, ['email' => 'nu-e-email']);
    T::ok(!$bad['ok'] && str_contains($bad['error'], 'email'), 'Email invalid → refuzat', $bad['error']);
    $bad = place($prep, ['slot_id' => 0]);
    T::ok(!$bad['ok'], 'Fără interval ales → refuzat', $bad['error']);
    $bad = place($prep, ['payment_method' => 'card']);
    T::ok(!$bad['ok'], 'Metodă de plată dezactivată (card) → refuzată', $bad['error']);
    $bad = place($prep, ['_csrf' => 'deadbeef']);
    T::ok(!$bad['ok'] && (int)val('SELECT COUNT(*) FROM orders') === 0, 'Token CSRF greșit → nicio comandă creată');
    $prep = prepare([], $xmas, $prep['client']);
    $res = place($prep, ['email' => 'client.real@example.com', 'notes' => '<script>alert(1)</script> fără ceapă']);
    $o = $res['order'];
    T::ok($res['ok'] && $o !== null, 'Comanda validă este înregistrată', $res['error']);
    T::eq((int)$o['subtotal_cents'], 37400, 'Subtotal 374 lei (2 × 175 + 3 × 8)');
    T::eq((int)$o['discount_cents'], 1870, 'Reducere ridicare 5% = 18,70 lei');
    T::eq((int)$o['total_cents'], 35530, 'Total 355,30 lei');
    T::ok($o['status'] === 'new' && $o['payment_status'] === 'unpaid', 'Status „nouă”, neachitată');
    T::ok((bool)preg_match('/^FM\d{2}-\d{5}$/', $o['number']), 'Număr de comandă unic, lizibil (' . $o['number'] . ')');
    $slot = q('SELECT * FROM slots WHERE id = ?', [$o['slot_id']])[0];
    T::ok((int)$slot['reserved_orders'] === 1, 'Intervalul orar are 1 loc rezervat');
    T::eq((float)val('SELECT stock_sold FROM campaign_products WHERE campaign_id = ? AND product_id = ?', [$xmas, $combo]), 2.0, 'Vânzările campaniei sunt contorizate (2 platouri)');
    $mails = q('SELECT template, recipient, status FROM email_log WHERE order_id = ? ORDER BY id', [$o['id']]);
    T::ok(count($mails) === 2 && $mails[0]['template'] === 'order_received' && $mails[0]['recipient'] === 'client.real@example.com' && $mails[1]['template'] === 'admin_new_order', 'Email de confirmare către client + notificare către restaurant');
    T::ok((int)val('SELECT orders_count FROM customers WHERE email = ?', ['client.real@example.com']) === 1, 'Clientul este înregistrat fără cont (1 comandă)');
    $page = $prep['client']->get('/comanda/' . $res['token']);
    T::ok($page['code'] === 200 && str_contains($page['body'], $o['number']) && str_contains($page['body'], "355,30\u{00A0}lei"), 'Pagina de confirmare afișează numărul și totalul');
    T::ok(!str_contains($page['body'], '<script>alert(1)</script>') && str_contains($page['body'], '&lt;script&gt;alert(1)&lt;/script&gt;'), 'Observațiile clientului sunt afișate escapate (protecție XSS)');
    T::eq((new Client())->get('/comanda/' . str_repeat('a', 40))['code'], 404, 'Pagina comenzii nu poate fi ghicită (token inexistent → 404)');
    $cart = $prep['client']->json('/api/cart/coupon', ['code' => ''])['json'];
    T::ok(($cart['count'] ?? 1) == 0, 'Coșul este golit după plasarea comenzii');
});

$section('4. Promoții, cupoane și reguli de cumul', static function () use ($xmas, $combo, $sauce) {
    resetOrders();
    q('DELETE FROM coupons');
    $ins = static fn(array $c) => q('INSERT INTO coupons (code, type, value, min_order_cents, max_discount_cents, starts_at, ends_at, usage_limit, usage_per_customer, applies_to, stackable, excluded_product_ids, is_active, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())',
        [$c['code'], $c['type'] ?? 'percent', $c['value'], $c['min'] ?? 0, $c['max'] ?? null, $c['from'] ?? null, $c['to'] ?? null, $c['limit'] ?? null, $c['per'] ?? null, $c['applies'] ?? 'all', $c['stack'] ?? 1, $c['excl'] ?? null]);
    $ins(['code' => 'CRACIUN10', 'value' => 10]);
    $ins(['code' => 'FIX50', 'type' => 'fixed', 'value' => 5000, 'stack' => 0]);
    $ins(['code' => 'MIN500', 'value' => 10, 'min' => 50000]);
    $ins(['code' => 'EXPIRAT', 'value' => 10, 'to' => date('Y-m-d H:i:s', time() - 86400)]);
    $ins(['code' => 'VIITOR', 'value' => 10, 'from' => date('Y-m-d H:i:s', time() + 86400)]);
    $ins(['code' => 'UNIC', 'value' => 10, 'limit' => 1]);
    $ins(['code' => 'OSINGURA', 'value' => 10, 'per' => 1]);
    $ins(['code' => 'LIVRARE', 'value' => 10, 'applies' => 'delivery']);
    $ins(['code' => 'FARASOS', 'value' => 50, 'excl' => json_encode([$sauce])]);
    $ins(['code' => 'PLAFON', 'value' => 50, 'max' => 2000]);

    $c = new Client();
    $c->json('/api/cart/add', ['product_id' => $combo, 'qty' => 2, 'campaign_id' => $xmas]);
    $r = $c->json('/api/cart/coupon', ['code' => 'craciun10'])['json'];
    // 350 → −5% = 17,50 ; apoi 10% din 332,50 = 33,25 → total 299,25
    T::ok(!empty($r['ok']) && $r['total_cents'] === 29925, 'Cupon 10% cumulat cu reducerea de ridicare: 350 − 17,50 − 33,25 = 299,25 lei', json_encode($r['discounts'] ?? $r));
    $r = $c->json('/api/cart/coupon', ['code' => 'FIX50'])['json'];
    T::ok(!empty($r['ok']) && $r['total_cents'] === 30000 && count($r['discounts']) === 1, 'Cupon necumulabil de 50 lei: se aplică singur, fiind mai avantajos decât 5% (300 lei)', json_encode($r['discounts'] ?? $r));
    setv('promo.stacking', 'best');
    $r = $c->json('/api/cart/coupon', ['code' => 'CRACIUN10'])['json'];
    T::ok($r['total_cents'] === 31500 && count($r['discounts']) === 1, 'Regula „doar cea mai mare reducere”: se aplică numai cuponul de 10% (315 lei)', json_encode($r['discounts'] ?? $r));
    setv('promo.stacking', 'stack');
    foreach (['MIN500' => 'minimum', 'EXPIRAT' => 'valabilitate', 'VIITOR' => 'valabilitate', 'LIVRARE' => 'livrare', 'NUEXISTA' => 'valid'] as $code => $needle) {
        $r = $c->json('/api/cart/coupon', ['code' => $code])['json'];
        T::ok(empty($r['ok']) && str_contains(mb_strtolower((string)($r['error'] ?? '')), $needle), "Cuponul $code este refuzat cu explicație", (string)($r['error'] ?? ''));
    }
    $c->json('/api/cart/add', ['product_id' => $sauce, 'qty' => 5]);
    $r = $c->json('/api/cart/coupon', ['code' => 'FARASOS'])['json'];
    // subtotal 390; ridicare 5% = 19,50; cupon 50% din (350 − 17,50) = 166,25 → 204,25
    T::ok(!empty($r['ok']) && $r['total_cents'] === 20425, 'Produsele excluse din cupon (sosuri) nu primesc reducerea cuponului (204,25 lei)', json_encode($r['discounts'] ?? $r));
    $r = $c->json('/api/cart/coupon', ['code' => 'PLAFON'])['json'];
    T::ok(!empty($r['ok']) && ($r['discounts'][1]['amount'] ?? '') === "−20\u{00A0}lei", 'Plafonul maxim al reducerii este respectat (20 lei)', json_encode($r['discounts'] ?? $r));
    // produs exclus din promotii
    q('UPDATE products SET exclude_from_promotions = 1 WHERE id = ?', [$combo]);
    $r = $c->json('/api/cart/coupon', ['code' => 'CRACIUN10'])['json'];
    T::ok($r['total_cents'] === 39000 - 200 - 380, 'Produs „exclus din promoții”: reducerile se calculează doar pe restul coșului (383,80 lei)', json_encode([$r['total_cents'], $r['discounts']]));
    q('UPDATE products SET exclude_from_promotions = 0 WHERE id = ?', [$combo]);

    // limitarea de rata a incercarilor de cupon (protectie la ghicirea codurilor)
    $r = null;
    for ($i = 0; $i < 20; $i++) {
        $r = $c->json('/api/cart/coupon', ['code' => 'GHICIT' . $i]);
    }
    T::eq($r['code'], 429, 'După multe coduri încercate, verificarea cupoanelor este blocată temporar (anti-ghicire)');
    resetLimits();
    // limita de utilizari: doua comenzi cu acelasi cupon
    $p1 = prepare([[$combo, 1]], $xmas);
    $p1['client']->json('/api/cart/coupon', ['code' => 'UNIC']);
    $o1 = place(prepare([], $xmas, $p1['client']));
    T::ok($o1['ok'] && $o1['order']['coupon_code'] === 'UNIC' && (int)val("SELECT used_count FROM coupons WHERE code = 'UNIC'") === 1, 'Cuponul cu o singură utilizare este consumat de prima comandă', $o1['error']);
    $r = (function () use ($combo, $xmas) {
        $c2 = new Client();
        $c2->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => $xmas]);
        return $c2->json('/api/cart/coupon', ['code' => 'UNIC'])['json'];
    })();
    T::ok(empty($r['ok']), 'A doua încercare de folosire a cuponului epuizat este refuzată', (string)($r['error'] ?? ''));
    // limita per client
    resetLimits();
    $p = prepare([[$combo, 1]], $xmas);
    $p['client']->json('/api/cart/coupon', ['code' => 'OSINGURA']);
    $o = place(prepare([], $xmas, $p['client']), ['email' => 'fidel@example.com']);
    $p = prepare([[$combo, 1]], $xmas);
    $p['client']->json('/api/cart/coupon', ['code' => 'OSINGURA']);
    $o2 = place(prepare([], $xmas, $p['client']), ['email' => 'fidel@example.com']);
    T::ok($o['ok'] && !$o2['ok'] && str_contains($o2['error'], 'folosit'), 'Același client nu poate folosi de două ori un cupon „o dată per client”', json_encode([$o['ok'], $o['error'], $o2['ok'], $o2['error']], JSON_UNESCAPED_UNICODE));
    // anularea elibereaza cuponul
    \Fumuri\Services\Orders::changeStatus((int)$o1['order']['id'], 'cancelled', 'test', null, false);
    T::eq((int)val("SELECT used_count FROM coupons WHERE code = 'UNIC'"), 0, 'Anularea comenzii eliberează utilizarea cuponului');
    // comanda minima
    setv('orders.min_order_cents', 100000);
    $p = prepare([[$combo, 1]], $xmas);
    $o = place($p);
    T::ok(!$o['ok'] && str_contains($o['error'], 'minimă'), 'Pragul minim de comandă este aplicat', $o['error']);
    setv('orders.min_order_cents', 0);
    // dezactivarea reducerii de ridicare
    q("UPDATE promotions SET is_active = 0 WHERE code = 'pickup'");
    $r = (new Client())->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => $xmas])['json'];
    T::ok($r['total_cents'] === 17500 && !$r['discounts'], 'Reducerea de ridicare poate fi dezactivată din administrare');
    q("UPDATE promotions SET is_active = 1, value = 8 WHERE code = 'pickup'");
    $r = (new Client())->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => $xmas])['json'];
    T::ok($r['total_cents'] === 16100, 'Procentul reducerii de ridicare este configurabil (8% → 161 lei)');
    q("UPDATE promotions SET value = 5 WHERE code = 'pickup'");
});

$section('5. Stocuri și capacitate', static function () use ($xmas, $combo, $ribs, $d1) {
    resetOrders();
    q('UPDATE campaign_products SET stock_limit = 3 WHERE campaign_id = ? AND product_id = ?', [$xmas, $combo]);
    $o = place(prepare([[$combo, 2]], $xmas));
    T::ok($o['ok'], 'Stoc de campanie 3: comanda de 2 platouri este acceptată', $o['error']);
    $r = (new Client())->json('/api/cart/add', ['product_id' => $combo, 'qty' => 2, 'campaign_id' => $xmas])['json'];
    T::ok(empty($r['ok']) && str_contains((string)$r['error'], 'doar 1'), 'Coșul refuză 2 platouri când a mai rămas 1', (string)($r['error'] ?? ''));
    $page = (new Client())->get('/platouri-craciun/');
    T::ok(str_contains($page['body'], 'Mai sunt 1 disponibile'), 'Pagina de campanie afișează disponibilitatea reală („Mai sunt 1 disponibile”)');
    // stocul se epuizeaza intre adaugarea in cos si finalizare
    $late = prepare([[$combo, 1]], $xmas);
    $o = place(prepare([[$combo, 1]], $xmas));
    T::ok($o['ok'], 'Ultimul platou este vândut altui client');
    $o = place($late);
    T::ok(!$o['ok'] && (str_contains($o['error'], 'disponibil')), 'Clientul care avea produsul în coș primește mesaj de stoc epuizat la finalizare', $o['error']);
    $page = (new Client())->get('/platouri-craciun/');
    T::ok(str_contains($page['body'], 'Stoc epuizat'), 'Produsul apare „Stoc epuizat” pe pagina de campanie');
    // stoc pe produs
    resetOrders();
    q("UPDATE products SET stock_mode = 'tracked', stock_qty = 2 WHERE id = ?", [$ribs]);
    $o = place(prepare([[$ribs, 2]], $xmas));
    T::ok($o['ok'] && (float)val('SELECT stock_qty FROM products WHERE id = ?', [$ribs]) === 0.0, 'Stocul pe produs scade la comandă (2 → 0)');
    \Fumuri\Services\Orders::changeStatus((int)$o['order']['id'], 'cancelled', null, null, false);
    T::eq((float)val('SELECT stock_qty FROM products WHERE id = ?', [$ribs]), 2.0, 'Anularea comenzii readuce stocul (0 → 2)');
    q("UPDATE products SET stock_mode = 'none' WHERE id = ?", [$ribs]);

    // capacitate pe interval
    resetOrders();
    $prep = prepare([[$combo, 1]], $xmas);
    $slot = $prep['slots'][0];
    q('UPDATE slots SET capacity_orders = 2 WHERE id = ?', [$slot]);
    $a = place($prep, ['slot_id' => $slot]);
    $b = place(prepare([[$combo, 1]], $xmas), ['slot_id' => $slot]);
    $late = prepare([[$combo, 1]], $xmas);
    T::ok(!in_array($slot, $late['slots'], true), 'Intervalul plin nu mai poate fi selectat în pagina de finalizare');
    $c3 = place($late, ['slot_id' => $slot]);
    T::ok($a['ok'] && $b['ok'] && !$c3['ok'] && str_contains($c3['error'], 'ocupat'), 'Capacitate 2 comenzi/interval: a treia comandă este refuzată', $c3['error']);
    \Fumuri\Services\Orders::changeStatus((int)$a['order']['id'], 'cancelled', null, null, false);
    T::eq((int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]), 1, 'Anularea eliberează locul din interval');
    // interval blocat manual
    q('UPDATE slots SET is_blocked = 1 WHERE id = ?', [$slot]);
    $x = place(prepare([[$combo, 1]], $xmas), ['slot_id' => $slot]);
    T::ok(!$x['ok'], 'Intervalul blocat manual nu acceptă comenzi', $x['error']);
    q('UPDATE slots SET is_blocked = 0 WHERE id = ?', [$slot]);
    // zi blocata
    q('INSERT INTO order_days (day, is_blocked) VALUES (?, 1) ON DUPLICATE KEY UPDATE is_blocked = 1', [$d1]);
    $p = prepare([[$combo, 1]], $xmas);
    $daySlots = array_map('intval', array_column(q('SELECT id FROM slots WHERE day = ?', [$d1]), 'id'));
    T::ok(!array_intersect($daySlots, $p['slots']), 'Ziua blocată manual nu oferă niciun interval');
    $x = place($p, ['slot_id' => $daySlots[0]]);
    T::ok(!$x['ok'], 'Comanda forțată într-o zi blocată este refuzată de server', $x['error']);
    q('UPDATE order_days SET is_blocked = 0 WHERE day = ?', [$d1]);
    // capacitate de productie pe zi (unitati)
    q('UPDATE order_days SET capacity_units = 3 WHERE day = ?', [$d1]);
    $a = place(prepare([[$combo, 2]], $xmas), ['slot_id' => $daySlots[1]]);
    $b = place(prepare([[$combo, 2]], $xmas), ['slot_id' => $daySlots[2]]);
    T::ok($a['ok'] && !$b['ok'] && str_contains($b['error'], 'Capacitatea'), 'Capacitate de producție pe zi (3 unități): 2 + 2 platouri → a doua comandă refuzată', $b['error']);
    q('UPDATE order_days SET capacity_units = NULL WHERE day = ?', [$d1]);
    // interval din afara campaniei
    $other = (int)val('SELECT id FROM slots WHERE day NOT IN (?, ?) LIMIT 1', [$d1, date('Y-m-d', strtotime($d1 . ' +1 day'))]);
    if ($other === 0) {
        \Fumuri\Services\Slots::ensureDay(date('Y-m-d', strtotime('+20 days')));
        $other = (int)val('SELECT id FROM slots WHERE day = ? LIMIT 1', [date('Y-m-d', strtotime('+20 days'))]);
    }
    $x = place(prepare([[$combo, 1]], $xmas), ['slot_id' => $other]);
    T::ok(!$x['ok'], 'Un interval din afara zilelor campaniei este refuzat chiar dacă este trimis manual', $x['error']);
});

$section('6. Comenzi simultane (concurență)', static function () use ($xmas, $combo) {
    $burst = static function (array $preps, array $slotFor): array {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($preps as $i => $prep) {
            $ch = $prep['client']->handle('POST', '/comanda', orderFields($prep, ['slot_id' => $slotFor[$i]]));
            curl_multi_add_handle($mh, $ch);
            $handles[$i] = $ch;
        }
        do {
            $st = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running && $st === CURLM_OK);
        $okCount = 0;
        $codes = [];
        foreach ($handles as $ch) {
            $r = Client::parse($ch, (string)curl_multi_getcontent($ch));
            $codes[] = $r['code'];
            if (preg_match('#/comanda/[a-f0-9]{40}#', $r['location'])) {
                $okCount++;
            }
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);
        return [$okCount, $codes];
    };

    // A) 16 clienti incearca in acelasi moment acelasi interval cu 3 locuri
    resetOrders();
    $preps = [];
    for ($i = 0; $i < 16; $i++) {
        $preps[] = prepare([[$combo, 1]], $xmas);
    }
    $slot = $preps[0]['slots'][0];
    q('UPDATE slots SET capacity_orders = 3 WHERE id = ?', [$slot]);
    [$ok, $codes] = $burst($preps, array_fill(0, 16, $slot));
    T::ok(!in_array(500, $codes, true), 'Nicio eroare de server (500) sub încărcare simultană', implode(',', $codes));
    T::eq($ok, 3, '16 comenzi simultane pe un interval cu 3 locuri → exact 3 acceptate');
    T::eq((int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]), 3, 'Contorul intervalului este exact 3 (fără suprarezervare)');
    T::eq((int)val("SELECT COUNT(*) FROM orders WHERE slot_id = ? AND status = 'new'", [$slot]), 3, 'În baza de date există exact 3 comenzi pe acel interval');

    // B) stoc limitat: 5 platouri, 14 clienti simultan, pe intervale diferite
    resetOrders();
    q('UPDATE campaign_products SET stock_limit = 5 WHERE campaign_id = ? AND product_id = ?', [$xmas, $combo]);
    $preps = [];
    for ($i = 0; $i < 14; $i++) {
        $preps[] = prepare([[$combo, 1]], $xmas);
    }
    $slots = $preps[0]['slots'];
    $slotFor = [];
    foreach ($preps as $i => $_) {
        $slotFor[$i] = $slots[$i % count($slots)];
    }
    [$ok, $codes] = $burst($preps, $slotFor);
    T::ok(!in_array(500, $codes, true), 'Nicio eroare de server (500) la epuizarea simultană a stocului', implode(',', $codes));
    T::eq($ok, 5, '14 comenzi simultane pentru 5 platouri rămase → exact 5 acceptate');
    T::eq((float)val('SELECT stock_sold FROM campaign_products WHERE campaign_id = ? AND product_id = ?', [$xmas, $combo]), 5.0, 'Stocul vândut este exact 5 (fără supravânzare)');
    T::eq((int)val('SELECT COALESCE(SUM(reserved_orders),0) FROM slots'), 5, 'Comenzile refuzate nu au lăsat locuri rezervate în intervale');

    // C) numerele de comanda sunt unice
    T::eq((int)val('SELECT COUNT(*) - COUNT(DISTINCT number) FROM orders'), 0, 'Numerele de comandă generate simultan sunt unice');
});

$section('7. Plăți online (Stripe Checkout simulat)', static function () use ($xmas, $combo) {
    resetOrders();
    mock('/_test/reset');
    \Fumuri\Core\Settings::flush();
    \Fumuri\Core\Settings::setSecret('stripe.test_secret', 'sk_test_' . str_repeat('a', 30));
    \Fumuri\Core\Settings::setSecret('stripe.test_webhook_secret', WH_SECRET);
    setv('stripe.mode', 'test');
    setv('pay.card.enabled', true);
    setv('pay.mode', 'full');
    T::ok(!str_contains((string)val("SELECT `value` FROM settings WHERE `key` = 'stripe.test_secret'"), 'sk_test_'), 'Cheia secretă Stripe este stocată criptat în baza de date');
    $home = (new Client())->get('/platouri-craciun/');
    T::ok(!str_contains($home['body'], 'sk_test_') && !str_contains($home['body'], 'whsec_'), 'Nicio cheie API nu apare în paginile publice');

    // --- plata reusita
    $res = place(prepare([[$combo, 2]], $xmas), ['payment_method' => 'card', 'email' => 'card@example.com']);
    $o = $res['order'];
    T::ok($res['ok'] && str_contains($res['location'], '/pay/cs_test_'), 'Comanda cu cardul redirecționează către pagina de plată Stripe');
    T::ok($o['status'] === 'pending_payment' && $o['hold_expires_at'] !== null && (int)$o['due_now_cents'] === 33250, 'Comanda așteaptă plata, cu rezervare temporară și sumă de plată 332,50 lei');
    T::eq((int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$o['slot_id']]), 1, 'Intervalul este rezervat temporar pe durata plății');
    T::eq((int)val('SELECT COUNT(*) FROM email_log WHERE order_id = ?', [$o['id']]), 0, 'Nu se trimite confirmare înainte de plată');
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$o['id']]);
    // intoarcerea clientului fara plata confirmata nu marcheaza comanda ca platita
    (new Client())->get('/plata/succes?o=' . $o['token'] . '&session_id=' . $sid);
    T::eq(val('SELECT payment_status FROM orders WHERE id = ?', [$o['id']]), 'unpaid', 'Revenirea pe pagina de „succes” fără plată reală NU marchează comanda ca achitată');
    $session = mock('/_test/pay/' . $sid);
    $bad = webhook(sessionEvent($session), 'whsec_gresit');
    T::ok($bad['code'] === 400 && val('SELECT payment_status FROM orders WHERE id = ?', [$o['id']]) === 'unpaid', 'Webhook cu semnătură invalidă → respins (400), comanda rămâne neachitată');
    $old = webhook(sessionEvent($session), WH_SECRET, time() - 3600);
    T::eq($old['code'], 400, 'Webhook cu marcaj de timp vechi (atac de tip replay) → respins');
    $ev = sessionEvent($session);
    $r = webhook($ev);
    $o2 = q('SELECT * FROM orders WHERE id = ?', [$o['id']])[0];
    T::ok($r['code'] === 200 && $o2['payment_status'] === 'paid' && $o2['status'] === 'new' && (int)$o2['paid_cents'] === 33250, 'Webhook valid → comanda devine achitată și „nouă”', json_encode($r['json']));
    T::ok($o2['hold_expires_at'] === null && (int)$o2['holds_capacity'] === 1, 'Rezervarea temporară devine definitivă');
    $r = webhook($ev);
    T::ok($r['code'] === 200 && ($r['json']['result'] ?? '') === 'duplicate' && (int)val('SELECT COUNT(*) FROM payments WHERE order_id = ?', [$o['id']]) === 1, 'Același eveniment trimis a doua oară este ignorat (procesare idempotentă)');
    $r = webhook(sessionEvent($session));
    T::ok((int)val('SELECT COUNT(*) FROM payments WHERE order_id = ?', [$o['id']]) === 1 && (int)val('SELECT paid_cents FROM orders WHERE id = ?', [$o['id']]) === 33250, 'Alt eveniment pentru aceeași plată nu dublează încasarea');
    $mails = array_column(q('SELECT template FROM email_log WHERE order_id = ? ORDER BY id', [$o['id']]), 'template');
    T::ok($mails === ['order_paid', 'admin_new_order'], 'După plată: email „plată confirmată” către client + notificare restaurant (o singură dată)', implode(',', $mails));

    // --- suma modificata
    $res = place(prepare([[$combo, 1]], $xmas), ['payment_method' => 'card']);
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$res['order']['id']]);
    $session = mock('/_test/pay/' . $sid . '?amount=100');
    webhook(sessionEvent($session));
    T::eq(val('SELECT payment_status FROM orders WHERE id = ?', [$res['order']['id']]), 'unpaid', 'Plată cu sumă diferită de cea a comenzii → comanda NU este marcată achitată');

    // --- plata confirmata la intoarcerea clientului (webhook intarziat)
    $res = place(prepare([[$combo, 1]], $xmas), ['payment_method' => 'card']);
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$res['order']['id']]);
    mock('/_test/pay/' . $sid);
    (new Client())->get('/plata/succes?o=' . $res['order']['token'] . '&session_id=' . $sid);
    T::eq(val('SELECT payment_status FROM orders WHERE id = ?', [$res['order']['id']]), 'paid', 'Dacă webhook-ul întârzie, plata este confirmată la întoarcerea clientului, prin verificare directă la Stripe');
    webhook(sessionEvent(mock('/_test/pay/' . $sid)));
    T::eq((int)val('SELECT COUNT(*) FROM payments WHERE order_id = ?', [$res['order']['id']]), 1, 'Webhook-ul sosit ulterior nu dublează plata');

    // --- plata esuata / abandonata: rezervarea expira si se elibereaza
    $res = place(prepare([[$combo, 1]], $xmas), ['payment_method' => 'card']);
    $oid = (int)$res['order']['id'];
    $slot = (int)$res['order']['slot_id'];
    $before = (int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]);
    $page = (new Client())->get('/plata/anulata?o=' . $res['order']['token']);
    $page = (new Client())->get('/comanda/' . $res['order']['token']);
    T::ok(str_contains($page['body'], 'Comanda așteaptă plata') && str_contains($page['body'], 'Plătește'), 'După o plată abandonată, clientul vede comanda în așteptare și poate relua plata');
    q('UPDATE orders SET hold_expires_at = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 60), $oid]);
    $cron = (new Client())->get('/cron/' . json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'cron.key'")));
    T::ok($cron['code'] === 200 && val('SELECT status FROM orders WHERE id = ?', [$oid]) === 'expired', 'Rezervarea neplătită expiră automat (sarcina programată)', $cron['body']);
    T::eq((int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]), $before - 1, 'Expirarea eliberează locul din interval');
    T::eq((new Client())->get('/cron/cheie-gresita')['code'], 403, 'Sarcina programată nu poate fi apelată fără cheia secretă');
    // plata sosita dupa expirare
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$oid]);
    $session = json_decode((string)file_get_contents(MOCK . '/_test/pay/' . $sid), true);
    webhook(sessionEvent($session));
    $late = q('SELECT * FROM orders WHERE id = ?', [$oid])[0];
    T::ok($late['status'] === 'new' && $late['payment_status'] === 'paid' && (int)$late['holds_capacity'] === 1, 'Plată sosită după expirare: comanda este reactivată și capacitatea re-rezervată (banii clientului nu se pierd)');

    // --- eveniment de sesiune expirata de la Stripe
    $res = place(prepare([[$combo, 1]], $xmas), ['payment_method' => 'card']);
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$res['order']['id']]);
    webhook(sessionEvent(['id' => $sid, 'metadata' => ['order_id' => (string)$res['order']['id']], 'payment_status' => 'unpaid', 'status' => 'expired'], 'checkout.session.expired'));
    T::eq(val('SELECT status FROM orders WHERE id = ?', [$res['order']['id']]), 'expired', 'Evenimentul „sesiune expirată” de la Stripe eliberează comanda imediat');

    // --- avans procentual
    setv('pay.mode', 'deposit');
    setv('pay.deposit_percent', 30);
    $res = place(prepare([[$combo, 2]], $xmas), ['payment_method' => 'card']);
    $o = $res['order'];
    T::eq((int)$o['due_now_cents'], 9975, 'Avans 30% din 332,50 lei = 99,75 lei');
    $session = mock('/_test/pay/' . (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$o['id']]));
    webhook(sessionEvent($session));
    $o = q('SELECT * FROM orders WHERE id = ?', [$o['id']])[0];
    T::ok($o['payment_status'] === 'deposit_paid' && (int)$o['paid_cents'] === 9975 && $o['status'] === 'new', 'După plata avansului: „avans achitat”, rest de plată la ridicare');
    // incasarea restului de catre personal
    \Fumuri\Services\Orders::markPaid((int)$o['id'], 33250 - 9975, 'manual', 'manual-test-1', false, 'Numerar');
    T::eq(val('SELECT payment_status FROM orders WHERE id = ?', [$o['id']]), 'paid', 'După încasarea restului, comanda devine „achitată”');
    // rambursare inregistrata prin webhook
    $pi = (string)val('SELECT stripe_payment_intent FROM orders WHERE id = ?', [$o['id']]);
    webhook(['id' => 'evt_test_refund_1', 'type' => 'charge.refunded', 'livemode' => false, 'data' => ['object' => ['payment_intent' => $pi, 'amount_refunded' => 9975]]]);
    T::eq((int)val('SELECT paid_cents FROM orders WHERE id = ?', [$o['id']]), 33250 - 9975, 'Rambursarea făcută în Stripe este înregistrată automat pe comandă');
    setv('pay.mode', 'full');
    setv('pay.card.enabled', false);
    // mod live fara chei live => cardul nu este oferit
    setv('pay.card.enabled', true);
    setv('stripe.mode', 'live');
    $p = prepare([[$combo, 1]], $xmas);
    T::ok(!str_contains($p['html'], 'value="card"'), 'În mod LIVE fără chei LIVE configurate, plata cu cardul nu este oferită');
    setv('stripe.mode', 'test');
    setv('pay.card.enabled', false);
});

$section('8. Administrare: acces, roluri, statusuri', static function () use ($xmas, $combo) {
    resetOrders();
    $anon = new Client();
    $r = $anon->get('/control/comenzi');
    T::ok($r['code'] === 302 && str_contains($r['location'], '/control/login'), 'Fără autentificare, administrarea redirecționează la login');
    $r = $anon->login(ADMIN_EMAIL, 'parola-gresita');
    T::ok(str_contains($r['location'], '/control/login'), 'Parolă greșită → rămâne la login');
    $page = $anon->get('/control/login');
    T::ok(str_contains($page['body'], 'nu sunt corecte'), 'Mesajul de eroare nu dezvăluie dacă emailul există');
    for ($i = 0; $i < 9; $i++) {
        $anon->login(ADMIN_EMAIL, 'gresit-' . $i);
    }
    $r = $anon->login(ADMIN_EMAIL, ADMIN_PASS);
    T::ok(!str_ends_with(rtrim($r['location'], '/'), '/control'), 'După multe încercări eșuate, autentificarea este blocată temporar chiar și cu parola corectă (limitare de rată)');
    resetLimits();
    $admin = new Client();
    $r = $admin->login();
    T::ok($r['code'] === 302 && str_ends_with($r['location'], '/control'), 'Autentificare reușită cu datele corecte');
    T::ok((bool)preg_match('/fumuri_sid=[^;]+;.*HttpOnly.*SameSite=Lax/i', $r['head']), 'Cookie-ul de sesiune este HttpOnly + SameSite');
    $hash = (string)val('SELECT password_hash FROM admins WHERE email = ?', [ADMIN_EMAIL]);
    T::ok(str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2'), 'Parolele sunt stocate ca hash (bcrypt/argon2), nu în clar');
    $dash = $admin->get('/control');
    T::ok($dash['code'] === 200 && str_contains($dash['body'], 'Înainte de lansare'), 'Panoul principal se încarcă și afișează lista „Înainte de lansare”');
    $r = $admin->post('/control/comenzi/1/status', ['status' => 'cancelled']);
    T::ok($r['code'] === 302 && (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'order.status'") === 0, 'POST în administrare fără token CSRF este respins');

    // comanda + tranzitii de status
    $res = place(prepare([[$combo, 1]], $xmas), ['email' => 'status@example.com', 'notes' => '"><img src=x onerror=alert(1)>']);
    $id = (int)$res['order']['id'];
    $show = $admin->get('/control/comenzi/' . $id);
    T::ok($show['code'] === 200 && !str_contains($show['body'], '<img src=x onerror') && str_contains($show['body'], '&lt;img src=x'), 'Detaliile comenzii afișează datele clientului escapate (XSS)');
    $list = $admin->get('/control/comenzi?q=' . urlencode("' OR 1=1 -- "));
    T::ok($list['code'] === 200 && str_contains($list['body'], 'Nicio comandă'), 'Căutarea cu tentativă de SQL injection nu întoarce date și nu produce eroare');
    $admin->adminPost('/control/comenzi/' . $id . '/status', ['status' => 'preparing'], '/control/comenzi/' . $id);
    $admin->adminPost('/control/comenzi/' . $id . '/status', ['status' => 'ready', 'notify' => '1'], '/control/comenzi/' . $id);
    T::eq(val('SELECT status FROM orders WHERE id = ?', [$id]), 'ready', 'Status: nouă → în pregătire → gata');
    T::ok((int)val("SELECT COUNT(*) FROM email_log WHERE order_id = ? AND template = 'order_ready'", [$id]) === 1, 'La „gata” clientul primește email');
    $admin->adminPost('/control/comenzi/' . $id . '/plata', ['amount' => '166,25', 'method' => 'cash'], '/control/comenzi/' . $id);
    T::eq(val('SELECT payment_status FROM orders WHERE id = ?', [$id]), 'paid', 'Încasarea în numerar la ridicare marchează comanda achitată');
    $admin->adminPost('/control/comenzi/' . $id . '/status', ['status' => 'completed'], '/control/comenzi/' . $id);
    $admin->adminPost('/control/comenzi/' . $id . '/status', ['status' => 'new'], '/control/comenzi/' . $id);
    T::eq(val('SELECT status FROM orders WHERE id = ?', [$id]), 'completed', 'O comandă finalizată nu poate fi readusă la „nouă” (tranziție nepermisă)');
    T::ok((int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'order.status' AND entity_id = ?", [(string)$id]) >= 3, 'Schimbările de status sunt înregistrate în jurnalul de audit');
    // anulare cu eliberare
    $res = place(prepare([[$combo, 1]], $xmas));
    $id2 = (int)$res['order']['id'];
    $slot = (int)$res['order']['slot_id'];
    $n = (int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]);
    $admin->adminPost('/control/comenzi/' . $id2 . '/status', ['status' => 'cancelled', 'note' => 'Client indisponibil', 'notify' => '1'], '/control/comenzi/' . $id2);
    T::ok(val('SELECT status FROM orders WHERE id = ?', [$id2]) === 'cancelled' && (int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$slot]) === $n - 1, 'Anularea din administrare eliberează intervalul');
    // exporturi
    $csv = $admin->get('/control/comenzi/export');
    T::ok($csv['code'] === 200 && str_starts_with($csv['body'], "\xEF\xBB\xBF") && str_contains($csv['body'], $res['order']['number']) && str_contains($csv['head'], 'attachment'), 'Export CSV al comenzilor (UTF-8, descărcabil)');
    $res = place(prepare([[$combo, 3]], $xmas));
    $prod = $admin->get('/control/comenzi/productie?zi=' . $res['order']['pickup_day']);
    T::ok($prod['code'] === 200 && str_contains($prod['body'], 'Southern Combo'), 'Lista de producție pentru bucătărie');
    $daily = $admin->get('/control/comenzi/centralizator?zi=' . $res['order']['pickup_day']);
    T::ok($daily['code'] === 200 && str_contains($daily['body'], 'Centralizator'), 'Centralizatorul zilnic');

    // rol "personal restaurant"
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::eq($staff->get('/control/azi')['code'], 200, 'Personalul vede „Comenzile zilei”');
    foreach (['/control/comenzi', '/control/setari', '/control/utilizatori', '/control/plati', '/control/backup', '/control/actualizari', '/control/clienti', '/control/club', '/control/mentenanta'] as $u) {
        T::eq($staff->get($u)['code'], 403, "Personalul NU are acces la $u");
    }
    $res = place(prepare([[$combo, 1]], $xmas));
    $id3 = (int)$res['order']['id'];
    $staff->adminPost('/control/azi/' . $id3 . '/status', ['status' => 'preparing', 'zi' => $res['order']['pickup_day']], '/control/azi?zi=' . $res['order']['pickup_day']);
    T::eq(val('SELECT status FROM orders WHERE id = ?', [$id3]), 'preparing', 'Personalul poate avansa statusul unei comenzi');
    $staff->adminPost('/control/azi/' . $id3 . '/status', ['status' => 'cancelled', 'zi' => $res['order']['pickup_day']], '/control/azi?zi=' . $res['order']['pickup_day']);
    T::eq(val('SELECT status FROM orders WHERE id = ?', [$id3]), 'preparing', 'Personalul NU poate anula comenzi');

    // autentificare in doi pasi
    $admin->adminPost('/control/profil/2fa/start', []);
    $page = $admin->get('/control/profil');
    preg_match('/secret=([A-Z2-7]+)/', html_entity_decode($page['body']), $m);
    $secret = $m[1] ?? '';
    T::ok(strlen($secret) >= 16, 'Activarea 2FA generează un secret TOTP și un cod QR');
    $admin->adminPost('/control/profil/2fa/confirma', ['code' => '000000']);
    T::eq((int)val('SELECT totp_enabled FROM admins WHERE email = ?', [ADMIN_EMAIL]), 0, 'Cod TOTP greșit → 2FA nu se activează');
    $admin->adminPost('/control/profil/2fa/confirma', ['code' => totp($secret)]);
    T::eq((int)val('SELECT totp_enabled FROM admins WHERE email = ?', [ADMIN_EMAIL]), 1, 'Cod TOTP corect → 2FA activ');
    T::ok(!str_contains((string)val('SELECT totp_secret FROM admins WHERE email = ?', [ADMIN_EMAIL]), $secret), 'Secretul TOTP este stocat criptat');
    resetLimits();
    $two = new Client();
    $r = $two->login();
    T::ok(str_contains($r['location'], '/control/login/2fa'), 'La autentificare se cere al doilea factor');
    T::eq($two->get('/control')['code'], 302, 'Fără al doilea factor nu se poate intra în administrare');
    $page = $two->get('/control/login/2fa');
    $two->post('/control/login/2fa', ['_csrf' => Client::csrf($page['body']), 'code' => '123456']);
    T::eq($two->get('/control')['code'], 302, 'Cod 2FA greșit → acces refuzat');
    $page = $two->get('/control/login/2fa');
    $two->post('/control/login/2fa', ['_csrf' => Client::csrf($page['body']), 'code' => totp($secret)]);
    T::eq($two->get('/control')['code'], 200, 'Cod 2FA corect → acces permis');
    q('UPDATE admins SET totp_enabled = 0, totp_secret = NULL, recovery_codes = NULL WHERE email = ?', [ADMIN_EMAIL]);
    // schimbarea parolei invalideaza celelalte sesiuni
    $other = new Client();
    $other->login();
    q('UPDATE admins SET password_hash = ? WHERE email = ?', [password_hash(ADMIN_PASS . '!', PASSWORD_DEFAULT), ADMIN_EMAIL]);
    T::eq($other->get('/control')['code'], 302, 'Schimbarea parolei invalidează sesiunile deja deschise');
    q('UPDATE admins SET password_hash = ? WHERE email = ?', [password_hash(ADMIN_PASS, PASSWORD_DEFAULT), ADMIN_EMAIL]);
});

$section('9. Toate paginile de administrare', static function () {
    resetLimits();
    $admin = new Client();
    $admin->login();
    $pages = ['', 'comenzi', 'azi', 'comenzi/productie', 'comenzi/centralizator', 'capacitate', 'produse', 'produse/nou', 'categorii', 'optiuni', 'fotografii', 'campanii', 'campanii/nou',
        'promotii', 'rezervari', 'catering', 'club', 'club/setari', 'club/carduri', 'mentenanta', 'rapoarte', 'newsletter', 'newsletter/nou', 'clienti', 'plati', 'pagini', 'pagini/nou', 'continut', 'traduceri', 'emailuri', 'seo', 'marketing', 'program', 'setari', 'utilizatori', 'securitate', 'backup', 'actualizari', 'profil'];
    foreach ($pages as $p) {
        $r = $admin->get('/control' . ($p !== '' ? '/' . $p : ''));
        T::ok($r['code'] === 200 && !preg_match('/Fatal error|Warning<\/b>|Notice<\/b>|Deprecated<\/b>|Uncaught/', $r['body']), 'Control Center: /' . ($p ?: 'panou') . ' se încarcă fără erori', 'cod ' . $r['code'] . ' ' . mb_substr(strip_tags($r['body']), 0, 200));
    }
    $pid = (int)val("SELECT id FROM products WHERE slug = 'southern-combo'");
    $cid = (int)val("SELECT id FROM campaigns WHERE slug = 'platouri-craciun'");
    $pg = (int)val("SELECT id FROM pages WHERE slug = 'termeni-si-conditii'");
    foreach (["produse/$pid", "campanii/$cid", "pagini/$pg"] as $p) {
        $r = $admin->get('/control/' . $p);
        T::ok($r['code'] === 200 && !preg_match('/Fatal error|Warning<\/b>|Notice<\/b>|Uncaught/', $r['body']), 'Control Center: formularul /' . $p . ' se încarcă fără erori', 'cod ' . $r['code']);
    }
});

$section('10. Încărcarea fișierelor', static function () {
    $dir = WORK . '/up';
    @mkdir($dir);
    file_put_contents($dir . '/shell.jpg', "<?php system(\$_GET['c']); ?>");
    $img = imagecreatetruecolor(40, 30);
    imagejpeg($img, $dir . '/ok.jpg');
    // imagine valida cu cod PHP atasat la final (poliglot)
    file_put_contents($dir . '/poly.jpg', file_get_contents($dir . '/ok.jpg') . "<?php echo 'pwned'; ?>");
    $threw = false;
    try {
        \Fumuri\Services\Media::import($dir . '/shell.jpg', 'media', 'shell', null, false);
    } catch (\RuntimeException) {
        $threw = true;
    }
    T::ok($threw, 'Un fișier PHP redenumit .jpg este respins (tipul real este verificat)');
    $rel = \Fumuri\Services\Media::import($dir . '/poly.jpg', 'media', 'Poză Test', null, false);
    $stored = (string)file_get_contents(SITE . '/uploads/' . $rel);
    T::ok(!str_contains($stored, '<?php') && str_ends_with($rel, '.jpg'), 'Imaginea este re-encodată la salvare: codul ascuns în fișier este eliminat');
    T::ok((bool)preg_match('#^media/poza-test(-\d+)?\.jpg$#', $rel), 'Numele fișierului este normalizat (' . $rel . ')');
    T::ok(count(glob(SITE . '/uploads/media/poza-test*.webp') ?: []) >= 1, 'Se generează automat variante WebP');
    file_put_contents(SITE . '/uploads/media/evil.php', '<?php echo "x";');
    T::eq((new Client())->get('/uploads/media/evil.php')['code'], 403, 'Chiar dacă un fișier .php ar ajunge în uploads/, serverul refuză să îl execute');
    @unlink(SITE . '/uploads/media/evil.php');
});

$section('11. Backup și restaurare', static function () use ($xmas, $combo) {
    resetOrders();
    $res = place(prepare([[$combo, 1]], $xmas), ['email' => 'backup@example.com']);
    $b = \Fumuri\Services\Backup::create('manual', 'test', true);
    $path = SITE . '/storage/backups/' . $b['file'];
    T::ok(is_file($path) && filesize($path) > 100000, 'Backup creat (bază de date + fotografii): ' . round(filesize($path) / 1048576, 1) . ' MB');
    $zip = new ZipArchive();
    $zip->open($path);
    T::ok($zip->locateName('database.sql') !== false && $zip->locateName('backup.json') !== false && $zip->locateName('uploads/catalog/southern-combo.jpg') !== false && $zip->locateName('storage/config.php') === false, 'Arhiva conține baza de date și fotografiile, dar NU fișierul de configurare cu parole');
    $zip->close();
    T::eq((new Client())->get('/storage/backups/' . $b['file'])['code'], 403, 'Arhiva de backup nu poate fi descărcată direct din browser');
    q('DELETE FROM orders');
    q("UPDATE products SET price_cents = 1 WHERE slug = 'southern-combo'");
    \Fumuri\Services\Backup::restore((int)$b['id'], false);
    T::ok((int)val('SELECT COUNT(*) FROM orders') === 1 && (int)val("SELECT price_cents FROM products WHERE slug = 'southern-combo'") === 17500, 'Restaurarea readuce comenzile și prețurile din backup');
    T::ok((int)val('SELECT COUNT(*) FROM backups WHERE id = ?', [$b['id']]) === 1, 'Lista de backupuri se păstrează după restaurare');
});

$section('12. Actualizări prin ZIP', static function () use ($repo) {
    resetLimits();
    $v0 = (string)(require SITE . '/app/version.php');
    [$va, $vb, $vc] = array_map('intval', explode('.', $v0));
    $v1 = "$va.$vb." . ($vc + 1);
    $v2 = "$va.$vb." . ($vc + 2);
    $next = WORK . '/next';
    sh("rm -rf $next && mkdir -p $next && rsync -a --exclude '/storage/*' --exclude '/uploads/*' " . SITE . "/ $next/");
    file_put_contents($next . '/app/version.php', "<?php\nreturn '$v1';\n");
    file_put_contents($next . '/app/migrations/9001_test_update.php', "<?php\nreturn static function (\\Fumuri\\Core\\Db \$db): void { \\Fumuri\\Core\\Settings::setDefault('test.update_marker', 'ok'); };\n");
    file_put_contents($next . '/app/views/public/error.php', file_get_contents($next . '/app/views/public/error.php') . "\n<!-- next -->\n");
    @unlink($next . '/app/lang/en.php');
    $installZip = WORK . '/base-install.zip';
    sh('php ' . escapeshellarg($repo . '/tools/build-release.php') . ' install --src=' . SITE . ' --dist=' . WORK . '/dist0');
    $base = glob(WORK . '/dist0/*-install.zip')[0] ?? '';
    $build = static fn(string $out, string $extra = '') => sh('php ' . escapeshellarg($repo . '/tools/build-release.php') . " update --src=$next --dist=" . WORK . '/dist1 --key=' . WORK . "/signing.key --from=$base --out=$out --changelog='Test actualizare|A doua linie' $extra");
    @mkdir(WORK . '/dist1');
    $pkg = WORK . '/dist1/update-ok.zip';
    $log = $build($pkg);
    T::ok(is_file($pkg), 'Pachetul de actualizare ' . $v1 . ' a fost construit și semnat', $log);
    $z = new ZipArchive();
    $z->open($pkg);
    $manifest = json_decode((string)$z->getFromName('manifest.json'), true);
    $z->close();
    T::ok(count($manifest['files']) <= 6 && isset($manifest['files']['app/version.php'], $manifest['files']['app/migrations/9001_test_update.php']), 'Pachetul conține doar fișierele modificate (' . count($manifest['files']) . ')');

    $U = '\Fumuri\Services\Updater';
    // 1) pachet modificat dupa semnare
    $tampered = WORK . '/dist1/tampered.zip';
    copy($pkg, $tampered);
    $z->open($tampered);
    $z->addFromString('files/app/version.php', "<?php\nreturn '9.9.9'; // malitios\n");
    $z->close();
    $r = $U::inspect($tampered);
    T::ok(!$r['ok'] && str_contains(implode(' ', $r['errors']), 'modificat'), 'Fișier modificat după semnare → respins (integritate SHA-256)', implode(' | ', $r['errors']));
    // 2) manifest modificat => semnatura invalida
    $forged = WORK . '/dist1/forged.zip';
    copy($pkg, $forged);
    $z->open($forged);
    $m2 = $manifest;
    $m2['version'] = '2.0.0';
    $z->addFromString('manifest.json', json_encode($m2));
    $z->close();
    $r = $U::inspect($forged);
    T::ok(!$r['ok'] && str_contains(implode(' ', $r['errors']), 'Semnătura'), 'Manifest modificat → semnătură invalidă → respins', implode(' | ', $r['errors']));
    // 3) pachet semnat cu alta cheie
    $kp2 = sodium_crypto_sign_keypair();
    $other = WORK . '/dist1/otherkey.zip';
    copy($pkg, $other);
    $z->open($other);
    $z->addFromString('manifest.sig', base64_encode(sodium_crypto_sign_detached((string)json_encode($manifest, JSON_PRETTY_PRINT), sodium_crypto_sign_secretkey($kp2))));
    $z->close();
    T::ok(!$U::inspect($other)['ok'], 'Pachet semnat cu o cheie străină → respins');
    // 4) ZIP Slip si cai interzise, semnate corect (simuleaza o cheie compromisa / eroare de build)
    $secret = base64_decode((string)file_get_contents(WORK . '/signing.key'));
    $evil = static function (array $files, array $extraEntries = []) use ($secret): string {
        $path = WORK . '/dist1/evil-' . bin2hex(random_bytes(4)) . '.zip';
        $z = new ZipArchive();
        $z->open($path, ZipArchive::CREATE);
        $manifest = ['name' => 'fumuri', 'version' => '99.0.0', 'min_version' => '1.0.0', 'created_at' => date('c'), 'files' => [], 'delete' => []];
        foreach ($files as $rel => $content) {
            $manifest['files'][$rel] = hash('sha256', $content);
            $z->addFromString('files/' . $rel, $content);
        }
        foreach ($extraEntries as $name => $content) {
            $z->addFromString($name, $content);
        }
        $json = (string)json_encode($manifest);
        $z->addFromString('manifest.json', $json);
        $z->addFromString('manifest.sig', base64_encode(sodium_crypto_sign_detached($json, $secret)));
        $z->close();
        return $path;
    };
    foreach ([
        '../../evil.php' => 'cale cu ../ (ZIP Slip)',
        'storage/config.php' => 'suprascrierea configurației',
        'uploads/shell.php' => 'scriere în uploads/',
        '/etc/passwd' => 'cale absolută',
        'app/../../x.php' => 'traversare ascunsă',
    ] as $rel => $label) {
        $r = $U::inspect($evil([$rel => '<?php // x']));
        T::ok(!$r['ok'] && str_contains(implode(' ', $r['errors']), 'nepermisă'), "Pachet cu $label → respins", implode(' | ', $r['errors']));
    }
    $r = $U::inspect($evil(['app/ok.php' => '<?php'], ['files/app/extra.php' => '<?php // nedeclarat']));
    T::ok(!$r['ok'], 'Fișier prezent în arhivă dar nedeclarat în manifest → respins', implode(' | ', $r['errors']));
    T::ok(!is_file(SITE . '/../evil.php') && !is_file(WORK . '/evil.php'), 'Niciun fișier nu a fost scris în afara aplicației');

    // 5) aplicare prin interfata de administrare
    $admin = new Client();
    $admin->login();
    $page = $admin->get('/control/actualizari');
    $ch = curl_init(BASE . '/control/actualizari/incarca');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_COOKIEFILE => $admin->jar, CURLOPT_COOKIEJAR => $admin->jar,
        CURLOPT_HTTPHEADER => ['Origin: ' . BASE], CURLOPT_POSTFIELDS => ['_csrf' => Client::csrf($page['body']), 'package' => new CURLFile($tampered, 'application/zip', 'FUMURI-update.zip')]]);
    curl_exec($ch);
    curl_close($ch);
    T::ok(!is_file(SITE . '/storage/updates/pending.zip'), 'Pachetul modificat încărcat prin Control Center este respins și șters');
    $page = $admin->get('/control/actualizari');
    $ch = curl_init(BASE . '/control/actualizari/incarca');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_COOKIEFILE => $admin->jar, CURLOPT_COOKIEJAR => $admin->jar,
        CURLOPT_HTTPHEADER => ['Origin: ' . BASE], CURLOPT_POSTFIELDS => ['_csrf' => Client::csrf($page['body']), 'package' => new CURLFile($pkg, 'application/zip', 'FUMURI-update.zip')]]);
    curl_exec($ch);
    curl_close($ch);
    $page = $admin->get('/control/actualizari');
    T::ok(is_file(SITE . '/storage/updates/pending.zip') && str_contains($page['body'], 'Actualizare pregătită: versiunea ' . $v1) && str_contains($page['body'], 'Test actualizare'), 'Pachetul valid este acceptat și prezentat (versiune, noutăți) înainte de aplicare');
    $ordersBefore = (int)val('SELECT COUNT(*) FROM orders');
    $priceBefore = (int)val("SELECT price_cents FROM products WHERE slug = 'southern-combo'");
    $uploadsBefore = count(glob(SITE . '/uploads/catalog/*'));
    $configBefore = md5_file(SITE . '/storage/config.php');
    $r = $admin->adminPost('/control/actualizari/aplica', ['current' => 'parola-gresita'], '/control/actualizari');
    T::ok((string)(require SITE . '/app/version.php') === $v0 || trim(sh('php -r ' . escapeshellarg('echo require "' . SITE . '/app/version.php";'))) === $v0, 'Fără parola administratorului, actualizarea nu pornește');
    $r = $admin->adminPost('/control/actualizari/aplica', ['current' => ADMIN_PASS], '/control/actualizari');
    $ver = trim(sh('php -r ' . escapeshellarg('echo require "' . SITE . '/app/version.php";')));
    T::eq($ver, $v1, 'Actualizarea a fost aplicată: versiunea instalată este ' . $v1);
    T::eq(json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'test.update_marker'")), 'ok', 'Migrația din pachet a fost rulată');
    T::ok(!is_file(SITE . '/app/lang/en.php') || !isset($manifest['delete'][0]), 'Fișierele eliminate din noua versiune sunt șterse');
    T::ok((int)val('SELECT COUNT(*) FROM orders') === $ordersBefore && (int)val("SELECT price_cents FROM products WHERE slug = 'southern-combo'") === $priceBefore && count(glob(SITE . '/uploads/catalog/*')) === $uploadsBefore && md5_file(SITE . '/storage/config.php') === $configBefore,
        'Comenzile, prețurile, fotografiile și configurația NU au fost modificate de actualizare');
    T::ok(!is_file(SITE . '/storage/maintenance.flag'), 'Modul de mentenanță este dezactivat la final');
    T::ok((int)val("SELECT COUNT(*) FROM backups WHERE kind = 'pre-update'") >= 1, 'Înaintea actualizării s-a creat automat un backup');
    T::ok(val("SELECT status FROM update_log ORDER BY id DESC LIMIT 1") === 'success', 'Actualizarea este consemnată în jurnal');
    T::eq((new Client())->get('/')['code'], 200, 'Site-ul funcționează după actualizare');
    // 6) aceeasi versiune a doua oara
    $r = $U::inspect($pkg);
    $out = trim(sh('cd ' . SITE . ' && php -r ' . escapeshellarg('define("FUMURI_ROOT", "' . SITE . '"); require "vendor/autoload.php"; \Fumuri\Core\App::boot(require "storage/config.php"); $r = \Fumuri\Services\Updater::inspect("' . $pkg . '"); echo $r["ok"] ? "ok" : implode("|", $r["errors"]);')));
    T::ok(str_contains($out, 'deja instalată'), 'Reaplicarea aceleiași versiuni (sau o versiune mai veche) este refuzată', $out);

    // 7) actualizare care esueaza la migrare => revenire automata
    $bad = WORK . '/bad';
    sh("rm -rf $bad && mkdir -p $bad && rsync -a --exclude '/storage/*' --exclude '/uploads/*' " . SITE . "/ $bad/");
    file_put_contents($bad . '/app/version.php', "<?php\nreturn '$v2';\n");
    file_put_contents($bad . '/app/migrations/9002_broken.php', "<?php\nreturn static function (\\Fumuri\\Core\\Db \$db): void { \$db->pdo->exec('CREATE TABLE half_done (id INT)'); \$db->pdo->exec('ALTER TABLE tabela_inexistenta ADD x INT'); };\n");
    file_put_contents($bad . '/app/views/public/error.php', file_get_contents($bad . '/app/views/public/error.php') . "\n<!-- stricat -->\n");
    sh('php ' . escapeshellarg($repo . '/tools/build-release.php') . ' install --src=' . SITE . ' --dist=' . WORK . '/dist2');
    $base2 = glob(WORK . '/dist2/*-install.zip')[0] ?? '';
    $badPkg = WORK . '/dist1/update-bad.zip';
    sh('php ' . escapeshellarg($repo . '/tools/build-release.php') . " update --src=$bad --dist=" . WORK . '/dist1 --key=' . WORK . "/signing.key --from=$base2 --out=$badPkg");
    copy($badPkg, SITE . '/storage/updates/pending.zip');
    $admin->adminPost('/control/actualizari/aplica', ['current' => ADMIN_PASS], '/control/actualizari');
    $ver = trim(sh('php -r ' . escapeshellarg('echo require "' . SITE . '/app/version.php";')));
    T::eq($ver, $v1, 'Actualizare cu migrație defectă: fișierele revin la versiunea anterioară');
    T::ok(!is_file(SITE . '/app/migrations/9002_broken.php') && !str_contains((string)file_get_contents(SITE . '/app/views/public/error.php'), 'stricat'), 'Fișierele noi sunt eliminate, cele înlocuite sunt restaurate');
    T::ok((int)val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'half_done'") === 0 && (int)val('SELECT COUNT(*) FROM orders') === $ordersBefore, 'Baza de date este restaurată din backupul automat (modificările parțiale dispar, comenzile rămân)');
    T::ok(!is_file(SITE . '/storage/maintenance.flag') && (new Client())->get('/')['code'] === 200, 'După revenire, site-ul este din nou online');
    T::ok(val("SELECT status FROM update_log ORDER BY id DESC LIMIT 1") === 'failed', 'Eșecul este consemnat în jurnalul de actualizări');
});

$section('13. Instalare din arhiva ZIP', static function () use ($repo) {
    $zip = glob($repo . '/dist/FUMURI-v*-install.zip')[0] ?? '';
    if (!T::ok($zip !== '', 'Arhiva de instalare există în dist/')) {
        return;
    }
    $dir = WORK . '/install-site';
    sh("rm -rf $dir && mkdir -p $dir && cd $dir && unzip -q " . escapeshellarg($zip));
    $names = sh('unzip -Z1 ' . escapeshellarg($zip));
    T::ok(!preg_match('#^storage/(config\.php|logs/.+|sessions/.+|backups/.+)#m', $names) && !str_contains($names, '.git/') && !str_contains($names, 'node_modules'), 'Arhiva nu conține configurație, jurnale, sesiuni, backupuri sau fișiere de dezvoltare');
    T::ok(str_contains($names, "vendor/autoload.php") && str_contains($names, 'assets/app.css') && str_contains($names, 'install/index.php') && str_contains($names, 'uploads/catalog/southern-combo.jpg'), 'Arhiva conține dependențele, fișierele compilate, installerul și fotografiile');
    $pdo = new PDO('mysql:host=127.0.0.1', 'fumuri', 'devpass');
    $pdo->exec('DROP DATABASE IF EXISTS fumuri_test_install');
    $pdo->exec('CREATE DATABASE fumuri_test_install CHARACTER SET utf8mb4');
    $spec = [0 => ['pipe', 'r'], 1 => ['file', WORK . '/install.log', 'a'], 2 => ['file', WORK . '/install.log', 'a']];
    $proc = proc_open(['php', '-S', '127.0.0.1:8094', '-t', $dir, $repo . '/tools/dev-router.php'], $spec, $pp, null, ['PHP_CLI_SERVER_WORKERS' => '4', 'PATH' => getenv('PATH')]);
    usleep(900000);
    $c = new Client('http://127.0.0.1:8094');
    $r = $c->get('/');
    T::ok($r['code'] === 302 && str_ends_with($r['location'], '/install/'), 'Înainte de instalare, site-ul trimite către installer');
    $p = $c->get('/install/');
    $csrf = Client::csrf($p['body']);
    T::ok($p['code'] === 200 && str_contains($p['body'], 'Verificarea serverului') && !str_contains($p['body'], 'LIPSEȘTE'), 'Pasul 1: cerințele serverului sunt verificate');
    $c->post('/install/', ['_csrf' => $csrf, 'step' => 2]);
    $r = $c->post('/install/', ['_csrf' => $csrf, 'step' => 3, 'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_name' => 'fumuri_test_install', 'db_user' => 'fumuri', 'db_pass' => 'gresita']);
    T::ok(str_contains($r['body'], 'Conexiunea a eșuat') && !str_contains($r['body'], 'gresita'), 'Pasul 2: date greșite → mesaj clar, parola nu este reafișată');
    $r = $c->post('/install/', ['_csrf' => $csrf, 'step' => 3, 'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_name' => 'fumuri_test_install', 'db_user' => 'fumuri', 'db_pass' => 'devpass']);
    T::ok(str_contains($r['body'], 'Conexiune reușită'), 'Pasul 2: conexiunea la baza de date este testată');
    $r = $c->post('/install/', ['_csrf' => $csrf, 'step' => 4, 'app_url' => 'http://127.0.0.1:8094', 'admin_name' => 'Admin', 'admin_email' => 'a@b.ro', 'admin_pass' => 'slaba', 'admin_pass2' => 'slaba']);
    T::ok(str_contains($r['body'], '12 caractere') && !is_file($dir . '/storage/config.php'), 'Pasul 3: parola slabă a administratorului este refuzată');
    $r = $c->post('/install/', ['_csrf' => $csrf, 'step' => 4, 'app_url' => 'http://127.0.0.1:8094', 'admin_name' => 'Admin', 'admin_email' => 'a@b.ro', 'admin_pass' => 'Parola-Buna-2026', 'admin_pass2' => 'Parola-Buna-2026']);
    T::ok(str_contains($r['body'], 'Instalare finalizată') && is_file($dir . '/storage/config.php'), 'Instalarea se finalizează și creează configurația');
    T::eq($c->get('/install/')['code'], 403, 'După instalare, installerul este dezactivat (403)');
    $r = $c->post('/install/', ['_csrf' => $csrf, 'step' => 4, 'app_url' => 'http://x', 'admin_name' => 'Hacker', 'admin_email' => 'h@x.ro', 'admin_pass' => 'Parola-Buna-2026', 'admin_pass2' => 'Parola-Buna-2026']);
    $pdo->exec('USE fumuri_test_install');
    T::ok($r['code'] === 403 && (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 1, 'Installerul nu poate fi folosit pentru a crea un al doilea administrator');
    T::ok((int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() > 100 && (int)$pdo->query('SELECT COUNT(*) FROM campaigns WHERE is_active = 1')->fetchColumn() === 0, 'Meniul este încărcat; campaniile sunt inactive până la confirmarea administratorului');
    T::ok((int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn() === 0 && (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() === 0, 'Instalarea nu conține comenzi sau clienți fictivi');
    foreach (['/' => 200, '/meniu' => 200, '/control/login' => 200, '/storage/config.php' => 403] as $u => $code) {
        T::eq($c->get($u)['code'], $code, "Site-ul instalat: $u → $code");
    }
    $login = new Client('http://127.0.0.1:8094');
    $r = $login->login('a@b.ro', 'Parola-Buna-2026');
    T::ok(str_ends_with($r['location'], '/control') && $login->get('/control')['code'] === 200, 'Administratorul creat la instalare se poate autentifica');
    proc_terminate($proc);
    sh('pkill -f "php -S 127.0.0.1:8094"');
    $pdo->exec('DROP DATABASE fumuri_test_install');
});

$section('14. Module de administrare: salvări și validări', static function () use ($xmas, $combo) {
    resetOrders();
    q("DELETE FROM settings WHERE `key` LIKE 'stripe.%secret'");
    $a = new Client();
    $a->login();
    $get = static fn(string $k) => json_decode((string)val('SELECT `value` FROM settings WHERE `key` = ?', [$k]), true);
    $base = ['name' => 'FUMURI', 'tagline' => 'No smoke, no fun', 'phone' => '+40749841894', 'email' => 'office@restaurantfumuri.ro', 'address' => 'Str. Exemplu nr. 1',
        'city' => 'Târgu Mureș', 'county' => 'Mureș', 'postal_code' => '540000', 'legal_name' => 'Firma Test SRL', 'cui' => 'RO12345678', 'reg_com' => 'J26/100/2020',
        'legal_address' => 'Str. Sediu nr. 2, Târgu Mureș', 'geo_lat' => '', 'geo_lng' => '', 'maps_url' => '', 'facebook' => '', 'instagram' => '', 'tiktok' => '',
        'number_prefix' => 'FM', 'menu_ordering' => '0', 'show_bar_menu' => '1'];
    // --- Setari generale
    $a->adminPost('/control/setari', $base, '/control/setari');
    T::ok($get('business.address') === 'Str. Exemplu nr. 1' && $get('business.cui') === 'RO12345678', 'Setări generale: adresa și datele firmei se salvează');
    $home = (new Client())->get('/');
    T::ok(str_contains($home['body'], 'Str. Exemplu nr. 1') && str_contains($home['body'], '"streetAddress":"Str. Exemplu nr. 1"'), 'Adresa apare în subsolul site-ului și în datele structurate');
    $terms = (new Client())->get('/termeni-si-conditii');
    T::ok(str_contains($terms['body'], 'Firma Test SRL') && !str_contains($terms['body'], 'class="todo"'), 'Paginile juridice preiau datele firmei (dispare marcajul „de completat”)');
    $a->adminPost('/control/setari', ['maps_url' => 'javascript:alert(1)', 'address' => 'ALTA'] + $base, '/control/setari');
    T::ok($get('business.maps_url') === '' && $get('business.address') === 'Str. Exemplu nr. 1', 'Link invalid (javascript:) → formularul este respins, nimic nu se salvează');
    $a->adminPost('/control/setari', ['geo_lat' => 'abc'] + $base, '/control/setari');
    T::ok($get('business.geo_lat') === '' || $get('business.geo_lat') === null, 'Coordonate nenumerice → respinse');
    // --- Marketing
    $mk = ['gtm_id' => '', 'ga4_id' => '', 'ads_id' => '', 'ads_purchase_label' => '', 'meta_pixel_id' => ''];
    $a->adminPost('/control/marketing', ['gtm_id' => '"><script>alert(1)</script>'] + $mk, '/control/marketing');
    T::ok(($get('tracking.gtm_id') ?? '') === '', 'Marketing: un ID GTM invalid este respins');
    $a->adminPost('/control/marketing', ['ga4_id' => 'G-ABC1234567'] + $mk, '/control/marketing');
    $home = (new Client())->get('/');
    T::ok($get('tracking.ga4_id') === 'G-ABC1234567' && str_contains($home['body'], 'data-consent') && str_contains($home['body'], "analytics_storage:'denied'") && !str_contains($home['body'], 'googletagmanager.com/gtag/js'),
        'Cu Analytics configurat apare bannerul de consimțământ; scriptul Google NU este încărcat înainte de acord (Consent Mode v2)');
    $a->adminPost('/control/marketing', $mk, '/control/marketing');
    // --- Plati
    $pay = ['pickup_enabled' => '1', 'delivery_enabled' => '0', 'pay_pickup' => '1', 'pay_cod' => '0', 'pay_card' => '0', 'pay_mode' => 'full', 'deposit_percent' => '30',
        'delivery_fee' => '0', 'delivery_free_over' => '0', 'delivery_min_order' => '0', 'orders_min_order' => '0', 'delivery_zone_note' => ''];
    $a->adminPost('/control/plati/setari', ['pay_card' => '1'] + $pay, '/control/plati');
    T::ok(!$get('pay.card.enabled'), 'Plăți: cardul nu poate fi activat fără chei Stripe configurate');
    $a->adminPost('/control/plati/setari', ['pickup_enabled' => '0'] + $pay, '/control/plati');
    T::ok($get('pickup.enabled') !== false, 'Plăți: nu se poate dezactiva și ridicarea, și livrarea');
    $a->adminPost('/control/plati/setari', ['section' => 'stripe', 'stripe_mode' => 'test', 'test_secret' => 'pk_test_gresita', 'test_webhook_secret' => ''], '/control/plati');
    T::ok(val("SELECT 1 FROM settings WHERE `key` = 'stripe.test_secret' AND `value` <> '\"\"'") === null, 'Plăți: o cheie cu prefix greșit (pk_ în loc de sk_) este respinsă');
    $key = 'sk_test_' . bin2hex(random_bytes(12));
    $a->adminPost('/control/plati/setari', ['section' => 'stripe', 'stripe_mode' => 'test', 'test_secret' => $key, 'test_webhook_secret' => WH_SECRET], '/control/plati');
    $stored = (string)val("SELECT `value` FROM settings WHERE `key` = 'stripe.test_secret'");
    $page = $a->get('/control/plati');
    T::ok($stored !== '' && !str_contains($stored, $key) && !str_contains($page['body'], $key) && !str_contains($page['body'], WH_SECRET), 'Plăți: cheile Stripe se salvează criptat și nu mai sunt afișate în pagină');
    $a->adminPost('/control/plati/setari', ['delivery_enabled' => '1', 'pay_cod' => '1', 'delivery_fee' => '15', 'delivery_free_over' => '300'] + $pay, '/control/plati');
    $p = prepare([[$combo, 1]], $xmas);
    T::ok($get('delivery.fee_cents') === 1500 && str_contains($p['html'], 'value="delivery"'), 'Livrarea activată din administrare apare ca opțiune la finalizarea comenzii');
    $o = place($p, ['fulfillment' => 'delivery', 'payment_method' => 'cod', 'address' => 'Str. Client nr. 5, ap. 2', 'city' => 'Târgu Mureș']);
    T::ok($o['ok'] && (int)$o['order']['delivery_fee_cents'] === 1500 && (int)$o['order']['discount_cents'] === 0 && (int)$o['order']['total_cents'] === 19000, 'Comandă cu livrare: taxă 15 lei, fără reducerea de ridicare (175 + 15 = 190 lei)', $o['error']);
    $o = place(prepare([[$combo, 2]], $xmas), ['fulfillment' => 'delivery', 'payment_method' => 'cod', 'address' => 'Str. Client nr. 5', 'city' => 'Târgu Mureș']);
    T::ok($o['ok'] && (int)$o['order']['delivery_fee_cents'] === 0, 'Livrare gratuită peste pragul configurat (300 lei)', $o['error']);
    $o = place(prepare([[$combo, 1]], $xmas), ['fulfillment' => 'delivery', 'payment_method' => 'cod', 'address' => '', 'city' => '']);
    T::ok(!$o['ok'] && str_contains($o['error'], 'adresa'), 'Livrare fără adresă → refuzată', $o['error']);
    $a->adminPost('/control/plati/setari', $pay, '/control/plati');
    // --- Pagini
    $pg = (int)val("SELECT id FROM pages WHERE slug = 'livrare-si-ridicare'");
    $a->adminPost('/control/pagini/salveaza', ['id' => $pg, 'title' => 'Livrare și ridicare', 'slug' => 'livrare-si-ridicare', 'kind' => 'info', 'is_published' => '1', 'show_in_footer' => '1', 'sort' => '40',
        'body' => '<h2>Ridicare</h2><p onclick="steal()">Text <a href="javascript:alert(1)">link</a></p><script>alert(1)</script><iframe src="//evil"></iframe>', 'reviewed' => '1'], '/control/pagini/' . $pg);
    $body = (string)val('SELECT body FROM pages WHERE id = ?', [$pg]);
    T::ok(str_contains($body, '<h2>Ridicare</h2>') && !preg_match('/<script|onclick|javascript:|<iframe/i', $body), 'Pagini: HTML-ul periculos (script, onclick, javascript:, iframe) este eliminat la salvare', $body);
    T::eq((int)val('SELECT needs_review FROM pages WHERE id = ?', [$pg]), 0, 'Pagini: bifa „Am verificat conținutul” scoate pagina din lista de verificat');
    // --- Utilizatori
    $a->adminPost('/control/utilizatori/salveaza', ['name' => 'Coleg Nou', 'email' => 'coleg@fumuri.test', 'role' => 'manager', 'is_active' => '1', 'password' => 'slaba', 'password_confirm' => 'slaba'], '/control/utilizatori');
    T::ok(val("SELECT 1 FROM admins WHERE email = 'coleg@fumuri.test'") === null, 'Utilizatori: parola slabă este refuzată');
    $a->adminPost('/control/utilizatori/salveaza', ['name' => 'Coleg Nou', 'email' => 'coleg@fumuri.test', 'role' => 'superadmin', 'is_active' => '1', 'password' => 'Parola-Coleg-2026', 'password_confirm' => 'Parola-Coleg-2026'], '/control/utilizatori');
    T::ok(val("SELECT 1 FROM admins WHERE email = 'coleg@fumuri.test'") === null, 'Utilizatori: un rol inexistent este refuzat');
    $a->adminPost('/control/utilizatori/salveaza', ['name' => 'Coleg Nou', 'email' => 'coleg@fumuri.test', 'role' => 'marketing', 'is_active' => '1', 'password' => 'Parola-Coleg-2026', 'password_confirm' => 'Parola-Coleg-2026'], '/control/utilizatori');
    $uid = (int)val("SELECT id FROM admins WHERE email = 'coleg@fumuri.test' AND role = 'marketing'");
    T::ok($uid > 0, 'Utilizatori: cont nou creat cu rolul Marketing');
    $m = new Client();
    $m->login('coleg@fumuri.test', 'Parola-Coleg-2026');
    T::ok($m->get('/control/campanii')['code'] === 200 && $m->get('/control/comenzi')['code'] === 403 && $m->get('/control/plati')['code'] === 403 && $m->get('/control/utilizatori')['code'] === 403, 'Rolul Marketing vede campaniile, dar nu comenzile, plățile sau utilizatorii');
    $me = (int)val('SELECT id FROM admins WHERE email = ?', [ADMIN_EMAIL]);
    $a->adminPost('/control/utilizatori/' . $me . '/sterge', [], '/control/utilizatori');
    $a->adminPost('/control/utilizatori/salveaza', ['id' => $me, 'name' => 'Proprietar Test', 'email' => ADMIN_EMAIL, 'role' => 'staff', 'is_active' => '1', 'password' => '', 'password_confirm' => ''], '/control/utilizatori');
    T::ok(val('SELECT role FROM admins WHERE id = ?', [$me]) === 'owner', 'Utilizatori: nu îți poți șterge sau retrograda propriul cont de proprietar');
    $a->adminPost('/control/utilizatori/' . $uid . '/sterge', [], '/control/utilizatori');
    T::ok(val('SELECT 1 FROM admins WHERE id = ?', [$uid]) === null && $m->get('/control/campanii')['code'] === 302, 'Utilizatori: contul șters își pierde imediat accesul');
    // --- Securitate
    $a->adminPost('/control/securitate', ['require_2fa' => '1'], '/control/securitate');
    T::ok(!$get('security.require_2fa'), 'Securitate: 2FA obligatoriu nu poate fi activat cât timp propriul cont nu are 2FA');
    T::ok(str_contains($a->get('/control/securitate')['body'], 'user.') || str_contains($a->get('/control/securitate')['body'], 'settings') || (int)val('SELECT COUNT(*) FROM audit_log') > 5, 'Securitate: jurnalul de audit conține acțiunile efectuate');
    // --- Program si capacitate
    $day = date('Y-m-d', strtotime('+5 days'));
    $a->adminPost('/control/capacitate/zi', ['day' => $day, 'is_blocked' => '1', 'capacity_units' => '', 'note' => 'Închis'], '/control/capacitate?zi=' . $day);
    T::eq((int)val('SELECT is_blocked FROM order_days WHERE day = ?', [$day]), 1, 'Capacitate: ziua poate fi blocată din administrare');
    $p = prepare([[$combo, 1]], $xmas);
    $ids = array_map('intval', array_column(q('SELECT id FROM slots WHERE day = ?', [$day]), 'id'));
    T::ok(!array_intersect($ids, $p['slots']), 'Ziua blocată din administrare dispare din opțiunile clientului');
    $a->adminPost('/control/capacitate/zi', ['day' => $day, 'is_blocked' => '0', 'capacity_units' => '', 'note' => ''], '/control/capacitate?zi=' . $day);
    $slot = $ids[0];
    $o = place(prepare([[$combo, 1]], $xmas), ['slot_id' => $slot]);
    $a->adminPost('/control/capacitate/interval', ['id' => $slot, 'day' => $day, 'capacity_orders' => '0', 'capacity_units' => '', 'fulfillment' => 'both', 'is_blocked' => '0'], '/control/capacitate?zi=' . $day);
    T::ok((int)val('SELECT capacity_orders FROM slots WHERE id = ?', [$slot]) >= 1, 'Capacitate: numărul maxim de comenzi nu poate fi coborât sub comenzile deja primite');
    $a->adminPost('/control/capacitate/interval/' . $slot . '/sterge', [], '/control/capacitate?zi=' . $day);
    T::ok(val('SELECT 1 FROM slots WHERE id = ?', [$slot]) !== null, 'Capacitate: un interval cu comenzi nu poate fi șters');
    // --- Emailuri
    $a->adminPost('/control/emailuri/setari', ['driver' => 'smtp', 'host' => 'mail.exemplu.ro', 'port' => '465', 'encryption' => 'ssl', 'user' => 'office@exemplu.ro', 'mail_pass' => 'ParolaSmtpSecreta1', 'from_name' => 'FUMURI', 'from_email' => 'office@restaurantfumuri.ro', 'notify_emails' => "office@restaurantfumuri.ro, nu-e-email"], '/control/emailuri');
    $stored = (string)val("SELECT `value` FROM settings WHERE `key` = 'mail.pass'");
    T::ok(!str_contains($stored, 'ParolaSmtpSecreta1') && !str_contains($a->get('/control/emailuri')['body'], 'ParolaSmtpSecreta1'), 'Emailuri: parola SMTP este criptată și nu este reafișată');
    $a->adminPost('/control/emailuri/setari', ['driver' => 'log', 'host' => '', 'port' => '465', 'encryption' => 'ssl', 'user' => '', 'mail_pass' => '', 'from_name' => 'FUMURI', 'from_email' => 'office@restaurantfumuri.ro', 'notify_emails' => 'office@restaurantfumuri.ro'], '/control/emailuri');
    T::eq($get('mail.driver'), 'log', 'Emailuri: setările se salvează');
    $n = (int)val('SELECT COUNT(*) FROM email_log');
    $a->adminPost('/control/emailuri/test', ['to' => 'test@example.com'], '/control/emailuri');
    T::eq((int)val('SELECT COUNT(*) FROM email_log'), $n + 1, 'Emailuri: „Trimite email de test” funcționează');
    // --- Clienti
    $csv = $a->get('/control/clienti/export');
    T::ok($csv['code'] === 200 && str_starts_with($csv['body'], "\xEF\xBB\xBF") && str_contains($csv['head'], 'attachment'), 'Clienți: export CSV');
    $cid = (int)val('SELECT c.id FROM customers c JOIN orders o ON o.customer_email = c.email ORDER BY c.id LIMIT 1');
    $email = (string)val('SELECT email FROM customers WHERE id = ?', [$cid]);
    $a->adminPost('/control/clienti/' . $cid . '/sterge', [], '/control/clienti');
    T::ok(val('SELECT 1 FROM customers WHERE id = ?', [$cid]) === null && (int)val('SELECT COUNT(*) FROM orders WHERE customer_email = ?', [$email]) === 0 && (int)val("SELECT COUNT(*) FROM orders WHERE customer_name = 'Client șters'") >= 1,
        'Clienți: ștergerea datelor personale (GDPR) anonimizează comenzile, fără a le șterge');
    // --- Limbi
    $a->adminPost('/control/traduceri/limbi', ['locales' => ['ro', 'hu', 'en']], '/control/traduceri');
    $hu = (new Client())->get('/hu/');
    $en = (new Client())->get('/en/meniu');
    T::ok($hu['code'] === 200 && str_contains($hu['body'], '<html lang="hu">') && str_contains($hu['body'], 'hreflang="hu-RO"') && str_contains($hu['body'], 'hreflang="x-default"'), 'Limbi: după activare, /hu/ răspunde în maghiară, cu hreflang corect');
    T::ok($en['code'] === 200 && str_contains($en['body'], '<html lang="en">') && str_contains($en['body'], 'Southern Combo'), 'Limbi: /en/meniu răspunde în engleză');
    $a->adminPost('/control/traduceri/limbi', ['locales' => ['ro']], '/control/traduceri');
    T::eq((new Client())->get('/hu/')['code'], 404, 'Limbi: o limbă dezactivată nu mai este publică');
    // --- Campanie: dezactivare fara cod
    q('UPDATE campaigns SET is_active = 0 WHERE id = ?', [$xmas]);
    T::ok((new Client())->get('/platouri-craciun/')['code'] === 404 && !str_contains((new Client())->get('/')['body'], '/platouri-craciun/'), 'Campania dezactivată dispare de pe site (pagină, meniu, prima pagină)');
    q('UPDATE campaigns SET is_active = 1 WHERE id = ?', [$xmas]);
});

require __DIR__ . '/reservations.php';
require __DIR__ . '/catering.php';
require __DIR__ . '/brand.php';
require __DIR__ . '/club.php';
require __DIR__ . '/legal.php';
require __DIR__ . '/reports.php';
require __DIR__ . '/giftnews.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/craciun.php';
require __DIR__ . '/robustete.php';
require __DIR__ . '/revelion.php';
require __DIR__ . '/seo.php';

// ------------------------------------------------------------------ rulare
$start = microtime(true);
foreach ($sections as $name => $fn) {
    if ($only !== '' && !str_contains(mb_strtolower($name), mb_strtolower($only))) {
        continue;
    }
    T::section($name);
    try {
        $fn();
    } catch (Throwable $e) {
        T::ok(false, 'Secțiunea s-a oprit cu o excepție', get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    }
}
$secs = round(microtime(true) - $start, 1);
echo "\n" . str_repeat('─', 60) . "\n";
echo T::$fail === 0 ? "\033[32mTOATE TESTELE AU TRECUT\033[0m" : "\033[31m" . T::$fail . " TESTE EȘUATE\033[0m";
echo ': ' . T::$pass . ' reușite, ' . T::$fail . " eșuate, {$secs}s\n";
foreach (T::$failures as $f) {
    echo "  - $f\n";
}
if ($only === '') {
    file_put_contents(WORK . '/results.json', json_encode(['date' => date('c'), 'pass' => T::$pass, 'fail' => T::$fail, 'seconds' => $secs, 'php' => PHP_VERSION,
        'db' => (string)val('SELECT VERSION()'), 'sections' => T::$report, 'failures' => T::$failures], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
exit(T::$fail === 0 ? 0 : 1);
