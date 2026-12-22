# THE ART HOUSE

Online art exhibition (formerly Motion Gallery) — HTML5, CSS3, vanilla JS, PHP 8.x, JSON content, GSAP + ScrollTrigger.
Runs on ordinary shared hosting: no VPS, no Node.js server, no MySQL. See `BUILD_STATUS.md` for progress.

## Run locally
```powershell
php -c dev/php.ini -S 127.0.0.1:8080 -t . router.php
```
Open http://localhost:8080 — pages: `/gallery` · `/collections` · `/collections/<slug>` · `/image/<id>` · `/about` · `/contact`

## Admin panel (Phase 04)
Owner panel at **http://localhost:8080/admin** (not linked from the public site). Guides in Bangla: `ADMIN_GUIDE_BN.md`, `IMAGE_UPLOAD_GUIDE_BN.md`, `BACKUP_GUIDE_BN.md`.

* **First owner account:** run `php -c dev/php.ini tools/admin-setup.php`, open `/admin`, enter the one-time setup key, choose username + password there. On shared hosting open `/admin` once, then read `setup-key.txt` in the private folder with the File Manager. The key stops working once the account exists. Forgot the password: `tools/admin-setup.php --reset` (content stays).
* **Private folder** (outside the web root): `config paths.private`, else a folder next to the site called `<site folder>-private`, else `storage/private` (blocked by `.htaccess`). It holds the account (bcrypt hash only), sessions/throttle, originals, generated versions, drafts, activity, document history (20 versions) and backups. Never upload or share it.
* **Everything is editable** in the panel: media library (chunked multi-upload, queue, retry, replace, delete), gallery (texts, order by drag or keyboard, bulk actions, publish/draft), collections, homepage sections and hero slides, about, contact, branding/logos, appearance (validated colours, fonts, columns, live preview), animation, navigation, footer, SEO + canonical domain, backup/restore, account.
* **Images:** one original → WebP versions at 2400 / 1200 / 480 px long edge (never enlarged, EXIF orientation fixed, metadata removed). GD or Imagick required. Only published pictures are copied to `uploads/media/`.
* **Drafts and preview:** settings pages have Save draft · Preview (owner only, `admin/preview.php`) · Publish changes. Drafts never appear in public pages, JSON, image URLs or the sitemap.
* **Writes** are locked (`flock`), atomic (temp file + rename) and conflict-checked (revision ids).
* Sample statistics, quotes and contact facts are flagged `demo` / `site.samples` and hidden from visitors until the owner confirms or replaces them.
* `/sitemap.xml` and `/robots.txt` are generated (`sitemap.php`, `robots.php`).

## Search
Header search button on every page (also `/` or Ctrl+K): instant results from `/search?format=index` (published pictures, collections, subjects, menu pages; never drafts), Enter opens `/search?q=…` (server-rendered, `noindex`, works without JS, pictures open in the viewer). The gallery page (`?q=`) and the collections page have their own instant search fields. Settings: admin › Navigation › Search, and the page-text settings of Gallery / Collections. Code: `includes/classes/Search.php`, `search.php`, `includes/components/search-panel.php`, `assets/js/modules/search.js`.

## Edit content
All text lives in `data/*.json`. The admin panel edits the same files; editing them by hand still works.

| File | Controls |
|------|----------|
| `site.json` | Name, tagline, email, phone, WhatsApp, Facebook, Instagram, address, Google Maps link (empty = hidden) |
| `navigation.json` | Header / footer links |
| `hero.json` | Hero title, slides (title, place, year, tone, image) |
| `collections.json` | Collections: name, description, cover, page heading. Image counts are automatic |
| `gallery.json` | Categories and every image (title, category, collection, year, image) |
| `about.json` / `contact.json` | Text of the About and Contact pages |
| `frames.json` | "Selected frames" grid |
| `home.json` | Marquee, manifesto, feature, approach, about + stats, quotes, CTA |

* `*word*` inside a string becomes amber accent text. Raw HTML is always escaped.
* **Adding a real photo:** use the admin panel (Upload). By hand: put it in `uploads/` and set `"image": "uploads/my-photo.jpg"`. Leave `""` to keep the CSS placeholder.
* Placeholder look: `tone` = ember · dusk · ocean · forest · mono · rose · gold · ice; `shape` = horizon · orb · arch · stripes · diagonal.

* **New collection:** add an item with a unique `slug` to `collections.json`, then use that slug as `collection` on images in `gallery.json`. The page appears at `/collections/<slug>`.
### Image fields (`gallery.json`)
Only `id` is needed; everything else is optional and hidden while empty. Never change an `id` after sharing its link.

| Field | Meaning |
|-------|---------|
| `id` | Permanent id, used in `/image/<id>` |
| `title`, `description`, `artist`, `year`, `location`, `dimensions`, `copyright`, `alt` | Shown in the viewer's information panel when filled in |
| `category`, `collection` | Slugs of the category and collection |
| `image` | One file, e.g. `uploads/my-photo.jpg`. Enough on its own |
| `thumb`, `medium`, `large` | Optional smaller / larger versions with the same proportions (about 480, 1200 and 2400 px wide) |
| `original` | Private file in `storage/originals/`. Never served or linked |
| `order` | Number; lower comes first. Without it the position in the file counts |
| `featured` | `true` = preferred cover of its collection |
| `visibility` | `published` (or empty), `draft`, `hidden`. Also works on collections |
| `created` | Date, for the admin panel |

### Fullscreen viewer
Click an image. Keys: ← → previous / next · Esc close · Space slideshow · F fullscreen · I information · Z zoom · H hide controls.
Touch: swipe, pinch, double-tap, drag. The viewer follows the active category filter.

* GSAP is self-hosted in `assets/vendor/` (`assets.gsap_source` in `config/app.php`: `local` or `cdn`).

## Deploy (shared hosting)
Upload everything to `public_html/` (or a sub-folder). Needs PHP 8.1+ and Apache `mod_rewrite`.
Copy `config/local.example.php` → `config/local.php` and set `site_url` if needed.
PHP extensions: `gd` (or `imagick`) for images, `zip` for backups, `fileinfo`. `uploads/` must be writable. Then create the owner account as described above.

## Tests
```powershell
php -c dev/php.ini tests/run.php
php -c dev/php.ini tests/smoke.php http://127.0.0.1:8080
php -c dev/php.ini tests/viewer.php
php -c dev/php.ini tests/admin.php
```
`viewer.php` (port 8096) and `admin.php` (port 8097) make their own temporary copy of the site with generated images and a random test account, and delete it afterwards. They never touch `data/`, `uploads/` or the real private folder. `admin.php` walks through all 18 admin workflows (setup, login, upload, versions, collections, publish, viewer, replace, reorder, hero, branding, contact, drafts, backup + restore, restart, access control).
`run.php` and `smoke.php` read the live `data/` files: after the owner changes content in the panel, counts they print change with it.

## Design and content notes

* Fonts are self-hosted: Cormorant Garamond (logo, headings) and DM Sans (text). Playfair Display and Inter remain as optional choices in the admin panel.
* `data/artists.json` and `data/exhibitions.json` are optional. Their sections stay hidden until real entries are published.
* Entries marked `"demo": true` are visible in the admin panel and preview only.
