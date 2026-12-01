// Masurare: Google Tag Manager / GA4 / Google Ads / Meta Pixel, incarcate DOAR dupa acordul vizitatorului
// (Google Consent Mode v2 - starea implicita "denied" este setata in <head>).
const cfg = (window.FUMURI && window.FUMURI.tracking) || {};
let consent = { analytics: false, marketing: false };
let loaded = { google: false, pixel: false };
const queue = [];

function gtag() { window.dataLayer.push(arguments); }

function script(src) {
  const s = document.createElement('script');
  s.async = true;
  s.src = src;
  document.head.appendChild(s);
}

function loadGoogle() {
  if (loaded.google || !(cfg.gtm || cfg.ga4 || cfg.ads)) return;
  loaded.google = true;
  if (cfg.gtm) {
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
    script(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(cfg.gtm)}`);
    return;
  }
  const id = cfg.ga4 || cfg.ads;
  script(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`);
  gtag('js', new Date());
  if (cfg.ga4) gtag('config', cfg.ga4);
  if (cfg.ads) gtag('config', cfg.ads);
}

function loadPixel() {
  if (loaded.pixel || !cfg.pixel) return;
  loaded.pixel = true;
  /* eslint-disable */
  !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
  /* eslint-enable */
  window.fbq('init', cfg.pixel);
  window.fbq('track', 'PageView');
}

const PIXEL_EVENTS = { view_item: 'ViewContent', add_to_cart: 'AddToCart', begin_checkout: 'InitiateCheckout', purchase: 'Purchase' };

function send(name, params) {
  if (consent.analytics || consent.marketing) {
    if (cfg.gtm) {
      window.dataLayer.push({ ecommerce: null });
      window.dataLayer.push({ event: name, ecommerce: params });
    } else if (cfg.ga4) {
      gtag('event', name, params);
    }
    if (name === 'purchase' && cfg.ads && cfg.adsLabel && consent.marketing && !cfg.gtm) {
      gtag('event', 'conversion', { send_to: `${cfg.ads}/${cfg.adsLabel}`, value: params.value, currency: params.currency, transaction_id: params.transaction_id });
    }
  }
  if (consent.marketing && window.fbq && PIXEL_EVENTS[name]) {
    const ids = (params.items || []).map((i) => i.item_id);
    const data = { value: params.value, currency: params.currency || 'RON', content_ids: ids, content_type: 'product' };
    // eventID previne dubla numarare a aceleiasi achizitii.
    window.fbq('track', PIXEL_EVENTS[name], data, name === 'purchase' ? { eventID: params.transaction_id } : undefined);
  }
}

/** Trimite un eveniment e-commerce (sau il retine pana la decizia de consimtamant). */
export function track(name, params = {}) {
  if (!(cfg.gtm || cfg.ga4 || cfg.ads || cfg.pixel)) return;
  if (!consent.decided) { queue.push([name, params]); return; }
  send(name, params);
}

/** Aplica alegerea vizitatorului. */
export function applyConsent(c) {
  consent = { analytics: !!c.analytics, marketing: !!c.marketing, decided: true };
  gtag('consent', 'update', {
    analytics_storage: consent.analytics ? 'granted' : 'denied',
    ad_storage: consent.marketing ? 'granted' : 'denied',
    ad_user_data: consent.marketing ? 'granted' : 'denied',
    ad_personalization: consent.marketing ? 'granted' : 'denied',
  });
  if (consent.analytics || consent.marketing) loadGoogle();
  if (consent.marketing) loadPixel();
  while (queue.length) send(...queue.shift());
}

export const hasTracking = () => !!(cfg.gtm || cfg.ga4 || cfg.ads || cfg.pixel);
