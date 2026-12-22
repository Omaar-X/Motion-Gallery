/* Collections: create, edit, fill, arrange, publish, archive, remove. */
import { act, api, ApiError, ask, button, clone, openPreview, debounce, dialog, empty, fail, field, fill, h, icon, iconButton, keep, many, pic, say, select, site, src, state, tag, thumbOf, toast, update } from '../lib.js';
import { sortable } from '../sort.js';
import { grip } from '../form.js';
import { nameOf, pickImages, pickMedia } from '../picker.js';
import { openUpload } from '../upload.js';
import { saveOrder, seoFields } from './gallery.js';

import { actions, change } from '../actions.js';
const query = new URLSearchParams(location.search);
const STATUS = { unpublished:['Unpublished','grey'], published: ['Published', 'green'], draft: ['Draft', 'amber'], archived: ['Archived', ''] };

export default function collections(root) {
  root.classList.add('stack');
  let show = '';
  const box = h('div');
  const bulk = h('div');
  const selected = new Set();
  const filter = select({ '': 'All collections', published: 'Published', unpublished:'Unpublished', draft: 'Draft', archived: 'Archived' }, '', (v) => { show = v; draw(); }, { class: 'input--slim', 'aria-label': 'Status' });
  fill(root, h('div.row', filter, h('span.grow'), h('a.btn.btn--ghost', { href: site('admin/collections-page') }, icon('text'), 'Page texts'), button('New collection', 'plus', () => edit(''), 'primary')), box);

  const send = debounce(async (slugs) => { const a = await act(null, () => api('collections.order', { slugs })); if (a) { state.collections = a.collections; say('Order saved'); } }, 600);

  box.before(bulk);
  function draw() {
    const list = state.collections.filter((c) => !show || c.status === show);
    const slugs = list.map(c=>c.slug).filter(slug=>selected.has(slug));
    const run = async action => {
      if (action === 'delete' && !await ask({title:'Delete '+slugs.length+' collections?',text:'Images stay in the gallery. Hidden collection images become drafts.',ok:'Delete',danger:true})) return;
      const result = await act(null,()=>api('collections.bulk',{action,slugs}),'Collections updated.');
      if(result){selected.clear();update(result);}
    };
    fill(bulk,list.length>0 && h('div.row',
      button('Select all','',()=>{list.forEach(c=>selected.add(c.slug));draw()},'small'),
      slugs.length>0 && [button('Clear ('+slugs.length+')','',()=>{selected.clear();draw()},'small'),
        button('Publish','eye',()=>run('published'),'small'),button('Unpublish','eye-off',()=>run('unpublished'),'small'),
        button('Delete','trash',()=>run('delete'),'small danger')]));
    if (!list.length) return fill(box, h('div.card', empty('layers', show ? 'Nothing here' : 'No collections yet', show ? '' : 'A collection is a page with its own address that brings a group of images together.', button('New collection', 'plus', () => edit(''), 'primary'))));
    const grid = h('div.albums');
    for (const c of list) {
      const g = grip(c.title); g.classList.add('tile__grip');
      grid.append(Object.assign(h('div.tile', g, h('button.tile__open', { onclick: () => edit(c.slug) }, pic(thumbOf(c.cover), { tone: c.tone }), h('span.tile__text', h('span.tile__name', c.title), h('span.tile__meta', tag(...STATUS[c.status]), c.featured && tag('Featured','gold'), many(c.count, 'image'), c.count !== c.live && c.status === 'published' && ` · ${c.live} public`)))), { mg: c.slug }));
      const published = c.status === 'published';
      grid.lastChild.prepend(h('label.tile__check',h('input.check',{type:'checkbox','aria-label':'Select '+c.title,checked:selected.has(c.slug),onchange:e=>{
        if(e.target.checked) selected.add(c.slug); else selected.delete(c.slug);
        draw();
      }})));
      const save = values => change('collections.save',{slug:c.slug,rev:c.rev,values},'Collection updated.');
      grid.lastChild.append(actions(published,c.featured,
        () => save({status:published?'unpublished':'published'}), () => edit(c.slug),
        async () => { const a = await pickMedia({title:'Replace cover'}); if(a?.length) save({image:a[0].path}); },
        () => save({featured:!c.featured}), async () => {
          if(await ask({title:'Delete collection?', text:'Images stay in the gallery. Hidden collection images become drafts.',ok:'Delete',danger:true}))
            change('collections.remove',{slug:c.slug},'Collection deleted.');
        }, () => {
          if (published) return window.open(site('collections/'+c.slug),'_blank','noopener');
          const photos = state.images.filter(i=>i.collection===c.slug);
          const preview = dialog('drawer', [
            h('div.pane-head',h('h2',c.title),iconButton('Close','x',()=>preview.close())),
            h('div.pane-body',h('div.stack',pic(thumbOf(c.cover),{tone:c.tone}),
              h('p',c.description),h('div.tiles',photos.map(i=>h('figure',pic(i.thumb),h('figcaption',nameOf(i)))))))
          ],{label:'Collection preview'});
        }));
    }
    // With a filter only the shown ones change places; the others keep theirs.
    sortable(grid, '.tile', (els) => { const order = els.map((x) => x.mg); const set = new Set(order); let n = 0; send(state.collections.map((c) => (set.has(c.slug) ? order[n++] : c.slug))); });
    return fill(box, grid);
  }
  document.addEventListener('mg:data', draw);
  draw();
  if (query.has('new')) edit('');
  if (query.get('edit')) edit(query.get('edit'), query.get('part'));
}

function edit(slug, part) {
  let c = state.collections.find((x) => x.slug === slug);
  if (slug && !c) return;
  let v = {};
  let first = '';
  const load = () => { v = { title: c?.title || '', slug: c?.slug || '', category: c?.category || '', year: c?.year || '', description: c?.description || '', image: c?.image || '', status: c?.status || 'draft', seo: { ...clone(c?.seo || {}) } }; first = JSON.stringify(v); };
  load();
  const dirty = () => JSON.stringify(v) !== first;
  const release = keep(dirty);
  const arrange = saveOrder();
  const head = h('div.pane-head');
  const body = h('div.pane-body');
  const foot = h('div.pane-foot');
  const save = button(slug ? 'Save' : 'Create collection', '', store, 'primary');
  const check = () => { save.disabled = !dirty(); };
  const text = (k, label, { multi, half, help, ...more } = {}) => { const el = h(multi ? 'textarea.input' : 'input.input', { value: v[k], oninput: () => { v[k] = el.value; check(); }, ...more }); return Object.assign(field(label, el, { full: !half, help }), { mg: k }); };
  const inside = () => state.images.filter((i) => i.collection === slug);

  function draw() {
    fill(head, h('h2', c ? c.title : 'New collection'), iconButton('Close', 'x', () => d.close()));
    const cover = h('div.image-field');
    const setCover = (path) => { v.image = path; check(); drawCover(); };
    const drawCover = () => fill(cover, h('div.image-field__box', { class: v.image ? 'has-image' : '' }, v.image ? h('img', { src: src(v.image), alt: '', style: { objectFit: 'cover' } }) : 'No cover: a drawn placeholder is shown'), h('div.row',
      button('From library', 'images', async () => { const a = await pickMedia({ title: 'Choose a cover' }); if (a) setCover(a[0].path); }, 'small'), button('Upload', 'upload', () => openUpload({ target: 'library', done: (a) => setCover(a.path) }), 'small'), v.image && button('Remove', '', () => setCover(''), 'small ghost')));
    drawCover();
    const images = h('div');
    const drawImages = () => {
      const list = inside();
      const chips = h('div.chips');
      for (const i of list) {
        const x = iconButton(`Take ${nameOf(i)} out of the collection`, 'x', () => assign([i.id], '')); x.classList.add('chip__x');
        chips.append(Object.assign(h('div.chip', pic(i.thumb, { tone: i.tone }), h('span.chip__name', nameOf(i), !i.published && ' (draft)'), grip(nameOf(i)), x), { mg: i.id }));
      }
      sortable(chips, '.chip', (els) => arrange(els.map((e) => e.mg)));
      fill(images, h('div.stack', list.length ? chips : h('p.muted.small', 'No images yet.'), h('div.row',
        button('Add images', 'plus', async () => { const ids = await pickImages({ title: `Add to “${c.title}”`, ok: 'Add', filter: (i) => i.collection !== slug }); if (ids?.length) assign(ids, slug); }, 'small'),
        button('Upload into this collection', 'upload', () => openUpload({ target: 'draft', collection: slug }), 'small')),
      h('small.field__help', 'An image belongs to one collection. Adding it here takes it out of its present one. Newly uploaded images start as drafts.')));
    };
    if (slug) drawImages();
    fill(body, h('div.stack', h('div.grid2',
      text('title', 'Name', { maxlength: 100 }), field('Status', select({ published: 'Published', unpublished:'Unpublished', draft: 'Draft (visible to me only)', archived: 'Archived (hidden, kept for later)' }, v.status, (x) => { v.status = x; check(); }), { full: true }),
      text('category', 'Subtitle', { maxlength: 80, half: true, placeholder: 'e.g. Landscape' }), text('year', 'Year', { maxlength: 30, half: true }), text('description', 'Description', { multi: true, maxlength: 1000 }),
      text('slug', 'Web address', { maxlength: 60, autocapitalize: 'none', spellcheck: 'false', placeholder: 'made from the name', help: slug ? `${location.origin}${site('collections/')}${slug} – old links stop working when you change this.` : 'Leave empty to make it from the name.' }),
      field('Cover', cover, { full: true })),
    slug && h('div', h('p.field__label', `Images (${inside().length})`), images), seoFields(v.seo, check, part === 'seo')));
    fill(foot, slug && button('Remove', 'trash', drop, 'danger'), h('span.grow'), slug && button('Preview', 'eye', async () => { const win = window.open('', '_blank'); if (!dirty() || await store(true)) { openPreview(win, `/collections/${slug}`); } else win?.close(); }, 'ghost'), save);
    check();
    if (part === 'seo') { body.querySelector('details').scrollIntoView(); part = null; }
  }

  async function assign(ids, value) {
    const a = await act(null, () => api('gallery.bulk', { ids, action: 'collection', value }));
    if (a) update(a);
  }
  async function store(quiet) {
    save.disabled = true;
    try {
      const a = await api('collections.save', { slug, values: v, rev: c?.rev || '' });
      const isNew = !slug;
      slug = a.slug;
      c = a.collections.find((x) => x.slug === slug);
      load(); update(a); save.lastChild.textContent = 'Save'; draw();
      if (quiet !== true) toast(isNew ? 'Collection created. Now add images to it.' : 'Saved.');
      return true;
    } catch (e) {
      if (e instanceof ApiError) for (const [k, why] of Object.entries(e.fields)) [...body.querySelectorAll('.field')].find((el) => el.mg === k)?.append(h('small.field__error', why));
      fail(e); check();
      return false;
    }
  }
  async function drop() {
    const n = inside().length;
    if (!await ask({ title: `Remove “${c.title}”?`, text: `Only the collection page is removed.${n ? ` Its ${many(n, 'image')} stay${n === 1 ? 's' : ''} in the gallery${c.status === 'published' ? '' : ' as draft'}.` : ''} If you only want to hide it, choose “Archived” instead.`, ok: 'Remove collection', danger: true })) return;
    const a = await act(null, () => api('collections.remove', { slug }), 'Collection removed.');
    if (a) { d.close(undefined, true); update(a); }
  }
  const fresh = () => { if (!slug) return; const now = state.collections.find((x) => x.slug === slug); if (!now) return; const typed = dirty() ? clone(v) : null; c = now; load(); if (typed) v = typed; const y = body.scrollTop; draw(); body.scrollTop = y; };
  const d = dialog('drawer', [head, body, foot], { label: 'Edit collection', onclose: () => { release(); document.removeEventListener('mg:data', fresh); },
    guard: async () => !dirty() || ask({ title: 'Close without saving?', text: 'Your changes to this collection are lost.', ok: 'Close without saving', cancel: 'Keep editing', danger: true }) });
  document.addEventListener('mg:data', fresh);
  draw();
  if (!slug) body.querySelector('input').focus();
}
