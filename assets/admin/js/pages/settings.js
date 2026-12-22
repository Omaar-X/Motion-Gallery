/* All settings pages. Appearance and branding also show the result at once. */
import { act, api, ask, boot, button, bytes, debounce, fill, h, icon, iconButton, many, pic, site, src, state, tag } from '../lib.js';
import { mountForm } from '../form.js';

export default function page(root) {
  const start = state.form;
  if (boot.page === 'appearance') return appearance(root, start);
  if (boot.page === 'branding') return branding(root, start);
  const extra = { before: null, after: null };
  if (boot.page === 'gallery-page') extra.before = back('gallery', 'Gallery Manager');
  if (boot.page === 'collections-page') extra.before = back('collections', 'Collections');
  if (boot.page === 'motion') extra.before = resetCard('Animation settings are at their original values again.', () => ui);
  if (boot.page === 'seo') extra.after = seoLists();
  if (boot.page === 'website') extra.after = server();
  if (boot.page === 'contact') extra.before = h('p.notice', 'Only fill in what is true. Example data stays hidden on the live website until you replace or confirm it.');
  root.classList.add('stack');
  const ui = mountForm(root, start, extra);
}

const back = (to, name) => h('p', h('a.linkish', { href: site(`admin/${to}`) }, `Back to ${name}`));

function resetCard(done, ui) {
  const btn = button('Restore original values', 'refresh', async () => {
    if (await ask({ title: 'Restore the original design?', text: 'The values on this page go back to how the website was delivered, at once and for all visitors. Texts and pictures are not touched.', ok: 'Restore', danger: true })) act(btn, async () => ui().take(await api('form.reset', { page: boot.page })), done);
  }, 'small ghost');
  return h('div.row.row--end', btn);
}

/* ----------------------------------------------------------- appearance */

function appearance(root, start) {
  let applied = [];
  let vars = {};
  let width = innerWidth < 700 ? 390 : 1280;
  const frame = h('iframe', { src: site('gallery'), title: 'Live preview of the website', onload: () => paint() });
  const stage = h('div.viewport__frame', frame);
  const show = { '': 'Homepage', gallery: 'Gallery', collections: 'Collections', about: 'About', contact: 'Contact' };
  const pages = h('select.input.input--slim', { 'aria-label': 'Page in the preview', onchange: () => { frame.src = site(pages.value); } }, Object.entries(show).map(([v, l]) => h('option', { value: v }, l)));
  pages.value = 'gallery';
  const sizes = [['Computer', 'desktop', 1280], ['Phone', 'phone', 390]].map(([l, i, w]) => { const b = iconButton(l, i, () => { width = w; fit(); }); b.mg = w; return b; });
  const fit = () => {
    const k = Math.min(1, stage.clientWidth / width);
    Object.assign(frame.style, { width: `${width}px`, height: `${stage.clientHeight / k}px`, transform: `scale(${k})` });
    // A scaled frame keeps its full layout width: pull it back into the middle.
    frame.style.margin = `0 ${-(width - stage.clientWidth) / 2 * (width > stage.clientWidth ? 1 : 0)}px`;
    for (const b of sizes) b.setAttribute('aria-pressed', String(b.mg === width));
  };
  const paint = () => {
    const el = frame.contentDocument?.documentElement;
    if (!el) return;
    for (const k of applied) el.style.removeProperty(k);
    // Neutralise saved values first: a setting that is back at its default has no variable of its own.
    applied = Object.keys(vars);
    for (const [k, v] of Object.entries(vars)) el.style.setProperty(k, v);
  };
  const ask4vars = debounce(async (values) => {
    try { vars = (await api('appearance.vars', { values })).vars; paint(); } catch { /* invalid colour while typing */ }
  }, 180);

  const left = h('div.stack');
  const view = h('div.viewport.card', h('div.card__head', h('h2', 'Live preview'), h('div.row', pages, sizes)), stage);
  fill(root, h('div.split', left, view));
  const ui = mountForm(left, start, { onchange: (v) => ask4vars({ ...v }), before: h('div.stack', h('p.notice', 'Nothing changes on the website until you press “Publish changes”.'), resetCard('The original design is back.', () => ui)) });
  new ResizeObserver(fit).observe(stage);
  fit();
}

/* ------------------------------------------------------------- branding */

function branding(root, start) {
  const box = h('div.grid2');
  const card = h('section.card', h('div.card__head', h('h2', 'How it looks')), h('div.card__body', box));
  const logo = (v, path, w) => {
    const el = h('div.image-field__box.has-image', { style: { justifyItems: 'start', padding: '0 20px', maxWidth: '100%', aspectRatio: 'auto', height: '130px', background: '#f7ede3' } });
    if (path) el.append(h('img', { src: src(path), alt: '', style: { width: `${w}px`, height: 'auto', maxHeight: '110px', objectFit: 'contain' } }));
    else el.append(h('span', { style: { font: '400 17px/1.2 "Playfair Display", serif', letterSpacing: '.02em', color: '#24201c', textTransform: 'uppercase' } }, (v['site:wordmark'] || []).join(' ')));
    return el;
  };
  const view = (title, el) => h('div.stack', { style: { gap: '8px' } }, h('p.small.muted', title), el);
  root.classList.add('stack');
  mountForm(root, start, { after: card, onchange: (v) => fill(box,
    view(`Header, computer${v['branding:logo'] ? ` · ${v['branding:width_desktop']} px` : ' · text logo'}`, logo(v, v['branding:logo'], v['branding:width_desktop'])),
    view(`Header, phone${v['branding:logo_mobile'] || v['branding:logo'] ? ` · ${v['branding:width_mobile']} px` : ' · text logo'}`, logo(v, v['branding:logo_mobile'] || v['branding:logo'], v['branding:width_mobile'])),
    view('Browser tab', h('div.row', { style: { padding: '9px 14px', borderRadius: '9px 9px 0 0', background: '#2a2622' } }, h('img', { src: v['branding:favicon'] ? src(v['branding:favicon']) : site('assets/img/favicon.svg'), alt: '', width: 16, height: 16 }), h('span.small', v['site:name']))),
    view('Shared link', h('div.card', { style: { overflow: 'hidden', maxWidth: '320px' } }, h('span.pic', { style: { aspectRatio: '1200/630' } }, v['site:og_image'] ? h('img', { src: src(v['site:og_image']), alt: '' }) : null), h('div', { style: { padding: '9px 12px' } }, h('strong.small', v['site:name']), h('div.small.muted', v['site:tagline'] || ''))))) });
}

/* ------------------------------------------------- SEO of single entries */

function seoLists() {
  const has = (x) => (Object.keys(x.seo || {}).length ? tag('Own texts', 'amber') : tag('Automatic'));
  const line = (href, thumb, tone, name, x) => h('div.line', pic(thumb, { tone }), h('a.line__open', { href }, h('span.tile__name', name)), h('div.line__side', has(x), h('a.btn.btn--small', { href }, 'Edit')));
  const imgs = state.images;
  let more = false;
  const list = h('div.rows');
  const draw = () => fill(list, (more ? imgs : imgs.slice(0, 8)).map((i) => line(site(`admin/gallery?edit=${i.id}&part=seo`), i.thumb, i.tone, i.title || i.id, i)), !more && imgs.length > 8 && h('div.line', button(`Show all ${imgs.length}`, '', () => { more = true; draw(); }, 'small')));
  draw();
  return h('div.stack', h('section.card', h('div.card__head', h('h2', 'Collections'), h('span.small.muted', 'Title, text and picture for search and sharing')), h('div.card__body', state.collections.length ? h('div.rows', state.collections.map((c) => line(site(`admin/collections?edit=${c.slug}&part=seo`), c.cover, c.tone, c.title, c))) : h('p.muted', 'No collections yet.'))),
    h('section.card', h('div.card__head', h('h2', 'Images'), h('span.small.muted', 'Including the alternative text')), h('div.card__body', imgs.length ? list : h('p.muted', 'No images yet.'))),
    h('p.small.muted', 'The sitemap for search engines is made automatically: ', h('a.linkish', { href: site('sitemap.xml'), target: '_blank' }, 'sitemap.xml')));
}

/* --------------------------------------------------------------- server */

function server() {
  const s = state.server;
  const yes = (ok, text) => h('span', { style: { color: ok ? 'var(--green)' : 'var(--red)' } }, text || (ok ? 'Available' : 'Missing'));
  const row = (k, v) => h('div', h('dt', k), h('dd', v));
  const f = s.images;
  return h('div.stack', h('section.card', h('div.card__head', h('h2', 'Texts of the overview pages')), h('div.card__body.row', h('a.btn', { href: site('admin/gallery-page') }, 'Gallery page texts'), h('a.btn', { href: site('admin/collections-page') }, 'Collections page texts'))),
    h('section.card', h('div.card__head', h('h2', 'This server')), h('div.card__body', h('dl.facts',
      row('PHP', s.php), row('Image processing', f.engine ? yes(true, `${f.engine}: ${['jpeg', 'png', 'webp', 'avif'].filter((k) => f[k]).join(', ').toUpperCase()}`) : yes(false)), row('ZIP for backups', yes(s.zip)),
      row('Memory for PHP', s.memory), row('Free disk space', s.free ? bytes(s.free) : 'unknown'), row('Encrypted connection (HTTPS)', s.local ? 'not needed on this computer' : yes(s.https, s.https ? 'Yes' : 'No – please switch on SSL at your hosting')),
      row('Private folder', h('code', s.private)))),
    (s.inside || !f.engine || !s.zip) && h('div.card__body', { style: { paddingTop: 0 } }, h('div.stack',
      s.inside && h('p.notice.notice--amber', 'The private folder is inside the website folder. It is protected by .htaccess, but a place next to the website folder is safer. See README, “Private folder”.'),
      !f.engine && h('p.notice.notice--error', 'Uploads need the PHP extension “gd” or “imagick”. Switch it on in the PHP settings of your hosting panel.'),
      !s.zip && h('p.notice.notice--error', 'Backups need the PHP extension “zip”. Switch it on in the PHP settings of your hosting panel.')))));
}
