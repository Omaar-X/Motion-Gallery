/* Small tools shared by all pages of the owner panel. */

export const boot = JSON.parse(document.getElementById('boot').textContent);

/** Live data of the page (library, images, collections, …). update() merges an answer of the server and tells the page. */
export const state = { ...boot.data };
export function update(answer) {
  for (const key of ['library', 'images', 'collections', 'categories', 'backups', 'account']) {
    if (key in answer) state[key] = answer[key];
  }
  document.dispatchEvent(new Event('mg:data'));
}

/* ------------------------------------------------------------------ DOM */

/** h('button.btn', { type: 'button', onclick }, 'Text', child, …). Text is always text, never HTML. */
export function h(spec, props, ...kids) {
  const [tag, ...classes] = spec.split('.');
  const el = document.createElement(tag || 'div');
  if (classes.length) el.className = classes.join(' ');
  if (props instanceof Node || Array.isArray(props) || typeof props !== 'object' || props === null) { kids.unshift(props); props = {}; }
  if (tag === 'button' && !('type' in props)) el.type = 'button';
  for (const [k, v] of Object.entries(props)) {
    if (v === undefined || v === null || v === false) continue;
    if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
    else if (k === 'class') el.classList.add(...String(v).split(' ').filter(Boolean));
    else if (k === 'style') Object.assign(el.style, v);
    else if (k === 'value' || k === 'checked') el[k] = v;
    else el.setAttribute(k, v === true ? '' : v);
  }
  add(el, kids);
  return el;
}
function add(el, kids) {
  for (const kid of kids.flat(Infinity)) if (kid !== null && kid !== undefined && kid !== false && kid !== '') el.append(kid);
}
export function fill(el, ...kids) { el.replaceChildren(); add(el, kids); return el; }

export function icon(name) {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  svg.setAttribute('class', 'i');
  svg.setAttribute('aria-hidden', 'true');
  const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
  use.setAttribute('href', `#i-${name}`);
  svg.append(use);
  return svg;
}
export const button = (label, symbol, onclick, kind = '') => h(`button.btn${kind && kind.split(' ').map((k) => `.btn--${k}`).join('')}`, { onclick }, symbol && icon(symbol), label && h('span', label));
export const iconButton = (label, symbol, onclick, kind = '') => h(`button.icon-button${kind && `.icon-button--${kind}`}`, { onclick, 'aria-label': label, title: label }, icon(symbol));
export const tag = (text, kind = '') => h(`span.tag${kind && `.tag--${kind}`}`, text);

let counter = 0;
export const uid = (p = 'f') => `${p}${++counter}`;

/** Labelled form row. */
export function field(label, control, { help, full, extra } = {}) {
  const input = control.matches?.('input,select,textarea') ? control : control.querySelector?.('input,select,textarea');
  const id = input ? (input.id ||= uid()) : null;
  return h(`div.field${full ? '.is-full' : ''}`, h(id ? 'label.field__label' : 'div.field__label', id ? { for: id } : {}, label, extra), control, help && h('small.field__help', help));
}
export function toggle(label, checked, onchange) {
  const input = h('input', { type: 'checkbox', role: 'switch', checked, onchange: () => onchange?.(input.checked) });
  const el = h('label.switch', input, h('span', label));
  el.input = input;
  return el;
}
export function select(options, value, onchange, props = {}) {
  const el = h('select.input', { onchange: () => onchange?.(el.value), ...props }, Object.entries(options).map(([v, l]) => h('option', { value: v }, l)));
  el.value = value;
  return el;
}

/* ------------------------------------------------------------- pictures */

export const site = (path = '') => `${boot.base}/${path.replace(/^\//, '')}`;
export const src = (path) => site(`admin/media.php?p=${encodeURIComponent(path)}`);

/** Thumbnail, or a plain coloured field when there is no picture yet. */
export function pic(path, { tone = 'mono', contain = false, note = '' } = {}) {
  if (!path) return h('span.pic.pic--none', { class: `pic--${tone}` }, note);
  const box = h(`span.pic${contain ? '.pic--contain' : ''}`);
  let tries = 0;
  // A busy server can drop a request now and then: try once more before calling the picture missing.
  const img = h('img', { src: src(path), alt: '', loading: 'lazy', decoding: 'async', draggable: 'false', onerror: () => {
    if (tries++ === 0) setTimeout(() => { img.src = `${src(path)}&again=1`; }, 1200);
    else box.replaceWith(pic('', { tone, note: 'Missing' }));
  } });
  box.append(img);
  return box;
}
/** Small version that belongs to a stored path. */
export const small = (path) => (/^uploads\/media\/.+-large\.[a-z]+$/.test(path) ? path.replace(/-large\.([a-z]+)$/, '-thumb.$1') : path);
export const assetOf = (path) => (state.library || []).find((a) => a.path === path) || null;
/** Best path for a thumbnail: very small pictures have no thumb version. */
export function thumbOf(path) {
  const a = path && assetOf(path);
  return a ? a.thumb : path;
}

/* ----------------------------------------------------------------- text */

export const bytes = (n) => { let i = 0; while (n >= 1024 && i < 3) { n /= 1024; i++; } return `${i && n < 100 ? Math.round(n * 10) / 10 : Math.round(n)} ${['B', 'KB', 'MB', 'GB'][i]}`; };
export const date = (iso, time = true) => { const d = new Date(iso); return Number.isNaN(+d) ? '–' : d.toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', ...(time ? { hour: '2-digit', minute: '2-digit' } : {}) }); };
export const many = (n, one, more = `${one}s`) => `${n} ${n === 1 ? one : more}`;
export const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
export const clone = (v) => (v === undefined ? v : JSON.parse(JSON.stringify(v)));
export const dig = (o, path) => path.split('.').reduce((v, k) => (v === null || v === undefined ? undefined : v[k]), o);
export function put(o, path, value) {
  const keys = path.split('.');
  const last = keys.pop();
  let at = o;
  for (const k of keys) at = at[k] = at[k] && typeof at[k] === 'object' && !Array.isArray(at[k]) ? at[k] : {};
  at[last] = value;
}
export const say = (text) => { const el = document.getElementById('live'); el.textContent = ''; setTimeout(() => { el.textContent = text; }, 30); };

/* --------------------------------------------------------------- server */

export class ApiError extends Error {
  constructor(message, status, fields = {}) { super(message); this.status = status; this.fields = fields; }
}
let pending = 0;
function busy(step) {
  pending += step;
  document.getElementById('busy').classList.toggle('is-on', pending > 0);
}

/** After a new sign-in in another tab: fetch the new token, so nothing typed here is lost. */
export async function refreshToken() {
  try {
    const html = await (await fetch(site('admin/account'), { cache: 'no-store', credentials: 'same-origin' })).text();
    const data = new DOMParser().parseFromString(html, 'text/html').getElementById('boot');
    if (!data) return false;
    boot.csrf = JSON.parse(data.textContent).csrf;
    return true;
  } catch { return false; }
}

export async function api(action, body = {}, retry = true) {
  busy(1);
  try {
    let res;
    try {
      res = await fetch(site(`admin/api.php?do=${action}`), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': boot.csrf }, body: JSON.stringify(body) });
    } catch { throw new ApiError('No connection to the server. Please check the internet and try again.', 0); }
    const data = await res.json().catch(() => null);
    if (data?.ok) { if (data.csrf) boot.csrf = data.csrf; return data; }
    if (retry && (res.status === 401 || res.status === 419)) {
      if (await refreshToken() || await signIn()) return await api(action, body, false);
    }
    throw new ApiError(data?.error || `The server answered with an error (${res.status}).`, res.status, data?.fields || {});
  } finally { busy(-1); }
}

/** Run a server action from a button: button is off meanwhile, success and errors are shown. */
export async function act(btn, work, done) {
  if (btn) btn.disabled = true;
  try {
    const answer = await work();
    if (done) toast(done);
    return answer ?? true;
  } catch (e) {
    fail(e);
    return null;
  } finally { if (btn) btn.disabled = false; }
}
export function fail(e) {
  if (!(e instanceof ApiError)) console.error(e);
  toast(e instanceof ApiError ? e.message : 'Something went wrong in the browser. Please reload the page.', 'error');
}

/* -------------------------------------------------------------- messages */

export function toast(text, kind = 'ok') {
  const box = document.getElementById('toasts');
  const el = h(`div.toast.toast--${kind}`, icon(kind === 'ok' ? 'check' : 'x'), h('p', text), iconButton('Close', 'x', () => el.remove()));
  if (box.children.length > 3) box.firstElementChild.remove();
  // Inside the top-most dialog: a modal dialog covers everything else.
  const host = [...document.querySelectorAll('dialog[open]')].pop() || document.body;
  if (box.parentElement !== host) host.append(box);
  box.append(el);
  setTimeout(() => el.remove(), kind === 'ok' ? 4500 : 12000);
}

/** Show a page of the website with the drafts. win was opened at the click; if the browser blocked it, offer a link to click. */
export function openPreview(win, to) {
  const url = site(`admin/preview.php?on=1&to=${encodeURIComponent(to)}`);
  if (win) { win.location = url; return; }
  toast(h('span', 'The draft is saved. Your browser blocked the new window: ', h('a', { href: url, target: '_blank', rel: 'noopener' }, 'open the preview'), '.'), 'ok');
}

/** Modal window. Returns { el, close }. onclose(value) runs once; guard() may keep it open. */
export function dialog(kind, content, { onclose, guard, label } = {}) {
  const from = document.activeElement;
  const el = h(`dialog.${kind}`, label ? { 'aria-label': label } : {}, content);
  let result;
  const close = async (value, force = false) => {
    if (!force && guard && !(await guard())) return;
    result = value;
    el.close();
  };
  el.addEventListener('cancel', (e) => { if (e.target === el) { e.preventDefault(); close(undefined); } });
  el.addEventListener('close', (e) => {
    if (e.target !== el) return;
    const toasts = document.getElementById('toasts');
    if (el.contains(toasts)) document.body.append(toasts);
    el.remove();
    onclose?.(result);
    if (from?.isConnected) from.focus();
  });
  document.body.append(el);
  el.showModal();
  return { el, close };
}

/** Question with two answers. `word` = the text that must be typed first (dangerous actions). */
export function ask({ title, text, ok = 'OK', cancel = 'Cancel', danger = false, word = '', body = null }) {
  return new Promise((resolve) => {
    const yes = button(ok, '', () => d.close(true), danger ? 'danger' : 'primary');
    const typed = word && h('input.input', { autocomplete: 'off', spellcheck: 'false', oninput: () => { yes.disabled = typed.value.trim().toUpperCase() !== word; } });
    if (word) yes.disabled = true;
    const d = dialog('box', h('div.box__body', h('h2', title), text && h('p', text), body, word && field(`Type ${word} to continue`, typed), h('div.row.row--end', cancel && button(cancel, '', () => d.close(false)), yes)),
      { label: title, onclose: (v) => resolve(v === true) });
    (typed || yes).focus();
  });
}

let asking = null;
/** Session over: sign in again in a second tab and continue here. */
function signIn() {
  asking ||= new Promise((resolve) => {
    const go = button('I have signed in', '', async () => {
      go.disabled = true;
      if (await refreshToken()) d.close(true); else { toast('You are not signed in yet.', 'error'); go.disabled = false; }
    }, 'primary');
    const d = dialog('box', h('div.box__body', h('h2', 'Please sign in again'), h('p', 'You were signed out for safety. Nothing you typed is lost: sign in in a new tab, come back here and continue.'),
      h('div.row.row--end', button('Cancel', '', () => d.close(false)), h('a.btn', { href: site('admin/'), target: '_blank', rel: 'opener' }, 'Open sign-in'), go)), { label: 'Please sign in again', onclose: (v) => { asking = null; resolve(v === true); } });
  });
  return asking;
}

/* ------------------------------------------------------- unsaved changes */

const guards = new Set();
/** Register a function that tells whether something is unsaved. Returns the function that removes it again. */
export function keep(isDirty) { guards.add(isDirty); return () => guards.delete(isDirty); }
addEventListener('beforeunload', (e) => { if ([...guards].some((g) => g())) { e.preventDefault(); e.returnValue = ''; } });

export const empty = (symbol, title, text, ...actions) => h('div.empty', icon(symbol), h('h3', title), text && h('p', text), actions.length > 0 && h('div.row', actions));
