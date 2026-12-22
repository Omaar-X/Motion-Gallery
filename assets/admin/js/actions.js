import { act, api, ask, h, iconButton, src, state, update } from './lib.js';

export function actions(live, featured, toggle, edit, replace, star, remove, preview) {
  const feature = iconButton(featured ? 'Remove featured' : 'Featured', 'star', star);
  feature.setAttribute('aria-pressed', String(featured));
  return h('div.publish-actions',
    iconButton(live ? 'Unpublish' : 'Publish', live ? 'eye-off' : 'eye', toggle),
    iconButton('Edit', 'edit', edit), iconButton('Replace', 'refresh', replace), feature,
    iconButton('Delete', 'trash', remove, 'danger'), iconButton('Preview', 'external', preview));
}

export async function change(method, data, message) {
  const result = await act(null, () => api(method, data), message);
  if (result) update(result);
}

export function manage(ids, action, value = '') {
  return change('media.manage', { ids, action, value }, {
    publish: 'Published. Hidden collections remain private.', unpublish: 'Unpublished.',
    feature: 'Marked as featured.', unfeature: 'Featured mark removed.', collection: 'Collection updated.'
  }[action]);
}

export function mediaTools(a, edit, replace, remove) {
  const featured = state.images.some(i => i.media === a.id && i.featured);
  return actions(a.live, featured, () => manage([a.id], a.live ? 'unpublish' : 'publish'),
    edit, replace, () => manage([a.id], featured ? 'unfeature' : 'feature'), remove,
    () => window.open(src(a.path), '_blank', 'noopener'));
}

export async function deleteMedia(ids) {
  if (await ask({title: 'Delete permanently?', text: 'This deletes originals, versions and linked gallery entries. This cannot be undone.', danger: true, ok: 'Delete'})) {
    await change('media.delete', {ids}, 'Deleted.');
  }
}
