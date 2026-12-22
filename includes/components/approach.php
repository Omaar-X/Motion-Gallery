<?php
/** Three-step approach. Data: home.json › approach */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$a     = (array) Content::get('home.approach', []);
$steps = real_items($a['steps'] ?? []);
?>
<section class="approach section" id="approach" data-section="approach" aria-labelledby="approach-title">
  <div class="container">
    <header class="section-heading section-heading--split">
      <div>
        <p class="eyebrow" data-reveal><?= e(numbered($a['eyebrow'] ?? '(04) Approach')) ?></p>
        <h2 class="section-heading__title display-md" id="approach-title" data-split="words"><?= rich($a['heading'] ?? 'Approach') ?></h2>
      </div>
      <p class="lede" data-reveal><?= e($a['intro'] ?? '') ?></p>
    </header>

    <ol class="approach__list">
      <?php foreach ($steps as $i => $step): ?>
        <li class="approach__item" data-reveal>
          <span class="approach__num"><?= e(trim((string) ($step['number'] ?? '')) !== '' ? $step['number'] : pad($i + 1)) ?></span>
          <h3 class="approach__title"><?= e($step['title'] ?? '') ?></h3>
          <p class="approach__text"><?= e($step['text'] ?? '') ?></p>
          <span class="approach__line" aria-hidden="true"></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
