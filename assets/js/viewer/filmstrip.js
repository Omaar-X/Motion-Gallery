import { plate } from './slide.js';

/**
 * Thumbnail strip. Buttons are built when the strip is first opened; each thumbnail file is only requested
 * when it comes near the visible part of the strip.
 */
export function createFilmstrip({ el, onPick, reduced = false }) {
  let key = '';
  let buttons = [];
  let active = -1;

  const load = (button) => {
    if (button.dataset.src) {
      const img = new Image();
      img.alt = '';
      img.decoding = 'async';
      img.draggable = false;
      img.addEventListener('load', () => img.classList.add('is-loaded'), { once: true });
      img.addEventListener('error', () => { img.remove(); }, { once: true });
      img.src = button.dataset.src;
      button.append(img);
      delete button.dataset.src;
    }
  };
  const observer = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      observer.unobserve(entry.target);
      load(entry.target);
    }), { root: el, rootMargin: '0px 400px' })
    : null;

  el.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (button) onPick(Number(button.dataset.i));
  });
  el.addEventListener('wheel', (event) => {              // a normal mouse wheel scrolls the strip sideways
    if (Math.abs(event.deltaY) <= Math.abs(event.deltaX) || el.scrollWidth <= el.clientWidth) return;
    event.preventDefault();
    el.scrollLeft += event.deltaY;
  }, { passive: false });

  const centre = (smooth) => {
    const button = buttons[active];
    if (!button || el.hidden) return;
    const left = button.offsetLeft - (el.clientWidth - button.offsetWidth) / 2;
    el.scrollTo({ left, behavior: smooth && !reduced ? 'smooth' : 'instant' });
  };

  return {
    /** Fill the strip for a list of images (only when the list has changed). */
    build(images) {
      const nextKey = images.map((image) => image.id).join('|');
      if (nextKey === key) return;
      this.destroy();
      key = nextKey;
      buttons = images.map((image, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'viewer__thumb';
        button.dataset.i = String(i);
        button.tabIndex = -1;
        button.style.setProperty('--r', String(Math.min(Math.max(image.ratio, 0.66), 1.8)));
        button.setAttribute('aria-label', `Show image ${i + 1}${image.title ? `: ${image.title}` : ''}`);
        if (image.src) button.dataset.src = image.src[0][0];
        else button.append(plate(image));
        return button;
      });
      el.append(...buttons);
      if (observer) buttons.forEach((button) => { if (button.dataset.src) observer.observe(button); });
      else buttons.forEach(load);
    },
    select(index, smooth = true) {
      const previous = buttons[active];
      if (previous) { previous.classList.remove('is-active'); previous.removeAttribute('aria-current'); previous.tabIndex = -1; }
      active = index;
      const button = buttons[index];
      if (!button) return;
      button.classList.add('is-active');
      button.setAttribute('aria-current', 'true');
      button.tabIndex = 0;                                // one tab stop for the whole strip
      centre(smooth);
    },
    destroy() {
      observer?.disconnect();
      el.replaceChildren();
      buttons = [];
      active = -1;
      key = '';
    },
  };
}
