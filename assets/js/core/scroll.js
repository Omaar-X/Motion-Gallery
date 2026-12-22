/**
 * Scroll memory for the browser's Back / Forward / reload.
 *
 * The browser's own restoration is switched off in head.php (a restored offset at load time corrupts the
 * measurements of pinned and scrubbed sections). Instead the position is saved when the page is left and put
 * back by main.js once the page has measured itself — so Back/Forward still land exactly where you were.
 */
const key = () => `mg-scroll:${window.location.pathname}${window.location.search}`;

export function saveScroll() {
  try { window.sessionStorage.setItem(key(), String(Math.round(window.scrollY))); } catch (error) { /* storage blocked */ }
}

export function navigationType() {
  try { return window.performance.getEntriesByType('navigation')[0]?.type ?? 'navigate'; } catch (error) { return 'navigate'; }
}

/** Put the saved position back for Back/Forward/reload. Returns true when it did. */
export function restoreScroll() {
  const type = navigationType();
  if (type !== 'back_forward' && type !== 'reload') return false;
  let y = 0;
  try { y = Number(window.sessionStorage.getItem(key())) || 0; } catch (error) { y = 0; }
  if (y <= 0) return false;
  window.scrollTo({ top: y, left: 0, behavior: 'instant' });
  return true;
}

/** Scroll to #hash after the page has measured itself (anchors on pages with pinned sections). */
export function scrollToHash() {
  const id = decodeURIComponent(window.location.hash.slice(1));
  if (!id) return false;
  const target = document.getElementById(id);
  if (!target) return false;
  target.scrollIntoView({ behavior: 'instant', block: 'start' });
  return true;
}

export function initScrollMemory() {
  window.addEventListener('pagehide', saveScroll);
}
