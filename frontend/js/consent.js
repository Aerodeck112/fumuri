// Banner de consimtamant pentru cookie-uri (apare doar daca exista servicii de masurare configurate).
import { applyConsent, hasTracking } from './tracking.js';

const COOKIE = 'fumuri_consent';

function read() {
  const m = document.cookie.match(new RegExp(`(?:^|; )${COOKIE}=([^;]+)`));
  if (!m) return null;
  try {
    const v = JSON.parse(decodeURIComponent(m[1]));
    return typeof v === 'object' && v ? v : null;
  } catch {
    return null;
  }
}

function write(value) {
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${COOKIE}=${encodeURIComponent(JSON.stringify(value))}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax${secure}`;
}

export function initConsent() {
  if (!hasTracking()) return;
  const box = document.querySelector('[data-consent]');
  if (!box) return;
  const form = box.querySelector('[data-consent-form]');
  const decide = (c) => {
    write({ analytics: !!c.analytics, marketing: !!c.marketing, t: Date.now() });
    applyConsent(c);
    box.hidden = true;
  };
  const saved = read();
  if (saved) applyConsent(saved);
  else box.hidden = false;

  box.querySelector('[data-consent-accept]').addEventListener('click', () => {
    if (!form.hidden) decide({ analytics: form.analytics.checked, marketing: form.marketing.checked });
    else decide({ analytics: true, marketing: true });
  });
  box.querySelector('[data-consent-reject]').addEventListener('click', () => decide({ analytics: false, marketing: false }));
  box.querySelector('[data-consent-custom]').addEventListener('click', (e) => {
    form.hidden = false;
    e.currentTarget.hidden = true;
    box.querySelector('[data-consent-accept]').textContent = box.dataset.saveLabel || 'OK';
    form.analytics.focus();
  });
  document.querySelectorAll('[data-consent-open]').forEach((b) => b.addEventListener('click', () => {
    const cur = read() || {};
    form.hidden = false;
    form.analytics.checked = !!cur.analytics;
    form.marketing.checked = !!cur.marketing;
    box.querySelector('[data-consent-custom]').hidden = true;
    box.querySelector('[data-consent-accept]').textContent = box.dataset.saveLabel || 'OK';
    box.hidden = false;
    box.querySelector('h2').scrollIntoView({ block: 'nearest' });
  }));
}
