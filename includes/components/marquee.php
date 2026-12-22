<?php
/** Infinite kinetic text band. Data: home.json › marquee. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$words = array_values(array_filter((array) Content::get('home.marquee', []), 'is_string'));
if ($words === []) {
    return;
}
?>
<div class="marquee" data-marquee>
  <p class="sr-only"><?= e(implode(', ', $words)) ?></p>
  <div class="marquee__track" aria-hidden="true" data-marquee-track>
    <?php for ($g = 0; $g < 2; $g++): ?>
      <div class="marquee__group">
        <?php for ($r = 0; $r < 2; $r++): foreach ($words as $i => $word): ?>
          <span class="marquee__item<?= $i % 2 ? ' is-outline' : '' ?>"><?= e($word) ?></span>
          <span class="marquee__sep"></span>
        <?php endforeach; endfor; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>
