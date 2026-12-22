import { qs, qsa } from '../core/dom.js';
import { settings } from '../core/settings.js';
import { termsOf, matchesAll } from './search.js';

/**
 * Gallery behaviour.
 *
 *  initGalleryImages   photographs fade in once they are loaded; true proportions win over the reserved ones; broken files
 *                      fall back to the CSS plate
 *  initGalleryControls category filtering + search field + Grid / Editorial switching: images that stay glide to their new place,
 *                      the others leave and enter. Can be interrupted at any moment, the last choice always wins.
 *
 * Filter and view links are real links (?category=…&view=…&q=…) rendered server-side, so the page also works
 * without JavaScript; here they are upgraded to animated, URL-updating controls.
 */

const mediaOf = (item) => qs('.gallery-item__media', item);

export function initGalleryImages() {
  qsa('[data-gallery] .ph__img').forEach((img) => {
    const box = img.closest('.ph');
    const item = img.closest('[data-gallery-item]');
    const done = () => {
      const real = img.naturalWidth / img.naturalHeight;
      const reserved = box.clientWidth / box.clientHeight;
      if (item && real > 0 && reserved > 0 && Math.abs(real / reserved - 1) > 0.02) {
        item.style.setProperty('--ratio', `${img.naturalWidth}/${img.naturalHeight}`);
        box.style.setProperty('--ratio', `${img.naturalWidth}/${img.naturalHeight}`);
      }
      img.classList.remove('is-pending');
    };
    if (img.complete) {
      if (img.naturalWidth) done(); else box.classList.add('is-broken');
      return;
    }
    img.classList.add('is-pending');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', () => { img.classList.remove('is-pending'); box.classList.add('is-broken'); }, { once: true });
  });
}

/** Without GSAP nothing is hidden by CSS (html.no-anim), so there is nothing to reveal. */
export function initGalleryControls({ gsap = null, ScrollTrigger = null, reduced = false } = {}) {
  const root = qs('[data-gallery-root]');
  const grid = root ? qs('[data-gallery]', root) : null;
  if (!root || !grid) return;

  const items = qsa('[data-gallery-item]', grid);
  const chips = qsa('[data-filter]', root);
  const views = qsa('[data-view]', root).filter((el) => el !== grid);
  const countEl = qs('[data-gallery-count]', root);
  const countLabel = qs('[data-gallery-count-label]', root);
  const empty = qs('[data-gallery-empty]', root);
  const emptyText = qs('[data-gallery-empty-text]', root);
  const clear = qs('[data-gallery-clear]', root);
  const field = qs('[data-gallery-q]', root);
  const form = qs('[data-gallery-search]', root);
  const animate = Boolean(gsap) && !reduced;
  const time = settings.gallery_seconds;       // length of the filter / view change

  const state = {
    cat: chips.find((c) => c.classList.contains('is-active'))?.dataset.filter ?? 'all',
    view: grid.dataset.view || 'grid',
    q: field?.value.trim() ?? '',
  };
  let terms = termsOf(state.q);
  let run = 0;                 // increases with every change; older animations see that and stop

  const matches = (el, cat) => (cat === 'all' || el.dataset.category === cat) && matchesAll(el.dataset.search ?? '', terms);

  const paintControls = () => {
    chips.forEach((chip) => {
      const on = chip.dataset.filter === state.cat;
      chip.classList.toggle('is-active', on);
      if (on) chip.setAttribute('aria-current', 'true'); else chip.removeAttribute('aria-current');
    });
    views.forEach((btn) => {
      const on = btn.dataset.view === state.view;
      btn.classList.toggle('is-active', on);
      if (on) btn.setAttribute('aria-current', 'true'); else btn.removeAttribute('aria-current');
    });
  };

  /** Keep the address bar and the no-JS hrefs in step (shareable, "open in new tab" friendly). */
  const syncUrl = () => {
    const url = new URL(window.location.href);
    if (state.cat === 'all') url.searchParams.delete('category'); else url.searchParams.set('category', state.cat);
    if (state.view === 'grid') url.searchParams.delete('view'); else url.searchParams.set('view', state.view);
    if (terms.length) url.searchParams.set('q', state.q); else url.searchParams.delete('q');
    window.history.replaceState(window.history.state, '', url);

    const rewrite = (link, cat, view) => {
      const u = new URL(link.href, window.location.href);
      if (cat === 'all') u.searchParams.delete('category'); else u.searchParams.set('category', cat);
      if (view === 'grid') u.searchParams.delete('view'); else u.searchParams.set('view', view);
      if (terms.length) u.searchParams.set('q', state.q); else u.searchParams.delete('q');
      link.setAttribute('href', u.pathname + u.search);
    };
    chips.forEach((chip) => rewrite(chip, chip.dataset.filter, state.view));
    views.forEach((btn) => rewrite(btn, state.cat, btn.dataset.view));
  };

  /** Swap what is visible + the layout class. Returns the visible items. */
  const commit = () => {
    items.forEach((el) => { el.hidden = !matches(el, state.cat); });
    if (grid.dataset.view !== state.view) {
      grid.classList.remove('gallery--grid', 'gallery--editorial');
      grid.classList.add(`gallery--${state.view}`);
      grid.dataset.view = state.view;
      const sizes = state.view === 'editorial' ? grid.dataset.sizesEditorial : grid.dataset.sizesGrid;
      if (sizes) qsa('img[srcset]', grid).forEach((img) => { img.sizes = sizes; });        // sharper files for the larger layout
    }
    const visible = items.filter((el) => !el.hidden);
    visible.forEach((el, i) => { el.dataset.pos = String(i % 4); });
    if (countEl) countEl.textContent = String(visible.length);
    if (countLabel) countLabel.textContent = visible.length === 1 ? 'image' : 'images';
    if (empty) empty.hidden = visible.length > 0;
    if (emptyText) {
      emptyText.textContent = terms.length
        ? `No pictures match “${state.q}”${state.cat === 'all' ? '' : ' in this category'}.`
        : (empty.dataset.emptyText || 'No images in this category yet.');
    }
    if (clear) clear.hidden = !terms.length;
    return visible;
  };

  const calm = () => {
    const parts = items.concat(items.map(mediaOf).filter(Boolean));
    gsap.killTweensOf(parts);
    gsap.set(parts, { clearProps: 'opacity,transform,clipPath' });
  };
  const onScreen = (rect, air = 200) => rect.bottom > -air && rect.top < window.innerHeight + air;

  const apply = (patch) => {
    const next = { ...state, ...patch };
    const nextTerms = termsOf(next.q);
    if (next.cat === state.cat && next.view === state.view && nextTerms.join(' ') === terms.join(' ')) { state.q = next.q; return; }
    Object.assign(state, next);
    terms = nextTerms;
    paintControls();
    syncUrl();
    run += 1;
    const id = run;

    if (!animate) {
      items.forEach((el) => el.classList.add('is-in'));
      commit();
      if (ScrollTrigger) ScrollTrigger.refresh();
      return;
    }

    calm();
    grid.style.minHeight = `${grid.offsetHeight}px`;     // no page jump while the grid re-flows
    const before = new Map();
    items.forEach((el) => {
      if (el.hidden || !el.classList.contains('is-in')) return;
      const rect = mediaOf(el).getBoundingClientRect();
      if (onScreen(rect)) before.set(el, rect);
    });
    const leaving = Array.from(before.keys()).filter((el) => !matches(el, state.cat));
    let moved = false;

    const settle = () => {
      if (id !== run) return;
      grid.style.minHeight = '';
      ScrollTrigger?.refresh();
    };

    const move = () => {
      if (moved || id !== run) return;
      moved = true;
      calm();
      items.forEach((el) => el.classList.add('is-in'));
      const visible = commit();
      if (!visible.length) { settle(); return; }

      const entering = [];
      let last = null;
      visible.forEach((el) => {
        const media = mediaOf(el);
        const now = media.getBoundingClientRect();
        const was = before.get(el);
        if (!onScreen(now, 400)) return;                  // far away: simply be there
        if (!was) { entering.push(el); return; }
        // Same picture, new place: glide from the old position and size (uniform scale, never distorted).
        const scale = was.width / now.width;
        last = gsap.fromTo(el, { x: was.left - now.left, y: was.top - now.top }, { x: 0, y: 0, duration: time, ease: 'expo.inOut', clearProps: 'transform' });
        gsap.fromTo(media, { scale, transformOrigin: '0 0' }, { scale: 1, duration: time, ease: 'expo.inOut', clearProps: 'transform,transformOrigin' });
        const cap = qs('.gallery-item__cap', el);
        if (cap) gsap.fromTo(cap, { opacity: 0 }, { opacity: 1, duration: 0.4, delay: 0.5, clearProps: 'opacity' });
      });
      if (entering.length) {
        const delay = before.size > leaving.length ? 0.28 : 0;
        gsap.fromTo(entering, { opacity: 0, y: 44 }, { opacity: 1, y: 0, duration: time, delay, ease: 'expo.out', stagger: {amount:0.16}, clearProps: 'opacity,transform' });
        last = gsap.fromTo(entering.map(mediaOf), { clipPath: 'inset(0% 0% 100% 0%)' }, {
          clipPath: 'inset(0% 0% 0% 0%)', duration: time + 0.1, delay, ease: 'expo.inOut', stagger: 0.05, clearProps: 'clipPath',
        });
      }
      if (last) last.eventCallback('onComplete', settle); else settle();
      window.setTimeout(() => {                           // throttled tab: end in a clean state anyway
        if (id === run && grid.style.minHeight !== '') { calm(); settle(); }
      }, 2200 + time * 1000);
    };

    if (!leaving.length) { move(); return; }
    gsap.to(leaving, { opacity: 0, duration: 0.24, ease: 'power2.in', stagger: { amount: 0.08 }, onComplete: move });
    window.setTimeout(move, 700);
  };

  chips.forEach((chip) => chip.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    apply({ cat: chip.dataset.filter });
  }));
  views.forEach((btn) => btn.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    apply({ view: btn.dataset.view });
  }));

  if (field) {
    let timer = 0;
    const now = () => { window.clearTimeout(timer); apply({ q: field.value.trim() }); };
    field.addEventListener('input', () => { window.clearTimeout(timer); timer = window.setTimeout(now, 260); });
    field.addEventListener('search', now);                                  // the clear (×) button of the field
    field.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && field.value) { event.preventDefault(); field.value = ''; now(); }
    });
    form?.addEventListener('submit', (event) => { event.preventDefault(); now(); field.blur(); });
  }
  clear?.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    if (field) field.value = '';
    apply({ q: '' });
    field?.focus({ preventScroll: true });
  });
}
