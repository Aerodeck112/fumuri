// FUMURI Control Center — comportamente comune ale interfetei de administrare.
import qrcode from 'qrcode-generator';

// Confirmare inaintea actiunilor ireversibile: <form data-confirm="Mesaj">
document.addEventListener('submit', (e) => {
  const form = e.target.closest('form[data-confirm]');
  if (form && !window.confirm(form.dataset.confirm)) {
    e.preventDefault();
    return;
  }
  // Evita trimiterea dubla.
  const btn = e.target.querySelector?.('button[type="submit"]:not([data-keep])');
  if (btn && !e.defaultPrevented) setTimeout(() => { btn.disabled = true; setTimeout(() => { btn.disabled = false; }, 6000); }, 0);
});

// Confirmare pe un buton anume (cand formularul are mai multe actiuni): <button data-confirm-click="Mesaj">
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-confirm-click]');
  if (b && !window.confirm(b.dataset.confirmClick)) e.preventDefault();
});

// Meniul lateral pe ecrane mici.
const side = document.getElementById('side');
const toggle = document.querySelector('[data-side-toggle]');
if (side && toggle) {
  toggle.addEventListener('click', () => {
    const open = side.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', (e) => {
    if (side.classList.contains('is-open') && !e.target.closest('#side') && !e.target.closest('[data-side-toggle]')) side.classList.remove('is-open');
  });
}

// Cod QR pentru autentificarea in doi pasi: <div data-qr="otpauth://..."></div>
document.querySelectorAll('[data-qr]').forEach((el) => {
  const qr = qrcode(0, 'M');
  qr.addData(el.dataset.qr);
  qr.make();
  el.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
  const svg = el.querySelector('svg');
  if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'Cod QR pentru aplicația de autentificare'); svg.style.width = '200px'; svg.style.height = '200px'; }
});

// Slug generat automat din denumire: <input data-slug-source="#f-name">
const translit = { ă: 'a', â: 'a', î: 'i', ș: 's', ş: 's', ț: 't', ţ: 't', á: 'a', é: 'e', í: 'i', ó: 'o', ö: 'o', ő: 'o', ú: 'u', ü: 'u', ű: 'u' };
const slugify = (s) => s.toLowerCase().replace(/[ăâîșşțţáéíóöőúüű]/g, (c) => translit[c]).replace(/&/g, ' si ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
document.querySelectorAll('[data-slug-source]').forEach((slug) => {
  const src = document.querySelector(slug.dataset.slugSource);
  if (!src || slug.value !== '') return;
  let touched = false;
  slug.addEventListener('input', () => { touched = true; });
  src.addEventListener('input', () => { if (!touched) slug.value = slugify(src.value); });
});

// Randuri repetabile (ex. intrebari frecvente): container [data-repeater] cu <template> si buton [data-repeater-add]
document.querySelectorAll('[data-repeater]').forEach((box) => {
  const tpl = box.querySelector('template');
  const list = box.querySelector('[data-repeater-list]');
  box.addEventListener('click', (e) => {
    if (e.target.closest('[data-repeater-add]') && tpl && list) {
      const idx = Date.now().toString(36);
      const frag = document.createRange().createContextualFragment(tpl.innerHTML.replaceAll('__i__', idx));
      list.appendChild(frag);
      list.lastElementChild?.querySelector('input,textarea')?.focus();
    }
    const rm = e.target.closest('[data-repeater-remove]');
    if (rm) rm.closest('[data-repeater-row]')?.remove();
  });
});

// Previzualizarea imaginii alese dintr-o lista: <select data-preview="#img-id" data-base="/uploads/">
document.querySelectorAll('select[data-preview]').forEach((sel) => {
  const img = document.querySelector(sel.dataset.preview);
  if (!img) return;
  const update = () => {
    if (sel.value) { img.src = sel.dataset.base + sel.value.split('/').map(encodeURIComponent).join('/'); img.hidden = false; }
    else img.hidden = true;
  };
  sel.addEventListener('change', update);
});

// Reimprospatare automata (comenzile zilei): <body data-refresh="45">
const auto = document.querySelector('[data-refresh]');
if (auto) {
  const secs = parseInt(auto.dataset.refresh, 10) || 60;
  setInterval(() => {
    // Nu reincarcam cat timp utilizatorul scrie intr-un camp.
    const a = document.activeElement;
    if (a && ['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName)) return;
    window.location.reload();
  }, secs * 1000);
}

// Buton de tiparire
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

// Copiere in clipboard: <button data-copy="text">
document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(b.dataset.copy); const t = b.textContent; b.textContent = 'Copiat'; setTimeout(() => { b.textContent = t; }, 1500); } catch { /* ignoram */ }
}));

// Zonele care deruleaza (tabele late pe telefon, jurnale) pot fi parcurse si de la tastatura.
const markScrollable = () => document.querySelectorAll('.table-wrap, pre').forEach((el) => {
  const scrolls = el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1;
  if (scrolls && !el.hasAttribute('tabindex')) {
    el.tabIndex = 0;
    if (!el.hasAttribute('role')) { el.setAttribute('role', 'group'); el.setAttribute('aria-label', el.tagName === 'PRE' ? 'Text derulabil' : 'Tabel derulabil'); }
  }
});
markScrollable();
window.addEventListener('resize', markScrollable);
