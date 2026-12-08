import { $, RM, clamp, sstep, hasWebGL, progressOf, trackVisible } from './utils.js';
import { gsap } from './motion.js';

/** 2D spark particles. */
function makeSparks(canvas) {
  const ctx = canvas.getContext('2d');
  const DPR = Math.min(devicePixelRatio || 1, 2);
  let list = [];
  const size = () => { canvas.width = canvas.clientWidth * DPR; canvas.height = canvas.clientHeight * DPR; };
  new ResizeObserver(size).observe(canvas); size();
  return {
    emit(x, y, n, spread = 1.6) {
      for (let i = 0; i < n; i++) {
        const a = -Math.PI / 2 + (Math.random() - 0.5) * spread;
        const v = 200 + Math.random() * 560;
        list.push({ x, y, px: x, py: y, vx: Math.cos(a) * v * (Math.random() < 0.5 ? -1 : 1) * 0.8, vy: Math.sin(a) * v, l: 0.45 + Math.random() * 0.9 });
      }
      if (list.length > 900) list = list.slice(-900);
    },
    draw(dt) {
      const floor = canvas.clientHeight * 0.96;
      ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.globalCompositeOperation = 'lighter';
      list = list.filter((p) => (p.l -= dt) > 0);
      for (const p of list) {
        p.px = p.x; p.py = p.y; p.vy += 1100 * dt; p.x += p.vx * dt; p.y += p.vy * dt;
        if (p.y > floor && p.vy > 0) { p.vy *= -0.35; p.vx *= 0.6; p.y = floor; }
        const a = Math.min(1, p.l * 1.6);
        ctx.strokeStyle = `rgba(255,${(150 + Math.random() * 90) | 0},${(60 + Math.random() * 60) | 0},${a})`;
        ctx.lineWidth = 1.4;
        ctx.beginPath(); ctx.moveTo(p.px, p.py); ctx.lineTo(p.x, p.y); ctx.stroke();
      }
      ctx.globalCompositeOperation = 'source-over';
      return list.length;
    },
  };
}

export function initHero() {
  const hero = $('[data-hero]');
  if (!hero) return;
  const copy = $('.hero-copy', hero);
  const logo = $('[data-hero-logo]', hero);
  const status = $('[data-hero-status]', hero);
  const skipBtn = $('[data-hero-skip]', hero);
  const title = $('[data-split]', hero);
  const reveals = [...hero.querySelectorAll('[data-reveal]')];

  const showCopy = () => { hero.classList.add('is-ready'); title?.classList.add('is-in'); reveals.forEach((r, i) => setTimeout(() => r.classList.add('is-in'), 200 + i * 140)); };

  let seen = false;
  try { seen = !!sessionStorage.getItem('nmdIntro'); } catch (e) { /* ignore */ }
  const canGL = hasWebGL() && !RM && !navigator.connection?.saveData;

  if (!canGL) {
    hero.classList.add('is-done');
    showCopy();
    if (status) status.textContent = 'Forged';
    return;
  }

  const state = { visible: true, skip: seen, t0: 0 };
  trackVisible(hero, state);
  const skip = () => { state.skip = true; };
  skipBtn?.addEventListener('click', skip);
  ['wheel', 'touchstart', 'keydown'].forEach((ev) => addEventListener(ev, skip, { once: true, passive: true }));

  const sparks = makeSparks($('[data-sparks]', hero));
  const target = { x: 0.3, y: 0.4 };
  addEventListener('pointermove', (e) => { target.x = (e.clientX / innerWidth - 0.5) * 2; target.y = -(e.clientY / innerHeight - 0.5) * 2; }, { passive: true });
  const gyro = (e) => { if (e.gamma == null) return; target.x = clamp(e.gamma / 30, -1, 1); target.y = clamp((e.beta - 45) / 30, -1, 1); };
  addEventListener('deviceorientation', gyro, { passive: true });

  setTimeout(() => { if (!hero.classList.contains('is-done')) { hero.classList.add('is-done'); showCopy(); } }, 6500);
  import('./hero-gl.js').then(({ createForge }) => {
    const F = createForge($('[data-hero-gl]', hero), window.NMD?.base + 'img/mask.png', () => {
      hero.classList.add('gl-on');
      state.t0 = performance.now();
    });
    let done = false;
    let last = performance.now();
    let lastStatus = '';
    const setStatus = (s) => { if (s !== lastStatus && status) { status.textContent = s; lastStatus = s; } };
    gsap.ticker.add(() => {
      const now = performance.now();
      const dt = Math.min(0.05, (now - last) / 1000); last = now;
      if (!state.visible || !state.t0) { if (sparks.draw(dt) === 0) return; return; }
      const t = now / 1000;
      const e = state.skip ? 99 : (now - state.t0) / 1000;
      const hp = progressOf(hero);
      const reveal = sstep(0.5, 2.8, e);
      const light = 0.12 + 0.88 * sstep(2.6, 3.4, e);
      const arc = e > 0.4 && e < 2.95 ? 1 : 0;
      const zig = 0.5 + 0.22 * Math.sin(e * 17) + 0.06 * Math.sin(e * 41);
      setStatus(e < 0.4 ? 'Arc ready' : arc ? 'Welding…' : e < 3.4 ? 'Cooling' : 'Forged');
      if (e > 3.1 && !done) {
        done = true;
        hero.classList.add('is-done');
        showCopy();
        try { sessionStorage.setItem('nmdIntro', '1'); } catch (er) { /* ignore */ }
      }
      const u = F.u;
      u.uTime.value = t; u.uReveal.value = reveal; u.uLight.value = light; u.uArc.value = arc; u.uZig.value = zig;
      u.uGlow.value = 0.25 + 0.55 * light; u.uCool.value = sstep(0.05, 0.75, hp);
      u.uMouse.value.x += (target.x - u.uMouse.value.x) * 0.06;
      u.uMouse.value.y += (target.y - u.uMouse.value.y) * 0.06;
      F.mesh.rotation.x = -hp * 0.6;
      F.mesh.position.z = -hp * 1.8;
      F.mesh.position.y = hp * 0.35;
      if (arc) {
        const [sx, sy] = F.project(reveal * 1.12 - 0.06, zig, t);
        sparks.emit(sx, sy, innerWidth < 700 ? 4 : 8);
      }
      F.render();
      sparks.draw(dt);
      // Keep the real logo pinned to its place on the plate (as on the brand banner).
      if (hp < 0.02 || !logo.dataset.placed) {
        const [lx, ly] = F.project(0.0, 0.5, t), [rx] = F.project(1.0, 0.5, t), [cx, cy] = F.project(0.49, 0.5, t);
        logo.style.left = cx + 'px';
        logo.style.top = cy + 'px';
        logo.style.width = Math.max(90, (rx - lx) * 0.25) + 'px';
        logo.dataset.placed = '1';
      }
      if (done) {
        const fade = 1 - sstep(0.3, 0.75, hp);
        copy.style.opacity = fade;
        copy.style.transform = `translateY(${(-hp * 60).toFixed(1)}px)`;
        logo.style.opacity = 1 - sstep(0.25, 0.65, hp);
        logo.style.transform = `translate(-50%, calc(-50% - ${(hp * 120).toFixed(1)}px)) scale(${(1 - hp * 0.25).toFixed(3)})`;
      }
    });
  }).catch(() => { hero.classList.add('is-done'); showCopy(); });
}
