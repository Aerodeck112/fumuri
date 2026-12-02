<?php
/** Teste pentru cardurile cadou cumparate online si campaniile de email (v1.7.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('25. Carduri cadou cumpărate online', static function () {
    q('DELETE FROM gift_orders');
    q('DELETE FROM gift_cards');
    q("DELETE FROM email_log WHERE template LIKE 'gift_card%'");
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    resetLimits();
    setv('giftcards.online', false);
    setv('giftcards.amounts', []);
    setv('club.enabled', true);
    \Fumuri\Core\Settings::setSecret('stripe.test_secret', 'sk_test_' . str_repeat('a', 30));
    \Fumuri\Core\Settings::setSecret('stripe.test_webhook_secret', WH_SECRET);
    setv('stripe.mode', 'test');
    $a = new Client();
    $a->login();
    $c = new Client();
    T::ok($c->get('/card-cadou')['code'] === 404 && !str_contains($c->get('/')['body'], '/card-cadou'), 'Vânzarea online a cardurilor cadou este oprită implicit (fără pagină, fără link)');

    $save = static fn(array $f) => $a->adminPost('/control/club/carduri/online', $f + ['online' => '0', 'amounts' => '', 'months' => '12'], '/control/club/carduri');
    $save(['online' => '1', 'amounts' => '']);
    T::ok(fresh('giftcards.online') !== true, 'Vânzarea nu poate fi activată fără nicio valoare de card');
    $save(['online' => '1', 'amounts' => '5; 100']);
    T::ok(fresh('giftcards.online') !== true, 'O valoare sub 10 lei este refuzată');
    $save(['online' => '1', 'amounts' => '100; 200; 300', 'months' => '12']);
    T::ok(fresh('giftcards.online') === true && fresh('giftcards.amounts') === [10000, 20000, 30000] && (int)fresh('giftcards.valid_months') === 12, 'Administratorul stabilește valorile (100, 200, 300 lei) și valabilitatea (12 luni)');
    setv('club.enabled', false);
    T::eq((new Client())->get('/card-cadou')['code'], 404, 'Fără FUMURI Club activ, cardurile nu se vând (nu ar avea unde să fie folosite)');
    setv('club.enabled', true);
    $page = $c->get('/card-cadou');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'value="20000"') && str_contains($page['body'], '300') && str_contains($page['body'], '12 luni') && str_contains($c->get('/')['body'], '/card-cadou')
        && str_contains($c->get('/sitemap.xml')['body'], '/card-cadou</loc>'), 'Pagina /card-cadou afișează valorile și valabilitatea; apare în subsol și în sitemap');

    $base = ['amount' => '20000', 'buyer_name' => 'Ioana Cumpărător', 'buyer_email' => 'ioana@gift.test', 'recipient_name' => 'Mihai <b>Dar</b>', 'recipient_email' => 'mihai@gift.test', 'message' => "La mulți ani!\n<script>x</script>", 'terms' => '1'];
    $n = static fn(): int => (int)val('SELECT COUNT(*) FROM gift_orders');
    (new Client())->post('/card-cadou', ['amount' => '15000'] + $base);
    (new Client())->post('/card-cadou', ['amount' => '1'] + $base);
    (new Client())->post('/card-cadou', ['buyer_email' => 'gresit'] + $base);
    (new Client())->post('/card-cadou', ['recipient_email' => 'x@'] + $base);
    (new Client())->post('/card-cadou', ['terms' => ''] + $base);
    (new Client())->post('/card-cadou', ['website' => 'spam'] + $base);
    T::eq($n(), 0, 'Cereri invalide (valoare care nu este în listă, emailuri greșite, fără acord, robot) → refuzate');
    T::eq((new Client())->post('/card-cadou', $base, ['Origin: https://evil.example'])['code'], 403, 'Cerere trimisă de pe alt site → 403');
    resetLimits();
    $r = $c->post('/card-cadou', $base);
    $go = q('SELECT * FROM gift_orders ORDER BY id DESC LIMIT 1')[0] ?? null;
    T::ok($go && str_contains($r['location'], '127.0.0.1:8093/pay/') && $go['status'] === 'pending' && (int)$go['amount_cents'] === 20000 && (int)val('SELECT COUNT(*) FROM gift_cards') === 0,
        'Cererea validă trimite clientul la plata cu cardul; niciun card nu este emis înainte de plată');
    $view = $c->get('/card-cadou/' . $go['token']);
    T::ok($view['code'] === 200 && str_contains($view['body'], 'Așteptăm confirmarea plății') && !str_contains($view['body'], 'FMR-'), 'Pagina cardului arată „în așteptare”, fără cod, cât timp plata nu este confirmată');
    $sid = (string)$go['stripe_session_id'];
    $c->get('/card-cadou/' . $go['token'] . '?session_id=' . $sid);
    T::eq((int)val('SELECT COUNT(*) FROM gift_cards'), 0, 'Revenirea pe pagină fără plată reală NU emite cardul');
    $session = mock('/_test/pay/' . $sid);
    T::ok(webhook(sessionEvent($session), 'whsec_gresit')['code'] === 400 && (int)val('SELECT COUNT(*) FROM gift_cards') === 0, 'Webhook cu semnătură invalidă → niciun card');
    $ev = sessionEvent($session);
    webhook($ev);
    $go = q('SELECT * FROM gift_orders WHERE id = ?', [$go['id']])[0];
    $card = q('SELECT * FROM gift_cards WHERE id = ?', [(int)$go['gift_card_id']])[0] ?? null;
    T::ok($go['status'] === 'paid' && $card && $card['status'] === 'active' && (int)$card['amount_cents'] === 20000 && $card['expires_at'] === date('Y-m-d', strtotime('+12 months')) && strlen($card['code']) === 15,
        'După plata confirmată se emite un card activ de 200 lei, valabil 12 luni');
    webhook($ev);
    webhook(sessionEvent($session));
    T::eq((int)val('SELECT COUNT(*) FROM gift_cards'), 1, 'Aceeași plată confirmată de mai multe ori emite un singur card');
    $mails = array_column(q("SELECT template, recipient FROM email_log WHERE template LIKE 'gift_card%' ORDER BY id"), 'recipient', 'template');
    T::ok($mails === ['gift_card_buyer' => 'ioana@gift.test', 'gift_card_recipient' => 'mihai@gift.test'], 'Cumpărătorul și destinatarul primesc fiecare câte un email cu cardul', json_encode($mails));
    $code = \Fumuri\Services\Club::formatGiftCode($card['code']);
    $rm = lastMail('mihai@gift.test', $code);
    T::ok($rm !== '' && str_contains($rm, 'La mulți ani!') && !str_contains($rm, '<script>x</script>') && str_contains($rm, '/card-cadou/' . $go['token']), 'Emailul destinatarului conține codul, mesajul (escapat) și linkul către card');
    $view = (new Client())->get('/card-cadou/' . $go['token']);
    T::ok(str_contains($view['body'], $code) && str_contains($view['body'], 'Mihai &lt;b&gt;Dar&lt;/b&gt;') && !str_contains($view['body'], '<b>Dar</b>') && str_contains($view['body'], 'data-print') && str_contains($view['body'], 'noindex')
        && !str_contains($view['body'], 'googletagmanager'), 'Pagina cardului arată codul și mesajul (escapate), are buton de tipărire, nu este indexată și nu încarcă scripturi de măsurare');
    T::eq((new Client())->get('/card-cadou/' . str_repeat('a', 40))['code'], 404, 'Un link de card inexistent → 404');

    // folosirea cardului in FUMURI Club
    $m = clubLogin('mihai@gift.test', 'Mihai Dar');
    $csrf = Client::csrf($m->get('/club/cont')['body']);
    $m->post('/club/cont/card-cadou', ['code' => $code, '_csrf' => $csrf]);
    T::ok((int)val("SELECT a.wallet_cents FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE c.email = 'mihai@gift.test'") === 20000 && val('SELECT status FROM gift_cards WHERE id = ?', [$card['id']]) === 'redeemed',
        'Destinatarul încarcă cardul în portofelul FUMURI Club (200 lei)');

    // confirmare la intoarcerea de la plata, fara webhook
    resetLimits();
    $c2 = new Client();
    $c2->post('/card-cadou', ['amount' => '10000', 'recipient_email' => '', 'recipient_name' => '', 'message' => ''] + $base);
    $go2 = q('SELECT * FROM gift_orders ORDER BY id DESC LIMIT 1')[0];
    mock('/_test/pay/' . $go2['stripe_session_id']);
    $v2 = $c2->get('/card-cadou/' . $go2['token'] . '?session_id=' . $go2['stripe_session_id']);
    $c2->get('/card-cadou/' . $go2['token'] . '?session_id=' . $go2['stripe_session_id']);
    T::ok((int)val('SELECT COUNT(*) FROM gift_cards') === 2 && str_contains($v2['body'], 'FMR-') && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'gift_card_buyer'") === 2 && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'gift_card_recipient' AND id > (SELECT MAX(id) FROM email_log WHERE template = 'club_link')") === 0,
        'Dacă webhook-ul întârzie, plata este verificată la procesator la întoarcerea clientului; cardul se emite o singură dată', json_encode([val('SELECT COUNT(*) FROM gift_cards'), str_contains($v2['body'], 'FMR-'), val("SELECT COUNT(*) FROM email_log WHERE template = 'gift_card_recipient'"), val('SELECT status FROM gift_orders WHERE id = ?', [$go2['id']]), $go2['stripe_session_id']]));
    T::eq((new Client())->get('/card-cadou/' . $go2['token'] . '?session_id=cs_test_altceva')['code'], 200, 'Un session_id străin nu produce erori');

    // suma platita diferita de cea ceruta
    $c3 = new Client();
    $c3->post('/card-cadou', ['amount' => '30000'] + $base);
    $go3 = q('SELECT * FROM gift_orders ORDER BY id DESC LIMIT 1')[0];
    $s3 = mock('/_test/pay/' . $go3['stripe_session_id'] . '?amount=100');
    webhook(sessionEvent($s3));
    T::ok(val('SELECT status FROM gift_orders WHERE id = ?', [$go3['id']]) === 'pending' && (int)val('SELECT COUNT(*) FROM gift_cards') === 2, 'Dacă suma încasată diferă de valoarea cardului, cardul nu se emite');
    webhook(sessionEvent(['id' => $go3['stripe_session_id'], 'metadata' => ['gift_order_id' => (string)$go3['id']]], 'checkout.session.expired'));
    T::ok(val('SELECT status FROM gift_orders WHERE id = ?', [$go3['id']]) === 'expired' && str_contains((new Client())->get('/card-cadou/' . $go3['token'])['body'], 'Plata nu a fost finalizată'), 'O plată expirată este marcată ca atare, fără card');

    // rambursare din Stripe
    $go2 = q('SELECT * FROM gift_orders WHERE id = ?', [$go2['id']])[0];
    webhook(['id' => 'evt_test_' . bin2hex(random_bytes(8)), 'type' => 'charge.refunded', 'livemode' => false, 'data' => ['object' => ['payment_intent' => $go2['stripe_payment_intent'], 'amount_refunded' => 10000]]]);
    T::ok(val('SELECT status FROM gift_cards WHERE id = ?', [$go2['gift_card_id']]) === 'void' && val('SELECT status FROM gift_orders WHERE id = ?', [$go2['id']]) === 'refunded', 'La rambursarea plății, cardul nefolosit este anulat');
    $go = q('SELECT * FROM gift_orders WHERE id = ?', [$go['id']])[0];
    webhook(['id' => 'evt_test_' . bin2hex(random_bytes(8)), 'type' => 'charge.refunded', 'livemode' => false, 'data' => ['object' => ['payment_intent' => $go['stripe_payment_intent'], 'amount_refunded' => 20000]]]);
    T::ok(val('SELECT status FROM gift_cards WHERE id = ?', [$go['gift_card_id']]) === 'redeemed' && val('SELECT status FROM gift_orders WHERE id = ?', [$go['id']]) === 'refunded', 'Un card deja folosit rămâne folosit la rambursare (este semnalat în jurnal pentru corecție manuală)');

    $list = $a->get('/control/club/carduri');
    T::ok(str_contains($list['body'], 'Vânzare online') && str_contains($list['body'], 'ioana@gift.test') && str_contains($list['body'], 'online'), 'Cardurile vândute online apar în Control Center, cu cumpărătorul');
    setv('giftcards.online', false);
    setv('club.enabled', false);
});

$section('26. Campanii de email către clienți', static function () {
    q('DELETE FROM email_campaigns');
    q("DELETE FROM customers WHERE email LIKE '%@news.test'");
    q("DELETE FROM email_log WHERE template LIKE 'newsletter%'");
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    setv('newsletter.batch', 5);
    foreach ([['ana', 1, 4], ['bogdan', 1, 1], ['carmen', 0, 5], ['dan', 1, 0], ['ema', 1, 3], ['flavia', 1, 1], ['gabi', 1, 2], ['horia', 1, 1], ['irina', 1, 7]] as [$nm, $opt, $orders]) {
        q('INSERT INTO customers (email, name, marketing_opt_in, marketing_opt_in_at, orders_count, last_order_at, created_at) VALUES (?,?,?,?,?,?,NOW())',
            [$nm . '@news.test', ucfirst($nm) . ' Test', $opt, $opt ? date('Y-m-d H:i:s') : null, $orders, $orders ? date('Y-m-d H:i:s', time() - 86400) : null]);
    }
    q("UPDATE customers SET marketing_opt_in = 0 WHERE email NOT LIKE '%@news.test'");
    $a = new Client();
    $a->login();
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::ok($staff->get('/control/newsletter')['code'] === 403 && $staff->get('/control/newsletter/nou')['code'] === 403, 'Personalul nu are acces la campaniile de email');
    T::ok(\Fumuri\Services\Newsletter::countAudience('toti') === 8 && \Fumuri\Services\Newsletter::countAudience('fideli') === 3, 'Destinatarii: doar clienții cu acord (8 din 9); segmentul „fideli” îi numără doar pe cei cu acord și minimum 3 comenzi (3)');

    $save = static fn(array $f) => $a->adminPost('/control/newsletter/salveaza', $f + ['id' => '0', 'subject' => '', 'body' => '', 'segment' => 'toti'], '/control/newsletter/nou');
    $save(['subject' => 'Hi', 'body' => '<p>Un text suficient de lung pentru o campanie.</p>']);
    $save(['subject' => 'Subiect bun', 'body' => '<p>scurt</p>']);
    $save(['subject' => 'Subiect bun', 'body' => '<p>Un text suficient de lung pentru o campanie.</p>', 'segment' => 'inexistent']);
    T::eq((int)val('SELECT COUNT(*) FROM email_campaigns'), 0, 'Ciorne invalide (subiect prea scurt, text prea scurt, segment necunoscut) → refuzate');
    $save(['subject' => 'Noutăți <b>FUMURI</b>', 'body' => '<p>Salut, {{first_name}}! Avem ceva nou pe grătar.</p><script>alert(1)</script><p onclick="x()">Te așteptăm.</p>']);
    $cp = q('SELECT * FROM email_campaigns ORDER BY id DESC LIMIT 1')[0] ?? null;
    $id = (int)($cp['id'] ?? 0);
    T::ok($cp && $cp['status'] === 'draft' && !str_contains($cp['body'], '<script') && !str_contains($cp['body'], 'onclick') && str_contains($cp['body'], '{{first_name}}'), 'Ciorna este salvată; scripturile și atributele periculoase sunt eliminate din text');
    $list = $a->get('/control/newsletter');
    T::ok(str_contains($list['body'], 'Noutăți &lt;b&gt;FUMURI&lt;/b&gt;') && !str_contains($list['body'], 'Noutăți <b>FUMURI</b>'), 'Subiectul este afișat escapat în listă');

    $a->adminPost('/control/newsletter/' . $id . '/test', ['to' => 'proba@news.test'], '/control/newsletter/' . $id);
    T::ok((int)val("SELECT COUNT(*) FROM email_log WHERE template = 'newsletter_test' AND recipient = 'proba@news.test'") === 1 && val('SELECT status FROM email_campaigns WHERE id = ?', [$id]) === 'draft', 'Emailul de probă pleacă doar la adresa indicată; campania rămâne ciornă');
    $a->adminPost('/control/newsletter/' . $id . '/trimite', ['current' => 'parola-gresita'], '/control/newsletter/' . $id);
    T::eq(val('SELECT status FROM email_campaigns WHERE id = ?', [$id]), 'draft', 'Fără parola administratorului, trimiterea nu pornește');
    $a->adminPost('/control/newsletter/' . $id . '/trimite', ['current' => ADMIN_PASS], '/control/newsletter/' . $id);
    $cp = q('SELECT * FROM email_campaigns WHERE id = ?', [$id])[0];
    T::ok($cp['status'] === 'sending' && (int)$cp['total'] === 8 && (int)val("SELECT COUNT(*) FROM email_campaign_recipients WHERE campaign_id = ? AND email = 'carmen@news.test'", [$id]) === 0,
        'Trimiterea pornește către cei 8 clienți cu acord; clientul fără acord nu este în listă');
    $save(['id' => (string)$id, 'subject' => 'Alt subiect după pornire', 'body' => '<p>Un text suficient de lung pentru o campanie.</p>']);
    T::eq(val('SELECT subject FROM email_campaigns WHERE id = ?', [$id]), 'Noutăți <b>FUMURI</b>', 'O campanie pornită nu mai poate fi modificată');

    // un client se dezaboneaza inainte sa-i vina randul
    q("UPDATE customers SET marketing_opt_in = 0 WHERE email = 'irina@news.test'");
    $key = json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'cron.key'"));
    $cron = static fn(): string => (new Client())->get('/cron/' . $key)['body'];
    $out = $cron();
    $sent1 = (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'newsletter'");
    T::ok($sent1 === 5 && str_contains($out, 'newsletter_sent=5') && val('SELECT status FROM email_campaigns WHERE id = ?', [$id]) === 'sending', 'Prima rulare cron trimite un lot de 5 mesaje; campania rămâne „se trimite”', $out);
    $cron();
    $cron();
    $cp = q('SELECT * FROM email_campaigns WHERE id = ?', [$id])[0];
    $prog = \Fumuri\Services\Newsletter::progress($id);
    T::ok((int)val("SELECT COUNT(*) FROM email_log WHERE template = 'newsletter'") === 7 && $cp['status'] === 'sent' && (int)$cp['sent'] === 7 && $prog['skipped'] === 1 && $prog['pending'] === 0,
        'Următoarele rulări trimit restul: 7 mesaje în total, clientul dezabonat între timp este sărit, campania devine „trimisă”', json_encode([$cp['status'], $cp['sent'], $prog]));
    T::eq((int)val("SELECT COUNT(*) FROM (SELECT recipient FROM email_log WHERE template = 'newsletter' GROUP BY recipient HAVING COUNT(*) > 1) x"), 0, 'Niciun client nu primește același mesaj de două ori');
    $mail = lastMail('ana@news.test', 'Avem ceva nou');
    $anaId = (int)val("SELECT id FROM customers WHERE email = 'ana@news.test'");
    T::ok(str_contains($mail, 'Salut, Ana!') && str_contains($mail, '/dezabonare/' . $anaId . '-' . \Fumuri\Services\Automation::signature($anaId)) && !str_contains($mail, '<script'), 'Fiecare mesaj are prenumele clientului și linkul lui personal de dezabonare');
    T::ok(lastMail('carmen@news.test', 'Avem ceva nou') === '' && lastMail('irina@news.test', 'Avem ceva nou') === '', 'Clienții fără acord sau dezabonați nu primesc nimic');

    // oprirea unei campanii
    $save(['subject' => 'A doua campanie', 'body' => '<p>Un text suficient de lung pentru a doua campanie.</p>', 'segment' => 'fideli']);
    $id2 = (int)val('SELECT MAX(id) FROM email_campaigns');
    $a->adminPost('/control/newsletter/' . $id2 . '/trimite', ['current' => ADMIN_PASS], '/control/newsletter/' . $id2);
    T::eq((int)val('SELECT total FROM email_campaigns WHERE id = ?', [$id2]), 2, 'Campania pe segmentul „fideli” are doar destinatarii din segment care au (încă) acord');
    $a->adminPost('/control/newsletter/' . $id2 . '/opreste', [], '/control/newsletter/' . $id2);
    $before = (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'newsletter'");
    $cron();
    T::ok(val('SELECT status FROM email_campaigns WHERE id = ?', [$id2]) === 'cancelled' && (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'newsletter'") === $before, 'O campanie oprită nu mai trimite nimic');
    $a->adminPost('/control/newsletter/' . $id2 . '/sterge', [], '/control/newsletter/' . $id2);
    T::eq((int)val('SELECT COUNT(*) FROM email_campaigns WHERE id = ?', [$id2]), 1, 'Campaniile pornite nu pot fi șterse (rămân în evidență)');
    $a->adminPost('/control/newsletter/' . $id . '/copiaza', [], '/control/newsletter/' . $id);
    $copy = q('SELECT * FROM email_campaigns ORDER BY id DESC LIMIT 1')[0];
    T::ok($copy['status'] === 'draft' && str_contains($copy['subject'], '(copie)') && (int)$copy['sent'] === 0, 'O campanie trimisă poate fi copiată într-o ciornă nouă');
    $a->adminPost('/control/newsletter/' . $copy['id'] . '/sterge', [], '/control/newsletter/' . $copy['id']);
    T::eq((int)val('SELECT COUNT(*) FROM email_campaigns WHERE id = ?', [$copy['id']]), 0, 'Ciornele pot fi șterse');
    q("UPDATE customers SET marketing_opt_in = 0 WHERE email LIKE '%@news.test'");
    $save(['subject' => 'Fără destinatari', 'body' => '<p>Un text suficient de lung pentru o campanie fără nimeni.</p>']);
    $id3 = (int)val('SELECT MAX(id) FROM email_campaigns');
    $a->adminPost('/control/newsletter/' . $id3 . '/trimite', ['current' => ADMIN_PASS], '/control/newsletter/' . $id3);
    T::eq(val('SELECT status FROM email_campaigns WHERE id = ?', [$id3]), 'draft', 'O campanie fără niciun destinatar cu acord nu pornește');
    $cid = (int)val("SELECT id FROM customers WHERE email = 'ana@news.test'");
    $a->adminPost('/control/clienti/' . $cid . '/sterge', [], '/control/clienti');
    T::eq((int)val('SELECT COUNT(*) FROM email_campaign_recipients WHERE customer_id = ?', [$cid]), 0, 'Ștergerea datelor unui client îl scoate și din listele campaniilor trimise');
    q("DELETE FROM customers WHERE email LIKE '%@news.test'");
});
