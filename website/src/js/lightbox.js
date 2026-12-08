/* Full-screen viewer: keyboard, swipe, pinch/zoom, slideshow, thumbnails, share, deep links (#photo-N). */
import { $, $$, RM, clamp, esc } from './utils.js';
import { lenis } from './motion.js';

export function initLightbox() {
  const root = $('[data-lb-root]');
  if (!root) return;
  const stage = $('[data-lb-stage]', root);
  const thumbs = $('[data-lb-thumbs]', root);
  const live = $('[data-lb-live]', root);
  const ui = {
    count: $('[data-lb-count]', root), title: $('[data-lb-title]', root), cat: $('[data-lb-cat]', root),
    link: $('[data-lb-link]', root), quote: $('[data-lb-quote]', root), play: $('[data-lb-play]', root),
  };
  const quoteBase = ui.quote.href;
  let items = [], idx = 0, opener = null, timer = null, zoom = 1, pan = { x: 0, y: 0 };

  const visibleLinks = () => $$('[data-lb]').filter((a) => !a.closest('[hidden]'));

  function render(dir = 0) {
    const it = items[idx];
    const old = $('.lb-slide', stage);
    const s = document.createElement('div');
    s.className = 'lb-slide';
    if (it.type === 'image') {
      s.innerHTML = `<img src="${esc(it.href)}" ${it.srcset ? `srcset="${esc(it.srcset)}" sizes="100vw"` : ''} alt="${esc(it.alt)}" width="${it.w}" height="${it.h}" draggable="false">`;
    } else if (it.type === 'video') {
      s.innerHTML = `<video src="${esc(it.href)}" controls autoplay playsinline></video>`;
    } else {
      s.innerHTML = `<iframe src="${esc(it.embed || it.href)}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="${esc(it.title)}"></iframe>`;
    }
    if (!RM && dir) { s.style.transform = `translateX(${dir * 8}%)`; s.style.opacity = '0'; }
    stage.appendChild(s);
    requestAnimationFrame(() => { s.style.transform = ''; s.style.opacity = ''; });
    if (old) { old.style.opacity = '0'; old.style.transform = `translateX(${-dir * 8}%)`; setTimeout(() => old.remove(), RM ? 0 : 450); }
    resetZoom();
    ui.count.textContent = `${String(idx + 1).padStart(2, '0')} / ${String(items.length).padStart(2, '0')}`;
    ui.title.textContent = it.title; ui.cat.textContent = it.cat;
    ui.link.href = it.link; ui.link.hidden = !it.link || it.link === location.href.split('#')[0];
    const q = new URL(quoteBase); q.searchParams.set('type', it.cat || ''); q.searchParams.set('ref', it.title || ''); ui.quote.href = q.toString();
    live.textContent = `Photo ${idx + 1} of ${items.length}: ${it.title}`;
    $$('button', thumbs).forEach((b, i) => { b.setAttribute('aria-current', String(i === idx)); if (i === idx) b.scrollIntoView({ block: 'nearest', inline: 'center' }); });
    history.replaceState(history.state, '', '#photo-' + (idx + 1));
    // Preload neighbours.
    [idx + 1, idx - 1].forEach((j) => { const n = items[(j + items.length) % items.length]; if (n?.type === 'image') { const im = new Image(); if (n.srcset) { im.sizes = '100vw'; im.srcset = n.srcset; } im.src = n.href; } });
  }

  function open(link) {
    const links = visibleLinks();
    items = links.map((a) => ({
      href: a.getAttribute('href'), type: a.dataset.type || 'image', srcset: a.dataset.srcset, embed: a.dataset.embed,
      w: +a.dataset.w || 1600, h: +a.dataset.h || 1200, title: a.dataset.title || '', cat: a.dataset.cat || '', link: a.dataset.link || '',
      alt: $('img', a)?.alt || a.dataset.title || '', thumb: $('img', a)?.currentSrc || $('img', a)?.src || '',
    }));
    idx = Math.max(0, links.indexOf(link));
    opener = link;
    thumbs.innerHTML = items.map((it, i) => `<button type="button" aria-label="Photo ${i + 1}">${it.thumb ? `<img src="${esc(it.thumb)}" alt="" loading="lazy">` : ''}</button>`).join('');
    $$('button', thumbs).forEach((b, i) => b.addEventListener('click', () => go(i - idx)));
    root.hidden = false;
    requestAnimationFrame(() => root.classList.add('is-open'));
    document.body.classList.add('no-scroll');
    lenis?.stop();
    render(0);
    $('[data-lb-close]', root).focus();
  }

  function close() {
    stopPlay();
    root.classList.remove('is-open');
    document.body.classList.remove('no-scroll');
    lenis?.start();
    setTimeout(() => { root.hidden = true; stage.innerHTML = ''; }, RM ? 0 : 350);
    history.replaceState(history.state, '', location.pathname + location.search);
    opener?.focus();
  }

  const go = (d) => { if (!items.length) return; idx = (idx + d + items.length) % items.length; render(Math.sign(d) || 1); };

  function resetZoom() { zoom = 1; pan = { x: 0, y: 0 }; stage.classList.remove('is-zoomed'); applyZoom(); }
  function applyZoom() { const img = $('.lb-slide:last-child img', stage); if (img) img.style.transform = `translate(${pan.x}px, ${pan.y}px) scale(${zoom})`; }
  function toggleZoom(cx, cy) {
    const img = $('.lb-slide:last-child img', stage); if (!img) return;
    if (zoom > 1) { resetZoom(); return; }
    zoom = 2.2; stage.classList.add('is-zoomed');
    const r = img.getBoundingClientRect();
    pan = { x: ((r.left + r.width / 2) - (cx ?? r.left + r.width / 2)) * (zoom - 1), y: ((r.top + r.height / 2) - (cy ?? r.top + r.height / 2)) * (zoom - 1) };
    applyZoom();
  }

  function startPlay() { ui.play.setAttribute('aria-pressed', 'true'); timer = setInterval(() => go(1), 3800); }
  function stopPlay() { ui.play.setAttribute('aria-pressed', 'false'); clearInterval(timer); timer = null; }

  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-lb]');
    if (!a || e.metaKey || e.ctrlKey) return;
    e.preventDefault();
    open(a);
  });
  $('[data-lb-close]', root).addEventListener('click', close);
  $('[data-lb-prev]', root).addEventListener('click', () => go(-1));
  $('[data-lb-next]', root).addEventListener('click', () => go(1));
  $('[data-lb-zoom]', root).addEventListener('click', () => toggleZoom());
  ui.play.addEventListener('click', () => (timer ? stopPlay() : startPlay()));
  $('[data-lb-share]', root).addEventListener('click', () => share(items[idx]?.title || document.title, location.href));
  stage.addEventListener('dblclick', (e) => toggleZoom(e.clientX, e.clientY));
  stage.addEventListener('click', (e) => { if (e.target.tagName === 'IMG' && zoom === 1 && matchMedia('(pointer: fine)').matches) toggleZoom(e.clientX, e.clientY); else if (e.target === stage || e.target.classList.contains('lb-slide')) close(); });

  document.addEventListener('keydown', (e) => {
    if (root.hidden) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowRight') go(1);
    else if (e.key === 'ArrowLeft') go(-1);
    else if (e.key === ' ') { e.preventDefault(); timer ? stopPlay() : startPlay(); }
    else if (e.key === 'Tab') {
      const f = $$('button:not([hidden]), a:not([hidden])', root).filter((x) => x.offsetParent);
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  });

  // Touch: swipe to navigate / pan when zoomed / pinch to zoom.
  let sx = 0, sy = 0, dx = 0, dy = 0, pinch = 0, startZoom = 1, dragging = false;
  stage.addEventListener('pointerdown', (e) => { dragging = true; sx = e.clientX; sy = e.clientY; dx = dy = 0; stage.setPointerCapture?.(e.pointerId); });
  stage.addEventListener('pointermove', (e) => {
    if (!dragging) return;
    const ndx = e.clientX - sx, ndy = e.clientY - sy;
    if (zoom > 1) { pan.x += ndx - dx; pan.y += ndy - dy; applyZoom(); }
    else { const s = $('.lb-slide:last-child', stage); if (s) s.style.transform = `translateX(${ndx}px)`; }
    dx = ndx; dy = ndy;
  });
  const end = () => {
    if (!dragging) return; dragging = false;
    if (zoom === 1) {
      const s = $('.lb-slide:last-child', stage); if (s) s.style.transform = '';
      if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1);
      else if (dy > 120) close();
    }
  };
  stage.addEventListener('pointerup', end); stage.addEventListener('pointercancel', end);
  stage.addEventListener('touchstart', (e) => { if (e.touches.length === 2) { pinch = Math.hypot(e.touches[0].clientX - e.touches[1].clientX, e.touches[0].clientY - e.touches[1].clientY); startZoom = zoom; dragging = false; } }, { passive: true });
  stage.addEventListener('touchmove', (e) => { if (e.touches.length === 2 && pinch) { const d = Math.hypot(e.touches[0].clientX - e.touches[1].clientX, e.touches[0].clientY - e.touches[1].clientY); zoom = clamp(startZoom * (d / pinch), 1, 4); stage.classList.toggle('is-zoomed', zoom > 1); applyZoom(); } }, { passive: true });
  stage.addEventListener('touchend', () => { pinch = 0; if (zoom < 1.05) resetZoom(); });
  stage.addEventListener('wheel', (e) => { if (!e.ctrlKey && zoom === 1) return; e.preventDefault(); zoom = clamp(zoom * (e.deltaY < 0 ? 1.1 : 0.9), 1, 4); stage.classList.toggle('is-zoomed', zoom > 1); if (zoom === 1) pan = { x: 0, y: 0 }; applyZoom(); }, { passive: false });

  // Deep link.
  const m = location.hash.match(/^#photo-(\d+)$/);
  if (m) { const links = visibleLinks(); const l = links[+m[1] - 1]; if (l) setTimeout(() => open(l), 300); }
}

export async function share(title, url) {
  try {
    if (navigator.share) { await navigator.share({ title, url }); return; }
    await navigator.clipboard.writeText(url);
    toast('Link copied');
  } catch (e) { /* cancelled */ }
}

export function toast(msg) {
  const t = document.createElement('div');
  t.className = 'staging-flag';
  t.style.cssText = 'left:50%;transform:translateX(-50%);bottom:24px;color:#ece8e1;border-color:#3a3e44';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 2200);
}
