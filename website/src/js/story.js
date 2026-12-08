/* Manifesto word lighting + Line→Steel pinned process + Safe Closet doors + layers. */
import { $, $$, RM, clamp, sstep, progressOf } from './utils.js';
import { gsap, ScrollTrigger } from './motion.js';

export function initManifesto() {
  const el = $('[data-manifesto]');
  if (!el) return;
  const words = el.textContent.trim().split(/\s+/);
  el.innerHTML = words.map((w) => `<span class="mw">${w.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]))}</span>`).join(' ');
  el.classList.add('is-split');
  const spans = $$('.mw', el);
  if (RM) { spans.forEach((s) => s.classList.add('on')); return; }
  ScrollTrigger.create({
    trigger: el, start: 'top 80%', end: 'bottom 45%', scrub: true,
    onUpdate: (st) => {
      const n = st.progress * (spans.length + 3);
      spans.forEach((s, i) => { s.classList.toggle('on', i < n - 2); s.classList.toggle('hot', i >= n - 2 && i < n); });
    },
  });
}

function drawBlueprint(svg) {
  const NS = 'http://www.w3.org/2000/svg';
  let s = '';
  for (let x = 0; x <= 1000; x += 50) s += `<line class="g" x1="${x}" y1="0" x2="${x}" y2="620"/>`;
  for (let y = 0; y <= 620; y += 50) s += `<line class="g" x1="0" y1="${y}" x2="1000" y2="${y}"/>`;
  // Staircase railing elevation.
  const L = (a, b, c, d) => `<line class="l" pathLength="1" x1="${a}" y1="${b}" x2="${c}" y2="${d}"/>`;
  const steps = 7, x0 = 140, y0 = 520, run = 96, rise = 52;
  let stair = '';
  for (let i = 0; i < steps; i++) {
    const x = x0 + i * run, y = y0 - i * rise;
    stair += L(x, y, x + run, y) + L(x + run, y, x + run, y - rise);
  }
  s += stair;
  const rail = (dy) => L(x0, y0 - dy, x0 + steps * run, y0 - steps * rise - dy);
  s += rail(230) + rail(218) + rail(70);
  for (let i = 0; i <= steps; i++) {
    const x = x0 + i * run, y = y0 - i * rise;
    if (i % 2 === 0) s += L(x - 4, y, x - 4, y - 236) + L(x + 4, y, x + 4, y - 236);
  }
  for (let i = 0; i < steps * 4; i++) {
    const x = x0 + 12 + i * (run / 4);
    const y = y0 - (x - x0) * (rise / run);
    s += L(x, y - 70, x, y - 218);
  }
  s += `<line class="d" x1="${x0}" y1="${y0 + 40}" x2="${x0 + steps * run}" y2="${y0 + 40}"/>`;
  s += `<text x="${x0 + 240}" y="${y0 + 66}">RUN · FIELD MEASURE</text>`;
  s += `<text x="40" y="44">STAIR RAILING · STEEL · ELEVATION A</text>`;
  s += `<text x="40" y="68">FLAT BAR PICKETS · WELDED · POWDER COAT</text>`;
  s += `<text x="${x0 + steps * run - 140}" y="${y0 - steps * rise - 250}">SCALE 1:20</text>`;
  svg.innerHTML = s;
  return { lines: $$('.l', svg), texts: $$('text', svg), NS };
}

export function initLineToSteel() {
  const sec = $('[data-lts]');
  if (!sec) return;
  const bp = drawBlueprint($('[data-bp]', sec));
  const photo = $('[data-lts-photo]', sec);
  const edge = $('[data-lts-edge]', sec);
  const bar = $('[data-lts-bar]', sec);
  const steps = $$('[data-step]', sec);
  if (RM) {
    bp.lines.forEach((l) => (l.style.strokeDashoffset = 0));
    bp.texts.forEach((t) => t.classList.add('on'));
    photo.style.clipPath = 'inset(0 0 0 0)';
    steps.forEach((s) => s.classList.add('is-on'));
    sec.style.height = 'auto';
    return;
  }
  const N = bp.lines.length;
  let cur = -1;
  const update = (p) => {
    // 0–.35 draw, .35–.55 cut/fabricate (lines glow), .55–.8 laser reveal of the finished piece, .8–1 installed.
    const draw = sstep(0.02, 0.35, p);
    bp.lines.forEach((l, i) => { l.style.strokeDashoffset = String(1 - clamp((draw * (N + 6) - i) / 6, 0, 1)); });
    bp.texts.forEach((t, i) => t.classList.toggle('on', draw > 0.2 + i * 0.15));
    const hot = sstep(0.35, 0.5, p) * (1 - sstep(0.55, 0.65, p));
    sec.querySelector('.lts-bp').style.filter = hot ? `drop-shadow(0 0 ${6 * hot}px #ff7a1a) brightness(${1 + hot * 0.6})` : '';
    const cut = sstep(0.55, 0.82, p);
    photo.style.clipPath = `inset(0 ${(100 - cut * 100).toFixed(2)}% 0 0)`;
    edge.style.opacity = cut > 0 && cut < 1 ? '1' : '0';
    edge.style.left = `calc(${(cut * 100).toFixed(2)}% - 1px)`;
    bar.style.width = (p * 100).toFixed(1) + '%';
    const idx = p < 0.3 ? 0 : p < 0.55 ? 1 : p < 0.8 ? 2 : 3;
    if (idx !== cur) { cur = idx; steps.forEach((s, i) => s.classList.toggle('is-on', i === idx)); }
  };
  update(0);
  ScrollTrigger.create({ trigger: sec, start: 'top top', end: 'bottom bottom', scrub: true, onUpdate: (st) => update(st.progress) });
}

export function initSafeCloset() {
  const sc = $('[data-sc]');
  if (sc) {
    const title = $('[data-split]', sc);
    title?.classList.add('is-in');
    $$('[data-reveal]', sc).forEach((r) => r.classList.add('is-in'));
    if (RM) sc.style.setProperty('--open', 1);
    else ScrollTrigger.create({ trigger: sc, start: 'top top', end: 'bottom bottom', scrub: true, onUpdate: (st) => sc.style.setProperty('--open', sstep(0.05, 0.8, st.progress).toFixed(3)) });
  }
  const layers = $('[data-layers]');
  if (layers && !RM) {
    gsap.from($$('li', layers), { opacity: 0, x: -40, scaleX: 0.96, stagger: 0.12, duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: layers, start: 'top 75%' } });
  }
}
