// Finalizarea comenzii: alegerea zilei si a intervalului, recalcularea totalurilor, pagina comenzii.
import { api, toast } from './ui.js';
import { track } from './tracking.js';

function bindDays(root) {
  root.querySelectorAll('[data-day]').forEach((radio) => {
    radio.addEventListener('change', () => {
      root.querySelectorAll('[data-day-slots]').forEach((box) => {
        const on = box.dataset.daySlots === radio.value;
        box.hidden = !on;
        if (!on) box.querySelectorAll('input:checked').forEach((i) => { i.checked = false; });
      });
    });
  });
}

export function initCheckout() {
  const form = document.querySelector('[data-checkout]');
  if (form) {
    const slots = form.querySelector('[data-slots]');
    const payment = form.querySelector('[data-payment]');
    const totals = form.querySelector('[data-totals]');
    const submit = form.querySelector('[data-submit]');
    bindDays(slots);

    const recalc = async () => {
      const data = new FormData(form);
      const res = await api('/api/checkout/quote', {
        fulfillment: data.get('fulfillment'),
        payment_method: data.get('payment_method'),
        slot_id: parseInt(data.get('slot_id') || '0', 10),
        email: data.get('email'),
        use_wallet: data.get('use_wallet') === '1',
      });
      if (res.redirect) { window.location.href = res.redirect; return; }
      if (!res.ok) { toast(res.error || 'Eroare', true); return; }
      slots.innerHTML = res.slots_html;
      payment.innerHTML = res.payment_html;
      totals.innerHTML = res.totals_html;
      submit.textContent = res.submit_label;
      bindDays(slots);
      const delivery = form.querySelector('[data-delivery-fields]');
      if (delivery) delivery.hidden = res.fulfillment !== 'delivery';
    };
    form.addEventListener('change', (e) => { if (e.target.matches('[data-recalc]')) recalc(); });

    form.addEventListener('submit', (e) => {
      // Validare usoara in browser; validarea reala se face pe server.
      const firstInvalid = [...form.querySelectorAll('input[required], textarea[required]')].find((i) => {
        if (i.closest('[hidden]')) return false;
        if (i.type === 'radio') return !form.querySelector(`input[name="${i.name}"]:checked`);
        return !i.checkValidity();
      });
      if (firstInvalid) {
        e.preventDefault();
        submit.classList.remove('is-busy');
        const target = firstInvalid.type === 'radio' ? firstInvalid.closest('fieldset') : firstInvalid;
        target.scrollIntoView({ block: 'center', behavior: 'smooth' });
        if (firstInvalid.type !== 'radio') firstInvalid.reportValidity();
        else toast(firstInvalid.name === 'slot_id' ? (document.querySelector('[data-when-legend]')?.textContent || '') : (firstInvalid.closest('fieldset')?.querySelector('legend')?.textContent || ''), true);
      }
    });

    const items = document.querySelector('[data-checkout-items]');
    if (items) {
      try { track('begin_checkout', { currency: 'RON', ...JSON.parse(items.textContent) }); } catch { /* ignoram */ }
    }
  }

  // Pagina comenzii: eveniment de achizitie (o singura data) + reimprospatare cat timp plata e in asteptare.
  const purchase = document.querySelector('[data-purchase]');
  if (purchase) {
    try {
      const data = JSON.parse(purchase.textContent);
      const key = `fumuri_purchase_${data.transaction_id}`;
      if (!localStorage.getItem(key)) {
        localStorage.setItem(key, '1');
        track('purchase', data);
      }
      fetch(purchase.dataset.ack, { method: 'POST', headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => {});
    } catch { /* ignoram */ }
  }
  if (document.querySelector('.order-head--pending_payment')) {
    setTimeout(() => window.location.reload(), 20000);
  }
}
