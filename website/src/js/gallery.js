/* Portfolio filters (no reload, deep-linkable) + view toggle. */
import { $, $$, RM } from './utils.js';
import { ScrollTrigger } from './motion.js';

export function initGallery() {
  const g = $('[data-gallery]');
  if (!g) return;
  const filters = $$('[data-filter]', g);
  const tiles = $$('.masonry .tile', g);
  const cards = $$('.pgrid .pcard', g);
  const count = $('[data-gcount]', g);
  const empty = $('[data-gempty]', g);
  const base = g.dataset.base;
  const h1 = $('.phero h1');
  const lead = $('.phero .lead');
  let view = 'photos';

  const apply = (slug, animate = true) => {
    let n = 0;
    tiles.forEach((t, i) => {
      const show = slug === 'all' || t.dataset.cats.split(' ').includes(slug);
      t.hidden = !show;
      if (show) {
        n++;
        if (animate && !RM) { t.classList.remove('is-in-anim'); void t.offsetWidth; t.style.setProperty('--d', Math.min(n, 24)); t.classList.add('is-in-anim'); }
      }
    });
    let pn = 0;
    cards.forEach((c) => { const show = slug === 'all' || c.dataset.cats.split(' ').includes(slug); c.hidden = !show; if (show) pn++; });
    filters.forEach((f) => (f.dataset.filter === slug ? f.setAttribute('aria-current', 'true') : f.removeAttribute('aria-current')));
    const total = view === 'photos' ? n : pn;
    count.textContent = `${total} ${view === 'photos' ? (total === 1 ? 'photo' : 'photos') : (total === 1 ? 'project' : 'projects')}`;
    empty.hidden = total > 0;
    const f = filters.find((x) => x.dataset.filter === slug);
    if (h1 && f) {
      const title = slug === 'all' ? 'Portfolio' : f.dataset.title;
      h1.textContent = title;
      document.title = document.title.replace(/^[^|]+/, (slug === 'all' ? 'Portfolio — Custom Metalwork Projects ' : title + ' — Custom Metal ' + title + ' in Texas '));
      if (lead && slug !== 'all' && f.dataset.desc) lead.textContent = f.dataset.desc;
    }
    // Keep the active chip visible.
    f?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: RM ? 'auto' : 'smooth' });
    ScrollTrigger.refresh();
    document.dispatchEvent(new CustomEvent('nmd:gallery-filter'));
  };

  filters.forEach((f) => f.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey) return;
    e.preventDefault();
    const slug = f.dataset.filter;
    history.pushState({ slug }, '', slug === 'all' ? base : f.href);
    apply(slug);
    const top = g.getBoundingClientRect().top + scrollY - 10;
    if (scrollY > top) scrollTo({ top, behavior: RM ? 'auto' : 'smooth' });
  }));
  addEventListener('popstate', (e) => apply(e.state?.slug || g.dataset.active || 'all'));

  $$('[data-view]', g).forEach((b) => b.addEventListener('click', () => {
    view = b.dataset.view;
    $$('[data-view]', g).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    $$('[data-view-panel]', g).forEach((p) => (p.hidden = p.dataset.viewPanel !== view));
    const cur = filters.find((f) => f.hasAttribute('aria-current'))?.dataset.filter || 'all';
    apply(cur, false);
  }));

  history.replaceState({ slug: g.dataset.active }, '');
  apply(g.dataset.active || 'all', false);
}
