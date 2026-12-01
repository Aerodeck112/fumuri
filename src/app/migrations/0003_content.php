<?php
/**
 * FUMURI v1.0.0 - sabloane de email si pagini informative (ciorne).
 * Paginile juridice sunt MODELE care trebuie verificate de administrator / consilier juridic
 * inainte de lansare (needs_review = 1). Datele firmei se preiau din Setari prin coduri [[...]].
 */
declare(strict_types=1);

use Fumuri\Core\Db;

return static function (Db $db): void {
    $now = now();

    // ------------------------------------------------------ Sabloane email
    $tpl = [
        'order_received' => [
            'Confirmare comandă (client)',
            'Comanda ta FUMURI {{order_number}} a fost înregistrată',
            '<h1>Mulțumim, {{customer_first_name}}!</h1>
<p>Am primit comanda ta <strong>{{order_number}}</strong>. O pregătim pentru:</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Plată:</strong> {{payment_info}}</p>
{{notes_block}}
<p><a class="btn" href="{{order_url}}">Vezi comanda</a></p>
<p>Ai nevoie să schimbi ceva? Sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
            'order_number, customer_name, customer_first_name, fulfillment_label, pickup_when, address_block, items_table, totals_table, payment_info, notes_block, order_url, business_phone',
        ],
        'order_paid' => [
            'Plată confirmată (client)',
            'Plata pentru comanda {{order_number}} a fost confirmată',
            '<h1>Plata a fost confirmată</h1>
<p>Am primit plata de <strong>{{paid_amount}}</strong> pentru comanda <strong>{{order_number}}</strong>.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Plată:</strong> {{payment_info}}</p>
<p><a class="btn" href="{{order_url}}">Vezi comanda</a></p>',
            'order_number, paid_amount, fulfillment_label, pickup_when, items_table, totals_table, payment_info, order_url',
        ],
        'order_ready' => [
            'Comandă gata de ridicare (client)',
            'Comanda ta FUMURI {{order_number}} este gata',
            '<h1>Comanda ta este gata</h1>
<p>{{customer_first_name}}, comanda <strong>{{order_number}}</strong> te așteaptă.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
<p><strong>Plată:</strong> {{payment_info}}</p>
<p>Ne găsești la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
            'order_number, customer_first_name, fulfillment_label, pickup_when, payment_info, business_phone',
        ],
        'order_cancelled' => [
            'Comandă anulată (client)',
            'Comanda FUMURI {{order_number}} a fost anulată',
            '<h1>Comanda a fost anulată</h1>
<p>Comanda <strong>{{order_number}}</strong> a fost anulată.</p>
{{cancel_reason_block}}
<p>Dacă ai plătit online, suma se returnează conform condițiilor de anulare și rambursare. Pentru întrebări, sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
            'order_number, cancel_reason_block, business_phone',
        ],
        'admin_new_order' => [
            'Comandă nouă (restaurant)',
            'Comandă nouă {{order_number}} – {{pickup_when_short}} – {{total}}',
            '<h1>Comandă nouă {{order_number}}</h1>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
<p><strong>Client:</strong> {{customer_name}}, <a href="tel:{{customer_phone_raw}}">{{customer_phone}}</a>, {{customer_email}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Plată:</strong> {{payment_info}}</p>
{{notes_block}}
<p><a class="btn" href="{{admin_order_url}}">Deschide în Control Center</a></p>',
            'order_number, pickup_when, pickup_when_short, total, fulfillment_label, customer_name, customer_phone, customer_email, items_table, totals_table, payment_info, notes_block, admin_order_url',
        ],
        'contact_message' => [
            'Mesaj din formularul de contact (restaurant)',
            'Mesaj nou de pe site de la {{name}}',
            '<h1>Mesaj nou de pe site</h1>
<p><strong>{{name}}</strong> – {{email}} – {{phone}}</p>
<p class="box">{{message}}</p>',
            'name, email, phone, message',
        ],
    ];
    foreach ($tpl as $key => [$name, $subject, $body, $vars]) {
        $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)', [$key, $name, $subject, $body, $vars, $now]);
    }

    // ------------------------------------------------------------- Pagini
    $pages = [];
    $pages[] = ['termeni-si-conditii', 'Termeni și condiții', 'legal', '
<p>Acest site este operat de <strong>[[firma]]</strong>, CUI [[cui]], nr. Registrul Comerțului [[reg_com]], cu sediul în [[sediu]] (denumit în continuare „FUMURI”). Contact: [[telefon]], [[email]].</p>
<h2>1. Ce reglementează acest document</h2>
<p>Termenii de mai jos se aplică tuturor comenzilor și precomenzilor plasate prin [[site]]. Prin plasarea unei comenzi confirmi că ai citit și accepți acești termeni.</p>
<h2>2. Produse și prețuri</h2>
<p>Prețurile sunt exprimate în lei și includ TVA. Gramajele sunt cele afișate la fiecare produs. Fotografiile au caracter de prezentare; aspectul preparatelor poate varia ușor.</p>
<h2>3. Plasarea comenzii</h2>
<p>Comanda se plasează online, fără a fi necesar un cont. Contractul se consideră încheiat în momentul în care primești pe email confirmarea comenzii. Ne rezervăm dreptul de a refuza sau anula comenzi care nu pot fi onorate (de exemplu din lipsă de capacitate), caz în care te contactăm și returnăm integral sumele plătite.</p>
<h2>4. Precomenzi și intervale de ridicare</h2>
<p>Pentru precomenzi alegi ziua și intervalul orar. Numărul de comenzi pe fiecare interval este limitat. Te rugăm să respecți intervalul ales.</p>
<h2>5. Plată</h2>
<p>Metodele de plată disponibile sunt afișate la finalizarea comenzii. Plățile cu cardul sunt procesate securizat de procesatorul de plăți; FUMURI nu stochează datele cardului.</p>
<h2>6. Anulare și rambursare</h2>
<p>Condițiile sunt detaliate în pagina <a href="[[url:anulare-si-rambursare]]">Anulare și rambursare</a>.</p>
<h2>7. Alergeni</h2>
<p>Preparatele pot conține sau pot avea urme de alergeni. Detalii în pagina <a href="[[url:alergeni]]">Alergeni</a>.</p>
<h2>8. Reclamații și soluționarea litigiilor</h2>
<p>Ne poți scrie la [[email]] sau suna la [[telefon]]. Consumatorii se pot adresa Autorității Naționale pentru Protecția Consumatorilor (<a href="https://anpc.ro" rel="noopener">anpc.ro</a>), inclusiv pentru soluționarea alternativă a litigiilor (SAL).</p>
<h2>9. Legea aplicabilă</h2>
<p>Acești termeni sunt guvernați de legea română.</p>'];
    $pages[] = ['politica-de-confidentialitate', 'Politica de confidențialitate', 'legal', '
<p>Operatorul datelor este <strong>[[firma]]</strong>, CUI [[cui]], cu sediul în [[sediu]]. Contact pentru protecția datelor: [[email]].</p>
<h2>Ce date colectăm</h2>
<ul>
<li><strong>Pentru comenzi:</strong> nume, telefon, adresă de email și, doar pentru livrare, adresa de livrare. Fără aceste date nu putem onora comanda.</li>
<li><strong>Pentru plată online:</strong> plata este procesată de procesatorul de plăți; noi primim doar confirmarea plății, nu datele cardului.</li>
<li><strong>Date tehnice:</strong> adresa IP și date de sesiune, pentru securitate și prevenirea abuzurilor.</li>
<li><strong>Cookie-uri de analiză și marketing:</strong> numai dacă îți dai acordul. Detalii în <a href="[[url:politica-de-cookies]]">Politica de cookies</a>.</li>
</ul>
<h2>De ce le folosim și pe ce temei</h2>
<p>Executarea contractului (preluarea și onorarea comenzii), obligații legale (evidențe contabile), interes legitim (securitatea site-ului) și consimțământ (comunicări comerciale, cookie-uri neesențiale).</p>
<h2>Cât timp le păstrăm</h2>
<p>Datele comenzilor se păstrează pe durata prevăzută de legislația fiscală și contabilă. Datele folosite pe bază de consimțământ se păstrează până la retragerea acestuia.</p>
<h2>Cui le transmitem</h2>
<p>Furnizorului de găzduire, procesatorului de plăți și furnizorului de email, strict pentru funcționarea serviciului. Nu vindem datele tale.</p>
<h2>Drepturile tale</h2>
<p>Ai dreptul de acces, rectificare, ștergere, restricționare, portabilitate și opoziție, precum și dreptul de a depune o plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (<a href="https://www.dataprotection.ro" rel="noopener">dataprotection.ro</a>). Pentru orice solicitare scrie-ne la [[email]].</p>'];
    $pages[] = ['politica-de-cookies', 'Politica de cookies', 'legal', '
<p>Site-ul [[site]] folosește cookie-uri strict necesare și, numai cu acordul tău, cookie-uri de analiză și marketing.</p>
<h2>Cookie-uri strict necesare</h2>
<ul>
<li><strong>fumuri_sid</strong> – sesiunea ta (coșul de cumpărături și securitatea formularelor). Se șterge la închiderea browserului.</li>
<li><strong>fumuri_consent</strong> – reține opțiunile tale privind cookie-urile (12 luni).</li>
</ul>
<h2>Cookie-uri de analiză și marketing (opționale)</h2>
<p>Dacă îți dai acordul, putem folosi Google Analytics, Google Ads și Meta Pixel pentru a înțelege cum este folosit site-ul și pentru a măsura campaniile. Fără acord, aceste servicii nu plasează cookie-uri.</p>
<h2>Cum îți schimbi opțiunile</h2>
<p>Poți modifica oricând alegerea din linkul „Setări cookie-uri” aflat în subsolul paginii.</p>'];
    $pages[] = ['livrare-si-ridicare', 'Livrare și ridicare', 'info', '
<h2>Ridicare personală</h2>
<p>Ridici comanda de la restaurantul FUMURI din [[adresa]], în ziua și intervalul orar alese la finalizarea comenzii. Te rugăm să ai la tine numărul comenzii.</p>
<h2>Livrare</h2>
<p>Dacă livrarea este disponibilă, opțiunea apare la finalizarea comenzii, împreună cu zona acoperită și costul. În acest moment, disponibilitatea livrării este afișată în pagina de comandă.</p>
<h2>Întârzieri</h2>
<p>Dacă nu poți ajunge în intervalul ales, sună-ne la [[telefon]] ca să găsim o soluție.</p>'];
    $pages[] = ['anulare-si-rambursare', 'Anulare și rambursare', 'legal', '
<p>Preparatele sunt produse alimentare perisabile, pregătite la comandă. Potrivit legislației privind contractele la distanță, pentru astfel de produse nu se aplică dreptul de retragere de 14 zile.</p>
<h2>Anularea unei precomenzi</h2>
<p>Poți solicita anularea telefonic, la [[telefon]]. Termenul până la care anularea este gratuită și eventualele rețineri se stabilesc de restaurant: <strong>[de completat de administrator]</strong>.</p>
<h2>Rambursări</h2>
<p>Sumele plătite online se returnează prin aceeași metodă de plată. Durata de procesare depinde de banca emitentă a cardului.</p>
<h2>Probleme cu comanda</h2>
<p>Dacă ceva nu este în regulă cu produsele primite, anunță-ne în aceeași zi la [[telefon]] sau [[email]].</p>'];
    $pages[] = ['alergeni', 'Alergeni', 'info', '
<p>Preparatele FUMURI sunt gătite într-o bucătărie în care se folosesc: cereale care conțin gluten, ouă, lapte, muștar, țelină, soia, pește, crustacee, moluște, fructe cu coajă lemnoasă, arahide, susan și sulfiți. Nu putem exclude contaminarea încrucișată.</p>
<p>La fiecare produs sunt afișate ingredientele. Acolo unde restaurantul a confirmat lista de alergeni, aceasta apare în pagina produsului.</p>
<p>Dacă ai o alergie sau o intoleranță alimentară, sună-ne la [[telefon]] înainte de a comanda.</p>
[[allergen_list]]'];
    $pages[] = ['informatii-consumatori', 'Informații pentru consumatori', 'legal', '
<h2>Datele comerciantului</h2>
<p><strong>[[firma]]</strong><br>CUI: [[cui]]<br>Nr. Registrul Comerțului: [[reg_com]]<br>Sediu: [[sediu]]<br>Punct de lucru: [[adresa]]<br>Telefon: [[telefon]]<br>Email: [[email]]</p>
<h2>Protecția consumatorilor</h2>
<p>Autoritatea Națională pentru Protecția Consumatorilor: <a href="https://anpc.ro" rel="noopener">anpc.ro</a>. Pentru soluționarea alternativă a litigiilor (SAL): <a href="https://anpc.ro/ce-este-sal/" rel="noopener">anpc.ro/ce-este-sal</a>.</p>
<h2>Informații despre produsele alimentare</h2>
<p>Denumirea, cantitatea netă și ingredientele sunt afișate la fiecare produs. Informațiile despre alergeni se găsesc în pagina <a href="[[url:alergeni]]">Alergeni</a>. Valorile nutriționale se comunică la cerere: <strong>[de confirmat de administrator]</strong>.</p>'];
    foreach ($pages as $i => [$slug, $title, $kind, $body]) {
        $db->run(
            'INSERT IGNORE INTO pages (slug, title, body, kind, is_published, needs_review, show_in_footer, sort, created_at) VALUES (?,?,?,?,1,1,1,?,?)',
            [$slug, $title, trim($body), $kind, ($i + 1) * 10, $now]
        );
    }
};
