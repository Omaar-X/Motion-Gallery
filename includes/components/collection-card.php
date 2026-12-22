<?php
/** One collection card. Vars: $item (array), $index (int, 0-based) */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$item  = (array) ($item ?? []);
$index = (int) ($index ?? 0);
$href  = url('collections/' . rawurlencode((string) ($item['slug'] ?? '')));
?>
<li class="collection-card" data-card>
  <a class="collection-card__link" href="<?= e($href) ?>" data-cursor="View" data-curtain-title="<?= e($item['title'] ?? '') ?>" aria-label="<?= e(($item['title'] ?? '') . ' — ' . ($item['category'] ?? '')) ?>">
    <div class="collection-card__media">
      <?= media(Catalog::cover($item), ['fill' => true, 'label' => 'Series ' . pad($index + 1), 'alt' => (string) ($item['title'] ?? '')]) ?>
    </div>
    <div class="collection-card__body">
      <span class="collection-card__num"><?= e(pad($index + 1)) ?></span>
      <h3 class="collection-card__title"><?= e($item['title'] ?? '') ?></h3>
      <p class="collection-card__meta">
        <span><?= e($item['category'] ?? '') ?></span>
        <span><?= e(Catalog::countLabel((int) (Catalog::collection((string) ($item['slug'] ?? ''))['count'] ?? 0))) ?> · <?= e($item['year'] ?? '') ?></span>
      </p>
    </div>
  </a>
</li>
