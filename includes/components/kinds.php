<?php
/**
 * The collection by kind (Phase 07): one card per gallery category that has published pictures, with the first real
 * photograph of that kind as its cover and the number of works. Used on the Exhibitions page while no series exist,
 * so the page never shows an empty list. Everything comes from gallery.json; nothing is written here.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$kinds = [];
foreach (Catalog::categories() as $cat) {
    $cover = null;
    foreach (Catalog::images(null, $cat['slug']) as $img) {
        if (usable_image($img['image'] ?? '') !== null) { $cover = $img; break; }
    }
    if ($cover !== null) {
        $dim = image_size((string) $cover['image']);
        if ($dim !== null && $dim[1] > $dim[0] && empty($cover['focus'])) { $cover['focus'] = '50% 82%'; }
        $kinds[] = ['cat' => $cat, 'cover' => $cover];
    }
}
if ($kinds === []) {
    return;
}
?>
<section class="ah-kinds" aria-labelledby="kinds-title">
  <div class="container">
    <h2 class="ah-kinds__title ah-reveal" id="kinds-title">The collection by kind</h2>
    <ul class="ah-kinds__grid">
      <?php foreach ($kinds as $i => ['cat' => $cat, 'cover' => $cover]): ?>
        <li>
          <a class="ah-kind" href="<?= e(url('gallery')) ?>?category=<?= e(rawurlencode($cat['slug'])) ?>" data-cursor="View">
            <span class="ah-kind__media ah-mask" style="--d:<?= $i % 2 ?>"><?= media($cover, ['fill' => true, 'sizes' => '(min-width: 768px) 45vw, 100vw', 'alt' => '']) ?></span>
            <span class="ah-kind__body ah-reveal">
              <span class="ah-kind__name"><?= e($cat['label']) ?></span>
              <span class="ah-kind__count"><?= e(Catalog::countLabel((int) $cat['count'])) ?></span>
            </span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
