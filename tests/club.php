<?php
/** Teste pentru FUMURI Club si modulul de mentenanta (v1.4.0). Inclus de tests/run.php. */
declare(strict_types=1);

/** Tokenul valabil din emailurile cu link de intrare in club (emailurile de test se salveaza pe disc). */
function clubToken(string $email): ?string
{
    $hash = (string)val('SELECT a.login_token_hash FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE c.email = ?', [$email]);
    foreach (glob(SITE . '/storage/logs/mail/*.html') ?: [] as $f) {
        $html = (string)file_get_contents($f);
        if (str_contains($html, 'To: ' . $email) && preg_match('#/club/intra/([A-Za-z0-9]{20,80})#', $html, $m) && hash_equals($hash, hash('sha256', $m[1]))) {
            return $m[1];
        }
    }
    return null;
}

/** Sterge limitele de rata, cu exceptia celei date (cheile sunt pastrate ca hash). */
function resetLimitsExcept(string $key): void
{
    q('DELETE FROM rate_limits WHERE `key` <> ?', [hash('sha256', $key)]);
}

/** Setare citita proaspat din baza de date (procesul de test are propria memorie temporara). */
function fresh(string $key, mixed $default = null): mixed
{
    \Fumuri\Core\Settings::flush();
    return \Fumuri\Core\Settings::get($key, $default);
}

/** Inscrie (daca e cazul) si autentifica un membru; intoarce clientul HTTP autentificat. */
function clubLogin(string $email, string $name = 'Membru Test', string $ref = ''): Client
{
    resetLimits();
    q('DELETE FROM email_log WHERE recipient = ?', [$email]);
    array_map('unlink', glob(SITE . '/storage/logs/mail/*.html') ?: []);
    $c = new Client();
    $c->post('/club/inscriere', ['name' => $name, 'email' => $email, 'ref' => $ref, 'terms' => '1']);
    $c->post('/club/intra/confirma', ['token' => (string)clubToken($email)]);
    return $c;
}

$section('18. FUMURI Club: puncte, niveluri, portofel, recompense, carduri cadou', static function () use ($pid) {
    resetOrders();
    q('DELETE FROM loyalty_accounts');
    q('DELETE FROM gift_cards');
    q('DELETE FROM loyalty_rewards');
    q("DELETE FROM coupons WHERE code LIKE 'CLUB-%'");
    setv('club.enabled', false);
    setv('pay.card.enabled', false);
    $combo = $pid('southern-combo'); // 175 lei; cu 5% la ridicare = 166,25 lei
    $acc = static fn(string $email): array => q('SELECT a.* FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE c.email = ?', [$email])[0] ?? [];
    $a = new Client();
    $a->login();

    // --- dezactivat implicit
    $c = new Client();
    $home = $c->get('/')['body'];
    T::ok($c->get('/club')['code'] === 404 && !str_contains($home, '/club"') && $c->get('/club/cont')['code'] === 404, 'Clubul este oprit implicit: fără pagină publică și fără link în meniu');
    $prep = prepare([[$combo, 1]], null);
    T::ok(!str_contains($prep['html'], 'club_join'), 'Cu clubul oprit, pagina de comandă nu oferă înscrierea');
    $o = place($prep, ['email' => 'fara.club@example.com'])['order'];
    $a->adminPost('/control/comenzi/' . $o['id'] . '/status', ['status' => 'completed'], '/control/comenzi/' . $o['id']);
    T::eq((int)val('SELECT COUNT(*) FROM loyalty_transactions'), 0, 'Cu clubul oprit nu se acordă puncte');

    // --- setari
    $set = ['enabled' => '1', 'points_per_leu' => '1', 'welcome' => '10', 'referrer' => '50', 'referred' => '20', 'valid_days' => '30',
        'tier_name' => ['Jar', 'Flacără', 'Foc mare'], 'tier_min' => ['0', '100', '300'], 'tier_cashback' => ['0', '5', '10']];
    $a->adminPost('/control/club/setari', ['tier_min' => ['0', '100', '100']] + $set, '/control/club/setari');
    T::ok(!fresh('club.enabled'), 'Două niveluri cu același prag → setările sunt refuzate');
    $a->adminPost('/control/club/setari', ['tier_cashback' => ['0', '5', '80']] + $set, '/control/club/setari');
    T::ok(!fresh('club.enabled'), 'Cashback peste 50% → refuzat');
    $a->adminPost('/control/club/setari', $set, '/control/club/setari');
    T::ok(fresh('club.enabled') === true, 'Clubul este activ după salvarea setărilor');
    $tiers = \Fumuri\Services\Club::tiers();
    T::ok( count($tiers) === 3 && $tiers[1]['min'] === 100 && $tiers[2]['cashback'] === 10.0, 'Administratorul activează clubul și stabilește punctele, nivelurile și bonusurile');
    $page = $c->get('/club');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'Flacără') && str_contains($page['body'], 'de la 300 puncte') && str_contains($page['body'], '10 puncte de bun venit') && str_contains($c->get('/')['body'], '/club"'),
        'Pagina /club afișează regulile reale din setări (niveluri, praguri, bonus de bun venit) și apare în meniu');
    T::ok(str_contains($c->get('/sitemap.xml')['body'], '/club</loc>') && $c->get('/regulament-fumuri-club')['code'] === 200, 'Clubul apare în sitemap, iar regulamentul are pagină proprie');
    T::ok(str_contains($a->get('/control/club/setari')['body'], 'Regulamentul clubului este un'), 'Control Center avertizează că regulamentul este un model de verificat');

    // --- inscriere
    $mail = 'maria.club@example.com';
    $n = static fn(): int => (int)val('SELECT COUNT(*) FROM loyalty_accounts');
    (new Client())->post('/club/inscriere', ['name' => 'Maria Pop', 'email' => $mail, 'terms' => '']);
    (new Client())->post('/club/inscriere', ['name' => 'Maria Pop', 'email' => 'gresit', 'terms' => '1']);
    (new Client())->post('/club/inscriere', ['name' => 'M', 'email' => $mail, 'terms' => '1']);
    (new Client())->post('/club/inscriere', ['name' => 'Maria Pop', 'email' => $mail, 'terms' => '1', 'website' => 'http://spam.example']);
    T::eq($n(), 0, 'Înscrieri invalide (fără acord, email greșit, nume prea scurt, robot) → refuzate');
    T::eq((new Client())->post('/club/inscriere', ['name' => 'Maria Pop', 'email' => $mail, 'terms' => '1'], ['Origin: https://evil.example'])['code'], 403, 'Înscriere trimisă de pe alt site → 403');
    resetLimits();
    $m = new Client();
    $r = $m->post('/club/inscriere', ['name' => 'Maria <b>Pop</b>', 'email' => $mail, 'terms' => '1']);
    $A = $acc($mail);
    T::ok($n() === 1 && (int)$A['points'] === 0 && $A['tier'] === 'Jar' && strlen((string)$A['referral_code']) === 8, 'Înscriere validă → cont creat (încă neconfirmat, fără bonus), cu cod de recomandare');
    T::eq((int)val("SELECT COUNT(*) FROM email_log WHERE template = 'club_link' AND recipient = ?", [$mail]), 1, 'Membrul primește pe email linkul de intrare');
    $sent = $m->get('/club')['body'];
    $u = new Client();
    $u->post('/club/intra', ['email' => 'necunoscut@example.com']);
    $unknown = $u->get('/club')['body'];
    T::ok(str_contains($sent, 'Verifică emailul') && str_contains($unknown, 'Verifică emailul') && (int)val("SELECT COUNT(*) FROM email_log WHERE recipient = 'necunoscut@example.com'") === 0,
        'Răspunsul este același pentru o adresă neînscrisă (nu se poate afla cine este membru), fără email trimis');
    (new Client())->post('/club/inscriere', ['name' => 'Altcineva', 'email' => $mail, 'terms' => '1']);
    T::ok($n() === 1 && (int)$acc($mail)['points'] === 0, 'A doua înscriere cu aceeași adresă nu dublează contul');

    // --- intrare prin link
    $token = (string)clubToken($mail);
    T::ok(strlen($token) >= 20 && !str_contains((string)val('SELECT login_token_hash FROM loyalty_accounts WHERE id = ?', [$A['id']]), $token), 'Tokenul de intrare este păstrat doar ca hash în baza de date');
    T::ok((new Client())->get('/club/cont')['location'] !== '' && !str_contains((new Client())->get('/club/cont')['body'], 'Maria'), 'Contul nu poate fi văzut fără autentificare');
    $scan = new Client();
    $g = $scan->get('/club/intra/' . $token);
    T::ok($g['code'] === 200 && str_contains($g['body'], 'Intră în cont') && $scan->get('/club/cont')['code'] !== 200, 'Deschiderea linkului (de exemplu de un scaner de email) nu consumă tokenul și nu autentifică');
    T::eq((new Client())->post('/club/intra/confirma', ['token' => $token], ['Origin: https://evil.example'])['code'], 403, 'Confirmarea intrării de pe alt site → 403');
    $m->post('/club/intra/confirma', ['token' => $token]);
    $cont = $m->get('/club/cont');
    T::ok($cont['code'] === 200 && str_contains($cont['body'], 'Salut, Maria') && str_contains($cont['body'], 'Maria &lt;b&gt;Pop') === false && !str_contains($cont['body'], '<b>Pop</b>'), 'După confirmare, membrul își vede contul (numele este escapat)');
    $A = $acc($mail);
    T::ok((int)$A['points'] === 10 && (int)$A['lifetime_points'] === 0 && $A['last_login_at'] !== null, 'Bonusul de bun venit (10 puncte) se acordă la confirmarea adresei de email și nu contează la nivel');
    $again = new Client();
    $again->post('/club/intra/confirma', ['token' => $token]);
    T::ok($again->get('/club/cont')['code'] !== 200, 'Linkul de intrare poate fi folosit o singură dată');
    $m2 = new Client();
    $m2->post('/club/intra', ['email' => $mail]);
    q('UPDATE loyalty_accounts SET login_token_expires = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 60), $A['id']]);
    $m2->post('/club/intra/confirma', ['token' => (string)clubToken($mail)]);
    T::ok($m2->get('/club/cont')['code'] !== 200, 'Un link expirat (peste 30 de minute) este refuzat');
    T::eq((int)$acc($mail)['points'], 10, 'Bonusul de bun venit nu se acordă a doua oară la intrările următoare');
    $nm = (int)val("SELECT COUNT(*) FROM email_log WHERE template = 'club_link' AND recipient = ?", [$mail]);
    for ($i = 0; $i < 12; $i++) {
        resetLimitsExcept('club:link:' . (int)$acc($mail)['id']);
        (new Client())->post('/club/intra', ['email' => $mail]);
    }
    T::ok((int)val("SELECT COUNT(*) FROM email_log WHERE template = 'club_link' AND recipient = ?", [$mail]) <= 8, 'Cel mult 8 linkuri pe oră pentru aceeași adresă, oricine le-ar cere (protecție împotriva inundării căsuței)');
    resetLimits();

    // --- puncte la finalizarea comenzii
    $status = static function (int $id, string $to) use ($a): void {
        $a->adminPost('/control/comenzi/' . $id . '/status', ['status' => $to], '/control/comenzi/' . $id);
    };
    $o1 = place(prepare([[$combo, 1]], null), ['email' => $mail])['order'];
    T::eq((int)val("SELECT COUNT(*) FROM loyalty_transactions WHERE kind = 'earn'"), 0, 'La plasarea comenzii nu se acordă încă puncte');
    T::ok(str_contains((new Client())->get('/comanda/' . $o1['token'])['body'], '166 puncte FUMURI Club'), 'Pagina comenzii anunță punctele pe care le va aduce (166)');
    $status((int)$o1['id'], 'completed');
    $A = $acc($mail);
    T::ok((int)$A['points'] === 176 && (int)$A['lifetime_points'] === 166 && $A['tier'] === 'Flacără' && (int)$A['wallet_cents'] === 0,
        'Comandă finalizată de 166,25 lei → 166 puncte; membrul urcă la „Flacără”; cashback 0% la nivelul de pornire', json_encode($A));
    \Fumuri\Services\Club::onOrderCompleted(q('SELECT * FROM orders WHERE id = ?', [$o1['id']])[0]);
    T::eq((int)$acc($mail)['points'], 176, 'Punctele unei comenzi nu se acordă de două ori (idempotent)');
    $oc = place(prepare([[$combo, 1]], null), ['email' => $mail])['order'];
    $status((int)$oc['id'], 'cancelled');
    T::eq((int)$acc($mail)['points'], 176, 'O comandă anulată nu aduce puncte');
    $o2 = place(prepare([[$combo, 1]], null), ['email' => $mail])['order'];
    $status((int)$o2['id'], 'completed');
    $A = $acc($mail);
    T::ok((int)$A['wallet_cents'] === 831 && (int)$A['points'] === 342 && $A['tier'] === 'Foc mare', 'A doua comandă, la nivelul „Flacără”: cashback 5% = 8,31 lei în portofel; 332 puncte din comenzi → „Foc mare”', json_encode($A));

    // --- portofel la plata
    $anon = prepare([[$combo, 1]], null);
    T::ok(!str_contains($anon['html'], 'name="use_wallet"') && str_contains($anon['html'], 'name="club_join"'), 'Un vizitator neautentificat nu vede portofelul; i se oferă înscrierea în club');
    $oa = place($anon, ['email' => $mail, 'use_wallet' => '1'])['order'];
    T::ok((int)$oa['wallet_cents'] === 0 && (int)$acc($mail)['wallet_cents'] === 831, 'Portofelul NU poate fi folosit doar cunoscând adresa de email a unui membru');
    $status((int)$oa['id'], 'cancelled');
    $prep = prepare([[$combo, 1]], null, $m);
    T::ok(str_contains($prep['html'], 'name="use_wallet"') && str_contains($prep['html'], '8,31') && !str_contains($prep['html'], 'name="club_join"'), 'Membrul autentificat vede soldul din portofel în pagina de comandă');
    $qv = $m->json('/api/checkout/quote', ['fulfillment' => 'pickup', 'payment_method' => 'pay_at_pickup', 'use_wallet' => true])['json'];
    T::ok(str_contains((string)($qv['totals_html'] ?? ''), 'Portofel FUMURI Club') && str_contains((string)$qv['submit_label'], '157,94'), 'Totalul se recalculează cu portofelul: 166,25 − 8,31 = 157,94 lei de plată');
    $ow = place($prep, ['email' => $mail, 'use_wallet' => '1'])['order'];
    T::ok((int)$ow['wallet_cents'] === 831 && (int)$ow['paid_cents'] === 831 && $ow['payment_status'] === 'deposit_paid' && (int)$ow['total_cents'] === 16625 && (int)$acc($mail)['wallet_cents'] === 0,
        'Comandă cu portofel: 8,31 lei scăzuți din portofel și înregistrați ca plată parțială; totalul comenzii rămâne 166,25 lei');
    T::eq((int)val("SELECT amount_cents FROM payments WHERE order_id = ? AND provider = 'wallet' AND kind = 'charge'", [$ow['id']]), 831, 'Plata din portofel apare în evidența plăților');
    $status((int)$ow['id'], 'cancelled');
    $ow2 = q('SELECT * FROM orders WHERE id = ?', [$ow['id']])[0];
    T::ok((int)$acc($mail)['wallet_cents'] === 831 && (int)$ow2['paid_cents'] === 0 && (int)$ow2['wallet_cents'] === 0 && $ow2['payment_status'] === 'unpaid', 'La anulare, suma se întoarce în portofel');
    \Fumuri\Core\App::db()->tx(static function ($db) use ($ow2): void {
        \Fumuri\Services\Club::refundWallet($db, $ow2);
    });
    T::eq((int)$acc($mail)['wallet_cents'], 831, 'Returnarea în portofel nu se poate face de două ori');

    // puncte: baza exclude suma platita din portofel
    $ow3 = place(prepare([[$combo, 1]], null, $m), ['email' => $mail, 'use_wallet' => '1'])['order'];
    $before = (int)$acc($mail)['points'];
    $status((int)$ow3['id'], 'completed');
    $A = $acc($mail);
    T::ok((int)$A['points'] - $before === 157 && (int)$A['wallet_cents'] === 1579, 'Punctele și cashback-ul se calculează fără suma plătită din portofel (157 puncte; 10% din 157,94 = 15,79 lei)', json_encode($A));

    // --- card + portofel
    \Fumuri\Core\Settings::setSecret('stripe.test_secret', 'sk_test_' . str_repeat('a', 30));
    \Fumuri\Core\Settings::setSecret('stripe.test_webhook_secret', WH_SECRET);
    setv('stripe.mode', 'test');
    setv('pay.card.enabled', true);
    \Fumuri\Core\Settings::flush();
    $pc = place(prepare([[$combo, 1]], null, $m), ['email' => $mail, 'use_wallet' => '1', 'payment_method' => 'card']);
    $oc = $pc['order'];
    T::ok($oc && $oc['status'] === 'pending_payment' && (int)$oc['due_now_cents'] === 16625 - 1579 && (int)$oc['wallet_cents'] === 1579 && str_contains($pc['location'], '127.0.0.1:8093/pay/'),
        'Card + portofel: la Stripe se trimite doar diferența (150,46 lei)', json_encode([$oc['status'] ?? null, $oc['due_now_cents'] ?? null, $pc['location']]));
    $sid = (string)val('SELECT stripe_session_id FROM orders WHERE id = ?', [$oc['id']]);
    $session = mock('/_test/pay/' . $sid);
    T::eq((int)($session['amount_total'] ?? 0), 15046, 'Suma sesiunii Stripe este exact diferența');
    webhook(sessionEvent($session));
    $oc = q('SELECT * FROM orders WHERE id = ?', [$oc['id']])[0];
    T::ok($oc['status'] === 'new' && $oc['payment_status'] === 'paid' && (int)$oc['paid_cents'] === 16625, 'După plata cu cardul, comanda este achitată integral (portofel + card)');
    // comanda cu card neplatita care expira → portofelul revine
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '', 'wallet' => '20', 'note' => 'Test'], '/control/club/membru/' . $A['id']);
    $oe = place(prepare([[$combo, 1]], null, $m), ['email' => $mail, 'use_wallet' => '1', 'payment_method' => 'card'])['order'];
    T::eq((int)$acc($mail)['wallet_cents'], 0, 'Pe durata plății cu cardul, suma din portofel este reținută');
    q('UPDATE orders SET hold_expires_at = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 3600), $oe['id']]);
    \Fumuri\Services\Orders::expireHolds(10);
    T::ok(val('SELECT status FROM orders WHERE id = ?', [$oe['id']]) === 'expired' && (int)$acc($mail)['wallet_cents'] === 2000, 'Dacă plata cu cardul nu se finalizează, comanda expiră și suma revine în portofel');
    // portofelul acopera toata comanda
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '', 'wallet' => '480', 'note' => 'Test acoperire'], '/control/club/membru/' . $A['id']);
    $pf = place(prepare([[$combo, 1]], null, $m), ['email' => $mail, 'use_wallet' => '1', 'payment_method' => 'card']);
    $of = $pf['order'];
    T::ok($of && $of['status'] === 'new' && $of['payment_status'] === 'paid' && (int)$of['due_now_cents'] === 0 && !str_contains($pf['location'], '8093') && (int)$acc($mail)['wallet_cents'] === 50000 - 16625,
        'Când portofelul acoperă toată comanda, nu se mai deschide plata cu cardul: comanda este direct achitată', json_encode([$of['status'] ?? null, $of['payment_status'] ?? null, $pf['location']]));
    setv('pay.card.enabled', false);

    // --- ajustari manuale
    $A = $acc($mail);
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '50', 'wallet' => '', 'note' => ''], '/control/club/membru/' . $A['id']);
    T::eq((int)$acc($mail)['points'], (int)$A['points'], 'Ajustarea manuală cere un motiv');
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '-999999', 'wallet' => '', 'note' => 'prea mult'], '/control/club/membru/' . $A['id']);
    T::eq((int)$acc($mail)['points'], (int)$A['points'], 'Soldul de puncte nu poate deveni negativ');
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '-42', 'wallet' => '-1,50', 'note' => 'Corecție test'], '/control/club/membru/' . $A['id']);
    $B = $acc($mail);
    T::ok((int)$B['points'] === (int)$A['points'] - 42 && (int)$B['wallet_cents'] === (int)$A['wallet_cents'] - 150 && (int)$B['lifetime_points'] === (int)$A['lifetime_points']
        && (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'club.adjust'") >= 1, 'Ajustarea manuală (−42 puncte, −1,50 lei) este aplicată, nu schimbă nivelul și apare în jurnalul de audit');

    // --- recompense
    $a->adminPost('/control/club/recompensa', ['id' => '0', 'name' => 'Cupon de 10 lei', 'points_cost' => '100', 'value' => '10', 'min_order' => '50', 'sort' => '1', 'is_active' => '1'], '/control/club/setari');
    $a->adminPost('/control/club/recompensa', ['id' => '0', 'name' => 'Cupon uriaș', 'points_cost' => '900000', 'value' => '500', 'min_order' => '', 'sort' => '2', 'is_active' => '1'], '/control/club/setari');
    $a->adminPost('/control/club/recompensa', ['id' => '0', 'name' => '', 'points_cost' => '0', 'value' => '0'], '/control/club/setari');
    $rw = q('SELECT * FROM loyalty_rewards ORDER BY id');
    T::ok(count($rw) === 2 && (int)$rw[0]['value_cents'] === 1000 && (int)$rw[0]['min_order_cents'] === 5000, 'Administratorul definește recompensele (cele incomplete sunt refuzate)');
    $cont = $m->get('/club/cont');
    $csrf = Client::csrf($cont['body']);
    T::ok(str_contains($cont['body'], 'Cupon de 10 lei') && str_contains($cont['body'], 'îți mai trebuie'), 'Membrul vede recompensele și câte puncte îi mai trebuie pentru cele scumpe');
    $pts = (int)$acc($mail)['points'];
    $m->post('/club/cont/recompensa', ['reward_id' => $rw[1]['id'], '_csrf' => $csrf]);
    T::eq((int)$acc($mail)['points'], $pts, 'Recompensă fără puncte suficiente → refuzată');
    T::ok(in_array($m->post('/club/cont/recompensa', ['reward_id' => $rw[0]['id']])['code'], [302, 303, 419], true) && (int)$acc($mail)['points'] === $pts, 'Schimbul de puncte fără token CSRF → refuzat');
    $m->post('/club/cont/recompensa', ['reward_id' => $rw[0]['id'], '_csrf' => $csrf]);
    $cp = q("SELECT * FROM coupons WHERE code LIKE 'CLUB-%' ORDER BY id DESC LIMIT 1")[0] ?? null;
    T::ok($cp && (int)$acc($mail)['points'] === $pts - 100 && $cp['type'] === 'fixed' && (int)$cp['value'] === 1000 && (int)$cp['usage_limit'] === 1 && (int)$cp['min_order_cents'] === 5000 && $cp['ends_at'] !== null,
        '100 de puncte → cupon de 10 lei de unică folosință, valabil 30 de zile');
    T::ok(str_contains($m->get('/club/cont')['body'], (string)$cp['code']), 'Codul cuponului apare în contul membrului');
    $cc = new Client();
    $cc->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => null]);
    $cr = $cc->json('/api/cart/coupon', ['code' => $cp['code']])['json'];
    $ocp = place(prepare([], null, $cc), ['email' => 'alt.client@example.com'])['order'];
    T::ok(!empty($cr['ok']) && $ocp && $ocp['coupon_code'] === $cp['code'] && (int)$ocp['discount_cents'] >= 1000,
        'Cuponul din recompensă funcționează în coș ca orice cupon', json_encode([$cr['error'] ?? null, $ocp['discount_cents'] ?? null]));
    $cc2 = new Client();
    $cc2->json('/api/cart/add', ['product_id' => $combo, 'qty' => 1, 'campaign_id' => null]);
    T::ok(empty($cc2->json('/api/cart/coupon', ['code' => $cp['code']])['json']['ok']), 'Cuponul din recompensă nu poate fi folosit a doua oară');

    // --- carduri cadou
    $a->adminPost('/control/club/carduri', ['count' => '0', 'amount' => '50'], '/control/club/carduri');
    $a->adminPost('/control/club/carduri', ['count' => '2', 'amount' => '0'], '/control/club/carduri');
    $a->adminPost('/control/club/carduri', ['count' => '2', 'amount' => '50', 'expires_at' => date('Y-m-d', strtotime('-1 day'))], '/control/club/carduri');
    T::eq((int)val('SELECT COUNT(*) FROM gift_cards'), 0, 'Carduri cadou cu date invalide (număr, valoare, expirare în trecut) → refuzate');
    $a->adminPost('/control/club/carduri', ['count' => '3', 'amount' => '50', 'expires_at' => '', 'note' => 'Test <i>cadou</i>'], '/control/club/carduri');
    $cards = q('SELECT * FROM gift_cards ORDER BY id');
    T::ok(count($cards) === 3 && (int)$cards[0]['amount_cents'] === 5000 && strlen($cards[0]['code']) === 15 && count(array_unique(array_column($cards, 'code'))) === 3, 'Se emit 3 carduri de 50 lei, cu coduri unice');
    $list = $a->get('/control/club/carduri')['body'];
    T::ok(str_contains($list, \Fumuri\Services\Club::formatGiftCode($cards[0]['code'])) && !str_contains($list, '<i>cadou</i>'), 'Cardurile apar în Control Center (nota este escapată)');
    T::ok((new Client())->post('/club/cont/card-cadou', ['code' => $cards[0]['code']])['code'] !== 200 && (int)val("SELECT COUNT(*) FROM gift_cards WHERE status = 'redeemed'") === 0, 'Un card cadou nu poate fi încărcat fără autentificare în club');
    $w = (int)$acc($mail)['wallet_cents'];
    resetLimits();
    $csrf = Client::csrf($m->get('/club/cont')['body']);
    $m->post('/club/cont/card-cadou', ['code' => 'FMR-0000-0000-0000', '_csrf' => $csrf]);
    T::eq((int)$acc($mail)['wallet_cents'], $w, 'Cod de card inexistent → refuzat');
    $m->post('/club/cont/card-cadou', ['code' => strtolower(\Fumuri\Services\Club::formatGiftCode($cards[0]['code'])), '_csrf' => $csrf]);
    T::ok((int)$acc($mail)['wallet_cents'] === $w + 5000 && val('SELECT status FROM gift_cards WHERE id = ?', [$cards[0]['id']]) === 'redeemed', 'Codul (scris cu litere mici și cratime) încarcă 50 lei în portofel');
    $m->post('/club/cont/card-cadou', ['code' => $cards[0]['code'], '_csrf' => $csrf]);
    T::eq((int)$acc($mail)['wallet_cents'], $w + 5000, 'Același card nu poate fi folosit a doua oară');
    $a->adminPost('/control/club/carduri/' . $cards[1]['id'] . '/anuleaza', [], '/control/club/carduri');
    $m->post('/club/cont/card-cadou', ['code' => $cards[1]['code'], '_csrf' => $csrf]);
    q('UPDATE gift_cards SET expires_at = ? WHERE id = ?', [date('Y-m-d', strtotime('-1 day')), $cards[2]['id']]);
    $m->post('/club/cont/card-cadou', ['code' => $cards[2]['code'], '_csrf' => $csrf]);
    T::eq((int)$acc($mail)['wallet_cents'], $w + 5000, 'Cardurile anulate sau expirate sunt refuzate');
    $a->adminPost('/control/club/carduri/' . $cards[0]['id'] . '/anuleaza', [], '/control/club/carduri');
    T::eq(val('SELECT status FROM gift_cards WHERE id = ?', [$cards[0]['id']]), 'redeemed', 'Un card deja folosit nu mai poate fi anulat');
    for ($i = 0; $i < 12; $i++) {
        $m->post('/club/cont/card-cadou', ['code' => 'FMR-AAAA-AAAA-AA' . sprintf('%02d', $i), '_csrf' => $csrf]);
    }
    T::ok(str_contains($m->get('/club/cont')['body'], 'Prea multe încercări'), 'Ghicirea codurilor de card este limitată (limită de încercări)');

    // --- recomandari
    $code = (string)$acc($mail)['referral_code'];
    $f = clubLogin('prieten@example.com', 'Prieten Recomandat', $code);
    $F = $acc('prieten@example.com');
    T::ok((int)$F['referred_by'] === (int)$acc($mail)['id'] && str_contains($f->get('/club/cont')['body'], 'Salut, Prieten'), 'Un prieten se înscrie cu codul de recomandare al Mariei');
    $self = clubLogin('singur@example.com', 'Singur Test', (string)$acc('prieten@example.com')['referral_code']);
    q('UPDATE loyalty_accounts SET referred_by = NULL WHERE id = ?', [$acc('singur@example.com')['id']]);
    \Fumuri\Services\Club::join('singur@example.com', 'Singur Test', null, (string)$acc('singur@example.com')['referral_code']);
    T::ok($acc('singur@example.com')['referred_by'] === null, 'Nimeni nu se poate recomanda pe sine');
    $mp = (int)$acc($mail)['points'];
    $of1 = place(prepare([[$combo, 1]], null), ['email' => 'prieten@example.com'])['order'];
    $status((int)$of1['id'], 'completed');
    T::ok((int)$acc('prieten@example.com')['points'] === 10 + 166 + 20 && (int)$acc($mail)['points'] === $mp + 50, 'Prima comandă finalizată a prietenului: el primește 20 de puncte bonus, Maria primește 50');
    $of2 = place(prepare([[$combo, 1]], null), ['email' => 'prieten@example.com'])['order'];
    $status((int)$of2['id'], 'completed');
    T::eq((int)$acc($mail)['points'], $mp + 50, 'Bonusul de recomandare se acordă o singură dată');

    // --- inscriere la finalizarea comenzii
    $oj = place(prepare([[$combo, 1]], null), ['email' => 'nou.la.comanda@example.com', 'club_join' => '1'])['order'];
    T::ok($oj && (int)($acc('nou.la.comanda@example.com')['points'] ?? -1) === 0, 'Bifa „Vreau să intru în FUMURI Club” de la comandă creează contul');
    $status((int)$oj['id'], 'completed');
    T::eq((int)$acc('nou.la.comanda@example.com')['points'], 166, 'Comanda la care s-a înscris îi aduce deja puncte');

    // --- recomandare pe o adresa neconfirmata (cineva inscrie adresa altcuiva cu propriul cod)
    $mp = (int)$acc($mail)['points'];
    resetLimits();
    (new Client())->post('/club/inscriere', ['name' => 'Victima Test', 'email' => 'victima@example.com', 'ref' => $code, 'terms' => '1']);
    $ov = place(prepare([[$combo, 1]], null), ['email' => 'victima@example.com'])['order'];
    $status((int)$ov['id'], 'completed');
    $V = $acc('victima@example.com');
    T::ok((int)$acc($mail)['points'] === $mp && (int)$V['points'] === 166, 'Un cont înscris de altcineva (adresă neconfirmată) nu aduce bonus de recomandare și nu primește bonus de bun venit');
    $vc = new Client();
    $vc->post('/club/intra/confirma', ['token' => (string)clubToken('victima@example.com')]);
    T::ok((int)$acc('victima@example.com')['points'] === 166 + 10 + 20 && (int)$acc($mail)['points'] === $mp + 50, 'Bonusurile se acordă abia când titularul adresei își confirmă contul din emailul primit');
    $vc2 = clubLogin('victima@example.com', 'Victima Test');
    T::ok((int)$acc('victima@example.com')['points'] === 196 && (int)$acc($mail)['points'] === $mp + 50, 'La intrările următoare bonusurile nu se mai acordă o dată');

    // --- calcule si cazuri-limita
    setv('club.points_per_leu', 0.29);
    \Fumuri\Core\Settings::flush();
    T::ok(\Fumuri\Services\Club::pointsFor(10000) === 29 && \Fumuri\Services\Club::cashbackFor(11000, 0.7) === 77 && \Fumuri\Services\Club::cashbackFor(16625, 5.0) === 831, 'Punctele și cashback-ul se calculează exact, fără erori de rotunjire (100 lei × 0,29 = 29; 110 lei × 0,7% = 0,77 lei)');
    setv('club.points_per_leu', 1);
    \Fumuri\Core\Settings::flush();
    // rambursare manuala inaintea anularii: portofelul nu se returneaza de doua ori
    $A = $acc($mail);
    $a->adminPost('/control/club/membru/' . $A['id'] . '/ajustare', ['points' => '', 'wallet' => '30', 'note' => 'Test rambursare'], '/control/club/membru/' . $A['id']);
    $mm = clubLogin($mail, 'Maria Pop');
    $wBefore = (int)$acc($mail)['wallet_cents'];
    $spent = min($wBefore, 16625);
    $orf = place(prepare([[$combo, 1]], null, $mm), ['email' => $mail, 'use_wallet' => '1'])['order'];
    $a->adminPost('/control/comenzi/' . $orf['id'] . '/rambursare', ['amount' => number_format($spent / 100, 2, ',', ''), 'note' => 'numerar'], '/control/comenzi/' . $orf['id']);
    $status((int)$orf['id'], 'cancelled');
    T::ok((int)$orf['wallet_cents'] === $spent && (int)$acc($mail)['wallet_cents'] === $wBefore - $spent, 'După o rambursare manuală a sumei, anularea comenzii nu mai returnează suma și în portofel (fără dublare)', json_encode([$wBefore, $spent, $acc($mail)['wallet_cents']]));
    // comenzi simultane pe acelasi sold: 6 sesiuni ale aceluiasi membru incearca in acelasi moment sa plateasca din portofel
    $A = $acc($mail);
    q('UPDATE loyalty_accounts SET wallet_cents = 10000 WHERE id = ?', [$A['id']]);
    $preps = [];
    for ($i = 0; $i < 6; $i++) {
        $preps[] = prepare([[$combo, 1]], null, clubLogin($mail, 'Maria Pop'));
    }
    $lastId = (int)val('SELECT COALESCE(MAX(id),0) FROM orders');
    $mh = curl_multi_init();
    $hs = [];
    foreach ($preps as $i => $prep) {
        $hs[$i] = $prep['client']->handle('POST', '/comanda', orderFields($prep, ['email' => $mail, 'use_wallet' => '1', 'slot_id' => $prep['slots'][$i % max(1, count($prep['slots']))]]));
        curl_multi_add_handle($mh, $hs[$i]);
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running && $st === CURLM_OK);
    $codes = [];
    foreach ($hs as $ch) {
        $codes[] = Client::parse($ch, (string)curl_multi_getcontent($ch))['code'];
        curl_multi_remove_handle($mh, $ch);
    }
    curl_multi_close($mh);
    $spentTotal = (int)val('SELECT COALESCE(SUM(wallet_cents),0) FROM orders WHERE id > ?', [$lastId]);
    $withWallet = (int)val('SELECT COUNT(*) FROM orders WHERE id > ? AND wallet_cents > 0', [$lastId]);
    $left = (int)$acc($mail)['wallet_cents'];
    T::ok(!in_array(500, $codes, true) && $spentTotal === 10000 && $withWallet === 1 && $left === 0, '6 comenzi simultane cu același sold de 100 lei → portofelul este cheltuit o singură dată (fără sold negativ, fără erori de server)', json_encode([$codes, $spentTotal, $withWallet, $left]));
    $pg = $preps[5]['client']->get('/comanda')['body'] . $preps[0]['client']->get('/comanda')['body'] . $preps[1]['client']->get('/comanda')['body'] . $preps[2]['client']->get('/comanda')['body'] . $preps[3]['client']->get('/comanda')['body'] . $preps[4]['client']->get('/comanda')['body'];
    T::ok(str_contains($pg, 'Nu ai suficiente puncte sau sold'), 'Clientul a cărui comandă nu a mai prins sold primește un mesaj clar și poate retrimite comanda');
    resetLimits();

    // puncte neacordate la finalizare (eroare temporara) → reluate de sarcina periodica
    setv('club.enabled_at', date('Y-m-d H:i:s', time() - 3600));
    \Fumuri\Core\Settings::flush();
    $om = place(prepare([[$combo, 1]], null), ['email' => $mail])['order'];
    q("UPDATE orders SET status = 'completed', completed_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $om['id']]);
    $pb = (int)$acc($mail)['points'];
    $r1 = \Fumuri\Services\Club::retryMissed();
    $r2 = \Fumuri\Services\Club::retryMissed();
    T::ok($r1 === 1 && $r2 === 0 && (int)$acc($mail)['points'] === $pb + 166, 'Punctele neacordate la finalizare sunt recuperate de sarcina periodică, o singură dată', json_encode([$r1, $r2]));
    $mk = new Client();
    $mk->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::ok(!in_array('club', \Fumuri\Core\Auth::PERMISSIONS['marketing'], true) && in_array('club', \Fumuri\Core\Auth::PERMISSIONS['manager'], true), 'Clubul (ajustări de sold, carduri cadou) este rezervat proprietarului și managerului');

    // --- administrare
    $idx = $a->get('/control/club');
    $mem = $a->get('/control/club/membru/' . $acc($mail)['id']);
    T::ok($idx['code'] === 200 && str_contains($idx['body'], 'maria.club@example.com') && $mem['code'] === 200 && str_contains($mem['body'], 'Cashback') && !str_contains($mem['body'], '<b>Pop</b>'), 'Membrii și istoricul lor apar în Control Center (date escapate)');
    $csv = $a->get('/control/club/export');
    T::ok($csv['code'] === 200 && str_contains($csv['body'], 'maria.club@example.com') && str_contains($csv['body'], 'Foc mare'), 'Exportul CSV al membrilor funcționează');
    $csv = $a->get('/control/club/carduri/export');
    T::ok($csv['code'] === 200 && str_contains($csv['body'], 'FMR-') && str_contains($csv['body'], 'folosit'), 'Exportul CSV al cardurilor cadou funcționează');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::ok($staff->get('/control/club')['code'] === 403 && $staff->get('/control/club/carduri/export')['code'] === 403, 'Personalul de restaurant nu are acces la FUMURI Club');
    $m->post('/club/iesire', ['_csrf' => Client::csrf($m->get('/club/cont')['body'])]);
    T::ok($m->get('/club/cont')['code'] !== 200, 'Ieșirea din cont funcționează');

    // --- stergerea datelor
    $cid = (int)val("SELECT id FROM customers WHERE email = 'prieten@example.com'");
    $a->adminPost('/control/clienti/' . $cid . '/sterge', [], '/control/clienti');
    T::ok(!$acc('prieten@example.com') && (int)val('SELECT COUNT(*) FROM loyalty_transactions WHERE account_id = ?', [$F['id']]) === 0, 'Ștergerea datelor unui client (GDPR) șterge și contul lui de club, cu istoricul');
    setv('club.enabled', false);
});

$section('19. Mentenanță: mod de mentenanță, verificări, unelte, jurnale', static function () use ($pid) {
    resetOrders();
    $a = new Client();
    $a->login();
    $page = $a->get('/control/mentenanta');
    T::ok($page['code'] === 200 && str_contains($page['body'], 'Verificări') && str_contains($page['body'], 'Unelte de întreținere') && str_contains($page['body'], 'Starea sistemului') && str_contains($page['body'], PHP_VERSION),
        'Pagina Mentenanță afișează verificările, uneltele și starea sistemului');
    $staff = new Client();
    $staff->login('staff@fumuri.test', 'Test-Staff-2026-Pass');
    T::ok($staff->get('/control/mentenanta')['code'] === 403 && $staff->get('/control/mentenanta/jurnal?f=php-' . date('Y-m') . '.log')['code'] === 403, 'Personalul nu are acces la Mentenanță și la jurnale');

    // --- mod de mentenanta
    $a->adminPost('/control/mentenanta/mod', ['action' => 'on', 'title' => 'Revenim la <script>alert(1)</script> ora 18', 'message' => "Pregătim ceva bun.\nMulțumim!"], '/control/mentenanta');
    $v = new Client();
    $r = $v->get('/');
    T::ok($r['code'] === 503 && str_contains($r['body'], 'Revenim la &lt;script&gt;') && !str_contains($r['body'], '<script>alert') && str_contains($r['body'], 'Pregătim ceva bun.'), 'Mentenanță activă: vizitatorii primesc 503 cu textele alese (escapate)');
    T::ok($v->get('/meniu')['code'] === 503 && $v->get('/api/cart')['code'] === 503 && $v->get('/control/login')['code'] === 200, 'Tot site-ul public este oprit; autentificarea în Control Center rămâne disponibilă');
    $prev = $a->get('/');
    T::ok($prev['code'] === 200 && str_contains($prev['body'], 'Mod de mentenanță activ'), 'Administratorul autentificat vede site-ul normal, cu un avertisment');
    T::ok(webhook(['id' => 'evt_x', 'type' => 'ping', 'data' => ['object' => []]], 'gresit')['code'] === 400, 'Webhook-urile de plată sunt procesate și în mentenanță (nu primesc 503)');
    $key = json_decode((string)val("SELECT `value` FROM settings WHERE `key` = 'cron.key'"));
    $cron = (new Client())->get('/cron/' . $key);
    T::ok($cron['code'] === 200 && str_contains($cron['body'], 'expired_holds=') && str_contains($cron['body'], 'ok'), 'Sarcina cron rulează și în mentenanță', $cron['body']);
    $a->adminPost('/control/mentenanta/mod', ['action' => 'save', 'title' => 'Titlu nou', 'message' => 'x'], '/control/mentenanta');
    T::ok(str_contains((new Client())->get('/')['body'], 'Titlu nou'), 'Textele pot fi schimbate cât timp mentenanța este activă');
    $a->adminPost('/control/mentenanta/mod', ['action' => 'off', 'title' => 'Aprindem focul. Revenim în câteva minute.', 'message' => 'Site-ul este în curs de actualizare.'], '/control/mentenanta');
    T::ok((new Client())->get('/')['code'] === 200 && !is_file(SITE . '/storage/maintenance.flag'), 'După dezactivare, site-ul este din nou public');
    T::ok((int)val("SELECT COUNT(*) FROM audit_log WHERE action IN ('maintenance.on','maintenance.off')") >= 2, 'Pornirea și oprirea mentenanței apar în jurnalul de audit');
    // blocarea automata din timpul unei actualizari / restaurari
    $inSite = static fn(string $code): string => trim(sh('cd ' . SITE . ' && php -r ' . escapeshellarg('define("FUMURI_ROOT", "' . SITE . '"); require "vendor/autoload.php"; \Fumuri\Core\App::boot(require "storage/config.php"); ' . $code)));
    $inSite('\Fumuri\Services\Backup::maintenance(true);');
    T::ok((new Client())->get('/cron/' . $key)['code'] === 503 && $a->get('/')['code'] === 503 && $a->get('/control/mentenanta')['code'] === 200,
        'În timpul unei actualizări sau restaurări, sarcina cron și previzualizarea sunt oprite (baza de date poate fi incompletă); Control Center rămâne accesibil');
    $inSite('\Fumuri\Services\Backup::maintenance(false);');
    T::ok(!is_file(SITE . '/storage/maintenance.flag') && (new Client())->get('/')['code'] === 200, 'La finalul actualizării, mentenanța automată se oprește singură');
    $a->adminPost('/control/mentenanta/mod', ['action' => 'on', 'title' => 'Închis pentru inventar', 'message' => ''], '/control/mentenanta');
    $inSite('\Fumuri\Services\Backup::maintenance(true); \Fumuri\Services\Backup::maintenance(false);');
    T::ok(is_file(SITE . '/storage/maintenance.flag') && str_contains((new Client())->get('/')['body'], 'Închis pentru inventar') && (new Client())->get('/cron/' . $key)['code'] === 200,
        'Mentenanța pornită manual de administrator rămâne activă după o actualizare sau restaurare');
    $a->adminPost('/control/mentenanta/mod', ['action' => 'off', 'title' => 'Aprindem focul. Revenim în câteva minute.', 'message' => 'Site-ul este în curs de actualizare.'], '/control/mentenanta');
    file_put_contents(SITE . '/storage/maintenance.flag', '{{{ fisier corupt');
    $r = (new Client())->get('/');
    T::ok($r['code'] === 503 && str_contains($r['body'], 'Aprindem focul'), 'Un fișier-semnal corupt nu strică pagina de mentenanță (se afișează textul implicit)');
    unlink(SITE . '/storage/maintenance.flag');

    // --- unelte
    $task = static fn(string $t) => $a->adminPost('/control/mentenanta/sarcina', ['task' => $t], '/control/mentenanta');
    $old = SITE . '/storage/sessions/sess_vechitest';
    file_put_contents($old, 'x');
    touch($old, time() - 86400 * 5);
    $oldLog = SITE . '/storage/logs/vechi-2020-01.log';
    file_put_contents($oldLog, "[2020-01-01 00:00:00] vechi\n");
    touch($oldLog, time() - 86400 * 400);
    $o = place(prepare([[$pid('southern-combo'), 1]], null), [])['order'];
    q("UPDATE orders SET status = 'pending_payment', payment_method = 'card', hold_expires_at = ? WHERE id = ?", [date('Y-m-d H:i:s', time() - 7200), $o['id']]);
    T::ok(str_contains($a->get('/control/mentenanta')['body'], 'comenzi cu plata expirată'), 'Verificările semnalează rezervările neplătite care nu au fost eliberate');
    $task('cleanup');
    T::ok(!is_file($old) && !is_file($oldLog) && val('SELECT status FROM orders WHERE id = ?', [$o['id']]) === 'expired', '„Curățenie periodică” șterge sesiunile și jurnalele vechi și eliberează rezervările expirate');
    $o = place(prepare([[$pid('southern-combo'), 1]], null), [])['order'];
    q('UPDATE slots SET reserved_orders = 7, reserved_units = 99 WHERE id = ?', [$o['slot_id']]);
    $task('recount');
    T::eq((int)val('SELECT reserved_orders FROM slots WHERE id = ?', [$o['slot_id']]), 1, '„Recalculează capacitatea” reface contoarele din comenzile reale');
    file_put_contents(SITE . '/storage/cache/test.tmp', 'x');
    $task('cache');
    T::ok(!is_file(SITE . '/storage/cache/test.tmp'), '„Golește memoria temporară” șterge fișierele temporare');
    $nb = (int)val('SELECT COUNT(*) FROM backups');
    $task('backup');
    $task('optimize');
    $task('images');
    T::ok((int)val('SELECT COUNT(*) FROM backups') === $nb + 1 && (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'maintenance.task'") >= 6, 'Backupul rapid, optimizarea tabelelor și regenerarea imaginilor rulează fără erori și sunt auditate');
    $na = (int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'maintenance.task'");
    $task('rm -rf');
    T::eq((int)val("SELECT COUNT(*) FROM audit_log WHERE action = 'maintenance.task'"), $na, 'O unealtă necunoscută este refuzată');

    // --- backup automat
    q("DELETE FROM backups WHERE kind = 'auto'");
    $a->adminPost('/control/mentenanta/mod', ['action' => 'auto', 'auto_backup' => 'daily', 'auto_backup_uploads' => '0', 'log_days' => '5'], '/control/mentenanta');
    T::ok(fresh('maintenance.auto_backup') === 'daily' && (int)fresh('maintenance.log_days') === 30, 'Întreținerea automată se salvează (păstrarea jurnalelor: minimum 30 de zile)');
    (new Client())->get('/cron/' . $key);
    (new Client())->get('/cron/' . $key);
    $expected = (int)date('G') >= 3 ? 1 : 0;
    T::eq((int)val("SELECT COUNT(*) FROM backups WHERE kind = 'auto'"), $expected, 'Backupul automat zilnic se face o singură dată pe zi (după ora 3:00)');
    $a->adminPost('/control/mentenanta/mod', ['action' => 'auto', 'auto_backup' => 'off', 'log_days' => '120'], '/control/mentenanta');

    // --- jurnale
    \Fumuri\Core\App::log('error', 'Linie de test pentru jurnal <b>x</b>', ['order' => 'FM-TEST']);
    $name = 'error-' . date('Y-m') . '.log';
    $logFile = SITE . '/storage/logs/' . $name;
    file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] Linie de test pentru jurnal <b>x</b> {\"order\":\"FM-TEST\"}\n[" . date('Y-m-d H:i:s') . "] Alta linie\n", FILE_APPEND);
    $log = $a->get('/control/mentenanta/jurnal?f=' . $name);
    T::ok($log['code'] === 200 && str_contains($log['body'], 'Linie de test pentru jurnal &lt;b&gt;x&lt;/b&gt;') && !str_contains($log['body'], 'jurnal <b>x</b>'), 'Jurnalele pot fi citite din Control Center (conținut escapat)');
    $log = $a->get('/control/mentenanta/jurnal?f=' . $name . '&q=FM-TEST');
    T::ok(str_contains($log['body'], 'FM-TEST') && !str_contains($log['body'], 'Alta linie'), 'Jurnalul poate fi filtrat după text');
    T::ok(str_contains($a->get('/control/mentenanta')['body'], 'erori înregistrate în ultimele 24 de ore'), 'Verificările semnalează erorile recente din jurnale');
    foreach (['../config.php', '..%2Fconfig.php', '/etc/passwd', 'mail/../../config.php', 'config.php'] as $bad) {
        $r = $a->get('/control/mentenanta/jurnal?f=' . $bad);
        $d = $a->get('/control/mentenanta/jurnal/descarca?f=' . $bad);
        if ($r['code'] === 200 || $d['code'] === 200 || str_contains($r['body'] . $d['body'], 'app_key')) {
            T::ok(false, 'Vizualizatorul de jurnale nu poate citi alte fișiere', $bad);
            return;
        }
    }
    T::ok(true, 'Vizualizatorul de jurnale nu poate citi alte fișiere (config.php, căi cu ../)');
    $dl = $a->get('/control/mentenanta/jurnal/descarca?f=' . $name);
    T::ok($dl['code'] === 200 && str_contains($dl['body'], 'FM-TEST'), 'Jurnalul poate fi descărcat');
    resetOrders();
});
