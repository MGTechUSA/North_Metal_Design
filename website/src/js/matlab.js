/* Material lab: rotating sample with physically-based metals, three lighting moods. */
import { $, $$, RM, whenNear, trackVisible } from './utils.js';

export function initMatLab() {
  const sec = $('[data-matlab]');
  if (!sec) return;
  const tabs = $$('.mat-tab', sec);
  const infos = $$('[data-mat-info]', sec);
  let api = null;
  const select = (i) => {
    tabs.forEach((t, k) => t.setAttribute('aria-selected', String(k === i)));
    infos.forEach((n, k) => (n.hidden = k !== i));
    api?.setMaterial(tabs[i].dataset.shader);
  };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => select(i));
    t.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { const n = (i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length; tabs[n].focus(); select(n); }
    });
  });
  $$('[data-light]', sec).forEach((b) => b.addEventListener('click', () => {
    $$('[data-light]', sec).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    api?.setLight(b.dataset.light);
  }));
  const canvas = $('[data-mat-canvas]', sec);
  whenNear(canvas, () => {
    import('./matlab-gl.js').then(({ createLab }) => {
      const state = { visible: true };
      trackVisible(canvas, state);
      api = createLab(canvas, state, RM);
      api.setMaterial($('.mat-tab[aria-selected=true]', sec)?.dataset.shader || 'steel');
    }).catch(() => canvas.closest('.matlab-view')?.classList.add('no-gl'));
  }, '400px');
}
