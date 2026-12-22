/* Upload queue. Files go up in small pieces, two photographs at a time; the server makes all sizes. */
import { api, ask, boot, button, bytes, dialog, field, h, icon, iconButton, fill, keep, many, pic, refreshToken, select, site, state, toast, update } from './lib.js';

const AT_ONCE = 2;
const TYPES = { jpg: 'jpeg', jpeg: 'jpeg', png: 'png', webp: 'webp', avif: 'avif' };
const accept = Object.entries(TYPES).filter(([, k]) => boot.images[k]).map(([ext]) => `.${ext}`).join(',');
const jobs = [];
const options = { target: 'draft', collection: '', category: '' };
let panel = null;
let tray = null;
let refreshing = false;

const waiting = () => jobs.filter((j) => j.state === 'waiting');
const running = () => jobs.filter((j) => j.state === 'sending' || j.state === 'optimising');
keep(() => waiting().length + running().length > 0);

function problem(file) {
  const ext = file.name.split('.').pop().toLowerCase();
  if (['heic', 'heif'].includes(ext)) return 'HEIC is not supported. On the iPhone choose Settings › Camera › Formats › Most Compatible, or export the photo as JPG.';
  if (!TYPES[ext]) return 'Not an image this website can use. Allowed: JPG, PNG, WebP, AVIF.';
  if (!boot.images[TYPES[ext]]) return `${ext.toUpperCase()} is not supported by this server.`;
  if (file.size > boot.max) return `Too large (${bytes(file.size)}). The limit is ${bytes(boot.max)}.`;
  if (file.size === 0) return 'This file is empty.';
  return '';
}

/** Add files to the queue. settings: { target, collection, category, replace, done } */
export function enqueue(files, settings) {
  for (const file of files) {
    const why = problem(file);
    const job = { file, ...settings, state: why ? 'refused' : 'waiting', error: why, sent: 0, preview: why || file.size > 26214400 ? '' : URL.createObjectURL(file) };
    jobs.unshift(job);
    job.el = drawJob(job);
  }
  draw();
  next();
}

function next() {
  for (const job of waiting().reverse().slice(0, AT_ONCE - running().length)) send(job);
  draw();
}

const newUid = () => Array.from(crypto.getRandomValues(new Uint8Array(12)), (b) => b.toString(16).padStart(2, '0')).join('');

/** Send a file in pieces. onprogress(bytes). Resolves with the answer to the last piece. */
export function sendPieces(action, file, extra, onprogress, control = {}) {
  const id = control.uid = newUid();
  const total = Math.max(1, Math.ceil(file.size / boot.piece));
  const one = (index, retry = true) => new Promise((resolve, reject) => {
    const xhr = control.xhr = new XMLHttpRequest();
    const form = new FormData();
    for (const [k, v] of Object.entries({ uid: id, index, total, size: file.size, ...extra })) form.append(k, v);
    form.append('piece', file.slice(index * boot.piece, (index + 1) * boot.piece), 'piece');
    xhr.open('POST', site(`admin/api.php?do=${action}`));
    xhr.setRequestHeader('X-CSRF', boot.csrf);
    xhr.responseType = 'json';
    xhr.upload.onprogress = (e) => onprogress(Math.min(file.size, index * boot.piece + e.loaded), index === total - 1);
    xhr.onload = async () => {
      if (xhr.response?.ok) return resolve(xhr.response);
      if (retry && (xhr.status === 401 || xhr.status === 419) && await refreshToken()) return one(index, false).then(resolve, reject);
      return reject(new Error(xhr.response?.error || (xhr.status === 413 ? 'The server refused this file because of its size limit.' : `The server answered with an error (${xhr.status}).`)));
    };
    xhr.onerror = () => reject(new Error('The connection was lost.'));
    xhr.onabort = () => reject(new Error('Cancelled'));
    xhr.send(form);
  });
  return (async () => {
    let answer;
    for (let n = 0; n < total; n++) {
      if (control.stop) throw new Error('Cancelled');
      answer = await one(n);
    }
    return answer;
  })();
}

async function send(job) {
  job.state = 'sending';
  job.error = '';
  job.control = {};
  paint(job);
  try {
    const answer = await sendPieces('media.piece', job.file, { name: job.file.name, target: job.target || '', collection: job.collection || '', category: job.category || '', replace: job.replace || '' }, (sent, last) => {
      job.sent = sent;
      if (last && sent >= job.file.size) job.state = 'optimising';
      paint(job);
    }, job.control);
    job.state = 'done';
    job.asset = answer.asset;
    job.note = answer.twin ? `Ready. The same picture is already in the library as “${answer.twin}”.` : 'Ready';
    release(job);
    job.done?.(answer.asset, answer);
  } catch (e) {
    if (job.state !== 'cancelled') { job.state = 'failed'; job.error = e.message; }
  }
  paint(job);
  next();
  if (running().length === 0) finished();
}

/** All done: bring the lists on the page up to date once. */
async function finished() {
  if (refreshing) return;
  refreshing = true;
  try {
    const lib = await api('media.list');
    update({ ...lib, ...(await api('gallery.list')) });
  } catch { /* the page still shows the old list; a reload helps */ } finally { refreshing = false; }
  const bad = jobs.filter((j) => j.state === 'failed').length;
  if (!panel) toast(bad ? `${many(bad, 'upload')} failed. Open the upload window to try again.` : 'Upload finished.', bad ? 'error' : 'ok');
}

function release(job) {
  if (job.preview) URL.revokeObjectURL(job.preview);
  job.preview = '';
}
function cancel(job) {
  const active = job.state === 'sending' || job.state === 'optimising';
  job.state = 'cancelled';
  if (active) {
    job.control.stop = true;
    job.control.xhr?.abort();
    api('media.cancel', { uid: job.control.uid }).catch(() => {});
  }
  remove(job);
}
function remove(job) {
  release(job);
  jobs.splice(jobs.indexOf(job), 1);
  job.el.remove();
  draw();
}
function retry(job) { job.state = 'waiting'; job.sent = 0; job.error = ''; paint(job); next(); }

/* ----------------------------------------------------------------- view */

function drawJob(job) {
  const el = h('li.job');
  job.view = { pic: h('span'), state: h('span.job__state'), bar: h('span'), tools: h('div.row') };
  el.append(job.view.pic, h('div.job__main', h('span.job__name', job.file.name), job.view.state, h('span.bar', { 'aria-hidden': 'true' }, job.view.bar)), job.view.tools);
  job.el = el;
  paint(job);
  return el;
}
function paint(job) {
  const v = job.view;
  if (!v) return;
  const pct = Math.round((job.sent / job.file.size) * 100) || 0;
  job.el.className = `job job--${job.state === 'refused' ? 'failed' : job.state}`;
  v.state.textContent = { waiting: `Waiting · ${bytes(job.file.size)}`, sending: `Uploading ${pct}% of ${bytes(job.file.size)}`, optimising: 'Making the website versions …', done: job.note, failed: job.error, refused: job.error }[job.state] || '';
  v.bar.style.width = `${job.state === 'waiting' ? 0 : pct}%`;
  const look = job.asset ? job.asset.thumb : job.preview;
  if (v.look !== look) {
    v.look = look;
    const fresh = job.asset ? pic(look, { contain: true }) : look ? h('span.pic', h('img', { src: look, alt: '' })) : h('span.pic.pic--none', icon('images'));
    v.pic.replaceWith(fresh);
    v.pic = fresh;
  }
  if (v.shown !== job.state) {
    v.shown = job.state;
    fill(v.tools, job.state === 'failed' && iconButton('Try again', 'refresh', () => retry(job)),
      ['waiting', 'sending', 'optimising'].includes(job.state) ? iconButton('Cancel this upload', 'x', () => cancel(job)) : iconButton('Remove from this list', 'x', () => remove(job)));
  }
}

function draw() {
  const open = waiting().length + running().length;
  if (panel) {
    fill(panel.list, jobs.map((j) => j.el));
    const failed = jobs.filter((j) => j.state === 'failed');
    const done = jobs.filter((j) => j.state === 'done').length;
    fill(panel.foot, h('span.grow.small.muted', { role: 'status' }, jobs.length ? `${done} ready · ${open} in progress · ${jobs.length - done - open} with a problem` : `Up to ${bytes(boot.max)} per picture`),
      open > 0 && button('Cancel all', '', async () => { if (await ask({ title: 'Cancel all uploads?', text: 'Pictures that are ready stay in the library.', ok: 'Cancel uploads', cancel: 'Continue uploading', danger: true })) [...waiting(), ...running()].forEach(cancel); }),
      failed.length > 0 && button(`Try ${failed.length} again`, 'refresh', () => failed.forEach(retry)),
      button(open ? 'Continue in the background' : 'Done', '', () => panel.d.close(), open ? '' : 'primary'));
  }
  if (open && !panel) {
    if (!tray) document.body.append(tray = h('button.tray', { onclick: () => openUpload() }));
    fill(tray, icon('upload'), `Uploading: ${many(open, 'picture')} left`);
  } else if (tray) { tray.remove(); tray = null; }
}

/** File chooser. Resolves with the chosen files. */
export function choose(multiple = true) {
  return new Promise((resolve) => {
    const input = h('input', { type: 'file', accept, multiple, onchange: () => resolve([...input.files]), oncancel: () => resolve([]) });
    input.click();
  });
}

/**
 * The upload window.
 * fixed: { target, collection, category, replace, done } – set by the page; otherwise the owner chooses.
 */
export function openUpload(fixed = null, files = []) {
  const settings = () => (fixed ? { ...fixed } : { ...options });
  const take = (list) => { if (list.length) enqueue(fixed?.replace ? list.slice(0, 1) : list, settings()); };
  if (panel) { panel.d.close(undefined, true); }
  const multiple = !fixed?.replace;

  const drop = h('div.drop', {
    ondragover: (e) => { e.preventDefault(); drop.classList.add('is-over'); },
    ondragleave: () => drop.classList.remove('is-over'),
    ondrop: (e) => { e.preventDefault(); e.stopPropagation(); drop.classList.remove('is-over'); take([...e.dataTransfer.files]); },
  }, icon('upload'), h('strong', multiple ? 'Drop your photographs here' : 'Drop the new picture here'), h('span.muted.small', 'Upload the original once. Thumbnail, medium and large versions are made automatically.'),
  button(multiple ? 'Choose files' : 'Choose a file', '', async () => take(await choose(multiple)), 'primary'));

  const colls = { '': 'No collection', ...Object.fromEntries((state.collections || []).map((c) => [c.slug, c.title + (c.status === 'published' ? '' : ` (${c.status})`)])) };
  const cats = { '': 'No category', ...Object.fromEntries((state.categories || []).map((c) => [c.slug, c.label])) };
  if (!(options.collection in colls)) options.collection = '';
  if (!(options.category in cats)) options.category = '';
  const more = h('div.grid2', { hidden: options.target === 'library' }, field('Collection', select(colls, options.collection, (v) => { options.collection = v; })), field('Category', select(cats, options.category, (v) => { options.category = v; })));
  const list = h('ul.jobs');
  const foot = h('div.pane-foot');
  const d = dialog('box.box--wide', [
    h('div.pane-head', h('h2', fixed?.replace ? 'Replace picture' : 'Upload images'), iconButton('Close', 'x', () => d.close())),
    h('div.pane-body', h('div.stack',
      !boot.images.engine && h('p.notice.notice--error', 'This server cannot process images. Ask the hosting support to enable the PHP extension “gd” (or “imagick”). Uploading works as soon as it is on.'),
      !fixed && h('div.stack', field('After uploading', select({ draft: 'Add to the gallery as draft (visible to me only)', published: 'Add to the gallery and publish at once', library: 'Keep in the Media Library only' }, options.target, (v) => { options.target = v; more.hidden = v === 'library'; })), more),
      drop, list)),
    foot,
  ], { label: 'Upload images', onclose: () => { panel = null; draw(); } });
  panel = { d, list, foot };
  draw();
  take(files);
}

/** Files dropped anywhere on the page open the upload window. */
export function dropAnywhere(fixed = () => null) {
  addEventListener('dragover', (e) => { if (e.dataTransfer?.types.includes('Files')) e.preventDefault(); });
  addEventListener('drop', (e) => {
    if (!e.dataTransfer?.files.length) return;
    e.preventDefault();
    if (!document.querySelector('dialog[open]')) openUpload(fixed(), [...e.dataTransfer.files]);
  });
}
