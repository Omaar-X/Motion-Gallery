<?php
/** Horizontal collections rail (pinned on desktop, swipe + snap on touch). Data: collections.json */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$data  = Content::load('collections');
$rail  = (array) Content::get('home.collections', []);
$items = Catalog::collections();          // published collections only
if (!empty($rail['ids'])) {               // a chosen selection, in the chosen order
    $items = array_values(array_filter(array_map(static fn ($slug): ?array => is_string($slug) ? Catalog::collection($slug) : null, (array) $rail['ids'])));
}
foreach (array_reverse(Catalog::collections()) as $collection) {
    if (empty($collection['featured'])) continue;
    $items = array_values(array_filter($items, static fn ($c) => $c['slug'] !== $collection['slug']));
    array_unshift($items, $collection);
}
if ($items === []) {
    return;
}
?>
<section class="collections" id="collections" data-collections data-section="collections" aria-labelledby="collections-title">
  <div class="collections__pin" data-pin>
    <div class="container collections__head">
      <div class="collections__heading">
        <p class="eyebrow" data-reveal><?= e(numbered($rail['eyebrow'] ?? '(02) Work')) ?></p>
        <h2 class="display-md" id="collections-title" data-split="words"><?= rich($data['heading'] ?? 'Collections') ?></h2>
      </div>
      <div class="collections__aside">
        <p class="lede" data-reveal><?= e($data['intro'] ?? '') ?></p>
        <p class="collections__hint" aria-hidden="true"><span data-collections-hint>Swipe</span><?= icon('arrow-right', 'icon') ?></p>
      </div>
    </div>

    <div class="collections__viewport" data-viewport>
      <ul class="collections__track" data-track tabindex="0" aria-label="Collections — scroll horizontally">
        <?php foreach ($items as $i => $item): ?>
          <?php component('collection-card', ['item' => $item, 'index' => $i]); ?>
        <?php endforeach; ?>
        <li class="collections__end" aria-hidden="true"><span>Archive<br>continues</span></li>
      </ul>
    </div>

    <div class="container collections__foot">
      <div class="collections__progress" aria-hidden="true"><span data-collections-progress></span></div>
      <p class="collections__total" aria-hidden="true"><?= e(pad(count($items))) ?> series</p>
    </div>
  </div>
</section>
