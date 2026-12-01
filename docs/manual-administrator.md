# Manualul administratorului – FUMURI Control Center

Adresă: `https://restaurantfumuri.ro/control`. Intri cu emailul și parola alese la instalare.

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

## 5. Program, intervale și capacitate

- **Program restaurant**: orarul afișat pe site și **șablonul săptămânal** al intervalelor (de exemplu 12–14, 14–16…), cu numărul maxim de comenzi pe interval. Tot aici: cu câte ore înainte se poate comanda și câte minute se păstrează o rezervare neplătită.
- **Capacitate și intervale**: pentru o zi anume poți **bloca ziua**, bloca un interval, schimba numărul de comenzi, adăuga un interval sau limita **capacitatea de producție pe zi** (în „unități”; implicit un platou = 1 unitate, sosurile = 0).
- Un interval plin dispare automat din opțiunile clientului. Nu poți seta o capacitate sub numărul comenzilor deja primite.

## 6. Promoții și cupoane

- **Reducerea pentru ridicare personală** (implicit 5%): modifici procentul sau o dezactivezi.
- **Cupoane**: cod, procent sau sumă fixă, comandă minimă, plafon maxim, perioadă, număr maxim de utilizări (total și per client), doar la ridicare / doar la livrare, produse sau categorii excluse.
- **Regula de cumul**: „se adună” (reducerile cumulabile se aplică una după alta) sau „doar cea mai mare”. Un cupon marcat necumulabil se aplică singur, numai dacă e mai avantajos pentru client.
- **Comanda minimă** se setează în **Plăți**.

## 7. Plăți

- **Plată la ridicare**: activă implicit – poți lansa fără procesator de plăți.
- **Card online (Stripe)**: introdu cheile (TEST, apoi LIVE) și creează webhook-ul indicat în pagină. Apasă „Testează conexiunea”. Cheile sunt stocate criptat și nu mai sunt afișate.
- **Plată integrală sau avans** (procent): la avans, restul se încasează la predare și se înregistrează din pagina comenzii.
- **Livrare**: activare, taxă, prag de livrare gratuită, comandă minimă, zona acoperită. Rambursul la livrare se activează separat.

O comandă cu cardul devine „Achitată” numai după confirmarea Stripe. Dacă clientul abandonează plata, rezervarea expiră și locul se eliberează.

## 8. Conținut, emailuri, SEO, marketing

- **Pagini**: termeni, confidențialitate, cookies, livrare, anulare, alergeni, informații pentru consumatori. Sunt **modele** – verifică-le și bifează „Am verificat conținutul”. Codurile `[[firma]]`, `[[cui]]`, `[[adresa]]`, `[[telefon]]` etc. se completează singure din Setări generale.
- **Texte prima pagină**: titlul, textele și fotografiile de pe prima pagină.
- **Traduceri**: activezi maghiara și engleza (adrese `/hu/`, `/en/`) și modifici orice text al interfeței. Traducerile produselor, campaniilor și paginilor se scriu în formularul fiecăruia, la „Traduceri”.
- **Emailuri și notificări**: setările SMTP, adresele care primesc comenzile noi, textele emailurilor, „Trimite email de test”, jurnalul emailurilor.
- **SEO**: titlul și descrierea primei pagini, codul Google Search Console, linkuri către sitemap și feed-ul Merchant.
- **Marketing**: Google Tag Manager, Analytics 4, Google Ads, Meta Pixel. Scripturile se încarcă doar după acordul vizitatorului.
- **Clienți**: lista clienților, export CSV, ștergerea datelor personale la cerere (comenzile rămân, anonimizate).

### Pagini de brand (din v1.3.0)
Site-ul are patru pagini noi: **Meat Atlas** (`/meat-atlas`, ilustrație interactivă a bucăților de vită), **Smoke Lab** (`/smoke-lab`, cum funcționează afumarea lentă), **Restaurant** (`/restaurant`) și **On Wheels** (`/on-wheels`). Sunt active implicit și apar în meniu și în subsol. Le poți ascunde din **Texte prima pagină → Pagini de brand**. Pagina Restaurant preia adresa, telefonul și programul din Setări generale; On Wheels afișează linkurile de social media dacă sunt completate.

## 9. Setări, securitate, backup, actualizări

- **Setări generale**: datele restaurantului și ale firmei, rețele sociale, prefixul numărului de comandă, comenzi din meniul zilnic (implicit oprite – se comandă doar din campanii), comanda de cron.
- **Securitate**: 2FA obligatoriu pentru toți utilizatorii, verificări de siguranță, **jurnalul de audit** (cine ce a modificat).
- **Backup**: „Creează backup acum” (bază de date + fotografii), **descarcă** arhiva și păstreaz-o în afara serverului. „Restaurează” înlocuiește toate datele actuale și cere parola ta. Fă un backup înainte de orice schimbare mare și săptămânal în perioada campaniei.
- **Actualizări**: încarci arhiva `FUMURI-vX.Y.Z-update.zip` primită de la dezvoltator → sistemul verifică semnătura și integritatea → „Aplică actualizarea” (cere parola). Se face backup automat, site-ul intră scurt în mentenanță, iar la orice eroare revine singur la versiunea anterioară. Comenzile, clienții, fotografiile și setările nu sunt atinse.
- **Mod de mentenanță**: oprește temporar site-ul public (administrarea rămâne accesibilă).

## 10. Întrebări frecvente

**Un client vrea să schimbe ora.** Anulează comanda (fără email) și plaseaz-o din nou împreună cu clientul, la telefon, sau notează schimbarea în nota internă dacă intervalul nou are loc.

**Am primit o plată, dar comanda apare expirată.** Plata a sosit după expirarea rezervării. Sistemul reactivează comanda automat; dacă intervalul s-a ocupat între timp, vezi un avertisment în istoricul comenzii – sună clientul.

**Vreau să opresc comenzile pentru o zi.** Capacitate și intervale → alege ziua → „Blochează ziua”.

**Un platou s-a terminat.** Campanii → Produse în campanie → pune stocul limită egal cu cantitatea vândută, sau dezactivează produsul.

**Nu sosesc emailurile.** Emailuri → „Trimite email de test”. Folosește SMTP și verifică SPF/DKIM în cPanel.

**Am uitat parola / am pierdut telefonul cu 2FA.** Un alt proprietar îți resetează parola sau 2FA din Utilizatori și roluri. Dacă ești singurul proprietar, folosește un cod de recuperare; altfel contactează dezvoltatorul.
