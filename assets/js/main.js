/**
 * MOTION GALLERY — front-end entry point (ES module, no build step).
 *
 * Progressive enhancement:
 *   1. Header, menu, search, hero slider and gallery filters work with plain JS.
 *   2. GSAP + ScrollTrigger (self-hosted in assets/vendor/) add the cinematic layer when available and
 *      when the visitor has not asked for reduced motion.
 *   3. If GSAP cannot be loaded the page shows a fully visible static version (the fullscreen viewer keeps working).
 *
 * Page lifecycle (every page):
 *   build all scroll animations while covered → restore scroll (Back/Forward) → logo intro (once per session,
 *   homepage entry only) OR curtain lift (arrived through an internal link) → page entrance.
 */
import { initHeader } from './modules/header.js';
import { initHero } from './modules/hero.js';
import { initSearch, initListFilter } from './modules/search.js';
import { initScrollMemory, restoreScroll, scrollToHash } from './core/scroll.js';
import { settings } from './core/settings.js';
import { initAhReveals } from './core/reveal.js';

const root = document.documentElement;
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

const loadScript = (src) => new Promise((resolve, reject) => {
  const script = document.createElement('script');
  script.src = src;
  script.onload = resolve;
  script.onerror = () => reject(new Error(`Failed to load ${src}`));
  document.head.appendChild(script);
});

async function ensureGsap() {
  if (window.gsap && window.ScrollTrigger) return true;
  const base = document.querySelector('meta[name="mg-base"]')?.content ?? '';
  try {
    if (!window.gsap) await loadScript(`${base}/assets/vendor/gsap.min.js`);
    if (!window.ScrollTrigger) await loadScript(`${base}/assets/vendor/ScrollTrigger.min.js`);
  } catch (error) {
    console.warn('[Motion Gallery] GSAP unavailable, using static fallback.', error);
    return false;
  }
  return Boolean(window.gsap && window.ScrollTrigger);
}

/** The viewer is only downloaded on pages that have one. It never needs GSAP. */
let viewerReady = null;
function loadViewer() {
  if (!document.querySelector('[data-viewer]')) return Promise.resolve(null);
  viewerReady ??= import('./modules/viewer.js')
    .then((module) => module.initViewer({ reduced }))
    .catch((error) => { console.error('[Motion Gallery] viewer unavailable, images open as normal pages.', error); return null; });
  return viewerReady;
}
/** /image/<id>: open the viewer at once, the gallery underneath is prepared while the visitor is already looking. */
async function openSharedImage() {
  if (!root.classList.contains('viewer-boot')) return;
  const viewer = await loadViewer();
  if (!viewer?.openInitial()) root.classList.add('viewer-failed');     // show the static version of the image
  root.classList.remove('viewer-boot');
}
/** First visit to a shared link: closing the viewer should land on that image, not at the top of the page. */
async function scrollToSharedImage() {
  if (document.querySelector('[data-viewer]')?.dataset.open) (await loadViewer())?.scrollToInitial();
}

async function fallbackToStatic(hero) {
  root.classList.add('no-anim');
  root.classList.remove('is-loading', 'is-entering');
  document.querySelector('[data-header]')?.classList.remove('is-pre');
  window.__mgReady = true;
  hero?.start();
  const gallery = await import('./modules/gallery.js');
  gallery.initGalleryImages();
  gallery.initGalleryControls({});
  const restored = restoreScroll();
  if (!restored) { scrollToHash(); await scrollToSharedImage(); }
}

async function boot() {
  initScrollMemory();

  // 1) Plain-JS features -------------------------------------------------
  document.querySelector('[data-header]')?.classList.remove('is-pre');
  initHeader();
  initSearch();
  initListFilter();
  loadViewer();
  openSharedImage();
  const hero = initHero({ reduced });
  initAhReveals({ reduced, enabled: settings.reveals !== false });

  document.querySelectorAll('[data-to-top]').forEach((button) => {
    button.addEventListener('click', (event) => {
      event.preventDefault();
      window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    });
  });

  // 2) Motion layer ------------------------------------------------------
  const hasGsap = !reduced && await ensureGsap();
  if (!hasGsap) {
    await fallbackToStatic(hero);
    return;
  }

  const { gsap, ScrollTrigger } = window;
  gsap.registerPlugin(ScrollTrigger);
  ScrollTrigger.config({ ignoreMobileResize: true });
  const ctx = { gsap, ScrollTrigger, fine, reduced };

  const [motion, collections, cursor, preloader, transitions, gallery] = await Promise.all([
    import('./modules/motion.js'),
    import('./modules/collections.js'),
    settings.cursor ? import('./modules/cursor.js') : null,          // off by default: the native cursor
    import('./modules/preloader.js'),
    import('./modules/transitions.js'),
    import('./modules/gallery.js'),
  ]);

  gallery.initGalleryImages();
  document.querySelectorAll('[data-gallery-item]').forEach(el => el.classList.add('is-in'));
  if (settings.reveals) motion.initReveals();
  if (fine && settings.parallax) motion.initDepth(ctx);
  collections.initCollections();
  gallery.initGalleryControls(ctx);
  if (settings.cursor) cursor.initCursor(ctx);
  if (settings.transitions) transitions.initTransitions(ctx);



  // Back / Forward / reload: put the scroll position back now that every trigger has measured the page.
  const restored = restoreScroll();
  if (!restored) { scrollToHash(); await scrollToSharedImage(); }
  ScrollTrigger.update();

  window.__mgReady = true;

  await preloader.runPreloader(ctx);          // homepage, first visit of the session only
  await transitions.revealCurtain(ctx);       // arrived through an internal link
  document.querySelectorAll('[data-marquee-track]').forEach(el => { el.style.animationDuration = (70/settings.marquee_speed)+'s'; });
  hero?.start();

  // Layout can shift once web fonts arrive — recompute trigger positions (without moving the visitor).
  (document.fonts?.ready ?? Promise.resolve()).then(() => ScrollTrigger.refresh());
  window.addEventListener('load', () => ScrollTrigger.refresh());
}

boot().catch((error) => {
  console.error('[Motion Gallery] boot failed, showing static page.', error);
  fallbackToStatic(null);
});
