<?php
/**
 * The main hall (Phase 07): a wide dark band with the gallery photograph across it, a soft shade under the words and a
 * gentle scroll depth on large screens (assets/js/core/reveal.js; off on phones and with reduced motion).
 * Data: home.json › exhibition.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$x = (array) Content::get('home.exhibition', []);
if (trim((string) ($x['heading'] ?? '')) === '') {
    return;
}
$cta  = (array) ($x['cta'] ?? []);
$img  = usable_image($x['image'] ?? '');
$size = $img !== null ? image_size($img) : null;
$pano = $size !== null && $size[1] > 0 && $size[0] / $size[1] >= 3;
?>
<section class="ah-show<?= $pano ? ' ah-show--panorama' : '' ?>"<?= $pano ? ' style="--pano: ' . (int) $size[0] . ' / ' . (int) $size[1] . '"' : '' ?> id="exhibition" data-section="exhibition" aria-labelledby="show-title">
  <?php if ($img !== null): ?>
    <div class="ah-show__media">
      <?= media($x, ['fill' => true, 'sizes' => $pano ? '(min-width: 700px) 100vw, 250vw' : '(min-width: 900px) 100vw, 134vw', 'alt' => (string) (($x['alt'] ?? '') ?: $x['heading'])]) ?>
    </div>
    <div class="ah-show__shade" aria-hidden="true"></div>
  <?php endif; ?>
  <div class="container ah-show__inner">
    <div class="ah-show__text">
      <h2 class="ah-show__title ah-reveal" id="show-title"><?= rich($x['heading']) ?></h2>
      <?php if (!empty($x['text'])): ?><p class="ah-show__lede ah-reveal" style="--d:1"><?= e($x['text']) ?></p><?php endif; ?>
      <?php if (!empty($cta['label'])): ?>
        <p class="ah-reveal" style="--d:2"><a class="ah-btn" href="<?= e(safe_href($cta['href'] ?? '/gallery')) ?>"><span class="ah-btn__label"><?= e($cta['label']) ?></span></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
