import { qs, splitLetters } from '../core/dom.js';
import { settings } from '../core/settings.js';

/**
 * Premium logo introduction (first visit of a session):
 *   1. the mark's ring is drawn, its trail slides in, the amber dot pops
 *   2. the wordmark's letters rise one by one, the tagline fades up
 *   3. a thin progress line + counter run alongside
 *   4. letters lift away and the curtain opens
 * Total running time: about 1.5 s, under 2 s from the first paint including start-up. Resolves a little BEFORE the curtain has fully gone so the hero intro can overlap it.
 * Only runs when <html> carries .is-loading (set once per session by head.php).
 */
export async function runPreloader({ gsap }) {
  const root = document.documentElement;
  const el = qs('[data-preloader]');

  if (!el || !root.classList.contains('is-loading')) {
    return;
  }

  // Once per session, even when the visitor leaves while it is still playing.
  try { window.sessionStorage.setItem('mg-intro', '1'); } catch (e) { /* storage unavailable */ }

  // A tab opened in the background cannot animate (rAF is paused): skip the intro rather than hang on it.
  if (document.visibilityState === 'hidden') {
    root.classList.remove('is-loading');
    return;
  }

  // Let the web fonts settle first so letters never reflow mid-animation.
  await Promise.race([
    document.fonts?.ready ?? Promise.resolve(),
    new Promise((resolve) => window.setTimeout(resolve, 180)),
  ]);

  const logo = qs('[data-preloader-logo]', el);          // uploaded intro logo, replaces mark + wordmark
  const word = qs('[data-preloader-word]', el);
  const mark = qs('.preloader__mark', el);
  const ring = qs('[data-pm-ring]', el);
  const dot = qs('[data-pm-dot]', el);
  const trail = qs('[data-pm-trail]', el);
  const tag = qs('[data-preloader-tag]', el);
  const foot = qs('.preloader__foot', el);
  const count = qs('[data-preloader-count]', el);
  const bar = qs('[data-preloader-bar]', el);
  const letters = word ? splitLetters(word) : [];
  const state = { n: 0 };

  // Start states
  const ringLength = ring?.getTotalLength?.() ?? 80;
  if (ring) {
    gsap.set(ring, { strokeDasharray: ringLength, strokeDashoffset: ringLength });
    gsap.set(dot, { scale: 0, transformOrigin: '50% 50%' });
    gsap.set(trail, { opacity: 0, x: -8 });
    gsap.set(mark, { opacity: 1 });
  }
  if (letters.length) gsap.set(letters, { yPercent: 125 });
  if (logo) gsap.set(logo, { opacity: 0, y: 22 });
  gsap.set(tag, { y: 14, opacity: 0 });
  word?.classList.add('is-split');
  mark?.classList.add('is-ready');
  tag?.classList.add('is-ready');

  await new Promise((resolve) => {
    let released = false;
    const release = () => {
      if (released) return;
      released = true;
      resolve();
    };

    gsap.set(el, { clipPath: 'inset(0% 0% 0% 0%)' });

    const finish = () => {
      root.classList.remove('is-loading');
      release();
    };
    const tl = gsap.timeline({ onComplete: finish });

    // progress line + counter
    tl.to(state, {
      n: 100,
      duration: 0.88,
      ease: 'power2.inOut',
      onUpdate: () => {
        if (count) count.textContent = String(Math.round(state.n)).padStart(3, '0');
        if (bar) bar.style.transform = `scaleX(${state.n / 100})`;
      },
    }, 0);

    // logo mark
    if (ring) {
      tl.to(ring, { strokeDashoffset: 0, duration: 0.55, ease: 'power2.inOut' }, 0)
        .to(trail, { opacity: 1, x: 0, duration: 0.4, ease: 'power3.out' }, 0.14)
        .to(dot, { scale: 1, duration: 0.45, ease: 'back.out(2.2)' }, 0.26);
    }
    if (logo) tl.to(logo, { opacity: 1, y: 0, duration: 0.6, ease: 'expo.out' }, 0.06);

    // wordmark letters + tagline
    if (letters.length) tl.to(letters, { yPercent: 0, duration: 0.6, ease: 'expo.out', stagger: 0.02 }, 0.06);
    tl.to(tag, { opacity: 1, y: 0, duration: 0.4, ease: 'power3.out' }, 0.42);

    // exit: letters lift away while the curtain opens
    if (letters.length) tl.to(letters, { yPercent: -125, duration: 0.32, ease: 'power3.in', stagger: 0.006 }, 0.94);
    tl.to([mark, logo, tag, foot].filter(Boolean), { opacity: 0, y: -12, duration: 0.26, ease: 'power2.in' }, 0.94)
      .to(el, { clipPath: 'inset(0% 0% 100% 0%)', duration: 0.52, ease: 'expo.inOut' }, 0.98)
      .call(release, null, 1.2);
    tl.timeScale(1.5 / settings.intro_seconds);          // choreography above is written for 1.5 s

    // Hard cap in real time: a throttled or stalled ticker can never hold the page.
    window.setTimeout(() => {
      if (!root.classList.contains('is-loading')) return;
      tl.kill();
      finish();
    }, 500 + settings.intro_seconds * 1000);
  });
}
