// Fum volumetric pentru hero: shader WebGL (zgomot fractal deformat, care urca lent).
// Rulat la rezolutie redusa si ~30 fps; se opreste cand hero-ul nu este vizibil.
// Fara WebGL sau pe dispozitive slabe ramane varianta statica din CSS.

const VERT = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
const FRAG = `
precision mediump float;
uniform vec2 r;
uniform float t;
uniform float warm;
float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);
  return mix(mix(h(i),h(i+vec2(1.,0.)),f.x),mix(h(i+vec2(0.,1.)),h(i+vec2(1.,1.)),f.x),f.y);}
float fbm(vec2 p){float v=0.,a=.5;mat2 m=mat2(1.6,1.2,-1.2,1.6);
  for(int i=0;i<5;i++){v+=a*n(p);p=m*p;a*=.5;}return v;}
void main(){
  vec2 uv=gl_FragCoord.xy/r;
  vec2 p=vec2(uv.x*r.x/r.y,uv.y)*2.2;
  float tt=t*.06;
  // deformare de domeniu: da fumului volute, nu doar zgomot care aluneca
  vec2 q=vec2(fbm(p+vec2(0.,-tt*2.)),fbm(p+vec2(5.2,1.3)-vec2(0.,tt*1.6)));
  float f=fbm(p*1.3+2.2*q+vec2(tt*.4,-tt*3.2));
  float d=smoothstep(.38,.95,f);
  // mai dens jos (deasupra jarului), se risipeste spre partea de sus
  float rise=smoothstep(1.05,.0,uv.y);
  float side=.55+.45*smoothstep(.0,.55,uv.x);
  float a=d*(.18+.5*rise)*side;
  vec3 cool=vec3(.74,.72,.70);
  vec3 hot=vec3(1.,.42,.16);
  float glow=smoothstep(.34,.0,uv.y)*warm;
  vec3 c=mix(cool,hot,glow*.75)*(.55+.6*q.x);
  gl_FragColor=vec4(c*a,a);
}`;

export function initSmoke(canvas, hero) {
  const mem = navigator.deviceMemory || 4;
  const cores = navigator.hardwareConcurrency || 4;
  const saveData = navigator.connection && navigator.connection.saveData;
  if (mem < 3 || cores < 4 || saveData) return false;

  const gl = canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false, powerPreference: 'low-power' });
  if (!gl) return false;
  const compile = (type, src) => {
    const s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
  };
  const vs = compile(gl.VERTEX_SHADER, VERT);
  const fs = compile(gl.FRAGMENT_SHADER, FRAG);
  if (!vs || !fs) return false;
  const prog = gl.createProgram();
  gl.attachShader(prog, vs);
  gl.attachShader(prog, fs);
  gl.linkProgram(prog);
  if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return false;
  gl.useProgram(prog);
  gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
  const loc = gl.getAttribLocation(prog, 'p');
  gl.enableVertexAttribArray(loc);
  gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
  const uR = gl.getUniformLocation(prog, 'r');
  const uT = gl.getUniformLocation(prog, 't');
  const uW = gl.getUniformLocation(prog, 'warm');
  gl.uniform1f(uW, 1);
  gl.enable(gl.BLEND);
  gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);

  const scale = window.innerWidth < 760 ? 0.3 : 0.38;
  const resize = () => {
    const w = Math.max(160, Math.round(canvas.clientWidth * scale));
    const hgt = Math.max(120, Math.round(canvas.clientHeight * scale));
    if (canvas.width !== w || canvas.height !== hgt) {
      canvas.width = w;
      canvas.height = hgt;
      gl.viewport(0, 0, w, hgt);
      gl.uniform2f(uR, w, hgt);
    }
  };
  resize();
  window.addEventListener('resize', resize, { passive: true });

  let visible = true;
  let raf = 0;
  let last = 0;
  let slow = 0;
  const start = performance.now();
  const frame = (now) => {
    raf = 0;
    if (!visible || document.hidden) return;
    if (now - last >= 33) {
      // Daca dispozitivul nu tine pasul, oprim efectul si lasam varianta statica.
      if (last && now - last > 120) slow += 1; else slow = Math.max(0, slow - 1);
      if (slow > 25) {
        canvas.classList.remove('is-on');
        hero.classList.remove('has-smoke');
        return;
      }
      last = now;
      gl.uniform1f(uT, (now - start) / 1000 + 40);
      gl.clearColor(0, 0, 0, 0);
      gl.clear(gl.COLOR_BUFFER_BIT);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
    raf = requestAnimationFrame(frame);
  };
  const kick = () => { if (!raf && visible && !document.hidden) raf = requestAnimationFrame(frame); };
  new IntersectionObserver(([en]) => { visible = en.isIntersecting; kick(); }, { threshold: 0.02 }).observe(hero);
  document.addEventListener('visibilitychange', kick);
  canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); canvas.classList.remove('is-on'); hero.classList.remove('has-smoke'); });
  hero.classList.add('has-smoke');
  canvas.classList.add('is-on');
  kick();
  return true;
}

// Scantei care urca din jar (canvas 2D, putine particule).
export function initEmbers(canvas, hero, density = 1) {
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
  let w = 0;
  let hgt = 0;
  const resize = () => {
    w = canvas.clientWidth;
    hgt = canvas.clientHeight;
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(hgt * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };
  resize();
  window.addEventListener('resize', resize, { passive: true });
  const count = Math.max(4, Math.round((window.innerWidth < 760 ? 14 : 34) * density));
  const spawn = (p = {}, anywhere = false) => {
    p.x = Math.random() * w;
    p.y = anywhere ? Math.random() * hgt : hgt + 6;
    p.vy = 14 + Math.random() * 38;
    p.vx = (Math.random() - 0.5) * 14;
    p.size = 0.7 + Math.random() * 1.9;
    p.life = 0;
    p.ttl = 4 + Math.random() * 6;
    p.phase = Math.random() * 6.28;
    return p;
  };
  const parts = Array.from({ length: count }, () => spawn({}, true));
  let visible = true;
  let raf = 0;
  let last = performance.now();
  const frame = (now) => {
    raf = 0;
    if (!visible || document.hidden) return;
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    ctx.clearRect(0, 0, w, hgt);
    ctx.globalCompositeOperation = 'lighter';
    for (const p of parts) {
      p.life += dt;
      p.y -= p.vy * dt;
      p.x += (p.vx + Math.sin(p.life * 1.7 + p.phase) * 9) * dt;
      const k = p.life / p.ttl;
      if (k >= 1 || p.y < -10) { spawn(p); continue; }
      const a = Math.sin(Math.min(1, k * 1.15) * Math.PI) * (0.55 + 0.45 * Math.sin(p.life * 9 + p.phase));
      const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.size * 4);
      g.addColorStop(0, `rgba(255,${170 - Math.round(k * 90)},70,${Math.max(0, a)})`);
      g.addColorStop(1, 'rgba(255,80,20,0)');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.size * 4, 0, 6.2832);
      ctx.fill();
    }
    raf = requestAnimationFrame(frame);
  };
  const kick = () => { last = performance.now(); if (!raf && visible && !document.hidden) raf = requestAnimationFrame(frame); };
  new IntersectionObserver(([en]) => { visible = en.isIntersecting; kick(); }, { threshold: 0.02 }).observe(hero);
  document.addEventListener('visibilitychange', kick);
  kick();
}
