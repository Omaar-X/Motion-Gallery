// Native scrolling keeps vertical wheel and touch gestures under browser control.
export function initCollections() {
  const viewport = document.querySelector('[data-collections] [data-viewport]');
  const bar = document.querySelector('[data-collections-progress]');
  if (!viewport || !bar) return;
  viewport.tabIndex = 0;
  const update = () => {
    const max = viewport.scrollWidth - viewport.clientWidth;
    bar.style.transform = 'scaleX(' + (max > 0 ? viewport.scrollLeft / max : 0) + ')';
  };
  viewport.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
}
