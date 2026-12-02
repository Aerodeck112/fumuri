// Miscare: o singura secventa orchestrata la incarcare (hero), apoi dezvaluiri si profunzime la scroll.
// Totul este dezactivat pentru prefers-reduced-motion; continutul ramane complet vizibil fara JS.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initEmbers, initSmoke } from './smoke.js';
import { initAtmosphere } from './fire.js';

function splitLines(el) {
  // Impartim titlul pe randurile reale (dupa asezarea in pagina), pastrand textul accesibil.
  const text = el.textContent.trim();
  const words = text.split(/\s+/);
  el.setAttribute('aria-label', text);
  el.textContent = '';
  const spans = words.map((w) => {
    const s = document.createElement('span');
    s.textContent = w;
    s.style.display = 'inline-block';
    el.appendChild(s);
    el.appendChild(document.createTextNode(' '));
    return s;
  });
  const lines = [];
  let top = null;
  spans.forEach((s) => {
    if (top === null || Math.abs(s.offsetTop - top) > 4) {
      lines.push([]);
      top = s.offsetTop;
    }
    lines[lines.length - 1].push(s.textContent);
  });
  el.textContent = '';
  return lines.map((ws) => {
    const line = document.createElement('span');
    line.className = 'line';
    line.setAttribute('aria-hidden', 'true');
    const inner = document.createElement('span');
    inner.textContent = ws.join(' ');
    line.appendChild(inner);
    el.appendChild(line);
    return inner;
  });
}

export async function initMotion() {
  // Asteptam fonturile (cel mult 1,2 s), ca titlul sa fie impartit pe randurile lui reale si fara salturi de layout.
  if (document.fonts && document.fonts.ready) {
    await Promise.race([document.fonts.ready, new Promise((r) => setTimeout(r, 1200))]);
  }
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hero = document.querySelector('[data-hero]');

  if (hero && !reduce) {
    const smoke = hero.querySelector('[data-smoke]');
    const embers = hero.querySelector('[data-embers]');
    const start = () => {
      if (smoke) initSmoke(smoke, hero);
      if (embers) initEmbers(embers, hero);
    };
    // Efectele pornesc dupa ce pagina este interactiva, ca sa nu intarzie afisarea continutului.
    if ('requestIdleCallback' in window) requestIdleCallback(start, { timeout: 1200 });
    else setTimeout(start, 400);
  }
  document.documentElement.classList.remove('motion-pending');
  if (reduce) return;
  // Fum si scantei pe restul paginii (pagini interioare, benzi, subsol), dupa ce pagina este utilizabila.
  if ('requestIdleCallback' in window) requestIdleCallback(initAtmosphere, { timeout: 1500 });
  else setTimeout(initAtmosphere, 600);

  gsap.registerPlugin(ScrollTrigger);
  document.documentElement.classList.add('motion');

  // --- Secventa de intrare a hero-ului
  if (hero) {
    const title = hero.querySelector('[data-split]');
    const lines = title ? splitLines(title) : [];
    const reveals = hero.querySelectorAll('[data-reveal]');
    const media = hero.querySelector('[data-hero-media] img');
    const tl = gsap.timeline({ defaults: { ease: 'power4.out' } });
    if (media) tl.fromTo(media, { scale: 1.12, opacity: 0.35 }, { scale: 1, opacity: 1, duration: 2.2, ease: 'power2.out' }, 0);
    if (lines.length) tl.to(lines, { y: 0, duration: 1.15, stagger: 0.09 }, 0.15);
    if (reveals.length) tl.to(reveals, { opacity: 1, y: 0, duration: 0.9, stagger: 0.1, ease: 'power3.out' }, 0.55);
    // Profunzime la scroll: fotografia ramane in urma, textul se estompeaza.
    if (media) {
      gsap.to(hero.querySelector('[data-hero-media]'), { yPercent: 14, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
    }
    gsap.to(hero.querySelector('.hero__content'), { yPercent: -8, opacity: 0.25, ease: 'none', scrollTrigger: { trigger: hero, start: '55% top', end: 'bottom top', scrub: true } });
  }
  // Elemente [data-reveal] / [data-split] din afara hero-ului nu exista: restul paginii nu "pluteste" la fiecare sectiune.

  // --- Fotografiile platourilor: dezvaluire prin decupaj (o singura data)
  gsap.utils.toArray('[data-clip]').forEach((el) => {
    const img = el.querySelector('img');
    gsap.timeline({ scrollTrigger: { trigger: el, start: 'top 82%', once: true } })
      .to(el, { clipPath: 'inset(0 0 0% 0)', duration: 1.25, ease: 'power3.inOut' })
      .to(img, { scale: 1, duration: 1.6, ease: 'power3.out' }, 0.1);
  });

  // --- Profunzime: perechi de fotografii care se misca in sens opus
  gsap.utils.toArray('[data-depth]').forEach((el) => {
    const dir = el.dataset.depth === '-1' ? -1 : 1;
    gsap.fromTo(el, { y: 36 * dir }, { y: -36 * dir, ease: 'none', scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: 0.6 } });
  });
  gsap.utils.toArray('[data-depth-wide] img').forEach((img) => {
    gsap.fromTo(img, { yPercent: -12 }, { yPercent: 0, ease: 'none', scrollTrigger: { trigger: img.closest('[data-depth-wide]'), start: 'top bottom', end: 'bottom top', scrub: true } });
  });

  // Recalculam pozitiile dupa incarcarea imaginilor.
  window.addEventListener('load', () => ScrollTrigger.refresh());
}
