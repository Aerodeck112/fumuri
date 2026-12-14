#!/usr/bin/env node
/**
 * Filmul de prezentare FUMURI pentru televizor (Full HD, fara sunet, gandit sa ruleze in bucla).
 *
 *   node tools/video/tv.cjs shots            capturile curate ale site-ului (cere serverul de dezvoltare pornit)
 *   node tools/video/tv.cjs frames 3:2.5 …   cadre de proba: sectiune:secunda (index sau id de sectiune)
 *   node tools/video/tv.cjs render           filmul complet -> docs/video/
 *
 * Fiecare sectiune este o pagina HTML animata, redata cadru cu cadru (determinist) cu Playwright
 * si codata cu ffmpeg. Textele sunt cele de pe site; filmul nu contine preturi.
 * Cere modulele `playwright` si `qrcode` (NODE_PATH) si programul `ffmpeg`.
 */
'use strict';
const fs = require('fs');
const path = require('path');
const { spawn, execFileSync } = require('child_process');
const { chromium } = require('playwright');
const QRCode = require('qrcode');

const ROOT = path.resolve(__dirname, '..', '..');
const WORK = process.env.TV_WORK || path.join(ROOT, 'tools', 'video', '.tv-work');
const OUT = path.join(ROOT, 'docs', 'video');
const BASE = process.env.TV_BASE || 'http://127.0.0.1:8080';
const SITE = 'https://restaurantfumuri.ro';
const FPS = 30, W = 1920, H = 1080, XF = 0.6;

const f = (p) => 'file://' + path.join(ROOT, p);
const up = (n) => f('src/uploads/' + n + '.jpg');
const shot = (n) => 'file://' + path.join(WORK, 'shots', n + '.jpg');
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
const A = (type, start, dur = 0.8) => ` data-a="${type},${start},${dur}"`;
const KB = (s0, s1, x0 = 0, y0 = 0, x1 = 0, y1 = 0) => ` data-kb="${s0},${s1},${x0},${y0},${x1},${y1}"`;

/* ------------------------------------------------------------------ continut */

const DISHES = [
  ['southern-combo', 'Southern Combo', 'Platouri'],
  ['kentucky-combo', 'Kentucky Combo', 'Platouri'],
  ['smoked-bbq-ribs-memphis', 'Smoked BBQ Ribs (Memphis)', 'Mains'],
  ['buffalo-chicken-wings', 'Buffalo Chicken Wings', 'Mains'],
  ['pulled-pork-tennessee', 'Pulled Pork Tennessee', 'Burgers, Sandwiches & Co.'],
  ['sweet-smoke', 'Sweet Smoke', 'Burgers, Sandwiches & Co.'],
  ['original-oklahoma-smash', 'Original Oklahoma Smash', 'Burgers, Sandwiches & Co.'],
  ['smash-and-pull', 'Smash and Pull', 'Burgers, Sandwiches & Co.'],
  ['quesabirria', 'Quesabirria', 'Burgers, Sandwiches & Co.'],
  ['kentucky-crispy', 'Kentucky Crispy', 'Burgers, Sandwiches & Co.'],
  ['csf-loaded-fries', 'CSF (Cheesy Spicy Fatty)', 'Loaded Fries'],
  ['pulled-pork-feast', 'Pulled Pork Feast', 'Loaded Fries'],
  ['transilvanene', 'TransilvaNene', 'Loaded Fries'],
  ['mac-clasic', 'Clasic', 'Mac ’n’ Cheese & Pasta'],
  ['mac-mad-cow', 'Mad Cow', 'Mac ’n’ Cheese & Pasta'],
];

const XMAS = [
  ['antricot-de-vita-cu-os', 'Antricot de vită cu os'], ['brisket', 'Brisket'], ['obrajori-de-vita', 'Obrăjori de vită'],
  ['thors-hammer', 'Thor’s Hammer'], ['ciolan-de-porc', 'Ciolan de porc'], ['coaste-de-porc-bbq', 'Coaste de porc BBQ'],
  ['porchetta', 'Porchetta'], ['ceafa-de-porc', 'Ceafă de porc'], ['pulpa-de-curcan', 'Pulpă de curcan'],
  ['pui-intreg', 'Pui întreg'], ['dorada', 'Doradă'], ['pastrav', 'Păstrăv'], ['somon', 'Somon'],
];

// Valorile orientative din pagina Smoke Lab: [preparat, durata, ore maxime]
const TIMES = [
  ['Piept de vită (brisket)', '10–14 ore', 14], ['Pulled pork', '8–12 ore', 12], ['Coaste de vită', '6–8 ore', 8],
  ['Coaste de porc', '4–6 ore', 6], ['Pui', '1,5–3 ore', 3],
];

// Denumirile lungi primesc literă mai mică, ca să nu intre peste fotografie.
function dishSize(name) {
  const word = Math.max(...name.split(' ').map((w) => w.length));
  return word >= 13 ? ' xs' : (name.length > 16 || word >= 10 ? ' sm' : '');
}

const LOGO = `<img class="logo" src="${f('src/assets/img/logo-dark-bg.svg')}" alt="">`;

function card(d, num, title, lead, kick = 'FUMURI') {
  return { d, h: `<div class="sc card"><canvas class="embers"></canvas><div class="glow"></div>
    <div class="num"${A('fade', 0.3, 1.4)}>${num}</div>
    <div class="cw" data-o><div class="kick"${A('up', 0.3)}>${esc(kick)}</div><h1 class="disp"${A('up', 0.5)}>${title}</h1>
    <div class="rule"${A('growx', 0.9, 0.9)}></div>${lead ? `<p class="lead"${A('up', 1.2)}>${lead}</p>` : ''}</div></div>` };
}

function split(d, o) {
  const imgs = (o.imgs || [o.img]).map((src, i) => `<img src="${src}"${o.kb && o.kb[i] ? o.kb[i] : KB(1.03, 1.1)}${o.pos ? ` style="object-position:${o.pos}"` : ''}>`).join('');
  return { d, h: `<div class="sc split${o.rev ? ' rev' : ''}${o.wide ? ' wide' : ''}"><div class="ph ${o.layout || ''}">${imgs}</div>
    <div class="tx" data-o>${o.kick ? `<div class="kick"${A('up', 0.4)}>${o.kick}</div>` : ''}<h2 class="disp${o.small ? ' sm' : ''}"${A('up', 0.6)}>${o.title}</h2>
    <div class="rule"${A('growx', 1.0, 0.9)}></div>${o.body}</div></div>` };
}

const P = (t, at) => `<p${A('up', at)}>${t}</p>`;
const chips = (list, at) => `<div class="chips">${list.map((c, i) => `<span${A('up', at + i * 0.18, 0.6)}>${esc(c)}</span>`).join('')}</div>`;

function sections(qr) {
  const S = [];

  S.push({ id: 'intro', scenes: [
    { d: 6.5, h: `<div class="sc card center"><canvas class="embers"></canvas><div class="glow"></div>
      <div class="mid" data-o><div${A('zoom', 0.4, 1.4)}>${LOGO.replace('class="logo"', 'class="logo big"')}</div>
      <div class="rule c"${A('growx', 1.5, 0.9)}></div><div class="kick"${A('up', 1.9)}>BBQ &amp; Smokehouse · Târgu Mureș</div></div></div>` },
    split(8.5, { img: up('site/firma-fumuri'), pos: '50% 40%', kick: 'BBQ &amp; Smokehouse, Târgu Mureș',
      title: 'Foc mocnit.<br>Fum de lemn.<br>Carne care se desface singură.', small: true,
      body: P('BBQ american făcut cu răbdare, în inima Târgu Mureșului.', 1.6) }),
    split(10, { rev: true, img: up('site/burgeri-platou'), title: 'Aici nu se grăbește nimeni. Mai ales carnea.', small: true,
      body: P('La FUMURI, coastele, pulled pork-ul și pieptul stau ore întregi în smoker, la foc mic, până când fumul își face treaba.', 1.5)
        + P('Restul e simplu: chifle glazurate, sosuri făcute în casă și cartofi care nu ajung niciodată reci la masă.', 2.6) }),
  ] });

  S.push({ id: 'cum-lucram', scenes: [
    card(4.5, '01', 'Cum lucrăm', 'Afumarea lentă pare magie, dar este fizică și chimie făcute cu răbdare.'),
    split(8, { img: up('site/pitmaster'), kick: 'Cum lucrăm · 1 / 4', title: 'Low &amp; slow',
      body: P('Temperatură mică, timp lung, fum curat. Carnea nu se frige: se transformă încet, de la exterior spre interior.', 1.5)
        + `<div class="stat"${A('up', 2.5)}><b>107–135 °C</b><span>în camera de fum, mult sub temperatura unui grătar</span></div>` }),
    split(8, { rev: true, img: up('site/smoker-coaste'), kick: 'Cum lucrăm · 2 / 4', title: 'Lemnul',
      body: P('Gustul de fum vine din arderea lemnului de esență tare, bine uscat.', 1.5)
        + P('Fumul bun este subțire și albăstrui.', 2.6) }),
    split(8, { img: up('site/smoker-pulpa'), kick: 'Cum lucrăm · 3 / 4', title: 'Crusta',
      body: P('Crusta închisă la culoare, aproape neagră, nu este arsură.', 1.5)
        + P('O crustă bună are nevoie de aer uscat și de timp.', 2.6) }),
    split(8, { rev: true, img: up('site/afumaturi-blat'), kick: 'Cum lucrăm · 4 / 4', title: 'Odihna',
      body: P('Scoasă din smoker, carnea stă învelită cel puțin o oră și își păstrează sucul la feliere.', 1.5)
        + P('Odihna face parte din gătit, nu este timp pierdut.', 2.8) }),
    { d: 9.5, h: `<div class="sc card times"><canvas class="embers"></canvas><div class="glow"></div>
      <div class="tw" data-o><div class="kick"${A('up', 0.3)}>Cum lucrăm</div><h2 class="disp"${A('up', 0.5)}>Cât stă carnea la fum</h2><div class="rule"${A('growx', 0.9, 0.9)}></div>
      <div class="rows">${TIMES.map(([n, t, h], i) => `<div class="row"${A('fade', 1.2 + i * 0.35, 0.6)}><span class="n">${esc(n)}</span>
        <span class="track"><i style="width:${(h / 14 * 100).toFixed(1)}%"${A('growx', 1.3 + i * 0.35, 1.4)}></i></span><span class="t">${t}</span></div>`).join('')}</div>
      <p class="note"${A('fade', 3.6)}>Valori orientative pentru afumare lentă. Se gătește până la temperatură și la textură, nu la ceas.</p></div></div>` },
  ] });

  S.push({ id: 'preparate', scenes: [
    card(4.5, '02', 'Preparate', 'Carne afumată lent, loaded fries, burgeri și tot ce merge lângă ele.'),
    ...DISHES.map(([slug, name, cat], i) => ({ d: 3.6, h: `<div class="sc dish"><div class="ph"><img src="${up('catalog/' + slug)}"${i % 2 ? KB(1.07, 1.0, -1, 0, 0, 0) : KB(1.0, 1.07, 0, 0, -1, 0)}></div>
      <div class="pn" data-o><div class="kick">${esc(cat)}</div><h2 class="disp${dishSize(name)}"${A('up', 0.25, 0.7)}>${esc(name)}</h2>
      <div class="rule"${A('growx', 0.45, 0.7)}></div><div class="idx">${String(i + 1).padStart(2, '0')} <i>/ ${DISHES.length}</i></div></div></div>` })),
    { d: 7.5, h: `<div class="sc mosaic">${['site/loaded-fries-selectie', 'site/mac-selectie', 'site/masa-burgeri', 'site/ciolan'].map((n, i) =>
      `<div class="col"${A('up', 0.15 + i * 0.2, 0.9)}><img src="${up(n)}"${KB(1.04, 1.12)}></div>`).join('')}
      <div class="veil"${A('fade', 1.6, 1.0)}></div>
      <div class="over" data-o><div class="kick"${A('up', 2.0)}>Tot meniul</div><h2 class="disp"${A('up', 2.2)}>restaurantfumuri.ro/meniu</h2></div></div>` },
  ] });

  S.push({ id: 'restaurant', scenes: [
    card(4.5, '03', 'Restaurantul', 'BBQ bar cu suflet american, în inima Târgu Mureșului.'),
    split(9.5, { img: up('site/bar-interior'), kick: 'Restaurantul', title: 'Barul',
      body: P('Bere la draft și la sticlă, cocktailuri clasice și trei semnături ale casei:', 1.5)
        + chips(['Burbon Trail', 'Old Trail', 'Backyard BBQ'], 2.3)
        + P('Limonade făcute în casă:', 3.4) + chips(['Oak & Pear', 'Pit Stop Green', 'Fire & Passion', 'Black Smoke Berry'], 4.0) }),
    split(9, { rev: true, wide: true, layout: 'duo', imgs: [up('site/terasa'), up('site/terasa-seara')], kb: [KB(1.03, 1.1), KB(1.1, 1.03)],
      kick: 'Restaurantul', title: 'Terasa și micul dejun', small: true,
      body: P('Pe vreme bună, mesele se mută pe terasă.', 1.5)
        + P('Dimineața, meniul începe cu breakfast burrito, huevos rancheros și american breakfast.', 2.6) }),
    split(8.5, { img: up('site/burger-ambient'), kick: 'Restaurantul', title: 'Sosurile casei',
      body: chips(['BBQ Memphis', 'Green Garlic', 'Velvet White', 'Buffalo', 'Sosul Fumuri'], 1.5) + P('Se servesc și separat.', 2.9) }),
  ] });

  S.push({ id: 'catering', scenes: [
    card(4.5, '04', 'Catering<br>&amp; On Wheels', ''),
    split(9, { layout: 'stack', imgs: [up('site/catering-bufet'), up('site/catering-platou')], kb: [KB(1.02, 1.08), KB(1.08, 1.02)],
      kick: 'Pentru evenimentul tău', title: 'Catering',
      body: P('Afumături, platouri și garnituri FUMURI pentru evenimentul tău.', 1.5) + P('Alegi ce vrei, noi revenim cu oferta.', 2.6) }),
    split(9.5, { rev: true, img: up('site/food-truck'), pos: '50% 62%', kick: 'Același fum, altă adresă', title: 'On Wheels',
      body: P('Rulota FUMURI duce carnea afumată și loaded fries acolo unde e lumea: la festivaluri și la evenimente în aer liber.', 1.5) }),
  ] });

  S.push({ id: 'site', scenes: [
    card(4.5, '05', 'Site-ul', 'Meniul, precomenzile de sărbători și tot ce se întâmplă la FUMURI.', 'restaurantfumuri.ro'),
    { d: 11, h: `<div class="sc web"><div class="tx" data-o><div class="kick"${A('up', 0.4)}>restaurantfumuri.ro</div>
      <h2 class="disp sm"${A('up', 0.6)}>FUMURI, la un click distanță</h2><div class="rule"${A('growx', 1.0, 0.9)}></div>
      <ul><li${A('up', 1.6)}>Meniul complet, cu fotografii</li><li${A('up', 2.4)}>Precomenzi online de sărbători</li>
      <li${A('up', 3.2)}>În română, maghiară și engleză</li></ul></div>
      <div class="browser"${A('up', 0.5, 1.0)}><div class="bar"><i></i><i></i><i></i><span>restaurantfumuri.ro</span></div>
      <div class="vp"><img src="${shot('desk-home')}" data-scroll="1.6,8.6"></div></div></div>` },
    { d: 11, h: `<div class="sc order"><div class="tx" data-o><div class="kick"${A('up', 0.4)}>restaurantfumuri.ro</div>
      <h2 class="disp"${A('up', 0.6)}>Și pe telefon</h2><div class="rule"${A('growx', 1.0, 0.9)}></div>
      <ol><li${A('up', 1.6)}><b>1</b><span>Acasă la FUMURI</span></li><li${A('up', 3.4)}><b>2</b><span>Meniul, cu fotografii și gramaje</span></li>
      <li${A('up', 5.2)}><b>3</b><span>Smoke Lab: cum afumăm</span></li></ol></div>
      <div class="phones">${[['mob-acasa', 1.4], ['mob-meniu', 3.2], ['mob-smoke-lab', 5.0]].map(([n, at]) =>
        `<div class="phone"${A('up', at, 1.0)}><img src="${shot(n)}"></div>`).join('')}</div></div>` },
    { d: 7.5, h: `<div class="sc card qr"><canvas class="embers"></canvas><div class="glow"></div>
      <div class="cw" data-o><div class="kick"${A('up', 0.3)}>Scanează codul</div><h1 class="disp url"${A('up', 0.5)}>restaurantfumuri.ro</h1>
      <div class="rule"${A('growx', 0.9, 0.9)}></div><p class="lead"${A('up', 1.2)}>Meniul și precomenzile de sărbători, direct pe telefon.</p></div>
      <div class="qrbox"${A('zoom', 0.6, 1.0)}>${qr.home}</div></div>` },
  ] });

  S.push({ id: 'craciun', scenes: [
    { d: 15, h: `<div class="sc xmas"><canvas class="embers"></canvas><div class="glow"></div>
      <div class="tx" data-o><div class="kick"${A('up', 0.3)}>Precomandă online</div><h2 class="disp"${A('up', 0.5)}>Preparate de Crăciun</h2>
      <div class="rule"${A('growx', 0.9, 0.9)}></div>
      <p${A('up', 1.3)}>Vită, porc, pasăre și pește, gătite la fum în afumătoarea FUMURI și gata de pus în mijlocul mesei.</p>
      <div class="qrrow"${A('up', 2.4)}><div class="qrbox">${qr.xmas}</div><div><b>Scanează și comandă</b><span>Ridici la ora aleasă de tine.</span></div></div></div>
      <div class="grid">${XMAS.map(([slug, name], i) => `<figure${A('zoom', 0.8 + i * 0.22, 0.8)}><img src="${f('src/app/content/craciun/' + slug + '.jpg')}"><figcaption>${esc(name)}</figcaption></figure>`).join('')}</div></div>` },
  ] });

  S.push({ id: 'final', scenes: [
    { d: 10, h: `<div class="sc card end"><canvas class="embers"></canvas><div class="glow"></div>
      <div class="cw" data-o><div${A('zoom', 0.3, 1.2)}>${LOGO}</div><h1 class="disp url"${A('up', 1.0)}>restaurantfumuri.ro</h1>
      <div class="rule"${A('growx', 1.4, 0.9)}></div>
      <p class="lead"${A('up', 1.8)}>În centrul Târgu Mureșului · <b>+40 749 841 894</b></p></div>
      <div class="qrbox"${A('zoom', 1.2, 1.0)}>${qr.home}</div></div>` },
  ] });

  return S;
}

/* ------------------------------------------------------------------ pagina */

const CSS = `
@font-face{font-family:"Big Shoulders Display";font-weight:100 900;src:url("${f('src/assets/fonts/big-shoulders-display-latin-wght-normal.woff2')}") format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"Big Shoulders Display";font-weight:100 900;src:url("${f('src/assets/fonts/big-shoulders-display-latin-ext-wght-normal.woff2')}") format("woff2");unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:"Jost";font-weight:100 900;src:url("${f('src/assets/fonts/jost-latin-wght-normal.woff2')}") format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"Jost";font-weight:100 900;src:url("${f('src/assets/fonts/jost-latin-ext-wght-normal.woff2')}") format("woff2");unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
*{box-sizing:border-box;margin:0;padding:0}
html,body{width:${W}px;height:${H}px;background:#151110;overflow:hidden}
body{font-family:"Jost",sans-serif;color:#f6efe4;-webkit-font-smoothing:antialiased}
.sec,.sc{position:absolute;inset:0;overflow:hidden}
.sc{background:#151110}
img{display:block}
.disp{font-family:"Big Shoulders Display",sans-serif;font-weight:800;text-transform:uppercase;line-height:.96;letter-spacing:.01em}
.kick{font-weight:600;font-size:30px;letter-spacing:.22em;text-transform:uppercase;color:#e2572b}
.rule{height:8px;width:170px;background:#c2281b;transform-origin:left center;margin:38px 0 40px}
.rule.c{margin:44px auto 40px;transform-origin:center}
p{font-size:42px;line-height:1.38;color:#e9dfd0}
.embers{position:absolute;inset:0;width:100%;height:100%}
.glow{position:absolute;inset:0;background:radial-gradient(1200px 520px at 50% 118%,rgba(226,87,43,.34),transparent 70%),radial-gradient(900px 400px at 12% -10%,rgba(194,40,27,.16),transparent 70%)}
.logo{height:230px}
.logo.big{height:440px}

.card .num{position:absolute;right:70px;bottom:-110px;font:900 660px/1 "Big Shoulders Display";color:transparent;-webkit-text-stroke:3px rgba(246,239,228,.11)}
.card .cw{position:absolute;left:140px;right:140px;top:50%;transform:translateY(-50%)}
.card h1{font-size:210px;margin-top:22px}
.card .lead{font-size:46px;max-width:1180px}
.card.center .mid{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.card.center .kick{font-size:36px;color:#f6efe4}

.split .ph{position:absolute;top:0;bottom:0;right:0;width:860px;overflow:hidden}
.split.rev .ph{right:auto;left:0}
.split .ph img{width:100%;height:100%;object-fit:cover;will-change:transform}
.split .ph::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#151110,rgba(21,17,16,0) 190px)}
.split.rev .ph::after{background:linear-gradient(270deg,#151110,rgba(21,17,16,0) 190px)}
.split .ph.duo{display:flex;gap:10px}
.split .ph.duo img{width:50%;flex:1;min-width:0}
.split .ph.stack{display:flex;flex-direction:column;gap:10px}
.split .ph.stack img{height:50%;flex:1;min-height:0}
.split.wide .ph{width:980px}
.split .tx{position:absolute;left:130px;top:0;bottom:0;width:830px;display:flex;flex-direction:column;justify-content:center}
.split.rev .tx{left:960px}
.split.rev.wide .tx{left:1070px;width:740px}
.split h2{font-size:150px;margin-top:20px}
.split h2.sm{font-size:104px}
.split p+p{margin-top:26px}
.stat{margin-top:40px;display:flex;align-items:center;gap:30px}
.stat b{font:800 118px/1 "Big Shoulders Display";color:#e2572b;white-space:nowrap}
.stat span{font-size:32px;line-height:1.3;color:#cfc4b4;max-width:360px}
.chips{display:flex;flex-wrap:wrap;gap:16px;margin:26px 0 34px}
.chips span{font-size:34px;font-weight:500;padding:10px 28px;border:2px solid rgba(246,239,228,.32);border-radius:999px;white-space:nowrap}

.times .tw{position:absolute;left:140px;right:140px;top:50%;transform:translateY(-50%)}
.times h2{font-size:130px;margin-top:20px}
.times .row{display:flex;align-items:center;gap:34px;height:86px}
.times .n{width:520px;font-size:40px;font-weight:500}
.times .track{flex:1;height:26px;background:rgba(246,239,228,.09);border-radius:13px;overflow:hidden}
.times .track i{display:block;height:100%;background:linear-gradient(90deg,#c2281b,#e2572b);border-radius:13px;transform-origin:left center}
.times .t{width:250px;text-align:right;font:800 60px/1 "Big Shoulders Display";color:#f6efe4}
.times .note{font-size:30px;color:#b9aea0;margin-top:34px}

.dish .ph{position:absolute;top:0;bottom:0;right:0;width:1240px;overflow:hidden}
.dish .ph img{width:100%;height:100%;object-fit:cover;will-change:transform}
.dish .ph::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#151110,rgba(21,17,16,0) 150px)}
.dish .pn{position:absolute;left:110px;top:0;bottom:0;width:560px;display:flex;flex-direction:column;justify-content:center}
.dish .kick{font-size:27px;letter-spacing:.16em;line-height:1.35}
.dish h2{font-size:132px;margin-top:22px}
.dish h2.sm{font-size:104px}
.dish h2.xs{font-size:94px}
.dish .idx{font:800 54px/1 "Big Shoulders Display";color:#f6efe4}
.dish .idx i{font-style:normal;color:#7d7268}

.mosaic{display:flex;gap:8px}
.mosaic .col{flex:1;overflow:hidden}
.mosaic .col img{width:100%;height:100%;object-fit:cover}
.mosaic .veil{position:absolute;inset:0;background:rgba(21,17,16,.72)}
.mosaic .over{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.mosaic h2{font-size:150px;margin-top:26px;text-transform:none;letter-spacing:.005em}

.web .tx,.order .tx{position:absolute;left:130px;top:0;bottom:0;width:640px;display:flex;flex-direction:column;justify-content:center}
.web h2{font-size:104px;margin-top:20px}
.web ul{list-style:none}
.web li{font-size:40px;line-height:1.3;padding-left:44px;position:relative;margin-bottom:26px}
.web li::before{content:"";position:absolute;left:0;top:16px;width:20px;height:20px;border-radius:50%;background:#e2572b}
.browser{position:absolute;right:90px;top:120px;width:1040px;height:840px;border-radius:20px;overflow:hidden;background:#211b19;box-shadow:0 40px 110px rgba(0,0,0,.6),0 0 0 2px rgba(246,239,228,.1)}
.browser .bar{height:56px;display:flex;align-items:center;gap:10px;padding:0 22px;background:#2b2422}
.browser .bar i{width:14px;height:14px;border-radius:50%;background:#5a4f49}
.browser .bar span{margin-left:18px;flex:1;height:34px;border-radius:17px;background:#151110;color:#cfc4b4;font-size:20px;line-height:34px;padding:0 20px}
.browser .vp{position:absolute;top:56px;left:0;right:0;bottom:0;overflow:hidden}
.browser .vp img{width:100%;will-change:transform}
.order h2{font-size:130px;margin-top:20px}
.order ol{list-style:none}
.order li{display:flex;align-items:center;gap:26px;margin-bottom:32px;font-size:42px;line-height:1.2}
.order li b{flex:none;width:76px;height:76px;border-radius:50%;background:#c2281b;font:800 48px/76px "Big Shoulders Display";text-align:center}
.phones{position:absolute;right:90px;top:0;bottom:0;display:flex;align-items:center;gap:44px}
.phone{width:308px;height:668px;border-radius:44px;border:10px solid #2e2623;background:#000;overflow:hidden;box-shadow:0 34px 90px rgba(0,0,0,.6)}
.phone img{width:100%}

.qrbox{background:#fff;border-radius:28px;padding:22px;line-height:0}
.qrbox svg{display:block;width:100%;height:100%}
.card.qr .cw,.card.end .cw{right:620px}
.card.qr .qrbox,.card.end .qrbox{position:absolute;right:140px;top:50%;width:400px;height:400px;margin-top:-200px}
.card h1.url{font-size:150px;text-transform:none}
.card.end h1.url{margin-top:44px}
.card.end .lead b{color:#fff;font-weight:600;white-space:nowrap}

.xmas .tx{position:absolute;left:110px;top:0;bottom:0;width:640px;display:flex;flex-direction:column;justify-content:center}
.xmas h2{font-size:120px;margin-top:20px}
.xmas p{font-size:36px}
.xmas .qrrow{display:flex;align-items:center;gap:30px;margin-top:40px}
.xmas .qrrow .qrbox{width:210px;height:210px;padding:14px;border-radius:20px;flex:none}
.xmas .qrrow b{display:block;font-size:38px;font-weight:600}
.xmas .qrrow span{display:block;font-size:30px;color:#cfc4b4;margin-top:8px}
.xmas .grid{position:absolute;right:80px;top:0;bottom:0;width:1010px;display:flex;flex-wrap:wrap;gap:18px;align-content:center;justify-content:center}
.xmas figure{width:187px}
.xmas figure img{width:187px;height:187px;object-fit:cover;border-radius:14px}
.xmas figcaption{font-size:25px;line-height:1.2;font-weight:500;text-align:center;margin-top:10px;height:56px}
`;

// Rulat in pagina: aseaza fiecare element in starea lui de la secunda t a sectiunii si.
function pageRuntime(XF) {
  const clamp = (v) => Math.max(0, Math.min(1, v));
  const ease = (p) => 1 - Math.pow(1 - p, 3);
  const io = (p) => (p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2);
  const secs = [...document.querySelectorAll('.sec')].map((sec) => {
    let start = 0;
    const els = [...sec.children];
    return els.map((el, i) => {
      const sc = { el, start, d: +el.dataset.d, last: i === els.length - 1,
        anim: [...el.querySelectorAll('[data-a]')].map((e) => { const [type, s, d] = e.dataset.a.split(','); return { e, type, s: +s, d: +d }; }),
        kb: [...el.querySelectorAll('[data-kb]')].map((e) => ({ e, v: e.dataset.kb.split(',').map(Number) })),
        scroll: [...el.querySelectorAll('[data-scroll]')].map((e) => ({ e, v: e.dataset.scroll.split(',').map(Number) })),
        out: [...el.querySelectorAll('[data-o]')],
        embers: el.querySelector('canvas.embers') };
      start += sc.d;
      return sc;
    });
  });
  let seed = 7;
  const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
  const parts = Array.from({ length: 70 }, () => ({ x: rnd() * 1920, v: 40 + rnd() * 90, ph: rnd() * 1300, r: 1.4 + rnd() * 2.6, w: 0.4 + rnd() * 1.2, a: 12 + rnd() * 38, o: rnd() * 6.28 }));
  function embers(cv, t) {
    if (cv.width !== 1920) { cv.width = 1920; cv.height = 1080; }
    const c = cv.getContext('2d');
    c.clearRect(0, 0, 1920, 1080);
    for (const p of parts) {
      const k = ((t * p.v + p.ph) % 1300) / 1300;
      const y = 1110 - k * 1300, x = p.x + Math.sin(t * p.w + p.o) * p.a;
      const al = Math.sin(Math.PI * k) * (0.55 + 0.45 * Math.sin(t * 3 * p.w + p.o));
      c.beginPath();
      c.fillStyle = `rgba(255,${Math.round(120 + 70 * (1 - k))},60,${Math.max(0, al * 0.85).toFixed(3)})`;
      c.shadowColor = 'rgba(226,87,43,.9)'; c.shadowBlur = 14;
      c.arc(x, y, p.r * (1 - 0.5 * k), 0, 6.283);
      c.fill();
    }
  }
  window.seek = (si, t) => {
    document.querySelectorAll('.sec').forEach((s, i) => { s.style.display = i === si ? 'block' : 'none'; });
    for (const sc of secs[si]) {
      const lt = t - sc.start, end = sc.d + (sc.last ? 0 : XF);
      if (lt < 0 || lt >= end) { sc.el.style.display = 'none'; continue; }
      sc.el.style.display = '';
      let o = clamp(lt / XF);
      if (sc.last) o = Math.min(o, clamp((sc.d - lt) / XF));
      sc.el.style.opacity = o;
      for (const a of sc.anim) {
        const p = ease(clamp((lt - a.s) / a.d)), st = a.e.style;
        if (a.type === 'fade') st.opacity = p;
        else if (a.type === 'up') { st.opacity = p; st.transform = `translateY(${(1 - p) * 46}px)`; }
        else if (a.type === 'zoom') { st.opacity = p; st.transform = `scale(${0.88 + 0.12 * p})`; }
        else if (a.type === 'growx') st.transform = `scaleX(${p})`;
      }
      if (!sc.last) for (const e of sc.out) e.style.opacity = 1 - clamp((lt - (sc.d - 0.45)) / 0.45);
      for (const k of sc.kb) {
        const q = lt / end, [s0, s1, x0, y0, x1, y1] = k.v;
        k.e.style.transform = `translate(${x0 + (x1 - x0) * q}%,${y0 + (y1 - y0) * q}%) scale(${s0 + (s1 - s0) * q})`;
      }
      for (const s of sc.scroll) {
        const dist = Math.max(0, s.e.offsetHeight - s.e.parentElement.offsetHeight);
        s.e.style.transform = `translateY(${-dist * io(clamp((lt - s.v[0]) / s.v[1]))}px)`;
      }
      if (sc.embers) embers(sc.embers, t + si * 11);
    }
  };
  return secs.map((s) => s.reduce((n, sc) => n + sc.d, 0));
}

async function buildHtml() {
  const mk = (url) => QRCode.toString(url, { type: 'svg', margin: 0, errorCorrectionLevel: 'M', color: { dark: '#151110', light: '#ffffff' } });
  const qr = { home: await mk(SITE + '/'), xmas: await mk(SITE + '/platouri-craciun/') };
  const S = sections(qr);
  const body = S.map((s) => `<div class="sec" id="${s.id}">${s.scenes.map((sc) => sc.h.replace('<div class="sc', `<div data-d="${sc.d}" class="sc`)).join('\n')}</div>`).join('\n');
  fs.mkdirSync(WORK, { recursive: true });
  const file = path.join(WORK, 'tv.html');
  fs.writeFileSync(file, `<!doctype html><html lang="ro"><meta charset="utf-8"><style>${CSS}</style><body>${body}</body></html>`);
  return { file, S };
}

async function openPage(browser, file) {
  const page = await browser.newPage({ viewport: { width: W, height: H }, deviceScaleFactor: 1 });
  await page.goto('file://' + file);
  await page.evaluate(async () => {
    await document.fonts.ready;
    await Promise.all([...document.fonts].map((x) => x.load().catch(() => {})));
    const bad = [];
    await Promise.all([...document.images].map((i) => i.decode().catch(() => bad.push(i.src))));
    if (bad.length) throw new Error('Imagini lipsă: ' + bad.join(', '));
  });
  const durs = await page.evaluate(pageRuntime, XF);
  return { page, durs };
}

/* ------------------------------------------------------------------ comenzi */

// Capturile arată site-ul fără elementele care se schimbă des: prețuri și campanii de sezon.
const SHOT_CSS = `[class*="price"],.plate__body strong,li:has(> .site-nav__hot),li:has(> a[href*="/platouri-"]),.band--campaigns,
.hero__actions a[href*="/platouri-"],.order-bar,[data-consent]{display:none!important}`;

async function cmdShots() {
  const dir = path.join(WORK, 'shots');
  fs.mkdirSync(dir, { recursive: true });
  const browser = await chromium.launch();
  const common = { reducedMotion: 'reduce', locale: 'ro-RO', timezoneId: 'Europe/Bucharest' };
  const save = (page, name, opt = {}) => page.screenshot({ path: path.join(dir, name + '.jpg'), type: 'jpeg', quality: 90, ...opt });
  const open = async (page, url) => {
    await page.goto(BASE + url, { waitUntil: 'networkidle' });
    await page.addStyleTag({ content: SHOT_CSS });
    await page.evaluate(async () => {
      document.querySelectorAll('img[loading="lazy"]').forEach((i) => { i.loading = 'eager'; });
      await Promise.all([...document.images].map((i) => i.decode().catch(() => {})));
    });
    await page.waitForTimeout(400);
  };

  const desk = await browser.newContext({ ...common, viewport: { width: 1280, height: 970 }, deviceScaleFactor: 1.5 });
  let page = await desk.newPage();
  await open(page, '/');
  const end = await page.evaluate(() => Math.round(document.querySelector('.site-footer').getBoundingClientRect().top + window.scrollY));
  await save(page, 'desk-home', { fullPage: true, clip: { x: 0, y: 0, width: 1280, height: end } });
  await desk.close();

  const mob = await browser.newContext({ ...common, viewport: { width: 390, height: 846 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true });
  page = await mob.newPage();
  for (const [name, url, sel] of [['mob-acasa', '/', null], ['mob-meniu', '/meniu', '.menu-row'], ['mob-smoke-lab', '/smoke-lab', null]]) {
    await open(page, url);
    if (sel) { await page.locator(sel).first().scrollIntoViewIfNeeded(); await page.evaluate(() => window.scrollBy(0, 250)); await page.waitForTimeout(400); }
    await save(page, name);
  }
  await browser.close();
  console.log('Capturi salvate în', dir);
}

function resolveSection(S, key) {
  const i = /^\d+$/.test(key) ? +key : S.findIndex((s) => s.id === key);
  if (i < 0 || i >= S.length) throw new Error('Secțiune necunoscută: ' + key);
  return i;
}

async function cmdFrames(list) {
  const { file, S } = await buildHtml();
  const browser = await chromium.launch();
  const { page, durs } = await openPage(browser, file);
  console.log(S.map((s, i) => `${i}:${s.id}=${durs[i].toFixed(1)}s`).join('  '), ' total', durs.reduce((a, b) => a + b, 0).toFixed(1) + 's');
  const dir = path.join(WORK, 'frames');
  fs.mkdirSync(dir, { recursive: true });
  for (const item of list) {
    const [k, t] = item.split(':');
    const si = resolveSection(S, k);
    await page.evaluate(([a, b]) => window.seek(a, b), [si, +t]);
    await page.screenshot({ path: path.join(dir, `${S[si].id}-${String(t).replace('.', '_')}.jpg`), type: 'jpeg', quality: 88 });
  }
  await browser.close();
}

function encoder(out) {
  return spawn('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-f', 'image2pipe', '-c:v', 'mjpeg', '-framerate', String(FPS), '-i', '-',
    '-c:v', 'libx264', '-preset', 'slow', '-crf', process.env.TV_CRF || '21', '-profile:v', 'high', '-level', '4.1', '-pix_fmt', 'yuv420p',
    '-color_primaries', 'bt709', '-color_trc', 'bt709', '-colorspace', 'bt709', '-g', String(FPS * 2), '-r', String(FPS), out], { stdio: ['pipe', 'inherit', 'inherit'] });
}

async function renderSection(browser, file, S, si, out) {
  const { page, durs } = await openPage(browser, file);
  const frames = Math.round(durs[si] * FPS);
  const ff = encoder(out);
  const done = new Promise((res, rej) => ff.on('close', (c) => (c === 0 ? res() : rej(new Error('ffmpeg ' + c)))));
  for (let n = 0; n < frames; n++) {
    await page.evaluate(([a, b]) => window.seek(a, b), [si, n / FPS]);
    const buf = await page.screenshot({ type: 'jpeg', quality: 96 });
    if (!ff.stdin.write(buf)) await new Promise((r) => ff.stdin.once('drain', r));
  }
  ff.stdin.end();
  await done;
  await page.close();
  console.log(`  ${S[si].id}: ${frames} cadre`);
}

function concat(parts, out) {
  const list = path.join(WORK, 'list.txt');
  fs.writeFileSync(list, parts.map((p) => `file '${p}'`).join('\n'));
  const tmp = path.join(WORK, 'video.mp4');
  execFileSync('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', list, '-c', 'copy', tmp]);
  // pista audio mută: unele televizoare refuză fișierele fără sunet
  execFileSync('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-i', tmp, '-f', 'lavfi', '-i', 'anullsrc=channel_layout=stereo:sample_rate=48000',
    '-c:v', 'copy', '-c:a', 'aac', '-b:a', '64k', '-shortest', '-movflags', '+faststart', out]);
  console.log('OK', path.relative(ROOT, out), (fs.statSync(out).size / 1048576).toFixed(1) + ' MB');
}

async function cmdRender(only) {
  const { file, S } = await buildHtml();
  const seg = (i) => path.join(WORK, `seg-${S[i].id}.mp4`);
  const todo = S.map((_, i) => i).filter((i) => !only.length || only.includes(S[i].id));
  const browser = await chromium.launch();
  const queue = [...todo];
  const worker = async () => { while (queue.length) { const i = queue.shift(); await renderSection(browser, file, S, i, seg(i)); } };
  await Promise.all(Array.from({ length: +(process.env.TV_WORKERS || 3) }, worker));
  await browser.close();
  fs.mkdirSync(OUT, { recursive: true });
  const all = S.map((_, i) => i);
  concat(all.filter((i) => S[i].id !== 'craciun').map(seg), path.join(OUT, 'FUMURI-tv-prezentare.mp4'));
  concat(all.map(seg), path.join(OUT, 'FUMURI-tv-prezentare-craciun.mp4'));
  concat(all.filter((i) => S[i].id === 'craciun').map(seg), path.join(OUT, 'FUMURI-tv-craciun.mp4'));
}

(async () => {
  const [cmd, ...args] = process.argv.slice(2);
  if (cmd === 'shots') await cmdShots();
  else if (cmd === 'frames') await cmdFrames(args);
  else if (cmd === 'render') await cmdRender(args);
  else { console.log('Folosire: node tools/video/tv.cjs shots | frames <secțiune:secundă…> | render [secțiune…]'); process.exit(1); }
})().catch((e) => { console.error(e); process.exit(1); });
