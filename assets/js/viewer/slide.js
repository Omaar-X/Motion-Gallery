/**
 * One artwork on the viewer stage, and the image loading behind it.
 *
 *   .viewer__slide  moved / faded by transitions (tween.js)
 *     .viewer__pan  moved / scaled by zooming (zoom.js)
 *       .viewer__art  the picture box, always in the artwork's own proportions
 */
const div = (className) => {
  const el = document.createElement('div');
  el.className = className;
  return el;
};

/** CSS placeholder for an image without a file yet (same look as the PHP helper media()). */
export function plate(image, label = '') {
  const ph = div('ph ph--fill');
  ph.dataset.tone = image.tone ?? 'dusk';
  ph.dataset.shape = image.shape ?? 'horizon';
  ph.append(div('ph__shape'), div('ph__grain'), div('ph__frame'));
  if (label) {
    const text = div('ph__label');
    text.textContent = label;
    ph.append(text);
  }
  return ph;
}

/** Smallest version that is sharp at `width` CSS pixels, otherwise the largest one. src = [[url, w, h], …] ascending. */
export function pickSource(src, width) {
  const need = width * Math.min(window.devicePixelRatio || 1, 2.5);
  return src.find((file) => file[1] >= need * 0.92) ?? src[src.length - 1];
}

/**
 * Keeps only a handful of decoded neighbours alive: the previous, current and next image. Everything else is
 * dropped so long galleries never pile up large bitmaps.
 */
export function createPreloader(limit = 4) {
  const cache = new Map();
  return {
    get(url) {
      let entry = cache.get(url);
      if (!entry) {
        const img = new Image();
        img.decoding = 'async';
        entry = { img, ready: null };
        entry.ready = new Promise((resolve, reject) => {
          img.onload = () => resolve(img);
          img.onerror = () => { cache.delete(url); reject(new Error(`Image failed: ${url}`)); };
        });
        entry.ready.catch(() => {});
        img.src = url;
      } else {
        cache.delete(url);                                // re-insert: most recently used goes last
      }
      cache.set(url, entry);
      while (cache.size > limit) cache.delete(cache.keys().next().value);
      return entry.ready;
    },
    clear() { cache.clear(); },
  };
}

export function createSlide(image, { preloader, lowSrc = '', onState }) {
  const el = div('viewer__slide');
  const pan = div('viewer__pan');
  const art = div('viewer__art');
  el.append(pan);
  pan.append(art);
  let ratio = image.ratio;
  let state = image.src ? 'loading' : 'ready';
  let current = null;                                     // the source tuple that is showing / loading
  let dead = false;

  if (image.src) {
    el.setAttribute('role', 'img');
    el.setAttribute('aria-label', image.alt || image.title || 'Photograph');
    if (lowSrc) {                                         // the thumbnail the visitor already has: instant picture, no blank frame
      const low = new Image();
      low.className = 'viewer__low';
      low.alt = '';
      low.draggable = false;
      low.src = lowSrc;
      art.append(low);
    }
  } else {
    el.setAttribute('role', 'img');
    el.setAttribute('aria-label', `${image.title || 'Photograph'} (placeholder image)`);
    art.append(plate(image, 'Placeholder'));
  }

  const setState = (next) => {
    state = next;
    if (!dead) onState?.(slide);
  };

  const slide = {
    el,
    pan,
    art,
    image,
    get ratio() { return ratio; },
    get state() { return state; },
    /** Real pixel width of the best version (null for placeholders). */
    get natural() { return image.src ? image.src[image.src.length - 1][1] : null; },

    /** Load the version that is sharp at this CSS width; keeps showing what is there until the new one is ready. */
    async load(width) {
      if (!image.src || dead) return;
      const wanted = pickSource(image.src, width);
      if (current && wanted[1] <= current[1] && state !== 'error') return;
      const first = !current || state === 'error';
      current = wanted;
      if (first) setState('loading');
      try {
        const loaded = await preloader.get(wanted[0]);
        if (loaded.decode) await loaded.decode().catch(() => {});
        if (dead || current !== wanted) return;
        const img = new Image();
        img.className = 'viewer__img';
        img.alt = '';
        img.draggable = false;
        img.src = loaded.src;
        // The browser knows the true proportions (e.g. rotated phone photos): trust it over the file header.
        const real = loaded.naturalWidth / loaded.naturalHeight;
        if (real > 0 && Math.abs(real / ratio - 1) > 0.02) ratio = real;
        art.append(img);
        requestAnimationFrame(() => img.classList.add('is-loaded'));
        window.setTimeout(() => {
          if (dead) return;
          Array.from(art.children).forEach((child) => { if (child !== img && art.lastElementChild === img) child.remove(); });
        }, 600);
        setState('ready');
      } catch (error) {
        if (current === wanted && first) { current = null; setState('error'); }
      }
    },

    remove() {
      dead = true;
      el.remove();
    },
  };
  return slide;
}
