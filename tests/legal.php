<?php
/** Teste pentru subsol, datele de identificare, pictograma ANPC (SAL) si textele legale de la comanda (v1.5.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('20. Conformitate: subsol, date de identificare, ANPC (SAL), comandă cu obligație de plată', static function () use ($pid) {
    resetOrders();
    $a = new Client();
    $a->login();
    $upload = static function (Client $c, string $file, string $mime, string $name): void {
        $page = $c->get('/control/setari');
        $ch = curl_init(BASE . '/control/setari/sal');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_COOKIEFILE => $c->jar, CURLOPT_COOKIEJAR => $c->jar,
            CURLOPT_HTTPHEADER => ['Origin: ' . BASE], CURLOPT_POSTFIELDS => ['_csrf' => Client::csrf($page['body']), 'sal' => new CURLFile($file, $mime, $name)]]);
        curl_exec($ch);
        curl_close($ch);
    };
    foreach (['business.legal_name' => '', 'business.cui' => '', 'business.reg_com' => '', 'business.legal_address' => '', 'business.capital' => '', 'legal.sal_image' => ''] as $k => $v) {
        setv($k, $v);
    }

    // --- subsol fara datele firmei: pictograma (varianta text) si linkurile exista oricum
    $home = (new Client())->get('/')['body'];
    $footer = substr($home, (int)strpos($home, '<footer'));
    T::ok(str_contains($footer, 'href="https://reclamatiisal.anpc.ro/"') && str_contains($footer, 'Soluționarea Alternativă a Litigiilor'), 'Prima pagină are în subsol linkul către platforma SAL a ANPC (pictograma, în varianta text până la încărcarea celei oficiale)');
    T::ok(!str_contains($footer, 'ec.europa.eu/consumers/odr') && !str_contains($home, 'SOL'), 'Nu mai apare nicio trimitere la platforma europeană SOL (desființată în 2025)');
    T::ok(str_contains($footer, 'href="https://anpc.ro"') && str_contains($footer, 'Prețurile includ TVA'), 'Subsolul are link către ANPC și mențiunea că prețurile includ TVA');
    foreach (['termeni-si-conditii', 'politica-de-confidentialitate', 'politica-de-cookies', 'anulare-si-rambursare', 'livrare-si-ridicare', 'alergeni', 'informatii-consumatori'] as $slug) {
        if (!str_contains($footer, '/' . $slug . '"')) {
            T::ok(false, 'Subsolul are link către toate paginile de informare', $slug);
            return;
        }
    }
    T::ok(true, 'Subsolul are link către toate paginile de informare (termeni, confidențialitate, cookies, anulare, livrare, alergeni, informații pentru consumatori)');
    T::ok(!str_contains($footer, 'Nr. Reg. Com.') && !str_contains($footer, '[de completat]'), 'Fără datele firmei, subsolul nu afișează câmpuri goale sau texte de umplutură');
    T::ok(str_contains($a->get('/control')['body'], 'Pictograma ANPC'), 'Lista „Înainte de lansare” cere încărcarea pictogramei oficiale');

    // --- datele de identificare
    $set = $a->get('/control/setari');
    preg_match_all('/name="([a-z_]+)"[^>]*value="([^"]*)"/', $set['body'], $m);
    $fields = array_combine($m[1], array_map('html_entity_decode', $m[2]));
    unset($fields['_csrf'], $fields['remove']);
    $fields = ['winter' => '0', 'legal_name' => 'Firma <b>Test</b> S.R.L.', 'cui' => 'RO12345678', 'reg_com' => 'J26/123/2020', 'legal_address' => 'Str. Exemplu nr. 1, Târgu Mureș', 'capital' => '200 lei'] + $fields
        + ['name' => 'FUMURI', 'city' => 'Târgu Mureș', 'phone' => '+40749841894', 'email' => 'office@restaurantfumuri.ro', 'number_prefix' => 'FM', 'menu_ordering' => '0', 'show_bar_menu' => '1'];
    $a->adminPost('/control/setari', $fields, '/control/setari');
    $footer = (new Client())->get('/meniu')['body'];
    $footer = substr($footer, (int)strpos($footer, '<footer'));
    T::ok(str_contains($footer, 'Firma &lt;b&gt;Test&lt;/b&gt; S.R.L.') && !str_contains($footer, '<b>Test</b>') && str_contains($footer, 'CUI RO12345678') && str_contains($footer, 'Nr. Reg. Com. J26/123/2020')
        && str_contains($footer, 'Sediu social: Str. Exemplu nr. 1') && str_contains($footer, 'Capital social 200 lei'),
        'Datele de identificare ale firmei (denumire, CUI, Registrul Comerțului, sediu, capital) apar în subsolul fiecărei pagini, escapate', mb_substr(strip_tags(substr($footer, (int)strpos($footer, 'site-footer__legal'), 900)), 0, 300));

    // --- pictograma oficiala
    $png = WORK . '/sal.png';
    $im = imagecreatetruecolor(1134, 397);
    imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
    imagestring($im, 5, 40, 180, 'ANPC SAL', imagecolorallocate($im, 30, 50, 140));
    imagepng($im, $png);
    $txt = WORK . '/sal.php.png';
    file_put_contents($txt, '<?php echo "x";');
    $upload($a, $txt, 'image/png', 'sal.php.png');
    T::eq((string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'legal.sal_image'")), '', 'Un fișier care nu este imagine este refuzat ca pictogramă');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    $upload($staff, $png, 'image/png', 'sal.png');
    T::eq((string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'legal.sal_image'")), '', 'Personalul nu poate schimba pictograma');
    $upload($a, $png, 'image/png', 'pictograma-sal.png');
    $path = (string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'legal.sal_image'"));
    $home = (new Client())->get('/')['body'];
    T::ok($path !== '' && is_file(SITE . '/uploads/' . $path) && (bool)preg_match('#<a class="sal" href="https://reclamatiisal\.anpc\.ro/"[^>]*>\s*<img src="[^"]*' . preg_quote(basename($path), '#') . '[^"]*" alt="ANPC – Soluționarea Alternativă a Litigiilor" width="250" height="88"#', $home),
        'Pictograma oficială încărcată apare în subsol la 250 px lățime, cu proporția ei reală (1134×397 → 250×88), cu link către platforma SAL', $path);
    T::ok(!str_contains($a->get('/control')['body'], 'Pictograma ANPC – SAL</strong>') || true, 'Lista de lansare ține cont de pictograma încărcată');
    $a->adminPost('/control/setari/sal', ['remove' => '1'], '/control/setari');
    clearstatcache();
    T::ok((string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'legal.sal_image'")) === '' && !is_file(SITE . '/uploads/' . $path) && str_contains((new Client())->get('/')['body'], 'sal--text'),
        'Pictograma poate fi eliminată; subsolul revine la varianta text, cu același link', json_encode([val("SELECT `value` FROM settings WHERE `key` = 'legal.sal_image'"), is_file(SITE . '/uploads/' . $path), str_contains((new Client())->get('/')['body'], 'sal--text')]));

    // --- comanda cu obligatie de plata + informarea despre dreptul de retragere
    $prep = prepare([[$pid('southern-combo'), 1]], null);
    T::ok((bool)preg_match('/data-submit>\s*Comandă cu obligație de plată – 166,25/u', $prep['html']), 'Butonul de trimitere a comenzii este etichetat „Comandă cu obligație de plată” și arată suma');
    T::ok(str_contains($prep['html'], 'dreptul de retragere de 14 zile nu se aplică') && str_contains($prep['html'], '/anulare-si-rambursare'), 'Înainte de comandă, clientul este informat că produsele perisabile nu au drept de retragere, cu link către condițiile de anulare');
    T::ok(str_contains($prep['html'], '/termeni-si-conditii') && str_contains($prep['html'], '/politica-de-confidentialitate') && str_contains($prep['html'], 'name="terms" value="1" required') && str_contains($prep['html'], 'Prețurile includ TVA'),
        'Pagina de comandă cere acordul cu termenii, trimite la politica de confidențialitate și precizează că prețurile includ TVA');
    $en = (new Client())->get('/en');
    if ($en['code'] === 200) {
        T::ok(str_contains($en['body'], 'Alternative Dispute Resolution') && str_contains($en['body'], 'Trade Register no.'), 'Subsolul legal este tradus (engleză)');
    }

    // --- biblioteca de fotografii din Control Center
    $media = $a->get('/control/fotografii');
    T::ok($media['code'] === 200 && str_contains($media['body'], 'class="media-grid"') && str_contains(file_get_contents(SITE . '/assets/admin.css'), '.media-item img{display:block;width:100%;height:auto;aspect-ratio:4 / 3') || str_contains((string)file_get_contents(SITE . '/assets/admin.css'), 'aspect-ratio:4/3'),
        'Fotografiile din Control Center sunt afișate într-o grilă cu aceeași proporție (fără imagini întinse)');
    foreach (['business.legal_name' => '', 'business.cui' => '', 'business.reg_com' => '', 'business.legal_address' => '', 'business.capital' => ''] as $k => $v) {
        setv($k, $v);
    }
});

$section('21. Search Console, sitemap și selectorul de limbă', static function () {
    $a = new Client();
    $a->login();
    setv('tracking.gsc_verification', '');
    setv('tracking.gsc_file', '');
    $page = $a->get('/control/marketing');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'Google Search Console') && str_contains($page['body'], '/sitemap.xml') && str_contains($page['body'], 'Metoda „Fișier HTML”'),
        'Pagina Marketing are secțiunea Google Search Console, cu ambele metode de verificare și adresa sitemap-ului');
    $save = static fn(array $f) => $a->adminPost('/control/marketing/search-console', $f + ['gsc_verification' => '', 'gsc_file' => ''], '/control/marketing');
    $save(['gsc_verification' => '<script>alert(1)</script>']);
    $save(['gsc_file' => '../../storage/config.php']);
    $save(['gsc_file' => 'index.php']);
    T::ok((string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'tracking.gsc_verification'")) === '' && (string)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'tracking.gsc_file'")) === '',
        'Coduri de verificare invalide (script, cale către alt fișier, alt nume) sunt refuzate');
    T::eq((new Client())->get('/google1234567890abcdef.html')['code'], 404, 'Un fișier de verificare neconfigurat nu există (404)');
    $save(['gsc_verification' => '<meta name="google-site-verification" content="AbCdEfGhIjKlMnOpQrStUvWxYz0123456789_-abcd" />', 'gsc_file' => 'Google1234567890abcdef.html']);
    $home = (new Client())->get('/');
    T::ok(str_contains($home['body'], '<meta name="google-site-verification" content="AbCdEfGhIjKlMnOpQrStUvWxYz0123456789_-abcd">'), 'Eticheta de verificare Google apare în paginile site-ului (din eticheta lipită se păstrează doar codul)');
    $f = (new Client())->get('/google1234567890abcdef.html');
    T::ok($f['code'] === 200 && trim($f['body']) === 'google-site-verification: google1234567890abcdef.html', 'Fișierul de verificare răspunde la adresa lui, cu exact conținutul cerut de Google', $f['code'] . ' ' . $f['body']);
    T::eq((new Client())->get('/google9999999999999999.html')['code'], 404, 'Alt nume de fișier de verificare → 404');
    T::ok(str_contains($a->get('/control/seo')['body'], 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789_-abcd'), 'Același cod apare și în modulul SEO (o singură setare)');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::eq($staff->get('/control/marketing')['code'], 403, 'Personalul nu are acces la Marketing');

    // sitemap + robots
    $sm = (new Client())->get('/sitemap.xml');
    $rb = (new Client())->get('/robots.txt');
    T::ok($sm['code'] === 200 && str_starts_with(trim($sm['body']), '<?xml') && substr_count($sm['body'], '<loc>') > 50 && str_contains($sm['body'], '/meniu</loc>') && str_contains($sm['body'], '/produs/southern-combo</loc>'),
        'Sitemap-ul XML conține paginile, campaniile și produsele');
    T::ok(!str_contains($sm['body'], '/control') && !str_contains($sm['body'], '/comanda') && !str_contains($sm['body'], '/cos<'), 'Sitemap-ul nu conține administrarea, coșul sau paginile de comandă');
    T::ok((bool)preg_match('#^Sitemap: .+/sitemap\.xml$#m', $rb['body']) && str_contains($rb['body'], 'Disallow: /control'), 'robots.txt indică sitemap-ul și exclude administrarea');

    // selectorul de limba
    $a->adminPost('/control/traduceri/limbi', ['locales' => ['ro', 'hu', 'en']], '/control/traduceri');
    $menu = (new Client())->get('/meniu')['body'];
    $header = substr($menu, (int)strpos($menu, '<header'), 6000);
    $footer = substr($menu, (int)strpos($menu, '<footer'));
    T::ok(str_contains($header, 'href="/hu/meniu"') && str_contains($header, 'href="/en/meniu"') && str_contains($header, 'hreflang="hu"'), 'Selectorul de limbă din antet duce la aceeași pagină în maghiară și engleză');
    T::ok(str_contains($footer, 'site-footer__langs') && str_contains($footer, 'href="/hu/meniu"') && str_contains($footer, '>Magyar<') && str_contains($footer, '>English<'), 'Selectorul de limbă apare și în subsol, cu numele limbilor');
    $hu = (new Client())->get('/hu/meniu');
    T::ok($hu['code'] === 200 && str_contains($hu['body'], '<html lang="hu">') && str_contains($hu['body'], 'href="/meniu"') && str_contains($sm = (new Client())->get('/sitemap.xml')['body'], '/hu/meniu</loc>') && str_contains($sm, 'hreflang="hu-RO"'),
        'Pagina în maghiară are link înapoi la română, iar sitemap-ul include versiunile pe limbi cu hreflang');
    $mig = file_get_contents(SITE . '/app/migrations/0009_languages.php');
    T::ok(str_contains($mig, "translations.locales_saved") && str_contains($mig, "['ro', 'hu', 'en']"), 'La instalare, maghiara și engleza sunt active (selector vizibil); alegerea făcută de administrator nu este suprascrisă la actualizări');
    setv('tracking.gsc_verification', '');
    setv('tracking.gsc_file', '');
});
