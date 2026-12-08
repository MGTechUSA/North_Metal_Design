/* Home: horizontal work reel + category index floating preview. */
import { $, $$, RM, FINE } from './utils.js';
import { gsap, ScrollTrigger } from './motion.js';

export function initReel() {
  const sec = $('[data-reel]');
  if (!sec || RM) return;
  const track = $('[data-reel-track]', sec);
  const mm = gsap.matchMedia();
  mm.add('(min-width: 901px)', () => {
    const dist = () => Math.max(0, track.scrollWidth - innerWidth);
    const tw = gsap.to(track, {
      x: () => -dist(), ease: 'none',
      scrollTrigger: { trigger: sec, start: 'top top', end: () => '+=' + dist(), pin: true, scrub: 0.6, invalidateOnRefresh: true, anticipatePin: 1 },
    });
    $$('.reel-img img', track).forEach((img) => {
      gsap.fromTo(img, { xPercent: -6 }, { xPercent: 6, ease: 'none', scrollTrigger: { trigger: img.closest('.reel-card'), containerAnimation: tw, start: 'left right', end: 'right left', scrub: true } });
    });
    return () => tw.scrollTrigger?.kill();
  });
}

export function initCatIndex() {
  const sec = $('[data-cat-index]');
  if (!sec || !FINE) return;
  const float = $('[data-cat-float]', sec);
  const img = $('img', float);
  let x = 0, y = 0, cx = 0, cy = 0, on = false;
  $$('[data-cat-img]', sec).forEach((a) => {
    a.addEventListener('pointerenter', () => {
      const src = a.dataset.catImg;
      if (src) { img.src = src; on = true; float.classList.add('is-on'); }
    });
    a.addEventListener('pointerleave', () => { on = false; float.classList.remove('is-on'); });
  });
  sec.addEventListener('pointermove', (e) => { x = e.clientX + 180; y = e.clientY; });
  gsap.ticker.add(() => {
    if (!on && !float.classList.contains('is-on')) return;
    cx += (x - cx) * 0.14; cy += (y - cy) * 0.14;
    float.style.left = cx + 'px'; float.style.top = cy + 'px';
  });
  // Prefetch covers.
  setTimeout(() => $$('[data-cat-img]', sec).forEach((a) => { if (a.dataset.catImg) new Image().src = a.dataset.catImg; }), 2500);
}

export function initServicesStack() {
  if (RM) return;
  const cards = $$('.stack-card');
  if (cards.length < 2 || innerWidth < 860) return;
  cards.forEach((card, i) => {
    if (i === cards.length - 1) return;
    gsap.to(card, { scale: 0.94, opacity: 0.55, ease: 'none', scrollTrigger: { trigger: cards[i + 1], start: 'top bottom', end: 'top 20%', scrub: true } });
  });
}
