/* Start page: real numbers, last uploads, last changes. */
import { mediaTools, deleteMedia } from '../actions.js';
import { replace } from './media.js';
import { api, tag, button, bytes, date, empty, fill, h, icon, pic, site, state, update } from '../lib.js';
import { openUpload } from '../upload.js';

export default function dashboard(root) {
  const o = state.overview;

  const stat = (href, symbol, label, value, note) => h('a.stat', { href: site(`admin/${href}`) }, h('span.stat__label', icon(symbol), label), h('span.stat__value', String(value)), note && h('span.stat__note', note));
  const storage = h('div.card__body');
  const log = h('div.card__body', activity(state.activity));
  function usage(s) {
    const parts = [['Private originals',s.originals],['Web versions',s.versions],['Public copies',s.public],['Backups',s.backups]];
    fill(storage, h('strong', bytes(parts.reduce((sum,[,n]) => sum+n,0))+' in portfolio files'),
      s.capacity && s.free !== null ? [
        h('progress.disk',{max:s.capacity,value:s.capacity-s.free,'aria-label':'Server disk usage'}),
        h('p.small.muted',bytes(s.free)+' free of '+bytes(s.capacity)+' on server disk')
      ] : h('p.small.muted','Disk capacity unavailable'),
      h('dl.facts',parts.map(([label,n])=>h('div',h('dt',label),h('dd',bytes(n))))));
  }
  usage(state.storage);
  let request = 0;
  document.addEventListener('mg:data', async () => {
    const seq = ++request;
    const result = await api('dashboard.stats').catch(()=>null);
    if (result && seq === request) {
      usage(result.storage);
      fill(log,activity(result.activity));
    }
  });
  const recent = h('div');
  const stats = h('div.stats');
  const count = () => {                                   // same rules as GalleryAdmin::overview(), so they stay right after an upload
    const live = (i) => i.thumb && i.published && !i.held;
    const all = state.images || [];
    return { uploaded: state.library?.length ?? o.uploaded, published: all.filter(live).length, placeholders: all.filter((i) => !i.thumb).length, drafts: all.filter((i) => i.thumb && !live(i)).length,
      collections: (state.collections || []).length, collections_live: (state.collections || []).filter((c) => c.status === 'published').length, featured: all.filter((i) => i.featured && live(i)).length };
  };
  const drawStats = () => {
    const n = state.images ? count() : o;
    fill(stats, stat('media', 'images', 'Uploaded images', n.uploaded),
      stat('gallery?status=photos', 'eye', 'Published photos', n.published),
      stat('gallery?status=private', 'eye-off', 'Private photos', n.drafts),
      stat('collections', 'layers', 'Collections', n.collections, `${n.collections_live} published`),
      stat('gallery?status=featured', 'star', 'Featured', n.featured),
      stat('gallery?status=empty', 'frame', 'Placeholders', n.placeholders));
  };
  document.addEventListener('mg:data', drawStats);
  drawStats();
  const draw = () => {
    const lib = (state.library || state.recent).slice(0, 8);
    fill(recent, lib.length ? h('div.tiles', lib.map((a) => h('div.tile',
      h('a.tile__open', {href:site('admin/media?open='+a.id)},pic(a.thumb),h('span.tile__text',h('span.tile__name',a.name),
        h('span.tile__meta',a.live ? tag('Published','green') : a.hidden ? tag('Unpublished','grey') : tag('Draft','amber'),
          state.images.some(i=>i.media===a.id && i.featured) && tag('Featured','gold')))),
      mediaTools(a,()=>location.assign(site('admin/media?open='+a.id)),()=>replace(a),()=>deleteMedia([a.id])))))
      : empty('images', 'No photographs yet', 'The website shows drawn placeholders until you upload your own pictures.', button('Upload the first images', 'upload', () => openUpload(), 'primary')));
  };
  document.addEventListener('mg:data', draw);
  // Refresh an existing dashboard when returning from another management tab.
  const refresh = async () => {
    try {
      const result = await api('dashboard.refresh');
      update(result);
    } catch { /* keep the last successful view while offline */ }
  };
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
  window.addEventListener('pageshow', e => { if (e.persisted) refresh(); });
  draw();

  root.classList.add('stack');
  fill(root,
    state.drafts.length > 0 && h('p.notice.notice--amber', 'Saved drafts that are not public yet: ', state.drafts.map((d, n) => [n ? ', ' : '', h('a.linkish', { href: site(`admin/${d.page}`) }, d.title)])),
    stats,
    h('section.card',h('div.card__head',h('h2','Quick Actions')),h('div.card__body.row',
      button('Upload Images','upload',()=>openUpload(),'primary'),
      [['Create Collection','plus','admin/collections?new=1'],['Edit Homepage','edit','admin/homepage'],['Change Logo','images','admin/branding'],['Preview Website','external','']].map(([label,symbol,path]) =>
        h('a.btn',{href:site(path),target:path ? undefined : '_blank',rel:'noopener'},icon(symbol),label)))),
    h('div.cols',
      h('div.stack', h('section.card', h('div.card__head',h('h2','Recently uploaded'),h('a.linkish',{href:site('admin/media')},'Media library')),h('div.card__body',recent)),
        h('section.card',h('div.card__head',h('h2','Recent activity'),h('a.linkish',{href:site('admin/account')},'Show more')),log)),
      h('section.card',h('div.card__head',h('h2','Storage')),storage)));
}

export const activity = (list) => (list.length ? h('ul.log', list.map((a) => h('li', h('span', a.action, a.detail && h('small', a.detail)), h('time', { datetime: a.at }, date(a.at))))) : h('p.muted', 'Nothing yet.'));
