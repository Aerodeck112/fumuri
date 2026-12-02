<?php
/** Teste pentru traducerile complete in maghiara si engleza (v1.8.0). Inclus de tests/run.php. */
declare(strict_types=1);

/**
 * Textele vizibile ale unei pagini: noduri de text si atributele citite de oameni (alt, title, aria-label, placeholder, descriere).
 * @return list<string>
 */
function pageTexts(string $html): array
{
    $d = new DOMDocument();
    @$d->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR);
    $x = new DOMXPath($d);
    $out = [];
    foreach ($x->query('//text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::noscript)]') as $n) {
        $t = trim((string)preg_replace('/\s+/u', ' ', $n->nodeValue));
        if ($t !== '') {
            $out[$t] = 1;
        }
    }
    foreach (['alt', 'title', 'aria-label', 'placeholder', 'content'] as $a) {
        foreach ($x->query('//*[@' . $a . ']') as $n) {
            if ($a === 'content' && !in_array($n->getAttribute('name') ?: $n->getAttribute('property'), ['description', 'og:title', 'og:description'], true)) {
                continue;
            }
            $t = trim($n->getAttribute($a));
            if ($t !== '') {
                $out[$t] = 1;
            }
        }
    }
    return array_map('strval', array_keys($out));
}

/** Textele unei pagini traduse care sunt identice cu cele din romana si arata a text romanesc (adica netraduse). */
function untranslated(string $path, string $locale): array
{
    $ro = array_flip(pageTexts((new Client())->get($path)['body']));
    $bad = [];
    foreach (pageTexts((new Client())->get('/' . $locale . $path)['body']) as $t) {
        // Raman la fel in orice limba: adresele web (fara spatii), numele limbii, adresa si orasul, preturile in lei.
        if (!isset($ro[$t]) || !str_contains($t, ' ') && str_contains($t, '.') || $t === 'Română' || preg_match('/^[\d\s.,g·\/−-]*lei\b.*$/u', $t) || preg_match('/(^|, )Târgu Mureș$/u', $t)) {
            continue;
        }
        if (preg_match('/[ăâîșț]|\b(și|pentru|sau|din|este|sunt|comandă|produse|cartofi|salată)\b/ui', $t)) {
            $bad[] = mb_substr($t, 0, 80);
        }
    }
    return $bad;
}

$section('27. Traduceri complete: conținut, pagini și emailuri în maghiară și engleză', static function () use ($pid, $repo) {
    resetOrders();
    // Testul de actualizare (sectiunea 12) sterge intentionat un fisier de limba din copia de test: il punem la loc.
    foreach (['ro', 'hu', 'en'] as $l) {
        copy($repo . '/src/app/lang/' . $l . '.php', SITE . '/app/lang/' . $l . '.php');
    }
    q('DELETE FROM ui_translations');
    q("DELETE FROM content_translations WHERE entity = 'reward'");
    q('DELETE FROM loyalty_rewards');
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    setv('i18n.locales', ['ro', 'hu', 'en']);
    setv('shop.menu_ordering', true);
    setv('pay.card.enabled', false);
    setv('club.enabled', true);
    setv('orders.notify_emails', ['bucatarie@fumuri.test']);
    \Fumuri\Core\I18n::flush();
    $db = \Fumuri\Core\App::db();
    $a = new Client();
    $a->login();

    // --- traducerile implicite, instalate de migrare
    $n = static fn(string $entity, string $loc): int => (int)val('SELECT COUNT(*) FROM content_translations WHERE entity = ? AND locale = ?', [$entity, $loc]);
    T::ok($n('product', 'hu') >= 100 && $n('product', 'en') >= 100 && $n('category', 'hu') >= 10 && $n('page', 'en') >= 14 && $n('campaign', 'hu') >= 10 && $n('media', 'en') >= 40,
        'Actualizarea instalează traducerile implicite pentru produse, categorii, pagini, campanii și fotografii, în ambele limbi');
    $fries = $pid('cartofi-prajiti');
    $friesHu = (string)val("SELECT `value` FROM content_translations WHERE entity = 'product' AND entity_id = ? AND locale = 'hu' AND field = 'name'", [$fries]);
    T::eq($friesHu, 'Hasábburgonya', 'Denumirile generice sunt traduse (Cartofi prăjiți → Hasábburgonya); numele proprii rămân');
    \Fumuri\Services\Translations::installDefaults($db); // completeaza ce au sters sectiunile anterioare
    $r = \Fumuri\Services\Translations::installDefaults($db);
    T::ok($r['added'] === 0 && $r['existing'] > 300, 'Aplicarea repetată a traducerilor implicite nu adaugă și nu suprascrie nimic');

    // --- un text schimbat in romana nu primeste traducerea textului vechi
    $ing = (string)val('SELECT ingredients FROM products WHERE id = ?', [$fries]);
    q('UPDATE products SET ingredients = ? WHERE id = ?', ['Cartofi 180 g, alune de pădure 20 g', $fries]);
    q("DELETE FROM content_translations WHERE entity = 'product' AND entity_id = ? AND field = 'ingredients'", [$fries]);
    $r = \Fumuri\Services\Translations::installDefaults($db);
    T::ok($r['added'] === 0 && $r['changed'] >= 2 && str_contains((new Client())->get('/en/produs/cartofi-prajiti')['body'], 'alune de pădure'),
        'Ingredientele modificate în română nu primesc traducerea veche: clientul vede textul actual, nu o listă depășită');
    $cov = \Fumuri\Services\Translations::coverage();
    T::ok($cov['en']['missing'] >= 1 && in_array('ingredients', array_merge(...array_column($cov['en']['items'], 'fields')), true), 'Raportul „Ce a rămas netradus” semnalează câmpul fără traducere');
    $page = $a->get('/control/traduceri')['body'];
    T::ok(str_contains($page, 'Ce a rămas netradus') && str_contains($page, 'Cartofi prăjiți') && str_contains($page, 'ingrediente'), 'Panoul Traduceri afișează lista, cu legătură spre produs');
    q('UPDATE products SET ingredients = ? WHERE id = ?', [$ing, $fries]);
    $a->adminPost('/control/traduceri/implicite', [], '/control/traduceri');
    \Fumuri\Core\I18n::flush();
    T::ok(str_contains((string)val("SELECT `value` FROM content_translations WHERE entity = 'product' AND entity_id = ? AND locale = 'en' AND field = 'ingredients'", [$fries]), 'Fresh potatoes'),
        'Butonul „Aplică din nou traducerile implicite” completează ce lipsește');
    T::eq((new Client())->post('/control/traduceri/implicite', [])['code'] >= 300, true, 'Aplicarea traducerilor cere autentificare și token CSRF');

    // --- nicio pagina publica nu mai are text romanesc in maghiara sau engleza
    $paths = ['/', '/meniu', '/produs/southern-combo', '/produs/cartofi-prajiti', '/cos', '/contact', '/club', '/restaurant', '/on-wheels', '/smoke-lab', '/meat-atlas',
        '/termeni-si-conditii', '/politica-de-confidentialitate', '/politica-de-cookies', '/livrare-si-ridicare', '/anulare-si-rambursare', '/alergeni', '/informatii-consumatori', '/regulament-fumuri-club'];
    foreach (['en' => 'engleză', 'hu' => 'maghiară'] as $loc => $label) {
        $bad = [];
        $okPages = 0;
        foreach ($paths as $p) {
            if ((new Client())->get('/' . $loc . $p)['code'] !== 200) {
                continue;
            }
            $okPages++;
            foreach (untranslated($p, $loc) as $t) {
                $bad[] = $p . ': ' . $t;
            }
        }
        T::ok($okPages >= 17 && !$bad, 'Nicio pagină publică nu mai conține text rămas în română, în ' . $label . ' (' . $okPages . ' pagini verificate)', implode(' | ', array_slice($bad, 0, 6)));
    }
    $en = (new Client())->get('/en/')['body'];
    $hu = (new Client())->get('/hu/')['body'];
    T::ok(str_contains($en, 'Slow fire. Wood smoke.') && str_contains($hu, 'Lassú tűz. Fafüst.') && str_contains($en, 'BBQ Restaurant &amp; Smokehouse in the centre'), 'Prima pagină: titlul, povestea și titlul SEO sunt traduse');
    $menuHu = (new Client())->get('/hu/meniu')['body'];
    T::ok(str_contains($menuHu, 'Köretek') && str_contains($menuHu, 'Hasábburgonya') && str_contains($menuHu, 'Southern Combo') && !str_contains($menuHu, 'Cartofi prăjiți'), 'Meniul: categoriile, denumirile și ingredientele apar în maghiară');
    $al = (new Client())->get('/en/alergeni')['body'];
    T::ok(str_contains($al, 'Cereals containing gluten') && str_contains($al, 'Sulphur dioxide and sulphites') && str_contains((new Client())->get('/hu/alergeni')['body'], 'Glutént tartalmazó gabonafélék'), 'Cei 14 alergeni sunt afișați cu denumirile din regulamentul european, în fiecare limbă');
    $terms = (new Client())->get('/en/termeni-si-conditii')['body'];
    T::ok(str_contains($terms, 'the Romanian version applies') && str_contains($terms, 'hreflang="ro"') && !str_contains((new Client())->get('/termeni-si-conditii')['body'], 'page-note')
        && !str_contains((new Client())->get('/en/alergeni')['body'], 'page-note'), 'Paginile juridice traduse arată că versiunea de referință este cea în română (cu legătură spre ea)');
    $atlas = (new Client())->get('/en/meat-atlas')['body'];
    T::ok(str_contains($atlas, 'Brisket') && str_contains($atlas, '"inLanguage":"en"') && str_contains((new Client())->get('/hu/smoke-lab')['body'], 'füst') && str_contains((new Client())->get('/meat-atlas')['body'], 'Trei lucruri care explică aproape tot'),
        'Paginile de brand (Meat Atlas, Smoke Lab) au versiuni în engleză și maghiară; cea în română este neschimbată');
    T::ok(str_contains((new Client())->get('/en/club')['body'], 'Embers') && str_contains((new Client())->get('/hu/club')['body'], 'Parázs') && str_contains((new Client())->get('/club')['body'], 'Jar'), 'Nivelurile FUMURI Club sunt traduse');

    // --- textele primei pagini: traducerea se schimba din Control Center si nu ramane in urma textului in romana
    $form = ['hero_title' => 'Titlu nou de test.', 'hero_text' => (string)fresh('home.hero_text'), 'story_title' => (string)fresh('home.story_title'), 'story_text' => (string)fresh('home.story_text'),
        'description' => (string)fresh('business.description'), 'hero_image' => (string)fresh('home.hero_image'), 'story_image' => (string)fresh('home.story_image')];
    $a->adminPost('/control/continut', $form, '/control/continut');
    \Fumuri\Core\I18n::flush();
    $en = (new Client())->get('/en/')['body'];
    T::ok(str_contains($en, 'Titlu nou de test.') && !str_contains($en, 'Slow fire. Wood smoke.') && str_contains($en, 'Nobody rushes here'), 'Titlul schimbat în română nu mai afișează traducerea veche; restul textelor rămân traduse');
    $a->adminPost('/control/continut', $form + ['tr' => ['en' => ['hero_title' => 'New test title.'], 'hu' => ['hero_title' => 'Új teszt cím.']]], '/control/continut');
    T::ok(str_contains((new Client())->get('/en/')['body'], 'New test title.') && str_contains((new Client())->get('/hu/')['body'], 'Új teszt cím.') && str_contains($a->get('/control/continut')['body'], 'New test title.'),
        'Traducerea scrisă în „Texte prima pagină” apare pe site în limba respectivă');
    $a->adminPost('/control/continut', ['hero_title' => 'Foc mocnit. Fum de lemn. Carne care se desface singură.'] + $form + ['tr' => ['en' => ['hero_title' => ''], 'hu' => ['hero_title' => '']]], '/control/continut');
    T::ok(str_contains((new Client())->get('/en/')['body'], 'Slow fire. Wood smoke.'), 'Revenirea la textul inițial readuce traducerea implicită');

    // --- recompensele din club au denumire pe limba
    q('DELETE FROM loyalty_rewards');
    $a->adminPost('/control/club/recompensa', ['id' => '0', 'name' => 'Cupon de 20 lei', 'name_en' => '20 lei voucher', 'name_hu' => '20 lejes kupon', 'points_cost' => '200', 'value' => '20', 'min_order' => '', 'is_active' => '1', 'sort' => '1'], '/control/club/setari');
    T::ok(str_contains((new Client())->get('/en/club')['body'], '20 lei voucher') && str_contains((new Client())->get('/hu/club')['body'], '20 lejes kupon') && str_contains((new Client())->get('/club')['body'], 'Cupon de 20 lei')
        && str_contains($a->get('/control/club/setari')['body'], '20 lejes kupon'), 'Recompensele FUMURI Club au denumire în fiecare limbă');
});

$section('28. Comenzi și emailuri în limba clientului; restaurantul lucrează în română', static function () use ($pid, $repo) {
    resetOrders();
    foreach (['ro', 'hu', 'en'] as $l) {
        copy($repo . '/src/app/lang/' . $l . '.php', SITE . '/app/lang/' . $l . '.php');
    }
    q('DELETE FROM ui_translations');
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    setv('i18n.locales', ['ro', 'hu', 'en']);
    setv('shop.menu_ordering', true);
    setv('pay.card.enabled', false);
    setv('orders.notify_emails', ['bucatarie@fumuri.test']);
    \Fumuri\Core\I18n::flush();
    $a = new Client();
    $a->login();
    $fries = $pid('cartofi-prajiti');

    // --- comanda plasata in maghiara
    $c = new Client();
    T::ok(!empty($c->json('/hu/api/cart/add', ['product_id' => $fries, 'qty' => 2, 'campaign_id' => null])['json']['ok']), 'Produsul se adaugă în coș de pe site-ul în maghiară');
    $page = $c->get('/hu/comanda');
    preg_match_all('/name="slot_id" value="(\d+)"(?![^>]*disabled)/', $page['body'], $m);
    T::ok($page['code'] === 200 && str_contains($page['body'], 'Hasábburgonya') && !str_contains($page['body'], 'Cartofi prăjiți'), 'Pagina de finalizare afișează produsul în maghiară');
    $mail = 'kata.' . bin2hex(random_bytes(3)) . '@example.com';
    $res = $c->post('/hu/comanda', ['_csrf' => Client::csrf($page['body']), 'name' => 'Kovács Kata', 'phone' => '0749 841 894', 'email' => $mail, 'fulfillment' => 'pickup',
        'slot_id' => (int)($m[1][0] ?? 0), 'payment_method' => 'pay_at_pickup', 'terms' => '1', 'notes' => '']);
    $o = q('SELECT * FROM orders WHERE customer_email = ?', [$mail])[0] ?? null;
    T::ok($o !== null && $o['locale'] === 'hu' && str_contains($res['location'], '/hu/comanda/' . $o['token']), 'Comanda este înregistrată cu limba clientului și trimite la pagina comenzii în maghiară');
    $item = q('SELECT * FROM order_items WHERE order_id = ?', [(int)($o['id'] ?? 0)])[0] ?? [];
    $opts = json_decode((string)($item['options'] ?? ''), true) ?: [];
    T::ok(($item['name'] ?? '') === 'Cartofi prăjiți' && ($opts['category'] ?? '') === 'Garnituri' && !in_array($item['unit_label'] ?? '', ['adag', 'db'], true),
        'În comandă, produsul și categoria se păstrează în română (pentru bucătărie)', json_encode([$item['name'] ?? null, $opts['category'] ?? null, $item['unit_label'] ?? null], JSON_UNESCAPED_UNICODE));
    $orderPage = $c->get('/hu/comanda/' . ($o['token'] ?? 'x'))['body'];
    T::ok(str_contains($orderPage, 'Hasábburgonya') && !str_contains($orderPage, 'Cartofi prăjiți'), 'Clientul își vede comanda cu denumirile în maghiară');
    $adminPage = $a->get('/control/comenzi/' . (int)($o['id'] ?? 0))['body'];
    T::ok(str_contains($adminPage, 'Cartofi prăjiți') && !str_contains($adminPage, 'Hasábburgonya'), 'În Control Center comanda apare cu denumirile în română');
    $toClient = lastMail($mail, 'Hasábburgonya');
    T::ok($toClient !== '' && str_contains($toClient, 'rendelésedet') && str_contains($toClient, '<html lang="hu">') && str_contains($toClient, '/hu/comanda/' . ($o['token'] ?? 'x')) && !str_contains($toClient, 'Mulțumim')
        && !str_contains($toClient, 'Ridicare personală'), 'Clientul primește confirmarea în maghiară (subiect, text, produse, etichete, link)');
    $toKitchen = lastMail('bucatarie@fumuri.test', 'Cartofi prăjiți');
    T::ok($toKitchen !== '' && !str_contains($toKitchen, 'Hasábburgonya') && str_contains($toKitchen, '<html lang="ro">') && str_contains($toKitchen, 'Ridicare personală'), 'Restaurantul primește comanda în română, indiferent de limba clientului');

    // --- starea "gata de ridicare" se anunta tot in limba clientului
    foreach (['confirmed', 'preparing', 'ready'] as $st) {
        $a->adminPost('/control/comenzi/' . (int)($o['id'] ?? 0) . '/status', ['status' => $st, 'note' => ''], '/control/comenzi/' . (int)($o['id'] ?? 0));
    }
    $ready = (string)val("SELECT subject FROM email_log WHERE recipient = ? AND template = 'order_ready' ORDER BY id DESC LIMIT 1", [$mail]);
    $huReady = (string)(\Fumuri\Core\I18n::defaults('emails', 'hu')['order_ready']['subject'] ?? '');
    T::ok($ready !== '' && $huReady !== '' && $ready === str_replace('{{order_number}}', (string)($o['number'] ?? ''), $huReady), 'Emailul „comanda este gata” pleacă în maghiară', $ready);

    // --- comanda in romana ramane neschimbata
    $ro = place(prepare([[$fries, 1]], null));
    $roMail = lastMail((string)($ro['order']['customer_email'] ?? 'x'), 'Cartofi prăjiți');
    T::ok($ro['ok'] && $roMail !== '' && str_contains($roMail, 'Mulțumim') && str_contains($roMail, '<html lang="ro">'), 'O comandă în română primește în continuare emailul în română');

    // --- link de intrare in club, cerut de pe site-ul in engleza
    setv('club.enabled', true);
    resetLimits();
    $clubMail = 'john.' . bin2hex(random_bytes(3)) . '@example.com';
    (new Client())->post('/en/club/inscriere', ['name' => 'John Smith', 'email' => $clubMail, 'ref' => '', 'terms' => '1']);
    $link = lastMail($clubMail, '/en/club/intra/');
    T::ok($link !== '' && str_contains($link, 'Subject: Your FUMURI Club sign-in link') && str_contains($link, '<html lang="en">'), 'Linkul de intrare în FUMURI Club este trimis în engleză celui care îl cere de pe site-ul în engleză');

    // --- administratorul poate ajusta traducerea unui email
    $tpl = q("SELECT * FROM email_templates WHERE `key` = 'order_received'")[0];
    $a->adminPost('/control/emailuri/sablon', ['key' => 'order_received', 'subject' => $tpl['subject'], 'body' => $tpl['body'], 'is_active' => '1',
        'tr' => ['hu' => ['subject' => 'Megvan a rendelésed: {{order_number}}', 'body' => '<h1>Köszi, {{customer_first_name}}!</h1><script>x()</script>{{items_table}}'], 'en' => ['subject' => '', 'body' => '']]], '/control/emailuri');
    \Fumuri\Core\I18n::flush();
    [$s, $b] = \Fumuri\Core\Mailer::localized('order_received', 'RO', 'RO', 'hu');
    [$se] = \Fumuri\Core\Mailer::localized('order_received', 'RO', 'RO', 'en');
    T::ok($s === 'Megvan a rendelésed: {{order_number}}' && str_contains($b, 'Köszi') && !str_contains($b, 'script') && $se === 'Your FUMURI order {{order_number}} has been received'
        && str_contains($a->get('/control/emailuri')['body'], 'Megvan a rendelésed'), 'Traducerea unui email se poate ajusta din Control Center (codul nepermis este eliminat); un câmp gol păstrează traducerea implicită');
    [$si] = \Fumuri\Core\Mailer::localized('admin_new_order', 'Comandă nouă', 'x', 'hu');
    T::eq($si, 'Comandă nouă', 'Șabloanele trimise restaurantului rămân în română');
    q('DELETE FROM ui_translations');
    \Fumuri\Core\I18n::flush();
});
