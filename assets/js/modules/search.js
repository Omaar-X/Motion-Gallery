import { qs, qsa } from '../core/dom.js';

/**
 * Website search (needs no GSAP).
 *
 *  initSearch        the full-screen search panel of the header: opens with the search button, "/" or Ctrl+K, shows
 *                    results while typing (collections, subjects, photographs, pages) from one small index of the
 *                    PUBLISHED content (/search?format=index). Enter opens /search?q=… with every result.
 *  initListFilter    instant filter for lists that carry data-search (collections page).
 *  fold / termsOf    the same text folding as includes/classes/Search.php, so both sides agree on what matches.
 *
 * Results are built with DOM methods only (never innerHTML), so nothing typed or stored can inject markup.
 */

const MAX = { collection: 3, category: 4, image: 8, page: 3 };
const GROUPS = [
  ['collection', 'Collections'], ['category', 'Subjects'], ['image', 'Photographs'], ['page', 'Pages'],
];

export const fold = (s) => ` ${String(s)
  .normalize('NFD').replace(/[\u0300-\u036f]/g, '').normalize('NFC')
  .replace(/ß/g, 'ss').replace(/æ/gi, 'ae').replace(/œ/gi, 'oe').replace(/ø/gi, 'o').replace(/ł/gi, 'l').replace(/ı/g, 'i')
  .toLowerCase()
  .replace(/[\p{P}\p{S}\p{Z}\s]+/gu, ' ')
  .trim()} `;

export const termsOf = (q) => Array.from(new Set(fold(q).trim().split(' ').filter(Boolean))).slice(0, 6);

export const matchesAll = (hay, terms) => terms.every((t) => hay.includes(t));

const score = (row, terms) => {
  if (!terms.length || !matchesAll(row.h, terms)) return 0;
  const title = fold(row.t);
  let s = 1;
  terms.forEach((t) => {
    if (title.includes(` ${t}`)) s += 8; else if (title.includes(t)) s += 5; else if (row.h.includes(` ${t}`)) s += 2; else s += 1;
  });
  if (title.trim() === terms.join(' ')) s += 10;
  return s;
};

const el = (tag, cls, text) => {
  const node = document.createElement(tag);
  if (cls) node.className = cls;
  if (text != null) node.textContent = text;
  return node;
};

const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/** Title with the typed words marked (upright amber, see components.css). */
const marked = (text, terms) => {
  const wrap = el('span', 'search-hit__title');
  const usable = terms.filter((t) => t.length > 1 || terms.length === 1);
  if (!usable.length) { wrap.textContent = text; return wrap; }
  const re = new RegExp(`(${usable.map(escapeRe).join('|')})`, 'giu');
  text.split(re).forEach((part, i) => {
    if (!part) return;
    wrap.appendChild(i % 2 ? el('mark', '', part) : document.createTextNode(part));
  });
  return wrap;
};

const isTyping = (target) => target instanceof Element
  && (target.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]') !== null);

export function initSearch() {
  const panel = qs('[data-search-panel]');
  const openers = qsa('[data-search-open]');
  if (!panel || !openers.length) return;

  const root = document.documentElement;
  const input = qs('[data-search-input]', panel);
  const form = qs('[data-search-form]', panel);
  const box = qs('[data-search-results]', panel);
  const status = qs('[data-search-status]', panel);
  const closer = qs('[data-search-close]', panel);
  const action = form.getAttribute('action');

  let rows = null;          // index, loaded once
  let loading = null;
  let open = false;
  let opener = null;
  let timer = 0;

  const load = () => {
    if (rows) return Promise.resolve(rows);
    loading ??= fetch(panel.dataset.index, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
      .then((data) => {
        rows = (Array.isArray(data?.items) ? data.items : []).map((r) => ({ ...r, h: String(r.h || fold(`${r.t} ${r.s}`)) }));
        return rows;
      })
      .catch((error) => { loading = null; throw error; });
    return loading;
  };

  const allLink = (q, n) => {
    const a = el('a', 'search-panel__all');
    a.href = `${action}?q=${encodeURIComponent(q)}`;
    a.append(el('span', '', n > 0 ? `See all ${n} ${n === 1 ? 'result' : 'results'}` : 'Open the search page'));
    a.insertAdjacentHTML('beforeend', '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="butt" stroke-linejoin="miter" aria-hidden="true"><path d="M2.5 12h18.2M14.6 6.3c1.5 2.6 3.6 4.7 6.3 5.7-2.7 1-4.8 3.1-6.3 5.7"/></svg>');
    return a;
  };

  const hit = (row, terms) => {
    const a = el('a', `search-hit search-hit--${row.k}`);
    a.href = row.u;
    a.dataset.curtainTitle = row.t;
    a.setAttribute('role', 'option');
    if (row.k === 'image' || row.k === 'collection') {
      const media = el('span', 'search-hit__media');
      if (row.i) {
        const img = el('img');
        img.src = row.i;
        img.alt = '';
        img.loading = 'lazy';
        img.decoding = 'async';
        img.addEventListener('error', () => img.remove(), { once: true });
        media.appendChild(img);
      } else if (row.o) {                         // no photograph yet: the same CSS plate as on the pages
        const ph = el('span', 'ph ph--fill');
        ph.dataset.tone = row.o;
        ph.dataset.shape = row.p || 'horizon';
        ph.append(el('span', 'ph__shape'), el('span', 'ph__grain'));
        media.appendChild(ph);
      }
      a.appendChild(media);
    }
    const text = el('span', 'search-hit__text');
    text.appendChild(marked(row.t, terms));
    if (row.s) text.appendChild(el('span', 'search-hit__sub', row.s));
    a.appendChild(text);
    return a;
  };

  const render = (q) => {
    const terms = termsOf(q);
    box.replaceChildren();
    input.setAttribute('aria-expanded', 'false');

    if (!rows) return;
    let found;
    let total = 0;
    if (!terms.length) {
      // Nothing typed yet: a few doors into the work.
      found = { collection: rows.filter((r) => r.k === 'collection').slice(0, 4), category: rows.filter((r) => r.k === 'category').slice(0, 8) };
    } else {
      found = {};
      rows.forEach((row, n) => {
        const s = score(row, terms);
        if (s > 0) (found[row.k] ??= []).push([s, n, row]);
      });
      Object.keys(found).forEach((k) => {
        found[k].sort((a, b) => b[0] - a[0] || a[1] - b[1]);
        total += found[k].length;
        found[k] = found[k].map((x) => x[2]);
      });
    }

    if (terms.length && total === 0) {
      const none = el('div', 'search-panel__none');
      none.append(el('p', 'search-panel__none-title', `Nothing found for “${q.trim()}”.`), el('p', 'muted', 'Check the spelling or use fewer words.'));
      box.append(none);
      status.textContent = 'No results.';
      return;
    }

    GROUPS.forEach(([kind, label]) => {
      const list = found[kind];
      if (!list?.length) return;
      const group = el('section', `search-panel__group search-panel__group--${kind}`);
      const more = terms.length && list.length > MAX[kind] ? ` · ${list.length}` : '';
      group.append(el('h2', 'search-panel__group-title', `${terms.length ? label : (kind === 'category' ? 'Subjects' : 'Collections')}${more}`));
      const ul = el('div', 'search-panel__list');
      ul.setAttribute('role', 'listbox');
      ul.setAttribute('aria-label', label);
      list.slice(0, MAX[kind] ?? 4).forEach((row) => ul.appendChild(hit(row, terms)));
      group.appendChild(ul);
      box.appendChild(group);
    });
    if (terms.length) {
      box.appendChild(allLink(q.trim(), total));
      input.setAttribute('aria-expanded', 'true');
      status.textContent = `${total} ${total === 1 ? 'result' : 'results'}.`;
    }
  };

  const update = () => {
    const q = input.value;
    load().then(() => { if (input.value === q) render(q); }).catch(() => {
      box.replaceChildren(el('p', 'search-panel__none-title', 'Search is not available right now. Press Enter to search on the results page.'));
    });
  };

  const focusables = () => [input, ...qsa('a[href]', box), closer];

  const setOpen = (on, from = null) => {
    if (on === open) return;
    open = on;
    panel.classList.toggle('is-open', on);
    root.classList.toggle('search-open', on);
    openers.forEach((b) => b.setAttribute('aria-expanded', String(on)));
    if (on) {
      opener = from;
      panel.removeAttribute('inert');
      update();
      window.setTimeout(() => { if (open) input.focus({ preventScroll: true }); }, 60);
    } else {
      panel.setAttribute('inert', '');
      window.clearTimeout(timer);
      (opener && document.contains(opener) ? opener : openers[0])?.focus({ preventScroll: true });
    }
  };

  openers.forEach((btn) => {
    btn.setAttribute('aria-expanded', 'false');
    btn.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
      event.preventDefault();
      const here = qs('#search-page-q');          // already on the results page: use its own field
      if (here) { here.focus(); here.select(); return; }
      setOpen(true, btn);
    });
    btn.addEventListener('pointerenter', () => { load().catch(() => {}); }, { once: true });   // warm the index
  });
  closer.addEventListener('click', () => setOpen(false));
  panel.addEventListener('click', (event) => { if (event.target === panel) setOpen(false); });

  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(update, 90);
  });
  form.addEventListener('submit', (event) => {
    if (!termsOf(input.value).length) { event.preventDefault(); input.focus(); }
  });
  box.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey) window.setTimeout(() => setOpen(false), 700);
  });

  document.addEventListener('keydown', (event) => {
    if (!open) {
      const viewerOpen = root.classList.contains('viewer-open');
      if (viewerOpen || event.defaultPrevented) return;
      if ((event.key === '/' && !isTyping(event.target) && !event.ctrlKey && !event.metaKey && !event.altKey)
        || ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k')) {
        if (qs('#search-page-q')) { event.preventDefault(); qs('#search-page-q').focus(); return; }
        event.preventDefault();
        setOpen(true, document.activeElement instanceof HTMLElement ? document.activeElement : null);
      }
      return;
    }
    if (event.key === 'Escape') {
      event.preventDefault();
      if (input.value && document.activeElement === input) { input.value = ''; update(); return; }
      setOpen(false);
      return;
    }
    const ring = focusables();
    const at = ring.indexOf(document.activeElement);
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      const links = ring.slice(1, -1);
      if (!links.length) return;
      event.preventDefault();
      const i = links.indexOf(document.activeElement);
      if (event.key === 'ArrowDown') (links[i + 1] ?? links[0]).focus();
      else if (i <= 0) input.focus();
      else links[i - 1].focus();
      return;
    }
    if (event.key === 'Tab') {
      if (event.shiftKey && at <= 0) { event.preventDefault(); ring[ring.length - 1].focus(); }
      else if (!event.shiftKey && at === ring.length - 1) { event.preventDefault(); ring[0].focus(); }
    }
  });

  window.addEventListener('pageshow', (event) => { if (event.persisted && open) setOpen(false); });
}

/**
 * Instant filter of a list (collections page): every [data-filter-item] carries data-search (folded by PHP).
 * The field is a normal GET form, so it also works without JavaScript.
 */
export function initListFilter() {
  qsa('[data-list-filter]').forEach((form) => {
    const input = qs('input[type="search"]', form);
    const list = qs(form.dataset.listFilter);
    const empty = qs('[data-filter-empty]', form.parentElement);
    const count = qs('[data-filter-count]', form);
    if (!input || !list) return;
    const items = qsa('[data-filter-item]', list);
    let timer = 0;

    const apply = () => {
      const terms = termsOf(input.value);
      let shown = 0;
      items.forEach((item) => {
        const on = !terms.length || matchesAll(item.dataset.search || '', terms);
        item.hidden = !on;
        if (on) shown += 1;
      });
      if (empty) {
        empty.hidden = shown > 0;
        const word = qs('[data-filter-word]', empty);
        if (word) word.textContent = input.value.trim();
      }
      if (count) count.textContent = terms.length ? `${shown} of ${items.length}` : '';
      const url = new URL(window.location.href);
      if (terms.length) url.searchParams.set('q', input.value.trim()); else url.searchParams.delete('q');
      window.history.replaceState(window.history.state, '', url);
      window.ScrollTrigger?.refresh();
    };

    input.addEventListener('input', () => { window.clearTimeout(timer); timer = window.setTimeout(apply, 120); });
    input.addEventListener('search', apply);                       // the clear (×) button of the field
    form.addEventListener('submit', (event) => { event.preventDefault(); apply(); });
    input.addEventListener('keydown', (event) => { if (event.key === 'Escape' && input.value) { input.value = ''; apply(); } });
  });
}
