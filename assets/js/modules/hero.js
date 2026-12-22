import { qs, qsa, pad2 } from '../core/dom.js';
import { settings } from '../core/settings.js';

/**
 * Cinematic hero slideshow.
 *
 * Transitions are CSS (wipe + Ken Burns) driven by state classes, so the slider
 * works even without GSAP. Autoplay is a rAF clock that pauses on hover/focus,
 * when the tab is hidden and when the hero is off-screen.
 */
export function initHero({ reduced = false } = {}) {
  const root = qs('[data-hero]');
  if (!root) return null;

  const slides = qsa('[data-slide]', root);
  const total = slides.length;
  const ui = {
    current: qs('[data-hero-current]', root),
    progress: qs('[data-hero-progress]', root),
    caption: qs('[data-hero-caption]', root),
    title: qs('[data-caption-title]', root),
    meta: qs('[data-caption-meta]', root),
    button: qs('[data-caption-button]', root),
    link: qs('[data-caption-link]', root),
    timecode: qs('[data-timecode]', root),
    prev: qs('[data-hero-prev]', root),
    next: qs('[data-hero-next]', root),
    bar: qs('.hero__bar', root),
  };

  const delay = Number(root.dataset.autoplay) || 6500;
  const wipeMs = reduced ? 0 : 1500;

  let index = 0;
  let elapsed = 0;
  let last = performance.now();
  let animating = false;
  let started = false;
  let inView = true;
  let hovering = false;
  let focused = false;
  const autoplay = settings.hero_autoplay && !reduced && total > 1;

  /* ---- navigation ---------------------------------------------------- */
  const swapCaption = (slide) => {
    if (!ui.caption) return;
    ui.caption.classList.add('is-swapping');
    window.setTimeout(() => {
      if (ui.title) ui.title.textContent = slide.dataset.title || '';
      if (ui.meta) ui.meta.textContent = [slide.dataset.place, slide.dataset.year].filter(Boolean).join(' · ');
      if (ui.button) ui.button.textContent = slide.dataset.button || '';
      if (ui.link) ui.link.setAttribute('href', slide.dataset.href || '#');
      ui.caption.classList.remove('is-swapping');
    }, reduced ? 0 : 320);
  };

  const go = (target) => {
    if (total < 2 || animating) return;
    const next = (target + total) % total;
    if (next === index) return;

    const from = slides[index];
    const to = slides[next];
    animating = true;

    from.classList.remove('is-active');
    from.classList.add('is-leaving');
    from.setAttribute('aria-hidden', 'true');

    to.classList.add('is-active', 'is-entering');
    to.removeAttribute('aria-hidden');

    index = next;
    elapsed = 0;
    if (ui.current) ui.current.textContent = pad2(index + 1);
    swapCaption(to);

    window.setTimeout(() => {
      from.classList.remove('is-leaving');
      to.classList.remove('is-entering');
      animating = false;
    }, wipeMs + 40);
  };

  const next = () => go(index + 1);
  const prev = () => go(index - 1);

  ui.next?.addEventListener('click', next);
  ui.prev?.addEventListener('click', prev);

  /* ---- keyboard + swipe --------------------------------------------- */
  document.addEventListener('keydown', (event) => {
    if (!inView || event.defaultPrevented) return;
    const tag = document.activeElement?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    if (event.key === 'ArrowRight') next();
    if (event.key === 'ArrowLeft') prev();
  });

  const stage = qs('[data-hero-slides]', root);
  let startX = null;
  let startY = 0;
  stage?.addEventListener('pointerdown', (event) => {
    startX = event.clientX;
    startY = event.clientY;
  });
  stage?.addEventListener('pointerup', (event) => {
    if (startX === null) return;
    const dx = event.clientX - startX;
    const dy = event.clientY - startY;
    startX = null;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) (dx < 0 ? next : prev)();
  });
  stage?.addEventListener('pointercancel', () => { startX = null; });

  /* ---- autoplay clock ------------------------------------------------ */
  ui.bar?.addEventListener('pointerenter', () => { hovering = true; });
  ui.bar?.addEventListener('pointerleave', () => { hovering = false; });
  ui.bar?.addEventListener('focusin', () => { focused = true; });
  ui.bar?.addEventListener('focusout', () => { focused = false; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; }, { threshold: 0.25 }).observe(root);
  }

  const tick = (now) => {
    const dt = Math.min(now - last, 100);
    last = now;
    if (autoplay && started && inView && !hovering && !focused && !document.hidden && !animating) {
      elapsed += dt;
      if (elapsed >= delay) next();
    }
    if (ui.progress) ui.progress.style.transform = `scaleX(${autoplay && started ? Math.min(elapsed / delay, 1) : 0})`;
    requestAnimationFrame(tick);
  };
  if (autoplay) requestAnimationFrame(tick);

  /* ---- viewfinder timecode ------------------------------------------- */
  if (ui.timecode && !reduced) {
    const t0 = Date.now();
    const render = () => {
      const s = Math.floor((Date.now() - t0) / 1000);
      ui.timecode.textContent = `${pad2(Math.floor(s / 3600))}:${pad2(Math.floor((s % 3600) / 60))}:${pad2(s % 60)}`;
    };
    render();
    window.setInterval(() => { if (inView && !document.hidden) render(); }, 1000);
  }

  return {
    next,
    prev,
    start() { started = true; elapsed = 0; },
  };
}
