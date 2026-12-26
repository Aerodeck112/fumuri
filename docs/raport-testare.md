# Raport de testare FUMURI v1.11.0

Data rulării: 26.12.2026 16:56  
Mediu: PHP 8.3.6, 10.11.14-MariaDB-0ubuntu0.24.04.1, server PHP local, procesator de plăți Stripe **simulat** (aceleași apeluri HTTP și aceeași semnătură de webhook ca în producție).  
Comandă: `php tests/run.php` (durată: 17 s)

## Rezultat

**827 verificări reușite, 0 eșuate.**

Testele rulează prin HTTP pe o copie izolată a aplicației, cu bază de date separată: aceleași rute, aceleași formulare și aceleași verificări de securitate ca pe site-ul real.

| Secțiune | Reușite | Eșuate |
|---|---|---|
| 1. Pagini publice și protecția fișierelor | 31 | 0 |
| 2. Coș și reguli de comandare | 11 | 0 |
| 3. Finalizarea comenzii (plată la ridicare) | 21 | 0 |
| 4. Promoții, cupoane și reguli de cumul | 19 | 0 |
| 5. Stocuri și capacitate | 16 | 0 |
| 6. Comenzi simultane (concurență) | 9 | 0 |
| 7. Plăți online (Stripe Checkout simulat) | 28 | 0 |
| 8. Administrare: acces, roluri, statusuri | 41 | 0 |
| 9. Toate paginile de administrare | 42 | 0 |
| 10. Încărcarea fișierelor | 5 | 0 |
| 11. Backup și restaurare | 5 | 0 |
| 12. Actualizări prin ZIP | 29 | 0 |
| 13. Instalare din arhiva ZIP | 18 | 0 |
| 14. Module de administrare: salvări și validări | 38 | 0 |
| 15. Rezervări de mese și evenimente | 24 | 0 |
| 16. Catering: configurator și oferte | 22 | 0 |
| 17. Meat Atlas și pagini de brand | 11 | 0 |
| 18. FUMURI Club: puncte, niveluri, portofel, recompense, carduri cadou | 89 | 0 |
| 19. Mentenanță: mod de mentenanță, verificări, unelte, jurnale | 27 | 0 |
| 20. Conformitate: subsol, date de identificare, ANPC (SAL), comandă cu obligație de plată | 16 | 0 |
| 21. Search Console, sitemap și selectorul de limbă | 15 | 0 |
| 22. Rapoarte de vânzări | 21 | 0 |
| 23. Fișa clientului (CRM) | 11 | 0 |
| 24. Emailuri automate: reamintire, cerere de recenzie, dezabonare | 18 | 0 |
| 25. Carduri cadou cumpărate online | 26 | 0 |
| 26. Campanii de email către clienți | 21 | 0 |
| 27. Traduceri complete: conținut, pagini și emailuri în maghiară și engleză | 20 | 0 |
| 28. Comenzi și emailuri în limba clientului; restaurantul lucrează în română | 13 | 0 |
| 29. Oferta „Preparate de Crăciun”: 13 preparate, la bucată și la kilogram | 49 | 0 |
| 30. Robustețe: parametri neașteptați și proporțiile din Control Center | 25 | 0 |
| 31. Oferta de Revelion: preparatele de Crăciun (la bucată și la kilogram) plus trei garnituri | 29 | 0 |
| 32. După Crăciun: campania de Crăciun iese de pe site, preparatele rămân la Revelion | 12 | 0 |
| 33. SEO și asistenți AI: robots.txt, llms.txt, întrebări frecvente, date structurate, IndexNow | 50 | 0 |
| 34. Decor de iarnă: ninsoare pe site până la data aleasă, cu oprire automată | 15 | 0 |

## 1. Pagini publice și protecția fișierelor

- ✅ GET / răspunde 200 fără erori PHP
- ✅ GET /meniu răspunde 200 fără erori PHP
- ✅ GET /platouri-craciun/ răspunde 200 fără erori PHP
- ✅ GET /platouri-revelion/ răspunde 200 fără erori PHP
- ✅ GET /produs/southern-combo răspunde 200 fără erori PHP
- ✅ GET /contact răspunde 200 fără erori PHP
- ✅ GET /termeni-si-conditii răspunde 200 fără erori PHP
- ✅ GET /alergeni răspunde 200 fără erori PHP
- ✅ GET /cos răspunde 200 fără erori PHP
- ✅ GET /sitemap.xml răspunde 200 fără erori PHP
- ✅ GET /robots.txt răspunde 200 fără erori PHP
- ✅ GET /feed/google-merchant.xml răspunde 200 fără erori PHP
- ✅ GET /site.webmanifest răspunde 200 fără erori PHP
- ✅ URL-ul campaniei fără slash final este redirecționat (301) către forma canonică
- ✅ Adresă inexistentă → 404
- ✅ Acces interzis la /storage/config.php
- ✅ Acces interzis la /app/bootstrap.php
- ✅ Acces interzis la /app/migrations/0001_schema.php
- ✅ Acces interzis la /vendor/autoload.php
- ✅ Acces interzis la /.htaccess
- ✅ Acces interzis la /composer.json
- ✅ Acces interzis la /storage/logs/
- ✅ Antet Content-Security-Policy prezent
- ✅ Antete de securitate (nosniff, X-Frame-Options, Referrer-Policy)
- ✅ Vizitatorul fără coș nu primește cookie de sesiune
- ✅ Prima pagină conține date structurate Restaurant și URL canonic
- ✅ Pagina de campanie conține FAQPage, BreadcrumbList și Product/Offer
- ✅ Pagina de produs conține Offer cu preț 175.00 RON (din meniu)
- ✅ Sitemap-ul include campania și produsele
- ✅ robots.txt blochează administrarea și indică sitemap-ul
- ✅ Coșul are meta robots noindex

## 2. Coș și reguli de comandare

- ✅ 2 × Southern Combo = 350 lei (preț citit din baza de date)
- ✅ Reducerea de 5% la ridicare personală se aplică automat (332,50 lei)
- ✅ Produsele suplimentare (sosuri) se pot adăuga la precomandă
- ✅ Un produs din afara campaniei este refuzat cât timp meniul zilnic nu acceptă comenzi
- ✅ Produs inexistent → refuzat
- ✅ Cantitate negativă → refuzată
- ✅ Cerere către API-ul coșului de pe alt site (CSRF) → 403
- ✅ Cantitatea 0 scoate produsul din coș
- ✅ Produsul „de completat” (fără preț, inactiv) nu poate fi comandat
- ✅ După termenul-limită, campania nu mai primește produse în coș
- ✅ Pagina campaniei încheiate afișează mesajul de închidere, fără butoane de comandă

## 3. Finalizarea comenzii (plată la ridicare)

- ✅ Pagina de finalizare oferă intervale orare în zilele campaniei
- ✅ Fără acceptarea termenilor → comandă refuzată cu mesaj clar
- ✅ Telefon invalid → refuzat
- ✅ Email invalid → refuzat
- ✅ Fără interval ales → refuzat
- ✅ Metodă de plată dezactivată (card) → refuzată
- ✅ Token CSRF greșit → nicio comandă creată
- ✅ Comanda validă este înregistrată
- ✅ Subtotal 374 lei (2 × 175 + 3 × 8)
- ✅ Reducere ridicare 5% = 18,70 lei
- ✅ Total 355,30 lei
- ✅ Status „nouă”, neachitată
- ✅ Număr de comandă unic, lizibil (FM26-00001)
- ✅ Intervalul orar are 1 loc rezervat
- ✅ Vânzările campaniei sunt contorizate (2 platouri)
- ✅ Email de confirmare către client + notificare către restaurant
- ✅ Clientul este înregistrat fără cont (1 comandă)
- ✅ Pagina de confirmare afișează numărul și totalul
- ✅ Observațiile clientului sunt afișate escapate (protecție XSS)
- ✅ Pagina comenzii nu poate fi ghicită (token inexistent → 404)
- ✅ Coșul este golit după plasarea comenzii

## 4. Promoții, cupoane și reguli de cumul

- ✅ Cupon 10% cumulat cu reducerea de ridicare: 350 − 17,50 − 33,25 = 299,25 lei
- ✅ Cupon necumulabil de 50 lei: se aplică singur, fiind mai avantajos decât 5% (300 lei)
- ✅ Regula „doar cea mai mare reducere”: se aplică numai cuponul de 10% (315 lei)
- ✅ Cuponul MIN500 este refuzat cu explicație
- ✅ Cuponul EXPIRAT este refuzat cu explicație
- ✅ Cuponul VIITOR este refuzat cu explicație
- ✅ Cuponul LIVRARE este refuzat cu explicație
- ✅ Cuponul NUEXISTA este refuzat cu explicație
- ✅ Produsele excluse din cupon (sosuri) nu primesc reducerea cuponului (204,25 lei)
- ✅ Plafonul maxim al reducerii este respectat (20 lei)
- ✅ Produs „exclus din promoții”: reducerile se calculează doar pe restul coșului (383,80 lei)
- ✅ După multe coduri încercate, verificarea cupoanelor este blocată temporar (anti-ghicire)
- ✅ Cuponul cu o singură utilizare este consumat de prima comandă
- ✅ A doua încercare de folosire a cuponului epuizat este refuzată
- ✅ Același client nu poate folosi de două ori un cupon „o dată per client”
- ✅ Anularea comenzii eliberează utilizarea cuponului
- ✅ Pragul minim de comandă este aplicat
- ✅ Reducerea de ridicare poate fi dezactivată din administrare
- ✅ Procentul reducerii de ridicare este configurabil (8% → 161 lei)

## 5. Stocuri și capacitate

- ✅ Stoc de campanie 3: comanda de 2 platouri este acceptată
- ✅ Coșul refuză 2 platouri când a mai rămas 1
- ✅ Pagina de campanie afișează disponibilitatea reală („Mai sunt 1 disponibile”)
- ✅ Ultimul platou este vândut altui client
- ✅ Clientul care avea produsul în coș primește mesaj de stoc epuizat la finalizare
- ✅ Produsul apare „Stoc epuizat” pe pagina de campanie
- ✅ Stocul pe produs scade la comandă (2 → 0)
- ✅ Anularea comenzii readuce stocul (0 → 2)
- ✅ Intervalul plin nu mai poate fi selectat în pagina de finalizare
- ✅ Capacitate 2 comenzi/interval: a treia comandă este refuzată
- ✅ Anularea eliberează locul din interval
- ✅ Intervalul blocat manual nu acceptă comenzi
- ✅ Ziua blocată manual nu oferă niciun interval
- ✅ Comanda forțată într-o zi blocată este refuzată de server
- ✅ Capacitate de producție pe zi (3 unități): 2 + 2 platouri → a doua comandă refuzată
- ✅ Un interval din afara zilelor campaniei este refuzat chiar dacă este trimis manual

## 6. Comenzi simultane (concurență)

- ✅ Nicio eroare de server (500) sub încărcare simultană
- ✅ 16 comenzi simultane pe un interval cu 3 locuri → exact 3 acceptate
- ✅ Contorul intervalului este exact 3 (fără suprarezervare)
- ✅ În baza de date există exact 3 comenzi pe acel interval
- ✅ Nicio eroare de server (500) la epuizarea simultană a stocului
- ✅ 14 comenzi simultane pentru 5 platouri rămase → exact 5 acceptate
- ✅ Stocul vândut este exact 5 (fără supravânzare)
- ✅ Comenzile refuzate nu au lăsat locuri rezervate în intervale
- ✅ Numerele de comandă generate simultan sunt unice

## 7. Plăți online (Stripe Checkout simulat)

- ✅ Cheia secretă Stripe este stocată criptat în baza de date
- ✅ Nicio cheie API nu apare în paginile publice
- ✅ Comanda cu cardul redirecționează către pagina de plată Stripe
- ✅ Comanda așteaptă plata, cu rezervare temporară și sumă de plată 332,50 lei
- ✅ Intervalul este rezervat temporar pe durata plății
- ✅ Nu se trimite confirmare înainte de plată
- ✅ Revenirea pe pagina de „succes” fără plată reală NU marchează comanda ca achitată
- ✅ Webhook cu semnătură invalidă → respins (400), comanda rămâne neachitată
- ✅ Webhook cu marcaj de timp vechi (atac de tip replay) → respins
- ✅ Webhook valid → comanda devine achitată și „nouă”
- ✅ Rezervarea temporară devine definitivă
- ✅ Același eveniment trimis a doua oară este ignorat (procesare idempotentă)
- ✅ Alt eveniment pentru aceeași plată nu dublează încasarea
- ✅ După plată: email „plată confirmată” către client + notificare restaurant (o singură dată)
- ✅ Plată cu sumă diferită de cea a comenzii → comanda NU este marcată achitată
- ✅ Dacă webhook-ul întârzie, plata este confirmată la întoarcerea clientului, prin verificare directă la Stripe
- ✅ Webhook-ul sosit ulterior nu dublează plata
- ✅ După o plată abandonată, clientul vede comanda în așteptare și poate relua plata
- ✅ Rezervarea neplătită expiră automat (sarcina programată)
- ✅ Expirarea eliberează locul din interval
- ✅ Sarcina programată nu poate fi apelată fără cheia secretă
- ✅ Plată sosită după expirare: comanda este reactivată și capacitatea re-rezervată (banii clientului nu se pierd)
- ✅ Evenimentul „sesiune expirată” de la Stripe eliberează comanda imediat
- ✅ Avans 30% din 332,50 lei = 99,75 lei
- ✅ După plata avansului: „avans achitat”, rest de plată la ridicare
- ✅ După încasarea restului, comanda devine „achitată”
- ✅ Rambursarea făcută în Stripe este înregistrată automat pe comandă
- ✅ În mod LIVE fără chei LIVE configurate, plata cu cardul nu este oferită

## 8. Administrare: acces, roluri, statusuri

- ✅ Fără autentificare, administrarea redirecționează la login
- ✅ Parolă greșită → rămâne la login
- ✅ Mesajul de eroare nu dezvăluie dacă emailul există
- ✅ După multe încercări eșuate, autentificarea este blocată temporar chiar și cu parola corectă (limitare de rată)
- ✅ Autentificare reușită cu datele corecte
- ✅ Cookie-ul de sesiune este HttpOnly + SameSite
- ✅ Parolele sunt stocate ca hash (bcrypt/argon2), nu în clar
- ✅ Panoul principal se încarcă și afișează lista „Înainte de lansare”
- ✅ POST în administrare fără token CSRF este respins
- ✅ Detaliile comenzii afișează datele clientului escapate (XSS)
- ✅ Căutarea cu tentativă de SQL injection nu întoarce date și nu produce eroare
- ✅ Status: nouă → în pregătire → gata
- ✅ La „gata” clientul primește email
- ✅ Încasarea în numerar la ridicare marchează comanda achitată
- ✅ O comandă finalizată nu poate fi readusă la „nouă” (tranziție nepermisă)
- ✅ Schimbările de status sunt înregistrate în jurnalul de audit
- ✅ Anularea din administrare eliberează intervalul
- ✅ Export CSV al comenzilor (UTF-8, descărcabil)
- ✅ Lista de producție pentru bucătărie
- ✅ Centralizatorul zilnic
- ✅ Personalul vede „Comenzile zilei”
- ✅ Personalul NU are acces la /control/comenzi
- ✅ Personalul NU are acces la /control/setari
- ✅ Personalul NU are acces la /control/utilizatori
- ✅ Personalul NU are acces la /control/plati
- ✅ Personalul NU are acces la /control/backup
- ✅ Personalul NU are acces la /control/actualizari
- ✅ Personalul NU are acces la /control/clienti
- ✅ Personalul NU are acces la /control/club
- ✅ Personalul NU are acces la /control/mentenanta
- ✅ Personalul poate avansa statusul unei comenzi
- ✅ Personalul NU poate anula comenzi
- ✅ Activarea 2FA generează un secret TOTP și un cod QR
- ✅ Cod TOTP greșit → 2FA nu se activează
- ✅ Cod TOTP corect → 2FA activ
- ✅ Secretul TOTP este stocat criptat
- ✅ La autentificare se cere al doilea factor
- ✅ Fără al doilea factor nu se poate intra în administrare
- ✅ Cod 2FA greșit → acces refuzat
- ✅ Cod 2FA corect → acces permis
- ✅ Schimbarea parolei invalidează sesiunile deja deschise

## 9. Toate paginile de administrare

- ✅ Control Center: /panou se încarcă fără erori
- ✅ Control Center: /comenzi se încarcă fără erori
- ✅ Control Center: /azi se încarcă fără erori
- ✅ Control Center: /comenzi/productie se încarcă fără erori
- ✅ Control Center: /comenzi/centralizator se încarcă fără erori
- ✅ Control Center: /capacitate se încarcă fără erori
- ✅ Control Center: /produse se încarcă fără erori
- ✅ Control Center: /produse/nou se încarcă fără erori
- ✅ Control Center: /categorii se încarcă fără erori
- ✅ Control Center: /optiuni se încarcă fără erori
- ✅ Control Center: /fotografii se încarcă fără erori
- ✅ Control Center: /campanii se încarcă fără erori
- ✅ Control Center: /campanii/nou se încarcă fără erori
- ✅ Control Center: /promotii se încarcă fără erori
- ✅ Control Center: /rezervari se încarcă fără erori
- ✅ Control Center: /catering se încarcă fără erori
- ✅ Control Center: /club se încarcă fără erori
- ✅ Control Center: /club/setari se încarcă fără erori
- ✅ Control Center: /club/carduri se încarcă fără erori
- ✅ Control Center: /mentenanta se încarcă fără erori
- ✅ Control Center: /rapoarte se încarcă fără erori
- ✅ Control Center: /newsletter se încarcă fără erori
- ✅ Control Center: /newsletter/nou se încarcă fără erori
- ✅ Control Center: /clienti se încarcă fără erori
- ✅ Control Center: /plati se încarcă fără erori
- ✅ Control Center: /pagini se încarcă fără erori
- ✅ Control Center: /pagini/nou se încarcă fără erori
- ✅ Control Center: /continut se încarcă fără erori
- ✅ Control Center: /traduceri se încarcă fără erori
- ✅ Control Center: /emailuri se încarcă fără erori
- ✅ Control Center: /seo se încarcă fără erori
- ✅ Control Center: /marketing se încarcă fără erori
- ✅ Control Center: /program se încarcă fără erori
- ✅ Control Center: /setari se încarcă fără erori
- ✅ Control Center: /utilizatori se încarcă fără erori
- ✅ Control Center: /securitate se încarcă fără erori
- ✅ Control Center: /backup se încarcă fără erori
- ✅ Control Center: /actualizari se încarcă fără erori
- ✅ Control Center: /profil se încarcă fără erori
- ✅ Control Center: formularul /produse/1 se încarcă fără erori
- ✅ Control Center: formularul /campanii/1 se încarcă fără erori
- ✅ Control Center: formularul /pagini/1 se încarcă fără erori

## 10. Încărcarea fișierelor

- ✅ Un fișier PHP redenumit .jpg este respins (tipul real este verificat)
- ✅ Imaginea este re-encodată la salvare: codul ascuns în fișier este eliminat
- ✅ Numele fișierului este normalizat (media/poza-test.jpg)
- ✅ Se generează automat variante WebP
- ✅ Chiar dacă un fișier .php ar ajunge în uploads/, serverul refuză să îl execute

## 11. Backup și restaurare

- ✅ Backup creat (bază de date + fotografii): 27 MB
- ✅ Arhiva conține baza de date și fotografiile, dar NU fișierul de configurare cu parole
- ✅ Arhiva de backup nu poate fi descărcată direct din browser
- ✅ Restaurarea readuce comenzile și prețurile din backup
- ✅ Lista de backupuri se păstrează după restaurare

## 12. Actualizări prin ZIP

- ✅ Pachetul de actualizare 1.11.1 a fost construit și semnat
- ✅ Pachetul conține doar fișierele modificate (3)
- ✅ Fișier modificat după semnare → respins (integritate SHA-256)
- ✅ Manifest modificat → semnătură invalidă → respins
- ✅ Pachet semnat cu o cheie străină → respins
- ✅ Pachet cu cale cu ../ (ZIP Slip) → respins
- ✅ Pachet cu suprascrierea configurației → respins
- ✅ Pachet cu scriere în uploads/ → respins
- ✅ Pachet cu cale absolută → respins
- ✅ Pachet cu traversare ascunsă → respins
- ✅ Fișier prezent în arhivă dar nedeclarat în manifest → respins
- ✅ Niciun fișier nu a fost scris în afara aplicației
- ✅ Pachetul modificat încărcat prin Control Center este respins și șters
- ✅ Pachetul valid este acceptat și prezentat (versiune, noutăți) înainte de aplicare
- ✅ Fără parola administratorului, actualizarea nu pornește
- ✅ Actualizarea a fost aplicată: versiunea instalată este 1.11.1
- ✅ Migrația din pachet a fost rulată
- ✅ Fișierele eliminate din noua versiune sunt șterse
- ✅ Comenzile, prețurile, fotografiile și configurația NU au fost modificate de actualizare
- ✅ Modul de mentenanță este dezactivat la final
- ✅ Înaintea actualizării s-a creat automat un backup
- ✅ Actualizarea este consemnată în jurnal
- ✅ Site-ul funcționează după actualizare
- ✅ Reaplicarea aceleiași versiuni (sau o versiune mai veche) este refuzată
- ✅ Actualizare cu migrație defectă: fișierele revin la versiunea anterioară
- ✅ Fișierele noi sunt eliminate, cele înlocuite sunt restaurate
- ✅ Baza de date este restaurată din backupul automat (modificările parțiale dispar, comenzile rămân)
- ✅ După revenire, site-ul este din nou online
- ✅ Eșecul este consemnat în jurnalul de actualizări

## 13. Instalare din arhiva ZIP

- ✅ Arhiva de instalare există în dist/
- ✅ Arhiva nu conține configurație, jurnale, sesiuni, backupuri sau fișiere de dezvoltare
- ✅ Arhiva conține dependențele, fișierele compilate, installerul și fotografiile
- ✅ Înainte de instalare, site-ul trimite către installer
- ✅ Pasul 1: cerințele serverului sunt verificate
- ✅ Pasul 2: date greșite → mesaj clar, parola nu este reafișată
- ✅ Pasul 2: conexiunea la baza de date este testată
- ✅ Pasul 3: parola slabă a administratorului este refuzată
- ✅ Instalarea se finalizează și creează configurația
- ✅ După instalare, installerul este dezactivat (403)
- ✅ Installerul nu poate fi folosit pentru a crea un al doilea administrator
- ✅ Meniul este încărcat; campaniile sunt inactive până la confirmarea administratorului
- ✅ Instalarea nu conține comenzi sau clienți fictivi
- ✅ Site-ul instalat: / → 200
- ✅ Site-ul instalat: /meniu → 200
- ✅ Site-ul instalat: /control/login → 200
- ✅ Site-ul instalat: /storage/config.php → 403
- ✅ Administratorul creat la instalare se poate autentifica

## 14. Module de administrare: salvări și validări

- ✅ Setări generale: adresa și datele firmei se salvează
- ✅ Adresa apare în subsolul site-ului și în datele structurate
- ✅ Paginile juridice preiau datele firmei (dispare marcajul „de completat”)
- ✅ Link invalid (javascript:) → formularul este respins, nimic nu se salvează
- ✅ Coordonate nenumerice → respinse
- ✅ Marketing: un ID GTM invalid este respins
- ✅ Cu Analytics configurat apare bannerul de consimțământ; scriptul Google NU este încărcat înainte de acord (Consent Mode v2)
- ✅ Plăți: cardul nu poate fi activat fără chei Stripe configurate
- ✅ Plăți: nu se poate dezactiva și ridicarea, și livrarea
- ✅ Plăți: o cheie cu prefix greșit (pk_ în loc de sk_) este respinsă
- ✅ Plăți: cheile Stripe se salvează criptat și nu mai sunt afișate în pagină
- ✅ Livrarea activată din administrare apare ca opțiune la finalizarea comenzii
- ✅ Comandă cu livrare: taxă 15 lei, fără reducerea de ridicare (175 + 15 = 190 lei)
- ✅ Livrare gratuită peste pragul configurat (300 lei)
- ✅ Livrare fără adresă → refuzată
- ✅ Pagini: HTML-ul periculos (script, onclick, javascript:, iframe) este eliminat la salvare
- ✅ Pagini: bifa „Am verificat conținutul” scoate pagina din lista de verificat
- ✅ Utilizatori: parola slabă este refuzată
- ✅ Utilizatori: un rol inexistent este refuzat
- ✅ Utilizatori: cont nou creat cu rolul Marketing
- ✅ Rolul Marketing vede campaniile, dar nu comenzile, plățile sau utilizatorii
- ✅ Utilizatori: nu îți poți șterge sau retrograda propriul cont de proprietar
- ✅ Utilizatori: contul șters își pierde imediat accesul
- ✅ Securitate: 2FA obligatoriu nu poate fi activat cât timp propriul cont nu are 2FA
- ✅ Securitate: jurnalul de audit conține acțiunile efectuate
- ✅ Capacitate: ziua poate fi blocată din administrare
- ✅ Ziua blocată din administrare dispare din opțiunile clientului
- ✅ Capacitate: numărul maxim de comenzi nu poate fi coborât sub comenzile deja primite
- ✅ Capacitate: un interval cu comenzi nu poate fi șters
- ✅ Emailuri: parola SMTP este criptată și nu este reafișată
- ✅ Emailuri: setările se salvează
- ✅ Emailuri: „Trimite email de test” funcționează
- ✅ Clienți: export CSV
- ✅ Clienți: ștergerea datelor personale (GDPR) anonimizează comenzile, fără a le șterge
- ✅ Limbi: după activare, /hu/ răspunde în maghiară, cu hreflang corect
- ✅ Limbi: /en/meniu răspunde în engleză
- ✅ Limbi: o limbă dezactivată nu mai este publică
- ✅ Campania dezactivată dispare de pe site (pagină, meniu, prima pagină)

## 15. Rezervări de mese și evenimente

- ✅ Modulul de rezervări este oprit implicit (pagina nu există până la activare)
- ✅ Cât timp este oprit, „Rezervări” nu apare în meniu
- ✅ Activarea fără program de rezervări este refuzată
- ✅ După activare: pagina /rezervari și linkul din meniu sunt publice
- ✅ Rezervările apar în sitemap și în datele structurate
- ✅ Cereri invalide (oră în afara programului, zi blocată, prea departe, prea multe persoane, telefon greșit, fără acord) → refuzate
- ✅ Cerere de rezervare trimisă de pe alt site → 403
- ✅ Cererea validă este înregistrată „în așteptare”
- ✅ Clientul și restaurantul primesc email
- ✅ Pagina rezervării afișează mesajul clientului escapat
- ✅ Aceeași persoană nu poate trimite de două ori aceeași rezervare
- ✅ Cererea de eveniment (60 de persoane, botez) este înregistrată
- ✅ Rezervările apar în Control Center (date escapate)
- ✅ Confirmarea din administrare trimite email clientului
- ✅ Tranziție de status nepermisă → refuzată
- ✅ Personalul vede rezervările, dar nu și setările
- ✅ Personalul nu poate modifica setările rezervărilor
- ✅ Clientul își poate anula rezervarea din linkul primit
- ✅ Cererile în masă de la aceeași adresă IP sunt limitate
- ✅ Cu locuri disponibile și confirmare automată, rezervarea este confirmată pe loc
- ✅ Capacitate 10 locuri: a doua rezervare de 6 persoane în același interval este refuzată
- ✅ Rezervările care încap (4 persoane) sau sunt la altă oră (prânz) sunt acceptate
- ✅ 8 cereri simultane de câte 4 persoane pentru 10 locuri → exact 2 acceptate (fără suprarezervare)
- ✅ Dezactivarea modulului ascunde din nou pagina

## 16. Catering: configurator și oferte

- ✅ Modulul de catering este oprit implicit (fără pagină și fără link în meniu)
- ✅ Administratorul alege produsele din configurator
- ✅ Pagina /catering afișează doar produsele alese, cu prețurile din meniu
- ✅ Pagina de catering apare în sitemap
- ✅ Cereri invalide (prea puține persoane, dată prea apropiată, email greșit, fără acord, livrare fără adresă, cerere goală) → refuzate
- ✅ Cerere de catering trimisă de pe alt site → 403
- ✅ Cererea validă este înregistrată; produsul care nu este în configurator este ignorat
- ✅ Estimarea este calculată pe server din prețurile reale (10 × 75 + 5 × 175 = 1.625 lei)
- ✅ Clientul și restaurantul primesc email
- ✅ Pagina cererii afișează datele clientului escapate
- ✅ Clientul nu poate „accepta” înainte să existe o ofertă
- ✅ Cererea apare în Control Center (date escapate)
- ✅ O ofertă fără preț este refuzată
- ✅ Oferta finală (1.500 lei) este salvată și trimisă clientului pe email
- ✅ Clientul vede oferta și poate răspunde din linkul primit
- ✅ Acceptarea ofertei este înregistrată și restaurantul este anunțat
- ✅ După acceptare, clientul nu mai poate schimba răspunsul din link
- ✅ Schimbare de stare nepermisă → refuzată
- ✅ Cererea poate fi marcată „livrată”
- ✅ Cerere cu livrare și doar cu descrierea evenimentului (fără produse) → acceptată
- ✅ Personalul restaurantului nu are acces la cererile de catering
- ✅ Dezactivarea modulului ascunde din nou pagina

## 17. Meat Atlas și pagini de brand

- ✅ Pagina /meat-atlas se încarcă și are conținutul așteptat
- ✅ Pagina /smoke-lab se încarcă și are conținutul așteptat
- ✅ Pagina /restaurant se încarcă și are conținutul așteptat
- ✅ Pagina /on-wheels se încarcă și are conținutul așteptat
- ✅ Atlasul are 13 bucăți, fiecare cu zonă în ilustrație și fișă proprie
- ✅ Fiecare bucată are denumire, echivalent internațional, localizare, caracter și mod de gătire; zonele duc la fișele lor
- ✅ Ilustrația este accesibilă (zone cu etichete, navigabile din tastatură)
- ✅ Atlasul are date structurate, URL canonic și apare în sitemap
- ✅ Paginile de brand sunt legate din meniu și din subsol
- ✅ Paginile dezactivate din administrare dispar de pe site și din sitemap
- ✅ Reactivarea le face din nou publice

## 18. FUMURI Club: puncte, niveluri, portofel, recompense, carduri cadou

- ✅ Clubul este oprit implicit: fără pagină publică și fără link în meniu
- ✅ Cu clubul oprit, pagina de comandă nu oferă înscrierea
- ✅ Cu clubul oprit nu se acordă puncte
- ✅ Două niveluri cu același prag → setările sunt refuzate
- ✅ Cashback peste 50% → refuzat
- ✅ Clubul este activ după salvarea setărilor
- ✅ Administratorul activează clubul și stabilește punctele, nivelurile și bonusurile
- ✅ Pagina /club afișează regulile reale din setări (niveluri, praguri, bonus de bun venit) și apare în meniu
- ✅ Clubul apare în sitemap, iar regulamentul are pagină proprie
- ✅ Control Center avertizează că regulamentul este un model de verificat
- ✅ Înscrieri invalide (fără acord, email greșit, nume prea scurt, robot) → refuzate
- ✅ Înscriere trimisă de pe alt site → 403
- ✅ Înscriere validă → cont creat (încă neconfirmat, fără bonus), cu cod de recomandare
- ✅ Membrul primește pe email linkul de intrare
- ✅ Răspunsul este același pentru o adresă neînscrisă (nu se poate afla cine este membru), fără email trimis
- ✅ A doua înscriere cu aceeași adresă nu dublează contul
- ✅ Tokenul de intrare este păstrat doar ca hash în baza de date
- ✅ Contul nu poate fi văzut fără autentificare
- ✅ Deschiderea linkului (de exemplu de un scaner de email) nu consumă tokenul și nu autentifică
- ✅ Confirmarea intrării de pe alt site → 403
- ✅ După confirmare, membrul își vede contul (numele este escapat)
- ✅ Bonusul de bun venit (10 puncte) se acordă la confirmarea adresei de email și nu contează la nivel
- ✅ Linkul de intrare poate fi folosit o singură dată
- ✅ Un link expirat (peste 30 de minute) este refuzat
- ✅ Bonusul de bun venit nu se acordă a doua oară la intrările următoare
- ✅ Cel mult 8 linkuri pe oră pentru aceeași adresă, oricine le-ar cere (protecție împotriva inundării căsuței)
- ✅ La plasarea comenzii nu se acordă încă puncte
- ✅ Pagina comenzii anunță punctele pe care le va aduce (166)
- ✅ Comandă finalizată de 166,25 lei → 166 puncte; membrul urcă la „Flacără”; cashback 0% la nivelul de pornire
- ✅ Punctele unei comenzi nu se acordă de două ori (idempotent)
- ✅ O comandă anulată nu aduce puncte
- ✅ A doua comandă, la nivelul „Flacără”: cashback 5% = 8,31 lei în portofel; 332 puncte din comenzi → „Foc mare”
- ✅ Un vizitator neautentificat nu vede portofelul; i se oferă înscrierea în club
- ✅ Portofelul NU poate fi folosit doar cunoscând adresa de email a unui membru
- ✅ Membrul autentificat vede soldul din portofel în pagina de comandă
- ✅ Totalul se recalculează cu portofelul: 166,25 − 8,31 = 157,94 lei de plată
- ✅ Comandă cu portofel: 8,31 lei scăzuți din portofel și înregistrați ca plată parțială; totalul comenzii rămâne 166,25 lei
- ✅ Plata din portofel apare în evidența plăților
- ✅ La anulare, suma se întoarce în portofel
- ✅ Returnarea în portofel nu se poate face de două ori
- ✅ Punctele și cashback-ul se calculează fără suma plătită din portofel (157 puncte; 10% din 157,94 = 15,79 lei)
- ✅ Card + portofel: la Stripe se trimite doar diferența (150,46 lei)
- ✅ Suma sesiunii Stripe este exact diferența
- ✅ După plata cu cardul, comanda este achitată integral (portofel + card)
- ✅ Pe durata plății cu cardul, suma din portofel este reținută
- ✅ Dacă plata cu cardul nu se finalizează, comanda expiră și suma revine în portofel
- ✅ Când portofelul acoperă toată comanda, nu se mai deschide plata cu cardul: comanda este direct achitată
- ✅ Ajustarea manuală cere un motiv
- ✅ Soldul de puncte nu poate deveni negativ
- ✅ Ajustarea manuală (−42 puncte, −1,50 lei) este aplicată, nu schimbă nivelul și apare în jurnalul de audit
- ✅ Administratorul definește recompensele (cele incomplete sunt refuzate)
- ✅ Membrul vede recompensele și câte puncte îi mai trebuie pentru cele scumpe
- ✅ Recompensă fără puncte suficiente → refuzată
- ✅ Schimbul de puncte fără token CSRF → refuzat
- ✅ 100 de puncte → cupon de 10 lei de unică folosință, valabil 30 de zile
- ✅ Codul cuponului apare în contul membrului
- ✅ Cuponul din recompensă funcționează în coș ca orice cupon
- ✅ Cuponul din recompensă nu poate fi folosit a doua oară
- ✅ Carduri cadou cu date invalide (număr, valoare, expirare în trecut) → refuzate
- ✅ Se emit 3 carduri de 50 lei, cu coduri unice
- ✅ Cardurile apar în Control Center (nota este escapată)
- ✅ Un card cadou nu poate fi încărcat fără autentificare în club
- ✅ Cod de card inexistent → refuzat
- ✅ Codul (scris cu litere mici și cratime) încarcă 50 lei în portofel
- ✅ Același card nu poate fi folosit a doua oară
- ✅ Cardurile anulate sau expirate sunt refuzate
- ✅ Un card deja folosit nu mai poate fi anulat
- ✅ Ghicirea codurilor de card este limitată (limită de încercări)
- ✅ Un prieten se înscrie cu codul de recomandare al Mariei
- ✅ Nimeni nu se poate recomanda pe sine
- ✅ Prima comandă finalizată a prietenului: el primește 20 de puncte bonus, Maria primește 50
- ✅ Bonusul de recomandare se acordă o singură dată
- ✅ Bifa „Vreau să intru în FUMURI Club” de la comandă creează contul
- ✅ Comanda la care s-a înscris îi aduce deja puncte
- ✅ Un cont înscris de altcineva (adresă neconfirmată) nu aduce bonus de recomandare și nu primește bonus de bun venit
- ✅ Bonusurile se acordă abia când titularul adresei își confirmă contul din emailul primit
- ✅ La intrările următoare bonusurile nu se mai acordă o dată
- ✅ Punctele și cashback-ul se calculează exact, fără erori de rotunjire (100 lei × 0,29 = 29; 110 lei × 0,7% = 0,77 lei)
- ✅ După o rambursare manuală a sumei, anularea comenzii nu mai returnează suma și în portofel (fără dublare)
- ✅ 6 comenzi simultane cu același sold de 100 lei → portofelul este cheltuit o singură dată (fără sold negativ, fără erori de server)
- ✅ Clientul a cărui comandă nu a mai prins sold primește un mesaj clar și poate retrimite comanda
- ✅ Punctele neacordate la finalizare sunt recuperate de sarcina periodică, o singură dată
- ✅ Clubul (ajustări de sold, carduri cadou) este rezervat proprietarului și managerului
- ✅ Membrii și istoricul lor apar în Control Center (date escapate)
- ✅ Exportul CSV al membrilor funcționează
- ✅ Exportul CSV al cardurilor cadou funcționează
- ✅ Personalul de restaurant nu are acces la FUMURI Club
- ✅ Ieșirea din cont funcționează
- ✅ Ștergerea datelor unui client (GDPR) șterge și contul lui de club, cu istoricul

## 19. Mentenanță: mod de mentenanță, verificări, unelte, jurnale

- ✅ Pagina Mentenanță afișează verificările, uneltele și starea sistemului
- ✅ Personalul nu are acces la Mentenanță și la jurnale
- ✅ Mentenanță activă: vizitatorii primesc 503 cu textele alese (escapate)
- ✅ Tot site-ul public este oprit; autentificarea în Control Center rămâne disponibilă
- ✅ Administratorul autentificat vede site-ul normal, cu un avertisment
- ✅ Webhook-urile de plată sunt procesate și în mentenanță (nu primesc 503)
- ✅ Sarcina cron rulează și în mentenanță
- ✅ Textele pot fi schimbate cât timp mentenanța este activă
- ✅ După dezactivare, site-ul este din nou public
- ✅ Pornirea și oprirea mentenanței apar în jurnalul de audit
- ✅ În timpul unei actualizări sau restaurări, sarcina cron și previzualizarea sunt oprite (baza de date poate fi incompletă); Control Center rămâne accesibil
- ✅ La finalul actualizării, mentenanța automată se oprește singură
- ✅ Mentenanța pornită manual de administrator rămâne activă după o actualizare sau restaurare
- ✅ Un fișier-semnal corupt nu strică pagina de mentenanță (se afișează textul implicit)
- ✅ Verificările semnalează rezervările neplătite care nu au fost eliberate
- ✅ „Curățenie periodică” șterge sesiunile și jurnalele vechi și eliberează rezervările expirate
- ✅ „Recalculează capacitatea” reface contoarele din comenzile reale
- ✅ „Golește memoria temporară” șterge fișierele temporare
- ✅ Backupul rapid, optimizarea tabelelor și regenerarea imaginilor rulează fără erori și sunt auditate
- ✅ O unealtă necunoscută este refuzată
- ✅ Întreținerea automată se salvează (păstrarea jurnalelor: minimum 30 de zile)
- ✅ Backupul automat zilnic se face o singură dată pe zi (după ora 3:00)
- ✅ Jurnalele pot fi citite din Control Center (conținut escapat)
- ✅ Jurnalul poate fi filtrat după text
- ✅ Verificările semnalează erorile recente din jurnale
- ✅ Vizualizatorul de jurnale nu poate citi alte fișiere (config.php, căi cu ../)
- ✅ Jurnalul poate fi descărcat

## 20. Conformitate: subsol, date de identificare, ANPC (SAL), comandă cu obligație de plată

- ✅ Prima pagină are în subsol linkul către platforma SAL a ANPC (pictograma, în varianta text până la încărcarea celei oficiale)
- ✅ Nu mai apare nicio trimitere la platforma europeană SOL (desființată în 2025)
- ✅ Subsolul are link către ANPC și mențiunea că prețurile includ TVA
- ✅ Subsolul are link către toate paginile de informare (termeni, confidențialitate, cookies, anulare, livrare, alergeni, informații pentru consumatori)
- ✅ Fără datele firmei, subsolul nu afișează câmpuri goale sau texte de umplutură
- ✅ Lista „Înainte de lansare” cere încărcarea pictogramei oficiale
- ✅ Datele de identificare ale firmei (denumire, CUI, Registrul Comerțului, sediu, capital) apar în subsolul fiecărei pagini, escapate
- ✅ Un fișier care nu este imagine este refuzat ca pictogramă
- ✅ Personalul nu poate schimba pictograma
- ✅ Pictograma oficială încărcată apare în subsol la 250 px lățime, cu proporția ei reală (1134×397 → 250×88), cu link către platforma SAL
- ✅ Lista de lansare ține cont de pictograma încărcată
- ✅ Pictograma poate fi eliminată; subsolul revine la varianta text, cu același link
- ✅ Butonul de trimitere a comenzii este etichetat „Comandă cu obligație de plată” și arată suma
- ✅ Înainte de comandă, clientul este informat că produsele perisabile nu au drept de retragere, cu link către condițiile de anulare
- ✅ Pagina de comandă cere acordul cu termenii, trimite la politica de confidențialitate și precizează că prețurile includ TVA
- ✅ Fotografiile din Control Center sunt afișate într-o grilă cu aceeași proporție (fără imagini întinse)

## 21. Search Console, sitemap și selectorul de limbă

- ✅ Pagina Marketing are secțiunea Google Search Console, cu ambele metode de verificare și adresa sitemap-ului
- ✅ Coduri de verificare invalide (script, cale către alt fișier, alt nume) sunt refuzate
- ✅ Un fișier de verificare neconfigurat nu există (404)
- ✅ Eticheta de verificare Google apare în paginile site-ului (din eticheta lipită se păstrează doar codul)
- ✅ Fișierul de verificare răspunde la adresa lui, cu exact conținutul cerut de Google
- ✅ Alt nume de fișier de verificare → 404
- ✅ Același cod apare și în modulul SEO (o singură setare)
- ✅ Personalul nu are acces la Marketing
- ✅ Sitemap-ul XML conține paginile, campaniile și produsele
- ✅ Sitemap-ul nu conține administrarea, coșul sau paginile de comandă
- ✅ robots.txt indică sitemap-ul și exclude administrarea
- ✅ Selectorul de limbă din antet duce la aceeași pagină în maghiară și engleză
- ✅ Selectorul de limbă apare și în subsol, cu numele limbilor
- ✅ Pagina în maghiară are link înapoi la română, iar sitemap-ul include versiunile pe limbi cu hreflang
- ✅ La instalare, maghiara și engleza sunt active (selector vizibil); alegerea făcută de administrator nu este suprascrisă la actualizări

## 22. Rapoarte de vânzări

- ✅ Personalul nu are acces la rapoarte
- ✅ Fără comenzi, raportul se încarcă și spune că nu sunt date
- ✅ Datele de test: trei comenzi active (332,50 + 71,25 + 142,50 lei) și una anulată
- ✅ Cifrele-cheie: 3 comenzi, 546,25 lei, medie 182,08 lei, 2 clienți, 5 porții, 28,75 lei reduceri; comanda anulată nu intră în vânzări
- ✅ La plata la ridicare, toată suma apare „de încasat la predare”
- ✅ Produsele vândute: 2 × Southern Combo (350 lei) și 3 × Smoked BBQ Ribs (225 lei), ordonate după vânzări
- ✅ Clienți: 2 clienți noi; cel mai bun client este cel cu două comenzi
- ✅ Reduceri: promoția de ridicare personală, folosită la 3 comenzi, 28,75 lei
- ✅ Comparația cu perioada anterioară: azi 403,75 lei față de 142,50 lei ieri (+183,3%)
- ✅ Fără vânzări în perioada anterioară nu se afișează un procent inventat
- ✅ Vânzările pe zile nu au goluri: zilele fără comenzi apar cu zero
- ✅ Raportul se poate număra după data comenzii sau după data ridicării
- ✅ Parametrii necunoscuți sau ostili revin la valorile implicite (coloana SQL nu vine niciodată din cerere)
- ✅ Datele inversate sunt puse în ordine, iar intervalele uriașe sunt limitate
- ✅ Pagina de rapoarte rezistă la parametri ostili (fără eroare, fără HTML injectat)
- ✅ Graficul grupează pe zile, săptămâni sau luni după lungimea intervalului, fără să piardă sume
- ✅ Axa graficului are gradații rotunde care acoperă valoarea maximă
- ✅ Pagina afișează graficul (cu tabel alternativ), produsele și clienții pentru intervalul ales
- ✅ Fiecare coloană a graficului poate fi citită de la tastatură și de cititoarele de ecran
- ✅ Exportul CSV pe zile are un rând pentru fiecare zi, cu sumele corecte
- ✅ Exportul CSV al produselor funcționează și este trecut în jurnalul de audit

## 23. Fișa clientului (CRM)

- ✅ Fișa clientului arată cifrele, comenzile și preparatele comandate cel mai des
- ✅ Totalul comandat (403,75 lei) și valoarea medie (201,88 lei) sunt calculate din comenzile reale
- ✅ Nota internă este salvată și afișată escapat
- ✅ Acordul de marketing este vizibil în fișă
- ✅ Administratorul poate retrage acordul la cererea clientului (trecut în jurnalul de audit); nu îl poate acorda în locul lui
- ✅ Nu există niciun câmp prin care administratorul să bifeze acordul de marketing
- ✅ Segmentele „fideli” și „inactivi” filtrează lista clienților
- ✅ Un segment necunoscut este ignorat
- ✅ Exportul CSV respectă segmentul ales
- ✅ Un client inexistent nu produce o pagină goală sau o eroare
- ✅ Personalul nu are acces la fișele clienților

## 24. Emailuri automate: reamintire, cerere de recenzie, dezabonare

- ✅ Emailurile automate sunt oprite implicit: cron-ul nu trimite nimic
- ✅ Reamintirea pleacă doar pentru comanda activă cu ridicare mâine (nu pentru cea de poimâine, cea anulată sau cea plasată adineauri)
- ✅ Emailul de reamintire conține numărul comenzii, produsele și linkul către comandă
- ✅ Reamintirea se trimite o singură dată per comandă, oricâte rulări cron ar urma
- ✅ Reamintirile nu pleacă înainte de ora stabilită
- ✅ Cererea de recenzie nu poate fi activată fără linkul către pagina de recenzii
- ✅ Un link de recenzii care nu este https este refuzat
- ✅ Cu un link valid, cererea de recenzie poate fi activată
- ✅ Cererea de recenzie pleacă doar către clientul cu acord de marketing, după numărul de ore stabilit (nu către cel fără acord, nici pentru comanda abia finalizată)
- ✅ Emailul de recenzie are linkul către recenzii și un link personal de dezabonare
- ✅ Același client nu primește a doua cerere de recenzie în 180 de zile
- ✅ Un link de dezabonare cu semnătură greșită nu funcționează
- ✅ Semnătura unui client nu poate fi folosită pentru alt client
- ✅ Deschiderea linkului cere o confirmare, nu dezabonează singură și nu afișează adresa completă de email
- ✅ Dezabonarea trimisă de pe alt site → 403
- ✅ După confirmare, clientul este dezabonat
- ✅ Un client dezabonat nu mai primește cereri de recenzie
- ✅ Setările și șabloanele emailurilor automate apar în Emailuri și notificări

## 25. Carduri cadou cumpărate online

- ✅ Vânzarea online a cardurilor cadou este oprită implicit (fără pagină, fără link)
- ✅ Vânzarea nu poate fi activată fără nicio valoare de card
- ✅ O valoare sub 10 lei este refuzată
- ✅ Administratorul stabilește valorile (100, 200, 300 lei) și valabilitatea (12 luni)
- ✅ Fără FUMURI Club activ, cardurile nu se vând (nu ar avea unde să fie folosite)
- ✅ Pagina /card-cadou afișează valorile și valabilitatea; apare în subsol și în sitemap
- ✅ Cereri invalide (valoare care nu este în listă, emailuri greșite, fără acord, robot) → refuzate
- ✅ Cerere trimisă de pe alt site → 403
- ✅ Cererea validă trimite clientul la plata cu cardul; niciun card nu este emis înainte de plată
- ✅ Pagina cardului arată „în așteptare”, fără cod, cât timp plata nu este confirmată
- ✅ Revenirea pe pagină fără plată reală NU emite cardul
- ✅ Webhook cu semnătură invalidă → niciun card
- ✅ După plata confirmată se emite un card activ de 200 lei, valabil 12 luni
- ✅ Aceeași plată confirmată de mai multe ori emite un singur card
- ✅ Cumpărătorul și destinatarul primesc fiecare câte un email cu cardul
- ✅ Emailul destinatarului conține codul, mesajul (escapat) și linkul către card
- ✅ Pagina cardului arată codul și mesajul (escapate), are buton de tipărire, nu este indexată și nu încarcă scripturi de măsurare
- ✅ Un link de card inexistent → 404
- ✅ Destinatarul încarcă cardul în portofelul FUMURI Club (200 lei)
- ✅ Dacă webhook-ul întârzie, plata este verificată la procesator la întoarcerea clientului; cardul se emite o singură dată
- ✅ Un session_id străin nu produce erori
- ✅ Dacă suma încasată diferă de valoarea cardului, cardul nu se emite
- ✅ O plată expirată este marcată ca atare, fără card
- ✅ La rambursarea plății, cardul nefolosit este anulat
- ✅ Un card deja folosit rămâne folosit la rambursare (este semnalat în jurnal pentru corecție manuală)
- ✅ Cardurile vândute online apar în Control Center, cu cumpărătorul

## 26. Campanii de email către clienți

- ✅ Personalul nu are acces la campaniile de email
- ✅ Destinatarii: doar clienții cu acord (8 din 9); segmentul „fideli” îi numără doar pe cei cu acord și minimum 3 comenzi (3)
- ✅ Ciorne invalide (subiect prea scurt, text prea scurt, segment necunoscut) → refuzate
- ✅ Ciorna este salvată; scripturile și atributele periculoase sunt eliminate din text
- ✅ Subiectul este afișat escapat în listă
- ✅ Emailul de probă pleacă doar la adresa indicată; campania rămâne ciornă
- ✅ Fără parola administratorului, trimiterea nu pornește
- ✅ Trimiterea pornește către cei 8 clienți cu acord; clientul fără acord nu este în listă
- ✅ O campanie pornită nu mai poate fi modificată
- ✅ Prima rulare cron trimite un lot de 5 mesaje; campania rămâne „se trimite”
- ✅ Următoarele rulări trimit restul: 7 mesaje în total, clientul dezabonat între timp este sărit, campania devine „trimisă”
- ✅ Niciun client nu primește același mesaj de două ori
- ✅ Fiecare mesaj are prenumele clientului și linkul lui personal de dezabonare
- ✅ Clienții fără acord sau dezabonați nu primesc nimic
- ✅ Campania pe segmentul „fideli” are doar destinatarii din segment care au (încă) acord
- ✅ O campanie oprită nu mai trimite nimic
- ✅ Campaniile pornite nu pot fi șterse (rămân în evidență)
- ✅ O campanie trimisă poate fi copiată într-o ciornă nouă
- ✅ Ciornele pot fi șterse
- ✅ O campanie fără niciun destinatar cu acord nu pornește
- ✅ Ștergerea datelor unui client îl scoate și din listele campaniilor trimise

## 27. Traduceri complete: conținut, pagini și emailuri în maghiară și engleză

- ✅ Actualizarea instalează traducerile implicite pentru produse, categorii, pagini, campanii și fotografii, în ambele limbi
- ✅ Denumirile generice sunt traduse (Cartofi prăjiți → Hasábburgonya); numele proprii rămân
- ✅ Aplicarea repetată a traducerilor implicite nu adaugă și nu suprascrie nimic
- ✅ Ingredientele modificate în română nu primesc traducerea veche: clientul vede textul actual, nu o listă depășită
- ✅ Raportul „Ce a rămas netradus” semnalează câmpul fără traducere
- ✅ Panoul Traduceri afișează lista, cu legătură spre produs
- ✅ Butonul „Aplică din nou traducerile implicite” completează ce lipsește
- ✅ Aplicarea traducerilor cere autentificare și token CSRF
- ✅ Nicio pagină publică nu mai conține text rămas în română, în engleză (19 pagini verificate)
- ✅ Nicio pagină publică nu mai conține text rămas în română, în maghiară (19 pagini verificate)
- ✅ Prima pagină: titlul, povestea și titlul SEO sunt traduse
- ✅ Meniul: categoriile, denumirile și ingredientele apar în maghiară
- ✅ Cei 14 alergeni sunt afișați cu denumirile din regulamentul european, în fiecare limbă
- ✅ Paginile juridice traduse arată că versiunea de referință este cea în română (cu legătură spre ea)
- ✅ Paginile de brand (Meat Atlas, Smoke Lab) au versiuni în engleză și maghiară; cea în română este neschimbată
- ✅ Nivelurile FUMURI Club sunt traduse
- ✅ Titlul schimbat în română nu mai afișează traducerea veche; restul textelor rămân traduse
- ✅ Traducerea scrisă în „Texte prima pagină” apare pe site în limba respectivă
- ✅ Revenirea la textul inițial readuce traducerea implicită
- ✅ Recompensele FUMURI Club au denumire în fiecare limbă

## 28. Comenzi și emailuri în limba clientului; restaurantul lucrează în română

- ✅ Produsul se adaugă în coș de pe site-ul în maghiară
- ✅ Pagina de finalizare afișează produsul în maghiară
- ✅ Comanda este înregistrată cu limba clientului și trimite la pagina comenzii în maghiară
- ✅ În comandă, produsul și categoria se păstrează în română (pentru bucătărie)
- ✅ Clientul își vede comanda cu denumirile în maghiară
- ✅ În Control Center comanda apare cu denumirile în română
- ✅ Clientul primește confirmarea în maghiară (subiect, text, produse, etichete, link)
- ✅ Restaurantul primește comanda în română, indiferent de limba clientului
- ✅ Emailul „comanda este gata” pleacă în maghiară
- ✅ O comandă în română primește în continuare emailul în română
- ✅ Linkul de intrare în FUMURI Club este trimis în engleză celui care îl cere de pe site-ul în engleză
- ✅ Traducerea unui email se poate ajusta din Control Center (codul nepermis este eliminat); un câmp gol păstrează traducerea implicită
- ✅ Șabloanele trimise restaurantului rămân în română

## 29. Oferta „Preparate de Crăciun”: 13 preparate, la bucată și la kilogram

- ✅ Oferta are 13 preparate
- ✅ După instalare, campania de Crăciun conține exact cele 13 preparate, în ordinea din ofertă
- ✅ Produsul provizoriu „Ciolan afumat” (fără preț) a fost înlocuit de „Ciolan de porc”
- ✅ Actualizarea nu activează singură campania (o pornește administratorul)
- ✅ Fiecare preparat are denumirea, prețul, unitatea și descrierea din ofertă; alergenii rămân de confirmat
- ✅ Vită: antricot 199 lei/kg, brisket 219 lei/kg, obrăjori 239 lei/kg, Thor's Hammer 399 lei/buc.
- ✅ Porc: ciolan 89 lei/buc., coaste 129 lei/kg, porchetta 150 lei/kg, ceafă 129 lei/kg
- ✅ Pasăre și pește: curcan 75, pui 69, doradă 54, păstrăv 34 lei/buc., somon 219 lei/kg
- ✅ Fiecare preparat are fotografia în biblioteca media, cu variante WebP și text alternativ
- ✅ La doradă, păstrăv și somon alergenul „pește” este bifat din start
- ✅ Pagina campaniei grupează preparatele: Vită, Porc, Pasăre, Pește
- ✅ Pe pagina campaniei apar toate cele 13 preparate, cu fotografie
- ✅ Pagina preia textul ofertei și vorbește despre preparate, nu despre platouri
- ✅ Brisket: denumire, precizare, 219 lei / kg
- ✅ Doradă: gramajul din ofertă și 54 lei / buc.
- ✅ La kilogram se comandă din 0,5 în 0,5 kg; la bucată, din 1 în 1
- ✅ Preparatele de sărbători nu apar în meniul zilnic
- ✅ În meniu și pe prima pagină campania se numește „Preparate de Crăciun”
- ✅ 1,5 kg de brisket = 328,50 lei
- ✅ În coș, un produs la kilogram se numără o dată (1 + 2 bucăți = 3)
- ✅ O cantitate intermediară (0,7 kg) este adusă la pasul de 0,5 kg
- ✅ Sub minimul de 0,5 kg nu se poate comanda
- ✅ La finalizare, cantitatea la kilogram apare cu unitate (1,5 kg ×)
- ✅ Comanda cu preparate de Crăciun se plasează
- ✅ Linia de brisket: 1,5 kg, 328,50 lei
- ✅ Subtotalul comenzii: 328,50 + 399 + 2 × 34 = 795,50 lei
- ✅ Emailul de confirmare arată kilogramele și bucățile
- ✅ Restaurantul primește comanda cu „1,5 kg”, nu doar „1,5”
- ✅ În Control Center comanda arată cantitatea în kilograme
- ✅ Lista de comenzi arată „kg” lângă cantitate
- ✅ Clientul își vede comanda cu „1,5 kg”
- ✅ Oferta apare tradusă în maghiară (categorii, preparate, descrieri)
- ✅ Oferta apare tradusă în engleză
- ✅ Pagina campaniei nu are texte rămase în română (hu)
- ✅ Pagina campaniei nu are texte rămase în română (en)
- ✅ Raportul de traduceri nu semnalează nimic netradus după adăugarea ofertei
- ✅ Pagina preparatului: denumire, precizare, fotografie pătrată, buton de comandă
- ✅ Preparatele campaniei afișate apar în harta site-ului, o singură dată
- ✅ După termenul-limită, preparatul de sărbători nu mai intră în coș nici cu meniul zilnic pornit
- ✅ Pagina lui rămâne vizibilă cât campania e afișată, dar fără buton de comandă
- ✅ Produsele din meniul zilnic se comandă în continuare normal
- ✅ Cu campania oprită, pagina preparatului de sărbători nu mai există (404)
- ✅ … și dispare din harta site-ului
- ✅ Categoriile ofertei apar în administrare ca „Sezonier (doar în campanii)”
- ✅ Preparatele se gestionează din pagina campaniei (ordine, stoc)
- ✅ Prețul, descrierea și cantitățile se modifică din pagina produsului
- ✅ Rulată din nou, instalarea ofertei nu suprascrie prețul și descrierea schimbate de administrator
- ✅ … nici textele campaniei modificate
- ✅ … nu dublează preparatele și nu scoate produsele adăugate de administrator în campanie

## 30. Robustețe: parametri neașteptați și proporțiile din Control Center

- ✅ Pagina de autentificare folosește aspectul fără meniu (formular centrat pe tot ecranul)
- ✅ Pe paginile fără meniu, conținutul nu mai are margini și lățime maximă (fără chenar deschis în jurul formularului)
- ✅ Formularul de autentificare este centrat pe înălțimea reală a ecranului (inclusiv pe telefon)
- ✅ Butonul „Ieșire” are o zonă de atingere de 40 px
- ✅ Perechile de câmpuri (ore de început și de sfârșit) au coloane proprii și nu se suprapun
- ✅ Butoanele de pe rândurile tabelelor pot trece unul sub altul (nu mai rămân ascunse în dreapta)
- ✅ Sub 1280 px meniul lateral devine sertar, iar tabelele folosesc toată lățimea
- ✅ Autentificare cu email și parolă trimise ca tablou: fără eroare de server
- ✅ Parola trimisă ca tablou nu autentifică și nu produce eroare
- ✅ Paginile publice primesc parametri de tip tablou fără eroare de server
- ✅ Coșul și finalizarea comenzii primesc valori de tip tablou sau numere uriașe fără eroare de server
- ✅ După cererile greșite, coșul clientului este neschimbat
- ✅ Paginile din Control Center primesc filtre de tip tablou, pagini uriașe și stări necunoscute fără eroare de server
- ✅ Un filtru de stare necunoscut la rezervări este ignorat (se afișează lista obișnuită)
- ✅ Schimbarea parolei cu câmpuri trimise ca tablou: fără eroare de server
- ✅ Parola administratorului a rămas neschimbată
- ✅ În casetele de sinteză, suma și moneda sunt despărțite de un spațiu obișnuit (moneda poate trece întreagă pe rândul următor)
- ✅ În restul site-ului, suma și moneda rămân pe același rând
- ✅ Panoul principal afișează sumele din casete cu spațiu obișnuit
- ✅ Setările de rezervări: cele 7 zile au câte o pereche de ore aliniată
- ✅ Pe laptop, panoul lateral coboară sub tabel: /control/backup
- ✅ Pe laptop, panoul lateral coboară sub tabel: /control/club/carduri
- ✅ Request::get() tratează un parametru trimis ca tablou drept absent
- ✅ Request::postStr() păstrează textul nemodificat și ignoră tablourile
- ✅ Nicio eroare nouă în jurnalul serverului după toate aceste cereri

## 31. Oferta de Revelion: preparatele de Crăciun (la bucată și la kilogram) plus trei garnituri

- ✅ După instalare, campania de Revelion conține cele 13 preparate de Crăciun și cele 3 garnituri, în ordinea din ofertă
- ✅ Actualizarea nu activează singură campania de Revelion (o pornește administratorul)
- ✅ Garniturile au denumirea, prețul și gramajul transmise (200 g / porție); fără descriere inventată, alergenii rămân de confirmat
- ✅ Iahnie de fasole 19 lei, varză călită cu bacon 19 lei, piure de cartofi 17 lei
- ✅ În Control Center garniturile apar „de verificat” (lipsesc fotografia și alergenii)
- ✅ Preparatele de Crăciun nu au fost dublate sau schimbate: aceleași produse, aceleași prețuri, tot la kilogram
- ✅ Pagina de Revelion grupează oferta: Vită, Porc, Pasăre, Pește, Garnituri de sărbători
- ✅ Pe pagina de Revelion apar 16 produse (13 preparate + 3 garnituri)
- ✅ Garnitura apare cu denumire, „200 g” și 19 lei / porție
- ✅ Un produs fără fotografie nu lasă un pătrat gol pe pagină
- ✅ Brisket rămâne la 219 lei / kg, din 0,5 în 0,5 kg
- ✅ Textele campaniei vorbesc despre preparate și garnituri, nu despre platouri
- ✅ Butonul fix de pe telefon spune „Comandă preparatele”
- ✅ În meniu și pe prima pagină campania se numește „Preparate de Revelion”
- ✅ Garniturile de sărbători nu apar în meniul zilnic
- ✅ În campania de Revelion, 1,5 kg de brisket = 328,50 lei
- ✅ 2 porții de varză călită = 38 lei
- ✅ Comanda de Revelion se plasează
- ✅ Subtotal: 2 kg coaste (258) + 3 × iahnie (57) + piure (17) = 332 lei
- ✅ Emailul de confirmare arată kilogramele și porțiile
- ✅ Oferta de Revelion apare tradusă în maghiară
- ✅ Oferta de Revelion apare tradusă în engleză
- ✅ Pagina de Revelion nu are texte rămase în română (hu)
- ✅ Pagina de Revelion nu are texte rămase în română (en)
- ✅ Raportul de traduceri nu semnalează nimic netradus după adăugarea garniturilor
- ✅ După termenul-limită al campaniei, garnitura de sărbători nu mai poate fi comandată
- ✅ O listă de produse aranjată de administrator este păstrată; oferta se adaugă lângă ea
- ✅ Un text al campaniei modificat de administrator nu este suprascris
- ✅ Un preț sau o denumire schimbate între timp rămân cum le-a pus administratorul; produsele nu se dublează

## 32. După Crăciun: campania de Crăciun iese de pe site, preparatele rămân la Revelion

- ✅ O campanie de Crăciun cu termenul-limită în viitor nu este oprită de actualizare
- ✅ Comandă de Crăciun plasată înainte de încheierea campaniei
- ✅ După termenul-limită, actualizarea oprește campania de Crăciun
- ✅ Textele, datele și lista de preparate ale campaniei rămân neatinse (se poate reactiva)
- ✅ Comenzile de Crăciun primite rămân în Control Center
- ✅ … și se pot deschide în continuare
- ✅ Crăciunul dispare de pe site: pagină, meniu, prima pagină și harta site-ului
- ✅ Campania de Revelion rămâne în meniu și pe prima pagină
- ✅ Pagina de Revelion are în continuare cele 13 preparate și cele 3 garnituri
- ✅ Pagina unui preparat rămâne pe site și se poate comanda, prin campania de Revelion
- ✅ Campania de Crăciun oprită nu mai primește produse în coș
- ✅ Același preparat intră în coș prin campania de Revelion

## 33. SEO și asistenți AI: robots.txt, llms.txt, întrebări frecvente, date structurate, IndexNow

- ✅ robots.txt păstrează regulile comune și harta site-ului
- ✅ Roboții asistenților AI au permisiune explicită pe paginile publice, cu aceleași zone private blocate
- ✅ robots.txt indică rezumatul pentru asistenții AI
- ✅ „Doar căutare”: roboții de căutare AI rămân permiși, cei de antrenare sunt blocați
- ✅ „Blochează”: toți roboții AI sunt opriți, Google și Bing rămân neatinși
- ✅ /llms.txt răspunde cu un rezumat în Markdown
- ✅ Rezumatul conține adresa, telefonul, programul și harta din Setări
- ✅ … și linkuri către meniu, campania activă, contact și meniul complet
- ✅ Niciun text-model necompletat în rezumat
- ✅ Profilurile sociale apar fără parametrii de urmărire lipiți din greșeală
- ✅ Rezumatul există și în maghiară
- ✅ … și în engleză
- ✅ Meniul complet pentru asistenții AI are preparatele cu gramaj, preț și link
- ✅ Preparatele campaniei active apar ca ofertă sezonieră, cu prețul la kilogram unde este cazul
- ✅ Un produs dezactivat și preparatele unei campanii oprite nu apar în meniul pentru asistenții AI
- ✅ Alergenii apar doar la preparatele unde au fost confirmați
- ✅ Prima pagină are secțiunea „Întrebări frecvente”
- ✅ Adresa și programul din răspunsuri sunt cele din Setări
- ✅ Răspunsul despre comenzi trimite la campania deschisă
- ✅ Aceleași întrebări sunt trimise și ca date structurate (FAQPage)
- ✅ Când se schimbă programul sau adresa, răspunsurile se schimbă singure
- ✅ Fără campanie deschisă și fără comenzi din meniu, întrebarea despre comenzi online nu apare (nu promitem ce nu se poate)
- ✅ Cu comenzile din meniu pornite, răspunsul trimite la meniu
- ✅ Pagina de contact afișează aceleași întrebări (datele structurate rămân o singură dată, pe prima pagină)
- ✅ Întrebările frecvente sunt traduse (hu)
- ✅ Întrebările frecvente sunt traduse (en)
- ✅ Datele structurate trimit profilurile sociale curate
- ✅ … meniul, orașul, adresa și programul
- ✅ … și unde se poate comanda acum (campania deschisă)
- ✅ Descrierea restaurantului din datele structurate este în limba paginii
- ✅ Site-ul este legat de restaurant în datele structurate
- ✅ Descrierea automată a unui preparat: nume, restaurant, oraș, gramaj, preț, apoi ingredientele
- ✅ La preparatele vândute la kilogram, descrierea spune prețul pe kilogram
- ✅ În maghiară, titlurile și descrierile folosesc „Marosvásárhely”
- ✅ O descriere SEO scrisă de administrator are prioritate
- ✅ Un sufix de titlu schimbat de administrator este folosit în toate limbile
- ✅ Harta site-ului trimite și fotografia fiecărui preparat
- ✅ Data din harta site-ului pentru meniu este data ultimei modificări reale a unui preparat
- ✅ Harta site-ului rămâne XML valid
- ✅ Adresa cu „www” trimite permanent (301) la adresa site-ului, cu aceeași pagină
- ✅ Alte nume de gazdă și sarcina cron nu sunt redirecționate
- ✅ Formularele trimise (POST) nu sunt redirecționate între adrese
- ✅ Instalarea a generat cheia IndexNow
- ✅ Fișierul-cheie IndexNow răspunde doar la cheia site-ului
- ✅ Rulată din nou, actualizarea nu schimbă cheia
- ✅ Trimiterea către motoarele de căutare cere autentificare
- ✅ Butonul din Control Center trimite prin IndexNow toate adresele din harta site-ului (303)
- ✅ Pagina SEO confirmă trimiterea și explică partea pentru asistenții AI
- ✅ Politica pentru roboții AI se schimbă din pagina SEO
- ✅ O valoare necunoscută revine la „Permite tuturor”

## 34. Decor de iarnă: ninsoare pe site până la data aleasă, cu oprire automată

- ✅ Actualizarea pornește decorul de iarnă până la 15 ianuarie (doar dacă este instalată în sezon)
- ✅ Rulată din nou, actualizarea nu repornește un decor oprit de administrator
- ✅ În ultima zi aleasă, site-ul are încă decorul de iarnă (ninsoare)
- ✅ Vizitatorul are în subsol un buton de oprire a ninsorii
- ✅ Scriptul și stilurile decorului sunt în pachet; scriptul se încarcă doar când decorul este activ
- ✅ Pe pagina coșului nu ninge (rămâne doar marginea de zăpadă)
- ✅ Butonul este tradus în maghiară și engleză
- ✅ Control Center nu primește decorul
- ✅ A doua zi după data aleasă, decorul dispare singur
- ✅ Oprit din Control Center, decorul nu se afișează nici înainte de dată
- ✅ Setări generale are secțiunea „Decor de sezon”
- ✅ O dată greșită nu este salvată
- ✅ Decorul nu poate fi pornit fără data de sfârșit
- ✅ Administratorul pornește decorul și alege data din Setări generale
- ✅ Pagina de setări spune dacă decorul este afișat acum

## Ce NU acoperă testele automate

- **Plăți reale Stripe**: fluxul a fost verificat cu un server Stripe simulat. Înainte de lansare trebuie făcută o plată de probă în modul TEST cu chei reale și una în modul LIVE (vezi checklist-ul de lansare).
- **Livrarea emailurilor** pe serverul de producție (SPF/DKIM, inbox vs. spam): se verifică din Control Center → Emailuri → „Trimite email de test”.
- **Serverul Apache/LiteSpeed real**: regulile `.htaccess` au fost reproduse în serverul de test; pe hosting se verifică accesul la `/storage/config.php` și `/app/` (trebuie să răspundă 403).
- **Dispozitive reale**: interfața a fost verificată în Chromium (desktop și emulare iPhone); recomandăm o trecere manuală pe un iPhone și un Android reale.
- **Încărcare mare** (sute de comenzi pe minut): testele de concurență folosesc 14–16 comenzi simultane.
