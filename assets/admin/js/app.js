/* Owner panel: menu, then the module of the page. */
import { boot, empty, fill, h, site } from './lib.js';
import { dropAnywhere, openUpload } from './upload.js';

const root = document.documentElement;
const side = document.getElementById('side');
const opener = document.querySelector('[data-menu="open"]');
const fold = document.querySelector('[data-menu="fold"]');
const main = document.getElementById('main');

const setFold = (on) => { root.classList.toggle('is-folded', on); fold.setAttribute('aria-expanded', String(!on)); fold.title = on ? 'Expand menu' : 'Collapse menu'; };
setFold(localStorage.getItem('mg-menu') === 'folded');
const setMenu = (open) => {
  root.classList.toggle('menu-open', open);
  opener.setAttribute('aria-expanded', String(open));
  document.querySelector('.stage').inert = open;
  if (open) side.querySelector('[aria-current]')?.focus(); else opener.focus({ preventScroll: true });
};
document.addEventListener('click', (e) => {
  const what = e.target.closest('[data-menu]')?.dataset.menu;
  if (what === 'fold') { const on = !root.classList.contains('is-folded'); setFold(on); localStorage.setItem('mg-menu', on ? 'folded' : ''); }
  if (what === 'open') setMenu(true);
  if (what === 'close') setMenu(false);
  if (e.target.closest('[data-upload]')) openUpload();
});
addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('menu-open')) setMenu(false); });
matchMedia('(min-width: 981px)').addEventListener('change', (e) => { if (e.matches && root.classList.contains('menu-open')) setMenu(false); });
document.querySelector('[data-logout]').addEventListener('submit', (e) => { e.target.csrf.value = boot.csrf; });
dropAnywhere();

const pages = { dashboard: 'dashboard', media: 'media', gallery: 'gallery', collections: 'collections', backup: 'backup', account: 'account' };
const settings = ['homepage', 'about', 'contact', 'appearance', 'branding', 'motion', 'navigation', 'footer', 'seo', 'website', 'gallery-page', 'collections-page'];
const file = pages[boot.page] || (settings.includes(boot.page) ? 'settings' : null);
if (file) {
  try { (await import(`./pages/${file}.js`)).default(main); } catch (e) {
    console.error(e);
    fill(main, h('p.notice.notice--error', 'This page could not be shown. Please reload it. If that does not help, all files of the website may not have been uploaded.'));
  }
} else fill(main, h('div.card', empty('search', 'Page not found', 'This page of the owner panel does not exist.', h('a.btn', { href: site('admin/') }, 'To the dashboard'))));
