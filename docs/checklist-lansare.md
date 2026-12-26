# Checklist de lansare – Christmas Smokery 2026

Bifează în ordine. Punctele marcate **[obligatoriu]** blochează lansarea; aceleași puncte apar și în Control Center → Panou principal → „Înainte de lansare”.

## A. Date pe care doar restaurantul le poate furniza

Platforma nu conține date inventate. Următoarele lipsesc din materialele primite și trebuie completate:

- [x] **Preparatele de Crăciun**: cele 13 preparate din oferta restaurantului (denumiri, prețuri la bucată / la kilogram, descrieri, fotografii) sunt în campanie din v1.9.0.
- [x] **Oferta de Revelion**: preparatele de Crăciun (aceleași prețuri, la bucată și la kilogram) și trei garnituri la 200 g / porție sunt în campania de Revelion din v1.10.0.
- [ ] **[obligatoriu]** **Campania de Revelion**: termenul-limită, zilele de ridicare și activarea. → *Campanii* → „Revelion la foc mocnit”.
- [ ] **Garniturile de Revelion**: fotografie, descriere și alergeni (au fost transmise doar denumirea, gramajul și prețul). → *Produse* → filtrul „De verificat”.
- [ ] **[obligatoriu]** **Alergenii preparatelor de Crăciun**: oferta nu îi preciza. → *Produse* → filtrul „Alergeni neconfirmați” → bifează și confirmă.
- [ ] **Cantitatea minimă la kilogram** (acum 0,5 kg, în pași de 0,5 kg) – de confirmat sau schimbat. → *Produse* → produsul → „Cantități”.
- [ ] **[obligatoriu]** **Platourile de Revelion**: denumire, compoziție, gramaj, număr de persoane, preț, fotografie. În acest moment campania de Revelion conține produsele din meniul existent (Southern Combo, Smoked BBQ Ribs, Buffalo Chicken Wings, Kentucky Combo). → *Produse* → „Produs nou”, apoi *Campanii* → „Produse în campanie”.
- [ ] **[obligatoriu]** **Termenul-limită al precomenzilor și zilele de ridicare** pentru fiecare campanie. Valorile propuse (de confirmat): Crăciun – precomenzi până pe 21 decembrie ora 20:00, ridicare 23–24 decembrie; Revelion – până pe 28 decembrie ora 20:00, ridicare 30–31 decembrie. → *Campanii*.
- [ ] **[obligatoriu]** **Intervalele orare de ridicare și numărul maxim de comenzi pe interval**. Valori propuse: 12–14, 14–16, 16–18, 18–20, câte 8 comenzi. → *Program restaurant*, apoi *Capacitate și intervale* pentru zilele de vârf.
- [ ] Capacitatea de producție pe zi (opțional) și stocul maxim pe platou (opțional). → *Capacitate*, *Campanii*.
- [ ] **[obligatoriu]** **Adresa restaurantului**, coordonatele și linkul Google Maps. → *Setări generale*.
- [ ] **Programul restaurantului**. → *Program restaurant*.
- [ ] **[obligatoriu]** **Datele firmei** care operează restaurantul: denumire, CUI, nr. Registrul Comerțului, sediu (opțional capital social). Apar în subsolul site-ului. → *Setări generale*.
- [ ] **[obligatoriu]** **Pictograma ANPC – SAL** oficială încărcată; linkul către `reclamatiisal.anpc.ro` este deja în subsol. → *Setări generale → ANPC – pictograma SAL*.
- [ ] **Alergenii fiecărui preparat**. Până la confirmare, site-ul afișează ingredientele și îndeamnă clientul să sune. → *Produse* → filtrul „Alergeni neconfirmați”.
- [ ] Livrare: se oferă sau nu? Zonă, taxă, comandă minimă. Implicit este **dezactivată** (doar ridicare personală). → *Plăți*.
- [ ] Condițiile de anulare (până când se poate anula gratuit, ce se reține din avans). → *Pagini* → „Anulare și rambursare”.
- [ ] Linkurile de Facebook / Instagram / TikTok. → *Setări generale*.
- [ ] Catering (opțional, din v1.2.0): produsele din configurator, numărul minim de persoane, livrare da/nu, apoi activare. → *Catering → Setări catering*.
- [ ] FUMURI Club (opțional, din v1.4.0): puncte pentru un leu, niveluri și cashback, bonusuri, recompense; regulamentul verificat (valabilitatea punctelor), apoi activare. → *FUMURI Club → Setări și recompense*.
- [ ] Rezervări de mese (opțional, din v1.1.0): orele de rezervare și numărul de locuri, apoi activare. → *Rezervări → Setări rezervări*.

## B. Juridic **[obligatoriu]**

- [ ] Paginile **Termeni și condiții, Politica de confidențialitate, Politica de cookies, Anulare și rambursare, Livrare și ridicare, Alergeni, Informații pentru consumatori** sunt **modele**. Citește-le, adaptează-le cu un consilier juridic și bifează „Am verificat conținutul” la fiecare. → *Pagini*.
- [ ] Niciun text „[de completat]” nu mai apare pe site (apare acolo unde lipsesc datele firmei).
- [ ] Prețurile afișate includ TVA; produsele și gramajele corespund meniului în vigoare.

## C. Tehnic **[obligatoriu]**

- [ ] Site-ul răspunde pe `https://restaurantfumuri.ro`; `http://` și `www.` redirecționează corect.
- [ ] `…/storage/config.php`, `…/app/bootstrap.php` și `…/vendor/autoload.php` răspund **403**.
- [ ] `…/install/` răspunde „Aplicația este deja instalată”.
- [ ] Cron configurat (la 5 minute); în *Setări generale* apare ora ultimei rulări.
- [ ] Email prin SMTP configurat; emailul de test ajunge în Inbox (nu în spam); SPF și DKIM valide.
- [ ] Adresa care primește comenzile noi este corectă. → *Emailuri și notificări*.
- [ ] Parola contului de proprietar este unică, iar **autentificarea în doi pași** este activă. → *Contul meu*.
- [ ] Conturi separate pentru personal (rol „Personal restaurant”) – fără parole partajate. → *Utilizatori și roluri*.
- [ ] Primul **backup** creat și descărcat; copia fișierului `storage/config.php` păstrată separat.
- [ ] **Mentenanță → Verificări**: toate rândurile sunt „În regulă”; backupul automat zilnic este activat. → *Mentenanță*.

## D. Plăți

Lansarea se poate face doar cu **plată la ridicare** (activă implicit). Pentru plata cu cardul:

- [ ] Cont Stripe activat pentru firmă (verificarea contului poate dura câteva zile – începe din timp).
- [ ] În modul **TEST**: chei introduse, webhook creat în Stripe către `https://restaurantfumuri.ro/webhooks/stripe` cu evenimentele `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `charge.refunded`. → *Plăți*.
- [ ] Comandă de probă plătită cu cardul de test `4242 4242 4242 4242`: comanda devine „Achitată”, sosesc ambele emailuri.
- [ ] Plată de probă abandonată: comanda rămâne „Plată în așteptare”, apoi expiră și intervalul se eliberează.
- [ ] Trecere pe **LIVE**: chei live + webhook live; o comandă reală de valoare mică, apoi rambursată din Stripe.
- [ ] Decizie: plată integrală sau avans (procent). → *Plăți*.

## E. Probă completă a traseului clientului **[obligatoriu]**

Pe telefon, pe date mobile:

- [ ] Prima pagină → „Preparate de Crăciun” → alege un preparat la bucată și unul la kilogram (de exemplu 1,5 kg) → adaugă în coș → adaugă un sos.
- [ ] Coș → Finalizează comanda → alege ziua și ora → completează datele → trimite.
- [ ] Sosește emailul de confirmare la client și notificarea la restaurant.
- [ ] Comanda apare în *Comenzi* și în *Comenzile zilei*; se poate trece prin „În pregătire” → „Gata” → „Predată”.
- [ ] La „Gata” clientul primește email.
- [ ] *Lista de producție* și *Centralizatorul zilnic* arată corect și se tipăresc lizibil.
- [ ] Reducerea de 5% la ridicare apare în coș și în total.
- [ ] Un cupon de test funcționează; apoi șterge-l sau dezactivează-l.
- [ ] **Șterge / anulează comenzile de probă** înainte de lansare (anularea eliberează intervalele).

## F. Vizibilitate și marketing

- [ ] **Găzduire**: site-ul afișează uneori pagina „Un moment, vă rog…” (protecția anti-robot a găzduirii), cu răspuns 200. Cere furnizorului să excepteze motoarele de căutare și roboții AI verificați, apoi verifică în Search Console → „Inspectarea adresei URL” → „Testează adresa URL live” că Google vede pagina reală.
- [ ] *Setări generale*: coordonatele restaurantului, linkul Google Maps, linkurile de Facebook și Instagram (fără parametri de tip `?fbclid=`).
- [ ] Bing Webmaster Tools (import din Search Console) și Bing Places; Apple Business Connect; TripAdvisor – cu aceleași date ca pe site.
- [ ] După schimbări de meniu sau campanii: *SEO* → „Trimite adresele acum” (IndexNow).
- [ ] Google Search Console: proprietate verificată (etichetă HTML sau fișier HTML) și `sitemap.xml` trimis. → *Marketing → Google Search Console*.
- [ ] Carduri cadou online (opțional, cere FUMURI Club și plata cu cardul): valorile și valabilitatea, apoi o cumpărare de probă. → *FUMURI Club → Carduri cadou → Vânzare online*.
- [ ] Emailuri automate (opțional): reamintirea ridicării activată; pentru cererea de recenzie, linkul către pagina de recenzii. → *Emailuri și notificări → Emailuri automate*.
- [ ] Limbile site-ului: maghiara și engleza sunt active implicit și traduse complet. Deschide *Traduceri → Ce a rămas netradus* și completează ce ai adăugat tu; roagă un vorbitor nativ să citească versiunea în maghiară. → *Traduceri*.
- [ ] Google Business Profile: site-ul actualizat la `https://restaurantfumuri.ro`, link „Comandă” către `/platouri-craciun/`, program de sărbători.
- [ ] Google Tag Manager / Analytics 4 configurate; conversia „purchase” marcată ca eveniment-cheie. → *Marketing*.
- [ ] Meta Pixel (dacă se fac reclame pe Facebook/Instagram).
- [ ] Textele și fotografiile paginilor de campanie verificate (titlu, descriere, întrebări frecvente). → *Campanii*.
- [ ] Titlul și descrierea SEO ale primei pagini. → *SEO*.
- [ ] Linkurile din bio (Instagram, Facebook, TikTok) duc la `/platouri-craciun/`.

## G. În ziua lansării

- [ ] Campania de Crăciun **activată**. → *Campanii*.
- [ ] O comandă reală de test, cap-coadă, apoi anulată.
- [ ] Personalul știe unde vede comenzile (*Comenzile zilei*) și cine confirmă comenzile noi.
- [ ] Telefonul `+40749841894` este disponibil în programul afișat.

## H. După lansare

- [ ] Zilnic: verifică *Comenzi noi* și *Capacitate* (blochează intervalele sau zilele pline).
- [ ] După termenul-limită: campania nu mai primește comenzi automat; tipărește *Lista de producție* pentru fiecare zi.
- [ ] 2 ianuarie: dezactivează campaniile; fă un backup; exportă comenzile (CSV).
