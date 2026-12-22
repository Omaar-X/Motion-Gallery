<?php
/**
 * Document head + opening <body>.
 *
 * Expects $page (array): title, description, path, body_class, og_image, noindex, viewer_open (image link: keep the
 * page covered in the viewer's near-black until the viewer has opened)
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site        = Content::load('site');
$siteName    = (string) ($site['name'] ?? 'Motion Gallery');
$tagline     = (string) ($site['tagline'] ?? '');
$pageTitle   = (string) ($page['title'] ?? '');
$fullTitle   = $pageTitle !== '' ? $pageTitle . ' — ' . $siteName : $siteName . ($tagline !== '' ? ' — ' . $tagline : '');
$description = (string) ($page['description'] ?? $site['description'] ?? '');
$fullTitle   = (string) ($page['meta_title'] ?? '') !== '' ? (string) $page['meta_title'] : $fullTitle;
$ogTitle     = (string) ($page['og_title'] ?? '') !== '' ? (string) $page['og_title'] : $fullTitle;
$ogText      = (string) ($page['og_description'] ?? '') !== '' ? (string) $page['og_description'] : $description;
$canonical   = public_url() . ((string) ($page['path'] ?? '/') === '/' ? '/' : '/' . ltrim((string) $page['path'], '/'));
$ogImagePath = usable_image($page['og_image'] ?? '') ?? usable_image($site['og_image'] ?? '');
$ogImage     = $ogImagePath !== null ? public_url() . '/' . implode('/', array_map('rawurlencode', explode('/', $ogImagePath))) : '';
$bodyClass   = (string) ($page['body_class'] ?? '');
$noindex     = !empty($page['noindex']) || !empty($site['noindex']) || Preview::active() || samples_visible();
$fontPreload = (array) Config::get('fonts.preload', []);
$nonce       = csp_nonce();
$look        = Settings::css();
$changes     = Settings::motionChanges();
$favicon     = usable_image(Settings::group('branding')['favicon']);
$touchIcon   = usable_image(Settings::group('branding')['touch']);
?>
<!DOCTYPE html>
<html lang="<?= e($site['language'] ?? 'en') ?>" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="<?= e(Content::optional('appearance')['background'] ?? $site['theme_color'] ?? '#0b0a09') ?>">
<meta name="color-scheme" content="dark">
<meta name="mg-base" content="<?= e(base_path()) ?>">
<?php if ($changes !== []): ?>
<meta name="mg-motion" content="<?= e(json_encode($changes, JSON_THROW_ON_ERROR)) ?>">
<?php endif; ?>
<?php if ($noindex): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($favicon !== null): ?>
<link rel="icon" href="<?= e(image_url($favicon)) ?>" type="image/png">
<?php else: ?>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<?php endif; ?>
<?php if ($touchIcon !== null): ?>
<link rel="apple-touch-icon" href="<?= e(image_url($touchIcon)) ?>">
<?php endif; ?>

<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($ogTitle) ?>">
<?php if ($ogText !== ''): ?><meta property="og:description" content="<?= e($ogText) ?>"><?php endif; ?>
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= e($site['locale'] ?? 'en_US') ?>">
<?php if ($ogImage !== ''): ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<?php endif; ?>
<meta name="twitter:card" content="<?= $ogImage !== '' ? 'summary_large_image' : 'summary' ?>">

<?php if (!empty($page['viewer_open'])): foreach (['modules/viewer', 'viewer/tween', 'viewer/zoom', 'viewer/slideshow', 'viewer/filmstrip', 'viewer/slide', 'core/dom'] as $module): ?>
<link rel="modulepreload" href="<?= e(url('assets/js/' . $module . '.js')) ?>">
<?php endforeach; endif; ?>
<?php foreach ($fontPreload as $font): ?>
<link rel="preload" href="<?= e(url('assets/fonts/' . $font)) ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach; ?>

<script nonce="<?= e($nonce) ?>">
/* Runs before first paint. Flags JS, decides between logo intro / curtain arrival, restores nothing yet
   (scroll restoration for Back/Forward is done by main.js once the page has measured itself) and arms watchdogs
   so the page can never stay hidden or covered. */
(function (d, w) {
  var r = d.documentElement, store = null, navType = 'navigate';
  try { store = w.sessionStorage; } catch (err) { /* storage blocked */ }
  r.className = r.className.replace('no-js', 'js');
<?php if (!empty($page['viewer_open'])): ?>
  r.classList.add('viewer-boot');
<?php endif; ?>
  try { var entry = w.performance.getEntriesByType('navigation')[0]; if (entry) { navType = entry.type; } } catch (err) { /* old browser */ }

  try {
    /* We restore Back/Forward/reload positions ourselves, AFTER pinned + scrubbed sections have measured the page
       (a browser-restored offset at load time corrupts those measurements). New navigations start at the top. */
    if ('scrollRestoration' in w.history) { w.history.scrollRestoration = 'manual'; }
    if (navType === 'navigate' && !w.location.hash) { w.scrollTo(0, 0); }
  } catch (err) { /* ignore */ }

  try {
    var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
      r.classList.add('no-anim');
    } else {
      var seen = store && store.getItem('mg-intro');
      var homepage = <?= ($page['intro'] ?? false) && ($changes['intro'] ?? false) ? 'true' : 'false' ?>;
      /* The logo introduction plays once per session, and only when the session starts on the homepage.
         Landing straight on an inner page marks the intro as seen, so it is never shown later out of context. */
      if (!seen && homepage && d.visibilityState === 'visible') { r.classList.add('is-loading'); }
      else if (!seen && store) { store.setItem('mg-intro', '1'); }
      if (store && store.getItem('mg-leaving') === '1' && !r.classList.contains('is-loading')) { r.classList.add('is-entering'); }
    }
    if (store) { store.removeItem('mg-leaving'); }
  } catch (err) { /* storage blocked: no intro, no curtain */ }

  function uncover() {
    if (!w.__mgReady) {
      if (r.classList.contains('viewer-boot')) { r.classList.remove('viewer-boot'); r.classList.add('viewer-failed'); }
      r.classList.remove('is-loading', 'is-entering');
      r.classList.add('no-anim');
    }
  }
  /* The site script failed to load or crashed while starting: show the page at once. */
  w.addEventListener('error', function (ev) {
    var t = ev.target;
    if (t === w || (t && t.tagName === 'SCRIPT' && t.type === 'module')) { uncover(); }
  }, true);
  w.setTimeout(uncover, 4000);
  /* Absolute cap: whatever happens (hidden tab, stalled timeline) nothing stays covered. */
  w.setTimeout(function () { r.classList.remove('is-loading', 'is-entering', 'viewer-boot'); }, 6500);
})(document, window);
</script>

<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<?php foreach ((array) ($page['styles'] ?? []) as $css): ?>
<link rel="stylesheet" href="<?= e(asset('css/' . $css)) ?>">
<?php endforeach; ?>
<?php if ($look !== ''): ?>
<style nonce="<?= e($nonce) ?>"><?= $look /* built from validated values, see Settings */ ?></style>
<?php endif; ?>

<script type="application/ld+json"><?= json_encode([
    '@context'    => 'https://schema.org',
    '@type'       => 'WebSite',
    'name'        => $siteName,
    'url'         => public_url() . '/',
    'description' => $description,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php component('curtain', ['label' => (string) ($page['title'] ?? '')]); ?>
