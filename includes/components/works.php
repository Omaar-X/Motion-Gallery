<?php
/**
 * "Selected works" (Phase 07): chosen gallery images in an editorial grid of mixed formats — a portrait beside a large
 * landscape, a wide panorama, then a square, a landscape and a portrait. Numbered captions; a "View" cursor on fine pointers.
 * Every picture opens in the fullscreen viewer of the homepage (the list carries the gallery's data-gallery marks).
 * Data: home.json › works (ids, labels, more). Not printed while no chosen image has a real picture.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$w     = (array) Content::get('home.works', []);
$items = home_works();
if ($items === []) {
    return;
}
// six pictures sit in frames of different shapes: ask for a file that is still sharp after the crop
$sizes = count($items) === 6 ? ['30vw', '56vw', '100vw', '52vw', '32vw', '42vw'] : [];
$more = (array) ($w['more'] ?? ['label' => 'View all artworks', 'href' => '/gallery']);
?>
<section class="ah-works ah-section" id="works" data-section="works" aria-labelledby="works-title">
  <div class="container">
    <div class="ah-head">
      <h2 class="ah-heading ah-reveal" id="works-title"><?= rich(($w['heading'] ?? '') ?: 'Selected works') ?></h2>
      <?php if (trim((string) ($w['intro'] ?? '')) !== ''): ?><p class="ah-head__intro ah-reveal" style="--d:1"><?= e($w['intro']) ?></p><?php endif; ?>
    </div>

    <ul class="ah-works__grid" data-gallery data-count="<?= count($items) ?>">
      <?php foreach ($items as $i => $item):
          $title = $item['title'] !== '' ? $item['title'] : 'Artwork ' . pad($i + 1); ?>
        <li class="ah-work" data-gallery-item data-id="<?= e($item['id']) ?>">
          <a class="ah-work__open ah-mask" style="--d:<?= $i % 3 ?>" href="<?= e(url('image/' . $item['id'])) ?>" data-viewer-open data-index="<?= $i ?>" data-cursor="View"
             aria-label="<?= e('View ' . $title . ' fullscreen') ?>">
            <span class="ah-work__media gallery-item__media">
              <?= media($item, ['fill' => true, 'sizes' => '(min-width: 700px) ' . ($sizes[$i] ?? '60vw') . ', ' . ($i === 2 ? '170vw' : '134vw'), 'alt' => (string) ($item['alt'] ?: $title)]) ?>
            </span>
          </a>
          <?php if ($item['label'] !== ''): ?>
            <p class="ah-work__caption ah-reveal" style="--d:<?= $i % 3 + 2 ?>"><?= e($item['label']) ?></p>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if (trim((string) ($more['label'] ?? '')) !== ''): ?>
      <p class="ah-works__more ah-reveal"><a class="ah-btn" href="<?= e(safe_href($more['href'] ?? '/gallery')) ?>"><span class="ah-btn__label"><?= e($more['label']) ?></span></a></p>
    <?php endif; ?>
  </div>
</section>
