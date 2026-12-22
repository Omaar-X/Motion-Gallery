import { qsa } from '../core/dom.js';

export function initReveals() {
  if (!window.IntersectionObserver || !Element.prototype.animate) return;
  const observer = new IntersectionObserver(entries => {
    let index = 0;
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const el = entry.target;
      observer.unobserve(el);
      if (el.matches(':focus-within') || entry.boundingClientRect.top < 0) continue;
      el.animate([{opacity:.65,translate:'0 10px'}, {opacity:1,translate:'0 0'}],
        {duration:320,delay:Math.min(index++,4)*35,easing:'ease-out',fill:'backwards'});
    }
  });
  const selector = '[data-gallery-item], [data-reveal], [data-split]';
  document.querySelectorAll(selector).forEach(el => {
    if (!el.parentElement.closest(selector) && !el.hidden && el.getBoundingClientRect().top >= innerHeight) observer.observe(el);
  });
}

export function initDepth({ fine }) {
  if (!fine) return;
  qsa('[data-depth]').forEach((el) => {
    el.addEventListener('pointermove', (event) => {
      const r = el.getBoundingClientRect();
      const x = (event.clientX - r.left) / r.width - 0.5;
      const y = (event.clientY - r.top) / r.height - 0.5;
      el.style.setProperty('--dx', `${(-x * 14).toFixed(1)}px`);
      el.style.setProperty('--dy', `${(-y * 14).toFixed(1)}px`);
    });
    el.addEventListener('pointerleave', () => {
      el.style.removeProperty('--dx');
      el.style.removeProperty('--dy');
    });
  });
}


