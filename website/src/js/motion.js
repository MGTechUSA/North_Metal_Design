import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { RM, FINE, $$, $ } from './utils.js';

gsap.registerPlugin(ScrollTrigger);
export { gsap, ScrollTrigger };

export let lenis = null;

export function initSmoothScroll() {
  if (RM) return;
  lenis = new Lenis({ lerp: 0.11, smoothWheel: true, wheelMultiplier: 1 });
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((t) => lenis.raf(t * 1000));
  gsap.ticker.lagSmoothing(0);
  // Anchor links through Lenis.
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || a.getAttribute('href').length < 2) return;
    const t = document.getElementById(a.getAttribute('href').slice(1));
    if (t) { e.preventDefault(); lenis.scrollTo(t, { offset: -80 }); }
  });
}

export function initReveals() {
  const els = $$('[data-split],[data-reveal],[data-reveal-img]');
  if (RM || !('IntersectionObserver' in window)) { els.forEach((el) => el.classList.add('is-in')); return; }
  const io = new IntersectionObserver((es) => es.forEach((e) => {
    if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
  }), { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
  els.forEach((el) => { if (!el.closest('[data-hero]')) io.observe(el); });
}

export function initParallax() {
  if (RM) return;
  $$('[data-parallax]').forEach((img) => {
    const wrap = img.closest('[data-parallax-wrap], .reel-img') || img.parentElement;
    gsap.fromTo(img, { yPercent: -6 }, { yPercent: 6, ease: 'none', scrollTrigger: { trigger: wrap, start: 'top bottom', end: 'bottom top', scrub: true } });
  });
}

export function initMagnetic() {
  if (!FINE || RM) return;
  $$('.magnetic, .btn.hot').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      const x = e.clientX - r.left, y = e.clientY - r.top;
      el.style.setProperty('--bx', ((x / r.width - 0.5) * 10).toFixed(1) + 'px');
      el.style.setProperty('--by', ((y / r.height - 0.5) * 8).toFixed(1) + 'px');
      el.style.setProperty('--mx', x + 'px');
      el.style.setProperty('--my', y + 'px');
    });
    el.addEventListener('pointerleave', () => { el.style.setProperty('--bx', '0px'); el.style.setProperty('--by', '0px'); });
  });
}

export function initCursor() {
  const c = $('[data-cursor]');
  if (!c || !FINE || RM) return;
  document.documentElement.classList.add('has-cursor');
  let x = innerWidth / 2, y = innerHeight / 2, cx = x, cy = y;
  addEventListener('pointermove', (e) => { x = e.clientX; y = e.clientY; }, { passive: true });
  gsap.ticker.add(() => { cx += (x - cx) * 0.22; cy += (y - cy) * 0.22; c.style.transform = `translate3d(${cx}px,${cy}px,0)`; });
  document.addEventListener('pointerover', (e) => {
    const t = e.target;
    c.classList.toggle('is-view', !!t.closest('[data-lb], .reel-link, .pcard a, .duo-card'));
    c.classList.toggle('is-hover', !c.classList.contains('is-view') && !!t.closest('a, button, input, select, textarea, label'));
  });
  document.addEventListener('pointerleave', () => (c.style.opacity = '0'));
  document.addEventListener('pointerenter', () => (c.style.opacity = ''));
}

export function initCounters() {
  $$('[data-count]').forEach((el) => {
    const raw = el.textContent.trim();
    const m = raw.match(/^([^\d]*)([\d,.]+)(.*)$/);
    if (!m || RM) return;
    const target = parseFloat(m[2].replace(/,/g, ''));
    const isYear = target > 1900 && target < 2100;
    const obj = { v: isYear ? target - 40 : 0 };
    ScrollTrigger.create({
      trigger: el, start: 'top 85%', once: true,
      onEnter: () => gsap.to(obj, { v: target, duration: 1.8, ease: 'power3.out', onUpdate: () => {
        const n = Math.round(obj.v);
        el.textContent = m[1] + (isYear ? String(n) : n.toLocaleString('en-US')) + m[3];
      } }),
    });
  });
}
