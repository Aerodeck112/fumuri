# Analiză competitori – prezență digitală (FUMURI, Târgu Mureș)

Data accesării: 1 decembrie 2026. Metodă: căutări web + descărcarea HTML-ului public al site-urilor (user-agent mobil) și citirea titlurilor, meta-tagurilor, JSON-LD, linkurilor și textului.

**Legendă:** [V] = verificat direct pe site · [T] = din surse terțe (agregatoare, presă) · [P] = presupunere / impresie.
**Limite:** nu am rulat teste pe dispozitive reale sau Lighthouse; „UX mobil” și „viteză” sunt impresii din cod și timpi de răspuns. Profilurile Google Business, Facebook și Instagram nu au putut fi deschise, deci ofertele de sărbători publicate doar pe social media nu sunt acoperite. Domeniul restaurantfumuri.ro nu răspundea la data analizei.

## 1. Competitori locali

### Petry Bistro Grill x Wine — https://www.petrybistro.ro
- **Ce face site-ul [V]:** site de prezentare (Wix): filozofie, cuptor Josper, steak-uri maturate, catering, formular „Solicită o masă” (rezervare cu minimum 4 ore înainte). Meniul este externalizat: meniu digital pe menubox.ro (HU/RO/EN, încărcat prin JavaScript – prețurile nu au putut fi citite) și lista de vinuri ca PDF de ~20 MB.
- **Comandă / livrare [V]:** fără comandă online și fără linkuri către platforme de livrare. Pagina de catering este doar text, cu îndemn la apel telefonic.
- **Grupul Petry [V]:** shop.petry.ro (WooCommerce, RO/HU) are categoria „Platouri reci Petry” (platouri de 4 și 8 persoane, textul menționează Sărbătorile), dar afișează mesajul „comenzile online sunt suspendate temporar”; prețurile nu sunt vizibile fără alegerea magazinului.
- **Puncte slabe UX [V]:** pagina „Experiences” este goală, „Fresh News” listează evenimente din 2024–2025, footer „© 2022”, viewport fix `width=320` (versiune mobilă separată, nu responsive).
- **SEO [V]:** titlu „HOME | Petry Bistro”, meta description în engleză, fără H1 pe prima pagină; hreflang RO/EN; JSON-LD `Restaurant` complet (adresă, coordonate, program, telefon).
- **Sărbători:** nicio ofertă de Crăciun/Revelion pe site [V]. Evenimentele curente (Sunday Slow Roast 6 dec., Bao Bites 10 dec.) apar pe zilesinopti.ro, nu pe site-ul propriu [T].

### New Chicago Restaurant — https://www.newchicago.ro
- **Ce face site-ul [V]:** site Wix responsive: meniu complet în HTML cu prețuri în RON, gramaje și alergeni; formular de rezervare; pagină „Evenimente private” cu formular de ofertă (tip eveniment, număr persoane, dată/oră, servicii); secțiune catering („platouri elegante”, la cerere).
- **Suprapunere de produs [V]:** meniul include „Smoked Pork Ribs” (98 RON) și „Smoked Pork Neck” (75 RON), afumate cu așchii de nuc.
- **Comandă [V]:** „Comandă online” înseamnă exclusiv linkuri către Wolt și Bolt Food; fără coș propriu, fără precomandă pe dată/oră.
- **SEO [V]:** cel mai bun dintre cei trei: titlu „New Chicago | Restaurant Târgu Mureș”, meta description în română, H1, hreflang RO/EN/HU/IT, JSON-LD `Restaurant` (cu `acceptsReservations`). Minusuri: majoritatea imaginilor au `alt` gol, testimonialele sunt în engleză.
- **Sărbători [V]:** niciun conținut de Crăciun/Revelion pe paginile verificate (acasă, meniu, rezervări, evenimente private).

### Diavolo Grill House — https://www.ladiavolorestaurants.ro/diavolo-grill-house/
- **Context [T]:** local „smoker BBQ” deschis în mai 2024 de grupul La Diavolo (str. Budai Nagy Antal 18) – cel mai apropiat concept de FUMURI.
- **Ce face site-ul [V]:** nu are domeniu propriu, doar o pagină în site-ul grupului (WordPress): text de prezentare, galerie, linkuri Facebook/Instagram. Meniul este un PDF de 24 de pagini (~4 MB), trilingv RO/HU/EN, cu prețuri și alergeni (brisket Black Angus, pulled beef, coaste de vită).
- **Comandă [V]:** fără comandă online. Meniul grupului trimite spre eeatingh.ro, Glovo și Tazz pentru alte branduri; pentru Grill House nu există link. Widgetul de rezervare oferă doar opțiunile „Taverna” și „Promenada”.
- **Puncte slabe [V]:** răspuns lent al serverului (4,1–4,5 s la două măsurători); contactul afișat este Piața Trandafirilor 55 (sediul grupului), diferit de adresa reală a localului – inconsecvență NAP.
- **SEO [V]:** titlu generic, fără meta description, fără H1, JSON-LD doar `WebPage`/`BreadcrumbList` (fără `Restaurant`).
- **Sărbători:** nimic găsit pe site [V] sau în căutări [T]; pagina „Evenimente” promovează nunți la Castle Events Gornești.

**Concluzie locală:** la 1 decembrie 2026, niciunul dintre cei trei nu avea pe site o pagină de sărbători, comandă online proprie sau precomandă cu interval orar.

## 2. Exemple internaționale (bune practici)

| Site | Ce merită reținut [V] |
|---|---|
| **Franklin Barbecue** – franklinbbq.com | Buton „Order in Advance” către o aplicație dedicată (preorder.franklinbbq.com): alegi data și fereastra de ridicare, plătești integral online; limite min./max. de cantitate pe comandă; politică de anulare explicită (48 h); instrucțiuni de ridicare și parcare; bloc „Holiday hours” pe prima pagină; JSON-LD `LocalBusiness`. |
| **Dinosaur Bar-B-Que** – dinosaurbarbque.com/christmas | Landing „Christmas Packages” în navigație: pachet cu compoziție fixă, „serves 4–6”, preț unic; date de ridicare și sloturi orare în formular; „available until sold out”; cerere confirmată de echipă (fără plată online). Datele afișate păreau din sezonul 2025 – risc de conținut neactualizat. |
| **4 Rivers Smokehouse** – 4rsmokehouse.com/holiday | „Holiday” în meniul principal; termen-limită de comandă vizibil; meniu de sărbători, instrucțiuni de reîncălzire și alergeni pe aceeași pagină; bonus la carduri cadou. Conținea și o dată veche de ridicare – aceeași lecție. |
| **Terry Black's** – terryblacksbbq.com | Catering împărțit clar: „Pick-up & Delivery” pentru grupuri ≤20 persoane vs. full-service; comandă prin Toast; ghid „Reheating” și FAQ în navigație. Fără JSON-LD pe prima pagină. |
| **Blacklock / Smokestak** (Londra) – theblacklock.com/christmas-at-blacklock, smokestak.co.uk/groups | Pagini festive pentru grupuri: două meniuri cu preț fix pe persoană, zile de închidere anunțate, secțiune de Revelion, carduri cadou. Doar rezervări, fără precomandă. |

Hometown Bar-B-Que (hometownbbq.com) a fost verificat sumar: comandă prin platformă externă și catering online cu termen de 3 zile. Pitt Cue nu a fost analizat.

## 3. Tabel comparativ

| | Comandă online proprie | Precomandă dată/oră | Plată online | Landing sărbători | Limbi | Date structurate | UX mobil [P] |
|---|---|---|---|---|---|---|---|
| Petry Bistro | Nu | Nu | Nu | Nu | RO/EN (meniu HU/RO/EN) | Da (`Restaurant`) | Mediu |
| New Chicago | Nu (Wolt, Bolt Food) | Nu | Doar în platforme | Nu | RO/EN/HU/IT | Da (`Restaurant`) | Bun |
| Diavolo Grill House | Nu | Nu | Nu | Nu | Site RO; PDF RO/HU/EN | Nu (generic) | Slab |
| Franklin Barbecue | Da | Da | Da | Parțial (program) | EN | Da | Bun |
| Dinosaur Bar-B-Que | Da (platformă) | Da (formular) | Nu la pachete | Da | EN | Parțial | Bun |
| 4 Rivers | Da | Termen-limită; slot neverificat | Neverificat | Da | EN | Parțial | Bun |
| Terry Black's | Da (Toast) | Neverificat | Neverificat | Nu | EN | Nu | Bun |
| Blacklock | Nu (rezervări) | – | – | Da | EN | Parțial | Bun |

## 4. Oportunități pentru FUMURI

1. **Landing de sărbători indexabil** (`/craciun`, `/revelion`), text HTML, nu PDF sau imagine. Titlu orientativ: „Platouri de Crăciun Târgu Mureș – precomandă BBQ afumat | FUMURI”. Niciun competitor local nu are așa ceva.
2. **Precomandă cu dată și interval orar** (ridicare sau livrare), capacitate limitată pe slot, termen-limită și mesaj „în limita stocului” vizibile.
3. **Plată online** (integral sau avans) cu politică de anulare scrisă clar și confirmare prin e-mail/SMS.
4. **Platouri definite pe număr de persoane** (4/6/8/10), cu gramaj, compoziție, alergeni și preț afișat direct – fără „sunați pentru ofertă”.
5. **RO/HU/EN cu hreflang** și cuvinte-cheie maghiare („karácsonyi tál Marosvásárhely”, „BBQ Marosvásárhely”, „füstölt hús”). Doar New Chicago acoperă HU pe site.
6. **Date structurate complete:** `Restaurant` + `Menu`, `Product`/`Offer` pe fiecare platou (preț, disponibilitate, valabilitate), `FAQPage`; NAP identic pe site, Google Business și platforme.
7. **Cuvinte-cheie locale** în titluri, H1 și URL-uri: „platouri Crăciun Târgu Mureș”, „platouri Revelion Târgu Mureș”, „BBQ Târgu Mureș”, „carne afumată Târgu Mureș”, „brisket Târgu Mureș”, „coaste afumate”, „catering BBQ Târgu Mureș”, „platouri corporate”. Pe Google Business: postare-ofertă, link de comandă, program de sărbători.
8. **Viteză ca diferențiator:** meniu HTML, imagini WebP/AVIF cu `alt` descriptiv, fără PDF-uri grele (contrast cu PDF-ul de 20 MB și serverul de peste 4 s ale competitorilor).
9. **Pagină „Cum reîncălzești și servești platoul”** + cod QR în cutie – reduce întrebările și aduce trafic organic.
10. **Bloc de încredere pe landing:** program de sărbători, FAQ (livrare, zone, păstrare), numărătoare inversă până la termenul-limită, contact rapid telefon/WhatsApp.
11. **Flux B2B:** formular pentru firme (cantități mari, factură) și vouchere cadou, după modelul formularelor de ofertă și al cardurilor cadou observate.
12. **Conținut de brand:** povestea afumătorii (lemn, timp, tăieturi), ghid „câtă carne pentru câte persoane”, fotografie proprie a platourilor, colectare e-mail/SMS pentru campaniile viitoare. Canalul propriu reduce dependența de platformele de livrare.

## 5. Surse

- https://www.petrybistro.ro (și /menus, /catering, /experiences, /fresh-news)
- https://menubox.ro/petry-bistro-grill-x-wine
- https://shop.petry.ro/produse/platouri-reci-petry
- https://zilesinopti.ro/locuri/petry-bistro-grillwine/
- https://www.newchicago.ro (și /meniu, /rezervari, /evenimente-private)
- https://wolt.com/ro/rou/targu-mures/restaurant/new-chicago-67dac5e221070572d8f7ae33
- https://www.ladiavolorestaurants.ro/diavolo-grill-house/ (și /evenimente/, /meniu-diavolo-grill-house.pdf)
- https://punctul.ro/diavolo-grill-house-un-nou-local-beef-smoke-bbq-in-targu-mures-by-diavolo-grup/
- https://franklinbbq.com și https://preorder.franklinbbq.com
- https://dinosaurbarbque.com/christmas
- https://www.4rsmokehouse.com/holiday/
- https://terryblacksbbq.com/catering
- https://hometownbbq.com/order-catering-online
- https://theblacklock.com/christmas-at-blacklock/
- https://www.smokestak.co.uk/groups
