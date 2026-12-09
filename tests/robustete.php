<?php
/** Teste pentru v1.9.1: pagina de autentificare, proportiile din Control Center si parametrii neasteptati din adrese si formulare. Inclus de tests/run.php. */
declare(strict_types=1);

$section('30. Robustețe: parametri neașteptați și proporțiile din Control Center', static function () use ($pid, $repo, $xmas) {
    resetOrders();
    resetLimits();
    $logs = static fn(): string => implode('', array_map(static fn($f) => (string)file_get_contents($f), glob(SITE . '/storage/logs/{error,php}-*.log', GLOB_BRACE) ?: []));
    $before = strlen($logs());

    // --- pagina de autentificare ocupa tot ecranul
    $guest = new Client();
    $login = $guest->get('/control/login');
    T::ok($login['code'] === 200 && (bool)preg_match('/<body[^>]*class="[^"]*\bis-bare\b/', $login['body']) && str_contains($login['body'], 'class="auth"'),
        'Pagina de autentificare folosește aspectul fără meniu (formular centrat pe tot ecranul)');
    $css = preg_replace('/\s+/', '', (string)file_get_contents(SITE . '/assets/admin.css'));
    T::ok(str_contains($css, '.is-bare.main{padding:0;max-width:none'), 'Pe paginile fără meniu, conținutul nu mai are margini și lățime maximă (fără chenar deschis în jurul formularului)');
    T::ok((bool)preg_match('/\.auth\{[^}]*min-height:100dvh/', $css), 'Formularul de autentificare este centrat pe înălțimea reală a ecranului (inclusiv pe telefon)');
    T::ok((bool)preg_match('/\.top__right\.linkbtn\{[^}]*min-height:40px/', $css), 'Butonul „Ieșire” are o zonă de atingere de 40 px');
    T::ok(str_contains($css, '.form-grid--pairs{') && (bool)preg_match('/\.pair>\*\{flex:1(10(%|px)?)?;min-width:0/', $css), 'Perechile de câmpuri (ore de început și de sfârșit) au coloane proprii și nu se suprapun', substr($css, (int)strpos($css, '.pair'), 80));
    T::ok(!str_contains($css, 'td.actions{white-space:nowrap'), 'Butoanele de pe rândurile tabelelor pot trece unul sub altul (nu mai rămân ascunse în dreapta)');
    T::ok((bool)preg_match('/@media\(max-width:1279px\)\{\.side\{/', $css), 'Sub 1280 px meniul lateral devine sertar, iar tabelele folosesc toată lățimea');

    // --- autentificare cu campuri trimise ca tablou
    $csrf = Client::csrf($login['body']);
    $r = $guest->req('POST', '/control/login', '_csrf=' . $csrf . '&email[]=x&password[]=y');
    T::ok($r['code'] < 500, 'Autentificare cu email și parolă trimise ca tablou: fără eroare de server', (string)$r['code']);
    $r = $guest->req('POST', '/control/login', '_csrf=' . Client::csrf($guest->get('/control/login')['body']) . '&email=' . urlencode(ADMIN_EMAIL) . '&password[a][b]=1');
    T::ok($r['code'] < 500 && $guest->get('/control')['code'] === 302, 'Parola trimisă ca tablou nu autentifică și nu produce eroare', $r['code'] . ' ' . $r['location']);
    resetLimits();

    // --- adrese publice cu parametri tablou
    $bad = [];
    $pub = new Client();
    foreach (['/plata/succes?session_id[]=1', '/plata/anulata?order[]=1', '/plata/anulata?token[]=1', '/club?ref[]=1', '/club?cod[]=1', '/meniu?q[]=1', '/meniu?categorie[]=1', '/?lang[]=hu', '/rezervari?data[]=1', '/contact?trimis[]=1', '/sitemap.xml?x[]=1'] as $u) {
        $code = $pub->get($u)['code'];
        if ($code >= 500) {
            $bad[] = $u . ' → ' . $code;
        }
    }
    T::ok(!$bad, 'Paginile publice primesc parametri de tip tablou fără eroare de server', implode('; ', $bad));

    // --- cos si finalizare: valori tablou in JSON
    $bad = [];
    $add = $pub->json('/api/cart/add', ['product_id' => $pid('southern-combo'), 'qty' => 1, 'campaign_id' => $xmas]);
    foreach ([
        ['/api/cart/add', ['product_id' => ['a'], 'qty' => ['b'], 'campaign_id' => ['c']]],
        ['/api/cart/add', ['product_id' => $pid('southern-combo'), 'qty' => 1, 'campaign_id' => $xmas, 'options' => 'x', 'note' => ['n']]],
        ['/api/cart/update', ['key' => ['x'], 'qty' => ['y']]],
        ['/api/cart/update', ['key' => 'x', 'qty' => '1e99']],
        ['/api/cart/remove', ['key' => ['x' => ['y']]]],
        ['/api/cart/coupon', ['code' => ['x']]],
        ['/api/checkout/quote', ['fulfillment' => ['x'], 'payment_method' => ['y'], 'email' => ['z'], 'slot_id' => ['w']]],
        ['/api/checkout/quote', ['fulfillment' => 'pickup', 'slot_id' => '99999999999999999999999']],
    ] as [$u, $data]) {
        $code = $pub->json($u, $data)['code'];
        if ($code >= 500) {
            $bad[] = $u . ' ' . json_encode($data) . ' → ' . $code;
        }
    }
    T::ok(!$bad, 'Coșul și finalizarea comenzii primesc valori de tip tablou sau numere uriașe fără eroare de server', implode('; ', $bad));
    $cart = $pub->get('/api/cart');
    T::ok($add['code'] === 200 && str_contains($pub->get('/cos')['body'], 'Southern Combo'), 'După cererile greșite, coșul clientului este neschimbat', (string)$cart['code']);

    // --- Control Center: filtre tablou, pagini uriase, stari necunoscute
    $c = new Client();
    $c->login();
    $bad = [];
    foreach ([
        '/control/comenzi?q[]=1&status[]=1&plata[]=1&campanie[]=1&de_la[]=1&pana_la[]=1&p[]=1',
        '/control/comenzi?p=99999999999999999999', '/control/comenzi?p=-5', '/control/comenzi?p=1e30',
        '/control/comenzi/productie?zi[]=1', '/control/comenzi/centralizator?zi[]=1', '/control/azi?zi[]=1',
        '/control/rezervari?status[]=1&zi[]=1', '/control/rezervari?status=inexistent', '/control/catering?status[]=1', '/control/catering?status=inexistent',
        '/control/club?q[]=1&p[]=1', '/control/club?p=99999999999999999999', '/control/club/carduri?filtru[]=1&p=99999999999999999999',
        '/control/clienti?q[]=1&segment[]=1&p=99999999999999999999', '/control/produse?q[]=1&filtru[]=1&categorie[]=1',
        '/control/mentenanta/jurnal?f[]=1', '/control/securitate?actiune[]=1&utilizator[]=1&p=99999999999999999999',
        '/control/rapoarte?perioada[]=1&de_la[]=1&pana_la[]=1&baza[]=1', '/control/capacitate?zi[]=1', '/control/fotografii?dosar[]=1&p[]=1',
        '/control/traduceri?limba[]=1&q[]=1', '/control/newsletter?p[]=1', '/control/promotii?x[]=1',
    ] as $u) {
        $code = $c->get($u)['code'];
        if ($code >= 500) {
            $bad[] = $u . ' → ' . $code;
        }
    }
    T::ok(!$bad, 'Paginile din Control Center primesc filtre de tip tablou, pagini uriașe și stări necunoscute fără eroare de server', implode('; ', $bad));
    $r = $c->get('/control/rezervari?status=inexistent');
    T::ok($r['code'] === 200 && str_contains($r['body'], 'Următoarele rezervări'), 'Un filtru de stare necunoscut la rezervări este ignorat (se afișează lista obișnuită)');

    // --- parole de confirmare trimise ca tablou
    $page = $c->get('/control/profil');
    $r = $c->req('POST', '/control/profil/parola', '_csrf=' . Client::csrf($page['body']) . '&current[]=a&password[]=b&password_confirm[]=c');
    T::ok($r['code'] < 500, 'Schimbarea parolei cu câmpuri trimise ca tablou: fără eroare de server', (string)$r['code']);
    T::ok((new Client())->login()['code'] === 302, 'Parola administratorului a rămas neschimbată');

    // --- sume in casetele de sinteza
    T::eq(money_card(344375), '3.443,75 lei', 'În casetele de sinteză, suma și moneda sunt despărțite de un spațiu obișnuit (moneda poate trece întreagă pe rândul următor)');
    T::ok(str_contains(money(344375), "\u{00A0}"), 'În restul site-ului, suma și moneda rămân pe același rând');
    $dash = $c->get('/control')['body'];
    T::ok(!preg_match('/class="stat__value">[^<]*(\xC2\xA0|&nbsp;)lei/', $dash) && (bool)preg_match('/class="stat__value">[\d.,]+ lei</', $dash), 'Panoul principal afișează sumele din casete cu spațiu obișnuit');
    $rez = $c->get('/control/rezervari')['body'];
    T::ok(str_contains($rez, 'form-grid form-grid--pairs') && substr_count($rez, 'class="pair"') === 7, 'Setările de rezervări: cele 7 zile au câte o pereche de ore aliniată');
    foreach (['/control/backup', '/control/club/carduri'] as $u) {
        T::ok(str_contains($c->get($u)['body'], 'grid--side-late'), 'Pe laptop, panoul lateral coboară sub tabel: ' . $u);
    }

    // --- Request: citirea sigura a parametrilor
    $_GET = ['a' => ['x'], 'b' => 'text', 'n' => '99999999999999999999', 'm' => '12'];
    $_POST = ['p' => ['x'], 's' => '  cu spatii  '];
    $req = new \Fumuri\Core\Request();
    T::ok($req->get('a') === null && $req->get('a', 'implicit') === 'implicit' && $req->get('b') === 'text', 'Request::get() tratează un parametru trimis ca tablou drept absent');
    T::ok($req->postStr('p') === '' && $req->postStr('s') === '  cu spatii  ' && $req->postStr('lipsa', 'x') === 'x', 'Request::postStr() păstrează textul nemodificat și ignoră tablourile');
    $_GET = $_POST = [];

    T::eq(strlen($logs()), $before, 'Nicio eroare nouă în jurnalul serverului după toate aceste cereri');
});
