import { $, $$, RM } from './utils.js';
import { share } from './lightbox.js';

export function initMisc() {
  // Click-to-load map (privacy + performance).
  $$('[data-map]').forEach((m) => {
    const load = () => {
      const f = document.createElement('iframe');
      f.src = m.dataset.map;
      f.loading = 'lazy';
      f.referrerPolicy = 'no-referrer-when-downgrade';
      f.title = 'Map to North Metal Design';
      m.replaceChildren(f);
    };
    $('[data-map-load]', m)?.addEventListener('click', load);
  });
  // Share buttons.
  $$('[data-share]').forEach((b) => b.addEventListener('click', () => share(b.dataset.title || document.title, location.href)));
  // Muted videos play only when visible.
  const vids = $$('video[data-autoplay-visible]');
  if (vids.length && !RM) {
    const io = new IntersectionObserver((es) => es.forEach((e) => (e.isIntersecting ? e.target.play().catch(() => {}) : e.target.pause())), { threshold: 0.25 });
    vids.forEach((v) => io.observe(v));
  }
  // Prefetch internal pages on hover (instant navigation feel).
  const seen = new Set();
  document.addEventListener('pointerover', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || a.target || a.hasAttribute('data-lb')) return;
    let u;
    try { u = new URL(a.href); } catch (er) { return; }
    if (u.origin !== location.origin || u.pathname.startsWith('/wp-') || seen.has(u.pathname) || u.pathname === location.pathname) return;
    seen.add(u.pathname);
    const l = document.createElement('link');
    l.rel = 'prefetch';
    l.href = u.pathname;
    document.head.appendChild(l);
  }, { passive: true });
}
