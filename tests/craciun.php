<?php
/** Teste pentru oferta "Preparate de Crăciun" (v1.9.0): produse, preturi, fotografii, vanzare la kilogram. Inclus de tests/run.php. */
declare(strict_types=1);

$section('29. Oferta „Preparate de Crăciun”: 13 preparate, la bucată și la kilogram', static function () use ($pid, $repo, $afterInstall, $xmas) {
    resetOrders();
    foreach (['ro', 'hu', 'en'] as $l) {
        copy($repo . '/src/app/lang/' . $l . '.php', SITE . '/app/lang/' . $l . '.php');
    }
    q('DELETE FROM ui_translations');
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    setv('i18n.locales', ['ro', 'hu', 'en']);
    setv('shop.menu_ordering', false);
    setv('pay.card.enabled', false);
    setv('orders.notify_emails', ['bucatarie@fumuri.test']);
    q("UPDATE campaigns SET is_active = 1, order_deadline = ?, pickup_from = ?, pickup_until = ? WHERE id = ?", [date('Y-m-d H:i:s', strtotime('+3 days')), date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+6 days')), $xmas]);
    // Din v1.10.0 aceleasi preparate sunt si in campania de Revelion: o oprim aici, ca sa testam doar campania de Craciun.
    q("UPDATE campaigns SET is_active = 0 WHERE slug = 'platouri-revelion'");
    \Fumuri\Core\I18n::flush();
    $offer = require $repo . '/src/app/content/craciun/oferta.php';
    $slugs = array_column($offer['products'], 1);

    // --- ce instaleaza actualizarea
    T::eq(count($slugs), 13, 'Oferta are 13 preparate');
    T::ok($afterInstall['xmas'] === $slugs, 'După instalare, campania de Crăciun conține exact cele 13 preparate, în ordinea din ofertă', implode(',', $afterInstall['xmas']));
    T::eq($afterInstall['placeholder'], 0, 'Produsul provizoriu „Ciolan afumat” (fără preț) a fost înlocuit de „Ciolan de porc”');
    T::eq($afterInstall['active'], 0, 'Actualizarea nu activează singură campania (o pornește administratorul)');
    $rows = [];
    foreach (q("SELECT p.*, c.slug AS cat, c.kind FROM products p JOIN categories c ON c.id = p.category_id WHERE c.kind = 'seasonal' AND c.slug LIKE 'craciun-%'") as $r) {
        $rows[$r['slug']] = $r;
    }
    $bad = [];
    foreach ($offer['products'] as [$cat, $slug, $name, $unit, $lei, $text]) {
        $r = $rows[$slug] ?? null;
        if (!$r || $r['name'] !== $name || (int)$r['price_cents'] !== $lei * 100 || $r['unit_type'] !== $unit || $r['short_description'] !== $text || $r['cat'] !== $cat
            || (int)$r['is_active'] !== 1 || (int)$r['needs_review'] !== 0 || (int)$r['allergens_confirmed'] !== 0) {
            $bad[] = $slug;
        }
    }
    T::ok(!$bad && count($rows) === 13, 'Fiecare preparat are denumirea, prețul, unitatea și descrierea din ofertă; alergenii rămân de confirmat', implode(',', $bad));
    $price = static fn(string $s): array => [(int)$rows[$s]['price_cents'], $rows[$s]['unit_type']];
    T::ok($price('brisket') === [21900, 'kg'] && $price('antricot-de-vita-cu-os') === [19900, 'kg'] && $price('obrajori-de-vita') === [23900, 'kg'] && $price('thors-hammer') === [39900, 'bucata'],
        'Vită: antricot 199 lei/kg, brisket 219 lei/kg, obrăjori 239 lei/kg, Thor\'s Hammer 399 lei/buc.');
    T::ok($price('ciolan-de-porc') === [8900, 'bucata'] && $price('coaste-de-porc-bbq') === [12900, 'kg'] && $price('porchetta') === [15000, 'kg'] && $price('ceafa-de-porc') === [12900, 'kg'],
        'Porc: ciolan 89 lei/buc., coaste 129 lei/kg, porchetta 150 lei/kg, ceafă 129 lei/kg');
    T::ok($price('pulpa-de-curcan') === [7500, 'bucata'] && $price('pui-intreg') === [6900, 'bucata'] && $price('dorada') === [5400, 'bucata'] && $price('pastrav') === [3400, 'bucata'] && $price('somon') === [21900, 'kg'],
        'Pasăre și pește: curcan 75, pui 69, doradă 54, păstrăv 34 lei/buc., somon 219 lei/kg');
    $noPhoto = [];
    foreach ($slugs as $s) {
        $img = (string)$rows[$s]['image'];
        if ($img === '' || !is_file(SITE . '/uploads/' . $img) || !glob(SITE . '/uploads/' . substr($img, 0, -4) . '.w*.webp') || !val('SELECT COUNT(*) FROM media WHERE path = ? AND alt <> ""', [$img])) {
            $noPhoto[] = $s;
        }
    }
    T::ok(!$noPhoto, 'Fiecare preparat are fotografia în biblioteca media, cu variante WebP și text alternativ', implode(',', $noPhoto));
    T::eq((int)val("SELECT COUNT(*) FROM product_allergens pa JOIN allergens a ON a.id = pa.allergen_id JOIN products p ON p.id = pa.product_id WHERE a.code = 'peste' AND p.slug IN ('dorada','pastrav','somon')"), 3,
        'La doradă, păstrăv și somon alergenul „pește” este bifat din start');

    // --- pagina campaniei
    $page = (new Client())->get('/platouri-craciun/');
    $html = $page['body'];
    T::ok($page['code'] === 200 && preg_match_all('/class="dishes__title"[^>]*>([^<]+)</u', $html, $m) && $m[1] === ['Vită', 'Porc', 'Pasăre', 'Pește'], 'Pagina campaniei grupează preparatele: Vită, Porc, Pasăre, Pește', implode(',', $m[1] ?? []));
    T::eq(substr_count($html, 'class="dish"'), 13, 'Pe pagina campaniei apar toate cele 13 preparate, cu fotografie');
    T::ok(str_contains($html, 'Toate preparatele sunt gătite la fum, în afumătoarea FUMURI.') && str_contains($html, 'Alege preparatele'), 'Pagina preia textul ofertei și vorbește despre preparate, nu despre platouri');
    T::ok((bool)preg_match('#id="p-brisket".*?<h4 class="dish__name"><a[^>]*>Brisket</a></h4>\s*<p class="dish__note">piept de vită afumat</p>.*?<strong>219.lei</strong><span>/ kg</span>#su', $html), 'Brisket: denumire, precizare, 219 lei / kg');
    T::ok((bool)preg_match('#id="p-dorada".*?<p class="dish__note">400–600 g</p>.*?<strong>54.lei</strong><span>/ buc\.</span>#su', $html), 'Doradă: gramajul din ofertă și 54 lei / buc.');
    T::ok((bool)preg_match('#id="p-somon".*?data-step="0\.5" data-min="0\.5"#su', $html) && (bool)preg_match('#id="p-pastrav".*?data-step="1" data-min="1"#su', $html), 'La kilogram se comandă din 0,5 în 0,5 kg; la bucată, din 1 în 1');
    $menu = (new Client())->get('/meniu')['body'];
    T::ok(!str_contains($menu, 'Obrăjori de vită') && !str_contains($menu, 'Porchetta'), 'Preparatele de sărbători nu apar în meniul zilnic');
    $nav = (new Client())->get('/')['body'];
    T::ok(str_contains($nav, 'Preparate de Crăciun') && !str_contains($nav, 'Platouri de Crăciun'), 'În meniu și pe prima pagină campania se numește „Preparate de Crăciun”');

    // --- vanzare la kilogram
    $c = new Client();
    $r = $c->json('/api/cart/add', ['product_id' => $pid('brisket'), 'qty' => 1.5, 'campaign_id' => $xmas])['json'];
    $line = $r['lines'][0] ?? [];
    T::ok(!empty($r['ok']) && (float)($line['qty'] ?? 0) === 1.5 && (int)($line['total_cents'] ?? 0) === 32850 && !empty($line['by_weight']), '1,5 kg de brisket = 328,50 lei', json_encode($line));
    $r = $c->json('/api/cart/add', ['product_id' => $pid('dorada'), 'qty' => 2, 'campaign_id' => $xmas])['json'];
    T::ok((float)($r['count'] ?? 0) === 3.0, 'În coș, un produs la kilogram se numără o dată (1 + 2 bucăți = 3)', json_encode($r['count'] ?? null));
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('somon'), 'qty' => 0.7, 'campaign_id' => $xmas])['json'];
    T::ok((float)($r['lines'][0]['qty'] ?? 0) === 0.5, 'O cantitate intermediară (0,7 kg) este adusă la pasul de 0,5 kg');
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('somon'), 'qty' => 0.1, 'campaign_id' => $xmas])['json'];
    T::ok((float)($r['lines'][0]['qty'] ?? 0) === 0.5, 'Sub minimul de 0,5 kg nu se poate comanda');

    // --- comanda cap-coada
    $mail = 'craciun.' . bin2hex(random_bytes(3)) . '@example.com';
    $prep = prepare([[$pid('brisket'), 1.5], [$pid('thors-hammer'), 1], [$pid('pastrav'), 2]], $xmas);
    T::ok(str_contains($prep['html'], '1,5 kg × Brisket (piept de vită afumat)'), 'La finalizare, cantitatea la kilogram apare cu unitate (1,5 kg ×)');
    $res = place($prep, ['email' => $mail]);
    $o = $res['order'];
    T::ok($res['ok'] && $o !== null && (int)$o['campaign_id'] === $xmas, 'Comanda cu preparate de Crăciun se plasează', $res['error']);
    $items = [];
    foreach (q('SELECT * FROM order_items WHERE order_id = ?', [(int)($o['id'] ?? 0)]) as $it) {
        $items[$it['name']] = $it;
    }
    $b = $items['Brisket (piept de vită afumat)'] ?? [];
    T::ok((float)($b['qty'] ?? 0) === 1.5 && ($b['unit_type'] ?? '') === 'kg' && (int)($b['line_total_cents'] ?? 0) === 32850, 'Linia de brisket: 1,5 kg, 328,50 lei');
    T::eq((int)($o['subtotal_cents'] ?? 0), 32850 + 39900 + 2 * 3400, 'Subtotalul comenzii: 328,50 + 399 + 2 × 34 = 795,50 lei');
    $toClient = lastMail($mail, 'Brisket');
    T::ok($toClient !== '' && str_contains($toClient, '1,5 kg × <strong>Brisket (piept de vită afumat)</strong>') && str_contains($toClient, '2 × <strong>Păstrăv (300–400 g)</strong>'), 'Emailul de confirmare arată kilogramele și bucățile');
    $toKitchen = lastMail('bucatarie@fumuri.test', 'Brisket');
    T::ok($toKitchen !== '' && str_contains($toKitchen, '1,5 kg × <strong>Brisket'), 'Restaurantul primește comanda cu „1,5 kg”, nu doar „1,5”');
    $a = new Client();
    $a->login();
    $adm = $a->get('/control/comenzi/' . (int)($o['id'] ?? 0))['body'];
    T::ok((bool)preg_match('#1,5\s+kg#', $adm) && str_contains($adm, 'Thor&#039;s Hammer'), 'În Control Center comanda arată cantitatea în kilograme');
    $list = $a->get('/control/comenzi')['body'];
    T::ok(str_contains($list, '1.5 kg × Brisket') || str_contains($list, '1,5 kg × Brisket'), 'Lista de comenzi arată „kg” lângă cantitate');
    $orderPage = (new Client())->get('/comanda/' . ($o['token'] ?? 'x'))['body'];
    T::ok(str_contains($orderPage, '1,5 kg × Brisket'), 'Clientul își vede comanda cu „1,5 kg”');

    // --- maghiara si engleza
    $hu = (new Client())->get('/hu/platouri-craciun/')['body'];
    T::ok(str_contains($hu, 'Marhapofa') && str_contains($hu, 'Sertéscsülök') && str_contains($hu, '>Szárnyas<') && (bool)preg_match('/219.lej/u', $hu) && !str_contains($hu, 'Obrăjori'), 'Oferta apare tradusă în maghiară (categorii, preparate, descrieri)');
    $en = (new Client())->get('/en/platouri-craciun/')['body'];
    T::ok(str_contains($en, 'Beef cheeks') && str_contains($en, 'Sea bream') && str_contains($en, '>Poultry<') && !str_contains($en, 'Obrăjori'), 'Oferta apare tradusă în engleză');
    foreach (['hu', 'en'] as $loc) {
        $left = untranslated('/platouri-craciun/', $loc);
        T::ok(!$left, 'Pagina campaniei nu are texte rămase în română (' . $loc . ')', implode(' | ', array_slice($left, 0, 5)));
    }
    $cov = \Fumuri\Services\Translations::coverage();
    T::ok($cov['hu']['missing'] === 0 && $cov['en']['missing'] === 0, 'Raportul de traduceri nu semnalează nimic netradus după adăugarea ofertei', json_encode([$cov['hu']['missing'], $cov['en']['missing']]));

    // --- preparatele sezoniere se vand doar prin campanie
    $prod = (new Client())->get('/produs/thors-hammer');
    T::ok($prod['code'] === 200 && str_contains($prod['body'], '<h1 class="h-display">Thor&#039;s Hammer</h1>') && str_contains($prod['body'], 'ciolan de vită, aprox. 1,8 kg') && str_contains($prod['body'], 'product__media--square')
        && str_contains($prod['body'], 'data-add'), 'Pagina preparatului: denumire, precizare, fotografie pătrată, buton de comandă');
    $map = (new Client())->get('/sitemap.xml')['body'];
    T::ok(str_contains($map, '/hu/produs/thors-hammer</loc>') && substr_count($map, BASE . '/produs/brisket</loc>') === 1, 'Preparatele campaniei afișate apar în harta site-ului, o singură dată');
    setv('shop.menu_ordering', true);
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 3600), $xmas]);
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('brisket'), 'qty' => 1, 'campaign_id' => $xmas])['json'];
    T::ok(empty($r['ok']), 'După termenul-limită, preparatul de sărbători nu mai intră în coș nici cu meniul zilnic pornit');
    $prod = (new Client())->get('/produs/brisket');
    T::ok($prod['code'] === 200 && !str_contains($prod['body'], 'data-add'), 'Pagina lui rămâne vizibilă cât campania e afișată, dar fără buton de comandă');
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('cartofi-prajiti'), 'qty' => 1, 'campaign_id' => null])['json'];
    T::ok(!empty($r['ok']), 'Produsele din meniul zilnic se comandă în continuare normal');
    q('UPDATE campaigns SET is_active = 0 WHERE id = ?', [$xmas]);
    T::eq((new Client())->get('/produs/brisket')['code'], 404, 'Cu campania oprită, pagina preparatului de sărbători nu mai există (404)');
    T::ok(!str_contains((new Client())->get('/sitemap.xml')['body'], '/produs/brisket'), '… și dispare din harta site-ului');
    q('UPDATE campaigns SET is_active = 1, order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $xmas]);
    setv('shop.menu_ordering', false);

    // --- administrare
    $cats = $a->get('/control/categorii')['body'];
    T::ok(str_contains($cats, 'Sezonier (doar în campanii)'), 'Categoriile ofertei apar în administrare ca „Sezonier (doar în campanii)”');
    $form = $a->get('/control/campanii/' . $xmas)['body'];
    T::ok(str_contains($form, 'Obrăjori de vită') && str_contains($form, 'Somon'), 'Preparatele se gestionează din pagina campaniei (ordine, stoc)');
    $edit = $a->get('/control/produse/' . $pid('brisket'))['body'];
    T::ok(str_contains($edit, 'Brisket (piept de vită afumat)') && str_contains($edit, '(sezonier)'), 'Prețul, descrierea și cantitățile se modifică din pagina produsului');

    // --- actualizarea nu suprascrie ce a schimbat administratorul
    q("UPDATE products SET price_cents = 25000, short_description = 'Text propriu' WHERE slug = 'brisket'");
    q("UPDATE campaigns SET hero_subtitle = 'Subtitlu propriu' WHERE id = ?", [$xmas]);
    $before = (int)val("SELECT COUNT(*) FROM campaign_products cp JOIN products p ON p.id = cp.product_id WHERE cp.campaign_id = ? AND p.slug <> 'ciolan-afumat'", [$xmas]);
    (require SITE . '/app/migrations/0013_craciun.php')(\Fumuri\Core\App::db());
    T::ok((int)val("SELECT price_cents FROM products WHERE slug = 'brisket'") === 25000 && val("SELECT short_description FROM products WHERE slug = 'brisket'") === 'Text propriu',
        'Rulată din nou, instalarea ofertei nu suprascrie prețul și descrierea schimbate de administrator');
    T::ok(val('SELECT hero_subtitle FROM campaigns WHERE id = ?', [$xmas]) === 'Subtitlu propriu', '… nici textele campaniei modificate');
    T::ok((int)val('SELECT COUNT(*) FROM campaign_products WHERE campaign_id = ?', [$xmas]) === $before && (int)val("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE c.kind = 'seasonal' AND c.slug LIKE 'craciun-%'") === 13
        && (int)val("SELECT COUNT(*) FROM campaign_products cp JOIN products p ON p.id = cp.product_id WHERE cp.campaign_id = ? AND p.slug = 'southern-combo'", [$xmas]) === 1,
        '… nu dublează preparatele și nu scoate produsele adăugate de administrator în campanie');
    foreach ($offer['products'] as [, $slug, , , $lei, $text]) {
        q('UPDATE products SET price_cents = ?, short_description = ? WHERE slug = ?', [$lei * 100, $text, $slug]);
    }
    q('UPDATE campaigns SET hero_subtitle = ? WHERE id = ?', [$offer['campaign_texts']['hero_subtitle'][1], $xmas]);
    \Fumuri\Services\Translations::installDefaults(\Fumuri\Core\App::db());
    q("UPDATE campaigns SET is_active = 1 WHERE slug = 'platouri-revelion'");
});
