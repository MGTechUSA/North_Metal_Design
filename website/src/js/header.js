import { $, $$ } from './utils.js';
import { lenis } from './motion.js';

export function initHeader() {
  const head = $('[data-head]');
  const burger = $('[data-burger]');
  const drawer = $('[data-drawer]');
  let lastY = scrollY;
  const onScroll = () => {
    const y = scrollY;
    head.classList.toggle('is-solid', y > 40);
    const hide = y > lastY && y > 300 && !drawer.classList.contains('is-open');
    head.classList.toggle('is-hidden', hide);
    document.documentElement.classList.toggle('head-visible', !hide && y > 40);
    lastY = y;
  };
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const close = () => {
    burger.setAttribute('aria-expanded', 'false');
    drawer.classList.remove('is-open');
    document.body.classList.remove('no-scroll');
    lenis?.start();
    setTimeout(() => { if (!drawer.classList.contains('is-open')) drawer.hidden = true; }, 700);
    burger.focus();
  };
  const open = () => {
    drawer.hidden = false;
    requestAnimationFrame(() => drawer.classList.add('is-open'));
    burger.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');
    lenis?.stop();
    setTimeout(() => $('a', drawer)?.focus(), 300);
  };
  burger?.addEventListener('click', () => (burger.getAttribute('aria-expanded') === 'true' ? close() : open()));
  drawer?.addEventListener('click', (e) => { if (e.target.closest('a')) close(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer.classList.contains('is-open')) close();
    if (e.key === 'Tab' && drawer.classList.contains('is-open')) {
      const f = [burger, ...$$('a, button', drawer)];
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  });

  $('[data-top]')?.addEventListener('click', () => (lenis ? lenis.scrollTo(0) : scrollTo({ top: 0, behavior: 'smooth' })));

  // Mark current menu items for custom links.
  const here = location.pathname.replace(/\/+$/, '/');
  $$('.menu a, .drawer-menu a').forEach((a) => {
    try {
      const p = new URL(a.href).pathname.replace(/\/+$/, '/');
      if (p !== '/' && here.startsWith(p)) a.setAttribute('aria-current', 'page');
    } catch (e) { /* ignore */ }
  });
}
