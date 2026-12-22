import { qs, qsa, pad2 } from '../core/dom.js';
import { tween, place, stop, look } from '../viewer/tween.js';
import { createZoom } from '../viewer/zoom.js';
import { createSlideshow } from '../viewer/slideshow.js';
import { createFilmstrip } from '../viewer/filmstrip.js';
import { createSlide, createPreloader, pickSource } from '../viewer/slide.js';

/**
 * Fullscreen image viewer.
 *
 * Works with GSAP, without GSAP (Web Animations) and with reduced motion (no movement). Markup and image data come
 * from includes/components/viewer.php; the order of the images is whatever the gallery shows at that moment,
 * so an active filter is respected.
 *
 * Address bar and history
 *   open        pushes /image/<id>?<gallery filter + view>   → Back closes the viewer, Forward opens it again
 *   prev / next replace that entry                           → Back always returns to the gallery, not image by image
 *   direct link the server renders the gallery underneath and the viewer opens at once; closing goes to that gallery
 */
const PREFS = 'mg-viewer';
const IDLE_MS = 2600;
const root = document.documentElement;

const INFO_ROWS = [
  ['id', 'Image ID'],
  ['artist', 'Artist'],
  ['collection', 'Collection'],
  ['year', 'Year'],
  ['location', 'Location'],
  ['dimensions', 'Dimensions'],
  ['copyright', 'Copyright'],
  ['alt', 'Alt text'],
];

export function initViewer({ reduced = false } = {}) {
  const el = qs('[data-viewer]');
  if (!el) return null;

  let library;
  try {
    library = JSON.parse(qs('[data-v-data]', el).textContent);
  } catch (error) {
    console.error('[Motion Gallery] viewer data is unreadable, image links stay normal links.', error);
    return null;
  }
  const byId = new Map(library.map((image) => [image.id, image]));

  const $ = (name) => qs(`[data-v-${name}]`, el);
  const ui = {
    bg: $('bg'), stage: $('stage'), status: $('status'), loading: $('loading'), top: qs('.viewer__top', el), bottom: $('bottom'),
    count: $('count'), total: $('total'), zoom: $('zoom'), caption: $('caption'), title: $('title'), meta: $('meta'), desc: $('desc'),
    interval: $('interval'), film: $('film'), progress: $('progress'), info: $('info'), infoBody: $('info-body'), share: $('share'),
    toast: $('toast'), live: $('live'),
  };
  const buttons = (action) => qsa(`[data-v="${action}"]`, el);

  /* ---- state ----------------------------------------------------------- */
  let phase = 'closed';                 // closed | open | closing
  let list = [];
  let index = 0;
  let slide = null;                     // the slide that is (becoming) current
  let origin = null;                    // the gallery link the viewer was opened from
  let hiddenThumb = null;               // thumbnail made invisible while its picture is "in flight"
  let homeUrl = '';
  let query = '';                       // gallery context kept in the image URL
  let pushed = false;                   // true when Back leads to the page underneath
  let pageTitle = document.title;
  let immersive = false;
  let infoOpen = false;
  let filmOpen = false;
  let ownFullscreen = false;
  let loop = false;
  let idleTimer = 0;
  let urlTimer = 0;
  let toastTimer = 0;
  let loadTimer = 0;
  let closeTimer = 0;
  let lastNav = 0;
  let calmUntil = 0;                    // ignore tiny mouse movements right after hiding the interface
  let calmPoint = null;
  let swipeX = 0;
  let goingBack = false;                // history.back() has been asked for, waiting for popstate

  try {
    const saved = JSON.parse(window.sessionStorage.getItem(PREFS) ?? '{}');
    loop = saved.loop === true;
    filmOpen = saved.film ?? window.matchMedia('(min-width: 900px) and (min-height: 700px)').matches;
    ui.savedSeconds = saved.seconds;
  } catch (error) { /* storage blocked: defaults */ }

  const savePrefs = () => {
    try { window.sessionStorage.setItem(PREFS, JSON.stringify({ loop, film: filmOpen, seconds: show.seconds })); } catch (error) { /* storage blocked */ }
  };

  const preloader = createPreloader(4);
  const mobile = () => window.innerWidth < 760;

  /* ---- geometry -------------------------------------------------------- */
  /** Largest box in the artwork's own proportions that fits the free space. Never larger than the file itself. */
  const measure = (target) => {
    const vw = el.clientWidth;
    const vh = el.clientHeight;
    const small = mobile();
    const area = { left: 0, top: 0, right: vw, bottom: vh };
    if (!immersive) {
      const side = small ? 10 : vw < 1100 ? 68 : 88;
      const sheet = infoOpen ? ui.info.offsetHeight : 0;
      area.left += side;
      area.right -= infoOpen && !small ? ui.info.offsetWidth + 24 : side;
      area.top += ui.top.offsetHeight + (small ? 4 : 0);
      area.bottom -= infoOpen && small ? sheet + 12 : ui.bottom.offsetHeight + 12;
    }
    const w0 = Math.max(area.right - area.left, 80);
    const h0 = Math.max(area.bottom - area.top, 80);
    const { ratio, natural } = target;
    let w = Math.min(w0, h0 * ratio);
    if (natural) w = Math.min(w, natural);
    const h = w / ratio;
    return {
      cx: area.left + w0 / 2, cy: area.top + h0 / 2, w, h, vw, vh,
      actual: natural && natural / w > 1.02 ? natural / w : null,
    };
  };

  const applyBox = (target, fit) => {
    target.fit = fit;
    target.pan.style.left = `${fit.cx}px`;
    target.pan.style.top = `${fit.cy}px`;
    Object.assign(target.art.style, { width: `${fit.w}px`, height: `${fit.h}px`, left: `${-fit.w / 2}px`, top: `${-fit.h / 2}px` });
  };

  let glideTimer = 0;
  const relayout = (glide = false) => {
    if (!slide || phase === 'closed') return;
    window.clearTimeout(glideTimer);
    ui.stage.classList.toggle('is-gliding', glide && !reduced);
    if (glide) glideTimer = window.setTimeout(() => ui.stage.classList.remove('is-gliding'), 620);
    applyBox(slide, measure(slide));
    zoom.refit(slide.fit);
    slide.load(slide.fit.w * zoom.level);
  };

  /* ---- zoom + gestures ------------------------------------------------- */
  const zoom = createZoom({
    stage: ui.stage,
    instant: reduced,
    onChange({ z, zoomed, max, actual }) {
      el.classList.toggle('is-zoomed', zoomed);
      if (ui.zoom) ui.zoom.textContent = zoomed ? `${Math.round(z * 10) / 10}×` : 'Fit';
      buttons('zoom-out').concat(buttons('fit')).forEach((b) => b.setAttribute('aria-disabled', String(!zoomed)));
      buttons('zoom-in').forEach((b) => b.setAttribute('aria-disabled', String(z >= max - 0.01)));
      buttons('actual').forEach((b) => b.setAttribute('aria-disabled', String(!actual)));
      buttons('zoom-toggle').forEach((b) => b.setAttribute('aria-pressed', String(zoomed)));
      if (zoomed) {
        show.pause();
        window.clearTimeout(loadTimer);
        loadTimer = window.setTimeout(() => { if (slide?.fit) slide.load(slide.fit.w * z); }, 160);   // sharper file only when needed
      }
    },
    onGesture() { wake(); },
    onTap({ type, x, y }) {
      if (phase !== 'open') return;
      closeShare();
      if (type === 'mouse') {
        const r = slide.art.getBoundingClientRect();
        const outside = x < r.left || x > r.right || y < r.top || y > r.bottom;
        if (immersive || el.classList.contains('is-idle')) wake(true);
        else if (outside && !zoom.zoomed) requestClose();
        return;
      }
      if (immersive) setImmersive(false);
      else if (el.classList.contains('is-idle')) wake(true);
      else if (show.playing) goIdle();
      else setImmersive(true);
    },
    onSwipeMove(dx) {
      if (phase !== 'open' || list.length < 2) return;
      swipeX = dx;
      releaseThumb();
      place(slide.el, { x: dx, opacity: 1 - Math.min(Math.abs(dx) / (el.clientWidth * 1.6), 0.5) });
    },
    onSwipeEnd(dx, speed) {
      if (phase !== 'open' || list.length < 2) return;
      const far = Math.abs(dx) > el.clientWidth * 0.18 || (Math.abs(speed) > 0.45 && Math.abs(dx) > 28);
      if (far) step(dx < 0 ? 1 : -1);
      else tween(slide.el, { x: swipeX, opacity: 1 }, { x: 0, opacity: 1 }, { duration: 0.4, instant: reduced });
      swipeX = 0;
    },
  });

  /* ---- slideshow ------------------------------------------------------- */
  const show = createSlideshow({
    bar: qs('i', ui.progress),
    isReady: () => phase === 'open' && slide?.state !== 'loading' && nextReady(),
    onNext() {
      if (index >= list.length - 1 && !loop) return false;
      go(index + 1, 1, 'fade');
      return true;
    },
    onState(playing) {
      el.classList.toggle('is-playing', playing);
      buttons('play').forEach((b) => {
        const label = playing ? 'Pause slideshow (Space)' : 'Play slideshow (Space)';
        b.setAttribute('aria-pressed', String(playing));
        b.setAttribute('aria-label', label);
        b.title = label;
      });
      if (playing) armIdle(); else wake(true);
    },
  });
  if (ui.savedSeconds) show.seconds = ui.savedSeconds;

  let neighbourReady = true;
  const nextReady = () => neighbourReady;

  /** Fetch only the two neighbours, in the size this screen needs. */
  const preloadAround = () => {
    if (list.length < 2) { neighbourReady = true; return; }
    const at = index;
    const width = slide.fit.w;
    const url = (i) => {
      const image = list[(i + list.length) % list.length];
      return image.src ? pickSource(image.src, Math.min(width * (image.ratio / slide.ratio), el.clientWidth))[0] : '';
    };
    const next = url(index + 1);
    const prev = url(index - 1);
    neighbourReady = !next;
    if (next) preloader.get(next).catch(() => {}).then(() => { if (at === index) neighbourReady = true; });
    if (prev && prev !== next) preloader.get(prev).catch(() => {});
  };

  /* ---- filmstrip ------------------------------------------------------- */
  const film = createFilmstrip({
    el: ui.film,
    reduced,
    onPick(i) { if (i !== index) go(i, i > index ? 1 : -1); },
  });
  const paintFilm = () => {
    const on = filmOpen && list.length > 1;
    ui.film.hidden = !on;
    buttons('film').forEach((b) => b.setAttribute('aria-pressed', String(on)));
    if (on) {
      film.build(list);
      film.select(index, false);
    }
  };

  /* ---- interface visibility -------------------------------------------- */
  function goIdle() {
    if (!show.playing || infoOpen || !ui.share.hidden) return;
    if (el.contains(document.activeElement) && document.activeElement !== el && document.activeElement.matches(':focus-visible')) return;
    el.classList.add('is-idle');
    root.classList.add('viewer-quiet');
    calmPoint = null;
  }
  function armIdle() {
    window.clearTimeout(idleTimer);
    if (show.playing && phase === 'open') idleTimer = window.setTimeout(goIdle, IDLE_MS);
  }
  /** Any sign of life brings the controls back. */
  function wake(full = false) {
    el.classList.remove('is-idle');
    if (!immersive) root.classList.remove('viewer-quiet');
    if (full && immersive) setImmersive(false);
    armIdle();
  }

  function setImmersive(on, { withFullscreen = false } = {}) {
    if (immersive === on || (on && phase !== 'open')) return;
    immersive = on;
    if (on) {
      closeShare();
      if (el.contains(document.activeElement)) el.focus({ preventScroll: true });
      calmUntil = performance.now() + 700;
      calmPoint = null;
      if (withFullscreen) setFullscreen(true);
    }
    el.classList.toggle('is-immersive', on);
    root.classList.toggle('viewer-quiet', on);
    buttons('immersive').forEach((b) => b.setAttribute('aria-pressed', String(on)));
    relayout(true);
    if (!on) armIdle();
  }

  const canFullscreen = Boolean(document.fullscreenEnabled && el.requestFullscreen);
  function setFullscreen(on) {
    if (!canFullscreen || on === Boolean(document.fullscreenElement)) return;
    const job = on ? el.requestFullscreen({ navigationUI: 'hide' }) : document.exitFullscreen();
    ownFullscreen = on;
    job?.catch?.(() => { ownFullscreen = false; });
  }
  document.addEventListener('fullscreenchange', () => {
    const on = Boolean(document.fullscreenElement);
    if (!on) ownFullscreen = false;
    buttons('fullscreen').forEach((b) => b.setAttribute('aria-pressed', String(on)));
    if (phase === 'open') relayout(false);
  });

  /* ---- texts ----------------------------------------------------------- */
  const nameOf = (image, i) => image.title || `Photograph ${pad2(i + 1)}`;

  const paintInfo = () => {
    const image = list[index];
    const body = ui.infoBody;
    body.replaceChildren();
    const add = (tag, className, text) => {
      const node = document.createElement(tag);
      if (className) node.className = className;
      node.textContent = text;
      body.append(node);
      return node;
    };
    add('p', 'eyebrow', `${pad2(index + 1)} / ${pad2(list.length)}`);
    if (image.title) add('h2', 'viewer__info-title', image.title);
    if (image.description) add('p', 'viewer__info-text', image.description);
    const dl = document.createElement('dl');
    INFO_ROWS.forEach(([key, label]) => {
      if (!image[key]) return;                            // nothing is invented: no value, no row
      const row = document.createElement('div');
      const dt = document.createElement('dt');
      const dd = document.createElement('dd');
      dt.textContent = label;
      dd.textContent = image[key];
      row.append(dt, dd);
      dl.append(row);
    });
    body.append(dl);
    if (image.href) {
      const link = add('a', 'link-arrow viewer__info-link', 'View collection');
      link.href = image.href;
      link.dataset.curtainTitle = image.collection ?? '';
    }
    body.scrollTop = 0;
  };

  const setInfo = (on) => {
    if (infoOpen === on) return;
    infoOpen = on;
    const inside = ui.info.contains(document.activeElement);
    if (on) { paintInfo(); ui.info.hidden = false; void ui.info.offsetWidth; }
    el.classList.toggle('has-info', on);
    buttons('info').forEach((b) => b.setAttribute('aria-expanded', String(on)));
    if (!on) {
      if (inside) buttons('info')[0]?.focus({ preventScroll: true });
      window.setTimeout(() => { if (!infoOpen) ui.info.hidden = true; }, reduced ? 0 : 520);
    }
    relayout(true);
    wake();
  };

  const paintTexts = (direction, animate) => {
    const image = list[index];
    const rise = { duration: 0.55, instant: reduced || !animate };
    ui.count.textContent = pad2(index + 1);
    ui.total.textContent = pad2(list.length);
    tween(ui.count, { y: direction * 12, opacity: 0 }, { y: 0, opacity: 1 }, rise);

    ui.title.textContent = image.title ?? '';
    ui.meta.textContent = [image.artist, image.collection, image.year].filter(Boolean).join(' · ');
    ui.desc.textContent = image.description ?? '';
    [ui.title, ui.meta, ui.desc].forEach((node) => { node.hidden = node.textContent === ''; });
    tween(ui.caption, { y: 12, opacity: 0 }, { y: 0, opacity: 1 }, { ...rise, delay: animate && !reduced ? 0.12 : 0 });

    ui.live.textContent = `Image ${index + 1} of ${list.length}: ${nameOf(image, index)}`;
    document.title = `${nameOf(image, index)}${siteSuffix}`;
    if (infoOpen) paintInfo();
  };
  const siteName = qs('meta[property="og:site_name"]')?.content ?? '';
  const siteSuffix = siteName ? ` — ${siteName}` : '';

  /* ---- history --------------------------------------------------------- */
  const imageUrl = (image) => image.url + query;
  const writeUrl = (now = false) => {
    window.clearTimeout(urlTimer);
    const write = () => {
      if (phase !== 'open') return;
      const image = list[index];
      try { window.history.replaceState({ mgViewer: image.id, mgPushed: pushed }, '', imageUrl(image)); } catch (error) { /* browsers limit very rapid updates */ }
    };
    if (now) write(); else urlTimer = window.setTimeout(write, 140);
  };

  /** Images in the order the gallery shows them right now (filter included). */
  const currentList = (id) => {
    const seen = qsa('[data-gallery] [data-gallery-item]:not([hidden])').map((item) => byId.get(item.dataset.id)).filter(Boolean);
    return seen.some((image) => image.id === id) ? seen : library;
  };
  const thumbOf = (id) => {
    const item = qsa('[data-gallery] [data-gallery-item]:not([hidden])').find((node) => node.dataset.id === id);
    return item ? qs('.gallery-item__media .ph', item) : null;
  };

  /* ---- shared element -------------------------------------------------- */
  const releaseThumb = () => {
    if (hiddenThumb) hiddenThumb.style.visibility = '';
    hiddenThumb = null;
  };
  const holdThumb = (ph) => {
    releaseThumb();
    hiddenThumb = ph;
    if (ph) ph.style.visibility = 'hidden';
  };
  /** Transform that lays the slide's artwork exactly over a thumbnail (null when that is not visible). */
  const overThumb = (target, ph) => {
    const frame = ph?.closest('.gallery-item__media')?.getBoundingClientRect();
    if (!frame || frame.width < 4 || frame.bottom < 8 || frame.top > window.innerHeight - 8) return null;
    if (frame.right < 8 || frame.left > window.innerWidth - 8) return null;
    const { cx, cy, w, h } = target.fit;
    const scale = frame.width / w;
    return { scale, x: frame.left - (cx - w / 2) * scale, y: frame.top - (cy - h / 2) * scale, opacity: 1 };
  };
  const lowSource = (image) => {
    const img = thumbOf(image.id)?.querySelector('img');
    if (img?.complete && img.naturalWidth) return img.currentSrc || img.src;
    return image.src ? image.src[0][0] : '';
  };

  /* ---- loading + error state ------------------------------------------- */
  const paintState = (target) => {
    if (target !== slide) return;
    const failed = target.state === 'error';
    ui.status.hidden = !failed;
    el.classList.toggle('is-loading', target.state === 'loading');
    if (target.state === 'ready' && target.fit) {
      const fit = measure(target);
      if (Math.abs(fit.w / fit.h - target.fit.w / target.fit.h) > 0.01) relayout(false);
    }
  };

  const createCurrent = () => {
    const image = list[index];
    const next = createSlide(image, { preloader, lowSrc: lowSource(image), onState: paintState });
    ui.stage.append(next.el);
    slide = next;
    applyBox(next, measure(next));
    zoom.attach(next.pan, next.fit);
    next.load(next.fit.w);
    paintState(next);
    return next;
  };

  /* ---- navigation ------------------------------------------------------ */
  function go(target, direction = 1, style = 'slide') {
    if (phase !== 'open' || list.length < 2) return;
    const to = (target + list.length) % list.length;
    if (to === index) return;
    const now = performance.now();
    const rapid = now - lastNav < 320;
    lastNav = now;

    releaseThumb();
    const old = slide;
    qsa('.viewer__slide', ui.stage).forEach((node) => { if (node !== old.el) { stop(node); node.remove(); } });   // only one image ever leaves
    ui.stage.classList.remove('is-gliding');
    index = to;
    paintTexts(direction, !rapid);                          // first: the caption's height decides the free space
    const next = createCurrent();

    const shift = style === 'fade' ? 0 : 26;
    const duration = rapid ? 0.22 : style === 'fade' ? 0.95 : 0.6;
    const from = look(old.el);                             // may still be entering: continue from where it is
    next.el.style.transformOrigin = '50% 50%';
    tween(old.el, from, { ...from, x: from.x - direction * shift * (swipeX ? 5 : 1), opacity: 0 }, {
      duration: duration * 0.75, ease: 'power2.out', instant: reduced || rapid, onEnd: () => old.remove(),
    }).then((done) => { if (!done) old.remove(); });
    tween(next.el, { x: direction * shift, scale: style === 'fade' ? 1.03 : 0.985, opacity: 0 }, { x: 0, scale: 1, opacity: 1 }, { duration, instant: reduced });

    if (!ui.film.hidden) film.select(index, !rapid);
    show.restart();
    closeShare();
    writeUrl();
    preloadAround();
  }
  const step = (direction) => { go(index + direction, direction); };

  /* ---- open ------------------------------------------------------------ */
  const contextQuery = () => {
    const gallery = qs('[data-gallery-root]');
    if (!gallery) return '?from=collection';
    const now = new URL(window.location.href).searchParams;
    const keep = new URLSearchParams();
    ['category', 'view'].forEach((key) => { if (now.get(key)) keep.set(key, now.get(key)); });
    return keep.toString() ? `?${keep}` : '';
  };

  const lockPage = (on) => {
    if (on) root.style.setProperty('--viewer-gap', `${window.innerWidth - root.clientWidth}px`);
    root.classList.toggle('viewer-open', on);
    Array.from(document.body.children).forEach((node) => {
      if (node === el || node.matches('script, [data-cursor-el]')) return;
      if (on && !node.inert) { node.inert = true; node.dataset.viewerInert = ''; }
      if (!on && 'viewerInert' in node.dataset) { node.inert = false; delete node.dataset.viewerInert; }
    });
  };

  function open(id, { from = null, push = true, direct = false } = {}) {
    if (phase === 'closing') finishClose();
    const image = byId.get(id);
    if (!image || phase !== 'closed') return false;

    list = currentList(id);
    index = list.findIndex((entry) => entry.id === id);
    origin = from ?? qsa('[data-gallery] [data-viewer-open]').find((a) => a.closest('[data-gallery-item]')?.dataset.id === id) ?? null;
    homeUrl = push ? window.location.href : homeUrl || el.dataset.home;
    pageTitle = direct ? el.dataset.title + siteSuffix : document.title;
    query = contextQuery();
    phase = 'open';
    if (push) {
      pushed = true;
      window.history.pushState({ mgViewer: id, mgPushed: true }, '', imageUrl(image));
    } else {
      pushed = Boolean(window.history.state?.mgPushed);
      writeUrl(true);
    }

    lockPage(true);
    el.hidden = false;
    el.classList.remove('is-idle', 'is-immersive', 'is-closing');
    el.classList.toggle('is-single', list.length < 2);
    immersive = false;
    paintFilm();
    paintTexts(1, true);
    const thumb = thumbOf(id);
    const next = createCurrent();
    const start = direct || reduced ? null : overThumb(next, thumb);

    if (start) {
      next.el.style.transformOrigin = '0 0';
      holdThumb(thumb);
      tween(next.el, start, { x: 0, y: 0, scale: 1, opacity: 1 }, { duration: 0.75, ease: 'expo.out', onEnd: releaseThumb });
    } else {
      next.el.style.transformOrigin = '50% 50%';
      tween(next.el, { scale: 0.96, opacity: 0 }, { scale: 1, opacity: 1 }, { duration: 0.7, instant: reduced });
    }
    tween(ui.bg, { opacity: direct ? 1 : 0 }, { opacity: 1 }, { duration: 0.45, ease: 'power2.out', instant: reduced });
    window.requestAnimationFrame(() => el.classList.add('is-open'));
    root.classList.remove('viewer-boot');

    preloadAround();
    el.focus({ preventScroll: true });
    return true;
  }

  /* ---- close ----------------------------------------------------------- */
  function finishClose() {
    window.clearTimeout(closeTimer);
    [idleTimer, urlTimer, loadTimer, glideTimer].forEach((t) => window.clearTimeout(t));
    qsa('.viewer__slide', ui.stage).forEach((node) => { stop(node); node.remove(); });
    stop(ui.bg);
    releaseThumb();
    slide = null;
    zoom.detach();
    preloader.clear();
    el.hidden = true;
    ui.info.hidden = true;
    ui.status.hidden = true;
    infoOpen = false;
    immersive = false;
    buttons('info').forEach((b) => b.setAttribute('aria-expanded', 'false'));
    el.classList.remove('is-open', 'is-closing', 'is-idle', 'is-immersive', 'is-zoomed', 'is-loading', 'has-info');
    root.classList.remove('viewer-quiet');
    phase = 'closed';
    lockPage(false);
    if (origin?.isConnected) origin.focus({ preventScroll: true });
    origin = null;
  }

  function close() {
    if (phase !== 'open') return;
    window.clearTimeout(urlTimer);
    show.pause();
    closeShare();
    phase = 'closing';
    document.title = pageTitle;
    if (ownFullscreen) setFullscreen(false);
    el.classList.remove('is-open', 'has-info');
    el.classList.add('is-closing');
    qsa('.viewer__slide', ui.stage).forEach((node) => { if (node !== slide.el) { stop(node); node.remove(); } });
    ui.status.hidden = true;

    if (reduced) { finishClose(); return; }
    zoom.reset();
    const thumb = thumbOf(slide.image.id);
    const end = overThumb(slide, thumb);
    let done;
    if (end) {
      const from = look(slide.el);
      slide.el.style.transformOrigin = '0 0';
      holdThumb(thumb);
      done = tween(slide.el, from, end, { duration: 0.62, ease: 'expo.inOut' });
      tween(ui.bg, { opacity: 1 }, { opacity: 0 }, { duration: 0.5, delay: 0.1, ease: 'power2.out' });
    } else {
      const from = look(slide.el);
      if (from.scale === 1) slide.el.style.transformOrigin = '50% 50%';
      done = tween(slide.el, from, { ...from, scale: from.scale * 0.94, opacity: 0 }, { duration: 0.35, ease: 'power2.in' });
      tween(ui.bg, { opacity: 1 }, { opacity: 0 }, { duration: 0.45, ease: 'power2.out' });
    }
    done.then((finished) => { if (finished && phase === 'closing') closeTimer = window.setTimeout(finishClose, 60); });
  }

  /** Close button, Escape, click on the backdrop: go back in history when that is where the gallery is. */
  function requestClose() {
    if (phase !== 'open' || goingBack) return;
    if (pushed) {
      goingBack = true;
      window.clearTimeout(urlTimer);
      const before = window.location.href;
      window.history.back();
      window.setTimeout(() => {                            // history blocked for any reason: close anyway
        goingBack = false;
        if (phase !== 'open' || window.location.href !== before) return;
        window.history.replaceState(null, '', homeUrl);
        close();
      }, 500);
      return;
    }
    window.history.replaceState(null, '', homeUrl);
    close();
  }

  window.addEventListener('popstate', (event) => {
    goingBack = false;
    const id = event.state?.mgViewer;
    if (id && byId.has(id)) {
      pushed = Boolean(event.state.mgPushed);
      if (phase === 'open') {
        const at = list.findIndex((image) => image.id === id);
        if (at >= 0 && at !== index) go(at, at > index ? 1 : -1);
      } else {
        open(id, { push: false });
      }
    } else if (phase === 'open') {
      close();
    }
  });

  /* ---- sharing --------------------------------------------------------- */
  const toast = (message) => {
    ui.toast.textContent = message;
    ui.toast.classList.add('is-on');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => { ui.toast.classList.remove('is-on'); }, 2200);
  };
  function closeShare() {
    if (ui.share.hidden) return;
    ui.share.hidden = true;
    buttons('share').forEach((b) => b.setAttribute('aria-expanded', 'false'));
  }
  const shareUrl = () => new URL(list[index].url, window.location.href).href;       // clean link, without filter context

  async function copyLink() {
    let ok = false;
    try {
      await navigator.clipboard.writeText(shareUrl());
      ok = true;
    } catch (error) {                                       // http:// sites have no clipboard API
      const field = document.createElement('textarea');
      field.value = shareUrl();
      field.className = 'sr-only';
      field.readOnly = true;
      el.append(field);
      field.select();
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      field.remove();
      el.focus({ preventScroll: true });
    }
    closeShare();
    toast(ok ? 'Link copied' : shareUrl());
  }
  if (typeof navigator.share === 'function') buttons('native').forEach((b) => { b.hidden = false; });
  if (!canFullscreen) buttons('fullscreen').forEach((b) => { b.hidden = true; });

  /* ---- actions --------------------------------------------------------- */
  const actions = {
    'close': requestClose,
    'prev': () => step(-1),
    'next': () => step(1),
    'zoom-in': () => zoom.zoomIn(),
    'zoom-out': () => zoom.zoomOut(),
    'fit': () => zoom.reset(),
    'actual': () => zoom.actual(),
    'zoom-toggle': () => zoom.toggle(),
    'fullscreen': () => setFullscreen(!document.fullscreenElement),
    'immersive': () => setImmersive(true, { withFullscreen: true }),
    'info': () => setInfo(!infoOpen),
    'info-close': () => setInfo(false),
    'play': () => {
      if (list.length < 2) return;
      if (!show.playing && zoom.zoomed) zoom.reset();
      if (!show.playing && index === list.length - 1 && !loop) go(0, 1, 'fade');
      show.toggle();
    },
    'interval': () => {
      const seconds = show.cycle();
      paintInterval();
      savePrefs();
      ui.live.textContent = `Slideshow speed: ${seconds} seconds`;
    },
    'loop': () => { loop = !loop; paintLoop(); savePrefs(); },
    'film': () => { filmOpen = !filmOpen; paintFilm(); relayout(true); savePrefs(); },
    'share': () => {
      const on = ui.share.hidden;
      ui.share.hidden = !on;
      buttons('share').forEach((b) => b.setAttribute('aria-expanded', String(on)));
    },
    'copy': copyLink,
    'native': () => {
      navigator.share({ title: document.title, url: shareUrl() }).catch(() => {});
      closeShare();
    },
    'retry': () => { ui.status.hidden = true; slide?.load(slide.fit.w); },
  };
  const paintInterval = () => {
    ui.interval.textContent = `${show.seconds}s`;
    buttons('interval').forEach((b) => {
      b.setAttribute('aria-label', `Slideshow speed: ${show.seconds} seconds`);
      b.title = `Slideshow speed: ${show.seconds} seconds`;
    });
  };
  const paintLoop = () => buttons('loop').forEach((b) => b.setAttribute('aria-pressed', String(loop)));
  paintInterval();
  paintLoop();

  el.addEventListener('click', (event) => {
    const button = event.target.closest('[data-v]');
    const link = event.target.closest('.viewer__info-link');
    if (link && new URL(link.href).pathname === new URL(homeUrl, window.location.href).pathname) {
      event.preventDefault();                               // already on that collection page: just close
      requestClose();
      return;
    }
    if (!button) return;
    wake();
    if (button.getAttribute('aria-disabled') !== 'true') actions[button.dataset.v]?.();
    // After a mouse / touch click the keyboard shortcuts (Space!) belong to the viewer again, not to that button.
    if (event.detail > 0 && phase === 'open' && el.contains(document.activeElement)) el.focus({ preventScroll: true });
  });

  /* ---- keyboard -------------------------------------------------------- */
  const trapTab = (event) => {
    const stops = qsa('a[href], button, [tabindex="0"]', el).filter((node) => node.tabIndex >= 0 && node.offsetParent !== null && !node.closest('[hidden]'));
    if (!stops.length) { event.preventDefault(); return; }
    const first = stops[0];
    const end = stops[stops.length - 1];
    const at = document.activeElement;
    if (event.shiftKey && (at === first || at === el || !el.contains(at))) { event.preventDefault(); end.focus(); }
    else if (!event.shiftKey && (at === end || !el.contains(at))) { event.preventDefault(); first.focus(); }
  };

  document.addEventListener('keydown', (event) => {
    if (phase !== 'open') return;
    if (event.key === 'Tab') { wake(true); trapTab(event); return; }
    if (event.ctrlKey || event.metaKey || event.altKey) return;
    const onControl = document.activeElement !== el && document.activeElement?.matches?.('button, a');
    const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
    let used = true;

    if (key === 'ArrowLeft') { step(-1); wake(); }
    else if (key === 'ArrowRight') { step(1); wake(); }
    else if (key === 'Escape') {
      if (event.repeat) return;
      if (document.fullscreenElement) { setFullscreen(false); wake(true); } else requestClose();
    }
    else if (key === ' ') {
      if (onControl && !immersive) used = false;            // Space presses the focused button, as usual
      else if (!event.repeat) actions.play();
    }
    else if (key === 'f') { if (!event.repeat) actions.fullscreen(); }
    else if (key === 'i') { if (immersive) setImmersive(false); setInfo(!infoOpen); }
    else if (key === 'z') { zoom.toggle(); wake(); }
    else if (key === '+' || key === '=') { zoom.zoomIn(); wake(); }
    else if (key === '-') { zoom.zoomOut(); wake(); }
    else if (key === '0') { zoom.reset(); wake(); }
    else if (key === 'h') { if (!event.repeat) setImmersive(!immersive); }
    else { used = false; if (!['Shift', 'Control', 'Alt', 'Meta'].includes(key)) wake(true); }
    if (used) event.preventDefault();
  });

  /* ---- pointer activity ------------------------------------------------ */
  el.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch' || phase !== 'open') return;
    if (immersive || el.classList.contains('is-idle')) {
      if (!calmPoint || performance.now() < calmUntil) { calmPoint = { x: event.clientX, y: event.clientY }; return; }
      if (Math.hypot(event.clientX - calmPoint.x, event.clientY - calmPoint.y) < 14) return;
      if (event.buttons) return;                            // still dragging a zoomed picture
    }
    wake(true);
  }, { passive: true });
  el.addEventListener('pointerdown', (event) => {
    armIdle();
    if (!ui.share.hidden && !event.target.closest('.viewer__share')) closeShare();
  });

  /* ---- resize / rotation ------------------------------------------------ */
  let resizeFrame = 0;
  window.addEventListener('resize', () => {
    cancelAnimationFrame(resizeFrame);
    resizeFrame = requestAnimationFrame(() => { if (phase === 'open') { relayout(false); if (!ui.film.hidden) film.select(index, false); } });
  });

  /* ---- entry points ----------------------------------------------------- */
  // Capture phase: runs before the page-transition handler, so the curtain never rises for an image.
  document.addEventListener('click', (event) => {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element ? event.target.closest('[data-viewer-open]') : null;
    const id = link?.closest('[data-gallery-item]')?.dataset.id;
    if (!id || !byId.has(id)) return;
    event.preventDefault();
    open(id, { from: link });
  }, true);

  return {
    open,
    get isOpen() { return phase === 'open'; },
    /** Open the image of a shared link (/image/<id>). */
    openInitial() {
      return el.dataset.open ? open(el.dataset.open, { push: false, direct: true }) : false;
    },
    scrollToInitial() {
      const item = qsa('[data-gallery-item]').find((node) => node.dataset.id === el.dataset.open);
      item?.scrollIntoView({ block: 'center', behavior: 'instant' });
    },
  };
}
