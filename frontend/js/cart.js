// Cos de cumparaturi: adaugare, sertar lateral, pagina de cos, cupon.
import { api, sparks, t, toast } from './ui.js';
import { track } from './tracking.js';

let state = null;
let lastFocus = null;

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fmtQty = (n) => String(Math.round(n * 1000) / 1000).replace('.', ',');
const parseQty = (v) => parseFloat(String(v).replace(',', '.')) || 0;

function lineHtml(l) {
  const opts = l.options.map((o) => `<span class="cart-line__meta">+ ${esc(o.name)} ${esc(o.price)}</span>`).join('');
  const meta = [l.size, l.category, l.by_weight ? `${l.unit_price} / ${l.unit}` : ''].filter(Boolean).join(', ');
  return `<div class="cart-line" data-line="${esc(l.key)}">
    ${l.image ? `<img class="cart-line__img" src="${esc(l.image)}" alt="" width="96" height="96" loading="lazy">` : '<span class="cart-line__img"></span>'}
    <div class="cart-line__top">
      <span><a class="cart-line__name" href="${esc(l.url)}">${esc(l.name)}</a>${meta ? `<span class="cart-line__meta">${esc(meta)}</span>` : ''}${opts}</span>
      <span class="cart-line__total">${esc(l.total)}</span>
    </div>
    <div class="cart-line__bottom">
      <div class="stepper stepper--sm" data-line-stepper data-step="${l.step}" data-min="0">
        <button type="button" data-dec aria-label="${esc(t('less'))}">−</button>
        <input type="text" inputmode="decimal" value="${esc(l.qty_label)}" aria-label="${esc(t('qty'))} – ${esc(l.name)}" autocomplete="off">
        <button type="button" data-inc aria-label="${esc(t('more'))}">+</button>
        ${l.by_weight ? `<span class="stepper__unit">${esc(l.unit)}</span>` : ''}
      </div>
      <button type="button" class="cart-line__remove" data-remove>${esc(t('remove'))}</button>
    </div>
  </div>`;
}

function totalsHtml(s) {
  let h = `<div><dt>Subtotal</dt><dd>${esc(s.subtotal)}</dd></div>`;
  s.discounts.forEach((d) => { h += `<div class="totals__discount"><dt>${esc(d.label)}</dt><dd>${esc(d.amount)}</dd></div>`; });
  h += `<div class="totals__total"><dt>Total</dt><dd>${esc(s.total)}</dd></div>`;
  return h;
}

function render(s) {
  state = s;
  const has = s.lines.length > 0;
  document.querySelectorAll('[data-cart-count]').forEach((el) => {
    el.textContent = s.count_label;
    if (el.classList.contains('cart-button__count')) el.hidden = !has;
  });
  document.querySelectorAll('.cart-button[data-label]').forEach((b) => b.setAttribute('aria-label', has ? `${b.dataset.label} ${s.count_label}` : b.dataset.label));
  document.querySelectorAll('[data-cart-total]').forEach((el) => { el.textContent = has ? `· ${s.total}` : ''; });
  const bar = document.querySelector('[data-order-bar]');
  if (bar) {
    bar.classList.toggle('is-visible', has);
    const cartBtn = bar.querySelector('[data-order-bar-cart]');
    const emptyBtn = bar.querySelector('[data-order-bar-empty]');
    if (cartBtn) cartBtn.hidden = !has;
    if (emptyBtn) emptyBtn.hidden = has || !bar.classList.contains('order-bar--campaign');
  }
  const linesHtml = has ? s.lines.map(lineHtml).join('') : `<p class="drawer__empty">${esc(t('empty'))}</p>`;
  const body = document.querySelector('[data-cart-body]');
  if (body) body.innerHTML = (s.campaign ? `<p class="cart-context">${esc(s.campaign.name)}</p>` : '') + linesHtml;
  const foot = document.querySelector('[data-cart-foot]');
  if (foot) foot.hidden = !has;
  document.querySelectorAll('[data-cart-totals]').forEach((el) => { el.innerHTML = totalsHtml(s); });
  // pagina de cos
  const pageLines = document.querySelector('[data-cart-lines]');
  if (pageLines) {
    pageLines.innerHTML = has ? s.lines.map(lineHtml).join('') : '';
    document.querySelector('[data-cart-full]').hidden = !has;
    document.querySelector('[data-cart-empty]').hidden = has;
  }
  if (s.errors && s.errors.length && pageLines) toast(s.errors[0], true);
}

async function refresh() {
  const s = await api('/api/cart');
  if (s.ok) render(s);
}

function bump() {
  const btn = document.querySelector('.cart-button');
  if (!btn) return;
  btn.classList.remove('is-bump');
  void btn.offsetWidth;
  btn.classList.add('is-bump');
}

async function add(form, replace = false) {
  const qtyInput = form.querySelector('input[name="qty"]');
  const qty = qtyInput ? parseQty(qtyInput.value) : 1;
  const options = [...form.querySelectorAll('[data-option]:checked')].map((i) => parseInt(i.value, 10));
  const btn = form.querySelector('button[type="submit"]');
  btn?.classList.add('is-busy');
  const res = await api('/api/cart/add', {
    product_id: parseInt(form.dataset.product, 10),
    campaign_id: form.dataset.campaign ? parseInt(form.dataset.campaign, 10) : null,
    qty, options, replace,
  });
  btn?.classList.remove('is-busy');
  if (!res.ok) {
    if (res.conflict && window.confirm(t('replace'))) return add(form, true);
    toast(res.error || t('error'), true);
    return;
  }
  render(res);
  bump();
  sparks(btn || form.querySelector('button[type=submit]'));
  if (res.added) {
    track('add_to_cart', { currency: 'RON', value: res.added.price * res.added.qty, items: [{ item_id: String(res.added.id), item_name: res.added.name, item_category: res.added.category, price: res.added.price, quantity: res.added.qty }] });
  }
  if (btn?.classList.contains('add__quick')) {
    btn.classList.add('is-done');
    setTimeout(() => btn.classList.remove('is-done'), 1100);
    toast(`${t('added')}: ${form.dataset.name}`);
  } else if (document.querySelector('[data-cart-page]')) {
    toast(`${t('added')}: ${form.dataset.name}`);
  } else {
    openDrawer();
  }
}

function openDrawer() {
  const d = document.querySelector('[data-cart-drawer]');
  if (!d || !d.hidden) return;
  lastFocus = document.activeElement;
  d.hidden = false;
  document.body.style.overflow = 'hidden';
  d.querySelector('.drawer__panel').focus();
  if (!state) refresh();
}

function closeDrawer() {
  const d = document.querySelector('[data-cart-drawer]');
  if (!d || d.hidden) return;
  d.hidden = true;
  document.body.style.overflow = '';
  lastFocus?.focus?.();
}

// Stepper generic (formulare de adaugare): respecta pas, minim, maxim.
function stepperClick(stepper, dir) {
  const input = stepper.querySelector('input');
  const step = parseFloat(stepper.dataset.step) || 1;
  const min = parseFloat(stepper.dataset.min ?? step);
  const max = stepper.dataset.max ? parseFloat(stepper.dataset.max) : Infinity;
  let v = parseQty(input.value) + dir * step;
  v = Math.min(max, Math.max(min, Math.round(v / step) * step));
  input.value = fmtQty(v);
  input.dispatchEvent(new Event('change', { bubbles: true }));
}

let qtyTimer;
async function setLineQty(key, qty) {
  const res = await api('/api/cart/update', { key, qty });
  if (res.ok) {
    render(res);
    if (res.notice) toast(res.notice, true);
  }
}

export function initCart() {
  const initial = document.querySelector('[data-cart-initial]');
  if (initial) {
    try { render(JSON.parse(initial.textContent)); } catch { /* ignoram */ }
  } else if (document.querySelector('.cart-button__count:not([hidden])')) {
    refresh();
  }

  document.addEventListener('submit', (e) => {
    const form = e.target.closest('[data-add]');
    if (form) {
      e.preventDefault();
      add(form);
      return;
    }
    const coupon = e.target.closest('[data-coupon-form]');
    if (coupon) {
      e.preventDefault();
      const errEl = coupon.querySelector('[data-coupon-error]');
      api('/api/cart/coupon', { code: coupon.code.value.trim() }).then((res) => {
        if (res.lines) render(res);
        errEl.hidden = res.ok;
        errEl.textContent = res.ok ? '' : (res.error || t('error'));
        if (!res.ok) coupon.code.focus();
      });
    }
  });

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-cart-open]')) {
      e.preventDefault();
      // Pe pagina de cos nu deschidem sertarul.
      if (document.querySelector('[data-cart-page]')) window.location.href = state?.checkout_url || '#';
      else openDrawer();
      return;
    }
    if (e.target.closest('[data-cart-close]')) { closeDrawer(); return; }
    const stepBtn = e.target.closest('[data-dec],[data-inc]');
    if (stepBtn) {
      const dir = stepBtn.hasAttribute('data-inc') ? 1 : -1;
      const lineStepper = stepBtn.closest('[data-line-stepper]');
      if (lineStepper) {
        const key = lineStepper.closest('[data-line]').dataset.line;
        const input = lineStepper.querySelector('input');
        const step = parseFloat(lineStepper.dataset.step) || 1;
        const v = Math.max(0, Math.round((parseQty(input.value) + dir * step) * 1000) / 1000);
        input.value = fmtQty(v);
        clearTimeout(qtyTimer);
        qtyTimer = setTimeout(() => setLineQty(key, v), 280);
        return;
      }
      const stepper = stepBtn.closest('[data-stepper]');
      if (stepper) stepperClick(stepper, dir);
      return;
    }
    const rm = e.target.closest('[data-remove]');
    if (rm) {
      api('/api/cart/remove', { key: rm.closest('[data-line]').dataset.line }).then((res) => { if (res.ok) render(res); });
    }
  });

  document.addEventListener('change', (e) => {
    const lineStepper = e.target.closest('[data-line-stepper]');
    if (lineStepper && e.target.matches('input')) {
      setLineQty(lineStepper.closest('[data-line]').dataset.line, Math.max(0, parseQty(e.target.value)));
      return;
    }
    const stepper = e.target.closest('[data-stepper]');
    if (stepper && e.target.matches('input') && e.isTrusted) stepperClick(stepper, 0);
  });

  document.addEventListener('keydown', (e) => {
    const d = document.querySelector('[data-cart-drawer]');
    if (!d || d.hidden) return;
    if (e.key === 'Escape') closeDrawer();
    if (e.key === 'Tab') {
      // Mentinem focusul in interiorul sertarului.
      const f = [...d.querySelectorAll('a[href],button:not([disabled]),input')].filter((x) => x.offsetParent !== null);
      if (!f.length) return;
      const first = f[0];
      const last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  // Vizualizare produs (e-commerce).
  const view = document.querySelector('[data-view-item]');
  if (view) {
    track('view_item', { currency: 'RON', value: parseFloat(view.dataset.price), items: [{ item_id: view.dataset.product, item_name: view.dataset.name, item_category: view.dataset.category, price: parseFloat(view.dataset.price), quantity: 1 }] });
  }
}
