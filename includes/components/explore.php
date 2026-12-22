<?php
/**
 * Two ways into the collection: a picture with its title and one line beneath it, the first one wider (ivory section).
 * Data: home.json › explore (admin panel › Homepage › Explore).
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
    <h2 class="ah-heading" id="explore-title" data-reveal><?= rich(($x['heading'] ?? '') ?: 'The collection') ?></h2>

    <div class="ah-explore__grid" data-count="<?= count($cards) ?>">
      <?php foreach ($cards as $card): ?>
        <a class="ah-card" href="<?= e(safe_href($card['href'] ?? '/gallery')) ?>" data-reveal data-cursor="View">
          <span class="ah-card__media">
            <?= media($card, ['fill' => true, 'sizes' => '(min-width: 768px) 55vw, 100vw', 'alt' => (string) (($card['alt'] ?? '') ?: $card['title'])]) ?>
          </span>
          <span class="ah-card__title"><?= e($card['title']) ?></span>
          <?php if (!empty($card['text'])): ?><span class="ah-card__text"><?= e($card['text']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
