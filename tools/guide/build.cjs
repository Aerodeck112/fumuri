/**
 * Ghidul ilustrat FUMURI: capturi de ecran numerotate + explicatii, asezate in pagini A4.
 *
 *   node tools/guide/build.cjs capture   face capturile (are nevoie de site-ul de dezvoltare pornit, cu date demonstrative)
 *   node tools/guide/build.cjs pdf       asaza paginile si scrie docs/FUMURI-ghid-ilustrat.pdf
 *   node tools/guide/build.cjs           amandoua
 *
 * Variabile: GUIDE_BASE (implicit http://127.0.0.1:8080), ADMIN_EMAIL, ADMIN_PASS (contul de dezvoltare).
 * Cerinte doar pentru generare: Node cu `playwright` disponibil (NODE_PATH). Continutul este in tools/guide/content.cjs.
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const outDir = path.join(root, 'docs/ghid-ilustrat');
const imgDir = path.join(outDir, 'img');
const BASE = process.env.GUIDE_BASE || 'http://127.0.0.1:8080';
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || 'admin@fumuri.test';
const ADMIN_PASS = process.env.ADMIN_PASS || 'Fumuri-Dev-2026!';
const version = (fs.readFileSync(path.join(root, 'src/app/version.php'), 'utf8').match(/'([\d.]+)'/) || [])[1] || '';
const content = require('./content.cjs');
const mode = process.argv[2] || '';

// ------------------------------------------------------------------ capturi

/** Ruleaza in pagina: gaseste elementele, deseneaza chenarele si numerele. Intoarce selectoarele negasite. */
function drawMarks(items) {
  const norm = (s) => (s || '').replace(/\s+/g, ' ').trim();
  const onScreen = (el) => {
    const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
    return r.width > 1 && r.height > 1 && r.bottom > 4 && r.top < innerHeight - 4 && r.right > 0 && r.left < innerWidth && cs.visibility !== 'hidden' && cs.display !== 'none';
  };
  const pick = (list) => list.find(onScreen) || null;
  const find = (spec) => {
    let m;
    if ((m = spec.match(/^card:(.+)$/))) {
      const h = pick([...document.querySelectorAll('h1, h2, h3, legend, .card__title, summary')].filter((e) => norm(e.textContent).startsWith(m[1])));
      return h ? (h.closest('.card, fieldset, details') || h) : null;
    }
    if ((m = spec.match(/^head:(.+)$/))) return pick([...document.querySelectorAll('h1, h2, h3, legend, .card__title')].filter((e) => norm(e.textContent).startsWith(m[1])));
    if ((m = spec.match(/^btn:(.+)$/))) return pick([...document.querySelectorAll('button, a.btn, summary.btn, a.textlink')].filter((e) => norm(e.textContent).includes(m[1])));
    if ((m = spec.match(/^text:(.+)$/))) {
      const all = [...document.querySelectorAll('body *')].filter((e) => !e.closest('#__marks') && [...e.childNodes].some((n) => n.nodeType === 3 && norm(n.textContent).includes(m[1])));
      return pick(all);
    }
    try { return pick([...document.querySelectorAll(spec)]); } catch (e) { return null; }
  };
  const layer = document.createElement('div');
  layer.id = '__marks';
  layer.style.cssText = 'position:fixed;inset:0;z-index:2147483647;pointer-events:none;font-family:Jost,Arial,sans-serif';
  document.documentElement.appendChild(layer);
  const missing = [];
  items.forEach(([spec, at], i) => {
    const el = find(spec);
    if (!el) { missing.push(spec); return; }
    const r0 = el.getBoundingClientRect();
    const pad = 5;
    const r = { left: Math.max(3, r0.left - pad), top: Math.max(3, r0.top - pad), right: Math.min(innerWidth - 3, r0.right + pad), bottom: Math.min(innerHeight - 3, r0.bottom + pad) };
    const ring = document.createElement('div');
    ring.style.cssText = `position:absolute;left:${r.left}px;top:${r.top}px;width:${r.right - r.left}px;height:${r.bottom - r.top}px;border:2.5px solid #e2301f;border-radius:9px;box-shadow:0 0 0 2px rgba(255,255,255,.85), 0 0 0 3px rgba(0,0,0,.18)`;
    layer.appendChild(ring);
    const cx = (r.left + r.right) / 2, cy = (r.top + r.bottom) / 2;
    const pos = { tl: [r.left, r.top], tr: [r.right, r.top], bl: [r.left, r.bottom], br: [r.right, r.bottom], l: [r.left, cy], r: [r.right, cy], t: [cx, r.top], b: [cx, r.bottom], c: [cx, cy] }[at || 'tl'];
    const s = 30;
    const x = Math.min(innerWidth - s - 2, Math.max(2, pos[0] - s / 2)), y = Math.min(innerHeight - s - 2, Math.max(2, pos[1] - s / 2));
    const dot = document.createElement('div');
    dot.textContent = String(i + 1);
    dot.style.cssText = `position:absolute;left:${x}px;top:${y}px;width:${s}px;height:${s}px;border-radius:50%;background:#d8281b;color:#fff;font-weight:700;font-size:17px;line-height:${s - 5}px;text-align:center;border:2.5px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.45);box-sizing:border-box`;
    layer.appendChild(dot);
  });
  return missing;
}

async function capture() {
  fs.mkdirSync(imgDir, { recursive: true });
  const browser = await chromium.launch();
  const mk = async (opts) => {
    const ctx = await browser.newContext({ reducedMotion: 'reduce', bypassCSP: true, locale: 'ro-RO', timezoneId: 'Europe/Bucharest', ...opts });
    const page = await ctx.newPage();
    page.on('dialog', (d) => d.accept().catch(() => {}));
    return page;
  };
  const login = async (page) => {
    await page.goto(BASE + '/control/login');
    await page.fill('input[name=email]', ADMIN_EMAIL); await page.fill('input[name=password]', ADMIN_PASS);
    await page.locator('form button[type=submit]').first().click(); await page.waitForLoadState('load');
  };
  const desk = { viewport: { width: 1280, height: 760 }, deviceScaleFactor: 1.5 };
  const phone = { viewport: { width: 390, height: 780 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true };
  const pages = { pub: await mk(desk), guest: await mk(desk), adm: await mk(desk), mob: await mk(phone), madm: await mk(phone) };
  await login(pages.adm); await login(pages.madm);
  const state = {};
  const problems = [];
  const only = process.argv.slice(3);
  for (const shot of content.shots()) {
    if (only.length && !only.some((o) => shot.img.startsWith(o)) && !shot.always) continue;
    const page = pages[shot.ctx || 'pub'];
    const isPhone = shot.ctx === 'mob' || shot.ctx === 'madm';
    try {
      if (!isPhone) await page.setViewportSize({ width: 1280, height: shot.h || 760 });
      if (shot.url) await page.goto(BASE + (typeof shot.url === 'function' ? shot.url(state) : shot.url), { waitUntil: 'load' });
      if (shot.prep) await shot.prep(page, state, BASE);
      await page.evaluate(() => document.fonts.ready);
      if (shot.top) {
        await page.evaluate(([spec, off]) => {
          const norm = (s) => (s || '').replace(/\s+/g, ' ').trim();
          let el = null; const m = spec.match(/^(card|head):(.+)$/);
          if (m) { const h = [...document.querySelectorAll('h1, h2, h3, legend, .card__title, summary')].find((e) => norm(e.textContent).startsWith(m[2])); el = h && m[1] === 'card' ? (h.closest('.card, fieldset, details') || h) : h; }
          else el = document.querySelector(spec);
          if (el) { document.documentElement.style.scrollBehavior = 'auto'; scrollTo(0, el.getBoundingClientRect().top + scrollY - off); }
        }, [shot.top, shot.off ?? 84]);
      }
      await page.waitForTimeout(shot.wait ?? 350);
      const missing = shot.items && shot.items.length ? await page.evaluate(drawMarks, shot.items.map((i) => [i[0], i[1]])) : [];
      if (missing.length) problems.push(`${shot.img}: negasit ${missing.join(' ; ')}`);
      await page.waitForTimeout(80);
      await page.screenshot({ path: path.join(imgDir, shot.img + '.jpg'), type: 'jpeg', quality: 80 });
      await page.evaluate(() => { const l = document.getElementById('__marks'); if (l) l.remove(); });
      if (shot.after) await shot.after(page, state, BASE);
      process.stdout.write('.');
    } catch (e) {
      problems.push(`${shot.img}: ${String(e.message).split('\n')[0]}`);
      process.stdout.write('x');
    }
  }
  await browser.close();
  console.log('\nCapturi: ' + fs.readdirSync(imgDir).length + ' fisiere in docs/ghid-ilustrat/img');
  if (problems.length) console.log('PROBLEME:\n  ' + problems.join('\n  '));
  return problems.length;
}

// ------------------------------------------------------------------ pagini

const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
/** Text cu **ingrosat** si `cod`. */
const rich = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/`(.+?)`/g, '<code>$1</code>');

function shotHtml(s) {
  const src = 'img/' + s.img + '.jpg';
  if (s.ctx === 'mob' || s.ctx === 'madm') return `<figure class="phone"><div class="phone__body"><img src="${src}" alt=""></div><figcaption>${rich(s.cap || '')}</figcaption></figure>`;
  const legend = (s.items || []).map((it, i) => `<li><span class="n">${i + 1}</span><div><b>${rich(it[2])}</b>${it[3] ? ' – ' + rich(it[3]) : ''}</div></li>`).join('');
  return `<figure class="shot"${s.w ? ` style="width:${s.w}%;margin-left:auto;margin-right:auto"` : ''}><div class="browser"><div class="browser__bar"><i></i><i></i><i></i><span>${esc(s.addr || '')}</span></div><img src="${src}" alt=""></div>${legend ? `<ol class="legend${(s.items || []).length <= 3 ? ' legend--3' : ''}">${legend}</ol>` : ''}</figure>`;
}

function blockHtml(b) {
  if (b.shot) return shotHtml(b.shot);
  if (b.phones) return `<div class="phones">${b.phones.map(shotHtml).join('')}</div>`;
  if (b.p) return `<p>${rich(b.p)}</p>`;
  if (b.steps) return `<div class="steps">${b.title ? `<h3>${rich(b.title)}</h3>` : ''}<ol>${b.steps.map((x) => `<li>${rich(x)}</li>`).join('')}</ol></div>`;
  if (b.list) return `<div class="steps">${b.title ? `<h3>${rich(b.title)}</h3>` : ''}<ul>${b.list.map((x) => `<li>${rich(x)}</li>`).join('')}</ul></div>`;
  if (b.tip) return `<aside class="tip tip--${b.kind || 'sfat'}"><b>${{ sfat: 'Sfat', atentie: 'Atenție', retine: 'De reținut' }[b.kind || 'sfat']}</b><span>${rich(b.tip)}</span></aside>`;
  if (b.table) return `<table class="t${b.cls ? ' ' + b.cls : ''}"><thead><tr>${b.table[0].map((h) => `<th>${rich(h)}</th>`).join('')}</tr></thead><tbody>${b.table.slice(1).map((r) => `<tr>${r.map((c) => `<td>${rich(c)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
  if (b.cols) return `<div class="cols">${b.cols.map((c) => `<div>${c.map(blockHtml).join('')}</div>`).join('')}</div>`;
  if (b.html) return b.html;
  return '';
}

function buildHtml() {
  const parts = content.parts();
  let n = 2; // coperta = 1, cuprins = 2
  const toc = [];
  let body = '';
  for (const part of parts) {
    n++;
    toc.push({ part: true, title: part.title, n });
    body += `<section class="page page--part"><div class="part__k">Partea ${part.no}</div><h1>${esc(part.title)}</h1><p>${rich(part.sub)}</p><ul>${part.pages.map((p) => `<li>${esc(p.title)}</li>`).join('')}</ul><div class="part__foot">FUMURI · Ghid ilustrat</div></section>`;
    for (const p of part.pages) {
      n++;
      toc.push({ title: p.title, n });
      body += `<section class="page" data-title="${esc(p.title)}"><header class="ph"><span>Partea ${part.no} · ${esc(part.title)}</span><span>FUMURI · Ghid ilustrat</span></header>
        <h2><span class="num">${toc.filter((t) => !t.part).length}</span>${esc(p.title)}</h2>${p.intro ? `<p class="intro">${rich(p.intro)}</p>` : ''}
        ${p.blocks.map(blockHtml).join('\n')}
        <footer class="pf"><span>restaurantfumuri.ro</span><span>${n}</span></footer></section>`;
    }
  }
  const half = Math.ceil(toc.length / 2);
  const tocCol = (items) => items.map((t) => (t.part ? `<li class="tp"><span>${esc(t.title)}</span><i>${t.n}</i></li>` : `<li><span>${esc(t.title)}</span><i>${t.n}</i></li>`)).join('');
  const fonts = '../../src/assets/fonts/';
  return `<!doctype html><html lang="ro"><head><meta charset="utf-8"><title>FUMURI – ghid ilustrat (v${version})</title><style>
@font-face { font-family: "Big Shoulders Display"; src: url("${fonts}big-shoulders-display-latin-ext-wght-normal.woff2") format("woff2"); font-weight: 100 900; unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF; }
@font-face { font-family: "Big Shoulders Display"; src: url("${fonts}big-shoulders-display-latin-wght-normal.woff2") format("woff2"); font-weight: 100 900; }
@font-face { font-family: "Jost"; src: url("${fonts}jost-latin-ext-wght-normal.woff2") format("woff2"); font-weight: 100 900; unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF; }
@font-face { font-family: "Jost"; src: url("${fonts}jost-latin-wght-normal.woff2") format("woff2"); font-weight: 100 900; }
@page { size: 210mm 297mm; margin: 0; }
* { box-sizing: border-box; }
html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { margin: 0; font-family: "Jost", system-ui, sans-serif; font-size: 9.6pt; line-height: 1.42; color: #1d1917; background: #fff; }
b { font-weight: 600; }
code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 8.3pt; background: #efe8dc; padding: .2mm 1.1mm; border-radius: 1mm; }
.page { width: 210mm; height: 297mm; padding: 13mm 16mm 15mm; position: relative; overflow: hidden; page-break-after: always; display: flex; flex-direction: column; background: #fffdf9; }
.ph { display: flex; justify-content: space-between; font-size: 7.6pt; letter-spacing: .14em; text-transform: uppercase; color: #9a8f84; padding-bottom: 2.2mm; border-bottom: .25mm solid #e3dacd; margin-bottom: 5mm; }
.ph span:first-child { color: #b3261a; font-weight: 600; }
.pf { position: absolute; left: 16mm; right: 16mm; bottom: 7.5mm; display: flex; justify-content: space-between; font-size: 7.6pt; color: #9a8f84; letter-spacing: .08em; }
.pf span:last-child { font-weight: 600; color: #1d1917; }
h2 { font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 25pt; line-height: 1; text-transform: uppercase; letter-spacing: .01em; margin: 0 0 3mm; display: flex; align-items: center; gap: 3.5mm; }
h2 .num { flex: none; font-family: "Jost", sans-serif; font-size: 10pt; font-weight: 700; background: #1d1917; color: #fff; min-width: 9mm; height: 9mm; border-radius: 4.5mm; display: grid; place-items: center; padding: 0 2mm; letter-spacing: 0; }
h3 { font-size: 10.4pt; font-weight: 600; margin: 0 0 1.4mm; }
p { margin: 0 0 2.6mm; }
.intro { font-size: 10.6pt; color: #3d3632; margin-bottom: 4mm; max-width: 172mm; }
.shot { margin: 0 0 4.2mm; }
.browser { border: .3mm solid #cfc5b6; border-radius: 2.2mm; overflow: hidden; box-shadow: 0 1.2mm 4mm rgba(40, 25, 15, .13); background: #fff; }
.browser__bar { height: 5.6mm; background: #efe8dc; display: flex; align-items: center; gap: 1.2mm; padding: 0 2.4mm; border-bottom: .25mm solid #d9cfc0; }
.browser__bar i { width: 1.9mm; height: 1.9mm; border-radius: 50%; background: #d3c8b8; }
.browser__bar i:first-child { background: #d8281b; }
.browser__bar span { margin-left: 2.4mm; font-size: 7.2pt; color: #6b625b; background: #fffdf9; border-radius: 1.6mm; padding: .3mm 2.6mm; min-width: 62mm; }
.browser img { display: block; width: 100%; }
.legend { list-style: none; margin: 2.6mm 0 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 1.5mm 6mm; font-size: 9pt; line-height: 1.36; }
.legend--3 { grid-template-columns: 1fr 1fr 1fr; gap: 1.5mm 5mm; }
.legend li { display: flex; gap: 2.2mm; align-items: flex-start; }
.legend .n { flex: none; width: 5.2mm; height: 5.2mm; border-radius: 50%; background: #d8281b; color: #fff; font-weight: 700; font-size: 8.4pt; display: grid; place-items: center; margin-top: .1mm; }
.steps { margin: 0 0 3.6mm; }
.steps ol, .steps ul { margin: 0; padding-left: 5mm; }
.steps li { margin-bottom: 1.1mm; padding-left: .8mm; }
.steps ol li::marker { font-weight: 700; color: #b3261a; }
.steps ul li::marker { color: #d8281b; }
.tip { display: flex; gap: 3mm; align-items: baseline; margin: 0 0 3.6mm; padding: 2.4mm 3.6mm; border-radius: 1.8mm; background: #f6efe3; border-left: 1.1mm solid #d98a1e; font-size: 9.2pt; }
.tip > b { flex: none; font-size: 7.8pt; letter-spacing: .12em; text-transform: uppercase; color: #a5610a; min-width: 15mm; }
.tip--atentie { background: #fbeceA; border-left-color: #d8281b; } .tip--atentie > b { color: #b3261a; }
.tip--retine { background: #edf1ea; border-left-color: #56784a; } .tip--retine > b { color: #3f5d35; min-width: 19mm; }
.t { width: 100%; border-collapse: collapse; margin: 0 0 4mm; font-size: 9pt; }
.t th { text-align: left; font-weight: 600; font-size: 7.8pt; letter-spacing: .1em; text-transform: uppercase; color: #6b625b; padding: 1.4mm 2.4mm; border-bottom: .35mm solid #1d1917; }
.t td { padding: 1.5mm 2.4mm; border-bottom: .2mm solid #e3dacd; vertical-align: top; }
.t td:first-child { font-weight: 600; white-space: nowrap; }
.t.wrap td:first-child { white-space: normal; width: 34%; }
.cols { display: grid; grid-template-columns: 1fr 1fr; gap: 0 8mm; }
.phones { display: flex; justify-content: space-between; gap: 5mm; margin: 2mm 0 4mm; }
.phone { margin: 0; flex: 1; text-align: center; }
.phone__body { border: 1.3mm solid #1d1917; border-radius: 5mm; overflow: hidden; background: #1d1917; box-shadow: 0 1.5mm 5mm rgba(40, 25, 15, .22); }
.phone__body img { display: block; width: 100%; border-radius: 3.4mm; }
.phone figcaption { font-size: 8.8pt; line-height: 1.35; margin-top: 2.2mm; color: #3d3632; text-align: left; }
/* coperta, parti, final */
.page--cover, .page--part, .page--end { background: radial-gradient(150mm 110mm at 78% 108%, #4a1a12 0%, #1a1412 60%); color: #f6efe4; padding: 22mm 20mm; }
.page--cover img.logo { width: 54mm; }
.page--cover .k { margin-top: auto; font-size: 9.4pt; letter-spacing: .26em; text-transform: uppercase; color: #f0875a; font-weight: 600; }
.page--cover h1 { font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 66pt; line-height: .94; text-transform: uppercase; margin: 4mm 0 7mm; letter-spacing: .01em; }
.page--cover p { font-size: 13.5pt; line-height: 1.4; max-width: 128mm; margin: 0 0 5mm; color: #e7dccb; }
.page--cover .m { font-size: 8.6pt; letter-spacing: .1em; color: #a99c8c; margin-top: 12mm; padding-top: 4mm; border-top: .25mm solid rgba(246, 239, 228, .22); }
.cover__shots { display: flex; gap: 5mm; margin: 14mm 0 0; align-items: flex-start; }
.cover__shots div { border-radius: 2mm; overflow: hidden; box-shadow: 0 3mm 9mm rgba(0, 0, 0, .5); border: .3mm solid rgba(246, 239, 228, .2); }
.cover__shots div:first-child { flex: 1.25; } .cover__shots div:last-child { flex: 1; margin-top: 12mm; }
.cover__shots img { display: block; width: 100%; }
.page--part { justify-content: center; }
.part__k { font-size: 9.4pt; letter-spacing: .26em; text-transform: uppercase; color: #f0875a; font-weight: 600; }
.page--part h1 { font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 58pt; line-height: .96; text-transform: uppercase; margin: 4mm 0 5mm; }
.page--part p { font-size: 13pt; color: #e7dccb; max-width: 130mm; margin: 0 0 12mm; }
.page--part ul { list-style: none; margin: 0; padding: 0; columns: 2; column-gap: 10mm; font-size: 10.4pt; color: #efe6d8; }
.page--part li { padding: 1.7mm 0 1.7mm 6mm; position: relative; break-inside: avoid; border-bottom: .2mm solid rgba(246, 239, 228, .13); }
.page--part li::before { content: ""; position: absolute; left: 1mm; top: 4.1mm; width: 1.9mm; height: 1.9mm; border-radius: 50%; background: #e2572b; }
.part__foot { position: absolute; left: 20mm; bottom: 12mm; font-size: 7.6pt; letter-spacing: .14em; text-transform: uppercase; color: #8d8073; }
.page--toc h2 { margin-bottom: 5mm; }
.toc { display: grid; grid-template-columns: 1fr 1fr; gap: 0 10mm; }
.toc ol { list-style: none; margin: 0; padding: 0; }
.toc li { display: flex; justify-content: space-between; gap: 3mm; padding: 1.05mm 0; border-bottom: .2mm dotted #cfc5b6; font-size: 9pt; line-height: 1.3; }
.toc li i { font-style: normal; font-weight: 600; color: #6b625b; }
.toc li.tp { margin-top: 3mm; border-bottom: .35mm solid #1d1917; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; font-size: 8.4pt; color: #b3261a; }
.toc li.tp:first-child { margin-top: 0; }
.how { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 5mm; margin-top: 7mm; }
.how div { background: #f6efe3; border-radius: 2mm; padding: 4mm; font-size: 9.2pt; }
.how b { display: block; margin-bottom: 1mm; }
.how .n { display: inline-grid; place-items: center; width: 6mm; height: 6mm; border-radius: 50%; background: #d8281b; color: #fff; font-weight: 700; font-size: 9pt; margin-bottom: 2mm; }
.page--end { justify-content: center; }
.page--end h1 { font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 44pt; line-height: 1; text-transform: uppercase; margin: 3mm 0 8mm; }
.page--end table { border-collapse: collapse; font-size: 10.4pt; color: #efe6d8; width: 100%; }
.page--end td { padding: 2.4mm 0; border-bottom: .2mm solid rgba(246, 239, 228, .16); vertical-align: top; }
.page--end td:first-child { width: 62mm; color: #f0875a; font-weight: 600; }
.page--end code { background: rgba(246, 239, 228, .12); color: #f6efe4; }
.page--end .m { margin-top: 12mm; font-size: 9pt; color: #a99c8c; }
</style></head><body>
<section class="page page--cover"><img class="logo" src="../../src/assets/img/logo-dark-bg.svg" alt="FUMURI">
  <div class="cover__shots"><div><img src="img/${content.cover[0]}.jpg" alt=""></div><div><img src="img/${content.cover[1]}.jpg" alt=""></div></div>
  <div class="k">Ghid ilustrat · versiunea ${version}</div><h1>Cum se folosește platforma</h1>
  <p>Site-ul public și panoul de administrare FUMURI Control Center, explicate pas cu pas, cu capturi de ecran numerotate.</p>
  <div class="m">restaurantfumuri.ro · office@restaurantfumuri.ro · +40749841894</div></section>
<section class="page page--toc"><header class="ph"><span>Cuprins</span><span>FUMURI · Ghid ilustrat</span></header><h2>Cuprins</h2>
  <div class="toc"><ol>${tocCol(toc.slice(0, half))}</ol><ol>${tocCol(toc.slice(half))}</ol></div>
  <div class="how"><div><span class="n">1</span><b>Numerele de pe capturi</b>Fiecare cerc roșu de pe o captură are explicația lui sub imagine, la același număr.</div>
  <div><b>Cuvintele îngroșate</b>Sunt exact numele butoanelor, ale câmpurilor și ale secțiunilor, așa cum apar pe ecran.</div>
  <div><b>Capturile</b>Sunt făcute pe site-ul de test, cu date demonstrative: comenzile, clienții și sumele din imagini nu sunt reale.</div></div>
  <footer class="pf"><span>restaurantfumuri.ro</span><span>2</span></footer></section>
${body}
<section class="page page--end"><div class="part__k">Unde găsești restul</div><h1>Alte documente și contact</h1>
  <table>${content.end.map((r) => `<tr><td>${rich(r[0])}</td><td>${rich(r[1])}</td></tr>`).join('')}</table>
  <div class="m">Ghid ilustrat · versiunea ${version} · capturi făcute pe site-ul de test, cu date demonstrative.</div></section>
</body></html>`;
}

async function pdf() {
  const missing = content.shots().filter((s) => !fs.existsSync(path.join(imgDir, s.img + '.jpg'))).map((s) => s.img);
  if (missing.length) { console.log('Lipsesc capturi: ' + missing.join(', ') + '\nRuleaza intai: node tools/guide/build.cjs capture'); return 1; }
  const htmlPath = path.join(outDir, 'ghid.html');
  fs.writeFileSync(htmlPath, buildHtml());
  const browser = await chromium.launch();
  const page = await browser.newPage();
  await page.goto('file://' + htmlPath, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(400);
  // o pagina al carei continut nu incape este semnalata, nu taiata pe tacute
  const over = await page.evaluate(() => [...document.querySelectorAll('.page')].map((p, i) => {
    const foot = p.querySelector('.pf'); const limit = foot ? foot.getBoundingClientRect().top - 6 : p.getBoundingClientRect().bottom;
    const last = [...p.children].filter((c) => !c.matches('.pf, .part__foot')).pop();
    const extra = last ? Math.round(last.getBoundingClientRect().bottom - limit) : 0;
    return extra > 0 ? `pagina ${i + 1} „${p.dataset.title || ''}”: +${extra}px` : null;
  }).filter(Boolean));
  const pagesN = await page.evaluate(() => document.querySelectorAll('.page').length);
  const out = path.join(root, 'docs/FUMURI-ghid-ilustrat.pdf');
  await page.pdf({ path: out, width: '210mm', height: '297mm', printBackground: true, preferCSSPageSize: true });
  await browser.close();
  console.log(`OK docs/FUMURI-ghid-ilustrat.pdf (${pagesN} pagini, ${(fs.statSync(out).size / 1048576).toFixed(1)} MB)`);
  if (over.length) console.log('NU INCAP:\n  ' + over.join('\n  '));
  return over.length;
}

(async () => {
  let bad = 0;
  if (mode === '' || mode === 'capture') bad += await capture();
  if (mode === '' || mode === 'pdf') bad += await pdf();
  process.exit(bad ? 1 : 0);
})();
