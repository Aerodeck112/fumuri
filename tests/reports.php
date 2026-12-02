<?php
/** Teste pentru rapoarte, fisa clientului si emailurile automate (v1.6.0). Inclus de tests/run.php. */
declare(strict_types=1);

/** Ultimul email salvat pe disc pentru un destinatar si un cuvant-cheie. */
function lastMail(string $to, string $needle): string
{
    $files = glob(SITE . '/storage/logs/mail/*.html') ?: [];
    rsort($files);
    foreach ($files as $f) {
        $html = (string)file_get_contents($f);
        if (str_contains($html, 'To: ' . $to) && str_contains($html, $needle)) {
            return $html;
        }
    }
    return '';
}

$section('22. Rapoarte de vânzări', static function () use ($pid) {
    resetOrders();
    q("DELETE FROM customers WHERE email LIKE '%@raport.test'");
    $a = new Client();
    $a->login();
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::ok($staff->get('/control/rapoarte')['code'] === 403 && $staff->get('/control/rapoarte/export')['code'] === 403, 'Personalul nu are acces la rapoarte');
    $empty = $a->get('/control/rapoarte');
    T::ok($empty['code'] === 200 && str_contains($empty['body'], 'Nicio comandă în acest interval'), 'Fără comenzi, raportul se încarcă și spune că nu sunt date');

    $combo = $pid('southern-combo');        // 175 lei
    $ribs = $pid('smoked-bbq-ribs-memphis'); // 75 lei
    $o1 = place(prepare([[$combo, 2]], null), ['email' => 'ana@raport.test', 'name' => 'Ana Raport'])['order'];
    $o2 = place(prepare([[$ribs, 1]], null), ['email' => 'ana@raport.test', 'name' => 'Ana Raport'])['order'];
    $o3 = place(prepare([[$ribs, 2]], null), ['email' => 'dan@raport.test', 'name' => 'Dan Raport'])['order'];
    $o4 = place(prepare([[$combo, 1]], null), ['email' => 'eva@raport.test', 'name' => 'Eva Raport'])['order'];
    $a->adminPost('/control/comenzi/' . $o4['id'] . '/status', ['status' => 'cancelled'], '/control/comenzi/' . $o4['id']);
    $expected = (int)$o1['total_cents'] + (int)$o2['total_cents'] + (int)$o3['total_cents'];
    T::eq($expected, 33250 + 7125 + 14250, 'Datele de test: trei comenzi active (332,50 + 71,25 + 142,50 lei) și una anulată');

    $r = \Fumuri\Services\Reports::range(['perioada' => 'azi']);
    $s = \Fumuri\Services\Reports::summary($r);
    T::ok($s['orders'] === 3 && $s['revenue'] === $expected && $s['average'] === (int)round($expected / 3) && $s['customers'] === 2 && $s['cancelled'] === 1 && abs($s['units'] - 5.0) < 0.001 && $s['discounts'] === 1750 + 375 + 750,
        'Cifrele-cheie: 3 comenzi, 546,25 lei, medie 182,08 lei, 2 clienți, 5 porții, 28,75 lei reduceri; comanda anulată nu intră în vânzări', json_encode($s));
    T::ok($s['paid'] === 0 && $s['to_collect'] === $expected, 'La plata la ridicare, toată suma apare „de încasat la predare”');
    $prod = \Fumuri\Services\Reports::products($r);
    T::ok(count($prod) === 2 && $prod[0]['name'] === 'Southern Combo' && (float)$prod[0]['qty'] === 2.0 && (int)$prod[0]['revenue'] === 35000 && (float)$prod[1]['qty'] === 3.0 && (int)$prod[1]['revenue'] === 22500,
        'Produsele vândute: 2 × Southern Combo (350 lei) și 3 × Smoked BBQ Ribs (225 lei), ordonate după vânzări');
    $cust = \Fumuri\Services\Reports::customers($r);
    T::ok($cust['total'] === 2 && $cust['new'] === 2 && $cust['top'][0]['email'] === 'ana@raport.test' && (int)$cust['top'][0]['orders'] === 2, 'Clienți: 2 clienți noi; cel mai bun client este cel cu două comenzi');
    $disc = \Fumuri\Services\Reports::discounts($r);
    T::ok(count($disc) === 1 && $disc[0]['orders'] === 3 && $disc[0]['amount'] === 2875 && $disc[0]['kind'] === 'Promoție', 'Reduceri: promoția de ridicare personală, folosită la 3 comenzi, 28,75 lei');

    // intervalul anterior si comparatia
    q('UPDATE orders SET created_at = ? WHERE id = ?', [date('Y-m-d 12:00:00', strtotime('-1 day')), $o3['id']]);
    $today = \Fumuri\Services\Reports::summary($r);
    $yesterday = \Fumuri\Services\Reports::summary(\Fumuri\Services\Reports::previous($r));
    T::ok($today['orders'] === 2 && $yesterday['orders'] === 1 && $yesterday['revenue'] === 14250 && \Fumuri\Services\Reports::delta($today['revenue'], $yesterday['revenue']) === round((40375 - 14250) * 100 / 14250, 1),
        'Comparația cu perioada anterioară: azi 403,75 lei față de 142,50 lei ieri (+183,3%)');
    T::ok(\Fumuri\Services\Reports::delta(100, 0) === null, 'Fără vânzări în perioada anterioară nu se afișează un procent inventat');
    $week = \Fumuri\Services\Reports::range(['perioada' => '7']);
    $daily = \Fumuri\Services\Reports::daily($week);
    T::ok(count($daily) === 7 && $daily[6]['orders'] === 2 && $daily[5]['orders'] === 1 && $daily[0]['orders'] === 0 && array_sum(array_column($daily, 'revenue')) === $expected, 'Vânzările pe zile nu au goluri: zilele fără comenzi apar cu zero');

    // dupa data ridicarii
    $pick = \Fumuri\Services\Reports::range(['perioada' => 'interval', 'dupa' => 'ridicare', 'de_la' => $o1['pickup_day'], 'pana_la' => $o1['pickup_day']]);
    $created = \Fumuri\Services\Reports::range(['perioada' => 'interval', 'dupa' => 'comanda', 'de_la' => $o1['pickup_day'], 'pana_la' => $o1['pickup_day']]);
    T::ok(\Fumuri\Services\Reports::summary($pick)['orders'] >= 1 && ($o1['pickup_day'] === date('Y-m-d') || \Fumuri\Services\Reports::summary($created)['orders'] === 0), 'Raportul se poate număra după data comenzii sau după data ridicării');

    // parametri invalizi / ostili
    $bad = \Fumuri\Services\Reports::range(['perioada' => "'; DROP TABLE orders; --", 'dupa' => 'x OR 1=1', 'de_la' => '<script>', 'pana_la' => '2026-99-99']);
    T::ok($bad['preset'] === '30' && $bad['basis'] === 'comanda' && $bad['col'] === 'DATE(o.created_at)' && $bad['days'] === 30, 'Parametrii necunoscuți sau ostili revin la valorile implicite (coloana SQL nu vine niciodată din cerere)');
    $sw = \Fumuri\Services\Reports::range(['perioada' => 'interval', 'de_la' => '2026-12-31', 'pana_la' => '2026-12-01']);
    $long = \Fumuri\Services\Reports::range(['perioada' => 'interval', 'de_la' => '2001-01-01', 'pana_la' => '2026-12-01']);
    T::ok($sw['from'] === '2026-12-01' && $sw['to'] === '2026-12-31' && $long['days'] <= 801, 'Datele inversate sunt puse în ordine, iar intervalele uriașe sunt limitate');
    $hostile = $a->get('/control/rapoarte?perioada=%27%3B%20DROP&dupa=%3Cscript%3E&de_la=%22%3E%3Cimg%20src%3Dx%3E');
    T::ok($hostile['code'] === 200 && !str_contains($hostile['body'], '<img src=x>') && (int)val('SELECT COUNT(*) FROM orders') === 4, 'Pagina de rapoarte rezistă la parametri ostili (fără eroare, fără HTML injectat)');

    // gruparea graficului si axa
    $mk = static fn(int $n) => array_map(static fn($i) => ['day' => date('Y-m-d', strtotime("2026-01-01 +$i days")), 'orders' => 1, 'revenue' => 1000], range(0, $n - 1));
    $u = static fn(int $n) => \Fumuri\Services\Reports::series($mk($n));
    T::ok($u(30)['unit'] === 'zi' && count($u(30)['points']) === 30 && $u(120)['unit'] === 'săptămână' && count($u(120)['points']) <= 19 && $u(500)['unit'] === 'lună' && count($u(500)['points']) <= 18
        && array_sum(array_column($u(500)['points'], 'revenue')) === 500000, 'Graficul grupează pe zile, săptămâni sau luni după lungimea intervalului, fără să piardă sume');
    $ticks = \Fumuri\Services\Reports::ticks(40375);
    T::ok($ticks[0] === 0 && end($ticks) >= 40375 && count($ticks) <= 7 && $ticks[1] % 5000 === 0, 'Axa graficului are gradații rotunde care acoperă valoarea maximă', json_encode($ticks));

    // pagina + export
    $page = $a->get('/control/rapoarte?perioada=7');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'class="chart__bar"') && str_contains($page['body'], 'Southern Combo') && str_contains($page['body'], 'Ana Raport') && str_contains($page['body'], 'Tabel: vânzările pe zile')
        && (bool)preg_match('/<option value="7" selected>/', $page['body']), 'Pagina afișează graficul (cu tabel alternativ), produsele și clienții pentru intervalul ales');
    T::ok((bool)preg_match('/class="chart__bar" tabindex="0" role="img" aria-label="[^"]+: [^"]+lei, \d+ comenzi"/u', $page['body']), 'Fiecare coloană a graficului poate fi citită de la tastatură și de cititoarele de ecran');
    $csv = $a->get('/control/rapoarte/export?perioada=7&tip=zile');
    T::ok($csv['code'] === 200 && str_contains($csv['body'], 'Data;Comenzi;"Vanzari (lei)"') && str_contains($csv['body'], date('d.m.Y') . ';2;403,75') && substr_count(trim($csv['body']), "\n") === 7, 'Exportul CSV pe zile are un rând pentru fiecare zi, cu sumele corecte');
    $csv = $a->get('/control/rapoarte/export?perioada=7&tip=produse');
    T::ok($csv['code'] === 200 && str_contains($csv['body'], '"Southern Combo";Platouri;2;1;350,00') && (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'reports.export'") >= 2, 'Exportul CSV al produselor funcționează și este trecut în jurnalul de audit', $csv['body']);
});

$section('23. Fișa clientului (CRM)', static function () {
    $a = new Client();
    $a->login();
    $ana = (int)val("SELECT id FROM customers WHERE email = 'ana@raport.test'");
    $page = $a->get('/control/clienti/' . $ana);
    T::ok($ana > 0 && $page['code'] === 200 && str_contains($page['body'], 'Ana Raport') && substr_count($page['body'], '/control/comenzi/') >= 2 && str_contains($page['body'], 'Ce comandă cel mai des') && str_contains($page['body'], '2 × Southern Combo'),
        'Fișa clientului arată cifrele, comenzile și preparatele comandate cel mai des');
    T::ok(str_contains($page['body'], '403,75') && str_contains($page['body'], '201,88'), 'Totalul comandat (403,75 lei) și valoarea medie (201,88 lei) sunt calculate din comenzile reale');
    $a->adminPost('/control/clienti/' . $ana . '/nota', ['notes' => 'Preferă <b>ridicarea</b> după ora 18.'], '/control/clienti/' . $ana);
    $page = $a->get('/control/clienti/' . $ana);
    T::ok(val('SELECT notes FROM customers WHERE id = ?', [$ana]) === 'Preferă <b>ridicarea</b> după ora 18.' && str_contains($page['body'], 'Preferă &lt;b&gt;ridicarea&lt;/b&gt;') && !str_contains($page['body'], '<b>ridicarea</b>'),
        'Nota internă este salvată și afișată escapat');
    q('UPDATE customers SET marketing_opt_in = 1, marketing_opt_in_at = NOW() WHERE id = ?', [$ana]);
    T::ok(str_contains($a->get('/control/clienti/' . $ana)['body'], 'Retrage acordul de marketing'), 'Acordul de marketing este vizibil în fișă');
    $a->adminPost('/control/clienti/' . $ana . '/marketing', [], '/control/clienti/' . $ana);
    T::ok((int)val('SELECT marketing_opt_in FROM customers WHERE id = ?', [$ana]) === 0 && (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'customer.marketing_withdrawn'") >= 1, 'Administratorul poate retrage acordul la cererea clientului (trecut în jurnalul de audit); nu îl poate acorda în locul lui');
    T::ok(!str_contains($a->get('/control/clienti/' . $ana)['body'], 'name="marketing_opt_in"'), 'Nu există niciun câmp prin care administratorul să bifeze acordul de marketing');

    // segmente
    q("UPDATE customers SET orders_count = 4 WHERE email = 'ana@raport.test'");
    q("UPDATE customers SET orders_count = 1, last_order_at = ? WHERE email = 'dan@raport.test'", [date('Y-m-d H:i:s', time() - 200 * 86400)]);
    $fid = $a->get('/control/clienti?segment=fideli')['body'];
    $ina = $a->get('/control/clienti?segment=inactivi')['body'];
    T::ok(str_contains($fid, 'ana@raport.test') && !str_contains($fid, 'dan@raport.test') && str_contains($ina, 'dan@raport.test') && !str_contains($ina, 'ana@raport.test'), 'Segmentele „fideli” și „inactivi” filtrează lista clienților');
    T::ok($a->get('/control/clienti?segment=%27%20OR%201%3D1')['code'] === 200, 'Un segment necunoscut este ignorat');
    $csv = $a->get('/control/clienti/export?segment=fideli');
    T::ok(str_contains($csv['body'], 'ana@raport.test') && !str_contains($csv['body'], 'dan@raport.test'), 'Exportul CSV respectă segmentul ales');
    T::ok(str_contains($a->get('/control/clienti/999999')['location'] ?? '', '/control/clienti') || $a->get('/control/clienti/999999')['code'] !== 200, 'Un client inexistent nu produce o pagină goală sau o eroare');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::eq($staff->get('/control/clienti/' . $ana)['code'], 403, 'Personalul nu are acces la fișele clienților');
});

$section('24. Emailuri automate: reamintire, cerere de recenzie, dezabonare', static function () use ($pid) {
    resetOrders();
    q("DELETE FROM email_log WHERE template IN ('order_reminder','order_review')");
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    $a = new Client();
    $a->login();
    $key = json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'cron.key'"));
    $cron = static fn(): string => (new Client())->get('/cron/' . $key)['body'];
    $count = static fn(string $tpl): int => (int)val('SELECT COUNT(*) FROM email_log WHERE template = ?', [$tpl]);
    $combo = $pid('southern-combo');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $old = date('Y-m-d H:i:s', time() - 3 * 3600);

    $o1 = place(prepare([[$combo, 1]], null), ['email' => 'r1@auto.test', 'name' => 'Radu Unu'])['order'];
    $o2 = place(prepare([[$combo, 1]], null), ['email' => 'r2@auto.test'])['order'];
    $o3 = place(prepare([[$combo, 1]], null), ['email' => 'r3@auto.test'])['order'];
    $o4 = place(prepare([[$combo, 1]], null), ['email' => 'r4@auto.test'])['order'];
    q('UPDATE orders SET pickup_day = ?, created_at = ? WHERE id IN (?, ?)', [$tomorrow, $old, $o1['id'], $o3['id']]);
    q('UPDATE orders SET pickup_day = ?, created_at = ? WHERE id = ?', [date('Y-m-d', strtotime('+2 days')), $old, $o2['id']]);
    q('UPDATE orders SET pickup_day = ? WHERE id = ?', [$tomorrow, $o4['id']]); // plasata chiar acum
    $a->adminPost('/control/comenzi/' . $o3['id'] . '/status', ['status' => 'cancelled'], '/control/comenzi/' . $o3['id']);

    setv('automation.reminder_enabled', false);
    setv('automation.review_enabled', false);
    $cron();
    T::eq($count('order_reminder') + $count('order_review'), 0, 'Emailurile automate sunt oprite implicit: cron-ul nu trimite nimic');

    $a->adminPost('/control/emailuri/automate', ['reminder_enabled' => '1', 'reminder_hour' => '0', 'review_enabled' => '0', 'review_delay_hours' => '24', 'review_url' => ''], '/control/emailuri');
    $out = $cron();
    T::ok($count('order_reminder') === 1 && (string)val('SELECT recipient FROM email_log WHERE template = ?', ['order_reminder']) === 'r1@auto.test' && str_contains($out, 'reminders_sent=1'),
        'Reamintirea pleacă doar pentru comanda activă cu ridicare mâine (nu pentru cea de poimâine, cea anulată sau cea plasată adineauri)', $out);
    $mail = lastMail('r1@auto.test', 'ne vedem mâine');
    T::ok($mail !== '' && str_contains($mail, $o1['number']) && str_contains($mail, 'Southern Combo') && str_contains($mail, '/comanda/' . $o1['token']), 'Emailul de reamintire conține numărul comenzii, produsele și linkul către comandă');
    $cron();
    $cron();
    T::eq($count('order_reminder'), 1, 'Reamintirea se trimite o singură dată per comandă, oricâte rulări cron ar urma');
    $a->adminPost('/control/emailuri/automate', ['reminder_enabled' => '1', 'reminder_hour' => '23', 'review_enabled' => '0', 'review_delay_hours' => '24', 'review_url' => ''], '/control/emailuri');
    q('UPDATE orders SET created_at = ? WHERE id = ?', [$old, $o4['id']]);
    $cron();
    T::eq($count('order_reminder'), (int)date('G') >= 23 ? 2 : 1, 'Reamintirile nu pleacă înainte de ora stabilită');

    // --- cererea de recenzie
    $a->adminPost('/control/emailuri/automate', ['reminder_enabled' => '0', 'reminder_hour' => '17', 'review_enabled' => '1', 'review_delay_hours' => '24', 'review_url' => ''], '/control/emailuri');
    T::ok(fresh('automation.review_enabled') !== true, 'Cererea de recenzie nu poate fi activată fără linkul către pagina de recenzii');
    $a->adminPost('/control/emailuri/automate', ['reminder_enabled' => '0', 'reminder_hour' => '17', 'review_enabled' => '1', 'review_delay_hours' => '24', 'review_url' => 'javascript:alert(1)'], '/control/emailuri');
    T::ok(fresh('automation.review_enabled') !== true, 'Un link de recenzii care nu este https este refuzat');
    $a->adminPost('/control/emailuri/automate', ['reminder_enabled' => '0', 'reminder_hour' => '17', 'review_enabled' => '1', 'review_delay_hours' => '24', 'review_url' => 'https://g.page/r/exemplu/review'], '/control/emailuri');
    T::ok(fresh('automation.review_enabled') === true, 'Cu un link valid, cererea de recenzie poate fi activată');
    $done = date('Y-m-d H:i:s', time() - 26 * 3600);
    q("UPDATE orders SET status = 'completed', completed_at = ? WHERE id IN (?, ?)", [$done, $o1['id'], $o2['id']]);
    q("UPDATE orders SET status = 'completed', completed_at = ? WHERE id = ?", [date('Y-m-d H:i:s', time() - 3600), $o4['id']]);
    q("UPDATE customers SET marketing_opt_in = 1, marketing_opt_in_at = NOW() WHERE email IN ('r1@auto.test', 'r4@auto.test')");
    $out = $cron();
    T::ok($count('order_review') === 1 && (string)val('SELECT recipient FROM email_log WHERE template = ?', ['order_review']) === 'r1@auto.test' && str_contains($out, 'reviews_sent=1'),
        'Cererea de recenzie pleacă doar către clientul cu acord de marketing, după numărul de ore stabilit (nu către cel fără acord, nici pentru comanda abia finalizată)', $out);
    $mail = lastMail('r1@auto.test', 'recenzie');
    $cid = (int)val("SELECT id FROM customers WHERE email = 'r1@auto.test'");
    preg_match('#/dezabonare/(\d+)-([a-f0-9]{32})#', $mail, $m);
    T::ok(str_contains($mail, 'https://g.page/r/exemplu/review') && isset($m[2]) && (int)$m[1] === $cid, 'Emailul de recenzie are linkul către recenzii și un link personal de dezabonare');
    $o5 = place(prepare([[$combo, 1]], null), ['email' => 'r1@auto.test', 'name' => 'Radu Unu'])['order'];
    q("UPDATE orders SET status = 'completed', completed_at = ? WHERE id = ?", [$done, $o5['id']]);
    $cron();
    T::eq($count('order_review'), 1, 'Același client nu primește a doua cerere de recenzie în 180 de zile');

    // --- dezabonare
    $link = '/dezabonare/' . $cid . '-' . ($m[2] ?? '');
    T::eq((new Client())->get('/dezabonare/' . $cid . '-' . str_repeat('a', 32))['code'], 404, 'Un link de dezabonare cu semnătură greșită nu funcționează');
    T::eq((new Client())->get('/dezabonare/' . ($cid + 1) . '-' . ($m[2] ?? ''))['code'], 404, 'Semnătura unui client nu poate fi folosită pentru alt client');
    $g = (new Client())->get($link);
    T::ok($g['code'] === 200 && str_contains($g['body'], 'Confirm dezabonarea') && !str_contains($g['body'], 'r1@auto.test') && (int)val('SELECT marketing_opt_in FROM customers WHERE id = ?', [$cid]) === 1,
        'Deschiderea linkului cere o confirmare, nu dezabonează singură și nu afișează adresa completă de email');
    T::eq((new Client())->post($link, [], ['Origin: https://evil.example'])['code'], 403, 'Dezabonarea trimisă de pe alt site → 403');
    (new Client())->post($link, []);
    T::ok((int)val('SELECT marketing_opt_in FROM customers WHERE id = ?', [$cid]) === 0 && str_contains((new Client())->get($link)['body'], 'Te-am dezabonat'), 'După confirmare, clientul este dezabonat');
    q('UPDATE orders SET review_sent_at = NULL WHERE customer_email = ?', ['r1@auto.test']);
    $cron();
    T::eq($count('order_review'), 1, 'Un client dezabonat nu mai primește cereri de recenzie');
    T::ok(str_contains($a->get('/control/emailuri')['body'], 'Emailuri automate') && str_contains($a->get('/control/emailuri')['body'], 'Reamintire: comanda se ridică mâine'), 'Setările și șabloanele emailurilor automate apar în Emailuri și notificări');
    setv('automation.reminder_enabled', false);
    setv('automation.review_enabled', false);
    resetOrders();
});
