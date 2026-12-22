<?php
/** Logo lock-up (Bodoni Moda Medium, uppercase). Vars: $class (optional extra class) */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site  = Content::load('site');
$word  = $site['wordmark'] ?? ['MOTION', 'GALLERY'];
$class = isset($class) ? ' ' . $class : '';
$name  = (string) ($site['name'] ?? 'Motion Gallery');
$look  = Settings::group('branding');
$main  = usable_image($look['logo']);
$small = usable_image($look['logo_mobile']);
?>
<a class="brand<?= e($class) ?>" href="<?= e(url('/')) ?>" aria-label="<?= e($name) ?> — home">
  <?php if ($main !== null || $small !== null): $size = image_size($main ?? $small); ?>
  <picture class="brand__logo">
    <?php if ($small !== null && $main !== null): ?><source media="(max-width: 767px)" srcset="<?= e(image_url($small)) ?>"><?php endif; ?>
    <img src="<?= e(image_url($main ?? $small)) ?>" alt=""<?= $size !== null ? ' width="' . $size[0] . '" height="' . $size[1] . '"' : '' ?>>
  </picture>
  <?php else: ?>
  <svg class="brand__mark" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
    <circle cx="24" cy="20" r="11.5" stroke="currentColor" stroke-width="1.4"/>
    <circle cx="24" cy="20" r="4" fill="var(--amber)"/>
    <path d="M2 14h10M0 20h8M3 26h9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
  </svg>
  <span class="brand__word" aria-hidden="true" data-logo-word>
    <span><?= e($word[0] ?? 'MOTION') ?></span>
    <span><?= e($word[1] ?? 'GALLERY') ?></span>
  </span>
  <?php endif; ?>
</a>
