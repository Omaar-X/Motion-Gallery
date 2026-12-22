<?php
/** Closing call-to-action used at the bottom of inner pages. Vars: $eyebrow, $heading (*accent*), $primary, $secondary ({label, href}) */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$primary   = is_array($primary ?? null) ? $primary : null;
$secondary = is_array($secondary ?? null) ? $secondary : null;
?>
<section class="closing section" aria-label="Next">
  <div class="container closing__inner">
    <?php if (!empty($eyebrow)): ?><p class="eyebrow" data-reveal><?= e(numbered($eyebrow)) ?></p><?php endif; ?>
    <h2 class="closing__title display-lg" data-split="words"><?= rich($heading ?? '') ?></h2>
    <div class="closing__actions" data-reveal>
      <?php if (!empty($primary['label'])): ?>
        <a class="btn btn--primary btn--lg" href="<?= e(safe_href($primary['href'] ?? '/')) ?>" data-magnetic data-curtain-title="<?= e($primary['label']) ?>">
          <span class="btn__label"><?= e($primary['label']) ?></span><?= icon('arrow-right', 'icon btn__icon') ?>
        </a>
      <?php endif; ?>
      <?php if (!empty($secondary['label'])): ?>
        <a class="btn btn--text" href="<?= e(safe_href($secondary['href'] ?? '/')) ?>" data-curtain-title="<?= e($secondary['label']) ?>">
          <span class="btn__label"><?= e($secondary['label']) ?></span>
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>