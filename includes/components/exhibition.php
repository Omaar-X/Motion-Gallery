<?php
/** Featured exhibition: full-width dark band, text on the left, a wide picture on the right. Data: home.json › exhibition. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$x = (array) Content::get('home.exhibition', []);
if (trim((string) ($x['heading'] ?? '')) === '') {
    return;
}
$cta = (array) ($x['cta'] ?? []);
?>
<section class="ah-show" id="exhibition" data-section="exhibition" aria-labelledby="show-title">
  <?php if (usable_image($x['image'] ?? '') !== null): ?>
    <div class="ah-show__media" data-reveal>
      <?= media($x, ['fill' => true, 'sizes' => '(min-width: 900px) 62vw, 100vw', 'alt' => (string) (($x['alt'] ?? '') ?: $x['heading'])]) ?>
    </div>
  <?php endif; ?>
  <div class="container ah-show__inner">
    <div class="ah-show__text">
      <h2 class="ah-show__title" id="show-title" data-reveal><?= rich($x['heading']) ?></h2>
      <?php if (!empty($x['text'])): ?><p class="ah-show__lede" data-reveal><?= e($x['text']) ?></p><?php endif; ?>
      <?php if (!empty($cta['label'])): ?>
        <p data-reveal><a class="ah-link" href="<?= e(safe_href($cta['href'] ?? '/gallery')) ?>"><?= e($cta['label']) ?></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
