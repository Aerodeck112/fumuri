// Decor de iarna: ninsoare discreta peste site (canvas 2D, fix pe ecran, fara interactiune).
// Se incarca doar cat timp decorul este activ in Control Center (clasa "is-winter" pe <body>).
// Nu porneste pentru prefers-reduced-motion; vizitatorul o poate opri din butonul din subsol (alegerea se pastreaza).

const KEY = 'fumuri-snow';
const TAU = Math.PI * 2;

/** Fulg moale, desenat o singura data si refolosit. */
function sprite(size, blur) {
  const c = document.createElement('canvas');
  c.width = c.height = size;
  const g = c.getContext('2d');
  const r = size / 2;
  const grad = g.createRadialGradient(r, r, 0, r, r, r);
  grad.addColorStop(0, 'rgba(255,255,255,1)');
  grad.addColorStop(blur, 'rgba(250,246,238,0.85)');
  grad.addColorStop(1, 'rgba(250,246,238,0)');
  g.fillStyle = grad;
  g.beginPath();
  g.arc(r, r, r, 0, TAU);
  g.fill();
  return c;
}

export function initSnow() {
  const canvas = document.querySelector('[data-snow]');
  const toggle = document.querySelector('[data-snow-toggle]');
  if (!canvas) return;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const ctx = canvas.getContext('2d');
  const near = sprite(32, 0.35);
  const far = sprite(16, 0.6);
  let w = 0, h = 0, dpr = 1, flakes = [], raf = 0, last = 0, wind = 0, windTarget = 0, lastScroll = window.scrollY;
  let on = false;

  const stored = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
  const wanted = () => stored() !== 'off' && !reduced.matches;

  function make(spread) {
    const depth = Math.random(); // 0 = departe, 1 = aproape
    return {
      x: Math.random() * w,
      y: spread ? Math.random() * h : -12,
      depth,
      size: 3 + depth * depth * 10,
      speed: 16 + depth * 46 + Math.random() * 10,
      sway: 8 + Math.random() * 22,
      phase: Math.random() * TAU,
      freq: 0.25 + Math.random() * 0.55,
      alpha: 0.4 + depth * 0.55,
    };
  }

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    w = window.innerWidth;
    h = window.innerHeight;
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const count = Math.max(34, Math.min(130, Math.round((w * h) / 10000)));
    while (flakes.length < count) flakes.push(make(true));
    flakes.length = count;
  }

  function frame(t) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min(0.05, (t - last) / 1000 || 0);
    last = t;
    // Vant care se schimba lent; derularea paginii impinge putin fulgii (senzatie de adancime).
    if (Math.random() < 0.004) windTarget = (Math.random() - 0.5) * 36;
    wind += (windTarget - wind) * dt * 0.4;
    const scrolled = window.scrollY - lastScroll;
    lastScroll = window.scrollY;
    ctx.clearRect(0, 0, w, h);
    for (const f of flakes) {
      f.phase += f.freq * dt;
      f.y += f.speed * dt - scrolled * (0.04 + f.depth * 0.16);
      f.x += (wind * (0.4 + f.depth) + Math.cos(f.phase) * f.sway) * dt;
      if (f.y > h + 12) Object.assign(f, make(false));
      else if (f.y < -40) f.y = h + 8;
      if (f.x > w + 12) f.x = -10;
      else if (f.x < -12) f.x = w + 10;
      ctx.globalAlpha = f.alpha;
      ctx.drawImage(f.depth > 0.55 ? near : far, f.x - f.size / 2, f.y - f.size / 2, f.size, f.size);
    }
    ctx.globalAlpha = 1;
  }

  function start() {
    if (on) return;
    on = true;
    resize();
    last = performance.now();
    canvas.classList.add('is-on');
    raf = requestAnimationFrame(frame);
  }

  function stop() {
    on = false;
    cancelAnimationFrame(raf);
    canvas.classList.remove('is-on');
    ctx.clearRect(0, 0, w, h);
  }

  function sync() {
    const run = wanted();
    if (toggle) {
      toggle.hidden = reduced.matches;
      toggle.setAttribute('aria-pressed', run ? 'true' : 'false');
      const label = toggle.querySelector('[data-snow-label]');
      if (label) label.textContent = run ? toggle.dataset.labelOff : toggle.dataset.labelOn;
    }
    if (run && !document.hidden) start();
    else stop();
  }

  toggle?.addEventListener('click', () => {
    try { localStorage.setItem(KEY, wanted() ? 'off' : 'on'); } catch (e) { /* fara stocare: ramane pana la reincarcare */ }
    sync();
  });
  window.addEventListener('resize', () => { if (on) resize(); }, { passive: true });
  document.addEventListener('visibilitychange', sync);
  reduced.addEventListener?.('change', sync);
  sync();
}
