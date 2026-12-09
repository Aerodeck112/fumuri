/**
 * Continutul ghidului ilustrat: capturile (ordinea de aici este ordinea in care se fac) si paginile.
 *
 * O captura:  { img, ctx, url, h, top, off, prep, after, addr, items, cap }
 *   ctx    pub (vizitator), guest (pagina de autentificare), adm (panou), mob / madm (telefon)
 *   items  [selector, pozitia numarului, 'Nume', 'Explicatie'] – selector CSS sau card:Titlu, head:Titlu, btn:Text, text:Text
 *   pozitii: tl tr bl br l r t b c
 */
const DAY = '2026-12-23'; // zi de ridicare din campania de Craciun, cu comenzi demonstrative
const SITE = 'restaurantfumuri.ro';
const S = {};
const list = [];
const shot = (img, o) => { const s = { img, ...o }; if (s.addr === undefined && typeof s.url === 'string') s.addr = SITE + s.url.replace(/\?.*$/, ''); list.push(s); S[img] = s; return s; };
const side = (p) => `.side a[href="/control/${p}"]`;

// ---------------------------------------------------------------- site public

shot('coperta-site', { url: '/', wait: 700 });
shot('site-acasa', {
  url: '/', h: 860, wait: 700,
  items: [
    ['header .site-nav', 'bl', 'Meniul site-ului', 'campania activă este primul link; urmează Meniu, paginile de brand, Rezervări, Catering, Club și Contact'],
    ['header a[href="/hu/"]', 'b', 'Limba', 'site-ul există în română, maghiară (HU) și engleză (EN)'],
    ['.header-phone', 'b', 'Telefonul restaurantului', 'pe telefon, o atingere pornește apelul'],
    ['.cart-button[data-cart-open]', 'b', 'Coșul', 'arată câte produse sunt în coș și îl deschide în dreapta paginii'],
    ['.hero__actions', 'tl', 'Butoanele principale', 'primul duce la campania activă, al doilea la meniu'],
  ],
});
shot('site-meniu', {
  url: '/meniu', h: 540, top: '.cat-nav', off: 150,
  items: [
    ['.cat-nav', 'tl', 'Categoriile', 'un clic sare la categoria aleasă'],
    ['.menu-row', 'tl', 'Un preparat', 'fotografie, denumire, descriere scurtă, gramaj'],
    ['.menu-row__price', 'r', 'Prețul și semnul +', 'produsele cu + pot fi comandate online acum'],
  ],
});
shot('site-produs', {
  url: '/produs/southern-combo', h: 860, w: 80,
  items: [
    ['.product__media', 'tl', 'Fotografia', 'cea aleasă în panou, la produs'],
    ['.price--lg', 'l', 'Prețul', 'cu unitatea: platou, porție, bucată sau kilogram'],
    ['.add--full', 'tl', 'Cantitatea și „Adaugă în coș”', 'apar la produsele care pot fi comandate online'],
    ['.product__section', 'tl', 'Ingrediente și alergeni', 'alergenii apar doar după ce restaurantul i-a confirmat'],
  ],
});
shot('site-campanie', {
  url: '/platouri-craciun/', h: 940, wait: 700, top: '.hero__facts', off: 760,
  items: [
    ['.hero--campaign h1', 'tl', 'Titlul campaniei', 'se scrie în panou, la Campanii sezoniere'],
    ['.hero__facts', 'tl', 'Datele importante', 'până când se primesc comenzi și în ce zile se ridică'],
    ['.countdown', 'tr', 'Numărătoarea inversă', 'timpul rămas până la termenul-limită'],
  ],
});
shot('site-preparate', {
  addr: SITE + '/platouri-craciun/', h: 940, top: '.dishes__title', off: 86,
  items: [
    ['.dishes__title', 'l', 'Categoria', 'preparatele sunt grupate: Vită, Porc, Pasăre, Pește'],
    ['.dish', 'tl', 'Preparatul', 'fotografie, denumire, descriere și preț – la bucată sau la kilogram'],
    ['.dish .stepper, .dish [data-inc]', 'b', 'Cantitatea', 'la kilogram se alege din 0,5 în 0,5 kg'],
    ['.dish button[type=submit]', 'b', 'Adaugă în coș', 'produsul intră în coș, fără ca pagina să se schimbe'],
  ],
  after: async (page) => {
    const brisket = 'form[data-add][data-name^="Brisket"]';
    await page.click(brisket + ' [data-inc]'); await page.click(brisket + ' [data-inc]');
    await page.click(brisket + ' button[type=submit]');
    await page.waitForSelector('#cart-drawer .cart-line', { state: 'visible' });
    await page.click('#cart-drawer .icon-btn[data-cart-close]'); await page.waitForTimeout(500);
    await page.click('form[data-add][data-name^="Pui întreg"] button[type=submit]');
    await page.waitForTimeout(900);
  },
});
shot('site-cos-lateral', {
  addr: SITE + '/platouri-craciun/', h: 620, wait: 600,
  items: [
    ['#cart-drawer .cart-line', 'l', 'Produsele din coș', 'cantitatea se schimbă cu + și −; „Scoate din coș” elimină produsul'],
    ['#cart-drawer .drawer__foot .totals', 'l', 'Totalul', 'cu reducerile aplicate automat'],
    ['#cart-drawer a.btn--primary', 'l', 'Finalizează comanda', 'duce direct la pagina de comandă'],
    ['#cart-drawer a.drawer__link', 'l', 'Vezi coșul', 'pagina coșului, unde se scrie și codul de reducere'],
  ],
});
shot('site-cos', {
  url: '/cos', h: 660,
  items: [
    ['main .cart-line', 'tl', 'Produsele', 'cantitate, preț și total pe fiecare rând'],
    ['.coupon', 'tl', 'Cod de reducere', 'clientul scrie cuponul și apasă „Aplică”'],
    ['.cart-side .totals', 'tl', 'Sumarul', 'subtotal, reduceri și totalul de plată'],
    ['main a.btn--lg[href="/comanda"]', 'l', 'Finalizează comanda', ''],
  ],
});
shot('site-comanda-1', {
  url: '/comanda', h: 900,
  prep: async (page) => {
    await page.click(`label:has(input[name="_day"][value="${DAY}"])`);
    await page.waitForTimeout(400);
    await page.click('label:has(input[name="slot_id"][value="2"])');
    await page.fill('input[name="name"]', 'Maria Popescu');
    await page.fill('input[name="phone"]', '0740 123 456');
    await page.fill('input[name="email"]', 'maria.popescu@example.com');
    await page.fill('textarea[name="notes"]', 'Comandă de test pentru ghid.');
    await page.evaluate(() => { document.activeElement && document.activeElement.blur(); scrollTo(0, 0); });
  },
  items: [
    ['.daypick', 'tl', 'Ziua ridicării', 'apar doar zilele în care campania se ridică'],
    ['.slotpick', 'tl', 'Intervalul orar', 'un interval plin nu mai poate fi ales'],
    ['card:Datele tale', 'tl', 'Datele clientului', 'nume, telefon și email; nu este nevoie de cont'],
    ['.checkout__side', 'tl', 'Comanda ta', 'produsele, reducerile și totalul rămân la vedere'],
  ],
});
shot('site-comanda-2', {
  addr: SITE + '/comanda', h: 760, top: 'head:Cum plătești', off: 400,
  prep: async (page) => {
    await page.check('input[name="payment_method"]'); await page.check('input[name="terms"]');
    await page.evaluate(() => document.activeElement && document.activeElement.blur());
  },
  items: [
    ['card:Cum plătești', 'tl', 'Metoda de plată', 'plată la ridicare; plata cu cardul apare după ce este configurată în panou'],
    ['.consents', 'tl', 'Acordurile', 'termenii sunt obligatorii; ofertele pe email și înscrierea în club sunt opționale'],
    ['[data-submit]', 'tl', 'Comandă cu obligație de plată', 'pe buton scrie și suma'],
  ],
  after: async (page, st) => {
    await Promise.all([page.waitForURL(/\/comanda\/[a-f0-9]{40}/, { timeout: 20000 }), page.click('[data-submit]')]);
    st.token = page.url().split('/').pop();
  },
});
shot('site-confirmare', {
  addr: SITE + '/comanda/…', h: 760, wait: 600,
  items: [
    ['.order-head__num', 'l', 'Numărul comenzii', 'de forma FM26-00012; clientul îl spune la ridicare'],
    ['.progress', 'tl', 'Starea comenzii', 'se actualizează când o schimbi din panou'],
    ['.order-when', 'tl', 'Când și de unde ridică', ''],
    ['.mini-lines--lg', 'tl', 'Ce a comandat', 'produsele, reducerile și totalul'],
  ],
});
shot('site-rezervari', {
  url: '/rezervari', h: 640, top: '.choices', off: 190,
  items: [
    ['.choices', 'l', 'Masă sau eveniment', 'clientul alege tipul rezervării'],
    ['.contact__form', 'tr', 'Formularul', 'ziua, ora, numărul de persoane și datele de contact'],
  ],
});
shot('site-catering', {
  url: '/catering', h: 620, top: '.step', off: 150,
  items: [
    ['.step', 'tl', 'Evenimentul', 'tipul, data și numărul de persoane'],
    ['.cat-group', 'tl', 'Meniul', 'clientul alege din produsele puse de tine în configurator'],
    ['.checkout__side', 'tl', 'Estimarea', 'calculată din prețurile reale; oferta finală o trimiți tu'],
  ],
});
shot('site-club', {
  url: '/club', h: 660, wait: 600, top: '.steps', off: 430,
  items: [
    ['btn:Intră în club', 'b', 'Intră în club', 'înscriere cu nume și email'],
    ['btn:Am deja cont', 'b', 'Am deja cont', 'intrare fără parolă: link pe email, valabil 30 de minute, o singură dată'],
    ['.steps', 'tl', 'Cum funcționează', 'pașii, nivelurile și recompensele vin din setările clubului'],
  ],
});
shot('site-card-cadou', {
  url: '/card-cadou', h: 520, top: '.gift__amounts', off: 150,
  items: [
    ['.gift__amounts', 'tl', 'Valoarea cardului', 'una dintre valorile stabilite în panou'],
    ['text:Cum funcționează', 'l', 'Cum funcționează', 'după plata cu cardul, codul sosește pe email și poate fi tipărit'],
  ],
});
shot('tel-acasa', { ctx: 'mob', url: '/', wait: 700, cap: '**Prima pagină.** Meniul se deschide din butonul cu trei linii; coșul rămâne mereu sus.' });
shot('tel-campanie', { ctx: 'mob', url: '/platouri-craciun/', top: '.dishes__title', off: 70, cap: '**Campania.** Preparatele vin unul sub altul, cu butonul de adăugare în coș la fiecare.' });
shot('tel-comanda', {
  ctx: 'mob', url: '/platouri-craciun/', cap: '**Finalizarea comenzii.** Aceiași pași ca pe calculator: ziua, intervalul, datele, plata.',
  prep: async (page, st, base) => {
    await page.click('form[data-add][data-name^="Pui întreg"] button[type=submit]'); await page.waitForTimeout(700);
    await page.goto(base + '/comanda', { waitUntil: 'load' });
  },
});

// ---------------------------------------------------------------- panou

shot('panou-login', {
  ctx: 'guest', url: '/control/login', h: 600, addr: SITE + '/control',
  items: [
    ['input[name=email]', 'l', 'Email', 'adresa contului tău din panou'],
    ['input[name=password]', 'l', 'Parolă', 'minimum 12 caractere, cu litere mici, litere mari și cifre'],
    ['form button[type=submit]', 'l', 'Intră în cont', 'dacă ai activat autentificarea în doi pași, urmează codul de 6 cifre'],
  ],
});
shot('coperta-panou', { ctx: 'adm', url: '/control', h: 760 });
shot('panou-principal', {
  ctx: 'adm', url: '/control', h: 940,
  items: [
    ['.side', 'tr', 'Meniul panoului', 'toate secțiunile, grupate; pe ecrane înguste se deschide din butonul cu trei linii'],
    ['.stats', 'tl', 'Cifrele zilei', 'comenzi noi, în pregătire, de ridicat astăzi; dedesubt – vânzările și încasările'],
    ['card:Capacitate de producție', 'tl', 'Capacitate rămasă', 'câte comenzi mai încap, pe zile și pe intervale'],
    ['card:Înainte de lansare', 'tl', 'Înainte de lansare', 'ce mai este de completat; fiecare rând duce la pagina potrivită'],
    ['.top__right', 'bl', 'Contul tău', '„Vezi site-ul”, numele tău (deschide „Contul meu”) și „Ieșire”'],
  ],
});
shot('panou-profil', {
  ctx: 'adm', url: '/control/profil', h: 760,
  items: [
    ['card:Datele contului', 'tl', 'Datele contului', 'numele, emailul și rolul tău'],
    ['card:Schimbă parola', 'tl', 'Schimbă parola', 'cere parola actuală; minimum 12 caractere'],
    ['card:Autentificare în doi pași', 'tl', 'Autentificare în doi pași', 'scanezi codul QR cu aplicația de autentificare și păstrezi codurile de rezervă'],
  ],
});
shot('panou-comenzi', {
  ctx: 'adm', url: '/control/comenzi', h: 880,
  prep: async (page, st) => { st.orderId = await page.evaluate(() => { const a = document.querySelector('table a[href*="/control/comenzi/"]'); return a ? a.getAttribute('href').split('/').pop() : ''; }); },
  items: [
    ['.filters', 'tl', 'Căutare și filtre', 'după număr, nume, telefon, email; după status, plată, ziua ridicării și campanie'],
    ['btn:Centralizator zilnic', 't', 'Centralizator zilnic', 'comenzile unei zile, una câte una, pentru predare'],
    ['btn:Listă de producție', 't', 'Listă de producție', 'totalul pe fiecare produs, pentru bucătărie'],
    ['btn:Exportă CSV', 't', 'Exportă CSV', 'descarcă exact ce vezi filtrat'],
    ['tbody tr', 'l', 'O comandă', 'număr, ridicare, client, produse, status, plată și total; un clic pe număr deschide fișa'],
  ],
});
shot('panou-comanda-1', {
  ctx: 'adm', url: (s) => '/control/comenzi/' + s.orderId, addr: SITE + '/control/comenzi/…', h: 800,
  items: [
    ['.main .badge', 'b', 'Starea comenzii și a plății', 'aici: „Nouă” și „Neachitată”'],
    ['card:Produse', 'tl', 'Produse', 'ce a comandat clientul, reducerile, totalul și restul de plată'],
    ['card:Ridicare personală', 'tl', 'Ridicare', 'ziua și intervalul alese de client'],
    ['card:Client', 'tl', 'Client', 'nume, telefon, email; de aici retrimiți confirmarea pe email'],
    ['card:Observațiile clientului', 'tl', 'Observațiile clientului', 'ce a scris clientul la comandă'],
    ['btn:Tipărește', 't', 'Tipărește', 'fișa comenzii, pe hârtie'],
  ],
});
shot('panou-comanda-2', {
  ctx: 'adm', addr: SITE + '/control/comenzi/…', h: 800, top: 'card:Schimbă statusul', off: 80,
  items: [
    ['card:Schimbă statusul', 'tl', 'Schimbă statusul', 'câte un buton pentru fiecare pas; poți adăuga o notă'],
    ['text:Trimite email clientului', 'l', 'Trimite email clientului', 'cu bifa pusă, clientul este anunțat la „gata” și la anulare'],
    ['card:Plăți', 'tl', 'Plăți', 'ce s-a încasat până acum'],
    ['card:Înregistrează o încasare', 'tl', 'Înregistrează o încasare', 'suma și cum s-a plătit: numerar, card la POS sau transfer'],
    ['card:Notă internă', 'tl', 'Notă internă', 'o vede doar echipa'],
    ['card:Istoric', 'tl', 'Istoric și emailuri trimise', 'cine și când a schimbat ceva; ce emailuri au plecat'],
  ],
});
shot('panou-azi', {
  ctx: 'adm', url: '/control/azi?zi=' + DAY, h: 900,
  items: [
    ['.day-nav', 'tl', 'Ziua', 'sari la azi sau la o zi cu comenzi; „Arată și predatele” le afișează și pe cele finalizate'],
    ['.slot-head', 'l', 'Intervalul orar', 'comenzile sunt grupate după ora ridicării'],
    ['.ticket', 'tl', 'O comandă', 'numărul, clientul, telefonul, produsele și suma de încasat'],
    ['.ticket button[type=submit]', 'b', 'Pasul următor', 'un singur buton mare: „Începe pregătirea”, „Gata”, „Predată clientului”'],
  ],
});
shot('panou-productie', {
  ctx: 'adm', url: '/control/comenzi/productie?zi=' + DAY, h: 900,
  items: [
    ['.main table', 'tl', 'Totalul pe produs', 'cantitatea de pregătit în ziua aleasă și în câte comenzi apare'],
    ['head:Pe intervale orare', 'l', 'Pe intervale orare', 'aceleași cantități, împărțite după ora ridicării'],
    ['btn:Tipărește lista', 't', 'Tipărește lista', 'pentru bucătărie'],
  ],
});
shot('panou-capacitate', {
  ctx: 'adm', url: '/control/capacitate?zi=' + DAY, h: 980,
  items: [
    ['.stats', 'tl', 'Cifrele zilei', 'comenzi, locuri rezervate, unități de producție'],
    ['card:Intervalele zilei', 'tl', 'Intervalele zilei', 'câte comenzi sunt rezervate; schimbi „Comenzi maxime” sau bifezi „Blocat”, apoi „Salvează”'],
    ['card:Adaugă un interval', 'tl', 'Adaugă un interval în această zi', 'pentru zilele de vârf'],
    ['card:Setările zilei', 'tl', 'Setările zilei', 'blochezi toată ziua sau pui o limită de producție'],
  ],
});
shot('panou-program', {
  ctx: 'adm', url: '/control/program', h: 640,
  items: [
    ['card:Programul restaurantului', 'tl', 'Programul restaurantului', 'orarul afișat în subsol, pe pagina de contact și în Google'],
    ['card:Reguli de comandă', 'tl', 'Reguli de comandă', 'timpul minim de pregătire, zilele în avans, rezervarea temporară la plata online'],
  ],
});
shot('panou-program-2', {
  ctx: 'adm', addr: SITE + '/control/program', h: 560, top: 'card:Intervale de ridicare', off: 80,
  items: [
    ['card:Intervale de ridicare', 'tl', 'Intervale de ridicare și livrare', 'pe fiecare zi a săptămânii, cu numărul maxim de comenzi'],
    ['card:Adaugă un interval', 'tl', 'Adaugă un interval', 'ziua, ora de început, ora de sfârșit, comenzile maxime'],
  ],
});
shot('panou-produse', {
  ctx: 'adm', url: '/control/produse', h: 700,
  items: [
    ['.tabs', 'tl', 'Filele', '„De completat” și „Alergeni neconfirmați” arată ce produse mai au nevoie de date'],
    ['.filters', 'tl', 'Caută', 'după denumire sau categorie'],
    ['btn:Produs nou', 't', 'Produs nou', 'deschide formularul gol'],
    ['tbody tr:has(a)', 'l', 'Un produs', 'fotografie, denumire, preț, gramaj, stoc și stare'],
    ['btn:Editează', 'r', 'Editează / Dezactivează', 'deschizi formularul sau scoți produsul de pe site'],
  ],
});
shot('panou-produs-1', {
  ctx: 'adm', url: '/control/produse/1', addr: SITE + '/control/produse/…', h: 900,
  items: [
    ['card:Date de bază', 'tl', 'Date de bază', 'denumire, adresă, categorie, descriere scurtă, descriere, ingrediente'],
    ['card:Vizibilitate și vânzare', 'tl', 'Vizibilitate și vânzare', '„Activ”, „Poate fi comandat online”, „Recomandat pe prima pagină”, „Supliment oferit în coș”, „Exclus din promoții și cupoane”'],
    ['card:Fotografie', 'tl', 'Fotografie', 'alegi din bibliotecă sau încarci una nouă'],
    ['.form-actions--sticky button[type=submit]', 't', 'Salvează produsul', 'bara rămâne mereu jos, la vedere'],
  ],
});
shot('panou-produs-2', {
  ctx: 'adm', addr: SITE + '/control/produse/…', h: 760, top: 'card:Preț și cantitate', off: 80,
  items: [
    ['card:Preț și cantitate', 'tl', 'Preț și cantitate', 'prețul, unitatea, gramajul, numărul de persoane'],
    ['card:Stoc și limite', 'tl', 'Stoc și limite de comandă', 'fără evidență sau cu evidență; unități de capacitate'],
  ],
});
shot('panou-produs-3', {
  ctx: 'adm', addr: SITE + '/control/produse/…', h: 720, top: 'card:Alergeni', off: 80,
  items: [
    ['card:Alergeni', 'tl', 'Alergeni', 'bifezi ce conține produsul'],
    ['text:Alergenii au fost confirmați', 'l', 'Alergenii au fost confirmați de restaurant', 'abia după această bifă alergenii apar pe site'],
    ['card:Campanii', 'tl', 'Campanii', 'în ce campanii se vinde produsul'],
  ],
});
shot('panou-produs-4', {
  ctx: 'adm', addr: SITE + '/control/produse/…', h: 540, top: 'card:Traduceri', off: 90,
  prep: async (page) => { await page.evaluate(() => document.querySelectorAll('details').forEach((d) => { const s = d.querySelector('summary'); if (s && /Traduceri/.test(s.textContent)) d.open = true; })); },
  items: [
    ['card:Traduceri', 'tl', 'Traduceri', 'denumirea și textele produsului în maghiară și engleză'],
  ],
});
shot('panou-fotografii', {
  ctx: 'adm', url: '/control/fotografii', h: 860,
  items: [
    ['card:Încarcă fotografii', 'tl', 'Încarcă fotografii', 'una sau mai multe; JPG, PNG sau WebP – limita de mărime este scrisă sub câmp'],
    ['.tabs', 'tl', 'Filele', 'toate, cele de catalog, cele ale site-ului'],
    ['.media-item', 'tl', 'O fotografie', 'se alege apoi din formularul produsului, al campaniei sau al paginii'],
  ],
});
shot('panou-campanii', {
  ctx: 'adm', url: '/control/campanii', h: 440,
  items: [
    ['tbody tr', 'l', 'O campanie', 'starea, termenul-limită pentru comenzi, zilele de ridicare, numărul de produse și de comenzi'],
    ['btn:Campanie nouă', 't', 'Campanie nouă', 'pentru o altă ocazie'],
  ],
});
shot('panou-campanie-1', {
  ctx: 'adm', url: '/control/campanii', addr: SITE + '/control/campanii/…', h: 760,
  prep: async (page) => { await page.click('tbody tr a[href*="/control/campanii/"]'); await page.waitForLoadState('load'); },
  items: [
    ['card:Date generale', 'tl', 'Date generale', 'denumirea, adresa paginii și tema vizuală'],
    ['card:Partea de sus', 'tl', 'Partea de sus a paginii', 'titlul, textul și fotografia mare'],
    ['card:Stare', 'tl', 'Stare', '„Campanie activă” și „Apare în meniul site-ului”'],
    ['card:Perioade', 'tl', 'Perioade', 'termenul-limită pentru comenzi, prima și ultima zi de ridicare'],
  ],
});
shot('panou-campanie-2', {
  ctx: 'adm', addr: SITE + '/control/campanii/…', h: 620, top: 'card:Produsele campaniei', off: 80,
  items: [
    ['card:Produsele campaniei', 'tl', 'Produsele campaniei', 'bifa „În campanie” pune produsul în vânzare'],
    ['text:Ordine', 't', 'Ordine', 'numerele mici apar primele'],
    ['text:Stoc limitat', 't', 'Stoc limitat', 'numărul maxim care se poate vinde; gol = nelimitat'],
    ['text:Vândut', 't', 'Vândut', 'se actualizează singur, din comenzi'],
  ],
});
shot('panou-promotii', {
  ctx: 'adm', url: '/control/promotii', h: 690, top: 'card:Regula folosită acum', off: 110,
  items: [
    ['card:Regula folosită acum', 'tl', 'Regula folosită acum', '„Reducerile cumulabile se adună” sau „Se aplică doar cea mai mare reducere”'],
    ['card:Promoții automate', 'tl', 'Promoții automate', 'se aplică singure, fără cod – de exemplu reducerea pentru ridicare personală'],
    ['card:Promoție nouă', 'tl', 'Promoție nouă', 'formularul pentru o reducere automată nouă'],
  ],
});
shot('panou-cupoane', {
  ctx: 'adm', addr: SITE + '/control/promotii', h: 500, top: 'head:Cupoane', off: 100,
  items: [
    ['card:Cupoane', 'tl', 'Cupoane', 'codurile existente, cu numărul de utilizări'],
    ['card:Cupon nou', 'tl', 'Cupon nou', 'cod, valoare, comandă minimă, perioadă, număr de utilizări'],
  ],
});
shot('panou-rezervari', {
  ctx: 'adm', url: '/control/rezervari', h: 900,
  items: [
    ['.stats', 'tl', 'De confirmat', 'câte cereri așteaptă răspunsul tău'],
    ['card:Următoarele rezervări', 'tl', 'Următoarele rezervări', 'cererile, pe zile; le confirmi, le refuzi sau le anulezi'],
    ['card:Setări rezervări', 'tl', 'Setări rezervări', '„Rezervările sunt active pe site”, cereri pentru evenimente, confirmare automată'],
    ['card:Ore la care', 'tl', 'Ore la care se poate rezerva', 'prima și ultima oră de sosire, pe fiecare zi'],
  ],
});
shot('panou-catering', {
  ctx: 'adm', url: '/control/catering', h: 820,
  items: [
    ['.tabs', 'tl', 'Stările cererilor', 'cerere nouă, ofertă trimisă, acceptată, refuzată, anulată, livrată'],
    ['.main table', 'tl', 'Cererile', 'data evenimentului, persoane, client, estimare; un clic pe dată deschide cererea'],
    ['card:Setări catering', 'tl', 'Setări catering', '„Cateringul este activ pe site”, numărul minim de persoane, cu câte zile înainte'],
    ['card:Produse în configurator', 'tl', 'Produse în configurator', 'ce produse poate alege clientul'],
  ],
});
shot('panou-club', {
  ctx: 'adm', url: '/control/club', h: 600,
  items: [
    ['.tabs', 'tl', 'Filele clubului', 'membri, carduri cadou, setări și recompense'],
    ['.stats', 'tl', 'Cifrele clubului', 'membri, puncte în conturi, sold în portofele, carduri nefolosite'],
    ['.main table', 'tl', 'Membrii', '„Deschide” arată fișa, cu istoricul și ajustarea manuală'],
  ],
});
shot('panou-club-setari', {
  ctx: 'adm', url: '/control/club/setari', h: 520,
  items: [
    ['text:Club activ', 'l', 'Club activ', 'pornește pagina clubului, înscrierea și acordarea punctelor'],
    ['card:Reguli', 'tl', 'Reguli', 'puncte pentru fiecare leu, punctele de bun venit și de recomandare, valabilitatea cupoanelor'],
  ],
});
shot('panou-club-setari-2', {
  ctx: 'adm', addr: SITE + '/control/club/setari', h: 840, w: 80, top: 'card:Niveluri', off: 90,
  items: [
    ['card:Niveluri', 'tl', 'Niveluri', 'pragul de puncte și cashback-ul fiecărui nivel'],
    ['card:Recompense', 'tl', 'Recompense', 'câte puncte costă și ce cupon primește membrul'],
  ],
});
shot('panou-carduri', {
  ctx: 'adm', url: '/control/club/carduri', h: 900,
  items: [
    ['.main table', 'tl', 'Cardurile', 'codul, valoarea, starea, data expirării; „Anulează” oprește un card activ'],
    ['btn:Exportă toate cardurile', 'b', 'Exportă toate cardurile (CSV)', 'lista pentru tipărire'],
    ['card:Vânzare online', 'tl', 'Vânzare online', '„Vinde carduri cadou pe site”, valorile oferite și valabilitatea'],
    ['card:Emite carduri cadou', 'tl', 'Emite carduri cadou', 'între 1 și 200 de carduri cu aceeași valoare'],
  ],
});
shot('panou-clienti', {
  ctx: 'adm', url: '/control/clienti', h: 860,
  items: [
    ['.filters', 'tl', 'Caută și filtrează', 'după nume, email, telefon; după acordul de marketing și segment'],
    ['btn:Exportă CSV', 't', 'Exportă CSV', 'lista filtrată'],
    ['tbody tr', 'l', 'Un client', 'câte comenzi are, cât a cheltuit, ultima comandă, acordul de marketing'],
    ['btn:Fișa clientului', 'l', 'Fișa clientului', 'istoricul lui și notele interne'],
    ['btn:Șterge datele', 'l', 'Șterge datele', 'la cererea clientului (GDPR)'],
  ],
});
shot('panou-rapoarte', {
  ctx: 'adm', url: '/control/rapoarte', h: 980,
  items: [
    ['.filters', 'tl', 'Perioada', 'intervalul și dacă zilele se numără după data comenzii sau a ridicării; exporturile CSV'],
    ['.stats', 'tl', 'Cifrele-cheie', 'vânzări, comenzi, valoarea medie a comenzii, clienți'],
    ['card:Vânzări pe zi', 'tl', 'Vânzări pe zi', 'graficul perioadei alese'],
  ],
});
shot('panou-pagini', {
  ctx: 'adm', url: '/control/pagini', h: 500,
  items: [
    ['tbody tr', 'l', 'O pagină', 'titlul, adresa, tipul și starea; „de verificat” dispare după ce bifezi că ai verificat-o'],
    ['btn:Modifică', 'b', 'Modifică', 'deschide textul paginii și traducerile'],
    ['btn:Adaugă o pagină', 't', 'Adaugă o pagină', 'o pagină nouă de informații'],
  ],
});
shot('panou-continut', {
  ctx: 'adm', url: '/control/continut', h: 540,
  items: [
    ['card:Partea de sus', 'tl', 'Partea de sus a paginii', 'titlul principal, textul de sub titlu și imaginea principală'],
    ['card:Secțiunea', 'tl', 'Secțiunea „Povestea”', 'titlul, textul și imaginea'],
  ],
});
shot('panou-traduceri', {
  ctx: 'adm', url: '/control/traduceri', h: 940,
  items: [
    ['card:Limbile site-ului', 'tl', 'Limbile site-ului', 'pornești sau oprești maghiara și engleza'],
    ['card:Ce a rămas netradus', 'tl', 'Ce a rămas netradus', 'lista pe fiecare limbă, cu legătură spre locul unde completezi'],
  ],
});
shot('panou-emailuri', {
  ctx: 'adm', url: '/control/emailuri', h: 940,
  items: [
    ['card:Trimiterea emailurilor', 'tl', 'Trimiterea emailurilor', 'la „Metoda de trimitere” alegi „SMTP”'],
    ['card:Date SMTP', 'tl', 'Date SMTP', 'serverul, portul, criptarea, utilizatorul și parola contului de email'],
    ['card:Email de test', 'tl', 'Email de test', 'verifici pe loc dacă emailurile pleacă'],
  ],
});
shot('panou-seo', {
  ctx: 'adm', url: '/control/seo', h: 520,
  items: [
    ['card:Titluri și descriere', 'tl', 'Titluri și descriere', 'cum apare prima pagină în Google'],
    ['card:Adrese utile', 'tl', 'Adrese utile', 'harta site-ului (sitemap), robots.txt și feedul de produse'],
  ],
});
shot('panou-marketing', {
  ctx: 'adm', url: '/control/marketing', h: 560,
  items: [
    ['.stats', 'tl', 'Acorduri', 'câți clienți au acord de marketing și starea măsurării'],
    ['card:Google', 'tl', 'Coduri de măsurare', 'Google Tag Manager, Analytics 4, Google Ads, Meta Pixel'],
    ['card:Google Search Console', 'tl', 'Google Search Console', 'verificarea proprietății și sitemap-ul'],
  ],
});
shot('panou-newsletter', {
  ctx: 'adm', url: '/control/newsletter', h: 760,
  items: [
    ['btn:Campanie nouă', 't', 'Campanie nouă', 'subiect, text și segmentul de clienți'],
    ['.stats', 'tl', 'Segmentele', 'câți clienți cu acord de marketing sunt în fiecare'],
    ['.main table', 'tl', 'Campaniile', 'ciorne și campanii trimise, cu numărul de emailuri'],
  ],
});
shot('panou-plati', {
  ctx: 'adm', url: '/control/plati', h: 800,
  items: [
    ['card:Cum primește clientul', 'tl', 'Cum primește clientul comanda', 'ridicare personală și, dacă livrați, livrare la adresă'],
    ['card:Cum plătește clientul', 'tl', 'Cum plătește clientul', 'la ridicare, la livrare, card online'],
    ['card:Plata online', 'tl', 'Plata online', 'toată suma sau avans, în procente; comanda minimă'],
    ['card:Livrare', 'tl', 'Livrare', 'taxa, pragul de livrare gratuită, zona'],
  ],
});
shot('panou-stripe', {
  ctx: 'adm', addr: SITE + '/control/plati', h: 780, top: 'card:Stripe', off: 80,
  items: [
    ['text:Mod de lucru', 'l', 'Mod de lucru', 'TEST – plăți de probă, fără bani reali; LIVE – plăți reale'],
    ['card:Chei de TEST', 'tl', 'Chei de TEST', 'cheia secretă și secretul webhook-ului, din contul Stripe'],
    ['card:Chei LIVE', 'tl', 'Chei LIVE', 'le introduci abia după ce proba a mers'],
  ],
});
shot('panou-setari', {
  ctx: 'adm', url: '/control/setari', h: 700,
  items: [
    ['card:Restaurantul', 'tl', 'Restaurantul', 'numele, telefonul, emailul și adresa afișate pe site'],
    ['card:Datele firmei', 'tl', 'Datele firmei', 'denumirea, CUI, Registrul Comerțului, sediul – apar în subsol și în paginile juridice'],
    ['.form-actions--sticky button[type=submit]', 't', 'Salvează setările', 'bara rămâne mereu jos'],
  ],
});
shot('panou-setari-2', {
  ctx: 'adm', addr: SITE + '/control/setari', h: 620, top: 'card:Magazin', off: 80,
  items: [
    ['card:Magazin', 'tl', 'Magazin', '„Permite comenzi din meniul zilnic, nu doar din campanii”; prefixul numerelor de comandă'],
    ['card:ANPC', 'tl', 'ANPC – pictograma SAL', 'pictograma oficială din subsol'],
  ],
});
shot('panou-utilizatori', {
  ctx: 'adm', url: '/control/utilizatori', h: 640,
  items: [
    ['card:Conturi', 'tl', 'Conturi', 'colegii, rolul fiecăruia, starea contului și dacă folosesc doi pași'],
    ['card:Adaugă un utilizator', 'tl', 'Adaugă un utilizator', 'nume, email, rol și parolă'],
    ['card:Ce poate face fiecare rol', 'tl', 'Ce poate face fiecare rol', 'tabelul drepturilor, pe secțiuni'],
  ],
});
shot('panou-securitate', {
  ctx: 'adm', url: '/control/securitate', h: 560,
  items: [
    ['card:Starea instalării', 'tl', 'Starea instalării', 'ce este în regulă și ce trebuie rezolvat pe server'],
    ['card:Autentificare în doi pași obligatorie', 'tl', 'Doi pași, obligatoriu', 'ceri tuturor conturilor al doilea pas'],
  ],
});
shot('panou-mentenanta', {
  ctx: 'adm', url: '/control/mentenanta', h: 690,
  items: [
    ['card:Mod de mentenanță', 'tl', 'Mod de mentenanță', 'scrii titlul și mesajul pentru vizitatori, apoi „Activează mentenanța”'],
    ['card:Verificări', 'tl', 'Verificări', 'tot ce nu este „În regulă” are scris alături ce ai de făcut'],
  ],
});
shot('panou-mentenanta-2', {
  ctx: 'adm', addr: SITE + '/control/mentenanta', h: 700, top: 'card:Unelte de întreținere', off: 80,
  items: [
    ['card:Unelte de întreținere', 'tl', 'Unelte de întreținere', 'fiecare pornește cu „Rulează”'],
    ['card:Întreținere automată', 'tl', 'Întreținere automată', 'backup automat și păstrarea jurnalelor'],
    ['card:Jurnale', 'tl', 'Jurnale', 'le citești, le filtrezi și le descarci'],
  ],
});
shot('panou-backup', {
  ctx: 'adm', url: '/control/backup', h: 600,
  items: [
    ['card:Arhive pe server', 'tl', 'Arhive pe server', '„Descarcă”, „Restaurează”, „Șterge”'],
    ['card:Creează un backup', 'tl', 'Creează un backup', 'baza de date și, dacă bifezi, fotografiile'],
  ],
});
shot('panou-actualizari', {
  ctx: 'adm', url: '/control/actualizari', h: 570,
  items: [
    ['card:Versiune instalată', 'tl', 'Versiune instalată', ''],
    ['card:Instalează o actualizare', 'tl', 'Instalează o actualizare', 'alegi arhiva primită de la dezvoltator, apoi „Încarcă și verifică”'],
  ],
});
shot('tel-panou', { ctx: 'madm', url: '/control', cap: '**Panoul principal.** Meniul se deschide din butonul cu trei linii, din stânga sus.' });
shot('tel-azi', { ctx: 'madm', url: '/control/azi?zi=' + DAY, cap: '**Comenzile zilei.** Ecranul de lucru al bucătăriei: un buton mare pentru pasul următor.' });
shot('tel-comanda-panou', { ctx: 'madm', url: (s) => '/control/comenzi/' + s.orderId, cap: '**Fișa comenzii.** Aceleași date și aceleași butoane ca pe calculator.' });

// ---------------------------------------------------------------- pagini

const parts = () => [
  {
    no: 'I', title: 'Site-ul public', sub: 'Ce vede și ce face clientul: de la prima pagină până la confirmarea comenzii.',
    pages: [
      { title: 'Prima pagină', intro: 'Aici ajung cei mai mulți vizitatori. De sus în jos: meniul, campania de sezon, povestea restaurantului, preparatele recomandate și subsolul.',
        blocks: [
          { shot: S['site-acasa'] },
          { title: 'Mai jos în pagină', list: [
            '**Campaniile de sezon** – câte un cartonaș pentru fiecare campanie activă.',
            '**Povestea** – textul și fotografia se schimbă din panou, la **Texte prima pagină**.',
            '**Preparatele recomandate** – produsele bifate „Recomandat pe prima pagină”.',
            '**Subsolul** – datele firmei, programul, paginile juridice și pictogramele ANPC. Datele vin din **Setări generale** și **Program restaurant**.',
          ] },
          { tip: 'Tot ce vezi pe site – texte, prețuri, fotografii, program – se schimbă din panou, fără programator. Partea a II-a arată unde.', kind: 'retine' },
        ] },
      { title: 'Meniul și pagina produsului', intro: 'Meniul arată toate produsele active, pe categorii. Fiecare produs are și pagina lui.',
        blocks: [
          { shot: S['site-meniu'] },
          { shot: S['site-produs'] },
          { tip: 'Comenzile din meniul obișnuit sunt oprite la început: se comandă doar din campanii. Le pornești din **Setări generale → Magazin**, când vrei să vinzi online și restul meniului.', kind: 'retine' },
        ] },
      { title: 'Pagina campaniei', intro: 'Fiecare campanie de sezon are pagina ei, cu adresă proprie – de Crăciun, `/platouri-craciun/`. De aici se comandă.',
        blocks: [
          { shot: S['site-campanie'] },
          { title: 'Ce mai este pe pagină', list: [
            '**Preparatele**, grupate pe categorii – de aici se adaugă în coș (pagina următoare).',
            '**Textele, galeria și întrebările frecvente** ale campaniei – le scrii în panou, în formularul campaniei.',
            'Butonul de telefon – pentru cine preferă să comande prin apel.',
          ] },
          { tip: 'După termenul-limită campania nu mai primește comenzi. Termenul și zilele de ridicare se stabilesc în panou, la **Campanii sezoniere → Perioade**.', kind: 'retine' },
        ] },
      { title: 'Alegerea preparatelor', intro: 'Mai jos în pagina campaniei: preparatele. Clientul alege cantitatea și apasă „Adaugă în coș”.',
        blocks: [
          { shot: S['site-preparate'] },
          { tip: 'Preparatele vândute la kilogram se comandă din 0,5 în 0,5 kg, iar prețul din coș se calculează pe loc. Cele la bucată se adaugă cu un singur clic.', kind: 'retine' },
          { tip: 'Până confirmi alergenii unui preparat, site-ul nu îi afișează și îndeamnă clientul să întrebe restaurantul. Confirmă-i din panou, la fiecare produs.', kind: 'atentie' },
        ] },
      { title: 'Coșul', intro: 'După „Adaugă în coș”, coșul se deschide în dreapta, fără ca pagina să se schimbe. Clientul poate continua cumpărăturile sau poate merge la comandă.',
        blocks: [
          { shot: S['site-cos-lateral'] },
          { shot: S['site-cos'] },
        ] },
      { title: 'Finalizarea comenzii – ziua, ora, datele', intro: 'Pagina „Finalizează comanda” se completează de sus în jos. Clientul nu are nevoie de cont.',
        blocks: [
          { shot: S['site-comanda-1'] },
          { tip: 'Zilele și intervalele vin din panou: zilele – din campanie (**Prima zi / Ultima zi de ridicare**), intervalele – din **Program restaurant** și **Capacitate și intervale**.', kind: 'retine' },
          { tip: 'Dacă livrarea este activată în **Plăți**, deasupra apare și alegerea „Ridicare personală / Livrare”, cu adresa și taxa de livrare.' },
        ] },
      { title: 'Finalizarea comenzii – plata și trimiterea', intro: 'Ultimul pas: metoda de plată, acordurile și butonul de trimitere.',
        blocks: [
          { shot: S['site-comanda-2'] },
          { title: 'Ce se întâmplă la plata cu cardul', steps: [
            'Clientul este trimis pe pagina securizată Stripe. Datele cardului nu ajung niciodată pe site-ul FUMURI.',
            'Cât durează plata, locul din interval și produsele sunt **ținute rezervate** pentru el.',
            'După plată, comanda devine „Nouă” și „Achitată”, iar restaurantul primește notificarea.',
            'Dacă plata nu se finalizează, rezervarea expiră singură după aproximativ 30 de minute și locul se eliberează.',
          ] },
          { tip: 'Sub buton, clientul este informat că preparatele, fiind perisabile, nu au drept de retragere de 14 zile, cu link către condițiile de anulare.', kind: 'retine' },
        ] },
      { title: 'Confirmarea comenzii', intro: 'Imediat după trimitere, clientul vede pagina comenzii lui. Primește același rezumat pe email, iar pagina rămâne accesibilă din linkul din email.',
        blocks: [
          { shot: S['site-confirmare'] },
          { table: [['Moment', 'Emailul primit de client'],
            ['A trimis comanda (plată la ridicare)', 'confirmarea comenzii'],
            ['A plătit cu cardul', 'plată confirmată'],
            ['Cu o zi înainte de ridicare', 'reamintire cu ziua, ora și suma de plată (dacă ai activat reamintirea)'],
            ['Comanda este gata', '„comanda ta este gata”'],
            ['Comanda a fost anulată', 'anunț de anulare']], cls: 'wrap' },
          { tip: 'Restaurantul primește și el un email la fiecare comandă nouă. Textele emailurilor se schimbă din **Emailuri și notificări**.' },
        ] },
      { title: 'Rezervări și catering', intro: 'Două module opționale. Cât timp un modul este oprit, pagina lui nu există și nu apare în meniu.',
        blocks: [
          { shot: S['site-rezervari'] },
          { shot: S['site-catering'] },
          { tip: 'Rezervarea devine fermă când o confirmi tu din panou (sau automat, dacă ai ales confirmarea automată). La catering, clientul acceptă sau refuză oferta din linkul primit pe email.', kind: 'retine' },
        ] },
      { title: 'FUMURI Club și cardul cadou', intro: 'Clubul dă puncte la fiecare comandă finalizată. Cardul cadou se cumpără online și se folosește prin portofelul din club.',
        blocks: [
          { shot: S['site-club'] },
          { shot: S['site-card-cadou'] },
          { list: [
            '**Punctele** se acordă când comanda devine „Finalizată”, pentru comenzile făcute cu aceeași adresă de email.',
            '**Cardul cadou**: cel care îl primește scrie codul în contul lui de club, iar valoarea intră în portofel.',
          ] },
        ] },
      { title: 'Site-ul pe telefon', intro: 'Cei mai mulți clienți comandă de pe telefon. Toate paginile se așază singure pe ecranul mic.',
        blocks: [
          { phones: [S['tel-acasa'], S['tel-campanie'], S['tel-comanda']] },
          { tip: 'Înainte de lansare, fă o comandă de probă de pe telefonul tău, de la un capăt la altul. Este cea mai bună verificare.' },
        ] },
    ],
  },
  {
    no: 'II', title: 'FUMURI Control Center', sub: 'Panoul din spate: comenzi, produse, campanii, setări. Fiecare secțiune, cu ce faci în ea.',
    pages: [
      { title: 'Intrarea în panou', intro: 'Panoul se deschide la adresa `restaurantfumuri.ro/control`. Fiecare om din echipă are contul lui.',
        blocks: [
          { shot: S['panou-login'] },
          { cols: [
            [{ title: 'Primul lucru de făcut', steps: [
              'Apasă pe numele tău, în dreapta sus: se deschide **Contul meu**.',
              'Apasă **Activează autentificarea în doi pași**.',
              'Scanează codul QR cu o aplicație de autentificare (Google Authenticator, Microsoft Authenticator, Authy).',
              'Scrie codul de 6 cifre și păstrează codurile de rezervă într-un loc sigur.',
            ] }],
            [{ table: [['Rol', 'Ce poate face'],
              ['Proprietar', 'tot, inclusiv utilizatori, securitate, backup, actualizări'],
              ['Manager', 'comenzi, produse, campanii, club, clienți, plăți, setări'],
              ['Marketing', 'produse, campanii, promoții, conținut, SEO'],
              ['Personal restaurant', 'doar „Comenzile zilei” și rezervările']] }],
          ] },
          { tip: 'După mai multe parole greșite la rând, autentificarea se blochează 15 minute. Nu folosiți un cont comun: jurnalul de audit arată cine a făcut fiecare modificare.', kind: 'atentie' },
        ] },
      { title: 'Panoul principal', intro: 'Prima pagină după autentificare: ce comenzi au intrat, cât loc mai este și ce mai ai de completat.',
        blocks: [
          { shot: S['panou-principal'] },
          { tip: 'Parcurge lista **Înainte de lansare** de sus în jos. Când toate rândurile sunt bifate, site-ul este gata de comenzi.' },
        ] },
      { title: 'Contul meu', intro: 'Datele tale de autentificare. Aici îți schimbi parola și activezi al doilea pas.',
        blocks: [
          { shot: S['panou-profil'] },
          { tip: 'Ai pierdut telefonul cu aplicația de autentificare? Folosește un cod de rezervă. Proprietarul poate reseta autentificarea în doi pași a oricărui cont, din **Utilizatori și roluri**.', kind: 'retine' },
        ] },
      { title: 'Comenzi – lista', intro: 'Toate comenzile, cele mai noi primele. De aici cauți, filtrezi, exporți și deschizi fișa unei comenzi.',
        blocks: [
          { shot: S['panou-comenzi'] },
          { table: [['Stare', 'Ce înseamnă', 'Ce urmează'],
            ['Plată în așteptare', 'clientul plătește cu cardul; locul este ținut rezervat', 'devine „Nouă” după plată sau „Expirată”'],
            ['Nouă', 'comandă primită', 'o confirmi'],
            ['Confirmată', 'ai văzut-o și o accepți', 'intră în pregătire în ziua ridicării'],
            ['În pregătire', 'se lucrează la ea', '„Gata”'],
            ['Gata', 'poate fi ridicată; clientul primește email', '„Finalizată” la predare'],
            ['Finalizată', 'predată clientului', 'se acordă punctele FUMURI Club'],
            ['Anulată / Expirată', 'locul și stocul au fost eliberate', '–']] },
        ] },
      { title: 'Fișa comenzii – ce s-a comandat', intro: 'Un clic pe numărul comenzii deschide fișa. Sus vezi ce, cine și pentru când a comandat.',
        blocks: [
          { shot: S['panou-comanda-1'] },
          { tip: 'Din **Client** poți apăsa **Retrimite confirmarea pe email**, dacă clientul spune că nu a primit-o. **Pagina clientului** deschide comanda așa cum o vede el.' },
        ] },
      { title: 'Fișa comenzii – status, plăți, istoric', intro: 'Mai jos în aceeași fișă: schimbi starea comenzii, înregistrezi banii și vezi tot ce s-a întâmplat cu ea.',
        blocks: [
          { shot: S['panou-comanda-2'] },
          { title: 'Cum duci o comandă până la capăt', steps: [
            '**Confirmă comanda** – ai văzut-o și o accepți.',
            'În ziua ridicării: **Începe pregătirea**, apoi **Marchează gata** – clientul primește emailul „comanda ta este gata”.',
            'La predare: înregistrezi încasarea, apoi **Finalizează (predată)**.',
          ] },
          { tip: '**Anularea** eliberează imediat intervalul și stocul. O plată cu cardul se rambursează din contul Stripe; site-ul înregistrează singur rambursarea. Suma plătită din portofelul FUMURI Club se întoarce automat în portofel.', kind: 'atentie' },
        ] },
      { title: 'Comenzile zilei – ecranul bucătăriei', intro: 'Gândit pentru telefon sau tabletă, lângă linia de lucru. Personalul cu rolul „Personal restaurant” vede doar acest ecran și rezervările.',
        blocks: [
          { shot: S['panou-azi'] },
          { title: 'Butonul se schimbă după starea comenzii', list: [
            '**Începe pregătirea** – comanda trece în „În pregătire”.',
            '**Gata** – clientul este anunțat pe email că poate veni.',
            '**Predată clientului** – comanda devine „Finalizată”.',
          ] },
          { tip: 'Pagina se reîmprospătează singură: comenzile noi apar fără să apeși nimic.', kind: 'retine' },
        ] },
      { title: 'Lista de producție', intro: 'Pentru ziua aleasă: cât trebuie pregătit din fiecare produs. Se tipărește și se duce în bucătărie.',
        blocks: [
          { shot: S['panou-productie'] },
          { tip: '**Centralizatorul zilnic** (butonul de lângă, în lista comenzilor) arată aceleași comenzi una câte una – bun la predare, ca listă de bifat.' },
        ] },
      { title: 'Capacitate și intervale', intro: 'Controlul unei zile anume: câte comenzi încap în fiecare interval. Aici lucrezi în zilele de vârf.',
        blocks: [
          { shot: S['panou-capacitate'] },
          { tip: 'Un interval **blocat** nu mai primește comenzi; cele existente rămân. Dacă vreodată cifrele nu se potrivesc cu comenzile, folosește **Mentenanță → Recalculează capacitatea**.', kind: 'retine' },
        ] },
      { title: 'Program restaurant', intro: 'Regulile de bază, valabile în fiecare săptămână: programul afișat și intervalele în care se ridică comenzile.',
        blocks: [
          { shot: S['panou-program'] },
          { shot: S['panou-program-2'] },
          { tip: 'Programul de aici este cel obișnuit. Pentru o singură zi (de exemplu 23 decembrie) schimbi intervalele din **Capacitate și intervale**, fără să atingi programul săptămânal.' },
        ] },
      { title: 'Produse – lista', intro: 'Catalogul: tot ce apare în meniu și în campanii.',
        blocks: [
          { shot: S['panou-produse'] },
          { title: 'Adaugi un produs nou', steps: [
            '**Produs nou**, apoi completezi **Denumire**, **Categorie**, **Descriere scurtă**, **Ingrediente**, **Preț**, **Gramaj**.',
            'La **Alergeni** bifezi alergenii și „Alergenii au fost confirmați de restaurant”.',
            'Alegi fotografia, lași bifate **Activ** și **Poate fi comandat online**, apoi **Salvează produsul**.',
          ] },
        ] },
      { title: 'Formularul produsului – date de bază', intro: 'Același formular pentru un produs nou și pentru unul existent. Începe cu denumirea și textele.',
        blocks: [
          { shot: S['panou-produs-1'] },
          { list: [
            '**Activ** – produsul apare pe site. **Poate fi comandat online** – debifează pentru produsele doar de prezentare.',
            '**Supliment oferit în coș** – produsul este propus clientului înainte de comandă (sosuri, garnituri).',
            '**Exclus din promoții și cupoane** – reducerile nu se aplică acestui produs.',
          ] },
        ] },
      { title: 'Formularul produsului – preț, fotografie, stoc', intro: 'Mai jos în formular: cât costă, cum arată și cât se poate vinde.',
        blocks: [
          { shot: S['panou-produs-2'] },
          { tip: 'Preparatele vândute la kilogram se comandă din 0,5 în 0,5 kg. Regula se schimbă la fiecare produs, la **Pas de cantitate**, în **Stoc și limite de comandă**.', kind: 'retine' },
          { tip: '**Stoc cu evidență**: cantitatea scade la fiecare comandă și revine la anulare. **Unități de capacitate**: cât „cântărește” produsul în limita de producție a zilei.' },
        ] },
      { title: 'Formularul produsului – alergeni și traduceri', intro: 'Aceste câmpuri hotărăsc ce vede clientul despre alergeni și ce vede vizitatorul în maghiară și engleză.',
        blocks: [
          { shot: S['panou-produs-3'] },
          { shot: S['panou-produs-4'] },
          { tip: 'Până confirmi alergenii, site-ul afișează doar ingredientele și îndeamnă clientul să sune. Când schimbi un text în română, scrie și traducerea: altfel vizitatorul îl vede în română.', kind: 'atentie' },
        ] },
      { title: 'Fotografii', intro: 'Biblioteca de fotografii a site-ului. Încarci o dată, folosești oriunde.',
        blocks: [
          { shot: S['panou-fotografii'] },
          { tip: 'Încarcă fotografii mari și clare; site-ul le micșorează singur pentru telefon. O fotografie mică nu poate fi făcută mai clară. Dacă o fotografie nu se încarcă, fișierul depășește limita serverului (vezi **Mentenanță → Starea sistemului**) sau nu este JPG, PNG ori WebP.' },
        ] },
      { title: 'Campanii sezoniere', intro: 'O campanie este o pagină de vânzare cu produsele ei, cu termen-limită și zile de ridicare.',
        blocks: [
          { shot: S['panou-campanii'] },
          { shot: S['panou-campanie-1'] },
        ] },
      { title: 'Produsele campaniei și activarea', intro: 'În josul formularului alegi ce se vinde în campanie. Apoi o activezi.',
        blocks: [
          { shot: S['panou-campanie-2'] },
          { title: 'Pornești o campanie', steps: [
            'Verifici **Perioade**: termenul-limită pentru comenzi, prima și ultima zi de ridicare.',
            'Verifici produsele bifate și confirmi alergenii fiecăruia (**Produse → Alergeni neconfirmați**).',
            'Bifezi **Campanie activă** și **Apare în meniul site-ului**, apoi **Salvează campania**.',
          ] },
          { tip: 'Campania activă devine primul link din meniu și primul buton de pe prima pagină. După termenul-limită nu mai primește comenzi.', kind: 'retine' },
        ] },
      { title: 'Promoții și cupoane', intro: 'Reducerile automate și codurile de reducere.',
        blocks: [
          { shot: S['panou-promotii'] },
          { shot: S['panou-cupoane'] },
          { tip: 'Un cupon folosit într-o comandă anulată revine disponibil. Cupoanele care încep cu `CLUB-` sunt create de recompensele FUMURI Club – nu le șterge.', kind: 'retine' },
        ] },
      { title: 'Rezervări', intro: 'Cererile de rezervare pentru mese și evenimente, și regulile după care se primesc.',
        blocks: [
          { shot: S['panou-rezervari'] },
          { tip: 'La fiecare cerere ai **Confirmă**, **Refuză** sau **Anulează**, cu un mesaj opțional pentru client. Clientul primește răspunsul pe email.' },
        ] },
      { title: 'Catering', intro: 'Cererile de ofertă primite din pagina de catering.',
        blocks: [
          { shot: S['panou-catering'] },
          { title: 'Răspunzi la o cerere', steps: [
            'Deschizi cererea din listă.',
            'Scrii **prețul final** și o notă pentru client.',
            'Trimiți oferta. Clientul o acceptă sau o refuză din email, iar răspunsul apare în fișa cererii.',
          ] },
          { tip: 'În **Setări catering** alegi produsele din configurator, numărul minim de persoane și cu câte zile înainte se poate cere.' },
        ] },
      { title: 'FUMURI Club – membri', intro: 'Clubul este oprit până îl activezi. Aici vezi membrii, punctele și soldurile.',
        blocks: [
          { shot: S['panou-club'] },
          { title: 'Cum se calculează', list: [
            'Punctele se acordă o singură dată, când comanda devine **Finalizată**.',
            'Baza de calcul este valoarea comenzii, fără taxa de livrare și fără suma plătită din portofel.',
            'Cashback-ul este procentul nivelului pe care membrul îl avea **înainte** de acea comandă și intră în portofel.',
            'Nivelul ține cont doar de punctele câștigate din comenzi și nu scade când membrul își folosește punctele.',
          ] },
          { tip: 'În fișa unui membru poți face o **ajustare manuală** de puncte sau de sold (cu minus pentru scădere). Ajustarea cere un motiv și rămâne în istoric și în jurnalul de audit.' },
        ] },
      { title: 'FUMURI Club – setări și recompense', intro: 'Toate valorile – puncte, niveluri, recompense – le decizi tu. Zero înseamnă „fără”.',
        blocks: [
          { shot: S['panou-club-setari'] },
          { shot: S['panou-club-setari-2'] },
          { tip: 'Înainte să bifezi **Club activ**, verifică pagina **Regulamentul FUMURI Club** din **Pagini**: este un model și are locuri marcate „de completat”.', kind: 'atentie' },
        ] },
      { title: 'Carduri cadou', intro: 'Cardurile vândute pe site și cele emise de tine, pentru vânzare în restaurant.',
        blocks: [
          { shot: S['panou-carduri'] },
          { list: [
            'Fiecare card are un cod unic, de forma `FMR-XXXX-XXXX-XXXX`.',
            'Un card activ poate fi anulat; unul folosit, nu.',
            'Pagina `/card-cadou` apare pe site doar dacă FUMURI Club este activ și plata cu cardul este configurată.',
            'Încasarea unui card vândut în restaurant o evidențiezi separat, la casa de marcat.',
          ] },
        ] },
      { title: 'Clienți', intro: 'Toți cei care au comandat, cu istoricul lor.',
        blocks: [
          { shot: S['panou-clienti'] },
          { tip: '**Cerere de ștergere a datelor (GDPR)**: deschizi fișa clientului și apeși **Șterge datele**. Datele personale dispar, comenzile rămân anonimizate, iar contul de club este șters.', kind: 'atentie' },
        ] },
      { title: 'Rapoarte', intro: 'Răspunde la „cât am vândut, ce și cui”.',
        blocks: [
          { shot: S['panou-rapoarte'] },
          { tip: 'Mai jos în pagină: împărțirea pe campanie, plată și interval orar, reducerile folosite, clienții noi față de cei care revin. Zilele și produsele se exportă în CSV.' },
        ] },
      { title: 'Pagini și texte prima pagină', intro: 'Textele site-ului: paginile juridice și conținutul primei pagini.',
        blocks: [
          { shot: S['panou-pagini'] },
          { shot: S['panou-continut'] },
          { tip: 'Paginile juridice sunt **modele** – verifică-le înainte de lansare și bifează „Am verificat conținutul”. Codurile `[[firma]]`, `[[cui]]`, `[[adresa]]`, `[[telefon]]`, `[[email]]` se înlocuiesc singure cu datele din Setări generale.', kind: 'atentie' },
        ] },
      { title: 'Traduceri', intro: 'Maghiara și engleza. Site-ul răspunde și la `/hu/` și `/en/`.',
        blocks: [
          { shot: S['panou-traduceri'] },
          { tip: 'Clientul primește emailurile în limba în care a comandat. Restaurantul le primește mereu în română, iar comenzile apar în panou cu denumirile în română.', kind: 'retine' },
        ] },
      { title: 'Emailuri și notificări', intro: 'De aici pleacă toate emailurile către clienți și către restaurant.',
        blocks: [
          { shot: S['panou-emailuri'] },
          { tip: 'Până nu configurezi SMTP, emailurile nu pleacă. Completează datele contului `office@restaurantfumuri.ro`, apoi apasă **Trimite emailul de test**.', kind: 'atentie' },
        ] },
      { title: 'SEO și marketing', intro: 'Cum apare site-ul în Google și ce coduri de măsurare folosește.',
        blocks: [
          { shot: S['panou-seo'] },
          { shot: S['panou-marketing'] },
          { tip: 'Codurile de măsurare se încarcă numai după ce vizitatorul își dă acordul în fereastra de cookies. Verificarea Google Search Console și adresa sitemap-ului sunt în **Marketing → Google Search Console**.', kind: 'retine' },
        ] },
      { title: 'Campanii email', intro: 'Un mesaj către clienții care și-au dat acordul de marketing.',
        blocks: [
          { shot: S['panou-newsletter'] },
          { title: 'Trimiți o campanie', steps: [
            '**Campanie nouă**: scrii subiectul și textul și alegi segmentul de clienți.',
            'Trimiți un **email de probă** pe adresa ta și îl verifici.',
            'Trimiți campania. Fiecare email are link de dezabonare.',
          ] },
        ] },
      { title: 'Plăți', intro: 'Cum primește clientul comanda și cum o plătește.',
        blocks: [
          { shot: S['panou-plati'] },
          { tip: 'Poți lansa doar cu **plată la ridicare**, care este activă de la început. Plata cu cardul se adaugă oricând.' },
        ] },
      { title: 'Plata cu cardul – Stripe', intro: 'În aceeași pagină, mai jos. Se face o singură dată.',
        blocks: [
          { shot: S['panou-stripe'] },
          { title: 'Ordinea corectă', steps: [
            'Introduci cheile de **TEST** din contul Stripe.',
            'Creezi în contul Stripe webhook-ul cu adresa indicată în pagină.',
            'Apeși **Testează conexiunea cu Stripe** și faci o plată de probă pe site.',
            'Abia apoi introduci cheile **LIVE** și treci pe modul LIVE.',
          ] },
          { tip: 'Cheile Stripe sunt secrete: nu le trimite pe email sau pe chat. Datele cardurilor nu sunt stocate pe site.', kind: 'atentie' },
        ] },
      { title: 'Setări generale', intro: 'Datele restaurantului și ale firmei. Apar în subsol, în pagina de contact, în emailuri și în paginile juridice.',
        blocks: [
          { shot: S['panou-setari'] },
          { shot: S['panou-setari-2'] },
        ] },
      { title: 'Utilizatori și securitate', intro: 'Conturile echipei și jurnalul modificărilor. Doar proprietarul vede aceste pagini.',
        blocks: [
          { shot: S['panou-utilizatori'] },
          { shot: S['panou-securitate'] },
          { tip: 'Un coleg pleacă din echipă? Dezactivează-i contul din **Utilizatori și roluri**. Sesiunile lui se închid imediat.', kind: 'retine' },
        ] },
      { title: 'Mentenanță', intro: 'Starea de sănătate a site-ului, într-o singură pagină.',
        blocks: [
          { shot: S['panou-mentenanta'] },
          { shot: S['panou-mentenanta-2'] },
        ] },
      { title: 'Backup și actualizări', intro: 'Copia de siguranță și instalarea versiunilor noi.',
        blocks: [
          { shot: S['panou-backup'] },
          { shot: S['panou-actualizari'] },
          { title: 'Instalezi o actualizare', steps: [
            'Faci un backup și îl **descarci**.',
            '**Încarcă și verifică** arhiva `FUMURI-vX.Y.Z-update.zip`: sistemul îi verifică semnătura și îți arată noutățile.',
            '**Aplică actualizarea** și scrie parola. Dacă apare o eroare, site-ul revine singur la versiunea anterioară.',
          ] },
        ] },
      { title: 'Panoul pe telefon', intro: 'Tot panoul merge și pe telefon. Cel mai des folosit acolo: „Comenzile zilei”.',
        blocks: [
          { phones: [S['tel-panou'], S['tel-azi'], S['tel-comanda-panou']] },
          { tip: 'Pune pagina **Comenzile zilei** pe ecranul principal al telefonului sau al tabletei din bucătărie, ca să se deschidă dintr-o atingere.' },
        ] },
    ],
  },
  {
    no: 'III', title: 'Zi de zi', sub: 'Ce faci în fiecare zi, în fiecare săptămână și ce verifici când ceva nu merge.',
    pages: [
      { title: 'Rutine recomandate', intro: 'Câteva obiceiuri care țin lucrurile în ordine.',
        blocks: [
          { table: [['Când', 'Ce faci', 'Unde'],
            ['În fiecare zi (în campanie)', 'confirmi comenzile noi', 'Panou principal, Comenzi'],
            ['', 'verifici locurile rămase; blochezi din timp intervalele pline, dacă este nevoie', 'Capacitate și intervale'],
            ['', 'te uiți la verificări', 'Mentenanță'],
            ['În ziua ridicării', 'tipărești lista de producție; personalul lucrează din „Comenzile zilei”', 'Listă de producție'],
            ['Săptămânal', 'descarci un backup cu fotografii', 'Backup'],
            ['', 'te uiți la vânzări și la produsele care merg', 'Rapoarte'],
            ['', 'răspunzi la rezervări și la cererile de catering', 'Rezervări, Catering'],
            ['Lunar', 'optimizezi baza de date; verifici conturile active', 'Mentenanță, Utilizatori și roluri'],
            ['După campanie', 'dezactivezi campania, exporți comenzile, faci backup', 'Campanii, Comenzi, Backup'],
            ['Înaintea unei actualizări', 'backup manual, descărcat', 'Backup']] },
          { title: 'O comandă, de la un capăt la altul', steps: [
            'Clientul comandă pe site → primești emailul și comanda apare **Nouă** în panou.',
            'O deschizi și o **confirmi**.',
            'În ziua ridicării, bucătăria lucrează din **Comenzile zilei**: **Începe pregătirea** → **Gata** (clientul primește email).',
            'La predare încasezi, apeși **Predată clientului**, iar comanda devine **Finalizată**.',
          ] },
        ] },
      { title: 'Dacă ceva nu merge', intro: 'Cele mai dese situații și ce verifici la fiecare.',
        blocks: [
          { table: [['Situație', 'Ce verifici'],
            ['Clientul nu a primit emailul', '**Emailuri și notificări → jurnalul emailurilor**: a plecat? Dacă da, este în spam. Poți retrimite confirmarea din fișa comenzii.'],
            ['Un interval apare plin, deși nu este', '**Mentenanță → Recalculează capacitatea**. Verifică și comenzile cu „Plată în așteptare”, care țin locul.'],
            ['O comandă cu cardul a rămas „Plată în așteptare”', 'Așteaptă expirarea (aproximativ 30 de minute) sau rulează **Curățenie periodică**. Verifică webhook-ul în **Plăți**.'],
            ['Un produs nu poate fi adăugat în coș', 'Este **Activ** și **Poate fi comandat online**? Este bifat în campanie? Mai are stoc? A trecut termenul-limită?'],
            ['Campania nu apare pe site', '**Campanie activă** și **Apare în meniul site-ului** sunt bifate? Perioada de vizibilitate include ziua de azi?'],
            ['Clientul nu poate intra în FUMURI Club', 'Linkul este valabil 30 de minute și o singură dată. Poate cere altul din pagina clubului.'],
            ['Punctele nu au apărut', 'Se acordă la starea **Finalizată**, pentru comenzile făcute cu emailul contului.'],
            ['Site-ul arată o pagină de așteptare', 'Modul de mentenanță este activ: **Mentenanță → Dezactivează mentenanța**.'],
            ['Ai uitat parola de proprietar', 'Un alt proprietar o poate schimba din **Utilizatori și roluri**. Dacă nu există altul, contactează dezvoltatorul.'],
            ['Apare „Ceva nu a mers bine”', '**Mentenanță → Jurnale**: deschide `error-…` și `php-…` și trimite ultimele linii dezvoltatorului.']], cls: 'wrap' },
        ] },
    ],
  },
];

const end = [
  ['Ghid de utilizare (text)', '`docs/FUMURI-ghid-de-utilizare.pdf` – toate regulile, în detaliu'],
  ['Manualul administratorului', '`docs/manual-administrator.md`'],
  ['Instalarea pe hosting', '`docs/instalare-cpanel.md`'],
  ['Lista de bifat înainte de lansare', '`docs/checklist-lansare.md` și în panou, la „Înainte de lansare”'],
  ['Prezentarea video', '`docs/video/FUMURI-prezentare-video.mp4`'],
  ['Restaurant', 'office@restaurantfumuri.ro · +40749841894'],
  ['Dezvoltator', 'VITIM SRL'],
];

module.exports = { shots: () => list, parts, end, cover: ['coperta-site', 'coperta-panou'] };
