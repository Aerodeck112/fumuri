<?php
/** Teste pentru modulul de catering (v1.2.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('16. Catering: configurator și oferte', static function () {
    resetLimits();
    q('DELETE FROM catering_requests');
    $c = new Client();
    T::ok($c->get('/catering')['code'] === 404 && !str_contains($c->get('/')['body'], '/catering'), 'Modulul de catering este oprit implicit (fără pagină și fără link în meniu)');
    $a = new Client();
    $a->login();
    $ribs = (int)val("SELECT id FROM products WHERE slug = 'smoked-bbq-ribs-memphis'");
    $combo = (int)val("SELECT id FROM products WHERE slug = 'southern-combo'");
    $other = (int)val("SELECT id FROM products WHERE slug = 'sweet-smoke'");
    $set = ['enabled' => '1', 'delivery' => '1', 'min_guests' => '10', 'lead_days' => '3', 'intro' => '', 'products' => [$ribs, $combo], '_end' => '1'];
    $a->adminPost('/control/catering/setari', $set, '/control/catering');
    T::eq((int)val('SELECT COUNT(*) FROM products WHERE is_catering = 1'), 2, 'Administratorul alege produsele din configurator');
    $page = $c->get('/catering');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'Smoked BBQ Ribs') && !str_contains($page['body'], 'name="qty[' . $other . ']"') && str_contains($c->get('/')['body'], '/catering'), 'Pagina /catering afișează doar produsele alese, cu prețurile din meniu');
    T::ok(str_contains($c->get('/sitemap.xml')['body'], '/catering</loc>'), 'Pagina de catering apare în sitemap');
    $day = date('Y-m-d', strtotime('+10 days'));
    $base = ['event_type' => 'corporate', 'day' => $day, 'guests' => 40, 'fulfillment' => 'pickup', 'name' => 'Andrei Ionescu', 'company' => 'Firma <b>X</b> SRL', 'phone' => '0749841894',
        'email' => 'andrei@example.com', 'notes' => 'Eveniment de firmă, ora 18.', 'terms' => '1', 'qty' => [$ribs => '10', $combo => '5', $other => '50']];
    $post = static fn(array $over) => (new Client())->post('/catering', $over + $base);
    $n = static fn() => (int)val('SELECT COUNT(*) FROM catering_requests');
    $post(['guests' => 3]);
    $post(['day' => date('Y-m-d', strtotime('+1 day'))]);
    $post(['email' => 'gresit']);
    $post(['terms' => '']);
    $post(['fulfillment' => 'delivery', 'address' => '']);
    $post(['qty' => [], 'notes' => '']);
    T::eq($n(), 0, 'Cereri invalide (prea puține persoane, dată prea apropiată, email greșit, fără acord, livrare fără adresă, cerere goală) → refuzate');
    T::eq((new Client())->post('/catering', $base, ['Origin: https://evil.example'])['code'], 403, 'Cerere de catering trimisă de pe alt site → 403');
    $r = $post([]);
    $row = q('SELECT * FROM catering_requests ORDER BY id DESC LIMIT 1')[0] ?? null;
    $items = json_decode((string)($row['items'] ?? '[]'), true);
    T::ok($row && $row['status'] === 'new' && count($items) === 2, 'Cererea validă este înregistrată; produsul care nu este în configurator este ignorat');
    T::eq((int)($row['estimate_cents'] ?? 0), 10 * 7500 + 5 * 17500, 'Estimarea este calculată pe server din prețurile reale (10 × 75 + 5 × 175 = 1.625 lei)');
    $mails = array_column(q("SELECT template FROM email_log WHERE template LIKE '%catering%' ORDER BY id"), 'template');
    T::ok($mails === ['catering_received', 'admin_new_catering'], 'Clientul și restaurantul primesc email', implode(',', $mails));
    $view = $c->get('/catering/' . $row['token']);
    T::ok($view['code'] === 200 && str_contains($view['body'], 'Firma &lt;b&gt;X&lt;/b&gt; SRL') && !str_contains($view['body'], 'Firma <b>X</b>'), 'Pagina cererii afișează datele clientului escapate');
    // raspunsul clientului inainte de oferta nu are efect
    (new Client())->post('/catering/' . $row['token'] . '/raspuns', ['answer' => 'accept']);
    T::eq(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]), 'new', 'Clientul nu poate „accepta” înainte să existe o ofertă');
    // administrare
    $list = $a->get('/control/catering');
    $show = $a->get('/control/catering/' . $row['id']);
    T::ok($list['code'] === 200 && $show['code'] === 200 && str_contains($show['body'], 'Andrei Ionescu') && !str_contains($show['body'], 'Firma <b>X</b>'), 'Cererea apare în Control Center (date escapate)');
    $a->adminPost('/control/catering/' . $row['id'] . '/oferta', ['offer' => '0', 'offer_note' => ''], '/control/catering/' . $row['id']);
    T::eq(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]), 'new', 'O ofertă fără preț este refuzată');
    $a->adminPost('/control/catering/' . $row['id'] . '/oferta', ['offer' => '1500', 'offer_note' => 'Include ambalare. Avans 30%.'], '/control/catering/' . $row['id']);
    $row = q('SELECT * FROM catering_requests WHERE id = ?', [$row['id']])[0];
    T::ok($row['status'] === 'offered' && (int)$row['offer_cents'] === 150000 && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'catering_offer'") === 1, 'Oferta finală (1.500 lei) este salvată și trimisă clientului pe email');
    $view = $c->get('/catering/' . $row['token']);
    T::ok(str_contains($view['body'], 'Accept oferta') && str_contains($view['body'], 'Include ambalare'), 'Clientul vede oferta și poate răspunde din linkul primit');
    (new Client())->post('/catering/' . $row['token'] . '/raspuns', ['answer' => 'accept']);
    T::ok(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]) === 'accepted' && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'admin_catering_answer'") === 1, 'Acceptarea ofertei este înregistrată și restaurantul este anunțat');
    (new Client())->post('/catering/' . $row['token'] . '/raspuns', ['answer' => 'decline']);
    T::eq(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]), 'accepted', 'După acceptare, clientul nu mai poate schimba răspunsul din link');
    $a->adminPost('/control/catering/' . $row['id'] . '/status', ['status' => 'new'], '/control/catering/' . $row['id']);
    T::eq(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]), 'accepted', 'Schimbare de stare nepermisă → refuzată');
    $a->adminPost('/control/catering/' . $row['id'] . '/status', ['status' => 'completed'], '/control/catering/' . $row['id']);
    T::eq(val('SELECT status FROM catering_requests WHERE id = ?', [$row['id']]), 'completed', 'Cererea poate fi marcată „livrată”');
    // livrare + cerere doar cu mesaj
    $post(['fulfillment' => 'delivery', 'address' => 'Str. Eveniment nr. 10, Târgu Mureș', 'qty' => [], 'email' => 'liv@example.com', 'notes' => 'Vă rog o propunere de meniu pentru 40 de persoane.']);
    T::ok(val("SELECT fulfillment FROM catering_requests WHERE customer_email = 'liv@example.com'") === 'delivery', 'Cerere cu livrare și doar cu descrierea evenimentului (fără produse) → acceptată');
    // roluri
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::eq($staff->get('/control/catering')['code'], 403, 'Personalul restaurantului nu are acces la cererile de catering');
    $a->adminPost('/control/catering/setari', ['enabled' => '0'] + $set, '/control/catering');
    T::eq((new Client())->get('/catering')['code'], 404, 'Dezactivarea modulului ascunde din nou pagina');
});
