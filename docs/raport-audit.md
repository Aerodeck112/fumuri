# FUMURI v1.4.0 – raport de audit și testare completă

Data: 1 decembrie 2026 · Versiune auditată: 1.4.0 (arhiva `dist/FUMURI-v1.4.0-install.zip`, pachetul `dist/FUMURI-v1.4.0-update.zip`)

> **Actualizare – v1.4.1.** Meniul principal al site-ului stă acum pe un singur rând pe toate ecranele de laptop și desktop (de la 1140 px lățime în sus, în română, maghiară și engleză); sub această lățime se folosește meniul compact. După modificare au fost rulate din nou suita automată (483 / 483) și auditul din browser (464 de adrese, 158 de afișări, 0 probleme; 5.048 de verificări de accesibilitate trecute), care verifică acum și că meniul este pe un singur rând. Lanțul de actualizări reale include acum și pasul 1.4.0 → 1.4.1 (42 / 42).

> **Actualizare – v1.5.0.** Subsol refăcut, cu datele de identificare ale firmei și pictograma ANPC – SAL (link către `reclamatiisal.anpc.ro`, conform Ordinului ANPC 449/2022 modificat prin Ordinul 270/2026; platforma SOL nu mai există); buton „Comandă cu obligație de plată” și informarea despre dreptul de retragere; aliniere unică a antetului și a secțiunilor; fotografii la proporții egale; biblioteca de fotografii din Control Center reparată; fum și scântei pe toate paginile; Google Search Console în Marketing; selector de limbă și în subsol. După modificări: suita automată **514 / 514**, auditul din browser 465 de adrese și 158 de afișări fără probleme, 0 reguli de accesibilitate încălcate. Cerințele legale au fost verificate din surse publice din 2026, nu din textul oficial al ordinelor: confirmă-le cu un consilier juridic.

> **Actualizare – v1.6.0.** Module noi: Rapoarte de vânzări, fișa clientului cu segmente, emailuri automate (reamintirea ridicării, cererea de recenzie cu dezabonare). Suita automată: **565 / 565** (51 de teste noi, inclusiv parametri ostili în rapoarte, trimitere o singură dată per comandă, semnătura linkului de dezabonare).

> **Actualizare – v1.11.0.** Audit SEO și de vizibilitate în căutarea AI. Scanare completă a celor 312 adrese din harta site-ului (local) și a unui eșantion de pagini de pe site-ul live. Fără probleme la: canonical, `hreflang`, un singur `h1`, date structurate valide pe toate paginile, imagini cu text alternativ, coduri de răspuns. Corectat: adresa cu `www` răspundea separat (acum 301 către adresa principală); descrieri prea scurte la 88 de pagini de preparat (acum 36, la preparatele fără ingrediente); titlurile în maghiară foloseau „Târgu Mureș” în loc de „Marosvásárhely”; `lastmod` din harta site-ului se schimba zilnic; profilurile sociale din datele structurate aveau parametri de urmărire. Adăugat: politică explicită pentru roboții AI în `robots.txt`, `llms.txt` / `llms-full.txt`, întrebări frecvente generate din setări (cu `FAQPage`), `hasMenu` / `potentialAction` în datele restaurantului, fotografii în harta site-ului, IndexNow. Observat pe live și nerezolvabil din cod: protecția găzduirii servește pagina „Un moment, vă rog…” cu răspuns 200 la o parte din cereri (vezi lista de lansare). Tot în 1.11.0: decor de iarnă (ninsoare) până la 15 ianuarie. Suita automată: **827 / 827**; audit în browser fără probleme.
>
> **Actualizare – v1.10.1.** Campania de Crăciun, încheiată, este scoasă de pe site (doar dezactivată: comenzile, preparatele și textele rămân; se poate reactiva). Preparatele rămân în vânzare prin campania de Revelion. Suita automată: **762 / 762**; actualizarea în lanț de la v1.0.0 trece.
>
> **Actualizare – v1.10.0.** Oferta de Revelion: campania de Revelion primește cele 13 preparate din oferta de Crăciun (aceleași prețuri, la bucată și la kilogram) și trei garnituri la 200 g / porție (19, 19 și 17 lei), fără descrieri sau alergeni inventați. Pe pagina campaniei, produsele fără fotografie nu mai lasă un pătrat gol, iar gramajul apare sub denumire. Suita automată: **750 / 750**; actualizarea în lanț de la v1.0.0 trece.
>
> **Actualizare – v1.9.1.** Corecturi după verificarea proporțiilor și o scanare de erori. Pagina de autentificare din Control Center ocupă acum tot ecranul (înainte avea un chenar deschis în jur și formularul nu era centrat pe ecranele late). Tabelele din Control Center nu mai rămân tăiate în dreapta pe ecrane de laptop (butoanele de pe rând trec unul sub altul, meniul lateral devine sertar sub 1280 px), orele de la „Setări rezervări” nu se mai suprapun, sumele din casetele de sinteză nu se mai rup în mijlocul cuvântului pe telefon, butonul „Ieșire” are zonă de atingere de 40 px. Scanarea cu 8.291 de cereri cu parametri neașteptați pe toate cele 87 de adrese a găsit 12 pagini care răspundeau cu „Ceva nu a mers bine” (eroare 500) la parametri trimiși ca tablou sau la numere de pagină uriașe; toate sunt corectate la nivelul clasei `Request`. Suita automată: **721 / 721** (25 de teste noi); auditul din browser verifică acum și proporțiile (controale suprapuse, tabele tăiate, pagina de autentificare la 5 lățimi).
>
> **Actualizare – v1.9.0.** Oferta „Preparate de Crăciun”: 13 preparate (vită, porc, pasăre, pește) cu prețurile, descrierile și fotografiile transmise de restaurant, vândute la bucată sau la kilogram, doar prin campanie. Suita automată: **696 / 696** (49 de teste noi: prețuri și unități verificate una câte una, comandă cap-coadă cu 1,5 kg, emailuri, traduceri HU/EN, produse sezoniere care nu intră în meniul zilnic, reinstalare care nu suprascrie modificările administratorului).
>
> **Actualizare – v1.8.0.** Traduceri complete în maghiară și engleză: meniu, campanii, pagini juridice, pagini de brand, prima pagină, alergeni, emailuri către clienți (în limba comenzii; restaurantul primește mereu în română). Suita automată: **647 / 647** (33 de teste noi, inclusiv compararea automată a fiecărei pagini publice cu versiunea ei în română, comandă plasată în maghiară cu denumiri păstrate în română pentru bucătărie și refuzul unei traduceri vechi pentru ingrediente modificate). Actualizare reală în lanț 1.0.0 → 1.8.0 reușită. Audit în browser: 0 probleme, 0 abateri axe-core. De făcut de către restaurant: citirea traducerilor în maghiară de către un vorbitor nativ.
>
> **Actualizare – v1.7.0.** Carduri cadou vândute online (plată Stripe, emitere după confirmare, anulare la rambursare) și campanii de email pe segmente (doar cu acord, în loturi, cu dezabonare). Suita automată: **614 / 614** (49 de teste noi, inclusiv plăți confirmate de mai multe ori, sumă încasată diferită, dezabonare între pornire și trimitere, fără mesaje duble).

## Concluzie

Platforma este pregătită tehnic pentru lansare. Toate verificările automate trec, nu a rămas deschisă nicio problemă găsită în audit, iar instalarea și actualizarea au fost probate cap-coadă cu arhivele reale. Auditul a găsit **21 de probleme** (niciuna gravă); toate au fost corectate în această versiune și sunt acoperite de teste.

Rămân **6 lucruri care nu pot fi verificate de pe un mediu de dezvoltare** și trebuie probate pe hostingul real înainte de lansare – vezi [Ce rămâne de verificat pe serverul real](#ce-rămâne-de-verificat-pe-serverul-real).

## Ce s-a verificat

| # | Verificare | Cum | Rezultat |
|---|---|---|---|
| 1 | Suita automată de teste (19 secțiuni: pagini, coș, comenzi, promoții, stocuri, concurență, plăți, roluri, administrare, încărcări, backup, actualizări, instalare, rezervări, catering, pagini de brand, FUMURI Club, mentenanță) | `php tests/run.php` pe o copie izolată, cu bază de date proprie și Stripe simulat | **483 / 483** – detalii în [`raport-testare.md`](raport-testare.md) |
| 2 | Instalare din arhiva ZIP, prin installerul web | secțiunea 13 a suitei | reușită; installerul se blochează după instalare |
| 3 | Actualizare reală în lanț: v1.0.0 instalată din arhiva originală, apoi pachetele 1.1.0 → 1.2.0 → 1.3.0 → 1.4.0 aplicate prin Control Center | `php tests/upgrade-chain.php` | **36 / 36**; după fiecare pas datele (preț modificat, client, setări, campanie activată, fișier încărcat, configurație) sunt neatinse; structura finală a bazei de date este identică cu a unei instalări noi (40 de tabele) |
| 4 | Linkuri și resurse interne (pagini, imagini, CSS, JS, fonturi, sitemap), în RO, HU și EN, cu toate modulele activate | `node tests/browser-audit.cjs` | 464 de adrese verificate, **0 rupte** |
| 5 | Afișare pe 4 lățimi de ecran (360, 768, 1280, 1920 px) pentru 23 de tipuri de pagini publice și pe 2 lățimi (390, 1280 px) pentru 33 de pagini din Control Center | același script: depășire orizontală, erori în consolă, cereri eșuate | 158 de afișări, **0 depășiri, 0 erori de consolă, 0 cereri eșuate** |
| 6 | Accesibilitate WCAG 2.0 / 2.1 / 2.2, nivel A și AA + bune practici | axe-core, pe mobil și desktop, public și Control Center | **0 reguli încălcate**, 4.960 de verificări trecute |
| 7 | Lighthouse (mobil, rețea și procesor încetinite) | Lighthouse 13, pe serverul local | vezi tabelul de mai jos |
| 8 | Dependențe | `composer audit`, `npm audit` | **0 vulnerabilități cunoscute** (singura dependență PHP directă: PHPMailer 6.12) |
| 9 | Sintaxă | `php -l` pe toate cele 188 de fișiere PHP | fără erori |
| 10 | Analiză statică de securitate | căutare de funcții periculoase (`eval`, `unserialize`, `exec`…), variabile din cerere afișate direct, SQL construit din date de intrare, ieșiri neescapate în șabloane, secrete în repository | nimic găsit; toate interogările folosesc parametri |
| 11 | Antete de securitate | inspecția răspunsurilor | CSP cu nonce (fără scripturi inline), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`; cookie de sesiune `HttpOnly` + `SameSite=Lax` (și `Secure` + HSTS pe HTTPS); Control Center cu `no-store` |
| 12 | Revizuire independentă de securitate a codului nou (FUMURI Club, mentenanță, integrarea în comenzi) | recitirea codului de către un al doilea evaluator, fără acces la concluziile autorului | nicio problemă gravă; 13 observații medii și mici – toate corectate (lista mai jos) |

### Lighthouse (mobil)

| Pagină | Performanță | Accesibilitate | Bune practici | SEO | LCP | CLS |
|---|---|---|---|---|---|---|
| Prima pagină | 80 | 100 | 100 | 100 | 4,9 s | 0 |
| Platouri de Crăciun | 85 | 100 | 100 | 100 | 4,4 s | 0 |
| Meniu | 100 | 100 | 100 | 100 | 1,4 s | 0 |
| Produs | 89 | 100 | 100 | 100 | 3,7 s | 0 |
| FUMURI Club | 100 | 100 | 100 | 100 | 1,1 s | 0 |
| Meat Atlas | 100 | 100 | 100 | 100 | 1,1 s | 0 |
| Rezervări | 100 | 100 | 100 | 100 | 1,1 s | 0 |
| Contact | 100 | 100 | 100 | 100 | 1,1 s | 0 |

Măsurătorile sunt făcute pe serverul de dezvoltare, care nu comprimă răspunsurile și nu folosește HTTP/2. Pe hosting (compresie și cache activate prin `.htaccess`) scorul de performanță al paginilor cu fotografie mare în antet ar trebui să crească; valoarea reală se măsoară după instalare (PageSpeed Insights).

## Probleme găsite în audit și corectate

### Din verificarea în browser

| Problemă | Corecție |
|---|---|
| Pe telefon, pagina **Capacitate și intervale** din Control Center ieșea din ecran (derulare orizontală a întregii pagini) | textele ascunse vizual din tabele rămân acum în zona derulabilă a tabelului; verificat pe toate cele 33 de pagini de administrare |
| Tabelele late și jurnalele nu puteau fi derulate de la tastatură | zonele derulabile primesc focus și etichetă |
| 17 tabele din Control Center aveau antetul coloanei de acțiuni gol | etichetă pentru cititoarele de ecran |
| Butonul coșului: numele citit de cititoarele de ecran nu conținea numărul de produse afișat | numele include acum cantitatea și se actualizează odată cu coșul |
| Meat Atlas: zonele ilustrației aveau un nume accesibil diferit de numărul afișat | numele începe cu numărul zonei |
| Catering: grupele de produse săreau un nivel de titlu | ordinea titlurilor corectată |
| Bara fixă „Comandă” de pe telefon era în afara regiunilor paginii | regiune etichetată |
| Meniul principal nu mai încăpea pe ecrane de 1440 px cu toate modulele active | forma compactă se folosește sub 1560 px |

### Din revizuirea de securitate a codului nou

| # | Gravitate | Problemă | Corecție |
|---|---|---|---|
| 1 | medie | Cineva putea înscrie în club adresa de email a altui client cu propriul cod de recomandare și primea bonusul la următoarea comandă a acelui client | bonusul de bun venit și cel de recomandare se acordă numai după ce titularul adresei își confirmă contul din emailul primit |
| 2 | medie | Dacă o plată cu cardul sosea după ce rezervarea expirase (iar partea plătită din portofel fusese deja returnată), comanda revenea fără nicio mențiune despre restul de încasat | comanda revine ca „avans achitat”, cu restul de încasat scris explicit în istoricul și în notele comenzii |
| 3 | mică | Cererile repetate de link de intrare puteau bloca temporar un membru | limite separate pe adresă + IP și un plafon de 8 linkuri pe oră pe cont; cel mai recent email primit funcționează întotdeauna |
| 4 | mică | Sarcina cron putea rula în timpul unei actualizări sau restaurări, pe o bază de date incompletă | în timpul actualizărilor și restaurărilor cron-ul este oprit; mentenanța pornită manual rămâne activă după actualizare |
| 5 | mică | O rambursare manuală urmată de anularea comenzii putea returna aceeași sumă și în portofel | returnarea în portofel este limitată la suma rămasă plătită |
| 6 | mică | Lipseau indecși pentru căutarea tokenului de intrare și a punctelor unei comenzi | migrația `0008_club_indexes` |
| 7 | mică | Durata răspunsului la cererea de link putea arăta dacă o adresă este înscrisă | emailul se trimite după ce răspunsul a plecat |
| 8 | mică | Dacă soldul portofelului se schimba între afișare și trimiterea comenzii, clientul era întors la formular fără mesaj | mesajul este afișat |
| 9 | mică | Rotunjiri în virgulă mobilă puteau acorda cu un punct sau un ban mai puțin | calcule pe numere întregi |
| 10 | mică | Punctele neacordate din cauza unei erori temporare nu erau reluate | sarcina periodică le reia (comenzile finalizate în ultimele 3 zile) |
| 11 | mică | Pagina de confirmare a linkului de intrare avea tokenul în adresă și putea încărca scripturi de măsurare | pagina nu încarcă niciun script de măsurare |
| 12 | mică | Backupurile automate zilnice puteau elimina copiile făcute înaintea actualizărilor | se păstrează ultimele 8 din fiecare tip |
| 13 | informativ | Rolul „Marketing” avea acces la ajustări de sold și la emiterea cardurilor cadou | modulul FUMURI Club este rezervat proprietarului și managerului |

Fiecare corecție are cel puțin un test în `tests/club.php`. A fost adăugat și un test de concurență pentru portofel: 6 sesiuni ale aceluiași membru trimit în același moment câte o comandă plătită din același sold de 100 lei – soldul este cheltuit o singură dată, fără sold negativ și fără erori de server.

Un risc rămas, acceptat: dacă cineva înscrie adresa altei persoane cu propriul cod de recomandare, iar acea persoană deschide emailul primit și își confirmă contul, bonusul de recomandare se acordă. Impactul este limitat la punctele de recomandare stabilite de restaurant (implicit 0) și la o singură acordare per cont.

## Ce rămâne de verificat pe serverul real

Aceste puncte depind de hosting, de conturile restaurantului sau de persoane și nu pot fi probate de pe mediul de dezvoltare. Sunt și în [`checklist-lansare.md`](checklist-lansare.md).

1. **Plata reală cu cardul.** Integrarea Stripe este testată cu un server Stripe simulat (sesiuni, webhook-uri semnate, plăți duplicate, expirări). Înainte de lansare: o plată în modul TEST cu cheile reale și una LIVE de valoare mică, apoi rambursată.
2. **Emailul.** Trimiterea prin SMTP și livrarea în Inbox (SPF, DKIM) se verifică doar cu contul real `office@restaurantfumuri.ro`.
3. **Regulile `.htaccess` pe Apache / LiteSpeed.** Testele rulează pe serverul integrat PHP, cu un router care imită regulile. După instalare, verifică cele trei adrese protejate din `instalare-cpanel.md` (trebuie să răspundă 403) și redirecționarea `http://` → `https://`.
4. **Performanța reală** (PageSpeed Insights pe domeniu) și comportamentul pe telefoane reale, în special Safari pe iPhone – auditul a folosit Chromium.
5. **Textele juridice și regulamentul clubului** sunt modele și trebuie verificate de un consilier juridic; **traducerile în maghiară** ar trebui citite de un vorbitor nativ.
6. **Datele restaurantului** care lipsesc din materialele primite (platourile de sărbători, adresa, datele firmei, alergenii, programul) – lista completă în checklist. Platforma nu conține date inventate.

Nu s-a făcut un test de încărcare cu trafic mare; pentru volumul unui restaurant, pe hosting partajat, nu este de așteptat o problemă (paginile publice fac puține interogări, iar plasarea comenzii este tranzacțională și testată cu până la 16 cereri simultane).

## Cum se repetă auditul

```bash
php tests/run.php                # suita automată
```

```bash
php tests/upgrade-chain.php      # actualizare reală în lanț, de la v1.0.0
```

```bash
node tests/browser-audit.cjs     # linkuri, afișare, accesibilitate (necesită playwright și axe-core)
```
