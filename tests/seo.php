<?php
/** Teste pentru SEO si vizibilitatea in raspunsurile asistentilor AI (v1.11.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('33. SEO și asistenți AI: robots.txt, llms.txt, întrebări frecvente, date structurate, IndexNow', static function () use ($pid, $repo, $xmas, $nye) {
    resetOrders();
    setv('i18n.locales', ['ro', 'hu', 'en']);
    setv('shop.menu_ordering', false);
    setv('business.address', 'Piața Victoriei 36');
    setv('business.city', 'Târgu Mureș');
    setv('business.county', 'Mureș');
    setv('business.postal_code', '540052');
    setv('business.phone', '+40749841894');
    setv('business.maps_url', 'https://maps.app.goo.gl/exemplu');
    setv('business.facebook', 'https://www.facebook.com/p/Fumuri-100087612310137/?locale=ro_RO');
    setv('business.instagram', 'https://www.instagram.com/fumuri.smokery?fbclid=IwY2xjawV8p6FleHRuA2FlbQIxMABwZG9m&utm_source=ig');
    setv('business.hours', array_fill(0, 7, ['open' => '10:00', 'close' => '22:00']));
    setv('seo.ai_access', 'all');
    q('UPDATE campaigns SET is_active = 0 WHERE id = ?', [$xmas]);
    q('UPDATE campaigns SET is_active = 1, order_deadline = ?, pickup_from = ?, pickup_until = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+6 days')), $nye]);
    \Fumuri\Core\I18n::flush();
    $ld = static function (string $html, string $type): ?array {
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
        foreach ($m[1] as $json) {
            $d = json_decode($json, true);
            if (is_array($d) && ($d['@type'] ?? '') === $type) {
                return $d;
            }
        }
        return null;
    };

    // --- robots.txt: politica pentru robotii AI
    $robots = (new Client())->get('/robots.txt')['body'];
    $groups = static function (string $txt): array {
        $out = [];
        foreach (preg_split('/\n\s*\n/', trim($txt)) as $block) {
            preg_match_all('/^User-agent: (.+)$/m', $block, $ua);
            preg_match_all('/^(?:Disallow|Allow): .*$/m', $block, $rules);
            foreach ($ua[1] as $bot) {
                $out[trim($bot)] = $rules[0];
            }
        }
        return $out;
    };
    $g = $groups($robots);
    T::ok(isset($g['*']) && in_array('Disallow: /control', $g['*'], true) && in_array('Allow: /', $g['*'], true) && str_contains($robots, "\nSitemap: " . BASE . '/sitemap.xml'), 'robots.txt păstrează regulile comune și harta site-ului');
    $allAllowed = true;
    foreach (array_merge(\Fumuri\Services\Seo::AI_SEARCH_BOTS, \Fumuri\Services\Seo::AI_TRAINING_BOTS) as $bot) {
        $allAllowed = $allAllowed && isset($g[$bot]) && in_array('Allow: /', $g[$bot], true) && in_array('Disallow: /control', $g[$bot], true) && in_array('Disallow: /cos', $g[$bot], true) && !in_array('Disallow: /', $g[$bot], true);
    }
    T::ok($allAllowed && isset($g['OAI-SearchBot'], $g['GPTBot'], $g['PerplexityBot'], $g['ClaudeBot'], $g['Google-Extended']), 'Roboții asistenților AI au permisiune explicită pe paginile publice, cu aceleași zone private blocate');
    T::ok(str_contains($robots, BASE . '/llms.txt'), 'robots.txt indică rezumatul pentru asistenții AI');
    setv('seo.ai_access', 'search');
    $g = $groups((new Client())->get('/robots.txt')['body']);
    T::ok(in_array('Allow: /', $g['OAI-SearchBot'] ?? [], true) && ($g['GPTBot'] ?? []) === ['Disallow: /'] && ($g['Google-Extended'] ?? []) === ['Disallow: /'], '„Doar căutare”: roboții de căutare AI rămân permiși, cei de antrenare sunt blocați');
    setv('seo.ai_access', 'none');
    $g = $groups((new Client())->get('/robots.txt')['body']);
    T::ok(($g['OAI-SearchBot'] ?? []) === ['Disallow: /'] && ($g['ClaudeBot'] ?? []) === ['Disallow: /'] && in_array('Allow: /', $g['*'], true), '„Blochează”: toți roboții AI sunt opriți, Google și Bing rămân neatinși');
    setv('seo.ai_access', 'all');

    // --- llms.txt
    $r = (new Client())->get('/llms.txt');
    $llms = $r['body'];
    T::ok($r['code'] === 200 && stripos($r['head'], 'text/markdown') !== false && str_starts_with($llms, '# FUMURI'), '/llms.txt răspunde cu un rezumat în Markdown');
    T::ok(str_contains($llms, 'Adresă: Piața Victoriei 36, 540052 Târgu Mureș, Mureș, România') && str_contains($llms, 'Telefon: +40749841894') && str_contains($llms, 'Program: Luni–Duminică: 10:00–22:00')
        && str_contains($llms, 'https://maps.app.goo.gl/exemplu'), 'Rezumatul conține adresa, telefonul, programul și harta din Setări');
    T::ok(str_contains($llms, '[Meniu](' . BASE . '/meniu)') && str_contains($llms, BASE . '/platouri-revelion/') && str_contains($llms, '[Contact](' . BASE . '/contact)') && str_contains($llms, BASE . '/llms-full.txt'), '… și linkuri către meniu, campania activă, contact și meniul complet');
    T::ok(!preg_match('/\{[a-z]+\}/', $llms) && !preg_match('/\b(faq|llms)\.[a-z_]+/', (string)preg_replace('#https?://\S+#', '', $llms)) && !str_contains($llms, "\u{00A0}"), 'Niciun text-model necompletat în rezumat');
    T::ok(str_contains($llms, 'https://www.instagram.com/fumuri.smokery') && !str_contains($llms, 'fbclid') && !str_contains($llms, 'utm_') && !str_contains($llms, 'locale=ro_RO'), 'Profilurile sociale apar fără parametrii de urmărire lipiți din greșeală');
    $hu = (new Client())->get('/hu/llms.txt')['body'];
    $en = (new Client())->get('/en/llms.txt')['body'];
    T::ok(str_contains($hu, 'Az étterem adatai') && str_contains($hu, BASE . '/hu/meniu') && str_contains($hu, 'Hétfő–Vasárnap: 10:00–22:00'), 'Rezumatul există și în maghiară', substr($hu, 0, 300));
    T::ok(str_contains($en, 'Restaurant facts') && str_contains($en, BASE . '/en/meniu') && str_contains($en, 'Monday–Sunday: 10:00–22:00') && str_contains($en, 'Romania'), '… și în engleză', substr($en, 0, 300));
    $full = (new Client())->get('/llms-full.txt')['body'];
    T::ok(str_contains($full, '## Meniul complet') && (bool)preg_match('#\*\*Southern Combo\*\* – [^\n]*\d+ lei\.[^\n]*' . preg_quote(BASE . '/produs/southern-combo', '#') . '#u', $full), 'Meniul complet pentru asistenții AI are preparatele cu gramaj, preț și link');
    T::ok((bool)preg_match('#\*\*Brisket[^\n]*219 lei / kg#u', $full) && (bool)preg_match('#\*\*Varză călită cu bacon\*\* – 200 g, 19 lei\.#u', $full) && str_contains($full, '(ofertă sezonieră)'), 'Preparatele campaniei active apar ca ofertă sezonieră, cu prețul la kilogram unde este cazul');
    q("UPDATE products SET is_active = 0 WHERE slug = 'kentucky-combo'");
    q('UPDATE campaigns SET is_active = 0 WHERE id = ?', [$nye]);
    $full2 = (new Client())->get('/llms-full.txt')['body'];
    T::ok(!str_contains($full2, 'Kentucky Combo') && !str_contains($full2, 'Varză călită cu bacon') && !str_contains($full2, 'ofertă sezonieră'), 'Un produs dezactivat și preparatele unei campanii oprite nu apar în meniul pentru asistenții AI');
    q("UPDATE products SET is_active = 1 WHERE slug = 'kentucky-combo'");
    q('UPDATE campaigns SET is_active = 1 WHERE id = ?', [$nye]);
    T::ok(!str_contains($full, 'Alergeni: ') || (int)val('SELECT COUNT(*) FROM products WHERE allergens_confirmed = 1') > 0, 'Alergenii apar doar la preparatele unde au fost confirmați');

    // --- intrebari frecvente (prima pagina + contact)
    $home = (new Client())->get('/')['body'];
    preg_match_all('#<summary>([^<]+)</summary>\s*<p>(.*?)</p>#su', $home, $m);
    $faq = array_combine(array_map('html_entity_decode', $m[1]), array_map(static fn($x) => trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($x)))), $m[2]));
    T::ok(str_contains($home, 'class="band band--faq"') && count($faq) >= 5, 'Prima pagină are secțiunea „Întrebări frecvente”', implode(' | ', array_keys($faq)));
    T::ok(str_starts_with($faq['Unde se află restaurantul FUMURI?'] ?? '', 'FUMURI se află la adresa Piața Victoriei 36, 540052 Târgu Mureș.') && ($faq['Care este programul restaurantului FUMURI?'] ?? '') === 'Luni–Duminică: 10:00–22:00.', 'Adresa și programul din răspunsuri sunt cele din Setări');
    T::ok(str_contains($faq['Pot comanda online de la FUMURI?'] ?? '', 'precomenzile online pentru „Revelion la foc mocnit') && str_contains($home, 'href="/platouri-revelion/"'), 'Răspunsul despre comenzi trimite la campania deschisă');
    $schema = $ld($home, 'FAQPage');
    T::ok($schema !== null && count($schema['mainEntity']) === count($faq) && $schema['mainEntity'][0]['@type'] === 'Question' && str_contains($schema['mainEntity'][0]['acceptedAnswer']['text'], 'Piața Victoriei 36'), 'Aceleași întrebări sunt trimise și ca date structurate (FAQPage)');
    $hours = array_fill(0, 7, ['open' => '10:00', 'close' => '22:00']);
    $hours[1] = ['closed' => true];
    $hours[5] = ['open' => '10:00', 'close' => '23:00'];
    $hours[6] = ['open' => '10:00', 'close' => '23:00'];
    setv('business.hours', $hours);
    setv('business.address', 'Strada Exemplu 1');
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 3600), $nye]);
    $home2 = (new Client())->get('/')['body'];
    T::ok(str_contains($home2, 'Luni: închis; Marți–Joi: 10:00–22:00; Vineri–Sâmbătă: 10:00–23:00; Duminică: 10:00–22:00.') && str_contains($home2, 'Strada Exemplu 1, 540052 Târgu Mureș'), 'Când se schimbă programul sau adresa, răspunsurile se schimbă singure');
    T::ok(!str_contains($home2, 'Pot comanda online de la FUMURI?'), 'Fără campanie deschisă și fără comenzi din meniu, întrebarea despre comenzi online nu apare (nu promitem ce nu se poate)');
    setv('shop.menu_ordering', true);
    T::ok(str_contains((new Client())->get('/')['body'], 'Comanzi online, direct din meniul de pe site.'), 'Cu comenzile din meniu pornite, răspunsul trimite la meniu');
    setv('shop.menu_ordering', false);
    setv('business.hours', array_fill(0, 7, ['open' => '10:00', 'close' => '22:00']));
    setv('business.address', 'Piața Victoriei 36');
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $nye]);
    $contact = (new Client())->get('/contact')['body'];
    T::ok(str_contains($contact, 'class="band band--faq"') && str_contains($contact, 'Unde găsesc alergenii preparatelor?') && $ld($contact, 'FAQPage') === null, 'Pagina de contact afișează aceleași întrebări (datele structurate rămân o singură dată, pe prima pagină)');
    foreach (['hu', 'en'] as $loc) {
        // Adresa strazii ramane aceeasi in orice limba.
        $left = array_values(array_diff(array_merge(untranslated('/', $loc), untranslated('/contact', $loc)), ['Piața Victoriei 36']));
        T::ok(!$left, 'Întrebările frecvente sunt traduse (' . $loc . ')', implode(' | ', array_slice($left, 0, 5)));
    }

    // --- date structurate despre restaurant
    $rest = $ld($home, 'Restaurant');
    T::ok($rest !== null && ($rest['sameAs'] ?? []) === ['https://www.facebook.com/p/Fumuri-100087612310137/', 'https://www.instagram.com/fumuri.smokery'], 'Datele structurate trimit profilurile sociale curate', json_encode($rest['sameAs'] ?? null));
    T::ok(($rest['hasMenu'] ?? '') === BASE . '/meniu' && ($rest['areaServed']['name'] ?? '') === 'Târgu Mureș' && ($rest['address']['streetAddress'] ?? '') === 'Piața Victoriei 36' && count($rest['openingHoursSpecification'] ?? []) === 7, '… meniul, orașul, adresa și programul');
    $acts = array_column($rest['potentialAction'] ?? [], 'target', '@type');
    T::ok(($acts['OrderAction'] ?? '') === BASE . '/platouri-revelion/', '… și unde se poate comanda acum (campania deschisă)', json_encode($acts));
    $huRest = $ld((new Client())->get('/hu/')['body'], 'Restaurant');
    T::ok(str_contains((string)($huRest['description'] ?? ''), 'Marosvásárhely'), 'Descrierea restaurantului din datele structurate este în limba paginii');
    T::ok(($ld($home, 'WebSite')['publisher']['@id'] ?? '') === ($rest['@id'] ?? 'x'), 'Site-ul este legat de restaurant în datele structurate');

    // --- titluri si descrieri la preparate
    $meta = static function (string $path): array {
        $h = (new Client())->get($path)['body'];
        return [
            html_entity_decode(preg_match('#<title>(.*?)</title>#s', $h, $m) ? $m[1] : ''),
            html_entity_decode(preg_match('#<meta name="description" content="([^"]*)"#', $h, $m) ? $m[1] : ''),
        ];
    };
    q("UPDATE products SET seo_description = NULL WHERE slug IN ('southern-combo', 'brisket')");
    [$t, $d] = $meta('/produs/southern-combo');
    $price = money((int)val("SELECT price_cents FROM products WHERE slug = 'southern-combo'"));
    T::ok(str_starts_with($d, 'Southern Combo la FUMURI Târgu Mureș – ') && str_contains($d, $price) && mb_strlen($d) >= 70 && mb_strlen($d) <= 165, 'Descrierea automată a unui preparat: nume, restaurant, oraș, gramaj, preț, apoi ingredientele', $d);
    [, $d] = $meta('/produs/brisket');
    T::ok((bool)preg_match('#219.lei / kg#u', $d), 'La preparatele vândute la kilogram, descrierea spune prețul pe kilogram', $d);
    [$tHu, $dHu] = $meta('/hu/produs/southern-combo');
    T::ok(str_ends_with($tHu, '| FUMURI Marosvásárhely') && str_starts_with($dHu, 'Southern Combo a marosvásárhelyi FUMURI-ban') && str_ends_with($t, '| FUMURI Târgu Mureș'), 'În maghiară, titlurile și descrierile folosesc „Marosvásárhely”', $tHu . ' / ' . $dHu);
    q("UPDATE products SET seo_description = 'Descriere scrisă de restaurant pentru Google.' WHERE slug = 'southern-combo'");
    T::eq($meta('/produs/southern-combo')[1], 'Descriere scrisă de restaurant pentru Google.', 'O descriere SEO scrisă de administrator are prioritate');
    q("UPDATE products SET seo_description = NULL WHERE slug = 'southern-combo'");
    setv('seo.title_suffix', ' | FUMURI BBQ');
    T::ok(str_ends_with($meta('/hu/meniu')[0], '| FUMURI BBQ'), 'Un sufix de titlu schimbat de administrator este folosit în toate limbile');
    setv('seo.title_suffix', ' | FUMURI Târgu Mureș');

    // --- harta site-ului
    $sm = (new Client())->get('/sitemap.xml')['body'];
    $img = (string)val("SELECT image FROM products WHERE slug = 'southern-combo'");
    T::ok(str_contains($sm, 'xmlns:image=') && ($img === '' || (bool)preg_match('#<loc>' . preg_quote(BASE . '/produs/southern-combo', '#') . '</loc>.*?<image:loc>' . preg_quote(BASE . '/uploads/' . $img, '#') . '</image:loc>#s', $sm)), 'Harta site-ului trimite și fotografia fiecărui preparat');
    $menuMod = substr((string)val('SELECT MAX(COALESCE(updated_at, created_at)) FROM products WHERE is_active = 1'), 0, 10);
    T::ok((bool)preg_match('#<loc>' . preg_quote(BASE . '/meniu', '#') . '</loc>\s*<lastmod>' . $menuMod . '</lastmod>#', $sm), 'Data din harta site-ului pentru meniu este data ultimei modificări reale a unui preparat', $menuMod);
    T::ok(simplexml_load_string($sm) !== false && !str_contains($sm, 'llms'), 'Harta site-ului rămâne XML valid');

    // --- o singura adresa: perechea cu "www" trimite la adresa site-ului
    $host = (string)parse_url(BASE, PHP_URL_HOST);
    $port = (string)parse_url(BASE, PHP_URL_PORT);
    $www = ['Host: www.' . $host . ($port !== '' ? ':' . $port : '')];
    $r = (new Client())->get('/meniu?x=1', $www);
    T::ok($r['code'] === 301 && $r['location'] === BASE . '/meniu?x=1', 'Adresa cu „www” trimite permanent (301) la adresa site-ului, cu aceeași pagină', $r['code'] . ' ' . $r['location']);
    T::ok((new Client())->get('/meniu', ['Host: alt-domeniu.test'])['code'] === 200 && (new Client())->get('/cron/x', $www)['code'] !== 301, 'Alte nume de gazdă și sarcina cron nu sunt redirecționate');
    $r = (new Client())->post('/contact', ['name' => 'x'], $www);
    T::ok($r['location'] === '' || !str_starts_with($r['location'], BASE . '/contact') || $r['code'] !== 301, 'Formularele trimise (POST) nu sunt redirecționate între adrese');

    // --- IndexNow
    $key = (string)\Fumuri\Core\Settings::get('seo.indexnow_key', '');
    $key = $key !== '' ? $key : (string)json_decode((string)val("SELECT value FROM settings WHERE `key` = 'seo.indexnow_key'"), true);
    T::ok((bool)preg_match('/^[a-f0-9]{32}$/', $key), 'Instalarea a generat cheia IndexNow');
    $r = (new Client())->get('/indexnow-' . $key . '.txt');
    T::ok($r['code'] === 200 && trim($r['body']) === $key && (new Client())->get('/indexnow-' . str_repeat('0', 32) . '.txt')['code'] === 404, 'Fișierul-cheie IndexNow răspunde doar la cheia site-ului');
    (require SITE . '/app/migrations/0016_seo_ai.php')(\Fumuri\Core\App::db());
    T::eq((string)json_decode((string)val("SELECT value FROM settings WHERE `key` = 'seo.indexnow_key'"), true), $key, 'Rulată din nou, actualizarea nu schimbă cheia');
    T::ok((new Client())->post('/control/seo/indexnow', [])['code'] >= 300, 'Trimiterea către motoarele de căutare cere autentificare');
    $a = new Client();
    $a->login();
    $r = $a->adminPost('/control/seo/indexnow', [], '/control/seo');
    $sent = mock('/_test/indexnow');
    $inMap = preg_match_all('#<loc>#', $sm);
    T::ok(($sent['key'] ?? '') === $key && ($sent['host'] ?? '') === $host && ($sent['keyLocation'] ?? '') === BASE . '/indexnow-' . $key . '.txt' && count($sent['urlList'] ?? []) === $inMap && in_array(BASE . '/hu/meniu', $sent['urlList'], true),
        'Butonul din Control Center trimite prin IndexNow toate adresele din harta site-ului (' . $inMap . ')', json_encode([count($sent['urlList'] ?? []), $inMap]));
    $page = $a->get('/control/seo')['body'];
    T::ok(str_contains($page, 'adrese trimise prin IndexNow') && str_contains($page, 'Ultima trimitere:') && str_contains($page, 'llms.txt') && str_contains($page, 'Cum ajunge restaurantul în răspunsurile asistenților AI'), 'Pagina SEO confirmă trimiterea și explică partea pentru asistenții AI');
    $form = ['home_title' => (string)\Fumuri\Core\Settings::get('seo.home_title'), 'home_description' => (string)\Fumuri\Core\Settings::get('seo.home_description'), 'title_suffix' => '| FUMURI Târgu Mureș', 'gsc_verification' => '', 'ai_access' => 'search'];
    $a->adminPost('/control/seo', $form, '/control/seo');
    T::ok(($groups((new Client())->get('/robots.txt')['body'])['GPTBot'] ?? []) === ['Disallow: /'], 'Politica pentru roboții AI se schimbă din pagina SEO');
    $a->adminPost('/control/seo', ['ai_access' => 'orice'] + $form, '/control/seo');
    T::eq(json_decode((string)val("SELECT value FROM settings WHERE `key` = 'seo.ai_access'"), true), 'all', 'O valoare necunoscută revine la „Permite tuturor”');

    q('UPDATE campaigns SET is_active = 1, order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $xmas]);
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+10 days')), $nye]);
    setv('business.facebook', '');
    setv('business.instagram', '');
    setv('business.maps_url', '');
});

$section('34. Decor de iarnă: ninsoare pe site până la data aleasă, cu oprire automată', static function () use ($afterInstall) {
    $inSeason = (int)date('n') === 12 || date('md') <= '0115';
    $until = (date('md') <= '0115' ? date('Y') : (string)((int)date('Y') + 1)) . '-01-15';
    $get = static fn(string $k) => json_decode((string)val('SELECT value FROM settings WHERE `key` = ?', [$k]), true);
    T::ok($afterInstall['winter'] === [$inSeason, $until], 'Actualizarea pornește decorul de iarnă până la 15 ianuarie (doar dacă este instalată în sezon)', json_encode($afterInstall['winter']));
    setv('site.winter', true);
    (require SITE . '/app/migrations/0016_seo_ai.php')(\Fumuri\Core\App::db());
    setv('site.winter', false);
    (require SITE . '/app/migrations/0016_seo_ai.php')(\Fumuri\Core\App::db());
    T::eq($get('site.winter'), false, 'Rulată din nou, actualizarea nu repornește un decor oprit de administrator');

    setv('site.winter', true);
    setv('site.winter_until', date('Y-m-d'));
    $home = (new Client())->get('/')['body'];
    T::ok((bool)preg_match('#<body class="[^"]*\bis-winter\b[^"]*">\s*<canvas class="snow" data-snow aria-hidden="true"></canvas>#', $home), 'În ultima zi aleasă, site-ul are încă decorul de iarnă (ninsoare)');
    T::ok((bool)preg_match('#<button type="button" class="snow-toggle" data-snow-toggle aria-pressed="true" hidden data-label-off="Oprește ninsoarea" data-label-on="Pornește ninsoarea">#', $home), 'Vizitatorul are în subsol un buton de oprire a ninsorii');
    T::ok(count(glob(SITE . '/assets/chunks/snow-*.js') ?: []) === 1 && str_contains((string)file_get_contents(SITE . '/assets/app.js'), 'is-winter') && str_contains((string)file_get_contents(SITE . '/assets/app.css'), '.snow-toggle'), 'Scriptul și stilurile decorului sunt în pachet; scriptul se încarcă doar când decorul este activ');
    $cart = (new Client())->get('/cos')['body'];
    T::ok(str_contains($cart, 'is-winter') && !str_contains($cart, 'data-snow aria-hidden'), 'Pe pagina coșului nu ninge (rămâne doar marginea de zăpadă)');
    T::ok(str_contains((new Client())->get('/hu/')['body'], 'data-label-off="Hóesés kikapcsolása"') && str_contains((new Client())->get('/en/')['body'], 'data-label-off="Turn the snow off"'), 'Butonul este tradus în maghiară și engleză');
    $a = new Client();
    $a->login();
    T::ok(!str_contains($a->get('/control')['body'], 'data-snow'), 'Control Center nu primește decorul');

    setv('site.winter_until', date('Y-m-d', strtotime('-1 day')));
    $home = (new Client())->get('/')['body'];
    T::ok(!str_contains($home, 'is-winter') && !str_contains($home, 'data-snow'), 'A doua zi după data aleasă, decorul dispare singur');
    setv('site.winter_until', date('Y-m-d', strtotime('+10 days')));
    setv('site.winter', false);
    T::ok(!str_contains((new Client())->get('/')['body'], 'is-winter'), 'Oprit din Control Center, decorul nu se afișează nici înainte de dată');

    // --- administrare
    $page = $a->get('/control/setari')['body'];
    T::ok(str_contains($page, 'Decor de iarnă pe site (ninsoare)') && str_contains($page, 'name="winter_until"'), 'Setări generale are secțiunea „Decor de sezon”');
    preg_match_all('#<(?:input|textarea|select)[^>]*name="([a-z_]+)"[^>]*>#', $page, $names);
    $form = [];
    foreach (['name', 'tagline', 'address', 'city', 'county', 'postal_code', 'legal_name', 'cui', 'reg_com', 'legal_address', 'capital'] as $f) {
        $form[$f] = (string)\Fumuri\Core\Settings::get('business.' . $f, '');
    }
    $form += ['phone' => '+40749841894', 'email' => 'office@restaurantfumuri.ro', 'geo_lat' => '', 'geo_lng' => '', 'number_prefix' => 'FM', 'show_bar_menu' => '1'];
    $a->adminPost('/control/setari', $form + ['winter' => '1', 'winter_until' => '2027-13-45'], '/control/setari');
    T::eq($get('site.winter'), false, 'O dată greșită nu este salvată');
    $a->adminPost('/control/setari', $form + ['winter' => '1', 'winter_until' => ''], '/control/setari');
    T::eq($get('site.winter'), false, 'Decorul nu poate fi pornit fără data de sfârșit');
    $end = date('Y-m-d', strtotime('+5 days'));
    $a->adminPost('/control/setari', $form + ['winter' => '1', 'winter_until' => $end], '/control/setari');
    T::ok($get('site.winter') === true && $get('site.winter_until') === $end && str_contains((new Client())->get('/')['body'], 'is-winter'), 'Administratorul pornește decorul și alege data din Setări generale');
    T::ok(str_contains($a->get('/control/setari')['body'], 'Acum este afișat pe site.'), 'Pagina de setări spune dacă decorul este afișat acum');

    setv('site.winter', $inSeason);
    setv('site.winter_until', $until);
});
