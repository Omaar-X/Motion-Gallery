import { qs, qsa } from '../core/dom.js';
import { saveScroll } from '../core/scroll.js';

/**
 * Cinematic page transitions for a multi-page site (no SPA, so Back/Forward, scroll position and
 * shared-hosting simplicity are untouched):
 *
 *   leaving  → internal link click: the curtain rises over the page, then the browser navigates normally
 *   arriving → the new page already starts covered (html.is-entering, set before first paint) and the curtain lifts
 *
 * Skipped for: modified clicks, new tabs, downloads, other origins, in-page #anchors, file links, reduced motion.
 */
const root = document.documentElement;

const isDocumentPath = (pathname) => !/\.[a-z0-9]{2,5}$/i.test(pathname) || /\.(php|html?)$/i.test(pathname);

export function initTransitions({ gsap, reduced = false }) {
  const curtain = qs('[data-curtain]');
  if (!curtain || reduced) return;
  const label = qs('[data-curtain-label]', curtain);
  const parts = qsa('.curtain__inner > *', curtain);
  let leaving = false;

  const reset = () => {
    leaving = false;
    root.classList.remove('is-leaving', 'is-entering');
    gsap.killTweensOf([curtain, ...parts]);
    gsap.set([curtain, ...parts], { clearProps: 'all' });
  };

  const leave = (href, title) => {
    if (leaving) return;
    leaving = true;
    root.classList.add('is-leaving');
    if (label) label.textContent = title || '';
    try { window.sessionStorage.setItem('mg-leaving', '1'); } catch (error) { /* storage blocked */ }
    saveScroll();

    let navigated = false;
    const go = () => {
      if (navigated) return;
      navigated = true;
      window.location.href = href;
    };

    gsap.set(curtain, { clipPath: 'inset(100% 0% 0% 0%)', visibility: 'visible' });
    gsap.set(parts, { opacity: 0, y: 22 });
    gsap.timeline({ onComplete: go })
      .to(curtain, { clipPath: 'inset(0% 0% 0% 0%)', duration: 0.6, ease: 'expo.inOut' }, 0)
      .to('main', { opacity: 0.4, y: -24, duration: 0.6, ease: 'power2.inOut' }, 0)
      .to(parts, { opacity: 1, y: 0, duration: 0.35, stagger: 0.05, ease: 'power3.out' }, 0.25);

    window.setTimeout(go, 1200); // never let a stalled timeline trap the visitor on this page
  };

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download') || 'noTransition' in link.dataset) return;

    const url = new URL(link.href, window.location.href);
    if (!/^https?:$/.test(url.protocol) || url.origin !== window.location.origin || !isDocumentPath(url.pathname)) return;

    const samePage = url.pathname === window.location.pathname && url.search === window.location.search;
    if (samePage && url.hash) return;                        // in-page anchor: native smooth scroll
    event.preventDefault();
    if (samePage) {                                          // e.g. "Home" while on Home
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    leave(url.href, link.dataset.curtainTitle || '');
  });

  // Back/Forward cache: the page we left is shown again exactly as it was — remove the curtain.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    reset();
    gsap.set('main', { clearProps: 'all' });
  });
}

/**
 * Arrival: lift the curtain. Resolves when it is ~80% gone so the page entrance can overlap it.
 * Always leaves the page uncovered, even if the timeline stalls.
 */
export function revealCurtain({ gsap }) {
  const curtain = qs('[data-curtain]');
  if (!curtain || !root.classList.contains('is-entering')) return Promise.resolve();
  const parts = qsa('.curtain__inner > *', curtain);

  return new Promise((resolve) => {
    gsap.set(curtain, { clipPath: 'inset(0% 0% 0% 0%)', visibility: 'visible' });
    root.classList.remove('is-entering');

    const tl = gsap.timeline({
      onComplete: () => {
        gsap.set([curtain, ...parts], { clearProps: 'all' });
        resolve();
      },
    });
    tl.to(parts, { opacity: 0, y: -16, duration: 0.28, stagger: 0.04, ease: 'power2.in' }, 0)
      .to(curtain, { clipPath: 'inset(0% 0% 100% 0%)', duration: 0.75, ease: 'expo.inOut' }, 0.12)
      .call(resolve, null, 0.55);

    window.setTimeout(() => { tl.progress(1); }, 2000);
  });
}
