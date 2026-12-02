// Atmosfera: fum care se ridica lent (canvas 2D, rezolutie redusa) si scantei, pe toate paginile.
// Fiecare strat ruleaza doar cat timp sectiunea lui este vizibila si pagina este in prim-plan.
// Nu porneste pentru prefers-reduced-motion (apelat din motion.js doar cand miscarea este permisa).
import { initEmbers } from './smoke.js';

// Un "nor" moale, desenat o singura data si refolosit pentru toate rotocoalele de fum.
let puff = null;
function puffSprite() {
  if (puff) return puff;
  const s = 256;
  puff = document.createElement('canvas');
  puff.width = s;
  puff.height = s;
  const c = puff.getContext('2d');
  // Multe pete mici, suprapuse neregulat: marginile ies destramate, nu rotunde.
  for (let i = 0; i < 26; i++) {
    const a = Math.random() * Math.PI * 2;
    const d = Math.pow(Math.random(), 0.7) * 78;
    const x = s / 2 + Math.cos(a) * d * 1.15;
    const y = s / 2 + Math.sin(a) * d * 0.8;
    const r = 16 + Math.random() * 34;
    const g = c.createRadialGradient(x, y, 0, x, y, r);
    g.addColorStop(0, 'rgba(212,202,190,0.16)');
    g.addColorStop(0.6, 'rgba(200,190,180,0.06)');
    g.addColorStop(1, 'rgba(190,180,170,0)');
    c.fillStyle = g;
    c.beginPath();
    c.arc(x, y, r, 0, 6.2832);
    c.fill();
  }
  return puff;
}

/**
 * Fum: rotocoale mari, foarte transparente, care urca, se rotesc si se destrama.
 * @param {HTMLCanvasElement} canvas
 * @param {Element} host sectiunea care contine stratul
 * @param {{density?: number, warm?: boolean}} opts
 */
export function initWisps(canvas, host, opts = {}) {
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  const SCALE = 0.5; // fumul este oricum difuz: jumatate de rezolutie
  const sprite = puffSprite();
  let w = 0;
  let h = 0;
  const resize = () => {
    w = canvas.clientWidth;
    h = canvas.clientHeight;
    canvas.width = Math.max(1, Math.round(w * SCALE));
    canvas.height = Math.max(1, Math.round(h * SCALE));
    ctx.setTransform(SCALE, 0, 0, SCALE, 0, 0);
  };
  resize();
  window.addEventListener('resize', resize, { passive: true });
  const small = window.innerWidth < 760;
  const count = Math.round((small ? 8 : 16) * (opts.density || 1));
  const spawn = (p = {}, anywhere = false) => {
    p.size = (small ? 170 : 240) + Math.random() * (small ? 160 : 300);
    p.x = Math.random() * w;
    p.y = anywhere ? Math.random() * (h + p.size * 0.4) : h + p.size * 0.35;
    p.vy = 9 + Math.random() * 15;
    p.vx = (Math.random() - 0.5) * 8;
    p.rot = Math.random() * 6.28;
    p.vr = (Math.random() - 0.5) * 0.12;
    p.life = anywhere ? Math.random() * 8 : 0;
    p.ttl = 16 + Math.random() * 14;
    p.max = 0.45 + Math.random() * 0.45;
    p.phase = Math.random() * 6.28;
    return p;
  };
  const parts = Array.from({ length: count }, () => spawn({}, true));
  let visible = false;
  let raf = 0;
  let last = performance.now();
  let acc = 0;
  const frame = (now) => {
    raf = 0;
    if (!visible || document.hidden) return;
    const dt = Math.min(0.08, (now - last) / 1000);
    last = now;
    acc += dt;
    raf = requestAnimationFrame(frame);
    if (acc < 1 / 32) return; // ~30 de cadre pe secunda sunt de ajuns pentru fum
    const step = acc;
    acc = 0;
    ctx.clearRect(0, 0, w, h);
    for (const p of parts) {
      p.life += step;
      p.y -= p.vy * step;
      p.x += (p.vx + Math.sin(p.life * 0.35 + p.phase) * 7) * step;
      p.rot += p.vr * step;
      const k = p.life / p.ttl;
      if (k >= 1 || p.y < -p.size) { spawn(p); continue; }
      const grow = 0.7 + k * 0.75;
      const size = p.size * grow;
      ctx.globalAlpha = Math.sin(Math.min(1, k) * Math.PI) * p.max;
      ctx.setTransform(SCALE, 0, 0, SCALE, p.x * SCALE, p.y * SCALE);
      ctx.rotate(p.rot);
      ctx.drawImage(sprite, -size * 0.7, -size / 2, size * 1.4, size); // usor alungit, ca o dara de fum
    }
    ctx.setTransform(SCALE, 0, 0, SCALE, 0, 0);
    ctx.globalAlpha = 1;
  };
  const kick = () => { last = performance.now(); if (!raf && visible && !document.hidden) raf = requestAnimationFrame(frame); };
  new IntersectionObserver(([en]) => { visible = en.isIntersecting; kick(); }, { threshold: 0.01 }).observe(host);
  document.addEventListener('visibilitychange', kick);
  canvas.classList.add('is-on');
}

// Unde apare atmosfera: [selector, fum (densitate) | 0, scantei]
const HOSTS = [
  ['.page-head', 1, true],
  ['.band--call', 0.9, true],
  ['.band--story', 0.7, false],
  ['.band--places', 0.7, false],
  ['.band--intro', 0.6, false],
  ['.site-footer', 0, true],
];

export function initAtmosphere() {
  const seen = new Set();
  HOSTS.forEach(([sel, wisps, embers]) => {
    document.querySelectorAll(sel).forEach((host) => {
      if (seen.has(host) || host.closest('[data-hero]') || host.offsetHeight < 120) return;
      seen.add(host);
      const fx = document.createElement('div');
      fx.className = 'fx';
      fx.setAttribute('aria-hidden', 'true');
      host.classList.add('has-fx');
      host.prepend(fx);
      if (wisps) {
        const c = document.createElement('canvas');
        c.className = 'fx__wisps';
        fx.appendChild(c);
        initWisps(c, host, { density: wisps });
      }
      if (embers) {
        const c = document.createElement('canvas');
        c.className = 'fx__embers';
        fx.appendChild(c);
        initEmbers(c, host, host.matches('.site-footer') ? 0.7 : 0.45);
      }
    });
  });

  // Titlurile de sectiune "se aprind": o linie scurta de jar apare cand titlul intra in ecran.
  const heads = document.querySelectorAll('.band .h-display, .page-head .h-display');
  if ('IntersectionObserver' in window && heads.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) { en.target.classList.add('is-lit'); io.unobserve(en.target); }
      });
    }, { threshold: 0.6 });
    heads.forEach((el) => { el.classList.add('ember-head'); io.observe(el); });
  }
}
