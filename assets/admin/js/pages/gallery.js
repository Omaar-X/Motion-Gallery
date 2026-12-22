/* Gallery Manager: the images of the public gallery with their texts, order and visibility. */
import { act, api, ApiError, ask, button, clone, openPreview, debounce, dialog, empty, fail, field, fill, h, icon, iconButton, keep, many, pic, say, select, site, src, state, tag, toast, toggle, update } from '../lib.js';
import { sortable } from '../sort.js';
import { grip } from '../form.js';
import { nameOf, pickMedia } from '../picker.js';
import { openUpload } from '../upload.js';
import { replace } from './media.js';

import { actions, change } from '../actions.js';
const query = new URLSearchParams(location.search);
const view = { find: '', collection: '', category: '', status: query.get('status') || '', list: localStorage.getItem('mg-gallery-view') === 'list' };
const picked = new Set();

export default function gallery(root) {
  root.classList.add('stack');
  const grid = h('div');
  const bulk = h('div');
  const count = h('p.small.muted', { role: 'status' });
  const filters = h('div.tools');
  const search = h('input.input', { type: 'search', placeholder: 'Search title, artist, place …', 'aria-label': 'Search', oninput: () => { view.find = search.value.trim().toLowerCase(); draw(); } });
  const mode = [['Grid view', 'grid', false], ['List view', 'list', true]].map(([l, i, on]) => { const b = iconButton(l, i, () => { view.list = on; localStorage.setItem('mg-gallery-view', on ? 'list' : 'grid'); draw(); }); b.mg = on; return b; });
  fill(root, h('div.row.row--end', h('a.btn.btn--ghost', { href: site('admin/gallery-page') }, icon('text'), 'Page texts'), button('Categories', 'tag', categories, 'ghost'),
    button('Add from library', 'images', fromLibrary), button('Upload images', 'upload', () => openUpload(), 'primary')), filters, bulk, count, grid);

  const collections = () => Object.fromEntries(state.collections.map((c) => [c.slug, c.title]));
  const cats = () => Object.fromEntries(state.categories.map((c) => [c.slug, c.label]));
  const live = (i) => i.published && !i.held;
  const shown = () => state.images.filter((i) => (!view.find || [nameOf(i), i.artist, i.location, i.description, i.year].join(' ').toLowerCase().includes(view.find))
    && (!view.collection || (view.collection === '-' ? !i.collection : i.collection === view.collection)) && (!view.category || i.category === view.category)
    && (!view.status || { published: live(i), draft: !i.published && !i.unpublished, unpublished: i.unpublished, private: !live(i) && !!i.thumb, photos: live(i) && !!i.thumb, featured: i.featured, empty: !i.thumb }[view.status]));

  function drawFilters() {
    const pick = (key, options, label) => select(options, view[key], (v) => { view[key] = v; draw(); }, { class: 'input--slim', 'aria-label': label });
    fill(filters, h('div.tools__search', icon('search'), search), pick('collection', { '': 'All collections', '-': 'Without collection', ...collections() }, 'Collection'), pick('category', { '': 'All categories', ...cats() }, 'Category'),
      pick('status', { '': 'Any status', published: 'Published', draft: 'Draft', unpublished: 'Unpublished', private: 'Private photos', photos: 'Published photos', featured: 'Featured', empty: 'Without a photograph' }, 'Status'), h('div.row', mode));
  }

  const badges = (i) => [i.published ? i.held ? tag('Collection hidden', 'amber') : tag('Published', 'green') : i.unpublished ? tag('Unpublished','grey') : tag('Draft', 'amber'), i.featured && tag('Featured','gold'), !i.thumb && tag('Placeholder')];

  function draw() {
    const list = shown();
    const visibleIds = new Set(list.map(i => i.id));
    for (const id of picked) if (!visibleIds.has(id)) picked.delete(id);
    for (const b of mode) b.setAttribute('aria-pressed', String(b.mg === view.list));
    count.textContent = state.images.length ? `${many(list.length, 'image')}${list.length !== state.images.length ? ` of ${state.images.length}` : ''}. Drag the handle (top right of each picture) or use its arrow keys to change the order${list.length !== state.images.length ? ' among these images' : ''}.` : '';
    if (!list.length) { fill(grid, h('div.card', state.images.length ? empty('search', 'Nothing found', 'Change the search or the filters.') : empty('frame', 'The gallery is empty', 'Upload photographs to fill it.', button('Upload images', 'upload', () => openUpload(), 'primary')))); drawBulk(list); return; }
    const box = (i) => h('input.check', { type: 'checkbox', checked: picked.has(i.id), 'aria-label': `Select ${nameOf(i)}`, onchange: (e) => { if (e.target.checked) picked.add(i.id); else picked.delete(i.id); e.target.closest('.tile,.line').classList.toggle('is-picked', e.target.checked); drawBulk(list); } });
    const box2 = view.list ? h('div.rows') : h('div.tiles');
    for (const i of list) {
      const g = grip(nameOf(i));
      if (!view.list) g.classList.add('tile__grip');
      const el = view.list
        ? h('div.line', g, box(i), pic(i.thumb, { tone: i.tone }), h('button.line__open', { onclick: () => edit(i.id) }, h('span.tile__name', nameOf(i)), h('span.tile__meta', [i.artist, collections()[i.collection], i.year].filter(Boolean).join(' · ') || 'No details yet')), h('div.line__side', badges(i)))
        : h('div.tile', h('label.tile__check', box(i)), g, h('button.tile__open', { onclick: () => edit(i.id) }, pic(i.thumb, { tone: i.tone, note: 'No photograph yet' }), h('span.tile__text', h('span.tile__name', nameOf(i)), h('span.tile__meta', badges(i)))));
      if (picked.has(i.id)) el.classList.add('is-picked');
      const asset = state.library.find(a => a.id === i.media);
      const run = action => change('gallery.bulk', {ids:[i.id], action}, 'Gallery updated.');
      el.append(actions(i.published, i.featured, () => run(i.published ? 'unpublish' : 'publish'),
        () => edit(i.id), () => asset ? replace(asset) : edit(i.id),
        () => run(i.featured ? 'unfeature' : 'feature'), async () => {
          if (await ask({title:'Delete gallery entry?', text:'The photograph stays in the library. Entry text and its link will be removed.',danger:true,ok:'Delete'})) run('remove');
        }, () => live(i) ? window.open(site('image/'+i.id),'_blank','noopener') : i.full ? window.open(src(i.full),'_blank','noopener') : edit(i.id)));
      el.mg = i.id;
      box2.append(el);
    }
    sortable(box2, view.list ? '.line' : '.tile', (els) => arrange(els.map((x) => x.mg)));
    fill(grid, box2);
    drawBulk(list);
  }

  const arrange = saveOrder();

  function drawBulk(list) {
    const run = async (action, value, done) => { const a = await act(null, () => api('gallery.bulk', { ids: [...picked], action, value })); if (a) { update(a); toast(done); } };
    const assign = (label, options, action) => { const el = select({ '': label, ...options }, '', (v) => { if (v) run(action, v === '-' ? '' : v, 'Done'); }, { class: 'input--slim', 'aria-label': label }); return el; };
    fill(bulk, !picked.size && list.length > 0 && button('Select all', '', () => { list.forEach(i => picked.add(i.id)); draw(); }, 'small'), picked.size > 0 && h('div.bulk', h('strong', `${picked.size} selected`),
      picked.size < list.length && button('Select all', '', () => { list.forEach((i) => picked.add(i.id)); draw(); }, 'small'), button('Clear', '', () => { picked.clear(); draw(); }, 'small'),
      button('Publish', 'eye', () => run('publish', '', 'Published'), 'small primary'), button('Unpublish','eye-off',()=>run('unpublish','','Unpublished'),'small'), button('Set to draft', 'eye-off', () => run('draft', '', 'Set to draft'), 'small'), button('Feature', 'star', () => run([...picked].every((id) => state.images.find((i) => i.id === id)?.featured) ? 'unfeature' : 'feature', '', 'Done'), 'small'),
      assign('Move to collection …', { ...collections(), '-': 'No collection' }, 'collection'), assign('Set category …', { ...cats(), '-': 'No category' }, 'category'),
      button('Remove', 'trash', async () => {
        if (await ask({ title: `Remove ${many(picked.size, 'image')} from the gallery?`, text: 'The titles and texts of these entries are deleted and their links stop working. The photographs stay in the Media Library.', ok: 'Remove', danger: true, word: picked.size > 10 ? 'REMOVE' : '' })) run('remove', '', 'Removed');
      }, 'small danger')));
  }

  async function fromLibrary() {
    const list = await pickMedia({ multiple: true, title: 'Add images from the library', ok: 'Add as drafts' });
    if (!list?.length) return;
    const a = await act(null, () => api('gallery.add', { media: list.map((x) => x.id), collection: view.collection === '-' ? '' : view.collection, category: view.category }), `${many(list.length, 'image')} added as draft.`);
    if (a) update(a);
  }

  document.addEventListener('mg:data', () => { drawFilters(); draw(); });
  drawFilters();
  draw();
  if (query.get('edit')) edit(query.get('edit'), query.get('part'));
}

/** Order changes are sent a moment after the last move. */
export function saveOrder() {
  let ids = null;
  keep(() => ids !== null);
  const send = debounce(async () => {
    const now = ids;
    try { const a = await api('gallery.order', { ids: now }); if (ids === now) { ids = null; state.images = a.images; state.collections = a.collections; say('Order saved'); } } catch (e) { ids = null; fail(e); update(await api('gallery.list')); }
  }, 700);
  return (list) => { ids = list; send(); };
}

/* --------------------------------------------------------------- editor */

const SEO = [['title', 'Meta title', 90], ['description', 'Meta description', 300], ['og_title', 'Title when shared', 120], ['og_description', 'Text when shared', 300]];

/** SEO fields shared by the image and the collection editor. */
export function seoFields(seo, changed, open) {
  const image = h('div.image-field');
  const drawImage = () => fill(image, seo.image && h('div.image-field__box.has-image', h('img', { src: src(seo.image), alt: '' })), h('div.row', button(seo.image ? 'Change' : 'Choose', 'images', async () => { const a = await pickMedia({ title: 'Picture when shared' }); if (a) { seo.image = a[0].path; changed(); drawImage(); } }, 'small'), seo.image && button('Remove', '', () => { seo.image = ''; changed(); drawImage(); }, 'small ghost')));
  drawImage();
  return h('details.sheet', { open }, h('summary', 'Search and sharing (SEO)', icon('chevron')), h('div.sheet__body', h('p.sheet__help', 'Optional. Empty fields are filled from the title and the description.'), h('div.stack', SEO.map(([k, l, max]) => {
    const el = h(max > 150 ? 'textarea.input' : 'input.input', { value: seo[k] || '', maxlength: max, oninput: () => { seo[k] = el.value; changed(); } });
    return field(l, el);
  }), field('Picture when shared', image))));
}

export function edit(id, part) {
  let i = state.images.find((x) => x.id === id);
  if (!i) return;
  const FIELDS = ['title', 'artist', 'description', 'year', 'location', 'dimensions', 'copyright', 'alt', 'collection', 'category', 'featured', 'published', 'order'];
  let v = {};
  let first = '';
  const load = () => { v = { ...Object.fromEntries(FIELDS.map((k) => [k, i[k]])), seo: { ...clone(i.seo) } }; first = JSON.stringify(v); };
  load();
  const dirty = () => JSON.stringify(v) !== first;
  const release = keep(dirty);
  const head = h('div.pane-head');
  const body = h('div.pane-body');
  const foot = h('div.pane-foot');
  const text = (k, label, { multi, half, help, ...more } = {}) => { const el = h(multi ? 'textarea.input' : 'input.input', { value: v[k], oninput: () => { v[k] = el.value; state2(); }, ...more }); return Object.assign(field(label, el, { full: !half, help }), { mg: k }); };
  const save = button('Save', '', store, 'primary');
  const state2 = () => { save.disabled = !dirty(); };

  function draw() {
    const list = state.images;
    const n = list.findIndex((x) => x.id === id);
    const go = (step) => async () => { if (list[n + step] && await leave()) { d.close(undefined, true); edit(list[n + step].id); } };
    const prev = iconButton('Previous image', 'chevron', go(-1)); prev.style.rotate = '90deg'; prev.disabled = n <= 0;
    const next = iconButton('Next image', 'chevron', go(1)); next.style.rotate = '-90deg'; next.disabled = n >= list.length - 1;
    const asset = state.library.find((a) => a.id === i.media);
    fill(head, h('h2', nameOf(i)), prev, next, iconButton('Close', 'x', () => d.close()));
    fill(body, h('div.stack',
      h('div.big', i.full ? h('img', { src: src(i.full), alt: '' }) : pic('', { tone: i.tone, note: 'No photograph yet: the website shows a drawn placeholder' })),
      h('div.row', asset ? button('Replace picture', 'swap', () => replace(asset), 'small') : button(i.thumb ? 'Upload a new picture' : 'Upload the photograph', 'upload', () => openUpload({ target: 'library', done: (a) => attach(a.id) }), i.thumb ? 'small' : 'small primary'),
        button('Choose from library', 'images', async () => { const a = await pickMedia({ title: 'Choose the picture of this entry' }); if (a) attach(a[0].id); }, 'small'), i.width > 0 && h('span.small.muted', `${i.width} × ${i.height} px`)),
      i.held && i.published && h('p.notice.notice--amber', 'Not public: its collection is not published.'),
      h('div.grid2', toggle('Published', v.published, (x) => { v.published = x; state2(); }), toggle('Featured', v.featured, (x) => { v.featured = x; state2(); }),
        text('title', 'Title', { maxlength: 160 }), text('artist', 'Artist', { maxlength: 120, half: true }), text('year', 'Year', { maxlength: 30, half: true }), text('description', 'Description', { multi: true, maxlength: 2000 }),
        field('Collection', select({ '': 'No collection', ...Object.fromEntries(state.collections.map((c) => [c.slug, c.title])) }, v.collection, (x) => { v.collection = x; state2(); })),
        field('Category', select({ '': 'No category', ...Object.fromEntries(state.categories.map((c) => [c.slug, c.label])) }, v.category, (x) => { v.category = x; state2(); })),
        text('location', 'Location', { maxlength: 160, half: true }), text('dimensions', 'Dimensions of the work', { maxlength: 100, half: true, placeholder: 'e.g. 60 × 90 cm' }), text('copyright', 'Copyright', { maxlength: 200, half: true }),
        text('order', 'Position in the gallery', { type: 'number', min: 1, max: state.images.length, half: true }), text('alt', 'Alternative text', { maxlength: 300, help: 'Describe the picture for people who cannot see it, and for search engines.' })),
      seoFields(v.seo, state2, part === 'seo')));
    const see = button('Preview', 'eye', async () => { const win = window.open('', '_blank'); if (!dirty() || await store(true)) { openPreview(win, `/image/${id}`); } else win?.close(); }, 'ghost');
    see.title = 'Shows the image on the website, also while it is a draft';
    fill(foot, button('Remove', 'trash', drop, 'danger'), h('span.grow'), see, save);
    state2();
    if (part === 'seo') { body.querySelector('details').scrollIntoView(); part = null; }
  }

  async function store(quiet) {
    save.disabled = true;
    try {
      const changed = Object.fromEntries(Object.entries(v).filter(([k, x]) => JSON.stringify(x) !== JSON.stringify(JSON.parse(first)[k])));
      const answer = await api('gallery.save', { id, values: changed, rev: i.rev });
      i = answer.item; load(); update(answer); draw();
      if (quiet !== true) toast('Saved.');
      return true;
    } catch (e) {
      if (e instanceof ApiError) for (const [k, why] of Object.entries(e.fields)) [...body.querySelectorAll('.field')].find((el) => el.mg === k)?.append(h('small.field__error', why));
      fail(e); state2();
      return false;
    }
  }
  async function attach(media) {
    const answer = await act(null, () => api('gallery.save', { id, values: { media }, rev: i.rev }), 'Picture set.');
    if (!answer) return;
    const typed = dirty() ? clone(v) : null;
    i = answer.item; load(); if (typed) v = typed;
    update({ ...answer, ...(await api('media.list')) }); draw();
  }
  async function drop() {
    if (!await ask({ title: 'Remove this image from the gallery?', text: 'Its title and texts are deleted and its link stops working. The photograph stays in the Media Library.', ok: 'Remove', danger: true })) return;
    const answer = await act(null, () => api('gallery.bulk', { ids: [id], action: 'remove' }), 'Removed from the gallery.');
    if (answer) { d.close(undefined, true); update(answer); }
  }
  const leave = async () => !dirty() || ask({ title: 'Close without saving?', text: 'Your changes to this image are lost.', ok: 'Close without saving', cancel: 'Keep editing', danger: true });
  // A replaced picture arrives through the upload window: show it as soon as the list is fresh.
  const fresh = () => { const now = state.images.find((x) => x.id === id); if (now && now.rev !== i.rev) { const typed = dirty() ? clone(v) : null; i = now; load(); if (typed) v = typed; draw(); } };
  const d = dialog('drawer', [head, body, foot], { label: 'Edit image', guard: leave, onclose: () => { release(); document.removeEventListener('mg:data', fresh); } });
  document.addEventListener('mg:data', fresh);
  draw();
}

/* ----------------------------------------------------------- categories */

function categories() {
  const list = clone(state.categories);
  const first = JSON.stringify(list);
  const box = h('div.items');
  const draw = () => fill(box, list.map((c, n) => {
    const input = h('input.input', { value: c.label, maxlength: 40, 'aria-label': 'Name of the category', oninput: () => { c.label = input.value; } });
    return Object.assign(h('div.item', h('div.item__head', grip(c.label || 'category'), h('div.grow', input), iconButton(`Remove ${c.label}`, 'trash', () => { list.splice(n, 1); draw(); }, 'danger'))), { mg: c });
  }));
  sortable(box, '.item', (els) => { list.splice(0, list.length, ...els.map((x) => x.mg)); });
  const go = button('Save', '', async () => {
    const gone = state.categories.filter((c) => !list.some((x) => x.slug === c.slug) && state.images.some((i) => i.category === c.slug));
    if (gone.length && !await ask({ title: 'Remove a category that is in use?', text: `Images in ${gone.map((c) => `“${c.label}”`).join(', ')} stay in the gallery without a category.`, ok: 'Remove category', danger: true })) return;
    const a = await act(go, () => api('gallery.categories', { categories: list }), 'Categories saved.');
    if (a) { d.close(undefined, true); update(a); }
  }, 'primary');
  const d = dialog('box', h('div.box__body', h('h2', 'Categories'), h('p', 'They are the filter buttons above the public gallery. Only categories with published images are shown.'), h('div', { style: { maxHeight: '50vh', overflow: 'auto' } }, box),
    h('div', button('Add category', 'plus', () => { list.push({ slug: '', label: '' }); draw(); box.lastElementChild.querySelector('input').focus(); }, 'small')), h('div.row.row--end', button('Cancel', '', () => d.close()), go)),
  { label: 'Categories', guard: async () => JSON.stringify(list) === first || ask({ title: 'Close without saving?', ok: 'Close', cancel: 'Keep editing', danger: true }) });
  draw();
}
