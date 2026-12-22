<?php
/**
 * The collection (Phase 07): numbered ways into the collection in an asymmetric composition — the first picture large,
 * the second narrower and lower. Each has a title, a short line and an arrow. Data: home.json › explore.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$x     = (array) Content::get('home.explore', []);
$cards = array_values(array_filter(real_items($x['cards'] ?? []), static fn (array $c): bool => trim((string) ($c['title'] ?? '')) !== ''));
if ($cards === []) {
    return;
}
?>
<section class="ah-explore ah-section" id="explore" data-section="explore" aria-labelledby="explore-title">
  <div class="container">
    <div class="ah-head">
      <h2 class="ah-heading ah-reveal" id="explore-title"><?= rich(($x['heading'] ?? '') ?: 'The collection') ?></h2>
      <?php if (trim((string) ($x['intro'] ?? '')) !== ''): ?><p class="ah-head__intro ah-reveal" style="--d:1"><?= e($x['intro']) ?></p><?php endif; ?>
    </div>

    <div class="ah-explore__grid" data-count="<?= count($cards) ?>">
      <?php foreach ($cards as $i => $card): ?>
        <a class="ah-card" href="<?= e(safe_href($card['href'] ?? '/gallery')) ?>" data-cursor="View">
          <span class="ah-card__media ah-mask" style="--d:<?= $i ?>">
            <?= media($card, ['fill' => true, 'sizes' => $i === 0 ? '(min-width: 768px) 58vw, 100vw' : '(min-width: 768px) 34vw, 100vw', 'alt' => (string) (($card['alt'] ?? '') ?: $card['title'])]) ?>
          </span>
          <span class="ah-card__body ah-reveal" style="--d:<?= $i + 2 ?>">
            <span class="ah-card__title"><?= e($card['title']) ?></span>
            <?php if (!empty($card['text'])): ?><span class="ah-card__text"><?= e($card['text']) ?></span><?php endif; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
