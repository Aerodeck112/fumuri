<?php
/**
 * Genereaza documentatia derivata din cod:
 *   php tools/gen-docs.php db      -> docs/structura-baza-de-date.md + docs/schema.sql (din baza de date de dezvoltare)
 *   php tools/gen-docs.php tests   -> docs/raport-testare.md (din rezultatele ultimei rulari `php tests/run.php`)
 */
declare(strict_types=1);
$root = dirname(__DIR__);
$what = $argv[1] ?? '';

if ($what === 'db') {
    $dbn = $argv[2] ?? 'fumuri_dev';
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=$dbn;charset=utf8mb4", 'fumuri', 'devpass', [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $about = [
        'settings' => 'Setări cheie–valoare (JSON) editabile din Control Center: datele firmei, plăți, email, SEO, tracking. Secretele (chei Stripe, parola SMTP) sunt criptate.',
        'admins' => 'Utilizatorii Control Center: rol, parolă (hash), autentificare în doi pași (secret TOTP criptat, coduri de recuperare hash-uite).',
        'audit_log' => 'Jurnal de audit: cine, ce acțiune, asupra cărei entități, de la ce IP.',
        'rate_limits' => 'Contoare pentru limitarea de rată (autentificare, comenzi, cupoane, formular de contact).',
        'ui_translations' => 'Suprascrieri ale textelor de interfață, pe limbă (administrabile din Traduceri).',
        'content_translations' => 'Traduceri HU/EN pentru conținut (produse, categorii, campanii, pagini, opțiuni).',
        'media' => 'Biblioteca de fotografii (cale, dimensiuni, text alternativ). Variantele WebP stau pe disc lângă original.',
        'categories' => 'Categorii de meniu. `kind` = food / bar; `is_orderable` = se poate comanda online.',
        'allergens' => 'Cei 14 alergeni din Regulamentul (UE) 1169/2011.',
        'products' => 'Produse: preț în bani (`price_cents`), unitate de vânzare (bucată, platou, porție, kg, set), gramaj, stoc opțional, unități de capacitate, steaguri de publicare și de verificare.',
        'product_allergens' => 'Legătura produs–alergen (afișată doar dacă `products.allergens_confirmed = 1`).',
        'option_groups' => 'Grupuri de opțiuni suplimentare (alegere unică sau multiplă).',
        'options' => 'Opțiunile unui grup, cu diferență de preț.',
        'product_option_groups' => 'Ce grupuri de opțiuni are fiecare produs.',
        'campaigns' => 'Campanii sezoniere (Crăciun, Revelion…): perioadă de vizibilitate, termen-limită de precomandă, zile de ridicare, texte de landing page, FAQ, SEO.',
        'campaign_products' => 'Produsele unei campanii, cu stoc limită opțional și contorul vândut (`stock_sold`).',
        'slot_templates' => 'Programul săptămânal al intervalelor de ridicare/livrare (șablon).',
        'order_days' => 'Zile: blocare manuală, capacitate de producție pe zi și unități rezervate.',
        'slots' => 'Intervale concrete pe zile, cu capacitate și contoare de rezervare (blocate cu `SELECT … FOR UPDATE` la comandă).',
        'customers' => 'Clienți (fără cont): email, nume, telefon, acord de marketing, statistici.',
        'coupons' => 'Cupoane: procent sau sumă fixă, valabilitate, limite de utilizare, excluderi, regulă de cumul.',
        'promotions' => 'Promoții automate (ex. reducerea pentru ridicare personală).',
        'orders' => 'Comenzi și precomenzi: status, plată, interval, client, totaluri, rezervare temporară (`hold_expires_at`), referințe Stripe.',
        'order_items' => 'Liniile comenzii (instantaneu al numelui, prețului și opțiunilor la momentul comenzii).',
        'order_history' => 'Istoricul statusurilor și al evenimentelor unei comenzi.',
        'payments' => 'Încasări și rambursări. Cheia unică (provider, provider_ref, kind) garantează procesarea o singură dată.',
        'webhook_events' => 'Evenimente webhook primite (idempotență).',
        'coupon_redemptions' => 'Utilizările cupoanelor, pe comandă și pe client.',
        'pages' => 'Pagini de conținut (termeni, confidențialitate, cookies…). `needs_review` = model care trebuie verificat.',
        'email_templates' => 'Șabloanele emailurilor tranzacționale (editabile).',
        'email_log' => 'Jurnalul emailurilor trimise.',
        'backups' => 'Evidența arhivelor de backup din storage/backups.',
        'update_log' => 'Jurnalul actualizărilor aplicate.',
        'migrations' => 'Migrațiile de schemă aplicate.',
        'catering_requests' => 'Cereri de catering (v1.2.0): eveniment, produse și cantități cerute (instantaneu JSON), estimare, ofertă finală, stare.',
        'reservations' => 'Rezervări de mese și cereri de evenimente (v1.1.0): zi, oră, persoane, status, date de contact.',
        'loyalty_accounts' => 'Conturile FUMURI Club (v1.4.0): puncte, puncte din comenzi (pentru nivel), portofel, nivel, cod de recomandare, token de intrare (doar hash).',
        'loyalty_transactions' => 'Mișcările din conturile FUMURI Club: puncte din comenzi, cashback, bonusuri, recompense, plăți și returnări din portofel, carduri cadou, ajustări.',
        'loyalty_rewards' => 'Recompensele FUMURI Club (v1.4.0): cost în puncte, valoarea cuponului, comanda minimă.',
        'gift_orders' => 'Cereri de cumpărare online a cardurilor cadou (v1.7.0): sumă, cumpărător, destinatar, mesaj, starea plății, cardul emis.',
        'email_campaigns' => 'Campanii de email către clienții cu acord de marketing (v1.7.0): subiect, text, segment, stare, contoare.',
        'email_campaign_recipients' => 'Destinatarii fiecărei campanii, fixați la pornire, cu starea trimiterii.',
        'gift_cards' => 'Carduri cadou (v1.4.0): cod unic, valoare, stare (active / redeemed / void), expirare, cine l-a folosit.',
    ];
    $md = "# Structura bazei de date FUMURI\n\nGenerat automat din baza de date (`php tools/gen-docs.php db`). Motor: InnoDB, set de caractere utf8mb4.\n\n"
        . "Convenții: sumele sunt în **bani** (1 leu = 100), cantitățile sunt `DECIMAL(9,3)` (permit vânzarea la kg), datele sunt în ora României.\n"
        . "Schema se creează și se actualizează exclusiv prin migrații versionate (`src/app/migrations/NNNN_nume.php`).\n\n";
    $tables = $pdo->query("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN);
    $md .= '## Tabele (' . count($tables) . ")\n\n| Tabel | Rol |\n|---|---|\n";
    foreach ($tables as $t) {
        $md .= "| [`$t`](#$t) | " . ($about[$t] ?? '') . " |\n";
    }
    $sql = "-- FUMURI - structura bazei de date (doar schema, fara date). Generat din migratii.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $t) {
        $md .= "\n## $t\n\n" . ($about[$t] ?? '') . "\n\n| Coloană | Tip | Null | Implicit | Cheie |\n|---|---|---|---|---|\n";
        foreach ($pdo->query("SHOW COLUMNS FROM `$t`") as $c) {
            $md .= '| `' . $c['Field'] . '` | ' . $c['Type'] . ' | ' . ($c['Null'] === 'YES' ? 'da' : 'nu') . ' | ' . ($c['Default'] === null ? '' : '`' . $c['Default'] . '`') . ' | ' . trim($c['Key'] . ' ' . $c['Extra']) . " |\n";
        }
        $fks = $pdo->query("SELECT column_name AS c, referenced_table_name AS rt, referenced_column_name AS rc FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = '$t' AND referenced_table_name IS NOT NULL")->fetchAll();
        if ($fks) {
            $md .= "\nChei străine: " . implode(', ', array_map(static fn($f) => "`{$f['c']}` → `{$f['rt']}.{$f['rc']}`", $fks)) . ".\n";
        }
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= preg_replace('/ AUTO_INCREMENT=\d+/', '', $create) . ";\n\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    file_put_contents("$root/docs/structura-baza-de-date.md", $md);
    file_put_contents("$root/docs/schema.sql", $sql);
    echo count($tables) . " tabele documentate.\n";
    exit(0);
}

if ($what === 'tests') {
    $file = $argv[2] ?? '/tmp/fumuri-test/results.json';
    $r = json_decode((string)@file_get_contents($file), true);
    if (!$r) {
        fwrite(STDERR, "Nu gasesc rezultatele. Ruleaza intai: php tests/run.php\n");
        exit(1);
    }
    $md = "# Raport de testare FUMURI v" . (string)(require "$root/src/app/version.php") . "\n\n"
        . 'Data rulării: ' . date('d.m.Y H:i', strtotime($r['date'])) . "  \n"
        . "Mediu: PHP {$r['php']}, {$r['db']}, server PHP local, procesator de plăți Stripe **simulat** (aceleași apeluri HTTP și aceeași semnătură de webhook ca în producție).  \n"
        . "Comandă: `php tests/run.php` (durată: {$r['seconds']} s)\n\n"
        . "## Rezultat\n\n**{$r['pass']} verificări reușite, {$r['fail']} eșuate.**\n\n"
        . "Testele rulează prin HTTP pe o copie izolată a aplicației, cu bază de date separată: aceleași rute, aceleași formulare și aceleași verificări de securitate ca pe site-ul real.\n\n"
        . "| Secțiune | Reușite | Eșuate |\n|---|---|---|\n";
    foreach ($r['sections'] as $name => $checks) {
        $ok = count(array_filter($checks, static fn($c) => $c[0]));
        $md .= "| $name | $ok | " . (count($checks) - $ok) . " |\n";
    }
    foreach ($r['sections'] as $name => $checks) {
        $md .= "\n## $name\n\n";
        foreach ($checks as [$ok, $what2]) {
            $md .= '- ' . ($ok ? '✅' : '❌') . ' ' . $what2 . "\n";
        }
    }
    $md .= "\n## Ce NU acoperă testele automate\n\n"
        . "- **Plăți reale Stripe**: fluxul a fost verificat cu un server Stripe simulat. Înainte de lansare trebuie făcută o plată de probă în modul TEST cu chei reale și una în modul LIVE (vezi checklist-ul de lansare).\n"
        . "- **Livrarea emailurilor** pe serverul de producție (SPF/DKIM, inbox vs. spam): se verifică din Control Center → Emailuri → „Trimite email de test”.\n"
        . "- **Serverul Apache/LiteSpeed real**: regulile `.htaccess` au fost reproduse în serverul de test; pe hosting se verifică accesul la `/storage/config.php` și `/app/` (trebuie să răspundă 403).\n"
        . "- **Dispozitive reale**: interfața a fost verificată în Chromium (desktop și emulare iPhone); recomandăm o trecere manuală pe un iPhone și un Android reale.\n"
        . "- **Încărcare mare** (sute de comenzi pe minut): testele de concurență folosesc 14–16 comenzi simultane.\n";
    file_put_contents("$root/docs/raport-testare.md", $md);
    echo "Raport scris: docs/raport-testare.md ({$r['pass']} / " . ($r['pass'] + $r['fail']) . ")\n";
    exit(0);
}
fwrite(STDERR, "Utilizare: php tools/gen-docs.php db|tests\n");
exit(1);
