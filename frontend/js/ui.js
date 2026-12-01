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
  window.matchMedia('(min-width: 961px)').addEventListener('change', () => set(false));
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

export function initUi() {
  header();
  nav();
  catNav();
  countdown();
  forms();
}
