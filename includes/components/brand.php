<?php
/** Logo lock-up: the text logo (Playfair Display, uppercase) or the uploaded logo picture. Vars: $class (optional extra class) */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site  = Content::load('site');
$word  = $site['wordmark'] ?? ['THE ART', 'HOUSE.'];
$class = isset($class) ? ' ' . $class : '';
$name  = (string) ($site['name'] ?? 'The Art House');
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
  <span class="brand__word" aria-hidden="true" data-logo-word>
    <span><?= e($word[0] ?? 'THE ART') ?></span>
    <span><?= e($word[1] ?? 'HOUSE.') ?></span>
  </span>
  <?php endif; ?>
</a>
