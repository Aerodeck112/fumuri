<?php
/** Teste pentru oferta de Revelion (v1.10.0) și pentru încheierea campaniei de Crăciun (v1.10.1). Inclus de tests/run.php. */
declare(strict_types=1);

$section('31. Oferta de Revelion: preparatele de Crăciun (la bucată și la kilogram) plus trei garnituri', static function () use ($pid, $repo, $afterInstall, $nye) {
    resetOrders();
    setv('i18n.locales', ['ro', 'hu', 'en']);
    setv('shop.menu_ordering', false);
    setv('pay.card.enabled', false);
    q("UPDATE campaigns SET is_active = 1, order_deadline = ?, pickup_from = ?, pickup_until = ? WHERE id = ?", [date('Y-m-d H:i:s', strtotime('+3 days')), date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+6 days')), $nye]);
    \Fumuri\Core\I18n::flush();
    $xmasOffer = require $repo . '/src/app/content/craciun/oferta.php';
    $offer = require $repo . '/src/app/content/revelion/oferta.php';
    $dishes = array_column($xmasOffer['products'], 1);
    $sides = array_column($offer['sides'], 0);

    // --- ce instaleaza actualizarea
    T::ok($afterInstall['nye'] === array_merge($dishes, $sides), 'După instalare, campania de Revelion conține cele 13 preparate de Crăciun și cele 3 garnituri, în ordinea din ofertă', implode(',', $afterInstall['nye']));
    T::eq($afterInstall['nye_active'], 0, 'Actualizarea nu activează singură campania de Revelion (o pornește administratorul)');
    $rows = [];
    foreach (q("SELECT p.*, c.slug AS cat, c.kind, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug IN ('" . implode("','", $sides) . "')") as $r) {
        $rows[$r['slug']] = $r;
    }
    $bad = [];
    foreach ($offer['sides'] as [$slug, $name, $lei]) {
        $r = $rows[$slug] ?? null;
        if (!$r || $r['name'] !== $name || (int)$r['price_cents'] !== $lei * 100 || $r['unit_type'] !== 'portie' || (int)$r['weight_grams'] !== 200 || $r['kind'] !== 'seasonal'
            || $r['cat_name'] !== 'Garnituri de sărbători' || (int)$r['is_active'] !== 1 || (int)$r['allergens_confirmed'] !== 0 || (string)$r['short_description'] !== '' || (string)$r['image'] !== '') {
            $bad[] = $slug;
        }
    }
    T::ok(!$bad && count($rows) === 3, 'Garniturile au denumirea, prețul și gramajul transmise (200 g / porție); fără descriere inventată, alergenii rămân de confirmat', implode(',', $bad));
    $price = static fn(string $s): int => (int)$rows[$s]['price_cents'];
    T::ok($price('iahnie-de-fasole-in-stil-chicago') === 1900 && $price('varza-calita-cu-bacon') === 1900 && $price('piure-de-cartofi-cu-usturoi-copt-si-afumat') === 1700,
        'Iahnie de fasole 19 lei, varză călită cu bacon 19 lei, piure de cartofi 17 lei');
    T::eq((int)val("SELECT COUNT(*) FROM products WHERE needs_review = 1 AND slug IN ('" . implode("','", $sides) . "')"), 3, 'În Control Center garniturile apar „de verificat” (lipsesc fotografia și alergenii)');
    T::ok((int)val("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE c.kind = 'seasonal'") === 16
        && (int)val("SELECT price_cents FROM products WHERE slug = 'brisket'") === 21900 && val("SELECT unit_type FROM products WHERE slug = 'brisket'") === 'kg',
        'Preparatele de Crăciun nu au fost dublate sau schimbate: aceleași produse, aceleași prețuri, tot la kilogram');

    // --- pagina campaniei
    $page = (new Client())->get('/platouri-revelion/');
    $html = $page['body'];
    T::ok($page['code'] === 200 && preg_match_all('/class="dishes__title"[^>]*>([^<]+)</u', $html, $m) && $m[1] === ['Vită', 'Porc', 'Pasăre', 'Pește', 'Garnituri de sărbători'],
        'Pagina de Revelion grupează oferta: Vită, Porc, Pasăre, Pește, Garnituri de sărbători', implode(',', $m[1] ?? []));
    T::eq(preg_match_all('/<li class="dish( dish--nomedia)?"/', $html), 16, 'Pe pagina de Revelion apar 16 produse (13 preparate + 3 garnituri)');
    T::ok((bool)preg_match('#id="p-varza-calita-cu-bacon".*?<h4 class="dish__name"><a[^>]*>Varză călită cu bacon</a></h4>\s*<p class="dish__note">200 g</p>.*?<strong>19.lei</strong><span>/ porție</span>#su', $html),
        'Garnitura apare cu denumire, „200 g” și 19 lei / porție');
    T::ok((bool)preg_match('#<li class="dish dish--nomedia" id="p-piure-de-cartofi-cu-usturoi-copt-si-afumat">\s*<div class="dish__body">#u', $html), 'Un produs fără fotografie nu lasă un pătrat gol pe pagină');
    T::ok((bool)preg_match('#id="p-brisket".*?<strong>219.lei</strong><span>/ kg</span>.*?data-step="0\.5" data-min="0\.5"#su', $html), 'Brisket rămâne la 219 lei / kg, din 0,5 în 0,5 kg');
    T::ok(str_contains($html, 'Petrecerea ta, preparatele noastre') && str_contains($html, 'plus garnituri pentru masa de Revelion') && !str_contains($html, 'platourile noastre'),
        'Textele campaniei vorbesc despre preparate și garnituri, nu despre platouri');
    T::ok(str_contains($html, '>Comandă preparatele</a>') && !str_contains($html, 'Comandă platourile'), 'Butonul fix de pe telefon spune „Comandă preparatele”');
    $home = (new Client())->get('/')['body'];
    T::ok(str_contains($home, 'Preparate de Revelion') && !str_contains($home, 'Platouri de Revelion') && str_contains($home, 'Vezi oferta'), 'În meniu și pe prima pagină campania se numește „Preparate de Revelion”');
    $menu = (new Client())->get('/meniu')['body'];
    T::ok(!str_contains($menu, 'Varză călită cu bacon') && !str_contains($menu, 'Garnituri de sărbători'), 'Garniturile de sărbători nu apar în meniul zilnic');

    // --- cos si comanda
    $c = new Client();
    $r = $c->json('/api/cart/add', ['product_id' => $pid('brisket'), 'qty' => 1.5, 'campaign_id' => $nye])['json'];
    T::ok(!empty($r['ok']) && (int)($r['lines'][0]['total_cents'] ?? 0) === 32850, 'În campania de Revelion, 1,5 kg de brisket = 328,50 lei');
    $r = $c->json('/api/cart/add', ['product_id' => $pid('varza-calita-cu-bacon'), 'qty' => 2, 'campaign_id' => $nye])['json'];
    T::ok(!empty($r['ok']) && (int)($r['lines'][1]['total_cents'] ?? 0) === 3800, '2 porții de varză călită = 38 lei');
    $mail = 'revelion.' . bin2hex(random_bytes(3)) . '@example.com';
    $prep = prepare([[$pid('coaste-de-porc-bbq'), 2], [$pid('iahnie-de-fasole-in-stil-chicago'), 3], [$pid('piure-de-cartofi-cu-usturoi-copt-si-afumat'), 1]], $nye);
    $res = place($prep, ['email' => $mail]);
    $o = $res['order'];
    T::ok($res['ok'] && $o !== null && (int)$o['campaign_id'] === $nye, 'Comanda de Revelion se plasează', $res['error']);
    T::eq((int)($o['subtotal_cents'] ?? 0), 2 * 12900 + 3 * 1900 + 1700, 'Subtotal: 2 kg coaste (258) + 3 × iahnie (57) + piure (17) = 332 lei');
    $toClient = lastMail($mail, 'Iahnie');
    T::ok($toClient !== '' && str_contains($toClient, '2 kg × <strong>Coaste de porc BBQ</strong>') && str_contains($toClient, '3 × <strong>Iahnie de fasole în stil Chicago</strong>'), 'Emailul de confirmare arată kilogramele și porțiile');

    // --- maghiara si engleza
    $hu = (new Client())->get('/hu/platouri-revelion/')['body'];
    T::ok(str_contains($hu, '>Ünnepi köretek<') && str_contains($hu, 'Párolt káposzta baconnel') && str_contains($hu, 'A te bulid, a mi ételeink') && !str_contains($hu, 'Varză călită'), 'Oferta de Revelion apare tradusă în maghiară');
    $en = (new Client())->get('/en/platouri-revelion/')['body'];
    T::ok(str_contains($en, '>Holiday sides<') && str_contains($en, 'Braised cabbage with bacon') && str_contains($en, 'Your party, our dishes') && !str_contains($en, 'Varză călită'), 'Oferta de Revelion apare tradusă în engleză');
    foreach (['hu', 'en'] as $loc) {
        $left = untranslated('/platouri-revelion/', $loc);
        T::ok(!$left, 'Pagina de Revelion nu are texte rămase în română (' . $loc . ')', implode(' | ', array_slice($left, 0, 5)));
    }
    $cov = \Fumuri\Services\Translations::coverage();
    T::ok($cov['hu']['missing'] === 0 && $cov['en']['missing'] === 0, 'Raportul de traduceri nu semnalează nimic netradus după adăugarea garniturilor', json_encode([$cov['hu']['missing'], $cov['en']['missing']]));

    // --- garniturile se vand doar cat campania primeste comenzi
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 3600), $nye]);
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('varza-calita-cu-bacon'), 'qty' => 1, 'campaign_id' => $nye])['json'];
    T::ok(empty($r['ok']), 'După termenul-limită al campaniei, garnitura de sărbători nu mai poate fi comandată');
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $nye]);

    // --- actualizarea nu strica o campanie deja aranjata de administrator
    resetOrders();
    $migration = require SITE . '/app/migrations/0014_revelion.php';
    q('DELETE FROM campaign_products WHERE campaign_id = ?', [$nye]);
    q('INSERT INTO campaign_products (campaign_id, product_id, sort, is_highlight) VALUES (?,?,5,1)', [$nye, $pid('southern-combo')]);
    q("UPDATE campaigns SET intro_title = 'Titlul scris de restaurant' WHERE id = ?", [$nye]);
    q("UPDATE products SET price_cents = 2100, name = 'Varză călită cu bacon afumat' WHERE slug = 'varza-calita-cu-bacon'");
    $migration(\Fumuri\Core\App::db());
    $list = array_column(q('SELECT p.slug FROM campaign_products cp JOIN products p ON p.id = cp.product_id WHERE cp.campaign_id = ? ORDER BY cp.sort', [$nye]), 'slug');
    T::ok($list[0] === 'southern-combo' && count($list) === 17, 'O listă de produse aranjată de administrator este păstrată; oferta se adaugă lângă ea', implode(',', $list));
    T::eq(val('SELECT intro_title FROM campaigns WHERE id = ?', [$nye]), 'Titlul scris de restaurant', 'Un text al campaniei modificat de administrator nu este suprascris');
    T::ok((int)val("SELECT price_cents FROM products WHERE slug = 'varza-calita-cu-bacon'") === 2100 && (int)val("SELECT COUNT(*) FROM products WHERE slug IN ('" . implode("','", $sides) . "')") === 3,
        'Un preț sau o denumire schimbate între timp rămân cum le-a pus administratorul; produsele nu se dublează');
    q("UPDATE products SET price_cents = 1900, name = 'Varză călită cu bacon' WHERE slug = 'varza-calita-cu-bacon'");
    q('DELETE FROM campaign_products WHERE campaign_id = ? AND product_id = ?', [$nye, $pid('southern-combo')]);
    q("UPDATE campaigns SET intro_title = 'Petrecerea ta, preparatele noastre', order_deadline = ? WHERE id = ?", [date('Y-m-d H:i:s', strtotime('+10 days')), $nye]);
});

$section('32. După Crăciun: campania de Crăciun iese de pe site, preparatele rămân la Revelion', static function () use ($pid, $xmas, $nye) {
    resetOrders();
    setv('shop.menu_ordering', false);
    $migration = require SITE . '/app/migrations/0015_craciun_incheiat.php';
    q('UPDATE campaigns SET is_active = 1, order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $nye]);

    // campanie reprogramata pentru o data viitoare: actualizarea nu o atinge
    q('UPDATE campaigns SET is_active = 1, order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $xmas]);
    $migration(\Fumuri\Core\App::db());
    T::eq((int)val('SELECT is_active FROM campaigns WHERE id = ?', [$xmas]), 1, 'O campanie de Crăciun cu termenul-limită în viitor nu este oprită de actualizare');

    // campanie incheiata, cu o comanda primita
    $res = place(prepare([[$pid('brisket'), 1]], $xmas), ['email' => 'client.craciun@example.com']);
    $orderId = (int)($res['order']['id'] ?? 0);
    T::ok($res['ok'] && $orderId > 0, 'Comandă de Crăciun plasată înainte de încheierea campaniei', $res['error']);
    $before = q('SELECT name, hero_title, order_deadline, pickup_from, pickup_until FROM campaigns WHERE id = ?', [$xmas])[0];
    $inCampaign = (int)val('SELECT COUNT(*) FROM campaign_products WHERE campaign_id = ?', [$xmas]);
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 86400), $xmas]);
    $before['order_deadline'] = val('SELECT order_deadline FROM campaigns WHERE id = ?', [$xmas]);
    $migration(\Fumuri\Core\App::db());
    T::eq((int)val('SELECT is_active FROM campaigns WHERE id = ?', [$xmas]), 0, 'După termenul-limită, actualizarea oprește campania de Crăciun');
    T::ok(q('SELECT name, hero_title, order_deadline, pickup_from, pickup_until FROM campaigns WHERE id = ?', [$xmas])[0] === $before
        && (int)val('SELECT COUNT(*) FROM campaign_products WHERE campaign_id = ?', [$xmas]) === $inCampaign, 'Textele, datele și lista de preparate ale campaniei rămân neatinse (se poate reactiva)');
    T::ok((int)val('SELECT COUNT(*) FROM orders WHERE id = ? AND campaign_id = ?', [$orderId, $xmas]) === 1, 'Comenzile de Crăciun primite rămân în Control Center');
    $a = new Client();
    $a->login();
    T::ok(str_contains($a->get('/control/comenzi/' . $orderId)['body'], 'Brisket'), '… și se pot deschide în continuare');
    $home = (new Client())->get('/')['body'];
    T::ok((new Client())->get('/platouri-craciun/')['code'] === 404 && !str_contains($home, '/platouri-craciun/') && !str_contains($home, 'Preparate de Crăciun')
        && !str_contains((new Client())->get('/sitemap.xml')['body'], '/platouri-craciun/'), 'Crăciunul dispare de pe site: pagină, meniu, prima pagină și harta site-ului');
    T::ok(str_contains($home, '/platouri-revelion/') && str_contains($home, 'Preparate de Revelion'), 'Campania de Revelion rămâne în meniu și pe prima pagină');
    $page = (new Client())->get('/platouri-revelion/');
    T::ok($page['code'] === 200 && preg_match_all('/<li class="dish( dish--nomedia)?"/', $page['body']) === 16, 'Pagina de Revelion are în continuare cele 13 preparate și cele 3 garnituri');
    $prod = (new Client())->get('/produs/brisket');
    T::ok($prod['code'] === 200 && str_contains($prod['body'], 'data-add'), 'Pagina unui preparat rămâne pe site și se poate comanda, prin campania de Revelion');
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('brisket'), 'qty' => 1, 'campaign_id' => $xmas])['json'];
    T::ok((int)($r['campaign']['id'] ?? 0) !== $xmas, 'Campania de Crăciun oprită nu mai primește produse în coș');
    $r = (new Client())->json('/api/cart/add', ['product_id' => $pid('brisket'), 'qty' => 1, 'campaign_id' => $nye])['json'];
    T::ok(!empty($r['ok']) && (int)($r['campaign']['id'] ?? 0) === $nye, 'Același preparat intră în coș prin campania de Revelion');

    resetOrders();
    q('UPDATE campaigns SET is_active = 1, order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+3 days')), $xmas]);
    q('UPDATE campaigns SET order_deadline = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime('+10 days')), $nye]);
});
