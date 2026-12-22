import { say } from './lib.js';

/**
 * Drag to reorder with mouse, pen or finger, and with the arrow keys on the handle.
 * Handles are buttons with class .grip inside each item. done(items) gets the elements in their new order.
 */
export function sortable(list, itemSelector, done) {
  const items = () => [...list.querySelectorAll(`:scope > ${itemSelector}`)];
  let drag = null;

  list.addEventListener('pointerdown', (e) => {
    const grip = e.target.closest('.grip');
    const item = grip?.closest(itemSelector);
    if (!item || item.parentElement !== list || e.button !== 0) return;
    e.preventDefault();
    grip.focus();
    drag = { item, id: e.pointerId, x: e.clientX, y: e.clientY, before: items(), scroller: scroller(list), frame: 0 };
    item.classList.add('is-dragging');
    grip.setPointerCapture(e.pointerId);
    grip.addEventListener('pointermove', move);
    grip.addEventListener('pointerup', end, { once: true });
    grip.addEventListener('pointercancel', end, { once: true });
    drag.frame = requestAnimationFrame(scroll);
  });

  function move(e) {
    if (!drag || e.pointerId !== drag.id) return;
    drag.x = e.clientX; drag.y = e.clientY;
    place();
  }
  function place() {
    const over = document.elementFromPoint(drag.x, drag.y)?.closest(itemSelector);
    if (!over || over === drag.item || over.parentElement !== list) return;
    const all = items();
    const down = all.indexOf(over) > all.indexOf(drag.item);
    // Swap only once the pointer has passed the middle: items of different size would jump back and forth otherwise.
    const r = over.getBoundingClientRect();
    const m = drag.item.getBoundingClientRect();
    const sameRow = Math.abs(r.top - m.top) < Math.min(r.height, m.height) / 2;
    if (!sameRow && r.width >= list.clientWidth * .8 && (down ? drag.y < r.bottom - m.height * .5 && drag.y < r.top + r.height / 2 : drag.y > r.top + m.height * .5 && drag.y > r.top + r.height / 2)) return;
    over[down ? 'after' : 'before'](drag.item);
  }
  function scroll() {
    if (!drag) return;
    const box = drag.scroller === document.scrollingElement ? { top: 70, bottom: innerHeight } : drag.scroller.getBoundingClientRect();
    const speed = drag.y < box.top + 60 ? -11 : drag.y > box.bottom - 60 ? 11 : 0;
    if (speed) { drag.scroller.scrollBy(0, speed); place(); }
    drag.frame = requestAnimationFrame(scroll);
  }
  function end(e) {
    if (!drag) return;
    const { item, before, frame } = drag;
    cancelAnimationFrame(frame);
    e.currentTarget.removeEventListener('pointermove', move);
    item.classList.remove('is-dragging');
    drag = null;
    const after = items();
    if (after.some((el, n) => el !== before[n])) done(after);
  }

  list.addEventListener('keydown', (e) => {
    const step = { ArrowUp: -1, ArrowLeft: -1, ArrowDown: 1, ArrowRight: 1, Home: -Infinity, End: Infinity }[e.key];
    const grip = e.target.closest('.grip');
    const item = grip?.closest(itemSelector);
    if (!step || !item || item.parentElement !== list) return;
    e.preventDefault();
    const all = items();
    const from = all.indexOf(item);
    const to = Math.max(0, Math.min(all.length - 1, from + step));
    if (to === from) return;
    all[to][to > from ? 'after' : 'before'](item);
    grip.focus();
    say(`Position ${to + 1} of ${all.length}`);
    done(items());
  });
}

function scroller(el) {
  for (let p = el.parentElement; p; p = p.parentElement) {
    if (/(auto|scroll)/.test(getComputedStyle(p).overflowY) && p.scrollHeight > p.clientHeight) return p;
  }
  return document.scrollingElement;
}
