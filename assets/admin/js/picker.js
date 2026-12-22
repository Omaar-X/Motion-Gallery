/* Dialogs to choose pictures from the library, or images / collections of the website. */
import { button, dialog, empty, fill, h, icon, iconButton, many, pic, state } from './lib.js';
import { openUpload } from './upload.js';

/** Generic chooser. source() -> [{ key, name, note, thumb, tone }]. Resolves with the chosen keys, or null. */
function chooser({ title, source, multiple, chosen = [], ok = 'Use', tools = [], nothing }) {
  return new Promise((resolve) => {
    const picked = new Set(chosen);
    let find = '';
    const grid = h('div.tiles');
    const foot = h('div.pane-foot');
    const draw = () => {
      const all = source();
      const list = all.filter((x) => !find || `${x.name} ${x.note || ''}`.toLowerCase().includes(find));
      fill(grid, list.map((x) => h('div.tile', { class: picked.has(x.key) ? 'is-picked' : '' },
        h('button.tile__open', { 'aria-pressed': String(picked.has(x.key)), onclick: () => {
          if (!multiple) return d.close([x.key]);
          if (picked.has(x.key)) picked.delete(x.key); else picked.add(x.key);
          return draw();
        } }, pic(x.thumb, { tone: x.tone }), h('span.tile__text', h('span.tile__name', x.name), x.note && h('span.tile__meta', x.note))))));
      if (!list.length) grid.append(all.length ? empty('search', 'Nothing found', 'Try another word.') : nothing);
      grid.classList.toggle('tiles', list.length > 0);
      if (multiple) fill(foot, h('span.grow.small.muted', `${many(picked.size, 'image')} chosen`.replace('images', source.word || 'images')), button('Cancel', '', () => d.close()), button(ok, '', () => d.close([...picked]), 'primary'));
    };
    const input = h('input.input', { type: 'search', placeholder: 'Search', 'aria-label': 'Search', oninput: () => { find = input.value.trim().toLowerCase(); draw(); } });
    document.addEventListener('mg:data', draw);
    const d = dialog('box.box--wide', [
      h('div.pane-head', h('h2', title), iconButton('Close', 'x', () => d.close())),
      h('div.pane-body', h('div.stack', h('div.tools', h('div.tools__search', icon('search'), input), tools), grid)),
      multiple && foot,
    ], { label: title, onclose: (v) => { document.removeEventListener('mg:data', draw); resolve(v || null); } });
    draw();
  });
}

const libraryItems = () => (state.library || []).map((a) => ({ key: a.id, name: a.name, note: `${a.w} × ${a.h}`, thumb: a.thumb }));

/** One or more pictures from the Media Library. Resolves with library entries, or null. */
export async function pickMedia({ multiple = false, title = 'Choose a picture', ok } = {}) {
  const fixed = { target: 'library' };
  const keys = await chooser({ title, multiple, ok, source: libraryItems, tools: [button('Upload new', 'upload', () => openUpload(fixed))],
    nothing: empty('images', 'The library is empty', 'Upload a picture first. It then appears here.', button('Upload', 'upload', () => openUpload(fixed), 'primary')) });
  return keys && keys.map((k) => state.library.find((a) => a.id === k)).filter(Boolean);
}

export const nameOf = (i) => i.title || (state.library || []).find((a) => a.id === i.media)?.name || i.id;

/** Images of the gallery. Resolves with ids, or null. */
export const pickImages = ({ chosen = [], title = 'Choose images', ok = 'Use these', filter = () => true } = {}) => chooser({ title, ok, multiple: true, chosen,
  source: () => state.images.filter(filter).map((i) => ({ key: i.id, name: nameOf(i), note: [i.published && !i.held ? '' : 'Not public', state.collections.find((c) => c.slug === i.collection)?.title].filter(Boolean).join(' · '), thumb: i.thumb, tone: i.tone })),
  nothing: empty('frame', 'No images here', 'Add images in the Gallery Manager first.') });

export const pickCollections = ({ chosen = [] } = {}) => chooser({ title: 'Choose collections', ok: 'Use these', multiple: true, chosen,
  source: Object.assign(() => state.collections.map((c) => ({ key: c.slug, name: c.title, note: c.status === 'published' ? many(c.count, 'image') : c.status, thumb: c.cover, tone: c.tone })), { word: 'collections' }),
  nothing: empty('layers', 'No collections yet', 'Create one under Collections first.') });
