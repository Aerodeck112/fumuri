<?php
/** Teste pentru modulul de rezervari (v1.1.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('15. Rezervări de mese și evenimente', static function () {
    resetLimits();
    q('DELETE FROM reservations');
    $c = new Client();
    T::eq($c->get('/rezervari')['code'], 404, 'Modulul de rezervări este oprit implicit (pagina nu există până la activare)');
    T::ok(!str_contains($c->get('/')['body'], '/rezervari'), 'Cât timp este oprit, „Rezervări” nu apare în meniu');
    $a = new Client();
    $a->login();
    $set = ['enabled' => '1', 'events' => '1', 'auto' => '0', 'capacity' => '', 'duration' => '120', 'slot' => '30', 'max_party' => '8', 'lead' => '2', 'ahead' => '30', 'blocked' => ''];
    $a->adminPost('/control/rezervari/setari', $set, '/control/rezervari');
    T::eq($c->get('/rezervari')['code'], 404, 'Activarea fără program de rezervări este refuzată');
    $hours = [];
    for ($wd = 0; $wd <= 6; $wd++) {
        $hours[$wd] = ['open' => '12:00', 'close' => '21:00'];
    }
    $blocked = date('Y-m-d', strtotime('+4 days'));
    $a->adminPost('/control/rezervari/setari', ['hours' => $hours, 'blocked' => $blocked] + $set, '/control/rezervari');
    $page = $c->get('/rezervari');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'data-reservation') && str_contains($c->get('/')['body'], '/rezervari'), 'După activare: pagina /rezervari și linkul din meniu sunt publice');
    T::ok(str_contains($c->get('/sitemap.xml')['body'], '/rezervari</loc>') && str_contains($c->get('/')['body'], '"acceptsReservations":true'), 'Rezervările apar în sitemap și în datele structurate');
    $day = date('Y-m-d', strtotime('+3 days'));
    $base = ['kind' => 'table', 'day' => $day, 'time' => '19:00', 'guests' => 4, 'name' => 'Maria Popa', 'phone' => '0749841894', 'email' => 'maria@example.com', 'notes' => '<b>lângă geam</b>', 'terms' => '1'];
    $post = static fn(array $over) => (new Client())->post('/rezervari', $over + $base);
    $n = static fn() => (int)val('SELECT COUNT(*) FROM reservations');
    $post(['time' => '03:00']);
    $post(['day' => $blocked]);
    $post(['day' => date('Y-m-d', strtotime('+200 days'))]);
    $post(['guests' => 20]);
    $post(['phone' => 'abc']);
    $post(['terms' => '']);
    T::eq($n(), 0, 'Cereri invalide (oră în afara programului, zi blocată, prea departe, prea multe persoane, telefon greșit, fără acord) → refuzate');
    T::eq((new Client())->post('/rezervari', $base, ['Origin: https://evil.example'])['code'], 403, 'Cerere de rezervare trimisă de pe alt site → 403');
    $r = $post([]);
    $row = q('SELECT * FROM reservations ORDER BY id DESC LIMIT 1')[0] ?? null;
    T::ok($row && $row['status'] === 'new' && preg_match('#/rezervari/[a-f0-9]{40}$#', $r['location']), 'Cererea validă este înregistrată „în așteptare”');
    $mails = array_column(q("SELECT template FROM email_log WHERE template LIKE '%reservation%' ORDER BY id"), 'template');
    T::ok($mails === ['reservation_received', 'admin_new_reservation'], 'Clientul și restaurantul primesc email', implode(',', $mails));
    $view = $c->get('/rezervari/' . ($row['token'] ?? ''));
    T::ok($view['code'] === 200 && str_contains($view['body'], '&lt;b&gt;lângă geam&lt;/b&gt;') && !str_contains($view['body'], '<b>lângă geam</b>'), 'Pagina rezervării afișează mesajul clientului escapat');
    $post([]);
    T::eq($n(), 1, 'Aceeași persoană nu poate trimite de două ori aceeași rezervare');
    $post(['kind' => 'event', 'event_type' => 'botez', 'guests' => 60, 'email' => 'eveniment@example.com']);
    T::eq(val("SELECT event_type FROM reservations WHERE kind = 'event'"), 'botez', 'Cererea de eveniment (60 de persoane, botez) este înregistrată');
    $list = $a->get('/control/rezervari');
    T::ok($list['code'] === 200 && str_contains($list['body'], 'Maria Popa') && !str_contains($list['body'], '<b>lângă geam</b>'), 'Rezervările apar în Control Center (date escapate)');
    $a->adminPost('/control/rezervari/' . $row['id'] . '/status', ['status' => 'confirmed', 'note' => 'Masa de la geam'], '/control/rezervari');
    T::ok(val('SELECT status FROM reservations WHERE id = ?', [$row['id']]) === 'confirmed' && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'reservation_confirmed'") === 1, 'Confirmarea din administrare trimite email clientului');
    $a->adminPost('/control/rezervari/' . $row['id'] . '/status', ['status' => 'new'], '/control/rezervari');
    T::eq(val('SELECT status FROM reservations WHERE id = ?', [$row['id']]), 'confirmed', 'Tranziție de status nepermisă → refuzată');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    $sp = $staff->get('/control/rezervari');
    T::ok($sp['code'] === 200 && !str_contains($sp['body'], 'Setări rezervări'), 'Personalul vede rezervările, dar nu și setările');
    $staff->adminPost('/control/rezervari/setari', ['enabled' => '0'] + $set, '/control/rezervari');
    T::ok((bool)json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'reservations.enabled'")), 'Personalul nu poate modifica setările rezervărilor');
    (new Client())->post('/rezervari/' . $row['token'] . '/anuleaza', []);
    T::eq(val('SELECT status FROM reservations WHERE id = ?', [$row['id']]), 'cancelled', 'Clientul își poate anula rezervarea din linkul primit');
    // limitare de rata
    $last = null;
    for ($i = 0; $i < 22; $i++) {
        $last = $post(['email' => "spam$i@example.com", 'time' => '13:00']);
    }
    T::ok((int)val("SELECT COUNT(*) FROM reservations WHERE customer_email LIKE 'spam%'") < 20, 'Cererile în masă de la aceeași adresă IP sunt limitate');
    // capacitate + confirmare automata
    resetLimits();
    q('DELETE FROM reservations');
    $a->adminPost('/control/rezervari/setari', ['hours' => $hours, 'capacity' => '10', 'auto' => '1'] + $set, '/control/rezervari');
    $post(['guests' => 6, 'email' => 'a@example.com']);
    T::eq(val("SELECT status FROM reservations WHERE customer_email = 'a@example.com'"), 'confirmed', 'Cu locuri disponibile și confirmare automată, rezervarea este confirmată pe loc');
    $post(['guests' => 6, 'email' => 'b@example.com', 'time' => '19:30']);
    T::eq($n(), 1, 'Capacitate 10 locuri: a doua rezervare de 6 persoane în același interval este refuzată');
    $post(['guests' => 4, 'email' => 'c@example.com', 'time' => '20:00']);
    $post(['guests' => 6, 'email' => 'd@example.com', 'time' => '12:00']);
    T::eq($n(), 3, 'Rezervările care încap (4 persoane) sau sunt la altă oră (prânz) sunt acceptate');
    // simultan: 8 cereri de cate 4 persoane pentru 10 locuri la aceeasi ora
    q('DELETE FROM reservations');
    resetLimits();
    $mh = curl_multi_init();
    for ($i = 0; $i < 8; $i++) {
        curl_multi_add_handle($mh, (new Client())->handle('POST', '/rezervari', ['email' => "sim$i@example.com", 'time' => '18:00'] + $base));
    }
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh, 0.2);
    } while ($running);
    T::eq((int)val("SELECT COALESCE(SUM(guests),0) FROM reservations WHERE status IN ('new','confirmed')"), 8, '8 cereri simultane de câte 4 persoane pentru 10 locuri → exact 2 acceptate (fără suprarezervare)');
    $a->adminPost('/control/rezervari/setari', ['enabled' => '0', 'hours' => $hours] + $set, '/control/rezervari');
    T::eq((new Client())->get('/rezervari')['code'], 404, 'Dezactivarea modulului ascunde din nou pagina');
});
