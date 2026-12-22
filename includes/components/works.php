<?php
/**
 * "Selected works": chosen gallery images in an asymmetric composition (a tall picture beside a wide one, a panorama, then three of one height).
 * Every picture opens in the fullscreen viewer of the homepage (title, category, description, previous / next).
 * The list carries the gallery's data-gallery / data-gallery-item marks, which is what viewer.js opens in place.
 * Data: home.json › works (ids, labels). Not printed while no chosen image has a real picture.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$w     = (array) Content::get('home.works', []);
$items = home_works();
if ($items === []) {
    return;
}
?>
<section class="ah-works ah-section" id="works" data-section="works" aria-labelledby="works-title">
  <div class="container">
    <div class="ah-head">
      <h2 class="ah-heading" id="works-title" data-reveal><?= rich(($w['heading'] ?? '') ?: 'Selected works') ?></h2>
      <?php if (trim((string) ($w['intro'] ?? '')) !== ''): ?><p class="ah-head__intro" data-reveal><?= e($w['intro']) ?></p><?php endif; ?>
    </div>

    <ul class="ah-works__grid" data-gallery data-count="<?= count($items) ?>">
      <?php foreach ($items as $i => $item):
          $title = $item['title'] !== '' ? $item['title'] : 'Artwork ' . pad($i + 1); ?>
        <li class="ah-work" data-gallery-item data-id="<?= e($item['id']) ?>">
          <a class="ah-work__open" href="<?= e(url('image/' . $item['id'])) ?>" data-viewer-open data-index="<?= $i ?>" data-cursor="View"
             aria-label="<?= e('View ' . $title . ' fullscreen') ?>">
            <span class="ah-work__media gallery-item__media">
              <?= media($item, ['fill' => true, 'sizes' => '(min-width: 700px) 66vw, 100vw', 'alt' => (string) ($item['alt'] ?: $title)]) ?>
            </span>
          </a>
          <?php if ($item['label'] !== ''): ?><p class="ah-work__caption"><?= e($item['label']) ?></p><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
