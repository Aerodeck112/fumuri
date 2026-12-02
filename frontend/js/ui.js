// Elemente de interfata: antet, meniu mobil, navigarea pe categorii, numaratoare inversa, mesaje.
const cfg = window.FUMURI || { base: '', prefix: '', i18n: {} };

export const t = (k) => cfg.i18n[k] || k;
export const apiUrl = (path) => cfg.base + cfg.prefix + path;

export async function api(path, body) {
  const opt = { headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' }, credentials: 'same-origin' };
  if (body !== undefined) {
    opt.method = 'POST';
    opt.headers['Content-Type'] = 'application/json';
    opt.body = JSON.stringify(body);
  }
  let res;
  try {
    res = await fetch(apiUrl(path), opt);
  } catch {
    return { ok: false, error: t('error') };
  }
  let data;
  try {
    data = await res.json();
  } catch {
    data = { ok: false, error: t('error') };
  }
  if (!res.ok && data.ok !== false) data.ok = false;
  return data;
}

let toastTimer;
export function toast(message, isError = false) {
  const el = document.querySelector('[data-toast]');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-error', isError);
  el.hidden = false;
  el.style.animation = 'none';
  void el.offsetWidth;
  el.style.animation = '';
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.hidden = true; }, isError ? 5200 : 2400);
}

function header() {
  const el = document.querySelector('[data-header]');
  if (!el) return;
  const hasHero = !!document.querySelector('main > .hero:first-child');
  const update = () => el.classList.toggle('is-solid', !hasHero || window.scrollY > 40);
  update();
  window.addEventListener('scroll', update, { passive: true });
}

function nav() {
  const btn = document.querySelector('[data-nav-toggle]');
  const menu = document.getElementById('site-nav');
  if (!btn || !menu) return;
  const set = (open) => {
    btn.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
    document.body.classList.toggle('nav-open', open);
  };
  btn.addEventListener('click', () => set(btn.getAttribute('aria-expanded') !== 'true'));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) set(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
  window.matchMedia('(min-width: 1100px)').addEventListener('change', () => set(false));

  // Meniul sta mereu pe un singur rand: daca la latimea curenta nu incape, se foloseste forma compacta.
  const root = document.documentElement;
  const inner = document.querySelector('.site-header__inner');
  const overflows = () => inner.scrollWidth > inner.clientWidth + 1 || menu.getBoundingClientRect().height > inner.clientHeight;
  const fit = () => {
    root.classList.remove('nav-compact', 'nav-tight');
    if (!inner || window.innerWidth < 1100) return;
    const wasOpen = menu.classList.contains('is-open');
    // 1) totul incape? 2) fara textul telefonului si al cosului (raman pictogramele) 3) meniul compact
    if (!overflows()) { if (wasOpen) set(false); return; }
    root.classList.add('nav-tight');
    if (!overflows()) { if (wasOpen) set(false); return; }
    root.classList.remove('nav-tight');
    root.classList.add('nav-compact');
  };
  fit();
  let raf = 0;
  window.addEventListener('resize', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(fit); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
}

// Evidentiaza categoria curenta in bara de categorii a meniului.
function catNav() {
  const bar = document.querySelector('[data-cat-nav]');
  if (!bar || !('IntersectionObserver' in window)) return;
  const links = new Map();
  bar.querySelectorAll('a[href^="#"]').forEach((a) => {
    const sec = document.getElementById(decodeURIComponent(a.hash.slice(1)));
    if (sec) links.set(sec, a);
  });
  let current = null;
  const io = new IntersectionObserver((entries) => {
    entries.forEach((en) => {
      if (!en.isIntersecting) return;
      const a = links.get(en.target);
      if (!a || a === current) return;
      current?.classList.remove('is-active');
      current?.removeAttribute('aria-current');
      a.classList.add('is-active');
      a.setAttribute('aria-current', 'true');
      current = a;
      const ul = a.closest('ul');
      ul.scrollTo({ left: a.offsetLeft - ul.offsetLeft - 16, behavior: 'smooth' });
    });
  }, { rootMargin: '-25% 0px -65% 0px' });
  links.forEach((_, sec) => io.observe(sec));
}

// Timp ramas pana la termenul-limita al precomenzilor.
function countdown() {
  document.querySelectorAll('[data-countdown]').forEach((el) => {
    const end = new Date(el.dataset.countdown).getTime();
    if (Number.isNaN(end)) return;
    const tick = () => {
      const d = end - Date.now();
      if (d <= 0) {
        el.textContent = t('closed');
        return false;
      }
      const days = Math.floor(d / 864e5);
      const hours = Math.floor((d % 864e5) / 36e5);
      const mins = Math.floor((d % 36e5) / 6e4);
      el.textContent = days > 0 ? `${days} ${t('days')} ${hours} ${t('hours')}` : `${hours} ${t('hours')} ${mins} ${t('minutes')}`;
      return true;
    };
    if (tick()) {
      const id = setInterval(() => { if (!tick()) clearInterval(id); }, 30000);
    }
  });
}

// Formulare: evita trimiterea dubla.
function forms() {
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-add') || form.hasAttribute('data-coupon-form')) return;
    if (e.defaultPrevented) return;
    const btn = form.querySelector('button[type="submit"]');
    if (btn) {
      setTimeout(() => btn.classList.add('is-busy'), 0);
      setTimeout(() => btn.classList.remove('is-busy'), 8000);
    }
  });
}

// Rezervari: orele disponibile depind de ziua aleasa; tipul (masa / eveniment) schimba campurile.
function reservations() {
  const form = document.querySelector('[data-reservation]');
  const data = document.querySelector('[data-res-calendar]');
  if (!form || !data) return;
  let cal = {};
  try { cal = JSON.parse(data.textContent); } catch { return; }
  const day = form.querySelector('[data-res-day]');
  const time = form.querySelector('[data-res-time]');
  const fill = () => {
    const keep = time.value || time.dataset.selected;
    time.innerHTML = '';
    (cal[day.value] || []).forEach((tm) => {
      const o = document.createElement('option');
      o.textContent = tm;
      if (tm === keep) o.selected = true;
      time.appendChild(o);
    });
  };
  day.addEventListener('change', fill);
  const guests = form.querySelector('[data-res-guests]');
  const kind = () => (form.querySelector('[data-res-kind]:checked') || { value: 'table' }).value;
  const sync = () => {
    const ev = kind() === 'event';
    const box = form.querySelector('[data-res-event]');
    if (box) box.hidden = !ev;
    const hint = form.querySelector('[data-res-guests-hint]');
    if (hint) hint.hidden = ev;
    guests.max = ev ? 1000 : guests.dataset.max;
  };
  form.querySelectorAll('[data-res-kind]').forEach((r) => r.addEventListener('change', sync));
  sync();
}

// Catering: estimare calculata pe loc din cantitati + afisarea adresei la livrare.
function catering() {
  const form = document.querySelector('[data-catering]');
  if (!form) return;
  const total = form.querySelector('[data-cat-total]');
  const per = form.querySelector('[data-cat-per]');
  const guests = form.querySelector('[name="guests"]');
  const fmt = (c) => `${(Math.round(c) / 100).toLocaleString('ro-RO', { minimumFractionDigits: Math.round(c) % 100 ? 2 : 0, maximumFractionDigits: 2 })}\u00a0${document.documentElement.lang === 'hu' ? 'lej' : 'lei'}`;
  const calc = () => {
    if (!total) return;
    let sum = 0;
    form.querySelectorAll('[data-cat-qty]').forEach((i) => { sum += (parseFloat(String(i.value).replace(',', '.')) || 0) * parseInt(i.dataset.price, 10); });
    total.textContent = fmt(sum);
    const g = parseInt(guests.value, 10) || 0;
    per.textContent = g > 0 && sum > 0 ? fmt(sum / g) : '—';
  };
  form.addEventListener('input', calc);
  form.addEventListener('change', calc);
  form.addEventListener('click', (e) => { if (e.target.closest('[data-dec],[data-inc]')) setTimeout(calc, 0); });
  calc();
  const addr = form.querySelector('[data-cat-address]');
  form.querySelectorAll('[data-cat-ful]').forEach((r) => r.addEventListener('change', () => { if (addr) addr.hidden = form.querySelector('[data-cat-ful]:checked').value !== 'delivery'; }));
}

// Meat Atlas: alegerea unei bucati din ilustratie sau din legenda afiseaza fisa ei.
function atlas() {
  const root = document.querySelector('[data-atlas]');
  if (!root) return;
  const select = (id, scroll) => {
    const panel = root.querySelector(`[data-cut-panel="${CSS.escape(id)}"]`);
    if (!panel) return;
    root.querySelectorAll('.is-active').forEach((el) => el.classList.remove('is-active'));
    root.querySelectorAll(`[data-cut="${CSS.escape(id)}"]`).forEach((el) => el.classList.add('is-active'));
    panel.classList.add('is-active');
    if (scroll && window.matchMedia('(max-width: 999px)').matches) panel.scrollIntoView({ block: 'start', behavior: 'smooth' });
  };
  root.addEventListener('click', (e) => {
    const a = e.target.closest('[data-cut]');
    if (!a) return;
    e.preventDefault();
    select(a.dataset.cut, true);
    history.replaceState(null, '', `#${a.dataset.cut}`);
  });
  if (window.location.hash.length > 1) select(decodeURIComponent(window.location.hash.slice(1)), false);
}

// Confirmare inaintea actiunilor ireversibile: <form data-confirm="Mesaj">
function confirms() {
  document.addEventListener('submit', (e) => {
    const f = e.target.closest('form[data-confirm]');
    if (f && !window.confirm(f.dataset.confirm)) e.preventDefault();
  }, true);
}

export function initUi() {
  reservations();
  catering();
  atlas();
  confirms();
  header();
  nav();
  catNav();
  countdown();
  forms();
}

// Buton de tiparire (de exemplu cardul cadou)
document.addEventListener('click', (e) => { if (e.target.closest('[data-print]')) window.print(); });

// Cateva scantei care sar din locul atins (de exemplu la adaugarea in cos). Fara efect pentru prefers-reduced-motion.
export function sparks(el) {
  if (!el || !el.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const r = el.getBoundingClientRect();
  const x = r.left + r.width / 2;
  const y = r.top + r.height / 2;
  for (let i = 0; i < 12; i++) {
    const s = document.createElement('span');
    s.className = 'spark';
    s.style.left = `${x + (Math.random() - 0.5) * r.width * 0.7}px`;
    s.style.top = `${y}px`;
    document.body.appendChild(s);
    const dx = (Math.random() - 0.5) * 150;
    const dy = -(50 + Math.random() * 110);
    s.animate([
      { transform: 'translate(0,0) scale(1)', opacity: 1 },
      { transform: `translate(${dx * 0.6}px, ${dy}px) scale(0.9)`, opacity: 0.9, offset: 0.6 },
      { transform: `translate(${dx}px, ${dy + 40}px) scale(0.2)`, opacity: 0 },
    ], { duration: 650 + Math.random() * 500, easing: 'cubic-bezier(0.2, 0.7, 0.3, 1)' }).onfinish = () => s.remove();
  }
}
