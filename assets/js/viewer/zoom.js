import { clamp } from '../core/dom.js';

/**
 * Zoom, pan and touch gestures of the fullscreen viewer.
 *
 * Coordinates: the artwork is centred on (fit.cx, fit.cy) and moved by translate(x, y) scale(z) around that point.
 * z = 1 is "fit to screen". Every zoom keeps the picture point under the pointer / between the fingers in place.
 *
 * Pointer rules that keep navigation and zooming apart:
 *   not zoomed  one finger sideways = swipe to the next image
 *   zoomed      one finger / mouse drag = pan, never navigates
 *   two fingers pinch + pan, and nothing else until every finger has been lifted
 */
const TAP_MS = 300;
const SLOP = 8;

export function createZoom({ stage, instant = false, onChange, onTap, onSwipeMove, onSwipeEnd, onGesture }) {
  const cur = { z: 1, x: 0, y: 0 };
  const goal = { z: 1, x: 0, y: 0 };
  let fit = { cx: 0, cy: 0, w: 1, h: 1, vw: 1, vh: 1, actual: null };
  let el = null;
  let frame = 0;
  let last = 0;

  const limits = () => ({ min: 1, max: clamp(Math.max(4, (fit.actual ?? 1) * 1.5), 4, 10) });

  /** Keep the picture on screen: inside the window while it fits, never past its own edge (plus a little air) when larger. */
  const bound = (state) => {
    const axis = (value, size, view, centre, air) => {
      if (size <= view) return clamp(value, size / 2 - centre, view - centre - size / 2);
      const lo = view - centre - size / 2 - air;
      const hi = size / 2 - centre + air;
      return clamp(value, lo, hi);
    };
    if (state.z <= 1.001) { state.x = 0; state.y = 0; return; }
    state.x = axis(state.x, fit.w * state.z, fit.vw, fit.cx, 24);
    state.y = axis(state.y, fit.h * state.z, fit.vh, fit.cy, 76);
  };

  const draw = () => {
    if (el) el.style.transform = `translate(${cur.x}px, ${cur.y}px) scale(${cur.z})`;
  };
  const report = () => onChange?.({ z: goal.z, zoomed: goal.z > 1.01, max: limits().max, actual: fit.actual });

  const step = (now) => {
    const k = 1 - Math.exp(-Math.min(now - last, 64) / 75);
    last = now;
    let rest = 0;
    ['z', 'x', 'y'].forEach((key) => {
      const d = goal[key] - cur[key];
      rest = Math.max(rest, Math.abs(d) * (key === 'z' ? 400 : 1));
      cur[key] += d * k;
    });
    if (rest < 0.3) {
      Object.assign(cur, goal);
      frame = 0;
    } else {
      frame = requestAnimationFrame(step);
    }
    draw();
  };

  const settle = (now = false) => {
    if (now || instant || document.hidden) {
      cancelAnimationFrame(frame);
      frame = 0;
      Object.assign(cur, goal);
      draw();
      return;
    }
    if (!frame) {
      last = performance.now();
      frame = requestAnimationFrame(step);
    }
  };

  /** Zoom to z with the point (px, py) of the screen as the fixed point. */
  const zoomTo = (z, px = fit.cx, py = fit.cy, now = false) => {
    const { min, max } = limits();
    const next = clamp(z, min, max);
    const ux = px - fit.cx;
    const uy = py - fit.cy;
    goal.x = ux - ((ux - goal.x) * next) / goal.z;
    goal.y = uy - ((uy - goal.y) * next) / goal.z;
    goal.z = next;
    bound(goal);
    settle(now);
    report();
  };

  const toggle = (px, py) => {
    if (goal.z > 1.01) { zoomTo(1); return; }
    zoomTo(clamp(fit.actual ?? 2.5, 2, 4), px, py);
  };

  /* ---- wheel ---------------------------------------------------------- */
  const onWheel = (event) => {
    event.preventDefault();
    if (!el) return;
    const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? 120 : 1;
    const delta = clamp(event.deltaY * unit, -160, 160);
    if (delta === 0) return;
    zoomTo(goal.z * Math.exp(-delta * (event.ctrlKey ? 0.01 : 0.0022)), event.clientX, event.clientY);
    onGesture?.('wheel');
  };

  /* ---- pointers ------------------------------------------------------- */
  const pointers = new Map();
  let mode = '';            // '' | 'pan' | 'swipe' | 'pinch' | 'done'
  let start = null;
  let pinch = null;
  let lastTap = null;
  let tapTimer = 0;

  const pair = () => {
    const [a, b] = Array.from(pointers.values());
    return { d: Math.max(Math.hypot(a.x - b.x, a.y - b.y), 1), mx: (a.x + b.x) / 2, my: (a.y + b.y) / 2 };
  };

  const onDown = (event) => {
    if (event.pointerType === 'mouse' && event.button !== 0) return;
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    try { stage.setPointerCapture(event.pointerId); } catch (error) { /* pointer already gone */ }
    if (pointers.size === 1) {
      mode = '';
      start = { x: event.clientX, y: event.clientY, gx: goal.x, gy: goal.y, t: performance.now(), moved: false, type: event.pointerType };
    } else if (pointers.size === 2) {
      if (mode === 'swipe') onSwipeEnd?.(0, 0);
      const p = pair();
      settle(true);
      pinch = { ...p, z: goal.z, x: goal.x, y: goal.y };
      mode = 'pinch';
    }
  };

  const onMove = (event) => {
    const p = pointers.get(event.pointerId);
    if (!p || !start) return;
    p.x = event.clientX;
    p.y = event.clientY;

    if (mode === 'pinch' && pointers.size >= 2) {
      const now = pair();
      const { min, max } = limits();
      const z = clamp((pinch.z * now.d) / pinch.d, min, max);
      goal.x = now.mx - fit.cx - ((pinch.mx - fit.cx - pinch.x) * z) / pinch.z;
      goal.y = now.my - fit.cy - ((pinch.my - fit.cy - pinch.y) * z) / pinch.z;
      goal.z = z;
      bound(goal);
      settle(true);
      report();
      onGesture?.('pinch');
      return;
    }
    if (mode === 'done') return;

    const dx = event.clientX - start.x;
    const dy = event.clientY - start.y;
    if (!start.moved && Math.hypot(dx, dy) < SLOP) return;
    start.moved = true;

    if (mode === '') {
      if (goal.z > 1.01) mode = 'pan';
      else if (start.type !== 'mouse' && Math.abs(dx) > Math.abs(dy)) mode = 'swipe';
      else mode = 'done';
    }
    if (mode === 'pan') {
      goal.x = start.gx + dx;
      goal.y = start.gy + dy;
      bound(goal);
      settle(true);
      stage.classList.add('is-panning');
      onGesture?.('pan');
    } else if (mode === 'swipe') {
      onSwipeMove?.(dx);
    }
  };

  const tap = (event) => {
    const now = performance.now();
    const near = lastTap && now - lastTap.t < TAP_MS && Math.hypot(event.clientX - lastTap.x, event.clientY - lastTap.y) < 32;
    window.clearTimeout(tapTimer);
    if (near) {
      lastTap = null;
      toggle(event.clientX, event.clientY);
      onGesture?.('double');
      return;
    }
    lastTap = { t: now, x: event.clientX, y: event.clientY };
    const info = { type: event.pointerType, x: event.clientX, y: event.clientY };
    if (event.pointerType === 'mouse') onTap?.(info);
    else tapTimer = window.setTimeout(() => onTap?.(info), TAP_MS);
  };

  const onUp = (event) => {
    if (!pointers.delete(event.pointerId) || !start) return;
    if (mode === 'pinch') {
      if (pointers.size === 1) {                        // one finger stays: carry on panning with it
        const [p] = Array.from(pointers.values());
        start = { ...start, x: p.x, y: p.y, gx: goal.x, gy: goal.y, moved: true };
        mode = goal.z > 1.01 ? 'pan' : 'done';
      }
      if (pointers.size > 0) return;
    }
    if (pointers.size > 0) return;
    stage.classList.remove('is-panning');
    const dx = event.clientX - start.x;
    const time = Math.max(performance.now() - start.t, 1);
    if (mode === 'swipe') onSwipeEnd?.(dx, dx / time);
    else if (!start.moved && mode === '' && event.type === 'pointerup') tap(event);
    mode = '';
    start = null;
    pinch = null;
  };

  const onCancel = (event) => {
    if (!pointers.delete(event.pointerId)) return;
    if (mode === 'swipe') onSwipeEnd?.(0, 0);
    stage.classList.remove('is-panning');
    if (pointers.size === 0) { mode = ''; start = null; pinch = null; }
  };

  stage.addEventListener('wheel', onWheel, { passive: false });
  stage.addEventListener('pointerdown', onDown);
  stage.addEventListener('pointermove', onMove);
  stage.addEventListener('pointerup', onUp);
  stage.addEventListener('pointercancel', onCancel);
  stage.addEventListener('dragstart', (event) => event.preventDefault());

  return {
    /** Take over a new image (always starts fitted). */
    attach(panEl, nextFit) {
      cancelAnimationFrame(frame);
      frame = 0;
      window.clearTimeout(tapTimer);
      lastTap = null;
      if (mode !== '') mode = 'done';                   // a finger still on the glass must not grab the new image
      el = panEl;
      fit = nextFit;
      Object.assign(goal, { z: 1, x: 0, y: 0 });
      Object.assign(cur, goal);
      draw();
      report();
    },
    /** New geometry (resize, rotation, panel opened): keep the zoom level, stay inside the picture. */
    refit(nextFit) {
      fit = nextFit;
      goal.z = Math.min(goal.z, limits().max);
      bound(goal);
      settle();
      report();
    },
    detach() {
      cancelAnimationFrame(frame);
      frame = 0;
      window.clearTimeout(tapTimer);
      pointers.clear();
      mode = '';
      start = null;
      el = null;
    },
    zoomIn: () => zoomTo(goal.z * 1.5),
    zoomOut: () => zoomTo(goal.z / 1.5),
    reset: () => zoomTo(1),
    actual: () => { if (fit.actual) zoomTo(fit.actual); },
    toggle,
    get zoomed() { return goal.z > 1.01; },
    get level() { return goal.z; },
  };
}
