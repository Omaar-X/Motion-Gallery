<?php
/**
 * Template helpers. All output helpers return ESCAPED strings.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

/** Tones and shapes of the CSS placeholders (components.css). */
const MEDIA_TONES  = ['ember', 'dusk', 'ocean', 'forest', 'mono', 'rose', 'gold', 'ice'];
const MEDIA_SHAPES = ['horizon', 'orb', 'arch', 'stripes', 'diagonal'];

/** HTML-escape a value for output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Escape text, then turn *word* into <em>word</em>. Lets content editors add
 * accent-colour emphasis in JSON without ever being able to inject real HTML.
 */
function rich(mixed $text): string
{
    $safe = e($text);
    return (string) preg_replace('/\*([^*\n]+)\*/u', '<em>$1</em>', $safe);
}

/**
 * Section labels: a leading counter like "(03) " is left out, so a label written as "(03) About" shows as "About".
 * (The numbered labels read as a template; the owner asked for plain labels.)
 */
function numbered(mixed $label): string
{
    return (string) preg_replace('/^\(\d{1,3}\)\s*/', '', (string) $label);
}

/** Plain-text version of rich() (asterisks removed) for <title>, aria-label etc. */
function plain(mixed $text): string
{
    return trim((string) str_replace('*', '', (string) $text));
}

/** Sub-folder the site lives in ('' when served from the web root). */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $configured = Config::get('base_path');
    if (is_string($configured)) {
        return $base = rtrim($configured, '/');
    }

    $doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $root = realpath(MG_ROOT);
    if ($doc === false || $root === false) {
        return $base = '';
    }

    $doc  = rtrim(str_replace('\\', '/', $doc), '/');
    $root = rtrim(str_replace('\\', '/', $root), '/');
    if (strcasecmp($doc, $root) === 0) {
        return $base = '';
    }
    if (stripos($root, $doc . '/') === 0) {
        return $base = substr($root, strlen($doc));
    }
    return $base = '';
}

/** Build a site-relative URL. External, mailto:, tel: and #hash links pass through. */
function url(string $path = ''): string
{
    if ($path === '' || $path === '/') {
        return base_path() . '/';
    }
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\#)#i', $path)) {
        return $path;
    }
    return base_path() . '/' . ltrim($path, '/');
}

/** Absolute URL of the site (scheme + host + sub-folder), no trailing slash. */
function site_url(): string
{
    $configured = Config::get('site_url');
    if (is_string($configured) && $configured !== '') {
        return rtrim($configured, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[a-z0-9.\-]+(?::\d{1,5})?$/i', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https' : 'http') . '://' . $host . base_path();
}

/** Versioned asset URL (cache-busts on file change). e.g. asset('css/base.css') */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = MG_ROOT . '/assets/' . $path;
    $v    = is_file($file) ? (string) filemtime($file) : MG_VERSION;
    return url('assets/' . $path) . '?v=' . $v;
}

/** CSP nonce for inline <script> tags. */
function csp_nonce(): string
{
    return Security::nonce();
}

/**
 * Render includes/components/{name}.php with $vars exposed as local variables.
 * Component names are restricted to [a-z0-9-] so they can never traverse paths.
 *
 * @param array<string, mixed> $vars
 */
function component(string $name, array $vars = []): void
{
    if (!preg_match('/^[a-z0-9-]+$/', $name)) {
        throw new InvalidArgumentException('Invalid component name.');
    }
    $file = MG_ROOT . '/includes/components/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("Component not found: {$name}");
    }
    (static function (string $__file, array $__vars): void {
        extract($__vars, EXTR_SKIP);
        include $__file;
    })($file, $vars);
}

/** Zero-padded index: pad(3) => "03". */
function pad(int $n, int $len = 2): string
{
    return str_pad((string) $n, $len, '0', STR_PAD_LEFT);
}

/** Allow only values from a fixed list; otherwise return the fallback. */
function pick(mixed $value, array $allowed, string $fallback): string
{
    return is_string($value) && in_array($value, $allowed, true) ? $value : $fallback;
}

/** Accepts "4/5", "16 / 9", "1.5" and returns a safe CSS aspect-ratio value. */
function safe_ratio(mixed $value, string $fallback = '3/2'): string
{
    $v = trim((string) $value);
    if (preg_match('/^(\d{1,5}(?:\.\d+)?)\s*\/\s*(\d{1,5}(?:\.\d+)?)$/', $v, $m)) {
        return $m[1] . '/' . $m[2];
    }
    if (preg_match('/^\d{1,2}(?:\.\d+)?$/', $v)) {
        return $v;
    }
    return $fallback;
}

/** "4/5" => 0.8, limited to sensible proportions. */
function ratio_value(mixed $ratio, float $fallback = 1.5): float
{
    [$w, $h] = array_map('floatval', explode('/', safe_ratio($ratio, '0/1')) + [1 => 1]);
    return $w > 0 && $h > 0 ? round(min(max($w / $h, 0.05), 20), 5) : $fallback;
}

/** Allow only safe link targets (site-relative, http(s), mailto, tel, #hash). */
function safe_href(mixed $href): string
{
    $h = trim((string) $href);
    if ($h === '') {
        return url('/');
    }
    if (preg_match('#^(?:https?:|mailto:|tel:)#i', $h)) {
        return $h;
    }
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $h)) {
        return '#'; // javascript:, data:, etc.
    }
    return url($h);
}

/** Image path that is allowed and exists on disk, or null. */
function usable_image(mixed $path): ?string
{
    $p = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
    if ($p === '' || str_contains($p, '..')) {
        return null;
    }
    if (!str_starts_with($p, 'uploads/') && !str_starts_with($p, 'assets/img/')) {
        return null;
    }
    return image_file($p) !== null ? $p : null;
}

/** Absolute file of a public image path. In preview mode images that are not published yet are found in the private library. */
function image_file(string $path): ?string
{
    if (str_starts_with($path, 'uploads/') && !str_starts_with($path, MediaLibrary::PUBLIC_DIR)
        && MediaLibrary::withdrawn($path)) return null;
    if (is_file(MG_ROOT . '/' . $path)) {
        return MG_ROOT . '/' . $path;
    }
    if (str_starts_with($path, MediaLibrary::PUBLIC_DIR) && Preview::active()) {
        $file = Vault::dir('media') . '/' . basename($path);
        return is_file($file) ? $file : null;
    }
    return null;
}

/** URL of a public image file: every path segment encoded, versioned so a replaced file is never served from cache. */
function image_url(string $path): string
{
    if (!is_file(MG_ROOT . '/' . $path) && Preview::active()) {
        return url('admin/media.php') . '?f=' . rawurlencode(basename($path));       // owner only
    }
    $v = (string) @filemtime(MG_ROOT . '/' . $path);
    return url(implode('/', array_map('rawurlencode', explode('/', $path)))) . '?v=' . $v;
}

/**
 * Pixel size of an image as the browser displays it (EXIF rotation applied when PHP can read it).
 * @return array{0:int,1:int}|null
 */
function image_size(string $path): ?array
{
    static $cache = [];
    if (array_key_exists($path, $cache)) {
        return $cache[$path];
    }
    $file = image_file($path) ?? '';
    $size = $file !== '' ? @getimagesize($file) : false;
    if (!$size || $size[0] < 1 || $size[1] < 1) {
        return $cache[$path] = null;
    }
    if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file);
        if (is_array($exif) && in_array((int) ($exif['Orientation'] ?? 1), [5, 6, 7, 8], true)) {
            return $cache[$path] = [$size[1], $size[0]];
        }
    }
    return $cache[$path] = [$size[0], $size[1]];
}

/**
 * Responsive media block. Renders the real <img> when item['image'] exists,
 * otherwise an elegant CSS-only placeholder (tone + shape + grain + frame).
 *
 * Options:
 *   ratio  CSS aspect-ratio (default item['ratio'] or 3/2)
 *   fill   true => fill the parent box instead of using an aspect-ratio
 *   label  text printed on the placeholder
 *   eager  true => loading="eager" + fetchpriority high (hero / above the fold)
 *   alt    alt text (default: item title)
 *   sources / sizes  list from Catalog::sources() + CSS sizes: responsive srcset (thumb + medium; the large
 *          viewing version is left to the fullscreen viewer unless it is the only file)
 *   An image from the library brings its own versions: srcset is added automatically.
 * Item fields: image, image_mobile (other picture below 768 px), focus ("50% 30%": what must stay visible when cropped)
 *
 * @param array<string, mixed> $item
 * @param array<string, mixed> $o
 */
function media(array $item, array $o = []): string
{
    $tone  = pick($item['tone'] ?? null, MEDIA_TONES, 'dusk');
    $shape = pick($item['shape'] ?? null, MEDIA_SHAPES, 'horizon');
    $fill  = !empty($o['fill']);
    $ratio = safe_ratio($o['ratio'] ?? $item['ratio'] ?? '3/2');
    $title = trim((string) ($item['alt'] ?? '')) !== '' && !isset($o['sources']) ? trim((string) $item['alt']) : (string) ($o['alt'] ?? $item['title'] ?? 'Photograph');
    $label = (string) ($o['label'] ?? '');
    $cls   = 'ph' . ($fill ? ' ph--fill' : '');
    $style = $fill ? '' : ' style="--ratio:' . e($ratio) . '"';

    $files = (array) ($o['sources'] ?? []);
    if (count($files) > 1) {
        array_pop($files);                       // the large version belongs to the viewer
    }
    if ($files === []) {
        $files = image_versions($item['image'] ?? '');
    }
    $img = $files !== [] ? (string) $files[count($files) - 1]['path'] : usable_image($item['image'] ?? '');
    if ($img !== null) {
        $size = image_size($img);
        $dim  = $size !== null ? ' width="' . $size[0] . '" height="' . $size[1] . '"' : '';
        $load = !empty($o['eager']) ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
        $set  = '';
        if (count($files) > 1) {
            $set = ' srcset="' . e(srcset($files)) . '" sizes="' . e((string) ($o['sizes'] ?? '100vw')) . '"';
        }
        $focus  = preg_match('/^\d{1,3}% \d{1,3}%$/', (string) ($item['focus'] ?? '')) && $item['focus'] !== '50% 50%' ? ' style="object-position:' . e($item['focus']) . '"' : '';
        $html   = '<img class="ph__img" ' . $load . $set . ' src="' . e(image_url($img)) . '" alt="' . e($title) . '"' . ' decoding="async"' . $dim . $focus . '>';
        $mobile = usable_image($item['image_mobile'] ?? '');
        if ($mobile !== null) {
            $small = image_versions($mobile) ?: [['path' => $mobile, 'w' => image_size($mobile)[0] ?? 1200, 'h' => 0]];
            $html  = '<picture><source media="(max-width: 767px)" srcset="' . e(srcset($small)) . '" sizes="100vw">' . $html . '</picture>';
        }
        return '<div class="' . $cls . ' has-image" data-tone="' . $tone . '"' . $style . '>' . $html . '</div>';
    }

    $labelHtml = $label !== '' ? '<span class="ph__label" aria-hidden="true">' . e($label) . '</span>' : '';
    return '<div class="' . $cls . '" data-tone="' . $tone . '" data-shape="' . $shape . '"' . $style
        . ' role="img" aria-label="' . e($title) . ' (placeholder image)">'
        . '<span class="ph__shape" aria-hidden="true"></span>'
        . '<span class="ph__grain" aria-hidden="true"></span>'
        . '<span class="ph__frame" aria-hidden="true"></span>'
        . $labelHtml
        . '</div>';
}

/** @param list<array{path:string,w:int,h:int}> $files */
function srcset(array $files): string
{
    return implode(', ', array_map(static fn (array $f): string => image_url($f['path']) . ' ' . $f['w'] . 'w', $files));
}

/** The thumb / medium / large files of an image from the library, smallest first ([] for any other picture). @return list<array{path:string,w:int,h:int}> */
function image_versions(mixed $path): array
{
    $p = usable_image($path);
    if ($p === null || !preg_match('#^(uploads/media/.+)-large\.([a-z]+)$#', $p, $m)) {
        return [];
    }
    return Catalog::sources(['large' => $p, 'medium' => "{$m[1]}-medium.{$m[2]}", 'thumb' => "{$m[1]}-thumb.{$m[2]}"]);
}

/** Homepage sections below the hero, in their default order. key (= component) => visible by default */
const HOME_SECTIONS = ['explore' => true, 'works' => true, 'exhibition' => true, 'artists' => true, 'exhibitions' => true, 'marquee' => false, 'statement' => false, 'collections' => false, 'featured' => false, 'frames' => false, 'feature' => false, 'approach' => false, 'about' => false, 'quotes' => false, 'cta' => false];
/**
 * Homepage "Selected Works": the chosen published gallery images that have a real picture, in the chosen order, each with
 * its small label (home.json › works.labels, else the gallery category) and crop point (works.focus). The same list feeds
 * the fullscreen viewer of the homepage, so data-index always matches.
 *
 * @return list<array<string,mixed>>
 */
function home_works(): array
{
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $w      = (array) Content::get('home.works', []);
    $labels = array_values((array) ($w['labels'] ?? []));
    $focus  = (array) ($w['focus'] ?? []);
    $out    = [];
    foreach (array_values((array) ($w['ids'] ?? [])) as $n => $id) {
        $img = Catalog::find($id);
        if ($img === null || image_versions($img['image']) === [] && Catalog::sources($img) === []) {
            continue;
        }
        $img['label'] = trim((string) ($labels[$n] ?? '')) ?: (string) $img['title'];
        $img['focus'] = (string) ($focus[$img['id']] ?? '');
        $out[] = $img;
    }
    return $out;
}

/** About page sections below the page title. The ones without content are simply not printed. */
const ABOUT_SECTIONS = ['introduction' => true, 'band' => true, 'story' => true, 'purpose' => true, 'philosophy' => true, 'quotes' => true, 'closing' => true];

/**
 * Order and visibility of page sections. $defaults: key => visible. Saved entries: [{key, visible}, …]; sections the
 * saved list does not know yet keep their default.
 *
 * @param array<string,bool> $defaults
 * @return list<string> keys of the visible sections, in display order
 */
function page_sections(mixed $saved, array $defaults): array
{
    $out = [];
    foreach ((array) $saved as $s) {
        $key = is_array($s) ? (string) ($s['key'] ?? '') : '';
        if (isset($defaults[$key])) {
            $out[$key] = ($s['visible'] ?? true) !== false;
        }
    }
    return array_keys(array_filter($out + $defaults));
}

/** Sample text that nobody has confirmed (demo statistics, quotes, contact details) is shown on a local computer only, never on the live site. */
function samples_visible(): bool
{
    return Config::isLocal() && empty(Content::load('site')['hide_samples']);
}

/** List entries without the ones marked "demo": true where samples must not be shown. @return list<array<string,mixed>> */
function real_items(mixed $items): array
{
    $samples = samples_visible();
    return array_values(array_filter((array) $items, static fn ($i): bool => is_array($i) && ($i['visible'] ?? true) !== false && ($samples || empty($i['demo']))));
}

/**
 * site.json, without sample contact details where they must not be shown. "samples" remembers the delivered placeholder
 * values: a field counts as a sample for as long as it still holds exactly that value.
 *
 * @return array<string,mixed>
 */
function site_info(): array
{
    $site = Content::load('site');
    if (samples_visible()) {
        return $site;
    }
    foreach ((array) ($site['samples'] ?? []) as $key => $value) {
        if (($site[$key] ?? null) === $value) {
            $site[$key] = '';
        }
    }
    if (preg_match('/[@.](example(\.(com|net|org))?|test|invalid|localhost)$/i', (string) ($site['email'] ?? ''))) {
        $site['email'] = '';
    }
    $site['social'] = array_values(array_filter((array) ($site['social'] ?? []), static fn ($s): bool => is_array($s) && trim((string) parse_url((string) ($s['url'] ?? ''), PHP_URL_PATH), '/') !== ''));
    return $site;
}

/** Social networks with a field of their own on the Contact page. key => [label, base address for @names] */
const PROFILES = [
    'facebook'  => ['Facebook', 'https://www.facebook.com/'],
    'instagram' => ['Instagram', 'https://www.instagram.com/'],
    'linkedin'  => ['LinkedIn', 'https://www.linkedin.com/in/'],
    'youtube'   => ['YouTube', 'https://www.youtube.com/@'],
];

/**
 * Social links for the footer and the closing section: the extra links of the footer settings, where a network that has
 * its own contact field always uses that address (and disappears when it is switched off there).
 *
 * @param array<string,mixed> $site site_info()
 * @return list<array{label:string,url:string}>
 */
function social_links(array $site): array
{
    $own = [];
    foreach (PROFILES as $key => [$label, $base]) {
        $own[$key] = in_array($key, (array) ($site['hidden_channels'] ?? []), true) ? '' : profile_url($site[$key] ?? '', $base);
    }
    $out = [];
    foreach ((array) ($site['social'] ?? []) as $s) {
        if (!is_array($s) || ($s['visible'] ?? true) === false || trim((string) ($s['label'] ?? '')) === '') {
            continue;
        }
        $key = strtolower(trim((string) $s['label']));
        if (isset($own[$key])) {
            $url = $own[$key];
            unset($own[$key]);
        } else {
            $url = profile_url($s['url'] ?? '', '');
        }
        if ($url !== '') {
            $out[] = ['label' => (string) $s['label'], 'url' => $url];
        }
    }
    foreach (array_filter($own) as $key => $url) {
        $out[] = ['label' => PROFILES[$key][0], 'url' => $url];
    }
    return $out;
}

/** Address of the live site for canonical links, link previews and the sitemap: the saved domain, else the current address. */
function public_url(): string
{
    $domain = (string) (Content::load('site')['domain'] ?? '');
    return preg_match('#^https?://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9/_-]*)?$#i', $domain) ? rtrim($domain, '/') : site_url();
}

/**
 * Put saved SEO texts on top of the page settings.
 *
 * @param array<string,mixed> $page
 * @param array<string,mixed> $seo title, description, og_title, og_description, image
 * @return array<string,mixed>
 */
function seo_page(array $page, array $seo): array
{
    foreach (['title' => 'meta_title', 'description' => 'description', 'og_title' => 'og_title', 'og_description' => 'og_description', 'image' => 'og_image'] as $from => $to) {
        if (is_string($seo[$from] ?? null) && trim($seo[$from]) !== '') {
            $page[$to] = trim($seo[$from]);
        }
    }
    return $page;
}

/** CSS "sizes" of a gallery image in each layout (kept in step with pages.css). */
const GALLERY_SIZES = [
    'grid'      => '(min-width: 1700px) 380px, (min-width: 1000px) 32vw, (min-width: 520px) 47vw, 92vw',
    'editorial' => '(min-width: 900px) 56vw, 92vw',
];

/**
 * Page settings (title, description, canonical, Open Graph image) for /image/<id>.
 *
 * @param array<string,mixed> $page  settings of the page underneath
 * @param array<string,mixed> $image Catalog image
 * @return array<string,mixed>
 */
function viewer_page(array $page, array $image): array
{
    $files = Catalog::sources($image);
    $title = $image['title'] !== '' ? $image['title'] : 'Photograph ' . $image['id'];
    unset($page['meta_title'], $page['og_title'], $page['og_description']);
    return seo_page(array_merge($page, [
        'title'       => $title,
        'description' => $image['description'] !== '' ? $image['description'] : (string) ($page['description'] ?? ''),
        'path'        => '/image/' . $image['id'],
        'og_image'    => $files !== [] ? $files[count($files) - 1]['path'] : '',
        'viewer_open' => true,
    ]), $image['seo'] ?? []);
}

/**
 * Inline SVG icon, drawn for this site ("engraver's line": 1.3 px strokes, square ends, arrow heads drawn like a pen stroke).
 * Inherits currentColor.
 */
function icon(string $name, string $class = 'icon'): string
{
    // One hand: a 20 × 20 grid, 1.25 line, square ends and corners. Drawn at 20px, so a line is 1.25px on screen.
    static $paths = [
        'arrow-right'    => '<path d="M2.5 10H17M12.75 5.75 17 10l-4.25 4.25"/>',
        'arrow-left'     => '<path d="M17.5 10H3M7.25 5.75 3 10l4.25 4.25"/>',
        'arrow-up-right' => '<path d="M5 15 14.75 5.25M8.25 5.25h6.5v6.5"/>',
        'arrow-down'     => '<path d="M10 2.5V17M5.75 12.75 10 17l4.25-4.25"/>',
        'arrow-up'       => '<path d="M10 17.5V3M5.75 7.25 10 3l4.25 4.25"/>',
        'search'         => '<circle cx="8.75" cy="8.75" r="5.75"/><path d="M13 13l4.5 4.5"/>',
        'close'          => '<path d="M4.25 4.25l11.5 11.5M15.75 4.25l-11.5 11.5"/>',
        'plus'           => '<path d="M10 4v12M4 10h12"/>',
        'minus'          => '<path d="M4 10h12"/>',
        'zoom'           => '<circle cx="8.75" cy="8.75" r="5.75"/><path d="M13 13l4.5 4.5M8.75 6.25v5M6.25 8.75h5"/>',
        'play'           => '<path d="M6.25 4.25v11.5L15.75 10z"/>',
        'pause'          => '<path d="M7.25 4.5v11M12.75 4.5v11"/>',
        'loop'           => '<path d="M3.5 9V6.25H16M13.25 3.5 16 6.25 13.25 9M16.5 11v2.75H4M6.75 16.5 4 13.75 6.75 11"/>',
        'info'           => '<circle cx="10" cy="10" r="7"/><path d="M10 9.25v4.5M10 6.25v1.25"/>',
        'share'          => '<path d="M10 12.5V2.75M6.75 6 10 2.75 13.25 6M7 8.75H4.5v8h11v-8H13"/>',
        'link'           => '<path d="M8.5 11.5a3.2 3.2 0 0 0 4.55 0l2.9-2.9a3.2 3.2 0 0 0-4.55-4.55l-1.2 1.2M11.5 8.5a3.2 3.2 0 0 0-4.55 0l-2.9 2.9a3.2 3.2 0 0 0 4.55 4.55l1.2-1.2"/>',
        'fullscreen'     => '<path d="M3.25 7.5V3.25H7.5M12.5 3.25h4.25V7.5M16.75 12.5v4.25H12.5M7.5 16.75H3.25V12.5"/>',
        'eye-off'        => '<path d="M2.25 10S5 5.25 10 5.25 17.75 10 17.75 10 15 14.75 10 14.75 2.25 10 2.25 10zM4 16 16 4"/><circle cx="10" cy="10" r="2.25"/>',
        'film'           => '<path d="M2.5 6h4v8h-4zM8 6h4v8H8zM13.5 6h4v8h-4z"/>',
        'chevron-left'   => '<path d="M12.25 4.5 6.75 10l5.5 5.5"/>',
        'chevron-right'  => '<path d="M7.75 4.5l5.5 5.5-5.5 5.5"/>',
        'facebook'       => '<path d="M14 3h-1.5A2.75 2.75 0 0 0 9.75 5.75V17.5M6.5 9.5H13"/>',
        'instagram'      => '<rect x="3" y="3" width="14" height="14" rx="3.75"/><circle cx="10" cy="10" r="3.25"/><circle cx="14" cy="6" r=".7" fill="currentColor" stroke="none"/>',
        'whatsapp'       => '<path d="M3 17l1.05-3.6A7 7 0 1 1 6.7 16z"/><path d="M7.6 6.9c-.5.9-.2 2.2 1 3.6s2.7 2.2 3.8 1.9l.6-1.2-1.6-.9-.8.6c-.6-.3-1.2-1-1.4-1.6l.6-.7-.7-1.7z"/>',
        'linkedin'       => '<path d="M4.5 8v8.5M4.5 4v1.25M8.5 16.5V8M8.5 11.25a3.25 3.25 0 0 1 6.5 0v5.25"/>',
        'youtube'        => '<rect x="2.25" y="4.75" width="15.5" height="10.5" rx="2.75"/><path d="M8.5 7.6v4.8l4-2.4z"/>',
        'mail'           => '<path d="M2.75 4.75h14.5v10.5H2.75zM3 5.25l7 5.5 7-5.5"/>',
        'phone'          => '<path d="M7.1 3 4.7 3.6c-.7 1.6-.2 4.7 2.6 8s5.7 4.8 7.4 4.6l1.7-2-3-2.3-1.6 1.2c-1.5-.8-2.9-2.4-3.5-4l1.4-1.4z"/>',
        'pin'            => '<path d="M10 17.5S4.75 12.4 4.75 8.1a5.25 5.25 0 0 1 10.5 0c0 4.3-5.25 9.4-5.25 9.4z"/><circle cx="10" cy="8.1" r="1.9"/>',
        'clock'          => '<circle cx="10" cy="10" r="7"/><path d="M10 6v4l2.75 1.75"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="' . e($class) . '" viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor"'
        . ' stroke-width="1.25" stroke-linecap="butt" stroke-linejoin="miter" aria-hidden="true" focusable="false">'
        . $paths[$name] . '</svg>';
}

/** Turn a profile URL or an @handle into a safe https URL ('' when unusable). */
function profile_url(mixed $value, string $base): string
{
    $v = trim((string) $value);
    if ($v === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $v)) {
        return filter_var($v, FILTER_VALIDATE_URL) !== false ? $v : '';
    }
    if (preg_match('/^@?([A-Za-z0-9._-]{1,60})$/', $v, $m)) {
        return $base . $m[1];
    }
    return '';
}

/** Short, readable form of a URL: "instagram.com/motiongallery". */
function url_label(string $url): string
{
    $host = (string) parse_url($url, PHP_URL_HOST);
    $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
    return preg_replace('/^www\./i', '', $host) . $path;
}

/**
 * Contact channels for the Contact page. Everything is optional: a channel with an
 * empty / invalid value is simply not returned, so the page never shows an empty row.
 *
 * @param array<string,mixed> $site data/site.json
 * @return array{channels: list<array{key:string,label:string,value:string,href:string}>, address: string, maps: string, name: string, hours: string}
 */
function contact_info(array $site): array
{
    $channels = [];

    $email = trim((string) ($site['email'] ?? ''));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
        $channels[] = ['key' => 'email', 'label' => 'Email', 'value' => $email, 'href' => 'mailto:' . $email];
    }

    $phone  = trim((string) ($site['phone'] ?? ''));
    $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';
    if ($phone !== '' && strlen(ltrim($digits, '+')) >= 5) {
        $channels[] = ['key' => 'phone', 'label' => 'Phone', 'value' => $phone, 'href' => 'tel:' . $digits];
    }

    $wa       = trim((string) ($site['whatsapp'] ?? ''));
    $waDigits = preg_replace('/\D/', '', $wa) ?? '';
    if ($wa !== '' && strlen($waDigits) >= 7) {
        $channels[] = ['key' => 'whatsapp', 'label' => 'WhatsApp', 'value' => $wa, 'href' => 'https://wa.me/' . $waDigits];
    }

    foreach (PROFILES as $key => [$label, $base]) {
        $url = profile_url($site[$key] ?? '', $base);
        if ($url !== '') {
            $channels[] = ['key' => $key, 'label' => $label, 'value' => url_label($url), 'href' => $url];
        }
    }

    $maps = trim((string) ($site['maps_url'] ?? ''));
    $maps = (preg_match('#^https?://#i', $maps) && filter_var($maps, FILTER_VALIDATE_URL) !== false) ? $maps : '';

    $hidden = (array) ($site['hidden_channels'] ?? []);
    return [
        'channels' => array_values(array_filter($channels, static fn (array $c): bool => !in_array($c['key'], $hidden, true))),
        'address'  => trim((string) ($site['address'] ?? '')),
        'maps'     => $maps,
        'name'     => trim((string) ($site['business_name'] ?? '')),
        'hours'    => trim((string) ($site['hours'] ?? '')),
    ];
}

/* ---------------------------------------------------------------- exhibitions (Phase 07) */

/** "upcoming", "ongoing" or "past" for one exhibition, from its dates in Asia/Dhaka time; an explicit status wins. */
function exhibition_status(array $x, ?DateTimeImmutable $now = null): string
{
    $set = (string) ($x['status'] ?? 'auto');
    if (in_array($set, ['upcoming', 'ongoing', 'past'], true)) {
        return $set;
    }
    $tz    = new DateTimeZone('Asia/Dhaka');
    $today = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz)->format('Y-m-d');
    $start = (string) ($x['start'] ?? '');
    $end   = (string) ($x['end'] ?? '');
    if ($start !== '' && $today < $start) {
        return 'upcoming';
    }
    if ($end !== '' && $today > $end) {
        return 'past';
    }
    return $start === '' && $end === '' ? 'upcoming' : 'ongoing';
}

/**
 * Published exhibitions with a title, grouped: ongoing (ending soonest first), upcoming (opening soonest first),
 * past (most recent first; only when "show_past" is on). Empty groups are left out.
 * @return array<string, list<array<string,mixed>>>
 */
function exhibitions_grouped(array $doc, ?DateTimeImmutable $now = null): array
{
    $groups = ['ongoing' => [], 'upcoming' => [], 'past' => []];
    foreach (real_items($doc['items'] ?? []) as $x) {
        if (($x['visible'] ?? false) !== true || trim((string) ($x['title'] ?? '')) === '') {
            continue;
        }
        $groups[exhibition_status($x, $now)][] = $x;
    }
    usort($groups['ongoing'], static fn (array $a, array $b): int => strcmp((string) (($a['end'] ?? '') ?: '9999'), (string) (($b['end'] ?? '') ?: '9999')));
    usort($groups['upcoming'], static fn (array $a, array $b): int => strcmp((string) (($a['start'] ?? '') ?: '9999'), (string) (($b['start'] ?? '') ?: '9999')));
    usort($groups['past'], static fn (array $a, array $b): int => strcmp((string) ($b['end'] ?? ''), (string) ($a['end'] ?? '')));
    if (($doc['show_past'] ?? true) === false) {
        $groups['past'] = [];
    }
    return array_filter($groups);
}

/** "14 March – 2 May 2027", "From 14 March 2027", "Until 2 May 2027" or "". */
function exhibition_dates(array $x): string
{
    $d = static function (string $s): ?DateTimeImmutable {
        $t = DateTimeImmutable::createFromFormat('!Y-m-d', $s, new DateTimeZone('Asia/Dhaka'));
        return $t ?: null;
    };
    $a = $d((string) ($x['start'] ?? ''));
    $b = $d((string) ($x['end'] ?? ''));
    if ($a && $b) {
        $sameYear = $a->format('Y') === $b->format('Y');
        return $a->format($sameYear ? 'j F' : 'j F Y') . ' – ' . $b->format('j F Y');
    }
    if ($a) {
        return 'From ' . $a->format('j F Y');
    }
    return $b ? 'Until ' . $b->format('j F Y') : '';
}
