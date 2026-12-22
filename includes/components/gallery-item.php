<?php
/**
 * One photograph in a gallery grid (masonry / editorial).
 * Vars: $item (Catalog image), $index (0-based), $pos (index among the VISIBLE items; drives the editorial rhythm),
 *       $show_titles (bool), $hidden (bool), $sizes (CSS sizes for the responsive image),
 *       $collection_link (bool: print a separate "View collection" link in the caption),
 *       $search (folded search text for the instant gallery search, or null)
 *
 * The image itself links to its shareable page (/image/<id>); viewer.js opens that link in the fullscreen viewer.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$item   = (array) ($item ?? []);
$index  = (int) ($index ?? 0);
$titles = !array_key_exists('show_titles', get_defined_vars()) || (bool) $show_titles;
$title  = (string) ($item['title'] ?? '');
$name   = $title !== '' ? $title : 'Photograph ' . pad($index + 1);
$alt    = trim((string) ($item['alt'] ?? '')) ?: $name;
$files  = Catalog::sources($item);
$best   = $files === [] ? null : $files[count($files) - 1];
$ratio  = $best !== null ? $best['w'] . '/' . $best['h'] : safe_ratio($item['ratio'] ?? '4/5', '4/5');   // real proportions win
$meta   = trim(implode(' · ', array_filter([(string) ($item['category_label'] ?? ''), (string) ($item['year'] ?? '')])), ' ·');
$colUrl = !empty($collection_link) && ($item['collection'] ?? '') !== '' ? url('collections/' . $item['collection']) : '';
?>
<li class="gallery-item" data-gallery-item data-id="<?= e($item['id'] ?? '') ?>" data-category="<?= e($item['category'] ?? '') ?>"
    data-collection="<?= e($item['collection'] ?? '') ?>"<?= isset($search) && is_string($search) ? ' data-search="' . e($search) . '"' : '' ?> data-pos="<?= (int) ($pos ?? $index) % 4 ?>" style="--ratio:<?= e($ratio) ?>"<?= !empty($hidden) ? ' hidden' : '' ?>>
  <figure class="gallery-item__figure">
    <a class="gallery-item__open" href="<?= e(url('image/' . ($item['id'] ?? ''))) ?>" data-viewer-open data-index="<?= $index ?>" data-cursor="View"
       data-curtain-title="<?= e($title) ?>" aria-label="<?= e('View ' . $name . ' fullscreen') ?>">
      <div class="gallery-item__media" data-depth>
        <?= media($item, ['eager' => empty($hidden) && ($pos ?? $index) === 0, 'ratio' => $ratio, 'alt' => $alt, 'label' => pad($index + 1), 'sources' => $files, 'sizes' => $sizes ?? '100vw']) ?>
      </div>
      <span class="gallery-item__view" aria-hidden="true"><span>View</span></span>
    </a>
    <?php if (($titles && ($title !== '' || $meta !== '')) || $colUrl !== ''): ?>
      <figcaption class="gallery-item__cap">
        <span class="gallery-item__num" aria-hidden="true"><?= e(pad($index + 1)) ?></span>
        <?php if ($titles && $title !== ''): ?><span class="gallery-item__title"><?= e($title) ?></span><?php endif; ?>
        <?php if ($titles && $meta !== ''): ?><span class="gallery-item__meta"><?= e($meta) ?></span><?php endif; ?>
        <?php if ($colUrl !== ''): ?>
          <a class="gallery-item__collection" href="<?= e($colUrl) ?>" data-curtain-title="<?= e($item['collection_title'] ?? '') ?>"
             aria-label="<?= e('View collection: ' . ($item['collection_title'] ?? '')) ?>"><span><?= e($item['collection_title'] ?? '') ?></span><?= icon('arrow-up-right') ?></a>
        <?php endif; ?>
      </figcaption>
    <?php endif; ?>
  </figure>
</li>
