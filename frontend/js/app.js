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
