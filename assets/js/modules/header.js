import { qs, qsa } from '../core/dom.js';

/**
 * Header behaviour: transparent at the top, frosted once you scroll (always visible — it is sticky),
 * and the accessible full-screen mobile menu. Needs no GSAP. The current page is marked server-side
 * (aria-current="page" + .is-active), so it is correct without JavaScript too.
 */
export function initHeader() {
  const root = document.documentElement;
  const header = qs('[data-header]');
  if (!header) return;

  /* ---- scroll state -------------------------------------------------- */
  let ticking = false;
  const update = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 24);
    ticking = false;
  };
  window.addEventListener('scroll', () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(update);
    }
  }, { passive: true });
  update();

  /* ---- mobile menu --------------------------------------------------- */
  const toggle = qs('[data-menu-toggle]');
  const menu = qs('[data-mobile-menu]');
  if (!toggle || !menu) return;

  const menuLinks = qsa('[data-menu-link]', menu);
  let menuOpen = false;
  let lockedY = 0;
  // Scroll lock that also holds on iOS Safari (overflow:hidden alone does not stop touch scrolling there).
  const lock = (on) => {
    const body = document.body;
    if (on) {
      lockedY = window.scrollY;
      Object.assign(body.style, { position: 'fixed', top: `-${lockedY}px`, left: '0', right: '0', width: '100%' });
    } else if (body.style.position === 'fixed') {
      Object.assign(body.style, { position: '', top: '', left: '', right: '', width: '' });
      window.scrollTo({ top: lockedY, behavior: 'instant' });
    }
  };

  const setOpen = (open) => {
    menuOpen = open;
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
    header.classList.toggle('is-menu', open);
    root.classList.toggle('menu-open', open);
    lock(open);
    if (open) {
      menu.removeAttribute('inert');
      window.setTimeout(() => { if (menuOpen) menuLinks[0]?.focus({ preventScroll: true }); }, 350);
    } else {
      menu.setAttribute('inert', '');
    }
  };

  toggle.addEventListener('click', () => setOpen(!menuOpen));
  menuLinks.forEach((link) => link.addEventListener('click', () => setOpen(false)));

  document.addEventListener('keydown', (event) => {
    if (!menuOpen) return;
    if (event.key === 'Escape') {
      setOpen(false);
      toggle.focus();
      return;
    }
    if (event.key === 'Tab') {
      const ring = [toggle, ...menuLinks];
      const first = ring[0];
      const last = ring[ring.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
    if (event.matches && menuOpen) setOpen(false);
  });

  // Back/Forward cache can restore the page with the menu open.
  window.addEventListener('pageshow', (event) => { if (event.persisted && menuOpen) setOpen(false); });
}
