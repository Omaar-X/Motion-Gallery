<?php
/** Frame of the owner panel: sidebar, top bar, data for the scripts. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$name = (string) (site_info()['name'] ?? 'Motion Gallery');
$near = ['gallery-page' => 'gallery', 'collections-page' => 'collections'][$page] ?? $page;
$able = ImageTool::abilities();
$boot = [
    'page' => $page, 'title' => $title, 'csrf' => $token, 'base' => rtrim(url(''), '/'), 'piece' => Uploads::pieceSize(), 'max' => MediaLibrary::MAX_BYTES,
    'images' => $able, 'tones' => MEDIA_TONES, 'data' => (object) $data,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0f0e0d">
<title><?= e($title) ?> · <?= e($name) ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('admin/admin.css')) ?>">
</head>
<body class="panel">
<?php require __DIR__ . '/icons.php'; ?>
<a class="skip" href="#main">Skip to content</a>
<div class="busy" id="busy" aria-hidden="true"></div>

<aside class="side" id="side" aria-label="Admin menu">
  <div class="side__top">
    <a class="side__brand" href="<?= e(url('admin/')) ?>"><span class="side__mark" aria-hidden="true"><?= e((string) preg_replace('/^(.).*$/us', '$1', $name)) ?></span><span class="side__name"><?= e($name) ?></span></a>
    <button type="button" class="icon-button side__close" data-menu="close" aria-label="Close menu"><svg class="i"><use href="#i-x"/></svg></button>
  </div>
  <nav class="side__nav" aria-label="Pages">
    <?php foreach (ADMIN_MENU as $group => $items): ?>
      <?php if ($group !== ''): ?><p class="side__group"><?= e($group) ?></p><?php endif; ?>
      <ul>
        <?php foreach ($items as $key => [$label, $icon]): ?>
          <li><a class="side__link" href="<?= e(url('admin/' . ($key === 'dashboard' ? '' : $key))) ?>" title="<?= e($label) ?>"<?= $key === $near ? ' aria-current="page"' : '' ?>><svg class="i"><use href="#i-<?= e($icon) ?>"/></svg><span><?= e($label) ?></span></a></li>
        <?php endforeach; ?>
        <?php if ($group === 'System'): ?>
          <li><form method="post" action="<?= e(url('admin/')) ?>" data-logout><input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="do" value="logout">
            <button class="side__link" title="Logout"><svg class="i"><use href="#i-logout"/></svg><span>Logout</span></button></form></li>
        <?php endif; ?>
      </ul>
    <?php endforeach; ?>
  </nav>
  <button type="button" class="side__fold" data-menu="fold" aria-expanded="true"><svg class="i"><use href="#i-fold"/></svg><span>Collapse menu</span></button>
</aside>
<div class="side-veil" data-menu="close"></div>

<div class="stage">
  <header class="top">
    <button type="button" class="icon-button top__menu" data-menu="open" aria-label="Open menu" aria-controls="side"><svg class="i"><use href="#i-menu"/></svg></button>
    <h1 class="top__title"><?= e($title) ?></h1>
    <button type="button" class="btn btn--ghost top__upload" data-upload><svg class="i"><use href="#i-upload"/></svg><span>Upload</span></button>
    <a class="btn btn--ghost" href="<?= e(url('')) ?>" target="_blank" rel="noopener" title="View website"><svg class="i"><use href="#i-external"/></svg><span>View website</span></a>
  </header>
  <main class="main" id="main" tabindex="-1">
    <noscript><p class="notice notice--error">The owner panel needs JavaScript. Please switch it on in your browser.</p></noscript>
  </main>
</div>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<div class="sr" id="live" aria-live="assertive"></div>
<script type="application/json" id="boot"><?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= e(asset('admin/js/app.js')) ?>"></script>
</body>
</html>
