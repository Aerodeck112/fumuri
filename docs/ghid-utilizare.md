title: Ghid de utilizare
subtitle: De la prima comandă a clientului până la backup: cum se folosește platforma FUMURI, pas cu pas.
meta: restaurantfumuri.ro · FUMURI Control Center · versiunea 1.9.1 · decembrie 2026

# 1. Cum este organizată platforma

Platforma are două părți:

| Partea | Adresă | Cine o folosește |
|---|---|---|
| **Site-ul public** | `https://restaurantfumuri.ro` | clienții: văd campaniile și meniul, comandă, rezervă, cer ofertă de catering, intră în FUMURI Club |
| **FUMURI Control Center** | `https://restaurantfumuri.ro/control` | echipa restaurantului: comenzi, produse, campanii, setări |

În Control Center fiecare om are contul lui, cu unul dintre cele patru roluri:

| Rol | Ce poate face |
|---|---|
| **Proprietar** | tot, inclusiv utilizatori, securitate, mentenanță, backup și actualizări |
| **Manager** | comenzi, rezervări, catering, produse, campanii, promoții, FUMURI Club, program, clienți, conținut, plăți, setări |
| **Marketing** | produse, campanii, promoții, clienți, conținut, SEO, marketing |
| **Personal restaurant** | doar „Comenzile zilei” și rezervările |

Ghidul urmează ordinea firească: întâi ce vede clientul (capitolele 2–3), apoi configurarea (4–5), lucrul de zi cu zi (6–10) și întreținerea (11–14).

> **Unde găsești restul.** Instalarea pe hosting este în `instalare-cpanel.md`. Lista de bifat înainte de lansare este în `checklist-lansare.md` și apare și în Control Center, pe panoul principal, la „Înainte de lansare”.

# 2. Traseul clientului: de la pagină la comandă

## Pasul 1 – Alege preparatele

Clientul ajunge pe prima pagină sau direct pe pagina campaniei (`/platouri-craciun/`, `/platouri-revelion/`). De Crăciun, oferta are 13 preparate gătite la fum, grupate pe Vită, Porc, Pasăre și Pește. Fiecare are fotografie, descriere și preț – la bucată sau la kilogram. Clientul alege cantitatea (la kilogram, din 0,5 în 0,5 kg) și apasă **Adaugă în coș**.

![Pagina campaniei de Crăciun, cu preparatele grupate pe categorii, prețul la bucată sau la kilogram și butonul de adăugare în coș](img/craciun-preparate.jpg)

Platourile (campania de Revelion, de exemplu) apar cu fotografie mare, compoziție, gramaj și număr de persoane.

Coșul se deschide în dreapta, fără să schimbe pagina. De aici clientul schimbă cantitățile, scrie un cod de reducere sau merge mai departe cu **Finalizează comanda**.

## Pasul 2 – Finalizează comanda

![Pe telefon](img/m-checkout.jpg){.phone}

Pagina „Finalizează comanda” are patru părți:

1. **Când ridici comanda** – ziua și intervalul orar. Sunt afișate doar zilele campaniei; intervalele pline nu pot fi alese.
2. **Datele tale** – nume, telefon, email. Nu este nevoie de cont.
3. **Cum plătești** – plată la ridicare sau, dacă este activat, card online.
4. **Comanda ta** – produsele, reducerile aplicate și totalul.

Clientul bifează acordul cu termenii și apasă butonul **Comandă cu obligație de plată**, pe care scrie și suma. Sub buton este informat că preparatele, fiind perisabile, nu au drept de retragere de 14 zile, cu link către condițiile de anulare.

Dacă livrarea este activată în setări, apare și alegerea „Ridicare personală / Livrare”, cu adresa și taxa de livrare.

## Pasul 3 – Confirmarea

După trimitere clientul vede pagina comenzii lui, cu numărul comenzii (de forma `FM26-00012`), ziua și ora de ridicare și starea. Primește același rezumat pe email. Pagina rămâne accesibilă din linkul din email și arată mereu starea la zi.

![Pagina de confirmare a comenzii](img/comanda-confirmata.jpg){.half}

## Ce se întâmplă la plata cu cardul

1. Clientul este trimis pe pagina securizată Stripe. Datele cardului nu ajung niciodată pe site-ul FUMURI.
2. Cât durează plata, locul din interval și platourile sunt **ținute rezervate** pentru el.
3. După plată, comanda devine „Nouă” și „Achitată”, iar restaurantul primește notificarea.
4. Dacă plata nu se finalizează, rezervarea expiră singură (după aproximativ 30 de minute) și locul se eliberează. Clientul poate relua plata din pagina comenzii cât timp rezervarea este valabilă.

## Emailurile pe care le primește clientul

| Moment | Email |
|---|---|
| a trimis comanda (plată la ridicare) | confirmarea comenzii |
| a plătit cu cardul | plată confirmată |
| cu o zi înainte de ridicare (dacă ai activat reamintirea) | reamintire cu ziua, ora și suma de plată |
| comanda este gata | „comanda ta este gata” |
| comanda a fost anulată | anunț de anulare |

Textele se modifică din **Emailuri și notificări**.

# 3. Rezervări, catering și FUMURI Club – ce vede clientul

Cele trei module sunt opționale. Cât timp un modul este oprit, pagina lui nu există și nu apare în meniu.

## Rezervări de mese și evenimente – `/rezervari`

Clientul alege „Masă” sau „Eveniment”, ziua, ora și numărul de persoane, apoi își lasă datele. Primește un email de confirmare a cererii și un link cu starea rezervării, din care o poate și anula. Rezervarea devine fermă când o confirmi tu (sau automat, dacă ai ales confirmarea automată).

## Catering – `/catering`

Clientul completează tipul evenimentului, data și numărul de persoane, apoi își compune meniul din produsele alese de tine pentru catering. Vede o **estimare** calculată din prețurile reale. Trimite cererea, iar tu îi răspunzi cu o **ofertă** finală; clientul o acceptă sau o refuză din linkul primit pe email.

## FUMURI Club – `/club`

![Contul unui membru: puncte, portofel, nivel, recompense, card cadou](img/club-cont.jpg){.half}

1. **Înscriere**: nume și email, în pagina clubului sau cu bifa „Vreau să intru în FUMURI Club” la finalizarea comenzii.
2. **Intrare fără parolă**: clientul scrie emailul și primește un link valabil 30 de minute, care poate fi folosit o singură dată. Apasă linkul, apoi butonul „Intră în cont”.
3. **Puncte**: le primește când comanda devine „Finalizată”, pentru comenzile făcute cu aceeași adresă de email.
4. **În cont** vede punctele, portofelul, nivelul și cât mai are până la următorul, recompensele, cupoanele obținute, istoricul și linkul lui de recomandare.
5. **Portofelul** (cashback și carduri cadou) se folosește la plată: în pagina de finalizare a comenzii apare bifa „Folosește soldul din portofel”. Este disponibilă doar membrului intrat în cont.
6. **Card cadou**: scrie codul de pe card în cont, iar valoarea intră în portofel.

## Card cadou cumpărat online – `/card-cadou`

![Cardul cadou, așa cum îl vede cumpărătorul după plată; se poate tipări](img/card-cadou-emis.jpg){.half}

Clientul alege una dintre valorile stabilite de tine, își lasă numele și emailul, opțional numele și emailul destinatarului și un mesaj, apoi plătește cu cardul. Imediat după confirmarea plății primește codul pe email (îl primește și destinatarul, dacă a fost trecut) și îl vede pe o pagină pe care o poate tipări. Cel care primește cardul scrie codul în contul lui FUMURI Club.

# 4. Prima configurare

## Intrarea în Control Center

Deschide `https://restaurantfumuri.ro/control` și autentifică-te cu emailul și parola stabilite la instalare. După mai multe încercări greșite la rând, autentificarea se blochează temporar (15 minute).

Primul lucru de făcut: **Contul meu → Activează autentificarea în doi pași**. Scanezi codul QR cu o aplicație de autentificare (Google Authenticator, Microsoft Authenticator, Authy), scrii codul de 6 cifre și păstrezi codurile de rezervă într-un loc sigur.

## Lista „Înainte de lansare”

![Panoul principal: comenzi, încasări și lista „Înainte de lansare”](img/a-panou.jpg)

Panoul principal arată ce mai este de completat. Parcurge lista de sus în jos; fiecare rând te duce direct la pagina potrivită.

| Ce completezi | Unde |
|---|---|
| Adresa, telefonul, emailul, datele firmei, rețelele sociale | **Setări generale** |
| Pictograma oficială ANPC – SAL (apare în subsol, cu link către platforma SAL) | **Setări generale → ANPC – pictograma SAL** |
| Programul restaurantului și intervalele de ridicare | **Program restaurant** |
| Metodele de plată, livrarea, comanda minimă | **Plăți** |
| Serverul de email (SMTP) și adresa care primește comenzile | **Emailuri și notificări** |
| Paginile juridice (sunt modele – verifică-le) | **Pagini** |
| Conturi pentru colegi | **Utilizatori și roluri** |

## Emailul

În **Emailuri și notificări** alege „SMTP”, completează serverul, portul, utilizatorul și parola contului `office@restaurantfumuri.ro`, apoi apasă **Trimite email de test**. Până nu configurezi SMTP, emailurile nu pleacă – modulul Mentenanță îți semnalează acest lucru.

## Plata cu cardul (opțional)

Poți lansa doar cu **plată la ridicare**, care este activă de la început. Pentru card: în **Plăți** introduci cheile Stripe de test, creezi în contul Stripe webhook-ul indicat în pagină, apeși „Testează conexiunea”, faci o plată de probă și abia apoi treci pe cheile LIVE. Tot aici alegi plată integrală sau avans (procent).

## Conturi pentru echipă

În **Utilizatori și roluri** creezi câte un cont pentru fiecare coleg. Bucătăria și cei care predau comenzile primesc rolul **Personal restaurant**. Nu folosiți un cont comun: jurnalul de audit arată cine a făcut fiecare modificare.

# 5. Produse și campanii

## Adaugă un platou de sărbători

1. **Produse → Produs nou**.
2. Completează **Denumire**, **Categorie**, **Descriere scurtă**, **Ingrediente**, **Preț**, **Gramaj**, **Persoane (de la – până la)**.
3. La **Alergeni** bifează alergenii și apoi „Alergenii au fost confirmați de restaurant”. Până la confirmare, site-ul afișează doar ingredientele și îndeamnă clientul să sune.
4. Alege fotografia din bibliotecă sau încarcă una nouă (JPG, PNG sau WebP; site-ul creează singur variantele optimizate).
5. Lasă bifate **Activ** și **Poate fi comandat online**, apoi **Salvează produsul**.

![Lista produselor, cu filtre pentru ce mai este de completat](img/a-produse.jpg)

Câmpuri utile:

- **Stoc** – „fără evidență” sau „cu evidență” (cantitatea scade la fiecare comandă și revine la anulare).
- **Unități de capacitate** – cât „cântărește” produsul în capacitatea bucătăriei, dacă lucrezi cu o limită pe zi.
- **Exclus din promoții și cupoane** – pentru produsele care nu primesc reduceri.
- **Supliment oferit în coș** – produsul apare ca sugestie în coș (sosuri, garnituri).

Filtrele **De completat** și **Alergeni neconfirmați** arată ce produse mai au nevoie de date.

## Pregătește campania

În **Campanii sezoniere** există deja „Christmas Smokery” și „Revelion”, inactive. Deschide campania și stabilește:

- **Termen-limită pentru comenzi** – după această dată campania nu mai primește comenzi.
- **Prima zi / Ultima zi de ridicare** – doar aceste zile pot fi alese de client.
- **Titlul, textele și întrebările frecvente** ale paginii.
- **Produse în campanie** – bifează produsele, stabilește ordinea și, opțional, **stocul maxim**.

Campania de Crăciun are deja cele 13 preparate din ofertă, cu prețuri și fotografii. Înainte de a o activa, verifică datele de mai sus și confirmă alergenii fiecărui preparat (**Produse → Alergeni neconfirmați**). Preparatele la kilogram se comandă din 0,5 în 0,5 kg; regula se schimbă la fiecare produs, la **Cantități**.

Când totul este gata, bifează **Campanie activă** și **Apare în meniul site-ului**. Campania devine primul link din meniu și primul buton de pe prima pagină.

![Campaniile, cu termenul-limită, zilele de ridicare și numărul de produse](img/a-campanii.jpg){.half}

> **De reținut.** Comenzile din meniul obișnuit sunt oprite implicit: se comandă doar din campanii. Le pornești din **Setări generale → Magazin**, când vrei să vinzi și restul meniului online.

# 6. Lucrul zilnic cu comenzile

## Stările unei comenzi

| Stare | Ce înseamnă | Ce urmează |
|---|---|---|
| **Plată în așteptare** | clientul plătește cu cardul; locul este ținut rezervat | devine „Nouă” după plată sau „Expirată” dacă plata nu se face |
| **Nouă** | comandă primită | o confirmi |
| **Confirmată** | ai văzut-o și o accepți | intră în pregătire în ziua ridicării |
| **În pregătire** | se lucrează la ea | „Gata” |
| **Gata** | poate fi ridicată; clientul primește email | „Finalizată” la predare |
| **Finalizată** | predată clientului | – (aici se acordă punctele FUMURI Club) |
| **Anulată** / **Expirată** | locul și stocul au fost eliberate | – |

## Comenzi

![Lista comenzilor: căutare, filtre după stare, zi și campanie, export CSV](img/a-comenzi.jpg)

Lista se filtrează după stare, plată, ziua ridicării și campanie și se caută după nume, telefon, email sau număr. **Exportă CSV** descarcă exact ce vezi filtrat.

Deschide o comandă pentru:

- **Schimbă statusul** – cu notă opțională. Cu bifa „Trimite email clientului” pusă, clientul este anunțat când comanda este gata și când este anulată.
- **Înregistrează o încasare** – numerar, card la POS sau transfer (de exemplu restul după avans).
- **Înregistrează o rambursare**.
- **Notă internă** – vizibilă doar personalului.
- **Retrimite confirmarea pe email**.
- **Istoric** – cine și când a schimbat ceva.

![Fișa unei comenzi](img/a-comanda.jpg){.half}

**Anularea** eliberează imediat intervalul și stocul. Dacă o parte din comandă a fost plătită din portofelul FUMURI Club, suma se întoarce automat în portofel. O plată cu cardul se rambursează din contul Stripe; site-ul înregistrează singur rambursarea.

## Comenzile zilei – ecranul bucătăriei

![Pe telefon](img/m-a-azi.jpg){.phone}

**Comenzile zilei** este gândit pentru telefon sau tabletă, lângă linia de lucru. Comenzile sunt grupate pe intervale orare și fiecare are un singur buton mare pentru pasul următor:

- **Începe pregătirea**
- **Gata** – clientul este anunțat pe email
- **Predată clientului**

Pe fiecare comandă apar produsele, observațiile clientului, telefonul și suma de încasat la predare. Pagina se reîmprospătează singură.

## Lista de producție

**Listă de producție** adună, pentru ziua aleasă, totalul pe fiecare produs și împărțirea pe intervale orare. Se tipărește cu butonul **Tipărește lista**. **Centralizatorul zilnic** arată aceleași comenzi una câte una, pentru predare.

![Lista de producție pentru o zi](img/a-productie.jpg){.half}

## Rapoarte

![Rapoarte: cifre-cheie comparate cu perioada anterioară, graficul vânzărilor și cele mai vândute produse](img/a-rapoarte.jpg)

**Rapoarte** răspunde la „cât am vândut, ce și cui”. Alegi perioada și dacă zilele se numără după data comenzii sau după data ridicării. Vezi vânzările, numărul de comenzi, valoarea medie și clienții, fiecare comparată cu perioada anterioară; apoi graficul pe zile, produsele și categoriile, împărțirea pe campanie, plată și interval orar, reducerile folosite și clienții noi față de cei care revin. Zilele și produsele se exportă în CSV.

# 7. Program, intervale și capacitate

## Programul săptămânal

În **Program restaurant** stabilești, pentru fiecare zi a săptămânii, intervalele de ridicare (de exemplu 12–14, 14–16, 16–18, 18–20) și **numărul maxim de comenzi** pe interval. Tot aici sunt regulile generale: cu câte ore înainte se poate comanda și câte zile în avans.

## Capacitate și intervale – ziua de vârf

![Intervalele unei zile: câte comenzi sunt rezervate și câte mai încap](img/a-capacitate.jpg)

Pentru o zi anume poți:

- schimba **comenzile maxime** ale unui interval;
- **bloca** un interval sau toată ziua (nu mai primește comenzi, cele existente rămân);
- adăuga un interval suplimentar;
- pune o **limită de producție pe zi**, în unități de capacitate.

Contoarele arată în timp real cât este ocupat. Dacă vreodată cifrele nu se potrivesc cu comenzile, folosește **Mentenanță → Recalculează capacitatea**.

# 8. Promoții și cupoane

- **Reducerea pentru ridicare personală** – activă implicit, 5%. Schimbi procentul sau o oprești.
- **Cupoane** – cod, procent sau sumă fixă, comandă minimă, reducere maximă, perioadă, număr total de utilizări și utilizări pe client, doar la ridicare sau doar la livrare, produse ori categorii excluse.
- **Regula de cumul** – „se adună” (reducerile cumulabile se aplică una după alta) sau „doar cea mai mare”.

Un cupon folosit într-o comandă anulată revine disponibil. Cupoanele care încep cu `CLUB-` sunt create de recompensele FUMURI Club.

# 9. Rezervări și catering – administrare

## Rezervări

În **Rezervări** vezi cererile pe zile. Pentru fiecare: **Confirmă**, **Refuză** sau **Anulează**, cu un mesaj opțional pentru client. În **Setări rezervări** stabilești orele, durata unei rezervări, numărul total de locuri, mărimea maximă a unui grup, cu cât timp înainte se poate rezerva, zilele blocate și dacă rezervările se confirmă automat.

## Catering

În **Catering → Setări catering** alegi produsele din configurator, numărul minim de persoane, cu câte zile înainte se poate cere și dacă oferi livrare. Cererile apar în listă; deschizi una, scrii **prețul final** și o notă, apoi trimiți oferta. Clientul răspunde din email, iar răspunsul lui apare în fișa cererii.

# 10. FUMURI Club – administrare

Clubul este **oprit până îl activezi**. Nimic nu este prestabilit în afara numelor celor trei niveluri: toate valorile le decizi tu.

## Înainte de activare

1. **FUMURI Club → Setări și recompense**: stabilește **punctele pentru fiecare leu**, nivelurile (prag de puncte și, opțional, **cashback** în procente), bonusul de bun venit și bonusurile de recomandare. Zero înseamnă „fără”.
2. Adaugă **recompensele**: câte puncte costă, ce valoare are cuponul, comanda minimă.
3. Verifică pagina **Regulamentul FUMURI Club** din *Pagini*. Este un model și are două locuri marcate „de completat”: valabilitatea punctelor și termenul de anunțare a modificărilor.
4. Bifează **Club activ** și salvează.

![Setările clubului: reguli, niveluri și recompense](img/a-club-setari.jpg){.half}

## Cum se calculează

- Punctele se acordă o singură dată, când comanda devine **Finalizată**.
- Baza de calcul este valoarea comenzii, fără taxa de livrare și fără suma plătită din portofel.
- Cashback-ul este procentul nivelului pe care membrul îl avea **înainte** de acea comandă și intră în portofel.
- Nivelul ține cont doar de punctele câștigate din comenzi și nu scade când membrul își folosește punctele.
- Bonusul de bun venit și cel de recomandare se acordă numai după ce membrul și-a confirmat adresa, intrând o dată în cont cu linkul primit pe email.

## Carduri cadou

În **Carduri cadou** emiți între 1 și 200 de carduri cu aceeași valoare, opțional cu dată de expirare și o notă internă. Fiecare are un cod unic de forma `FMR-XXXX-XXXX-XXXX`. Exportul CSV îți dă lista pentru tipărire. Un card activ poate fi anulat; unul folosit, nu. Încasarea cardului o evidențiezi separat, la casa de marcat.

## Vânzarea online a cardurilor cadou

În **Carduri cadou → Vânzare online** bifezi „Vinde carduri cadou pe site”, scrii valorile oferite (de exemplu `100; 200; 300`) și valabilitatea în luni. Pagina `/card-cadou` apare pe site doar dacă FUMURI Club este activ și plata cu cardul este configurată. Cardul se emite singur după confirmarea plății; dacă rambursezi plata din Stripe, cardul nefolosit se anulează singur.

## Membri

Lista membrilor se caută și se exportă. În fișa unui membru vezi tot istoricul și poți face o **ajustare manuală** de puncte sau de sold (cu minus pentru scădere). Ajustarea cere un motiv și rămâne în istoric și în jurnalul de audit.

# 11. Conținut, emailuri, traduceri, marketing

| Ce vrei să schimbi | Unde |
|---|---|
| Titlul, textele și fotografiile primei pagini | **Texte prima pagină** |
| Paginile Meat Atlas, Smoke Lab, Restaurant, On Wheels (afișare) | **Texte prima pagină → Pagini de brand** |
| Termeni, confidențialitate, cookies, livrare, anulare, alergeni | **Pagini** |
| Textele emailurilor trimise clienților | **Emailuri și notificări** |
| Maghiara și engleza; orice text al interfeței | **Traduceri** |
| Titlul și descrierea din Google | **SEO** |
| Google Search Console (verificare prin etichetă sau fișier HTML) și adresa sitemap-ului | **Marketing → Google Search Console** |
| Google Tag Manager, Analytics 4, Google Ads, Meta Pixel | **Marketing** |
| Lista clienților pe segmente, fișa fiecărui client, note interne, export, ștergerea datelor la cerere | **Clienți** |
| Reamintirea ridicării și cererea de recenzie, trimise automat | **Emailuri și notificări → Emailuri automate** |
| Un mesaj către clienții cu acord de marketing, pe segmente, cu email de probă și dezabonare | **Campanii email** |

În paginile juridice, codurile `[[firma]]`, `[[cui]]`, `[[adresa]]`, `[[telefon]]`, `[[email]]` se înlocuiesc singure cu datele din Setări generale. După ce ai verificat o pagină, bifează „Am verificat conținutul”.

Scripturile de măsurare se încarcă numai după ce vizitatorul își dă acordul în fereastra de cookies.

Maghiara și engleza sunt active implicit: selectorul de limbă apare în meniu și în subsol, iar site-ul răspunde și la `/hu/` și `/en/`. Le oprești sau le pornești din **Traduceri → Limbile site-ului**.

**Site-ul este tradus complet.** Meniul, campaniile, paginile juridice, paginile de brand, prima pagină și emailurile către clienți au versiuni în maghiară și engleză. Clientul primește emailurile în limba în care a comandat; restaurantul le primește mereu în română, iar comenzile apar în Control Center cu denumirile în română.

Când adaugi sau schimbi un produs, o campanie sau o pagină, scrie și traducerea, în același formular, la „Traduceri”. Ca să nu uiți nimic, deschide **Traduceri → Ce a rămas netradus**: vezi lista, pe fiecare limbă, cu legătură spre locul unde completezi. Dacă schimbi un text în română și nu îi scrii traducerea, vizitatorul îl vede în română, nu într-o traducere veche.

# 12. Mentenanță, backup și actualizări

## Mentenanță

![Modulul Mentenanță: modul de mentenanță și verificările; mai jos în pagină sunt uneltele, întreținerea automată, jurnalele și starea sistemului](img/a-mentenanta.jpg)

- **Verificări** – o privire este de ajuns: tot ce nu este „În regulă” are scris alături ce ai de făcut (cron, backup, spațiu pe disc, rezervări neeliberate, erori recente, email).
- **Mod de mentenanță** – oprește temporar site-ul public. Scrii titlul și mesajul pe care le văd vizitatorii, apoi **Activează mentenanța**. Tu, fiind autentificat, vezi site-ul normal, cu un avertisment în josul paginii, ca să poți verifica totul înainte de redeschidere. Control Center, confirmările de plată și cron-ul merg mai departe.
- **Unelte de întreținere** – *Curățenie periodică*, *Recalculează capacitatea*, *Golește memoria temporară*, *Regenerează imaginile lipsă*, *Optimizează baza de date*, *Backup acum*.
- **Întreținere automată** – backup automat zilnic sau săptămânal (noaptea, după ora 3:00) și numărul de zile cât se păstrează jurnalele.
- **Jurnale** – le citești, le filtrezi după text (de exemplu un număr de comandă) și le descarci.
- **Starea sistemului** – versiuni, limite ale serverului și spațiul ocupat.

## Backup

**Backup → Creează backup acum** salvează baza de date și, dacă bifezi, fotografiile. **Descarcă** arhiva și păstreaz-o în afara serverului. **Restaurează acest backup** înlocuiește toate datele actuale și cere parola ta; înainte de restaurare se face automat o copie a stării curente.

## Actualizări

1. Fă un backup și descarcă-l.
2. **Actualizări → Încarcă și verifică**: alegi arhiva `FUMURI-vX.Y.Z-update.zip` primită de la dezvoltator. Sistemul îi verifică semnătura și integritatea și îți arată versiunea și noutățile.
3. **Aplică actualizarea** și scrie parola.

Pe durata actualizării site-ul intră singur în mentenanță. Dacă apare o eroare, revine automat la versiunea anterioară. Comenzile, clienții, fotografiile și setările nu sunt atinse de actualizări.

# 13. Securitate și conturi

- **Parole**: minimum 12 caractere, cu litere mici, litere mari și cifre. Fiecare om are contul lui.
- **Autentificare în doi pași**: recomandată pentru toți; o poți face obligatorie din **Securitate**.
- **Jurnal de audit** (în **Securitate**): fiecare modificare importantă, cu utilizator, dată și adresă IP.
- **Un coleg pleacă din echipă**: dezactivează-i contul din **Utilizatori și roluri**. Sesiunile lui se închid imediat.
- **Ai pierdut telefonul cu aplicația de autentificare**: folosește un cod de rezervă; proprietarul poate reseta autentificarea în doi pași a oricărui cont.
- **Cerere de ștergere a datelor** (GDPR): **Clienți → Șterge datele**. Datele personale dispar, comenzile rămân anonimizate, iar contul de club este șters.

# 14. Rutine recomandate

| Când | Ce faci | Unde |
|---|---|---|
| **În fiecare zi** (în campanie) | confirmi comenzile noi | Panou principal, Comenzi |
| | verifici locurile rămase; blochezi intervalele pline înainte de timp, dacă este nevoie | Capacitate și intervale |
| | te uiți la verificări | Mentenanță |
| **În ziua ridicării** | tipărești lista de producție; personalul lucrează din „Comenzile zilei” | Listă de producție |
| **Săptămânal** | descarci un backup cu fotografii | Backup |
| | te uiți la vânzări și la produsele care merg | Rapoarte |
| | răspunzi la rezervări și la cererile de catering | Rezervări, Catering |
| **Lunar** | optimizezi baza de date; verifici conturile active | Mentenanță, Utilizatori și roluri |
| **După campanie** | dezactivezi campania, exporți comenzile, faci backup | Campanii, Comenzi, Backup |
| **Înaintea unei actualizări** | backup manual descărcat | Backup |

# 15. Dacă ceva nu merge

| Situație | Ce verifici |
|---|---|
| Clientul nu a primit emailul | **Emailuri și notificări → jurnalul emailurilor**: a plecat? Dacă da, este în spam – verifică SPF și DKIM în cPanel. Poți retrimite confirmarea din fișa comenzii. |
| Un interval apare plin, deși nu este | **Mentenanță → Recalculează capacitatea**. Verifică și dacă există comenzi cu „Plată în așteptare” care țin locul. |
| O comandă cu cardul a rămas „Plată în așteptare” | Așteaptă expirarea (aproximativ 30 de minute) sau rulează **Curățenie periodică**. Dacă plata apare în Stripe, dar nu și pe site, verifică webhook-ul în **Plăți → Ultimele notificări primite de la Stripe**. |
| Un platou nu poate fi adăugat în coș | Produsul este **Activ** și **Poate fi comandat online**? Este bifat în campanie? Mai are stoc? A trecut termenul-limită al campaniei? |
| Campania nu apare pe site | **Campanie activă** și **Apare în meniul site-ului** sunt bifate? Perioada „Vizibilă de la / până la” include ziua de azi? |
| Clientul nu poate intra în FUMURI Club | Linkul este valabil 30 de minute și o singură dată; cel mai recent email primit este cel bun. Poate cere altul din pagina clubului. |
| Punctele nu au apărut | Punctele se acordă la starea **Finalizată**, pentru comenzile făcute cu emailul contului. Vezi fișa membrului în **FUMURI Club**. |
| Nu se încarcă o fotografie | Fișierul depășește limita serverului (vezi **Mentenanță → Starea sistemului**) sau nu este JPG, PNG ori WebP. |
| Site-ul arată o pagină de așteptare | Modul de mentenanță este activ: **Mentenanță → Dezactivează mentenanța**. |
| Ai uitat parola de proprietar | Un alt proprietar o poate schimba din **Utilizatori și roluri**. Dacă nu există altul, contactează dezvoltatorul. |
| Apare „Ceva nu a mers bine” | **Mentenanță → Jurnale**: deschide `error-…` și `php-…` și trimite ultimele linii dezvoltatorului. |

Pentru orice altceva: dezvoltatorul platformei, VITIM SRL. Telefonul restaurantului afișat pe site este `+40749841894`, iar adresa de email `office@restaurantfumuri.ro`.
