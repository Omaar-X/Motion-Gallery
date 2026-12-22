import { qs, qsa } from '../core/dom.js';
import { settings } from '../core/settings.js';

/**
 * Homepage hero. The photograph leads; the words fade in once the page is ready (start(); a failsafe shows them after 4 s,
 * and without JavaScript they are simply there). With more than one picture: a cross-fade every `data-autoplay` ms, a barely
 * visible camera movement on slides marked data-zoom, one pause button, swipe and the arrow keys. The clock stops while the
 * tab is hidden, the hero is off-screen, or pointer / focus rests on the button. Reduced motion: no movement, no autoplay.
 */
export function initHero({ reduced = false } = {}) {
  const root = qs('[data-hero]');
  if (!root) return null;

  const slides = qsa('[data-slide]', root);
  const total = slides.length;
  const ui = {
    caption: qs('[data-hero-caption]', root),
    live: qs('[data-hero-live]', root),
    toggle: qs('[data-hero-toggle]', root),
    bar: qs('[data-hero-bar]', root),
  };

  /* ---- entrance ------------------------------------------------------ */
  let shown = false;
  const reveal = () => { if (!shown) { shown = true; root.classList.add('is-started'); } };
  if (!reduced) root.classList.add('is-armed');
  window.setTimeout(reveal, 4000);

  const delay = Number(root.dataset.autoplay) || 6000;
  const fadeMs = reduced ? 0 : 1200;

  const zoom = (slide) => {
    slide.classList.remove('is-zooming');
    if (reduced || !slide.hasAttribute('data-zoom')) return;
    void slide.offsetWidth;                       // restart the movement from 1.00
    slide.classList.add('is-zooming');
  };

  if (total < 2) {
    if (slides[0]) zoom(slides[0]);
    return { start: reveal, next() {}, prev() {} };
  }

  let index = 0;
  let elapsed = 0;
  let last = performance.now();
  let started = false;
  let inView = true;
  let holding = false;
  let paused = reduced || !settings.hero_autoplay;
  let busy = false;

  const setPaused = (value) => {
    paused = value;
    root.classList.toggle('is-paused', paused);
    ui.toggle?.setAttribute('aria-label', paused ? 'Play the slideshow' : 'Pause the slideshow');
  };
  setPaused(paused);

  const go = (target, announce = false) => {
    const nextIndex = (target + total) % total;
    if (nextIndex === index || busy) return;
    busy = true;
    const from = slides[index];
    const to = slides[nextIndex];
    to.classList.add('is-active');
    to.removeAttribute('aria-hidden');
    zoom(to);
    from.classList.remove('is-active');
    from.classList.add('is-leaving');
    from.setAttribute('aria-hidden', 'true');
    index = nextIndex;
    elapsed = 0;
    if (ui.caption) {
      ui.caption.classList.add('is-swapping');
      window.setTimeout(() => { ui.caption.textContent = to.dataset.title || ''; ui.caption.classList.remove('is-swapping'); }, reduced ? 0 : 280);
    }
    if (announce && ui.live) ui.live.textContent = `Picture ${index + 1} of ${total}${to.dataset.title ? ': ' + to.dataset.title : ''}`;
    window.setTimeout(() => { from.classList.remove('is-leaving', 'is-zooming'); busy = false; }, fadeMs + 60);
  };

  const next = (announce) => go(index + 1, announce === true);
  const prev = (announce) => go(index - 1, announce === true);

  ui.toggle?.addEventListener('click', () => { setPaused(!paused); elapsed = 0; });

  /* ---- keyboard: only while the hero is on screen and nothing else holds the focus ---- */
  document.addEventListener('keydown', (event) => {
    if (!inView || event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) return;
    const active = document.activeElement;
    if (active && active !== document.body && !root.contains(active)) return;
    if (document.documentElement.classList.contains('menu-open') || document.querySelector('[data-viewer].is-open')) return;
    if (event.key === 'ArrowRight') next(true);
    if (event.key === 'ArrowLeft') prev(true);
  });

  /* ---- swipe ---------------------------------------------------------- */
  let startX = null;
  let startY = 0;
  root.addEventListener('pointerdown', (event) => {
    if (event.target.closest('a, button')) return;
    startX = event.clientX;
    startY = event.clientY;
  });
  root.addEventListener('pointerup', (event) => {
    if (startX === null) return;
    const dx = event.clientX - startX;
    const dy = event.clientY - startY;
    startX = null;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) (dx < 0 ? next : prev)(true);
  });
  root.addEventListener('pointercancel', () => { startX = null; });

  /* ---- clock ---------------------------------------------------------- */
  ui.bar?.addEventListener('pointerenter', () => { holding = true; });
  ui.bar?.addEventListener('pointerleave', () => { holding = false; });
  ui.bar?.addEventListener('focusin', () => { holding = true; });
  ui.bar?.addEventListener('focusout', () => { holding = false; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; }, { threshold: 0.2 }).observe(root);
  }
  const frozen = () => paused || !started || !inView || holding || document.hidden;
  document.addEventListener('visibilitychange', () => { last = performance.now(); root.classList.toggle('is-hidden-tab', document.hidden); });

  const tick = (now) => {
    const dt = Math.min(now - last, 100);
    last = now;
    if (!frozen()) {
      elapsed += dt;
      if (elapsed >= delay) next();
    }
    root.classList.toggle('is-frozen', frozen());
    requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
  zoom(slides[0]);

  return {
    next,
    prev,
    start() { reveal(); started = true; elapsed = 0; },
  };
}
