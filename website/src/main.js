/**
 * North Metal Design — "Forged Precision" front-end.
 * Progressive enhancement: every page is complete and usable without JavaScript.
 */
import './styles/main.scss';
import { initSmoothScroll, initReveals, initParallax, initMagnetic, initCursor, initCounters, ScrollTrigger } from './js/motion.js';
import { initHeader } from './js/header.js';
import { initHero } from './js/hero.js';
import { initManifesto, initLineToSteel, initSafeCloset } from './js/story.js';
import { initReel, initCatIndex, initServicesStack } from './js/work.js';
import { initGallery } from './js/gallery.js';
import { initLightbox } from './js/lightbox.js';
import { initForms } from './js/forms.js';
import { initMatLab } from './js/matlab.js';
import { initMisc } from './js/misc.js';

const safe = (fn) => {
  try { fn(); } catch (e) { console.error('[nmd]', e); }
};

function boot() {
  [initSmoothScroll, initHeader, initHero, initReveals, initManifesto, initLineToSteel, initReel, initCatIndex,
    initServicesStack, initParallax, initCounters, initMagnetic, initCursor, initGallery, initLightbox, initForms,
    initMatLab, initSafeCloset, initMisc].forEach(safe);
  addEventListener('load', () => ScrollTrigger.refresh());
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
