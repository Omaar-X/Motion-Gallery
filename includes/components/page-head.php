<?php
/**
 * Inner-page title block (Gloock display heading, animated by motion.js via [data-hero-title]).
 * Vars: $eyebrow, $lines (array of lines, *accent* supported), $intro, $meta (list<string>), $class
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$lines = array_values(array_filter((array) ($lines ?? []), 'is_string'));
$meta  = array_values(array_filter((array) ($meta ?? []), static fn ($m): bool => is_string($m) && $m !== ''));
$class = isset($class) ? ' ' . $class : '';
?>
<header class="page-head<?= e($class) ?>" data-section="head">
  <div class="container page-head__inner">
    <?php if (!empty($eyebrow)): ?>
      <p class="eyebrow page-head__eyebrow" data-hero-fade><?= e(numbered($eyebrow)) ?></p>
    <?php endif; ?>

    <h1 class="page-title display-xl" data-hero-title>
      <?php foreach ($lines as $line): ?>
        <span class="line"><span class="line__in"><?= rich($line) ?></span></span>
      <?php endforeach; ?>
    </h1>

    <?php if (!empty($intro) || $meta !== []): ?>
      <div class="page-head__sub" data-hero-fade>
        <?php if (!empty($intro)): ?>
          <p class="page-head__intro lede"><?= e($intro) ?></p>
        <?php endif; ?>
        <?php if ($meta !== []): ?>
          <ul class="page-head__meta">
            <?php foreach ($meta as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</header>