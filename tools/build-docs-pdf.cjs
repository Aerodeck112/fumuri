/**
 * Genereaza PDF-urile de documentatie:
 *   docs/FUMURI-prezentare.pdf          din docs/prezentare/prezentare.html (diapozitive 16:9)
 *   docs/FUMURI-ghid-de-utilizare.pdf   din docs/ghid-utilizare.md (A4)
 * Cerinte (doar pentru generare, nu pentru site): Node cu `playwright` si `marked` disponibile (NODE_PATH).
 *   node tools/build-docs-pdf.cjs [prezentare|ghid]
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const only = process.argv[2] || '';
const version = (fs.readFileSync(path.join(root, 'src/app/version.php'), 'utf8').match(/'([\d.]+)'/) || [])[1] || '';

const guideCss = `
@font-face { font-family: "Big Shoulders Display"; src: url("../src/assets/fonts/big-shoulders-display-latin-ext-wght-normal.woff2") format("woff2"); font-weight: 100 900; unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF; }
@font-face { font-family: "Big Shoulders Display"; src: url("../src/assets/fonts/big-shoulders-display-latin-wght-normal.woff2") format("woff2"); font-weight: 100 900; }
@font-face { font-family: "Jost"; src: url("../src/assets/fonts/jost-latin-ext-wght-normal.woff2") format("woff2"); font-weight: 100 900; unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF; }
@font-face { font-family: "Jost"; src: url("../src/assets/fonts/jost-latin-wght-normal.woff2") format("woff2"); font-weight: 100 900; }
* { box-sizing: border-box; }
html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: "Jost", system-ui, sans-serif; font-size: 10.6pt; line-height: 1.5; color: #1d1917; margin: 0; }
.cover { height: 257mm; display: flex; flex-direction: column; justify-content: flex-end; padding: 0 0 12mm; page-break-after: always; }
.cover img { width: 62mm; margin-bottom: auto; }
.cover .k { font-size: 10pt; letter-spacing: .2em; text-transform: uppercase; color: #a3160c; font-weight: 600; }
.cover h1 { page-break-after: auto; font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 54pt; line-height: 1; text-transform: uppercase; margin: 3mm 0 5mm; border: 0; padding: 0; }
.cover p { font-size: 13pt; max-width: 130mm; color: #4a423d; margin: 0 0 3mm; }
.cover .m { font-size: 9.5pt; color: #7a7068; margin-top: 8mm; }
h1 { font-family: "Big Shoulders Display", Impact, sans-serif; font-size: 27pt; line-height: 1.08; text-transform: uppercase; margin: 11mm 0 4mm; padding-top: 3mm; border-top: 1.2mm solid #c41f10; page-break-after: avoid; }
.toc + h1 { margin-top: 0; }
h2 { font-size: 14.5pt; font-weight: 600; margin: 8mm 0 2mm; page-break-after: avoid; }
h3 { font-size: 11.5pt; font-weight: 600; margin: 5mm 0 1.5mm; page-break-after: avoid; }
p { margin: 0 0 2.4mm; }
ul, ol { margin: 0 0 3mm; padding-left: 5.5mm; }
li { margin-bottom: 1.2mm; }
li > ul, li > ol { margin-top: 1.2mm; }
strong { font-weight: 600; }
a { color: #a3160c; text-decoration: none; }
code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 9pt; background: #f1ebe2; padding: .3mm 1.2mm; border-radius: 1mm; }
pre { background: #f1ebe2; padding: 3mm; border-radius: 1.5mm; font-size: 8.8pt; overflow: hidden; white-space: pre-wrap; }
pre code { background: none; padding: 0; }
table { border-collapse: collapse; width: 100%; margin: 2mm 0 4mm; font-size: 9.8pt; page-break-inside: avoid; }
th { text-align: left; font-weight: 600; background: #f1ebe2; padding: 1.6mm 2.2mm; border-bottom: .3mm solid #c9bfb1; }
td { padding: 1.6mm 2.2mm; border-bottom: .2mm solid #ddd4c6; vertical-align: top; }
blockquote { margin: 3mm 0; padding: 2.5mm 4mm; border-left: 1mm solid #c41f10; background: #faf6ef; page-break-inside: avoid; }
blockquote p:last-child { margin-bottom: 0; }
figure { margin: 3mm 0 5mm; page-break-inside: avoid; }
figure img { display: block; max-width: 100%; border: .25mm solid #c9bfb1; border-radius: 1.2mm; }
figure.phone { float: right; width: 44mm; margin: 0 0 3mm 6mm; }
figure.half img { max-height: 92mm; }
figcaption { font-size: 8.8pt; color: #6b625b; margin-top: 1.2mm; }
.toc { page-break-after: always; }
.toc h2 { margin-top: 0; }
.toc ol { list-style: none; padding: 0; columns: 1; }
.toc li { display: flex; gap: 3mm; border-bottom: .2mm dotted #c9bfb1; padding: 1.3mm 0; margin: 0; }
.toc li span { color: #a3160c; font-weight: 600; width: 7mm; }
hr { border: 0; border-top: .2mm solid #ddd4c6; margin: 5mm 0; }
`;

(async () => {
  const browser = await chromium.launch();
  if (only === '' || only === 'prezentare') {
    const page = await browser.newPage({ viewport: { width: 1280, height: 720 } });
    await page.goto('file://' + path.join(root, 'docs/prezentare/prezentare.html'), { waitUntil: 'load' });
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(500);
    await page.pdf({ path: path.join(root, 'docs/FUMURI-prezentare.pdf'), width: '1280px', height: '720px', printBackground: true, preferCSSPageSize: true });
    console.log('OK docs/FUMURI-prezentare.pdf');
    await page.close();
  }
  if (only === '' || only === 'ghid') {
    const { marked } = require('marked');
    let md = fs.readFileSync(path.join(root, 'docs/ghid-utilizare.md'), 'utf8');
    // ![text](img/x.jpg){.clasa} → figura cu legenda
    md = md.replace(/!\[([^\]]*)\]\(([^)]+)\)(\{\.([a-z]+)\})?/g, (_, alt, src, __, cls) => `<figure class="${cls || ''}"><img src="${src}" alt=""><figcaption>${alt}</figcaption></figure>`);
    const first = md.indexOf('\n# ');
    const intro = md.slice(0, first);
    const body = marked.parse(md.slice(first), { mangle: false, headerIds: false });
    const title = (intro.match(/^title:\s*(.+)$/m) || [])[1] || 'FUMURI – ghid de utilizare';
    const sub = (intro.match(/^subtitle:\s*(.+)$/m) || [])[1] || '';
    const meta = (intro.match(/^meta:\s*(.+)$/m) || [])[1] || '';
    const chapters = [...md.matchAll(/^# (.+)$/gm)].map((m) => m[1]);
    const toc = `<div class="toc"><h2>Cuprins</h2><ol>${chapters.map((c) => { const m = c.match(/^(\d+)\.\s*(.+)$/); return `<li><span>${m ? m[1] : ''}</span>${m ? m[2] : c}</li>`; }).join('')}</ol></div>`;
    const html = `<!doctype html><html lang="ro"><head><meta charset="utf-8"><title>${title}</title><style>${guideCss}</style></head><body>
      <div class="cover"><img src="../src/assets/img/logo-light-bg.svg" alt="FUMURI"><div class="k">Ghid de utilizare · versiunea ${version}</div><h1>${title}</h1><p>${sub}</p><div class="m">${meta}</div></div>${toc}${body}</body></html>`;
    const tmp = path.join(root, 'docs/_ghid.html');
    fs.writeFileSync(tmp, html);
    const page = await browser.newPage();
    await page.goto('file://' + tmp, { waitUntil: 'load' });
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(500);
    await page.pdf({ path: path.join(root, 'docs/FUMURI-ghid-de-utilizare.pdf'), format: 'A4', printBackground: true, margin: { top: '18mm', bottom: '20mm', left: '18mm', right: '18mm' }, displayHeaderFooter: true,
      headerTemplate: '<span></span>', footerTemplate: '<div style="width:100%;font-size:8px;color:#7a7068;padding:0 18mm;display:flex;justify-content:space-between;font-family:sans-serif"><span>FUMURI – ghid de utilizare · v' + version + '</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>' });
    fs.unlinkSync(tmp);
    console.log('OK docs/FUMURI-ghid-de-utilizare.pdf');
    await page.close();
  }
  await browser.close();
})();
