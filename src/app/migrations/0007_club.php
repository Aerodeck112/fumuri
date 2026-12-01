<?php
/**
 * FUMURI v1.4.0 - FUMURI Club (puncte, cashback in portofel, niveluri, recomandari, recompense, carduri cadou)
 * si setarile modulului de mentenanta. Clubul porneste dezactivat; valorile sunt configurabile din Control Center.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $has = static fn(string $t, string $c): bool => (bool)$db->val('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$t, $c]);
    if (!$has('loyalty_accounts', 'lifetime_points')) {
        $db->pdo->exec('ALTER TABLE loyalty_accounts ADD COLUMN lifetime_points INT NOT NULL DEFAULT 0 AFTER points,
            ADD COLUMN login_token_hash CHAR(64) NULL, ADD COLUMN login_token_expires DATETIME NULL, ADD COLUMN last_login_at DATETIME NULL');
    }
    if (!$has('orders', 'wallet_cents')) {
        $db->pdo->exec('ALTER TABLE orders ADD COLUMN wallet_cents INT UNSIGNED NOT NULL DEFAULT 0 AFTER paid_cents, ADD COLUMN club_account_id INT UNSIGNED NULL AFTER wallet_cents');
    }
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS loyalty_rewards (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        points_cost INT UNSIGNED NOT NULL,
        value_cents INT UNSIGNED NOT NULL,
        min_order_cents INT UNSIGNED NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS gift_cards (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(24) NOT NULL UNIQUE,
        amount_cents INT UNSIGNED NOT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'active',
        note VARCHAR(255) NULL,
        expires_at DATE NULL,
        redeemed_by INT UNSIGNED NULL,
        redeemed_at DATETIME NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach ([
        'club.enabled' => false,
        'club.points_per_leu' => 1,
        'club.tiers' => [['name' => 'Jar', 'min' => 0, 'cashback' => 0], ['name' => 'Flacără', 'min' => 1000, 'cashback' => 0], ['name' => 'Foc mare', 'min' => 3000, 'cashback' => 0]],
        'club.referrer_points' => 0,
        'club.referred_points' => 0,
        'club.welcome_points' => 0,
        'maintenance.title' => 'Aprindem focul. Revenim în câteva minute.',
        'maintenance.message' => 'Site-ul este în curs de actualizare.',
    ] as $k => $v) {
        Settings::setDefault($k, $v);
    }
    $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)', [
        'club_link', 'Link de intrare în FUMURI Club (client)', 'Linkul tău de intrare în FUMURI Club',
        '<h1>Salut, {{first_name}}!</h1><p>Apasă butonul de mai jos ca să intri în contul tău FUMURI Club. Linkul este valabil 30 de minute și poate fi folosit o singură dată.</p><p><a class="btn" href="{{login_url}}">Intră în FUMURI Club</a></p><p>Dacă nu ai cerut tu acest link, ignoră mesajul.</p>',
        'first_name, login_url', now(),
    ]);
    // Regulamentul clubului: model care trebuie verificat inainte de activare (needs_review = 1).
    $rules = <<<'HTML'
<p><strong>Model de regulament – trebuie verificat și adaptat înainte de activarea clubului.</strong></p>
<h2>1. Organizator</h2>
<p>FUMURI Club este programul de fidelitate al restaurantului FUMURI, organizat de <strong>[[firma]]</strong>, CUI [[cui]], nr. Registrul Comerțului [[reg_com]], cu sediul în [[sediu]]. Contact: [[telefon]], [[email]].</p>
<h2>2. Înscriere</h2>
<p>Se poate înscrie orice persoană de cel puțin 18 ani, cu numele și o adresă de email validă. Înscrierea este gratuită. Intrarea în cont se face cu un link trimis pe email, fără parolă. Un membru poate avea un singur cont.</p>
<h2>3. Puncte</h2>
<p>Punctele se acordă pentru comenzile plasate pe [[site]] cu adresa de email a contului, după ce comanda este finalizată (predată). Baza de calcul este valoarea comenzii, fără taxa de livrare și fără suma plătită din portofelul FUMURI Club. Numărul de puncte acordate pentru fiecare leu este afișat în pagina <a href="[[url:club]]">FUMURI Club</a>. Comenzile anulate nu aduc puncte.</p>
<h2>4. Niveluri și cashback</h2>
<p>Nivelul unui membru se stabilește în funcție de punctele câștigate din comenzi. Pragurile fiecărui nivel și procentul de cashback, acolo unde există, sunt afișate în pagina FUMURI Club. Cashback-ul se adaugă în portofelul membrului după finalizarea comenzii.</p>
<h2>5. Portofel</h2>
<p>Soldul din portofel poate fi folosit numai la plata comenzilor de pe [[site]], de către membrul autentificat. Soldul nu se poate retrage în numerar și nu se poate transfera altui cont. Dacă o comandă plătită din portofel este anulată, suma se întoarce în portofel.</p>
<h2>6. Recompense</h2>
<p>Punctele pot fi schimbate pe recompensele afișate în cont. La schimb, membrul primește un cod de cupon de unică folosință, cu valoarea, comanda minimă și termenul de valabilitate afișate. Punctele folosite nu se restituie.</p>
<h2>7. Carduri cadou</h2>
<p>Valoarea unui card cadou se încarcă în portofel cu codul de pe card, o singură dată. Cardurile au termenul de valabilitate comunicat la emitere.</p>
<h2>8. Recomandări</h2>
<p>Fiecare membru are un link de recomandare. Bonusurile pentru recomandare, dacă există, sunt afișate în pagina FUMURI Club și se acordă după prima comandă finalizată a persoanei recomandate. Bonusul de bun venit și cel de recomandare se acordă numai după ce membrul își confirmă adresa de email, intrând în cont cu linkul primit.</p>
<h2>9. Abuzuri</h2>
<p>Organizatorul poate corecta soldurile obținute din erori și poate suspenda conturile folosite abuziv (conturi multiple, comenzi fictive, recomandări către sine).</p>
<h2>10. Valabilitatea punctelor și modificarea programului</h2>
<p>Valabilitatea punctelor și a soldului din portofel: <strong>[de completat de administrator]</strong>. Organizatorul poate modifica sau închide programul, cu anunțarea membrilor pe email și pe site cu cel puțin <strong>[de completat de administrator]</strong> zile înainte.</p>
<h2>11. Date personale</h2>
<p>Pentru funcționarea contului prelucrăm numele, adresa de email, telefonul (dacă a fost furnizat la comandă) și istoricul de puncte. Detalii în <a href="[[url:politica-de-confidentialitate]]">Politica de confidențialitate</a>. Poți cere oricând închiderea contului și ștergerea datelor la [[email]].</p>
HTML;
    $db->run(
        'INSERT IGNORE INTO pages (slug, title, body, kind, is_published, needs_review, show_in_footer, sort, created_at) VALUES (?,?,?,?,1,1,0,?,?)',
        ['regulament-fumuri-club', 'Regulamentul FUMURI Club', $rules, 'legal', 80, now()]
    );
};
