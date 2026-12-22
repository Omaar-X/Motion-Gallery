/**
 * Section reveals: a short fade (CSS in components.css; --d staggers neighbours). Plain JS, so the page never depends on
 * the motion library. With reduced motion, without IntersectionObserver or when the owner switched reveals off, everything
 * is shown at once. A 6 s failsafe shows anything still waiting.
 */
export function initAhReveals({ reduced = false, enabled = true } = {}) {
  const items = [...document.querySelectorAll('.ah-reveal, .ah-mask')];
  if (!items.length) return;
  const showAll = () => items.forEach((el) => el.classList.add('is-in'));
  if (reduced || !enabled || !('IntersectionObserver' in window)) { showAll(); return; }

  const io = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      entry.target.classList.add('is-in');
      io.unobserve(entry.target);
    }
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
  items.forEach((el) => io.observe(el));
  window.setTimeout(showAll, 6000);
  // Back/Forward and in-page links can land mid-page: anything above the fold of the new position shows at once.
  window.addEventListener('pageshow', () => items.forEach((el) => { if (el.getBoundingClientRect().top < innerHeight) el.classList.add('is-in'); }));
}
