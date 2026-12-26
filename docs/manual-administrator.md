# Manualul administratorului – FUMURI Control Center

Adresă: `https://restaurantfumuri.ro/control`. Intri cu emailul și parola alese la instalare.

**Pe ce ecran lucrezi.** Control Center se folosește la fel pe calculator, tabletă și telefon. Pe ecranele late meniul stă în stânga; sub 1280 px lățime (tabletă, telefon, fereastră îngustă) meniul se deschide din butonul cu trei linii din stânga sus. Tabelele cu multe coloane se pot derula lateral pe telefon.

## 1. Primii pași

1. **Panou principal → „Înainte de lansare”**: lista arată ce mai ai de completat. Punctele marcate „obligatoriu” trebuie rezolvate înainte să primești comenzi.
2. **Contul meu** (numele tău, dreapta sus): schimbă parola și activează **autentificarea în doi pași** (scanezi codul QR cu Google Authenticator / Microsoft Authenticator și păstrezi codurile de recuperare).
3. **Utilizatori și roluri**: creează câte un cont pentru fiecare coleg.

| Rol | Ce poate face |
|---|---|
| Proprietar | tot, inclusiv utilizatori, securitate, backup, actualizări |
| Manager | comenzi, produse, campanii, promoții, program, clienți, conținut, emailuri, SEO, marketing, plăți, setări |
| Marketing | produse, campanii, promoții, clienți, conținut, SEO, marketing |
| Personal restaurant | doar „Comenzile zilei” |

## 2. Lucrul zilnic cu comenzile

### Comenzile zilei (pentru bucătărie și predare)
Ecran simplu, bun pe tabletă: comenzile zilei grupate pe intervale, cu produsele scrise mare. Un singur buton pe comandă: **Începe pregătirea → Gata → Predată clientului**. La „Gata” clientul primește email. Dacă mai este ceva de încasat, suma apare pe bon. Pagina se reîmprospătează singură.

### Comenzi
Lista completă, cu căutare (număr, nume, telefon, email) și filtre (status, plată, perioadă, campanie). Din pagina unei comenzi poți:

- schimba statusul; **anularea** eliberează automat intervalul și stocul și, dacă bifezi, trimite email clientului (nota scrisă apare ca motiv);
- **înregistra o încasare** (numerar, POS, transfer) sau o **rambursare** – pentru plățile cu cardul, banii se returnează efectiv din contul Stripe;
- scrie o notă internă, retrimite confirmarea, deschide pagina clientului, tipări.

| Status | Înseamnă |
|---|---|
| Plată în așteptare | clientul a ales cardul, dar nu a plătit încă; rezervarea expiră singură |
| Nouă | comandă primită, de confirmat |
| Confirmată / În pregătire / Gata | etapele de lucru |
| Finalizată | predată clientului |
| Anulată / Expirată | nu se mai pregătește; capacitatea a fost eliberată |

### Lista de producție și centralizatorul
- **Listă de producție**: cantitățile totale pe produs pentru o zi + defalcare pe intervale. Tipărește-o pentru bucătărie.
- **Centralizator zilnic** (din Comenzi): toate comenzile unei zile, în ordinea intervalelor, cu sume de încasat și căsuță de bifat.
- **Exportă CSV**: comenzile filtrate, pentru Excel.

### Rezervări de mese și evenimente (din v1.1.0)
Modulul este **oprit** la instalare. Îl pornești din **Rezervări → Setări rezervări**:

1. Completează **orele la care se poate rezerva** (prima și ultima oră de sosire, pe zile).
2. Opțional: **numărul total de locuri** și **durata unei rezervări** – sistemul refuză automat cererile care nu mai încap. Fără acest număr, fiecare cerere așteaptă confirmarea ta.
3. Bifează „Rezervările sunt active pe site”. Apare „Rezervări” în meniu și pagina `/rezervari`.

Clientul alege masă (până la numărul maxim de persoane setat) sau **eveniment** (aniversare, corporate, botez, nuntă), ziua, ora și numărul de persoane. Primești email la fiecare cerere. În listă apeși **Confirmă** sau **Refuză** (poți scrie un mesaj pentru client – primește email), apoi **Au venit** / **Nu au venit**. Clientul își poate anula singur rezervarea din linkul primit. „Zile fără rezervări” blochează date anume (de exemplu 25 decembrie). Personalul restaurantului vede rezervările, dar nu poate schimba setările.

### Catering (din v1.2.0)
Modulul este **oprit** la instalare. Din **Catering → Setări catering**:

1. Bifează **produsele din configurator** (cele pe care le oferi la catering). Prețurile sunt cele din catalog.
2. Setează numărul minim de persoane, cu câte zile înainte se poate cere o ofertă și dacă oferi livrare la locație.
3. Bifează „Cateringul este activ pe site”. Apare „Catering” în meniu și pagina `/catering`.

Clientul alege tipul evenimentului, data, numărul de persoane și cantitățile; vede pe loc o **estimare** (total și pe persoană), calculată din prețurile de meniu. Cererea nu îl obligă la plată. Tu primești email, deschizi cererea și apeși **Trimite oferta**: scrii prețul final și detaliile (ce include, avans, anulare). Clientul primește oferta pe email și o **acceptă sau refuză** dintr-un clic; ești anunțat pe email. Poți trimite o ofertă nouă după un refuz și poți marca cererea „livrată” la final. Plata cateringului se face în afara site-ului (factură, avans), conform ofertei.

## 3. Produse, categorii, fotografii

- **Produse → Produs nou**: denumire, categorie, preț (în lei), unitate (bucată, platou, porție, kg, set), gramaj, număr de persoane, ingrediente (separate prin virgulă), fotografie.
- **Vânzare la kilogram**: unitate „kg”, pas de cantitate 0,5 (sau 0,25), cantitate minimă.
- **Stoc**: „urmărit” + cantitate – produsul nu mai poate fi comandat când stocul ajunge la zero.
- **Alergeni**: bifează alergenii și apoi „Alergenii au fost confirmați”. Doar atunci apar pe site.
- **Produs suplimentar**: bifa „extra” îl afișează la „Adaugă sosuri și garnituri”.
- **Exclus din promoții**: reducerile și cupoanele nu se aplică produsului.
- Un produs fără preț nu poate fi activat. Produsele care apar în comenzi nu se șterg, se dezactivează.
- **Opțiuni suplimentare**: grupuri de tipul „Adaugă la sandwich → Cartofi prăjiți +11 lei”, atașate produselor.
- **Fotografii**: încarci JPG/PNG/WebP (până la 12 MB); sistemul le optimizează și creează variantele pentru telefon. Completează textul alternativ (ajută la SEO și accesibilitate).

## 4. Campanii sezoniere (Crăciun, Revelion)

**Campanii → alege campania**:

- **Activă**: pornește / oprește pagina și comenzile, fără nicio modificare tehnică.
- **Termen-limită precomenzi**: după această dată și oră, pagina rămâne vizibilă, dar nu mai acceptă comenzi.
- **Zile de ridicare**: clientul poate alege doar zile din acest interval.
- **Texte**: titlul mare, subtitlul, introducerea, anunțul, informațiile de livrare, întrebările frecvente, fotografia principală și galeria.
- **Produse în campanie**: bifezi produsele, le ordonezi, marchezi „evidențiat” platourile mari și, opțional, pui un **stoc limită** (de exemplu 40 de platouri). Coloana „vândut” se actualizează singură.

Adresele paginilor: `/platouri-craciun/` și `/platouri-revelion/`.

### Oferta de Revelion (din v1.10.0)

Actualizarea 1.10.0 pune în campania de Revelion (`/platouri-revelion/`) **toate cele 13 preparate din oferta de Crăciun**, cu aceleași prețuri, la bucată și la kilogram, plus trei **garnituri de sărbători** la 200 g / porție: Iahnie de fasole în stil Chicago (19 lei), Varză călită cu bacon (19 lei) și Piure de cartofi cu usturoi copt și afumat (17 lei). În meniu și pe prima pagină campania se numește acum „Preparate de Revelion”.

**Ce ai de făcut după actualizare:**

1. **Campanii → Revelion la foc mocnit**: verifică **termenul-limită** al precomenzilor și **zilele de ridicare** (cele puse la instalare: 28 decembrie, ora 20:00; ridicare 30–31 decembrie), apoi **activează** campania, dacă nu este deja activă.
2. **Produse → filtrul „De verificat”**: cele trei garnituri nu au fotografie și descriere (restaurantul a transmis doar denumirea, gramajul și prețul). Le poți adăuga din pagina fiecărui produs; tot acolo confirmi **alergenii**.
3. Preparatele sunt aceleași produse ca la Crăciun: un preț schimbat la un preparat se vede în ambele campanii.

Actualizarea nu șterge nimic din ce ai aranjat deja: dacă ai pus singur produse în campania de Revelion sau i-ai schimbat textele, ele rămân, iar oferta se adaugă lângă ele.

### Campania de Crăciun, după sărbătoare (din v1.10.1)

Actualizarea 1.10.1 **oprește campania de Crăciun** (dacă termenul ei limită a trecut): dispare din meniu, de pe prima pagină și din harta site-ului, iar adresa `/platouri-craciun/` nu mai răspunde. Nu se șterge nimic: comenzile de Crăciun rămân în *Comenzi*, iar preparatele rămân în vânzare prin campania de Revelion. Pentru anul viitor: *Campanii* → „Christmas Smokery” → schimbi datele și bifezi din nou „Activă”.

### Oferta „Preparate de Crăciun” (din v1.9.0)

Actualizarea 1.9.0 pune în campania de Crăciun cele 13 preparate din oferta restaurantului, cu prețurile, descrierile și fotografiile lor, grupate pe **Vită, Porc, Pasăre, Pește**. Pe pagina campaniei fiecare preparat apare ca o fișă cu fotografie, descriere, preț și buton de comandă.

**Ce ai de făcut după actualizare** (în această ordine):

1. **Campanii → Christmas Smokery 2026**: verifică **termenul-limită** al precomenzilor și **zilele de ridicare**. Sunt cele puse la instalare (21 decembrie, ora 20:00; ridicare 23–24 decembrie) – schimbă-le dacă oferta are alte date.
2. **Produse → filtrul „Alergeni neconfirmați”**: bifează alergenii fiecărui preparat și marchează „alergeni confirmați”. La doradă, păstrăv și somon „pește” este deja bifat. Până confirmi, clientul vede doar trimiterea către pagina „Alergeni”.
3. Verifică preparatele vândute **la kilogram** (vezi mai jos) și stocul, dacă vrei limită.
4. Bifează **Activă** în pagina campaniei. Din acel moment campania apare în meniu ca „Preparate de Crăciun” și primește comenzi.

**Preparate la kilogram.** Antricotul, brisketul, obrăjorii, coastele, porchetta, ceafa și somonul se vând la kilogram. Clientul alege cantitatea din **0,5 în 0,5 kg, minimum 0,5 kg**, iar prețul se calculează pe loc (1,5 kg de brisket = 328,50 lei). Oferta nu preciza cantitatea minimă, așa că am pornit de la această regulă; o schimbi la fiecare produs, în **Produse → produsul → Cantități** („cantitate minimă” și „pas”). De exemplu, pentru vânzare doar la kilogram întreg pui minim 1 și pas 1. În comenzi, emailuri și listele pentru bucătărie cantitatea apare cu unitate („1,5 kg × Brisket”).

Clientul plătește pentru cantitatea comandată. Dacă bucata reală iese mai grea sau mai ușoară, diferența se rezolvă la predare, cum stabiliți voi; site-ul nu recalculează singur.

**Categorii de tip „Sezonier (doar în campanii)”.** Cele patru categorii ale ofertei au acest tip (**Categorii → Tip**). Un produs dintr-o categorie sezonieră:

- nu apare în meniul zilnic (`/meniu`);
- se poate comanda doar prin campania în care este bifat, cât timp campania primește comenzi;
- are pagină proprie doar cât campania este activă; după ce oprești campania, pagina dispare de pe site și din sitemap.

Pentru Revelion sau Paște procedezi la fel: creezi produsele într-o categorie sezonieră și le bifezi în campania respectivă. Preparatele de Crăciun pot fi bifate și în campania de Revelion, dacă oferta rămâne valabilă.

**Denumiri cu precizare în paranteză.** La „Doradă (400–600 g)” sau „Thor's Hammer (ciolan de vită, aprox. 1,8 kg)”, site-ul afișează denumirea mare și precizarea dedesubt, cu altă culoare. În comenzi rămâne denumirea întreagă.

**Fotografiile** sunt în **Fotografii**, cu numele `craciun-…`. Le înlocuiești din pagina produsului. Sunt decupate pătrat; fotografiile de brisket, coaste, doradă și somon au rezoluție mică (sub 600 px) – dacă aveți variantele originale, mai mari, merită încărcate.

**Ce nu face actualizarea:** nu activează campania, nu schimbă datele ei și nu suprascrie nimic din ce ai modificat tu. Dacă lista de produse a campaniei era încă cea pusă la instalare (platourile din meniu), ea este înlocuită cu cele 13 preparate; dacă o modificaseși sau campania avea deja comenzi, preparatele se adaugă lângă ce exista.

## 5. Program, intervale și capacitate

- **Program restaurant**: orarul afișat pe site și **șablonul săptămânal** al intervalelor (de exemplu 12–14, 14–16…), cu numărul maxim de comenzi pe interval. Tot aici: cu câte ore înainte se poate comanda și câte minute se păstrează o rezervare neplătită.
- **Capacitate și intervale**: pentru o zi anume poți **bloca ziua**, bloca un interval, schimba numărul de comenzi, adăuga un interval sau limita **capacitatea de producție pe zi** (în „unități”; implicit un platou = 1 unitate, sosurile = 0).
- Un interval plin dispare automat din opțiunile clientului. Nu poți seta o capacitate sub numărul comenzilor deja primite.

## 6. Promoții și cupoane

- **Reducerea pentru ridicare personală** (implicit 5%): modifici procentul sau o dezactivezi.
- **Cupoane**: cod, procent sau sumă fixă, comandă minimă, plafon maxim, perioadă, număr maxim de utilizări (total și per client), doar la ridicare / doar la livrare, produse sau categorii excluse.
- **Regula de cumul**: „se adună” (reducerile cumulabile se aplică una după alta) sau „doar cea mai mare”. Un cupon marcat necumulabil se aplică singur, numai dacă e mai avantajos pentru client.
- **Comanda minimă** se setează în **Plăți**.

### FUMURI Club (din v1.4.0)

Programul de fidelitate al restaurantului (acces: proprietar și manager). Este **oprit implicit**; îl pornești din **FUMURI Club → Setări și recompense**, după ce stabilești regulile. Nimic nu este prestabilit în afara denumirilor celor trei niveluri: punctele, pragurile, cashback-ul, bonusurile și recompensele le decizi tu.

**Cum funcționează pentru client**

1. Se înscrie în pagina `/club` (nume + email) sau bifează „Vreau să intru în FUMURI Club” la finalizarea comenzii.
2. Intră în cont **fără parolă**: primește pe email un link valabil 30 de minute, de unică folosință.
3. Comenzile făcute cu aceeași adresă de email îi aduc puncte **când comanda devine „Finalizată”** (nu la plasare). Comenzile anulate nu aduc puncte.
4. În cont vede punctele, portofelul, nivelul, recompensele, istoricul și linkul lui de recomandare.

**Setări**

- **Puncte pentru fiecare leu** – se calculează din valoarea comenzii, fără taxa de livrare și fără suma plătită din portofel.
- **Niveluri** – până la cinci, fiecare cu prag de puncte și, opțional, **cashback** (procent din valoarea comenzii care intră în portofelul membrului după finalizare). Nivelul ține cont doar de punctele câștigate din comenzi și nu scade când membrul își folosește punctele.
- **Bonusuri** – puncte de bun venit, puncte pentru cel care recomandă și pentru cel recomandat (la prima comandă finalizată a prietenului). 0 = fără bonus. Bonusurile se acordă numai conturilor **confirmate**, adică după ce membrul a intrat o dată în cont cu linkul primit pe email – astfel nimeni nu poate câștiga puncte înscriind adresele altora.
- **Recompense** – membrul schimbă un număr de puncte pe un **cupon de unică folosință** cu valoare fixă (cod `CLUB-…`), cu comandă minimă și termen de valabilitate. Cuponul se folosește în coș, ca orice cupon.

**Portofelul**

Soldul din portofel (cashback + carduri cadou) se folosește la plată, din pagina de finalizare a comenzii, **numai de membrul autentificat**. Suma apare în comandă ca plată parțială („Portofel FUMURI Club”); dacă acoperă toată comanda, nu se mai cere plata cu cardul. La anularea sau expirarea comenzii, suma se întoarce automat în portofel.

**Carduri cadou**

În **FUMURI Club → Carduri cadou** emiți carduri cu valoare fixă (1–200 odată), opțional cu dată de expirare și notă internă. Fiecare card are un cod unic `FMR-XXXX-XXXX-XXXX`. Membrul scrie codul în contul lui, iar valoarea intră în portofel. Un card activ poate fi anulat; unul folosit, nu. Lista se exportă în CSV (pentru tipărire). Încasarea cardului o evidențiezi separat, la casa de marcat.

**Membri**

Lista membrilor (căutare, export CSV) și fișa fiecăruia, cu istoricul complet. **Ajustarea manuală** adaugă sau scade puncte ori sold (cu minus), cere un motiv și rămâne în istoricul membrului și în jurnalul de audit. Ștergerea datelor unui client din **Clienți** șterge și contul lui de club.

**Înainte de activare**: verifică pagina **Regulamentul FUMURI Club** (în *Pagini*) – este un model și are două locuri marcate „[de completat de administrator]” (valabilitatea punctelor, termenul de anunțare a modificărilor).

## 7. Plăți

- **Plată la ridicare**: activă implicit – poți lansa fără procesator de plăți.
- **Card online (Stripe)**: introdu cheile (TEST, apoi LIVE) și creează webhook-ul indicat în pagină. Apasă „Testează conexiunea”. Cheile sunt stocate criptat și nu mai sunt afișate.
- **Plată integrală sau avans** (procent): la avans, restul se încasează la predare și se înregistrează din pagina comenzii.
- **Livrare**: activare, taxă, prag de livrare gratuită, comandă minimă, zona acoperită. Rambursul la livrare se activează separat.

O comandă cu cardul devine „Achitată” numai după confirmarea Stripe. Dacă clientul abandonează plata, rezervarea expiră și locul se eliberează.

## 8. Conținut, emailuri, SEO, marketing

- **Pagini**: termeni, confidențialitate, cookies, livrare, anulare, alergeni, informații pentru consumatori. Sunt **modele** – verifică-le și bifează „Am verificat conținutul”. Codurile `[[firma]]`, `[[cui]]`, `[[adresa]]`, `[[telefon]]` etc. se completează singure din Setări generale.
- **Texte prima pagină**: titlul, textele și fotografiile de pe prima pagină.
- **Traduceri**: activezi maghiara și engleza (adrese `/hu/`, `/en/`), vezi **ce a rămas netradus** și modifici orice text al interfeței. Traducerile produselor, campaniilor și paginilor se scriu în formularul fiecăruia, la „Traduceri”. Detalii mai jos, la „Site-ul în maghiară și engleză”.
- **Emailuri și notificări**: setările SMTP, adresele care primesc comenzile noi, textele emailurilor, „Trimite email de test”, jurnalul emailurilor.
- **SEO**: titlul și descrierea primei pagini, codul Google Search Console, linkuri către sitemap și feed-ul Merchant.
- **Marketing**: Google Tag Manager, Analytics 4, Google Ads, Meta Pixel. Scripturile se încarcă doar după acordul vizitatorului.
- **Clienți**: lista clienților, export CSV, ștergerea datelor personale la cerere (comenzile rămân, anonimizate).

### Pagini de brand (din v1.3.0)
Site-ul are patru pagini noi: **Meat Atlas** (`/meat-atlas`, ilustrație interactivă a bucăților de vită), **Smoke Lab** (`/smoke-lab`, cum funcționează afumarea lentă), **Restaurant** (`/restaurant`) și **On Wheels** (`/on-wheels`). Sunt active implicit și apar în meniu și în subsol. Le poți ascunde din **Texte prima pagină → Pagini de brand**. Pagina Restaurant preia adresa, telefonul și programul din Setări generale; On Wheels afișează linkurile de social media dacă sunt completate.

### Site-ul în maghiară și engleză (din v1.8.0)

Site-ul vine cu traduceri pentru tot ce a fost instalat odată cu el: meniul (categorii, denumiri, descrieri, ingrediente), campaniile, paginile juridice și de informare, paginile de brand (Meat Atlas, Smoke Lab, Restaurant, On Wheels), prima pagină, cei 14 alergeni, textele alternative ale fotografiilor și emailurile către clienți.

**Ce faci când adaugi sau schimbi ceva**

| Ai schimbat | Unde scrii traducerea |
|---|---|
| Un produs, o categorie, o opțiune, o campanie, o pagină | în formularul lui, la „Traduceri (maghiară, engleză)” |
| Textele primei pagini | **Texte prima pagină → Traducerile acestor texte** |
| Un email către clienți | **Emailuri → șablonul respectiv → Versiunile în maghiară și engleză** |
| O recompensă FUMURI Club | **FUMURI Club → Setări → Recompense**, câmpurile „Denumire (HU)” și „Denumire (EN)” |
| Un buton, o etichetă, un mesaj | **Traduceri → Textele site-ului** |

**Traduceri → Ce a rămas netradus** arată, pe fiecare limbă, conținutul care pare scris doar în română, cu legătură directă spre formularul unde îl traduci. Denumirile care rămân la fel în orice limbă (de exemplu „Mojito”) nu apar în listă.

**Reguli pe care le aplică site-ul**

- Dacă schimbi un text în română, traducerea lui implicită nu se mai afișează: clientul vede textul nou în română până scrii tu traducerea. Așa nu apare niciodată o traducere a unui text vechi (important mai ales la ingrediente).
- Butonul „Aplică din nou traducerile implicite” completează doar ce lipsește. Nu modifică nimic din ce ai scris tu.
- Clientul primește emailurile în limba în care a comandat. Restaurantul primește mereu emailurile în română.
- În comandă, produsele se păstrează cu denumirea în română, pentru bucătărie. Clientul le vede traduse în pagina comenzii și în emailuri.
- Pe paginile juridice traduse apare o notă că versiunea de referință este cea în română. Textul notei se schimbă din **Traduceri → Pagini de conținut**.
- În maghiară, prețurile se afișează în „lej”.

Traducerile în maghiară sunt făcute cu grijă, dar merită citite o dată de un vorbitor nativ, mai ales denumirile de tranșare din Meat Atlas și paginile juridice.

### Carduri cadou vândute online (din v1.7.0)

În **FUMURI Club → Carduri cadou → Vânzare online** pornești vânzarea pe site, în pagina `/card-cadou`. Tu stabilești **valorile oferite** (de exemplu 100; 200; 300 lei) și **valabilitatea** în luni.

- Clientul alege valoarea, își lasă numele și emailul, opțional numele și emailul destinatarului și un mesaj, apoi **plătește cu cardul** (Stripe).
- Cardul se emite **abia după confirmarea plății**: codul ajunge pe email la cumpărător (și la destinatar, dacă a fost trecut) și apare pe o pagină care se poate tipări.
- Destinatarul folosește codul în contul lui FUMURI Club; valoarea intră în portofel și se scade la plata comenzilor.
- Dacă rambursezi plata din contul Stripe, cardul nefolosit este **anulat** automat. Dacă fusese deja folosit, rămâne folosit și apare o notă în jurnalul de plăți, ca să corectezi manual soldul membrului.

Vânzarea online are nevoie de FUMURI Club activ și de plata cu cardul configurată. Cardurile vândute online apar în aceeași listă cu cele emise de tine, marcate „online”.

### Campanii de email (din v1.7.0)

**Campanii email** (în meniul „Conținut”) trimite un mesaj clienților care au bifat acordul pentru comunicări comerciale.

1. **Campanie nouă**: scrii subiectul și textul (HTML simplu; `{{first_name}}` pune prenumele clientului) și alegi segmentul: toți cei cu acord, noi, fideli, inactivi sau membri de club.
2. **Email de probă**: îl primești exact cum îl vor vedea clienții.
3. **Trimite campania**: cere parola ta, pentru că nu poate fi retrasă. Mesajele pleacă în loturi (implicit 30 la fiecare rulare cron), ca să nu depășească limitele hostingului.

Fiecare mesaj are antetul FUMURI și un **link de dezabonare**. Acordul este verificat din nou în momentul trimiterii: cine s-a dezabonat între timp este sărit. O campanie în curs poate fi oprită; una trimisă poate fi copiată într-o ciornă nouă.

### Rapoarte (din v1.6.0)

**Rapoarte** (proprietar și manager) arată vânzările pentru perioada aleasă: azi, ultimele 7 sau 30 de zile, luna, anul, următoarele 30 de zile sau un interval ales. Zilele se pot număra după **data comenzii** sau după **data ridicării** (util pentru precomenzi).

- **Cifre-cheie**: vânzări, număr de comenzi, valoarea medie, clienți – fiecare comparată cu perioada anterioară de aceeași lungime; apoi încasat, de încasat la predare, reduceri acordate, porții vândute, comenzi anulate și expirate.
- **Graficul** vânzărilor pe zile (pe săptămâni sau luni la intervale lungi), cu tabelul aferent.
- **Produse și categorii**, **campanie**, **metodă de plată**, **mod de predare**, **interval orar**, **reduceri folosite**.
- **Clienți** noi și care revin, cei mai buni clienți; **FUMURI Club** (puncte, cashback, portofel), dacă este activ.
- **Export CSV** pentru zile și pentru produse.

Se numără comenzile noi, confirmate, în pregătire, gata și finalizate. Cele anulate și expirate apar separat și nu intră în vânzări.

### Fișa clientului (din v1.6.0)

În **Clienți**, numele duce la **fișa clientului**: date de contact, număr de comenzi, total și valoare medie, toate comenzile, rezervările și cererile de catering, contul FUMURI Club, preparatele comandate cel mai des, ultimele emailuri trimise și o **notă internă**. Lista se filtrează pe **segmente** calculate din comenzi: noi, fideli (3 comenzi sau mai multe), inactivi (fără comandă de 90 de zile), membri de club. Exportul CSV respectă filtrul.

Acordul de marketing îl dă doar clientul (bifa de la comandă). Din fișă îl poți **retrage** la cererea lui; nu îl poți acorda în locul lui.

### Emailuri automate (din v1.6.0)

În **Emailuri și notificări → Emailuri automate** (oprite până le activezi):

- **Reamintirea ridicării** – cu o zi înainte, după ora aleasă, clientul primește ziua și intervalul, produsele și suma de plată. Este un mesaj despre comanda lui, deci nu depinde de acordul de marketing.
- **Cererea de recenzie** – la numărul de ore ales după finalizarea comenzii, doar clienților cu acord de marketing, cel mult o dată la 180 de zile, cu link de dezabonare. Are nevoie de linkul către pagina ta de recenzii (de exemplu din Google Business Profile).

Fiecare email se trimite o singură dată per comandă și are nevoie de sarcina cron. Textele se modifică la „Șabloane de email”.

### Conformitate: subsol, ANPC, comanda cu obligație de plată (din v1.5.0)

- **Datele firmei** (denumire, CUI, nr. Registrul Comerțului, sediu, opțional capital social) se completează în **Setări generale → Datele firmei** și apar singure în subsolul fiecărei pagini și în paginile juridice.
- **Pictograma ANPC – SAL**: în **Setări generale → ANPC – pictograma SAL** încarci pictograma oficială. Apare în subsol la 250 px lățime, cu link către platforma `reclamatiisal.anpc.ro`. Până o încarci, în același loc apare o variantă text cu același link. Platforma europeană SOL a fost desființată în 2025, deci nu mai are pictogramă.
- **Butonul de comandă** este etichetat „Comandă cu obligație de plată”, iar sub el clientul este informat că preparatele, fiind perisabile, nu au drept de retragere de 14 zile, cu link către pagina **Anulare și rambursare**.
- Paginile juridice rămân **modele**: verifică-le cu un consilier juridic.

### SEO și asistenții AI (din v1.11.0)

Pagina **SEO** din Control Center are acum trei lucruri noi:

- **Asistenții AI** (ChatGPT, Gemini, Perplexity, Claude, Copilot): alegi dacă roboții lor pot citi site-ul. Lasă „Permite tuturor” dacă vrei ca restaurantul să poată fi recomandat și citat de ei.
- **Adrese utile**: `llms.txt` și `llms-full.txt` – rezumatul restaurantului și meniul cu prețuri, în text simplu, pentru asistenții AI. Se actualizează singure, în română, maghiară și engleză.
- **Anunță motoarele de căutare**: după ce schimbi meniul, prețurile sau pornești o campanie, apasă „Trimite adresele acum”. Bing (și, prin el, Copilot și în parte ChatGPT) află imediat. Google citește în continuare harta site-ului din Search Console.

Pe prima pagină și la Contact apare secțiunea **Întrebări frecvente**. Răspunsurile nu se scriu de mână: vin din *Setări generale* (adresă, telefon, link de hartă), *Program restaurant*, categoriile din meniu și campania deschisă. Dacă schimbi programul, se schimbă și răspunsul.

Ce merită completat în *Setări generale* pentru rezultate mai bune: **coordonatele** (latitudine și longitudine, din Google Maps → clic dreapta pe locație), **linkul Google Maps** și linkurile de **Facebook / Instagram**.

Adresa cu `www` trimite acum automat la adresa principală a site-ului, ca Google să vadă o singură variantă a fiecărei pagini.

### Decor de iarnă (din v1.11.0)

*Setări generale → Decor de sezon*: bifa „Decor de iarnă pe site (ninsoare)” și data până la care se afișează. Actualizarea îl pornește până la **15 ianuarie**; după această dată dispare singur. Vizitatorii îl pot opri din subsolul site-ului, iar pe paginile de coș și de plată nu ninge.

### Google Search Console și sitemap (din v1.5.0)

În **Marketing → Google Search Console** verifici proprietatea site-ului prin una dintre metode:

- **Etichetă HTML** – lipești eticheta `<meta>` primită de la Google; site-ul o pune în toate paginile;
- **Fișier HTML** – scrii doar numele fișierului (`google….html`); nu îl încarci pe server, site-ul răspunde singur la adresa lui.

După verificare, trimite în Search Console → *Sitemaps* adresa afișată acolo (`…/sitemap.xml`). Sitemap-ul se actualizează singur și include versiunile pe limbi.

### Limbile site-ului

Selectorul de limbă (RO · HU · EN) apare în meniu și în subsol când sunt active cel puțin două limbi. Din v1.5.0 maghiara și engleza sunt active implicit; le oprești sau le pornești din **Traduceri → Limbile site-ului**. Din v1.8.0 site-ul vine tradus complet: vezi „Site-ul în maghiară și engleză”.

## 9. Setări, securitate, backup, actualizări

- **Setări generale**: datele restaurantului și ale firmei, rețele sociale, prefixul numărului de comandă, comenzi din meniul zilnic (implicit oprite – se comandă doar din campanii), comanda de cron.
- **Securitate**: 2FA obligatoriu pentru toți utilizatorii, verificări de siguranță, **jurnalul de audit** (cine ce a modificat).
- **Backup**: „Creează backup acum” (bază de date + fotografii), **descarcă** arhiva și păstreaz-o în afara serverului. „Restaurează” înlocuiește toate datele actuale și cere parola ta. Fă un backup înainte de orice schimbare mare și săptămânal în perioada campaniei.
- **Actualizări**: încarci arhiva `FUMURI-vX.Y.Z-update.zip` primită de la dezvoltator → sistemul verifică semnătura și integritatea → „Aplică actualizarea” (cere parola). Se face backup automat, site-ul intră scurt în mentenanță, iar la orice eroare revine singur la versiunea anterioară. Comenzile, clienții, fotografiile și setările nu sunt atinse.

### Mentenanță (din v1.4.0)

Modulul **Mentenanță** (doar pentru proprietar) adună tot ce ține de întreținerea site-ului:

- **Mod de mentenanță** – oprește temporar site-ul public. Vizitatorii văd o pagină de așteptare cu titlul și mesajul scrise de tine (răspuns 503, ca Google să revină mai târziu). Tu, fiind autentificat, vezi site-ul normal, cu un avertisment jos, și poți verifica totul înainte de redeschidere. Control Center, confirmările de plată Stripe și sarcina cron continuă să funcționeze. (În timpul unei actualizări sau restaurări, mentenanța pornește singură și oprește și cron-ul, până la final.)
- **Verificări** – starea pe scurt: drepturi de scriere, structura bazei de date, cron, vechimea ultimului backup, spațiul pe disc, rezervări neplătite neeliberate, erori din ultimele 24 de ore, email, installer. Tot ce nu este „În regulă” are scris alături ce ai de făcut.
- **Unelte de întreținere** – *Curățenie periodică* (ce face și cron-ul), *Recalculează capacitatea* (dacă locurile afișate nu se potrivesc cu comenzile), *Golește memoria temporară*, *Regenerează imaginile lipsă*, *Optimizează baza de date*, *Backup acum*.
- **Întreținere automată** – backup automat al bazei de date, zilnic sau săptămânal, făcut noaptea (după ora 3:00) prin cron; se păstrează ultimele 8 backupuri automate (separat de cele făcute înaintea actualizărilor). Tot aici alegi câte zile se păstrează jurnalele (30–730).
- **Jurnale** – citești, filtrezi după text (de exemplu un număr de comandă) și descarci jurnalele: `php-…` (erori PHP), `error-…` (erori ale aplicației), `payments-…` (plăți), `mail-…` (emailuri).
- **Starea sistemului** – versiuni (FUMURI, PHP, baza de date), limite ale serverului, spațiu ocupat de baza de date, fotografii, backupuri și jurnale.

**Rutină recomandată**: zilnic în campanie – uită-te la *Verificări*; săptămânal – descarcă un backup cu fotografii din **Backup**; lunar – *Optimizează baza de date*; înainte de orice actualizare – backup manual.

## 10. Întrebări frecvente

**Un client vrea să schimbe ora.** Anulează comanda (fără email) și plaseaz-o din nou împreună cu clientul, la telefon, sau notează schimbarea în nota internă dacă intervalul nou are loc.

**Am primit o plată, dar comanda apare expirată.** Plata a sosit după expirarea rezervării. Sistemul reactivează comanda automat; dacă intervalul s-a ocupat între timp, vezi un avertisment în istoricul comenzii – sună clientul.

**Vreau să opresc comenzile pentru o zi.** Capacitate și intervale → alege ziua → „Blochează ziua”.

**Un platou s-a terminat.** Campanii → Produse în campanie → pune stocul limită egal cu cantitatea vândută, sau dezactivează produsul.

**Nu sosesc emailurile.** Emailuri → „Trimite email de test”. Folosește SMTP și verifică SPF/DKIM în cPanel.

**Am uitat parola / am pierdut telefonul cu 2FA.** Un alt proprietar îți resetează parola sau 2FA din Utilizatori și roluri. Dacă ești singurul proprietar, folosește un cod de recuperare; altfel contactează dezvoltatorul.
