/* Backup & Restore. */
import { act, api, ask, boot, button, bytes, date, empty, fail, fill, h, icon, site, state, tag, toast, update } from '../lib.js';
import { sendPieces } from '../upload.js';

export default function backup(root) {
  root.classList.add('stack');
  const list = h('div.card__body');
  const s = state.storage;
  if (sessionStorage.getItem('mg-restored')) {
    sessionStorage.removeItem('mg-restored');
    setTimeout(() => toast('The backup is restored. If this was a mistake, restore the entry “Made before a restore”.'), 300);
  }
  const make = (full) => async (e) => {
    const btn = e.currentTarget;
    const old = btn.lastChild.textContent;
    btn.lastChild.textContent = 'Creating …';
    const a = await act(btn, () => api('backup.create', { full }), 'Backup created.');
    btn.lastChild.textContent = old;
    if (a) update(a);
  };
  const state1 = h('span.small.muted', { role: 'status' });
  const up = button('Upload a backup file', 'upload', () => {
    const input = h('input', { type: 'file', accept: '.zip', onchange: async () => {
      const file = input.files[0];
      if (!file) return;
      up.disabled = true;
      try {
        const a = await sendPieces('backup.piece', file, {}, (sent) => { state1.textContent = sent >= file.size ? 'Checking the file …' : `Uploading ${Math.round(sent / file.size * 100)}%`; });
        update(a); toast('The backup was checked and added to the list. Nothing is restored yet.');
      } catch (e) { toast(e.message, 'error'); } finally { up.disabled = false; state1.textContent = ''; }
    } });
    input.click();
  }, 'small');

  fill(root,
    !state.zip && h('p.notice.notice--error', 'Backups need the PHP extension “zip”. Switch it on in the PHP settings of your hosting panel.'),
    h('section.card', h('div.card__head', h('h2', 'Create a backup')), h('div.card__body', h('div.stack', h('p.muted', 'A full backup holds texts, settings and all photographs. Download it from time to time and keep it on another disk: a backup that only exists on the server does not help when the server fails. Passwords are never included.'),
      h('div.row', button(`Full backup (about ${bytes(s.originals + s.versions + (s.legacy || 0))})`, 'archive', make(true), 'primary'), button('Texts and settings only', '', make(false)))))),
    h('section.card', h('div.card__head', h('h2', 'Your backups'), h('div.row', state1, up)), list));

  function draw() {
    if (!state.backups.length) return fill(list, empty('archive', 'No backups yet', 'Create the first one now.'));
    return fill(list, h('div.rows', state.backups.map((b) => h('div.line', h('div.line__open', h('span.tile__name', date(b.date)), h('span.tile__meta', bytes(b.bytes), b.kind === 'full' ? tag('Full') : tag('Texts and settings'), b.note === 'recovery' && tag('Made before a restore', 'amber'), b.note === 'uploaded' && tag('Uploaded'))),
      h('div.line__side', h('a.icon-button', { href: site(`admin/media.php?backup=${encodeURIComponent(b.name)}`), download: b.name, title: 'Download', 'aria-label': `Download backup of ${date(b.date)}` }, icon('download')),
        button('Restore', 'refresh', () => restore(b), 'small'), h('button.icon-button.icon-button--danger', { title: 'Delete', 'aria-label': `Delete backup of ${date(b.date)}`, onclick: async () => {
          if (await ask({ title: 'Delete this backup?', text: `${date(b.date)}, ${bytes(b.bytes)}. This cannot be undone.`, ok: 'Delete', danger: true })) { const a = await act(null, () => api('backup.delete', { name: b.name }), 'Backup deleted.'); if (a) update(a); }
        } }, icon('trash')))))));
  }

  async function restore(b) {
    const ok = await ask({ title: 'Restore this backup?', danger: true, ok: 'Restore now', word: 'RESTORE',
      text: `The website goes back to ${date(b.date)}. Everything changed since then is overwritten${b.kind === 'full' ? ', and photographs uploaded since then are removed' : '. Photographs stay as they are'}. A recovery backup of the present state is made first. Your password does not change.` });
    if (!ok) return;
    toast('Restoring. Please keep this window open.');
    try {
      const a = await api('backup.restore', { name: b.name, confirm: 'RESTORE' });
      update(a);
      toast('Restored. If this was a mistake, restore the entry “Made before a restore”.');
      // Name, logo and every other page now come from the backup: load the panel again so nothing old stays on screen.
      sessionStorage.setItem('mg-restored', '1');
      setTimeout(() => location.reload(), 1600);
    } catch (e) { fail(e); }
  }
  document.addEventListener('mg:data', draw);
  draw();
}
