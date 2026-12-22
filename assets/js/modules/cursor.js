import { qs } from '../core/dom.js';

/**
 * Soft cursor follower with contextual labels ("View", ...).
 * Fine pointers only; the native cursor always stays visible.
 */
export function initCursor({ gsap, fine }) {
  const el = qs('[data-cursor-el]');
  if (!el || !fine) return;

  const label = qs('[data-cursor-label]', el);
  document.documentElement.classList.add('has-cursor');

  const xTo = gsap.quickTo(el, 'x', { duration: 0.5, ease: 'power3' });
  const yTo = gsap.quickTo(el, 'y', { duration: 0.5, ease: 'power3' });

  // Label / size follow whatever is under the pointer. Checked on move as well as on enter: after a page
  // transition the pointer often already rests on an image, so no "enter" event ever arrives.
  let current;
  const inspect = (node) => {
    const target = node instanceof Element ? node.closest('[data-cursor], a, button') : null;
    if (target === current) return;
    current = target;
    const text = target?.dataset.cursor ?? '';
    if (text && label) label.textContent = text;
    el.classList.toggle('has-label', Boolean(text));
    el.classList.toggle('is-link', Boolean(target) && !text);
  };

  window.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch') return;
    xTo(event.clientX);
    yTo(event.clientY);
    inspect(event.target);
    el.classList.add('is-visible');
  }, { passive: true });

  document.documentElement.addEventListener('mouseleave', () => el.classList.remove('is-visible'));
  document.addEventListener('pointerover', (event) => inspect(event.target));
}
