/* Media Library: every uploaded photograph, used or not. */
import { act, api, ask, button, bytes, date, dialog, empty, field, fill, h, icon, iconButton, many, pic, select, site, src, state, tag, update } from '../lib.js';
import { choose, enqueue, openUpload } from '../upload.js';

import { mediaTools, manage } from '../actions.js';
const query = new URLSearchParams(location.search);
const view = { find: '', collection: '', status: '', sort: 'new', list: localStorage.getItem('mg-media-view') === 'list' };
const picked = new Set();

const entries = (a) => state.images.filter((i) => i.media === a.id);
function status(a) {
  const e = entries(a);
  if (a.hidden) return 'unpublished';
  if (a.live) return 'published';
  return e.length || a.usage.length ? 'draft' : 'unused';
}
const LABEL = { unpublished: ['Unpublished', 'grey'], published: ['Published', 'green'], draft: ['Draft', 'amber'], unused: ['Not used', ''] };

export default function media(root) {
  root.classList.add('stack');
  const grid = h('div');
  const bulk = h('div');
  const count = h('p.small.muted', { role: 'status' });
  const search = h('input.input', { type: 'search', placeholder: 'Search by name', 'aria-label': 'Search by name', oninput: () => { view.find = search.value.trim().toLowerCase(); draw(); } });
  const mode = [['Grid view', 'grid', false], ['List view', 'list', true]].map(([l, i, on]) => { const b = iconButton(l, i, () => { view.list = on; localStorage.setItem('mg-media-view', on ? 'list' : 'grid'); draw(); }); b.mg = on; return b; });
  fill(root, h('div.tools', h('div.tools__search', icon('search'), search),
    select({ '': 'All collections', '-': 'Without collection', ...Object.fromEntries(state.collections.map((c) => [c.slug, c.title])) }, '', (v) => { view.collection = v; draw(); }, { class: 'input--slim', 'aria-label': 'Collection' }),
    select({ '': 'Any status', published: 'Published', draft: 'Draft', unpublished: 'Unpublished', unused: 'Not used' }, '', (v) => { view.status = v; draw(); }, { class: 'input--slim', 'aria-label': 'Status' }),
    select({ new: 'Newest first', old: 'Oldest first', name: 'By name', size: 'Largest first' }, view.sort, (v) => { view.sort = v; draw(); }, { class: 'input--slim', 'aria-label': 'Sort by' }), h('div.row', mode),
    button('Upload images', 'upload', () => openUpload(), 'primary')), bulk, count, grid);

  const shown = () => state.library.filter((a) => (!view.find || a.name.toLowerCase().includes(view.find)) && (!view.status || status(a) === view.status)
    && (!view.collection || (view.collection === '-' ? !entries(a).some((i) => i.collection) : entries(a).some((i) => i.collection === view.collection))))
    .sort({ new: (a, b) => b.uploaded.localeCompare(a.uploaded), old: (a, b) => a.uploaded.localeCompare(b.uploaded), name: (a, b) => a.name.localeCompare(b.name), size: (a, b) => b.bytes - a.bytes }[view.sort]);

  function draw() {
    const list = shown();
    const visibleIds = new Set(list.map(a => a.id));
    for (const id of picked) if (!visibleIds.has(id)) picked.delete(id);
    for (const b of mode) b.setAttribute('aria-pressed', String(b.mg === view.list));
    count.textContent = state.library.length ? `${many(list.length, 'image')}${list.length !== state.library.length ? ` of ${state.library.length}` : ''} · ${bytes(list.reduce((n, a) => n + a.bytes, 0))} originals` : '';
    if (!state.library.length) return fill(grid, h('div.card', empty('images', 'Start your photo library', 'Choose one or more photographs. We keep your originals private and create web sizes automatically. Choose Draft to review before publishing.', button('Upload images', 'upload', () => openUpload(), 'primary')))), fill(bulk);
    if (!list.length) return fill(grid, h('div.card', empty('search', 'Nothing found', 'Change the search or the filters.'))), drawBulk(list);
    const box = (a) => h('input.check', { type: 'checkbox', checked: picked.has(a.id), 'aria-label': `Select ${a.name}`, onchange: (e) => { if (e.target.checked) picked.add(a.id); else picked.delete(a.id); e.target.closest('.tile,.line').classList.toggle('is-picked', e.target.checked); drawBulk(list); } });
    const badge = (a) => [tag(...LABEL[status(a)]), entries(a).some(i => i.featured) && tag('Featured','gold')];
    fill(grid, view.list
      ? h('div.rows', list.map((a) => h('div.line', { class: picked.has(a.id) ? 'is-picked' : '' }, box(a), pic(a.thumb), h('button.line__open', { onclick: () => open(a.id) }, h('span.tile__name', a.name), h('span.tile__meta', `${a.w} × ${a.h} · ${a.type} · ${bytes(a.bytes)}`)), h('div.line__side.line__side--extra', date(a.uploaded, false)), h('div.line__side', badge(a)))))
      : h('div.tiles', list.map((a) => h('div.tile', { class: picked.has(a.id) ? 'is-picked' : '' }, h('label.tile__check', box(a)), h('button.tile__open', { onclick: () => open(a.id) }, pic(a.thumb), h('span.tile__text', h('span.tile__name', a.name), h('span.tile__meta', badge(a), date(a.uploaded, false))))))));
    grid.querySelectorAll('.tile,.line').forEach((el,n) => {
      const a = list[n];
      el.append(mediaTools(a, () => open(a.id), () => replace(a), () => remove([a.id])));
    });
    return drawBulk(list);
  }

  function drawBulk(list) {
    fill(bulk, !picked.size && list.length && button('Select all', '', () => { list.forEach(a => picked.add(a.id)); draw(); }, 'small'), picked.size > 0 && h('div.bulk', h('strong', `${picked.size} selected`),
      picked.size < list.length && button('Select all', '', () => { list.forEach((a) => picked.add(a.id)); draw(); }, 'small'), button('Clear', '', () => { picked.clear(); draw(); }, 'small'),
      button('Publish','eye', () => manage([...picked],'publish'),'small'),
      button('Unpublish','eye-off', () => manage([...picked],'unpublish'),'small'),
      select({'':'Move to collection …', ...Object.fromEntries(state.collections.map(c=>[c.slug,c.title]))}, '', v => {if(v) manage([...picked],'collection',v)}, {'aria-label':'Move to collection',class:'input--slim'}),
      button('Add to the gallery', 'frame', () => addToGallery([...picked], () => picked.clear()), 'small primary'), button('Delete', 'trash', () => remove([...picked]), 'small danger')));
  }

  async function remove(ids, done) {
    const used = state.library.filter((a) => ids.includes(a.id) && a.usage.length);
    if (!await ask({ title: `Delete ${many(ids.length, 'image')} for ever?`, danger: true, ok: 'Delete', word: ids.length > 5 ? 'DELETE' : '',
      text: `The original${ids.length > 1 ? 's' : ''} and all website versions are deleted. This cannot be undone.${used.length ? ` ${used.length === 1 ? 'One of them is' : `${used.length} of them are`} in use: gallery entries disappear with their texts, other places show the placeholder.` : ''}` })) return;
    const answer = await act(null, () => api('media.delete', { ids }), 'Deleted.');
    if (!answer) return;
    ids.forEach((id) => picked.delete(id));
    done?.();
    update({ ...answer, ...(await api('gallery.list')) });
  }

  function open(id) {
    const a = state.library.find((x) => x.id === id);
    if (!a) return;
    const name = h('input.input', { value: a.name, maxlength: 160 });
    const save = button('Save name', '', () => act(save, async () => update(await api('media.rename', { id, name: name.value })), 'Name saved.'), 'small');
    const list = shown();
    const n = list.findIndex((x) => x.id === id);
    const go = (step) => { const next = list[n + step]; if (next) { d.close(); open(next.id); } };
    const row = (k, v) => h('div', h('dt', k), h('dd', v));
    const d = dialog('drawer', [
      h('div.pane-head', h('h2', a.name), turn(iconButton('Previous image', 'chevron', () => go(-1)), 90, n <= 0), turn(iconButton('Next image', 'chevron', () => go(1)), -90, n >= list.length - 1), iconButton('Close', 'x', () => d.close())),
      h('div.pane-body', h('div.stack', h('a.big', { href: src(a.path), target: '_blank', title: 'Open the large version' }, h('img', { src: src(a.path), alt: a.name })),
        field('Name in the library', name), h('div.row', save),
        h('dl.facts', row('Status', tag(...LABEL[status(a)])), row('Original', `${a.w} × ${a.h} px · ${a.type} · ${bytes(a.bytes)}`), row('Website versions', a.versions.map((v) => ({ thumb: 'Thumbnail', medium: 'Medium', large: 'Large' }[v])).reverse().join(', ')), row('Uploaded', date(a.uploaded)), a.replaced && row('Picture replaced', date(a.replaced))),
        h('div', h('p.field__label', 'Used in'), a.usage.length ? h('ul.log', a.usage.map((u) => h('li', u))) : h('p.muted.small', 'Not used anywhere yet.')),
        entries(a).length > 0 && h('div.row', entries(a).map((i) => h('a.btn.btn--small', { href: site(`admin/gallery?edit=${i.id}`) }, 'Edit gallery entry'))))),
      h('div.pane-foot', button('Add to the gallery', 'frame', () => addToGallery([id]), 'primary'), button('Replace', 'swap', () => replace(a, () => d.close())),
        h('a.btn', { href: site(`admin/media.php?original=${id}`), download: '' }, icon('download'), 'Original'), button('Delete', 'trash', () => remove([id], () => d.close()), 'danger')),
    ], { label: a.name });
  }

  document.addEventListener('mg:data', draw);
  draw();
  if (query.get('open')) open(query.get('open'));
}

const turn = (btn, deg, off) => { btn.style.rotate = `${deg}deg`; btn.disabled = off; return btn; };

/** Exchange the picture everywhere, keep all texts and addresses. */
export async function replace(asset, done) {
  const files = await choose(false);
  if (!files.length) return;
  if (!await ask({ title: 'Replace this picture?', text: `“${asset.name}” is exchanged everywhere it is used. Titles, texts, order and links stay the same. The old picture is deleted.`, ok: 'Replace' })) return;
  done?.();
  openUpload({ replace: asset.id });
  enqueue(files, { replace: asset.id });
}

function addToGallery(media, done) {
  const v = { collection: '', category: '', publish: false };
  const go = button('Add', '', async () => {
    const answer = await act(go, () => api('gallery.add', { media, ...v }), `${many(media.length, 'image')} added to the gallery.`);
    if (!answer) return;
    d.close();
    done?.();
    update({ ...answer, ...(await api('media.list')) });
  }, 'primary');
  const d = dialog('box', h('div.box__body', h('h2', `Add ${many(media.length, 'image')} to the gallery`),
    field('Collection', select({ '': 'No collection', ...Object.fromEntries(state.collections.map((c) => [c.slug, c.title])) }, '', (x) => { v.collection = x; })),
    field('Category', select({ '': 'No category', ...Object.fromEntries(state.categories.map((c) => [c.slug, c.label])) }, '', (x) => { v.category = x; })),
    field('Visibility', select({ '': 'Draft (visible to me only)', 1: 'Published' }, '', (x) => { v.publish = x === '1'; })),
    h('div.row.row--end', button('Cancel', '', () => d.close()), go)), { label: 'Add to the gallery' });
}
