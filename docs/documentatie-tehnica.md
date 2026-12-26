# FUMURI – documentație tehnică (v1.11.0)

Platforma oficială de comenzi și precomenzi a restaurantului FUMURI, Târgu Mureș. Dezvoltator: VITIM SRL.

## 1. Tehnologii

| Strat | Alegere | De ce |
|---|---|---|
| Server | PHP ≥ 8.3, fără framework | rulează pe orice hosting cPanel; suprafață mică de atac; fără procese permanente |
| Bază de date | MySQL 5.7+ / MariaDB 10.3+ (InnoDB), acces prin PDO cu prepared statements reale | tranzacții și blocare de rânduri pentru capacitate și stoc |
| Dependențe PHP | Composer: doar `phpmailer/phpmailer` | trimitere SMTP fiabilă; restul este cod propriu |
| Frontend | HTML semantic, CSS modern, JavaScript modular (ES modules) compilat cu esbuild | pe server ajung doar fișiere statice – **nu rulează Node.js pe hosting** |
| Animații | GSAP + ScrollTrigger (încărcate separat, după conținut), fum WebGL propriu (shader), scântei pe canvas | efecte fără biblioteci 3D grele; Three.js nu a fost necesar |
| Fonturi | Jost + Big Shoulders Display, găzduite local (woff2 variabil) | fără cereri către terți; diacritice românești și maghiare |
| Plăți | Stripe Checkout prin API HTTP (fără SDK) | datele cardului nu ating serverul nostru |

## 2. Structura proiectului

```
fumuri/
├── src/                      ← aplicația care ajunge pe server (conținutul arhivei de instalare)
│   ├── index.php             ← punct unic de intrare
│   ├── .htaccess             ← rute curate, directoare protejate, cache, compresie
│   ├── app/                  ← cod (inaccesibil din browser)
│   │   ├── bootstrap.php     ← configurație, erori, antete de securitate, limbă, rutare, middleware
│   │   ├── routes.php        ← toate rutele (publice + Control Center)
│   │   ├── Core/             ← App, Db, Router, Request, Response, View, Session, Csrf, Auth, Totp,
│   │   │                       Settings, RateLimiter, Audit, I18n, Mailer, Migrator
│   │   ├── Services/         ← logica comercială: Catalog, Campaigns, Cart, Pricing, Slots, Orders,
│   │   │                       Stripe, Notifications, Customers, Media, Seo, Backup, Updater, Setup,
│   │   │                       Reservations, Catering, Club, Maintenance
│   │   ├── Controllers/      ← controlere publice; Controllers/Admin = Control Center
│   │   ├── views/            ← șabloane PHP (layouts/, public/, admin/, emails/)
│   │   ├── migrations/       ← migrații versionate NNNN_nume.php
│   │   ├── lang/             ← ro.php, hu.php, en.php (textele interfeței publice)
│   │   ├── seed/media.json   ← evidența fotografiilor livrate
│   │   ├── update_key.php    ← cheia publică pentru verificarea actualizărilor
│   │   └── version.php
│   ├── assets/               ← CSS/JS/fonturi/imagini compilate (generate de build)
│   ├── uploads/              ← fotografii (catalog/, site/, media/) – fără execuție de scripturi
│   ├── storage/              ← config.php, jurnale, sesiuni, backupuri, actualizări (inaccesibil din browser)
│   ├── install/              ← installerul web (se dezactivează după instalare)
│   └── vendor/               ← dependențe Composer
├── frontend/                 ← sursele CSS/JS + build.mjs (esbuild)
├── tools/                    ← build-release.php, import-assets.php, dev-setup.php, dev-router.php,
│                               make-signing-key.php, gen-docs.php
├── tests/                    ← run.php (suita automată), mock-stripe.php
├── docs/                     ← documentație
└── dist/                     ← FUMURI-vX.Y.Z-install.zip
```

## 3. Drumul unei cereri

1. `.htaccess` blochează `app/`, `storage/`, `vendor/`, fișierele punct și scripturile din `uploads/`; fișierele statice se servesc direct; restul ajunge la `index.php`.
2. `bootstrap.php` încarcă `storage/config.php` (dacă lipsește → `/install/`), setează gestionarea erorilor (jurnal în `storage/logs`, niciun detaliu afișat vizitatorului), trimite antetele de securitate (CSP cu nonce, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, HSTS pe HTTPS).
3. Modul de mentenanță (`storage/maintenance.flag`) oprește site-ul public, nu și Control Center sau webhook-urile.
4. Limba: prefixele `/hu/…` și `/en/…` (doar dacă limba este activată); româna nu are prefix.
5. `Router` găsește ruta; URL-urile de prim nivel fără rută fixă (`/platouri-craciun/`, `/termeni-si-conditii`) sunt rezolvate de `PageController::resolve` (campanie sau pagină).
6. Middleware: `admin` (autentificare + 2FA obligatoriu, dacă este activat), `perm:x` (rol), `api` (verificare same-origin), CSRF pentru orice POST (excepție: API same-origin și webhook-ul semnat).
7. Controlerul întoarce HTML (șablon + layout) sau încheie cu redirect/JSON.

## 4. Model comercial

### Catalog și campanii
- Produsele au unitate de vânzare (`bucata`, `platou`, `portie`, `kg`, `set`), pas de cantitate (`qty_step`, ex. 0,5 kg), minim/maxim, stoc opțional, „unități de capacitate” consumate din producție.
- O **campanie** (Crăciun, Revelion) are propria pagină, produse, termen-limită, zile de ridicare, stoc pe produs. Activarea/dezactivarea se face din administrare.
- Coșul aparține unui singur context: o campanie **sau** meniul zilnic (dacă `shop.menu_ordering` este activ). Produsele marcate „extra” (sosuri, garnituri) pot fi adăugate la orice precomandă.

### Prețuri și reduceri (`Services/Pricing`)
- Promoții automate (tabela `promotions`; implicit: 5% la ridicare personală) + un cupon.
- Regula de cumul (`promo.stacking`): `stack` – reducerile cumulabile se aplică succesiv, pe suma rămasă a fiecărei linii eligibile; o reducere necumulabilă se aplică singură doar dacă e mai avantajoasă; `best` – doar cea mai mare.
- Produse/categorii excluse, prag minim, plafon maxim, perioadă, limite de utilizare (total și per client).
- Prețurile se citesc mereu din baza de date; în sesiune stau doar ID-uri și cantități.

### Capacitate, stoc și comenzi simultane (`Services/Slots`, `Services/Orders`)
Plasarea comenzii este o singură tranzacție, cu blocarea rândurilor în ordine fixă (zi → interval → produse → stoc de campanie → cupon):

1. `SELECT … FOR UPDATE` pe `order_days` și `slots`; se verifică blocările, numărul maxim de comenzi și unitățile de producție; se incrementează contoarele.
2. `SELECT … FOR UPDATE` pe produse (în ordinea ID-ului) și pe `campaign_products`; se verifică prețul (neschimbat) și stocul; se scade stocul.
3. Cuponul este revalidat sub blocare (limita de utilizări).
4. Se inserează comanda, liniile, istoricul.

Dacă orice pas eșuează, tranzacția se anulează integral. Deadlock-urile sunt reîncercate automat (`Db::tx`). Testele rulează 16 comenzi simultane pe un interval cu 3 locuri și 14 pe un stoc de 5: rezultatul este exact 3, respectiv 5.

### Rezervări temporare
Comenzile cu plată online intră în `pending_payment` și țin capacitatea și stocul până la `hold_expires_at` (setarea „minute de rezervare” + marja cerută de Stripe, minimum 31 de minute). Expirarea (`Orders::expireHolds`) rulează din cron (`/cron/CHEIE`) și, ca plasă de siguranță, la vizitele pe site. Înainte de a expira o comandă, se întreabă Stripe dacă sesiunea a fost totuși plătită.

### Plăți (`Services/Stripe`, `WebhookController`)
- Sesiunea Checkout se creează pe server, cu cheie de idempotență; clientul este redirecționat pe pagina Stripe.
- **O comandă devine „achitată” doar** din (a) webhook cu semnătură HMAC-SHA256 validă și marcaj de timp recent sau (b) sesiunea verificată direct la Stripe la întoarcerea clientului, ori (c) încasare înregistrată manual de un utilizator autorizat.
- Se verifică suma, moneda, modul test/live și potrivirea sesiunii cu comanda.
- Idempotență pe două niveluri: `webhook_events (provider, event_id)` și `payments (provider, provider_ref, kind)`.
- Plată sosită după expirare: comanda se reactivează și capacitatea se re-rezervă; dacă intervalul s-a ocupat, comanda rămâne plătită și este semnalată personalului.
- Mod TEST / LIVE cu chei separate, stocate criptat (libsodium) cu cheia aplicației din `config.php`.

### FUMURI Club (`Services/Club`)

- **Cont** = rând în `loyalty_accounts`, legat 1:1 de `customers` (deci de adresa de email). Fără parolă: `Club::sendLoginLink()` generează un token aleator, păstrat doar ca SHA-256, valabil 30 de minute, de unică folosință. Linkul din email deschide o pagină de confirmare; autentificarea se face abia la POST (`/club/intra/confirma`), astfel încât scanerele de email care deschid linkuri să nu consume tokenul. Răspunsul la cererea de link este identic pentru adrese înscrise și neînscrise, iar emailul se trimite după ce răspunsul a plecat (`App::afterResponse`), ca durata cererii să nu trădeze existența contului. Limite: 10 cereri / 15 min pe IP, 4 / 15 min pe adresă + IP, 8 linkuri / oră pe cont. Pagina cu tokenul în adresă nu încarcă scripturi de măsurare.
- **Mișcări**: orice modificare de sold trece prin `Club::apply()` – blochează rândul contului (`FOR UPDATE`), refuză solduri negative, scrie în `loyalty_transactions` și recalculează nivelul din `lifetime_points` (doar punctele din comenzi).
- **Acordare** (`Club::onOrderCompleted`, apelat din `Orders::changeStatus` la trecerea în `completed`): bază = total − livrare − portofel; puncte = ⌊bază în lei × `club.points_per_leu`⌋; cashback = ⌊bază × procentul nivelului avut **înainte** de comandă⌋. Rândul `earn` se scrie mereu (chiar cu 0 puncte) și servește drept marcaj de idempotență per comandă. Aritmetica este pe întregi (`pointsFor`, `cashbackFor`). Bonusul de bun venit și cel de recomandare (`grantReferral`) se acordă doar conturilor confirmate (`last_login_at` nenul), la confirmare sau la primul `earn`, oricare vine ultimul. `Club::retryMissed()` (cron) reia acordarea pentru comenzile finalizate în ultimele 3 zile rămase fără rând `earn`.
- **Portofel la plată**: `Pricing::quote(…, $walletAvailable)` scade portofelul din suma de plată (nu din total) și păstrează minimum 2 lei pentru Stripe sau zero. În `Orders::place()` contul se blochează ultimul (ordinea de blocare: comandă → zi → interval → produse → stoc campanie → cupon → cont club), soldul se reverifică și se scrie o plată `provider = wallet`. Dacă portofelul acoperă tot, comanda nu mai trece prin `pending_payment`. `Club::refundWallet()` (anulare / expirare) este idempotent (după returnare `orders.wallet_cents` devine 0) și nu returnează mai mult decât a rămas plătit după eventualele rambursări manuale. Dacă o plată Stripe sosește după ce portofelul a fost deja returnat, comanda revine ca „avans achitat”, cu restul de încasat notat explicit în istoric și în notele interne.
- **Recompense**: `Club::redeemReward()` scade punctele și creează în aceeași tranzacție un rând în `coupons` (`CLUB-XXXXXXXX`, sumă fixă, `usage_limit = 1`).
- **Carduri cadou**: coduri de 12 caractere dintr-un alfabet fără caractere ambigue (≈ 60 de biți), încărcare sub blocare, limită de 8 încercări pe oră per cont.

### Mentenanță (`Services/Maintenance`)

- **Mod de mentenanță**: fișierul-semnal `storage/maintenance.flag` conține JSON cu titlul și mesajul, ca pagina 503 să nu depindă de baza de date (rămâne funcțională și în timpul unei actualizări). În `bootstrap.php` sunt exceptate `/control`, `/webhooks/` și `/cron/`; un administrator autentificat vede site-ul normal (constanta `FUMURI_MAINTENANCE_PREVIEW` afișează un avertisment). Actualizările și restaurările folosesc `Maintenance::lock()` / `unlock()`: cu `"lock":true` în fișierul-semnal se opresc și cron-ul, și previzualizarea (baza de date poate fi incompletă), iar o mentenanță pornită manual rămâne activă după deblocare.
- **Sarcini periodice**: `Maintenance::run()` este apelat de `/cron/{cheie}` și de unealta „Curățenie periodică”: expiră rezervările neplătite, șterge sesiuni, limite de rată, tokenuri de club expirate și jurnale vechi, face backupul automat (`maintenance.auto_backup` = `daily` / `weekly`, după ora 3:00).
- **Jurnale**: numele cerut este comparat cu lista fișierelor existente în `storage/logs/*.log` (`Maintenance::logPath`), deci nu se pot construi căi din cerere; se citesc cel mult ultimii 512 KB.

### Carduri cadou online și campanii de email (v1.7.0)

- **`Services/GiftCards`**: cererea de cumpărare este un rând în `gift_orders` (stare `pending`); sesiunea Stripe are `metadata.gift_order_id`, iar `Stripe::applyPaidSession` / `applyExpiredSession` / `applyRefund` trimit evenimentele către acest serviciu. Cardul (`gift_cards`) se emite în tranzacție, cu rândul cererii blocat, doar dacă moneda și suma corespund; emiterea este idempotentă (webhook repetat sau întoarcerea clientului cu `session_id`). La rambursarea integrală cardul activ devine `void`.
- **`Services/Newsletter`**: `start()` fixează destinatarii (`email_campaign_recipients`, unic pe campanie + client) din clienții cu `marketing_opt_in = 1` ai segmentului (`Customers::segmentWhere`). `sendBatch()` (cron) revendică fiecare destinatar printr-un `UPDATE … WHERE status = 'pending'`, reverifică acordul și adresa, apoi trimite; destinatarii rămași „în trimitere” peste 30 de minute sunt marcați eșuați, nu retrimiși. Subsolul cu dezabonarea (`Automation::unsubscribeUrl`) se adaugă în `render()`, deci nu poate lipsi.

### Rapoarte, CRM, emailuri automate (v1.6.0)

- **`Services/Reports`**: `range()` transformă parametrii cererii într-un interval validat; coloana de dată (`DATE(o.created_at)` sau `o.pickup_day`) vine doar din cod, niciodată din cerere. Toate agregările numără statusurile active și primesc intervalul ca parametri legați. `series()` grupează pe zile / săptămâni / luni, `ticks()` dă gradații rotunde. Graficul este SVG generat pe server (coloane ≤ 24 px, o singură serie, culoare validată pentru contrast și daltonism), cu tabel alternativ și etichetă la hover / focus (`admin.js`).
- **Fișa clientului**: `CustomersController::show`; segmentele sunt condiții SQL fixe peste `customers.orders_count` / `last_order_at` și `loyalty_accounts`.
- **`Services/Automation`** (apelat din `Maintenance::run`, deci din cron): reamintirea (`orders.reminder_sent_at`) și cererea de recenzie (`orders.review_sent_at`). Coloana este „revendicată” printr-un `UPDATE … WHERE … IS NULL` înainte de trimitere, deci două rulări simultane nu trimit de două ori. Linkul de dezabonare este `/dezabonare/{id}-{hmac}` (HMAC cu cheia aplicației); GET cere confirmare, POST retrage acordul.

### Atmosferă și aliniere (v1.5.0)

- **Aliniere**: antetul, titlul mare și toate secțiunile folosesc aceeași lățime (`--wrap`, 1440 px) și aceeași margine (`--gutter`). Antetul are trei trepte, alese de script după spațiul real: complet → doar pictograme pentru telefon și coș (`.nav-tight`) → meniu compact (`.nav-compact`).
- **Fum și scântei** (`frontend/js/fire.js`, încărcat odată cu `motion`): `initAtmosphere()` adaugă un strat `.fx` în antetele paginilor, în benzile de poveste și în subsol. Fumul este desenat pe canvas 2D la jumătate de rezoluție, din același „nor” pre-desenat; scânteile refolosesc `initEmbers`. Fiecare strat rulează doar cât secțiunea lui este vizibilă și nu pornește pentru `prefers-reduced-motion`.
- **Subsol legal**: datele de identificare vin din `business.*`; pictograma SAL din `legal.sal_image` (încărcată prin `Media`, afișată la 250 px lățime, cu proporția reală), cu link fix către `https://reclamatiisal.anpc.ro/`.
- **Search Console**: `tracking.gsc_verification` (etichetă meta) și `tracking.gsc_file`; ruta `/{google….html}` răspunde doar pentru numele salvat.

## 5. Securitate (OWASP)

| Risc | Măsură |
|---|---|
| SQL injection | PDO cu `ATTR_EMULATE_PREPARES = false`; nicio valoare concatenată în SQL; nume de coloane doar din cod |
| XSS | orice ieșire trece prin `e()`; CSP `script-src 'self'` + nonce (fără JS inline); HTML-ul paginilor este curățat la salvare |
| CSRF | token pe toate formularele POST; API-ul coșului acceptă doar cereri same-origin (`Sec-Fetch-Site` / `Origin`) |
| Autentificare | `password_hash` (bcrypt/argon2), parole ≥ 12 caractere, limitare de rată pe IP și pe cont, regenerarea ID-ului de sesiune, expirare la inactivitate, invalidarea sesiunilor la schimbarea parolei |
| 2FA | TOTP (RFC 6238) + coduri de recuperare; poate fi făcută obligatorie |
| Control acces | roluri: proprietar, manager, marketing, personal; permisiuni verificate în rute |
| Sesiuni | cookie `HttpOnly`, `SameSite=Lax`, `Secure` pe HTTPS, mod strict; create doar la nevoie (coș / autentificare) |
| Fișiere încărcate | tip real verificat (finfo + GD), imagine re-encodată, nume normalizat; `uploads/` nu execută scripturi |
| Configurație | `storage/config.php` în director blocat + gardă PHP; cheile API nu ajung niciodată în HTML/JS |
| Abuz | limitare de rată: autentificare, comenzi, cupoane, contact, coș |
| Audit | `audit_log` pentru acțiunile din administrare |
| Actualizări | pachete semnate Ed25519, SHA-256 pe fiecare fișier, protecție ZIP Slip, listă albă de directoare, backup + revenire automată |
| Date personale | se colectează doar nume, telefon, email (+ adresă la livrare); anonimizare la cerere; scripturile de marketing se încarcă numai după consimțământ |

Dependențe: `phpmailer/phpmailer` (PHP), `gsap`, `qrcode-generator`, fonturi `@fontsource` (frontend, compilate). Verificare: `composer audit` în `src/` și `npm audit` în `frontend/`.

## 6. SEO și măsurare

- `<title>`, meta description, canonical, Open Graph pentru fiecare pagină; câmpuri SEO pe produs, categorie, pagină, campanie.
- Date structurate JSON-LD: `Restaurant` (LocalBusiness), `WebSite`, `Menu`, `Product` + `Offer`, `ItemList`, `BreadcrumbList`, `FAQPage`. Câmpurile necompletate (adresă, coordonate, program) nu sunt emise.
- `/sitemap.xml` (cu `hreflang` când sunt active mai multe limbi), `/robots.txt`, `/feed/google-merchant.xml`.
- SEO și asistenți AI (din v1.11.0), toate în `Services\Seo`:
  - `robotsTxt()`: grup explicit pentru roboții AI (`AI_SEARCH_BOTS`, `AI_TRAINING_BOTS`), după setarea `seo.ai_access` (`all` / `search` / `none`);
  - `llmsTxt()`: `/llms.txt` și `/llms-full.txt` (Markdown, în fiecare limbă activă) – date de contact, program, pagini, întrebări frecvente și meniul cu prețuri; conțin doar date din baza de date;
  - `siteFaq()`: întrebările frecvente de pe prima pagină și de la Contact (`views/public/partials/faq.php`), generate din setări; `FAQPage` doar pe prima pagină;
  - `restaurantSchema()`: `hasMenu`, `areaServed`, `potentialAction` (comandă / rezervare), profiluri sociale fără parametri de urmărire (`cleanProfileUrl()`), descriere în limba paginii;
  - harta site-ului: `lastmod` real pentru prima pagină și meniu, `image:image` pentru preparate și campanii;
  - IndexNow: cheia `seo.indexnow_key` (migrarea `0016_seo_ai`), fișierul `/indexnow-<cheie>.txt`, `indexNowSubmit()` (buton în Control Center → SEO; punctul de trimitere se poate schimba cu `indexnow_endpoint` în `config.php`, folosit de teste).
  - titluri: sufixul `seo.title_suffix` are traducere (`setting.seo.title_suffix`); descrierea automată a unui preparat = nume + restaurant + oraș + gramaj + preț + ingrediente.
- Adresă canonică: în `bootstrap.php`, perechea cu/fără `www` a domeniului din `app_url` este redirecționată 301 (doar GET/HEAD; fără `/cron/` și `/webhooks/`).
- Decor de iarnă (din v1.11.0): `winter_on()` (`site.winter` + `site.winter_until`) pune clasa `is-winter` pe `<body>` și un `<canvas data-snow>`; `frontend/js/snow.js` se încarcă doar atunci (bucată separată), nu rulează cu `prefers-reduced-motion`, iar alegerea vizitatorului (butonul din subsol) se ține în `localStorage`.
- Imagini: JPG optimizat + variante WebP (480/960/1600) în `<picture>` cu `srcset`, `width`/`height` (fără salturi de layout), `loading="lazy"`; imaginea principală are `fetchpriority="high"`.
- Performanță: CSS unic (~45 KB), JS principal ~16 KB, animațiile într-un fișier separat încărcat după conținut; fonturi preîncărcate; cache de un an pentru fișierele statice (cu versiune în URL).
- Consent Mode v2: stare implicită „denied”; GTM/GA4/Ads/Meta Pixel se încarcă doar după acord. Evenimente: `view_item`, `add_to_cart`, `begin_checkout`, `purchase` (cu `transaction_id` = numărul comenzii). Achiziția se raportează o singură dată (marcaj pe server + `localStorage` + `eventID` pentru Pixel).
- Parametri din cerere (din v1.9.1): `Request::get()` întoarce valoarea implicită pentru un parametru trimis ca tablou (`?q[]=1`), `Request::int()` ignoră numerele care nu încap exact într-un întreg, `Request::postStr()` citește text nemodificat din formular (parole, coduri) și tratează tablourile ca gol. Controllerele nu convertesc direct `$_GET`/`$_POST` în text.
- Încheierea campaniei de Crăciun (v1.10.1): migrarea `0015_craciun_incheiat` dezactivează campania `platouri-craciun` dacă termenul-limită a trecut (o campanie reprogramată în viitor nu este atinsă). Nu șterge nimic: comenzile, preparatele și textele rămân, iar campania se poate reactiva din Control Center. Pachetul de actualizare 1.10.1 se aplică direct și de pe 1.9.1 (conține și oferta de Revelion).
- Oferta de Revelion (din v1.10.0): migrarea `0014_revelion` pune în campania `platouri-revelion` preparatele din `app/content/craciun/oferta.php` și cele trei garnituri din `app/content/revelion/oferta.php` (categorie sezonieră `garnituri-sarbatori`, la porție, 200 g). Nu suprascrie produse, liste sau texte modificate de administrator. Pe pagina campaniei, un produs sezonier fără fotografie apare fără caseta foto (`dish--nomedia`), iar gramajul (`weight_grams`) apare ca precizare sub denumire.
- Produse sezoniere (din v1.9.0): categoriile cu `kind = 'seasonal'` (`Catalog::SEASONAL`) nu apar în `/meniu`; produsele lor intră în coș doar cu o campanie deschisă (`Cart::add`), au pagină doar cât fac parte dintr-o campanie vizibilă (`MenuController::product`, altfel 404) și apar în sitemap doar atunci. Pagina campaniei (`views/public/campaign.php`) le afișează grupate pe categorie (`.dishes` / `.dish`), înaintea platourilor obișnuite. `Catalog::nameParts()` desparte precizarea din paranteză de denumire.
- Vânzare la kilogram: `unit_type = 'kg'` cu `min_qty` / `qty_step` zecimale; `qty_label()` adaugă „kg” în coș, la finalizare, în emailuri și în listele din administrare; în numărul de produse din coș o linie la kilogram contează o dată.
- Oferta de Crăciun: datele sunt în `app/content/craciun/oferta.php`, fotografiile lângă ele; migrarea `0013_craciun` creează categoriile și produsele (fără să suprascrie un slug existent), importă fotografiile în `uploads/catalog/craciun-*.jpg` prin `Media::import()`, leagă produsele de campania `platouri-craciun` și reinstalează traducerile implicite. Actualizările nu livrează fișiere în `uploads/`, de aceea fotografiile noi vin în `app/content/` și sunt importate de migrare.
- Limbi: română (implicit), maghiară și engleză, traduse complet din v1.8.0. Surse, în ordinea în care sunt căutate:
  - interfață: `ui_translations` (texte scrise de administrator) → `app/lang/<limbă>.php` → română;
  - conținut (produse, categorii, opțiuni, campanii, pagini, fotografii, recompense): `content_translations`, citit prin `I18n::content()`; traducerile implicite sunt în `app/content/i18n/catalog.<limbă>.php` și `pages.<limbă>.php` și sunt instalate de migrarea `0012_translations` prin `Services/Translations::installDefaults()`. O traducere implicită se aplică doar dacă textul în română are amprenta din `app/content/i18n/source.php` (nu a fost modificat) și câmpul nu are deja o traducere;
  - texte din setări (prima pagină, SEO): `I18n::setting()` / `ts()`, chei `setting.<cheie>`; traducerea implicită se folosește numai cât timp textul în română este cel implicit;
  - emailuri: `Mailer::localized()` – `ui_translations` (`email.<șablon>.subject|body`) → `app/content/i18n/emails.<limbă>.php` → șablonul în română. Șabloanele `admin_*` și `contact_message` rămân în română. Emailurile către clienți se randează cu `I18n::in($locale, …)`, în limba păstrată pe comandă, rezervare, cerere de catering sau card cadou;
  - pagini de brand: `views/public/brand/<pagină>.<limbă>.php`, `app/content/atlas.<limbă>.php`, `atlas-page.<limbă>.php`, `brand-seo.php`;
  - etichete: `I18n::label()` pentru nivelurile clubului (`club.tier.*`) și alergeni (`allergen.<cod>`), `unit.*` pentru unități.
  - `order_items` și `catering_requests.items` păstrează denumirile în română; `Orders::items($id, true)` și `Catering::items($r, true)` le traduc la afișarea către client.
  - `Translations::coverage()` produce raportul „Ce a rămas netradus” din Control Center → Traduceri.

## 7. Dezvoltare locală

```bash
cd src && composer install
cd ../frontend && npm ci && npm run build
php tools/dev-setup.php                 # creează baza fumuri_dev, rulează migrațiile, cont admin@fumuri.test
PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:8080 -t src tools/dev-router.php
```

Fotografiile se importă din materialele clientului cu `php tools/import-assets.php /cale/FUMURI` (redimensionare, WebP, text alternativ).

## 8. Teste

`php tests/run.php` construiește o copie izolată a aplicației (bază de date `fumuri_test`, server local, Stripe simulat) și rulează verificările prin HTTP. Vezi `docs/raport-testare.md`.

## 9. Livrare și actualizări

```bash
# pachet de instalare
cd frontend && npm ci && npm run build
cd ../src && composer install --no-dev -o
php tools/build-release.php install            # → dist/FUMURI-vX.Y.Z-install.zip

# pachet de actualizare (doar fișierele modificate față de versiunea anterioară)
#   1. crește versiunea în src/app/version.php
#   2. adaugă migrații noi în src/app/migrations/ (nu modifica migrațiile deja livrate)
php tools/build-release.php update --key=/cale/fumuri-signing.key \
    --from=dist/FUMURI-v1.0.0-install.zip --changelog="Ce s-a schimbat|Încă un punct"
```

Cheia privată de semnare se generează o singură dată (`php tools/make-signing-key.php`) și **rămâne doar la dezvoltator**. Cheia publică este în `src/app/update_key.php`. Fără cheia privată nu se pot emite actualizări acceptate de instalările existente.

O actualizare poate scrie numai în `app/`, `assets/`, `vendor/`, `install/` și în câteva fișiere din rădăcină (`index.php`, `.htaccess`, `favicon.ico`). **Nu poate atinge** `storage/` (configurație, backupuri) și `uploads/` (fotografii). Datele comerciale se schimbă doar prin migrații, care nu șterg și nu suprascriu ce a introdus administratorul (setările noi se adaugă cu `Settings::setDefault`).

## 10. Extindere (etapele următoare)

Arhitectura este modulară: un modul nou înseamnă migrație + serviciu + controler + șabloane + rute, livrate printr-un pachet de actualizare. Convențiile pentru modulele de administrare sunt în `docs/dev/CONVENTII-ADMIN.md`.

| Modul planificat | Puncte de plecare existente |
|---|---|
| FUMURI Club (puncte, cashback, portofel, niveluri, recomandări, recompense, carduri cadou) | **livrat în v1.4.0**: `Services/Club`, `ClubController`, `Admin/ClubController`, tabelele `loyalty_accounts`, `loyalty_transactions`, `loyalty_rewards`, `gift_cards`, coloanele `orders.wallet_cents` / `club_account_id` |
| Mentenanță | **livrat în v1.4.0**: `Services/Maintenance`, `Admin/MaintenanceController` (mod de mentenanță cu mesaj, verificări, unelte, backup automat, jurnale) |
| Rezervări de mese și evenimente | **livrat în v1.1.0**: `Services/Reservations`, tabela `reservations`, pagina `/rezervari`, Control Center → Rezervări |
| Catering, configurator | **livrat în v1.2.0**: `Services/Catering`, tabela `catering_requests`, coloana `products.is_catering`, pagina `/catering`, Control Center → Catering |
| Meat Atlas, Smoke Lab, Restaurant, On Wheels | **livrat în v1.3.0**: `BrandController`, `app/content/atlas.php` (datele bucăților), `views/public/brand/`, comutatoare `brand.*` |
| Butcher Shop, Live Fire | pagini de conținut + categorii `kind` noi; componentele vizuale din `frontend/` |
| Vânzarea online a cardurilor cadou | **livrat în v1.7.0**: `Services/GiftCards`, `GiftCardController`, tabela `gift_orders` |
| Rapoarte, fișa clientului, emailuri automate | **livrat în v1.6.0**: `Services/Reports`, `Services/Automation`, `Admin/ReportsController`, `CustomersController::show` |
| Campanii de email către segmente | **livrat în v1.7.0**: `Services/Newsletter`, `Admin/NewsletterController`, tabelele `email_campaigns`, `email_campaign_recipients` |
| Livrare la domiciliu | deja implementată în flux (`delivery.enabled`, taxă, prag de gratuitate); de configurat zona |
