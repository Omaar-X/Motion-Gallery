/**
 * Small animation adapter for the fullscreen viewer.
 *
 *   GSAP available      → gsap
 *   GSAP missing        → the browser's own Web Animations API
 *   reduced motion/none → jumps to the end state
 *
 * One element has at most one running animation: starting a new one replaces the old one, so rapid
 * navigation can never leave two animations fighting over an image. Animated properties: x, y, scale, opacity.
 */
const running = new WeakMap();

const EASES = {
  'expo.out': 'cubic-bezier(.16, 1, .3, 1)',
  'expo.inOut': 'cubic-bezier(.76, 0, .24, 1)',
  'power2.out': 'cubic-bezier(.25, .46, .45, .94)',
  'power2.in': 'cubic-bezier(.55, .09, .68, .53)',
  'none': 'linear',
};

const css = ({ x = 0, y = 0, scale = 1, opacity = 1 }) => ({
  transform: `translate(${x}px, ${y}px) scale(${scale})`,
  opacity: String(opacity),
});

/** Put an element in a state without animating. */
export function place(el, state) {
  stop(el);
  Object.assign(el.style, css(state));
}

/** Where the element is right now, so an interrupted animation can be continued without a jump. */
export function look(el) {
  stop(el);
  const matrix = new DOMMatrixReadOnly(el.style.transform || 'none');
  return { x: matrix.m41, y: matrix.m42, scale: matrix.a || 1, opacity: el.style.opacity === '' ? 1 : Number(el.style.opacity) };
}

/** Stop the running animation (the element keeps the look it has right now). */
export function stop(el) {
  const job = running.get(el);
  if (job) job.cancel();
}

/**
 * Animate from → to. Resolves true when finished, false when it was replaced or stopped.
 * onEnd runs only when the animation really finished.
 */
export function tween(el, from, to, { duration = 0.5, delay = 0, ease = 'expo.out', instant = false, onEnd = null } = {}) {
  stop(el);
  if (!el) return Promise.resolve(true);

  return new Promise((resolve) => {
    let settled = false;
    let halt = () => {};
    let timer = 0;

    const settle = (finished) => {
      if (settled) return;
      settled = true;
      window.clearTimeout(timer);
      if (running.get(el) === job) running.delete(el);
      if (finished) {
        Object.assign(el.style, css(to));
        if (onEnd) onEnd();
      }
      resolve(finished);
    };
    const job = {
      cancel() {
        halt(false);
        settle(false);
      },
    };
    running.set(el, job);

    if (instant || document.hidden) {
      settle(true);
      return;
    }

    if (window.gsap) {
      const state = { p: 0 };
      const mix = (key, rest) => {
        const a = from[key] ?? rest;
        const b = to[key] ?? rest;
        return a + (b - a) * state.p;
      };
      const draw = () => Object.assign(el.style, css({ x: mix('x', 0), y: mix('y', 0), scale: mix('scale', 1), opacity: mix('opacity', 1) }));
      draw();
      const t = window.gsap.to(state, { p: 1, duration, delay, ease, onUpdate: draw, onComplete: () => settle(true) });
      halt = () => t.kill();
    } else if (typeof el.animate === 'function') {
      Object.assign(el.style, css(from));
      const a = el.animate([css(from), css(to)], { duration: duration * 1000, delay: delay * 1000, easing: EASES[ease] ?? 'ease', fill: 'both' });
      a.onfinish = () => { settle(true); a.cancel(); };
      halt = () => {
        const now = window.getComputedStyle(el);
        const look = { transform: now.transform, opacity: now.opacity };
        a.onfinish = null;
        a.cancel();
        Object.assign(el.style, look);
      };
    } else {
      settle(true);
      return;
    }

    // Real-time safety net: a throttled ticker can never leave the viewer half open.
    timer = window.setTimeout(() => {
      halt();
      settle(true);
    }, (duration + delay) * 1000 + 700);
  });
}
