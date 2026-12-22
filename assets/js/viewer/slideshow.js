/**
 * Slideshow clock of the fullscreen viewer. Starts only when the visitor presses play.
 * Counts visible time only, waits for the next image to be ready, and stops when the tab is hidden.
 */
import { settings } from '../core/settings.js';

/** Speeds offered in the viewer; the default speed of the admin panel is always one of them. */
export const INTERVALS = Array.from(new Set([3, 5, 8, settings.slideshow_seconds])).sort((a, b) => a - b);

export function createSlideshow({ bar, isReady, onNext, onState }) {
  let seconds = settings.slideshow_seconds;
  let playing = false;
  let elapsed = 0;
  let last = 0;
  let frame = 0;

  const paint = () => { if (bar) bar.style.transform = `scaleX(${playing ? Math.min(elapsed / (seconds * 1000), 1) : 0})`; };

  const tick = (now) => {
    if (!playing) return;
    if (isReady()) elapsed += Math.min(now - last, 250);
    last = now;
    paint();
    if (elapsed >= seconds * 1000) {
      elapsed = 0;
      if (!onNext()) { pause(); return; }
    }
    frame = requestAnimationFrame(tick);
  };

  function pause() {
    if (!playing) return;
    playing = false;
    cancelAnimationFrame(frame);
    elapsed = 0;
    paint();
    onState(false);
  }

  function play() {
    if (playing) return;
    playing = true;
    elapsed = 0;
    last = performance.now();
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(tick);
    onState(true);
  }

  document.addEventListener('visibilitychange', () => { if (document.hidden) pause(); });

  return {
    play,
    pause,
    toggle() { if (playing) pause(); else play(); },
    /** Give the image that has just been shown its full time. */
    restart() { elapsed = 0; paint(); },
    cycle() {
      seconds = INTERVALS[(INTERVALS.indexOf(seconds) + 1) % INTERVALS.length];
      elapsed = 0;
      return seconds;
    },
    set seconds(value) { if (INTERVALS.includes(value)) seconds = value; },
    get seconds() { return seconds; },
    get playing() { return playing; },
  };
}
