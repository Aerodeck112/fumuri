// FUMURI — site public (punct de intrare).
import { initUi } from './ui.js';
import { initCart } from './cart.js';
import { initCheckout } from './checkout.js';
import { initConsent } from './consent.js';

initUi();
initCart();
initCheckout();
initConsent();
// Animatiile (GSAP) se incarca separat, dupa ce pagina este deja utilizabila.
import('./motion.js').then((m) => m.initMotion());
// Decorul de iarna se incarca doar cat timp este activ (clasa pusa de server pe <body>).
if (document.body.classList.contains('is-winter')) {
  import('./snow.js').then((m) => m.initSnow());
}
