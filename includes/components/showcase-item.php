<?php
/** One block of the asymmetric collections showcase. Vars: $collection (Catalog), $index (0-based), $button, $search (folded text for the filter or null), $hidden */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$c      = (array) ($collection ?? []);
$index  = (int) ($index ?? 0);
$href   = url('collections/' . rawurlencode((string) ($c['slug'] ?? '')));
$count  = (int) ($c['count'] ?? 0);
$button = (string) ($button ?? 'Explore Collection');
$title  = (string) ($c['title'] ?? '');
?>
<li class="showcase-item showcase-item--<?= e((string) (($index % 4) + 1)) ?>" data-showcase<?= isset($search) && is_string($search) ? ' data-filter-item data-search="' . e($search) . '"' : '' ?><?= !empty($hidden) ? ' hidden' : '' ?>>
  <a class="showcase-item__media" href="<?= e($href) ?>" data-cursor="Explore" data-curtain-title="<?= e($title) ?>" tabindex="-1" aria-hidden="true">
    <div class="showcase-item__frame" data-reveal="mask">
      <div class="showcase-item__parallax" data-parallax="7">
        <?= media(Catalog::cover($c), ['fill' => true, 'alt' => $title, 'label' => 'Collection ' . pad($index + 1)]) ?>
      </div>
    </div>
  </a>
  <div class="showcase-item__body">
    <p class="showcase-item__num" aria-hidden="true" data-num><?= e(pad($index + 1)) ?></p>
    <p class="eyebrow" data-reveal><?= e($c['category'] ?? '') ?></p>
    <h2 class="showcase-item__title" data-split="words"><a href="<?= e($href) ?>" data-curtain-title="<?= e($title) ?>"><?= e($title) ?></a></h2>
    <p class="showcase-item__count" data-reveal><?= e(Catalog::countLabel($count)) ?><?= !empty($c['year']) ? ' · ' . e($c['year']) : '' ?></p>
    <?php if (!empty($c['description'])): ?>
      <p class="showcase-item__desc" data-reveal><?= e($c['description']) ?></p>
    <?php endif; ?>
    <a class="btn btn--ghost showcase-item__btn" href="<?= e($href) ?>" data-magnetic data-curtain-title="<?= e($title) ?>" data-reveal>
      <span class="btn__label"><?= e($button) ?></span><?= icon('arrow-right', 'icon btn__icon') ?>
    </a>
  </div>
</li>