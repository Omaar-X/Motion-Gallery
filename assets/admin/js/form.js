/* Settings pages: draws the form that the server describes (includes/classes/Forms.php) and saves it as draft or live. */
import { act, api, ApiError, ask, button, clone, openPreview, date, dig, fail, field, fill, h, icon, iconButton, keep, pic, put, say, select, site, src, state, tag, thumbOf, toast, toggle, uid } from './lib.js';
import { sortable } from './sort.js';
import { nameOf, pickCollections, pickImages, pickMedia } from './picker.js';
import { openUpload } from './upload.js';

import { actions } from './actions.js';
const WIDE = new Set(['area', 'lines', 'paras', 'words', 'list', 'picks', 'order', 'channels', 'image']);

export function mountForm(root, start, { onchange = () => {}, before = null, after = null } = {}) {
  let form = start;
  let values = clone(form.values);
  let stored = JSON.stringify(values);
  const openSheets = form.schema.map((s, n) => n === 0 || !s.closed);
  const openRows = {};
  const lists = {};
  const dirty = () => JSON.stringify(values) !== stored;
  keep(dirty);

  const body = h('div.form');
  const status = h('span.savebar__state', { role: 'status' });
  const bar = h('div.savebar');
  const links = h('datalist', { id: 'mg-links' }, [['/', 'Homepage'], ['/gallery', 'Gallery'], ['/collections', 'Collections'], ['/about', 'About'], ['/contact', 'Contact'], ...state.collections.map((c) => [`/collections/${c.slug}`, c.title])].map(([v, l]) => h('option', { value: v }, l)));
  fill(root, before, h('div.form', body, bar), after, links);

  const discard = button('Discard draft', '', async () => {
    if (await ask({ title: 'Discard the saved draft?', text: 'The form goes back to what visitors see now.', ok: 'Discard draft', danger: true })) act(discard, async () => take(await api('form.discard', { page: form.page })), 'Draft discarded.');
  }, 'ghost');
  const undo = button('Cancel', '', () => { values = JSON.parse(stored); draw(); changed(); }, 'ghost');
  const look = button('Preview', 'eye', preview, 'ghost');
  const draft = button('Save draft', '', () => save(false, draft));
  const live = button('Publish changes', '', () => save(true, live), 'primary');
  bar.append(status, discard, undo, look, draft, live);

  function changed() {
    const d = dirty();
    bar.classList.toggle('is-dirty', d);
    status.textContent = d ? 'Unsaved changes' : form.draft ? `Draft saved ${date(form.draft)}. Not public yet.` : 'Everything is published.';
    undo.hidden = !d;
    discard.hidden = d || !form.draft;
    draft.disabled = !d;
    live.disabled = !d && !form.draft;
    onchange(values);
  }

  function take(answer, keepValues = false) {
    form = answer;
    stored = JSON.stringify(form.values);
    if (!keepValues) values = clone(form.values);
    draw();
    changed();
    return answer;
  }

  async function save(publish, btn, quiet = false) {
    clearErrors();
    const sent = JSON.stringify(values);
    btn.disabled = true;
    try {
      const answer = await api('form.save', { page: form.page, values: JSON.parse(sent), rev: form.rev, publish });
      take(answer, JSON.stringify(values) !== sent);           // typed on while saving: keep it
      if (!quiet) toast(publish ? 'Published. The website shows the changes now.' : 'Draft saved. Only you can see it, with Preview.');
      return true;
    } catch (e) {
      if (e instanceof ApiError && Object.keys(e.fields).length) showErrors(e.fields);
      fail(e);
      return false;
    } finally { btn.disabled = false; bar.classList.contains('is-dirty') || changed(); }
  }

  async function preview() {
    const win = window.open('', '_blank');                       // opened now, otherwise the browser blocks it
    if (!dirty() || await save(false, look, true)) {
      openPreview(win, form.view);
    } else win?.close();
  }

  /* -------------------------------------------------------------- errors */

  function clearErrors() {
    for (const el of root.querySelectorAll('.field__error')) el.remove();
    for (const el of root.querySelectorAll('.field--bad')) el.classList.remove('field--bad');
  }
  function showErrors(fields) {
    let first = null;
    for (const at of Object.keys(fields)) {                      // open the list entries first: drawing them again would remove messages
      for (const key of Object.keys(lists)) {
        const m = at.startsWith(`${key}.`) && at.slice(key.length + 1).match(/^(\d+)\./);
        if (m) { openRows[key][+m[1]] = true; lists[key](); }
      }
    }
    for (const [at, why] of Object.entries(fields)) {
      const el = [...root.querySelectorAll('[data-at]')].find((x) => x.dataset.at === at);
      if (!el) continue;
      el.classList.add('field--bad');
      el.append(h('small.field__error', why));
      const sheet = el.closest('details.sheet');
      if (sheet) sheet.open = true;
      first ||= el;
    }
    first?.scrollIntoView({ block: 'center' });
    first?.querySelector('input,textarea,select,button')?.focus({ preventScroll: true });
  }

  /* ------------------------------------------------------------- drawing */

  function draw() {
    const y = scrollY;
    for (const key of Object.keys(lists)) delete lists[key];
    fill(body, form.schema.map((section, n) => {
      const sheet = h('details.sheet', { open: openSheets[n], ontoggle: () => { openSheets[n] = sheet.open; } },
        h('summary', section.title, icon('chevron')),
        h('div.sheet__body', section.help && h('p.sheet__help', section.help), h('div.grid2', section.fields.map((f) => row(f, f.key, () => values[f.key], (v) => { values[f.key] = v; },
          f.focus && { get: () => values[f.focus], set: (v) => { values[f.focus] = v; } })))));
      return sheet;
    }));
    scrollTo(0, y);
  }

  function row(f, at, get, set, focus) {
    const change = (v) => { set(v); changed(); };
    const full = !f.half || WIDE.has(f.type) && f.type !== 'image';
    let el;
    if (f.type === 'toggle') {
      el = h('div.field', toggle(f.label, !!get(), change), f.help && h('small.field__help', f.help));
    } else {
      el = field(f.label, control(f, at, get, change, focus), { help: f.help, extra: sample(f, at, get) });
    }
    if (full) el.classList.add('is-full');
    el.dataset.at = at;
    return el;
  }

  function sample(f, at, get) {
    const value = form.samples?.[at];
    if (!value || value !== get()) return null;
    const btn = h('button.linkish.small', { onclick: async () => {
      if (!await ask({ title: 'Is this really yours?', text: `“${value}” was delivered as an example. If you confirm it, it is shown on the live website.`, ok: 'Yes, it is correct' })) return;
      const answer = await act(btn, () => api('form.sample', { page: form.page, key: at.split(':')[1] }), 'Saved as your real contact detail.');
      if (answer) { form.samples = answer.samples; form.rev = answer.rev; draw(); }
    } }, 'It is correct, use it');
    return [tag('Sample', 'amber'), btn];
  }

  function control(f, at, get, change, focus) {
    const text = (type, more = {}) => { const el = h('input.input', { type, value: get() ?? '', placeholder: f.placeholder, maxlength: f.max, oninput: () => change(el.value), ...more }); return el; };
    const area = (value, parse, rows, more = {}) => { const el = h('textarea.input', { value, rows, placeholder: f.placeholder, oninput: () => change(parse(el.value)), ...more }); return el; };
    switch (f.type) {
      case 'text': return text('text');
      case 'email': return text('email', { autocomplete: 'off' });
      case 'date': return text('date');
      case 'phone': return text('tel', { autocomplete: 'off' });
      case 'url': return text('url', { placeholder: f.placeholder || 'https://' });
      case 'profile': return text('text', { placeholder: 'https:// … or @name', autocapitalize: 'none' });
      case 'link': return text('text', { list: 'mg-links', placeholder: '/gallery or https://', autocapitalize: 'none', autocomplete: 'off' });
      case 'area': return area(get() ?? '', (v) => v, Math.min(9, Math.max(3, Math.ceil(String(get() ?? '').length / 80) + 1)), { maxlength: f.max });
      case 'lines': return area((get() || []).join('\n'), (v) => v.split('\n').map((s) => s.trim()).filter(Boolean), f.rows);
      case 'paras': return area((get() || []).join('\n\n'), (v) => v.split(/\n\s*\n/).map((s) => s.replace(/\s*\n\s*/g, ' ').trim()).filter(Boolean), 8);
      case 'words': return area((get() || []).join(', '), (v) => v.split(/[,\n]/).map((s) => s.trim()).filter(Boolean), 3);
      case 'number': { const el = h('input.input', { type: 'number', min: f.min, max: f.max, step: f.step, value: get() ?? '', oninput: () => change(el.value === '' ? '' : +el.value) }); return el; }
      case 'range': {
        const unit = f.unit || '';
        const out = h('output', `${get()} ${unit}`);
        const el = h('input', { type: 'range', min: f.min, max: f.max, step: f.step, oninput: () => { out.textContent = `${el.value} ${unit}`; change(+el.value); } });
        el.value = get();
        return h('div.range', el, out);
      }
      case 'select': return select(f.options, String(get()), change);
      case 'color': return colour(get, change);
      case 'image': return image(f, get, change, focus);
      case 'order': return order(f, get, change);
      case 'channels': return h('div.grid2', Object.entries(f.options).map(([k, l]) => toggle(l, !get().includes(k), (on) => change(on ? get().filter((x) => x !== k) : [...get(), k]))));
      case 'picks': return picks(f, get, change);
      case 'list': return list(f, at, get, change);
      default: return h('span', '');
    }
  }

  function colour(get, change) {
    const well = h('input', { type: 'color', value: get(), 'aria-label': 'Choose a colour', oninput: () => { hex.value = well.value; change(well.value); } });
    const hex = h('input.input', { value: get(), maxlength: 7, spellcheck: 'false', oninput: () => { const v = hex.value.trim(); if (/^#[0-9a-f]{6}$/i.test(v)) well.value = v; change(v); } });
    return Object.assign(h('div.swatch', well, hex));
  }

  function image(f, get, change, focus) {
    const el = h('div.image-field');
    const draw = () => {
      const path = get();
      const box = h('div.image-field__box', { class: [path && 'has-image', f.logo && 'image-field__box--logo', path && focus && 'can-focus'].filter(Boolean).join(' ') });
      if (path) {
        const img = h('img', { src: src(thumbOf(path) === path ? path : path.replace(/-large\./, '-medium.')), alt: '', onerror: () => { if (!img.src.includes('-large') && /-large\./.test(path)) img.src = src(path); else fill(box, 'This picture is missing'); } });
        box.append(img);
        if (focus) {
          const dot = h('span.focus-dot');
          const set = (x, y) => { const v = `${Math.round(x)}% ${Math.round(y)}%`; focus.set(v); changed(); mark(); };
          const rect = () => {                                   // the picture inside the box (object-fit: contain)
            const [w, hh] = [box.clientWidth, box.clientHeight];
            const k = Math.min(w / img.naturalWidth, hh / img.naturalHeight);
            return { x: (w - img.naturalWidth * k) / 2, y: (hh - img.naturalHeight * k) / 2, w: img.naturalWidth * k, h: img.naturalHeight * k };
          };
          const mark = () => { if (!img.naturalWidth) return; const r = rect(); const [x, y] = (focus.get() || '50% 50%').match(/\d+/g).map(Number); dot.style.left = `${r.x + r.w * x / 100}px`; dot.style.top = `${r.y + r.h * y / 100}px`; };
          img.addEventListener('load', mark);
          new ResizeObserver(mark).observe(box);
          Object.assign(box, { tabIndex: 0 });
          box.setAttribute('role', 'button');
          box.setAttribute('aria-label', 'Focal point: click the part that must stay visible, or use the arrow keys');
          box.addEventListener('click', (e) => { const r = rect(); const b = box.getBoundingClientRect(); const lim = (v) => Math.max(0, Math.min(100, v)); set(lim((e.clientX - b.left - r.x) / r.w * 100), lim((e.clientY - b.top - r.y) / r.h * 100)); });
          box.addEventListener('keydown', (e) => { const m = { ArrowLeft: [-2, 0], ArrowRight: [2, 0], ArrowUp: [0, -2], ArrowDown: [0, 2] }[e.key]; if (!m) return; e.preventDefault(); const [x, y] = (focus.get() || '50% 50%').match(/\d+/g).map(Number); set(Math.max(0, Math.min(100, x + m[0])), Math.max(0, Math.min(100, y + m[1]))); });
          box.append(dot);
        }
      } else box.append('No picture');
      fill(el, box, h('div.row',
        button(path ? 'Change' : 'Choose', 'images', async () => { const a = await pickMedia({ title: f.label }); if (a) use(a[0]); }, 'small'),
        button('Upload', 'upload', () => openUpload({ target: 'library', done: use }), 'small'),
        path && button('Remove', '', () => { change(''); draw(); }, 'small ghost')),
      path && focus && h('small.field__help', 'Click the part of the picture that must stay visible on every screen.'));
    };
    const use = (asset) => { if (!asset) return; focus?.set('50% 50%'); change(asset.path); if (!state.library.some((a) => a.id === asset.id)) state.library.unshift({ ...asset, usage: [] }); draw(); };
    draw();
    return el;
  }

  function order(f, get, change) {
    const el = h('div.items');
    const draw = () => fill(el, get().map((s) => Object.assign(h('div.item', { class: s.visible ? '' : 'is-off' }, h('div.item__head', grip(f.options[s.key]), h('span.item__name', h('span', f.options[s.key])),
      toggleSmall(`Show ${f.options[s.key]}`, s.visible, (on) => { s.visible = on; change(get()); draw(); }))), { mg: s })));
    sortable(el, '.item', (els) => change(els.map((x) => x.mg)));
    draw();
    return el;
  }

  function picks(f, get, change) {
    const el = h('div.stack');
    const isColl = f.from === 'collections';
    const info = (key) => (isColl ? state.collections.find((c) => c.slug === key) : state.images.find((i) => i.id === key));
    const draw = () => {
      const chips = h('div.chips');
      for (const key of get()) {
        const x = info(key);
        if (!x) continue;
        const name = isColl ? x.title : nameOf(x);
        chips.append(Object.assign(h('div.chip', pic(isColl ? x.cover : x.thumb, { tone: x.tone }), h('span.chip__name', name), grip(name), iconButtonX(`Remove ${name}`, () => { change(get().filter((k) => k !== key)); draw(); })), { mg: key }));
      }
      sortable(chips, '.chip', (els) => change(els.map((c) => c.mg)));
      fill(el, get().length > 0 && chips, h('div.row', button(get().length ? 'Add or remove' : 'Choose', isColl ? 'layers' : 'images', async () => {
        const now = get();
        const keys = await (isColl ? pickCollections : pickImages)({ chosen: now });
        if (keys) { change([...now.filter((k) => keys.includes(k)), ...keys.filter((k) => !now.includes(k))]); draw(); }
      }, 'small'), !get().length && h('span.small.muted', 'Nothing chosen')));
    };
    draw();
    return el;
  }
  const iconButtonX = (label, fn) => { const b = iconButton(label, 'x', fn); b.classList.add('chip__x'); return b; };

  function list(f, at, get, change) {
    const el = h('div');
    const open = openRows[at] ||= get().map(() => false);
    const draw = () => {
      const rows = h('div.items');
      get().forEach((r, n) => {
        const name = h('span', dig(r, f.name) || `${f.item} ${n + 1}`);
        const id = uid('item');
        const pane = h('div.item__body', { id, hidden: !open[n] });
        const build = () => { if (!pane.childElementCount) pane.append(h('div.grid2', f.fields.map((s) => row(s, `${at}.${n}.${s.key}`, () => dig(r, s.key) ?? s.default ?? '', (v) => {
          put(r, s.key, v);
          if (s.key === f.name) name.textContent = v || `${f.item} ${n + 1}`;
          if (s.key === 'visible') item.classList.toggle('is-off', !v);
          if (s.key === 'demo' || s.key === f.thumb) head();
        }, s.focus && { get: () => dig(r, s.focus), set: (v) => put(r, s.focus, v) })))); };
        const title = h('button.item__name', { 'aria-expanded': String(!!open[n]), 'aria-controls': id, onclick: () => { open[n] = !open[n]; build(); pane.hidden = !open[n]; title.setAttribute('aria-expanded', String(open[n])); } });
        const head = () => fill(title, f.thumb && pic(thumbOf(dig(r, f.thumb)) || '', { tone: r.tone || r.image?.tone }), name, r.demo && tag('Sample', 'amber'), icon('chevron'));
        head();
        if (open[n]) build();
        const item = h('div.item', { class: r.visible === false ? 'is-off' : '' }, h('div.item__head', grip(name.textContent), title, iconButton(`Remove ${f.item.toLowerCase()}`, 'trash', async () => {
          if (!await ask({ title: `Remove this ${f.item.toLowerCase()}?`, text: `“${name.textContent}” disappears from the website when you publish.`, ok: 'Remove', danger: true })) return;
          get().splice(n, 1); open.splice(n, 1); change(get()); draw();
        }, 'danger')), pane);
        if (at === 'hero:slides') {
          const apply = async (patch) => {
            if ((dirty() || form.draft) && !await ask({title:'Publish homepage changes?',text:'This includes all current homepage edits and the saved draft.',ok:'Publish'})) return;
            Object.assign(r,patch);
            change(get());
            if (!await save(true,live)) draw();
          };
          const shown = r.visible !== false;
          const tools = actions(shown,r.featured,
            () => apply({visible:!shown}), () => title.click(),
            async () => {const a = await pickMedia({title:'Replace slide'}); if(a?.length) apply({image:a[0].path});},
            () => apply({featured:!r.featured}), () => item.querySelector('.item__head .icon-button--danger').click(),
            () => r.image ? window.open(src(r.image),'_blank','noopener') : window.open(site(''),'_blank','noopener'));
          item.querySelector('.item__head .icon-button--danger').hidden = true;
          pane.before(h('div.slide-actions',form.draft || dirty() ? tag('Draft','amber') : shown ? tag('Published','green') : tag('Unpublished','grey'),
            r.featured && tag('Featured','gold'),tools));
        }
        item.mg = n;
        rows.append(item);
      });
      sortable(rows, '.item', (els) => {
        const from = els.map((x) => x.mg);
        const focused = els.findIndex((x) => x.contains(document.activeElement));
        const sorted = from.map((n) => get()[n]);
        open.splice(0, open.length, ...from.map((n) => open[n]));
        change(sorted);
        draw();
        el.querySelectorAll('.item > .item__head > .grip')[focused]?.focus();
      });
      fill(el, get().length > 0 && rows, get().length < f.max ? button(`Add ${f.item.toLowerCase()}`, 'plus', () => {
        const fresh = {};
        for (const s of f.fields) put(fresh, s.key, s.default ?? (s.type === 'number' ? s.min : ''));
        get().push(fresh); open.push(true); change(get()); draw();
        const last = [...el.querySelectorAll('.item__body')].pop();
        last?.querySelector('input,textarea,button')?.focus();
        say(`${f.item} added`);
      }, 'small') : h('p.small.muted', `The maximum of ${f.max} is reached.`));
    };
    lists[at] = draw;
    draw();
    return el;
  }

  draw();
  changed();
  return { take, get values() { return values; }, set(key, v) { values[key] = v; draw(); changed(); } };
}

export const grip = (name) => { const b = iconButton(`Move ${name}. Drag, or use the arrow keys.`, 'grip'); b.classList.add('grip'); b.title = 'Drag to move'; return b; };
function toggleSmall(label, on, fn) { const t = toggle('', on, fn); t.input.setAttribute('aria-label', label); return t; }
