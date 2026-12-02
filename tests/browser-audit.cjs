/**
 * Audit in browser al site-ului (Playwright + axe-core). Ruleaza pe serverul local de dezvoltare.
 *   1. parcurge toate linkurile si resursele interne (coduri de raspuns);
 *   2. verifica fiecare tip de pagina pe 4 latimi de ecran: depasire orizontala, erori in consola, cereri esuate;
 *   3. ruleaza axe-core (WCAG 2.0/2.1/2.2 A + AA, bune practici) pe mobil si desktop, public si Control Center.
 *
 * Cerinte: `playwright` si `axe-core` disponibile pentru Node (NODE_PATH), serverul pornit pe 127.0.0.1:8080,
 * modulele optionale (rezervari, catering, club, limbile hu/en) activate in baza de date de dezvoltare.
 *   node tests/browser-audit.cjs [raport.json]
 */
const { chromium } = require('playwright');
const fs = require('fs');
const B = process.env.BASE || 'http://127.0.0.1:8080';
const axeSource = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const PUBLIC = ['/', '/platouri-craciun/', '/platouri-revelion/', '/meniu', '/produs/southern-combo', '/cos', '/comanda', '/contact', '/rezervari', '/catering', '/club', '/card-cadou',
  '/meat-atlas', '/smoke-lab', '/restaurant', '/on-wheels', '/termeni-si-conditii', '/alergeni', '/regulament-fumuri-club', '/hu', '/hu/meniu', '/hu/meat-atlas', '/hu/termeni-si-conditii', '/en', '/en/club', '/en/smoke-lab', '/en/alergeni', '/pagina-care-nu-exista'];
const ADMIN = ['', 'comenzi', 'azi', 'comenzi/productie', 'capacitate', 'rezervari', 'catering', 'produse', 'produse/nou', 'categorii', 'optiuni', 'fotografii', 'campanii', 'promotii', 'club',
  'club/setari', 'club/carduri', 'rapoarte', 'newsletter', 'newsletter/nou', 'clienti', 'plati', 'pagini', 'continut', 'traduceri', 'emailuri', 'seo', 'marketing', 'program', 'setari', 'utilizatori', 'securitate', 'mentenanta', 'backup', 'actualizari', 'profil'];
const WIDTHS = [[360, 740], [768, 1024], [1280, 800], [1920, 1080]];

async function crawl() {
  const seen = new Map();
  const queue = ['/', '/hu', '/en', '/sitemap.xml', '/robots.txt'];
  const bad = [];
  while (queue.length && seen.size < 900) {
    const path = queue.shift();
    if (seen.has(path)) continue;
    let res, raw;
    try { res = await fetch(B + path, { redirect: 'manual' }); raw = Buffer.from(await res.arrayBuffer()); } catch (e) { seen.set(path, 0); bad.push([path, 'eroare retea']); continue; }
    seen.set(path, res.status);
    if (res.status >= 300 && res.status < 400) {
      const loc = res.headers.get('location') || '';
      const u = new URL(loc, B + path);
      if (u.origin === B) queue.push(u.pathname + u.search);
      continue;
    }
    if (res.status !== 200) { bad.push([path, res.status]); continue; }
    const type = res.headers.get('content-type') || '';
    if (!/html|xml|css/.test(type)) continue;
    const body = raw.toString('utf8');
    const found = new Set();
    for (const m of body.matchAll(/(?:href|src)="([^"#]+)(?:#[^"]*)?"/g)) found.add(m[1]);
    for (const m of body.matchAll(/srcset="([^"]+)"/g)) m[1].split(',').forEach((s) => found.add(s.trim().split(/\s+/)[0]));
    for (const m of body.matchAll(/<loc>([^<]+)<\/loc>/g)) found.add(m[1]);
    for (const m of body.matchAll(/url\((['"]?)([^'")]+)\1\)/g)) if (/css/.test(type) || /html/.test(type)) found.add(new URL(m[2], B + path).pathname);
    for (let h of found) {
      h = h.replace(/&amp;/g, '&');
      if (/^(mailto:|tel:|data:|javascript:)/.test(h)) continue;
      let u; try { u = new URL(h, B + path); } catch { continue; }
      if (u.origin !== B && !h.includes('127.0.0.1')) continue;
      const p = u.pathname + u.search;
      if (/^\/(control|cron|webhooks|plata)\b/.test(u.pathname)) continue;
      if (!seen.has(p)) queue.push(p);
    }
  }
  return { checked: seen.size, bad };
}

(async () => {
  const report = { crawl: await crawl(), overflow: [], console: [], failed: [], axe: {} };
  const browser = await chromium.launch();
  const axeRun = async (page, label) => {
    await page.evaluate(axeSource);
    const r = await page.evaluate(() => window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] }));
    for (const v of r.violations) {
      const key = v.id + ' [' + v.impact + '] ' + v.help;
      (report.axe[key] = report.axe[key] || []).push(label + ' → ' + v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | '));
    }
    return r.passes.length;
  };
  let axePasses = 0, pagesChecked = 0;

  // --- public
  for (const [w, h] of WIDTHS) {
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce', isMobile: w < 500, hasTouch: w < 500 });
    const page = await ctx.newPage();
    let current = '';
    page.on('console', (m) => { if (m.type() === 'error' && !/404 \(Not Found\)/.test(m.text())) report.console.push(`${w}px ${current}: ${m.text()}`); });
    page.on('pageerror', (e) => report.console.push(`${w}px ${current}: PAGEERROR ${e.message}`));
    page.on('response', (r) => { if (r.status() >= 400 && r.url().startsWith(B) && !(current === '/pagina-care-nu-exista' && r.status() === 404)) report.failed.push(`${w}px ${current}: ${r.status()} ${r.url().replace(B, '')}`); });
    // un produs in cos, ca pagina de comanda sa fie reala
    await page.goto(B + '/platouri-craciun/', { waitUntil: 'load' });
    await page.evaluate(async () => {
      const f = document.querySelector('[data-add]');
      await fetch('/api/cart/add', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'fetch' },
        body: JSON.stringify({ product_id: +f.dataset.product, qty: 1, campaign_id: f.dataset.campaign ? +f.dataset.campaign : null }) });
    });
    for (const path of PUBLIC) {
      current = path;
      await page.goto(B + path, { waitUntil: 'load' });
      await page.waitForTimeout(350);
      const o = await page.evaluate(() => {
        const de = document.documentElement;
        const over = de.scrollWidth - de.clientWidth;
        let worst = '';
        if (over > 1) {
          let max = 0;
          document.querySelectorAll('body *').forEach((el) => { const r = el.getBoundingClientRect(); if (r.right > de.clientWidth + 1 && r.width > 0 && r.right - de.clientWidth > max && getComputedStyle(el).position !== 'fixed') { max = r.right - de.clientWidth; worst = el.tagName.toLowerCase() + '.' + String(el.className).split(' ')[0]; } });
        }
        return { over, worst };
      });
      if (o.over > 1) report.overflow.push(`${w}px ${path}: +${o.over}px (${o.worst})`);
      // meniul principal: pe ecranele de laptop si desktop sta pe un singur rand, fara forma compacta
      if (w >= 1280 && ['/', '/hu', '/en', '/meniu'].includes(path)) {
        const nav = await page.evaluate(() => ({ compact: document.documentElement.classList.contains('nav-compact'),
          rows: new Set([...document.querySelectorAll('.site-nav > ul > li')].map((l) => Math.round(l.getBoundingClientRect().top / 6))).size }));
        if (nav.compact || nav.rows !== 1) report.overflow.push(`${w}px ${path}: meniul nu este pe un singur rand (randuri: ${nav.rows}, compact: ${nav.compact})`);
      }
      pagesChecked++;
      if (w === 360 || w === 1280) axePasses += await axeRun(page, `${w}px ${path}`);
    }
    await ctx.close();
  }

  // --- Control Center
  for (const [w, h] of [[390, 800], [1280, 800]]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce' });
    const page = await ctx.newPage();
    let current = 'login';
    page.on('console', (m) => { if (m.type() === 'error') report.console.push(`admin ${w}px ${current}: ${m.text()}`); });
    page.on('pageerror', (e) => report.console.push(`admin ${w}px ${current}: PAGEERROR ${e.message}`));
    page.on('response', (r) => { if (r.status() >= 400 && r.url().startsWith(B)) report.failed.push(`admin ${w}px ${current}: ${r.status()} ${r.url().replace(B, '')}`); });
    await page.goto(B + '/control/login', { waitUntil: 'load' });
    axePasses += await axeRun(page, `admin ${w}px login`);
    await page.fill('input[name=email]', process.env.ADMIN_EMAIL || 'admin@fumuri.test');
    await page.fill('input[name=password]', process.env.ADMIN_PASS || 'Fumuri-Dev-2026!');
    await page.locator('form button[type=submit]').first().click();
    await page.waitForLoadState('load');
    for (const p of ADMIN) {
      current = '/' + p;
      await page.goto(B + '/control' + (p ? '/' + p : ''), { waitUntil: 'load' });
      await page.waitForTimeout(150);
      const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (over > 1) report.overflow.push(`admin ${w}px /${p}: +${over}px`);
      pagesChecked++;
      axePasses += await axeRun(page, `admin ${w}px /${p}`);
    }
    await ctx.close();
  }
  await browser.close();
  report.summary = { linksChecked: report.crawl.checked, brokenLinks: report.crawl.bad.length, pageViewsChecked: pagesChecked, overflow: report.overflow.length, consoleErrors: report.console.length,
    failedRequests: report.failed.length, axeRulesViolated: Object.keys(report.axe).length, axeChecksPassed: axePasses };
  if (process.argv[2]) fs.writeFileSync(process.argv[2], JSON.stringify(report, null, 2));
  console.log(JSON.stringify(report.summary, null, 2));
  for (const k of ['overflow', 'console', 'failed']) if (report[k].length) console.log('\n' + k.toUpperCase() + ':\n' + [...new Set(report[k])].slice(0, 40).join('\n'));
  if (report.crawl.bad.length) console.log('\nLINKURI RUPTE:\n' + report.crawl.bad.map((b) => b.join(' → ')).join('\n'));
  for (const [k, v] of Object.entries(report.axe)) console.log('\nAXE ' + k + ' (' + v.length + ' pagini)\n  ' + v.slice(0, 6).join('\n  '));
})();
