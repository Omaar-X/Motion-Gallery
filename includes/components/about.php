<?php
/** About block with animated counters. Data: home.json › about */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$a     = (array) Content::get('home.about', []);
$stats = ($a['show_stats'] ?? true) !== false ? real_items($a['stats'] ?? []) : [];
?>
<section class="about section" id="about" data-section="about" aria-labelledby="about-title">
  <div class="container about__grid">
    <div class="about__media" data-reveal="mask">
      <div class="about__parallax" data-parallax="8">
        <?= media($a, ['fill' => true, 'label' => 'Studio portrait', 'alt' => 'Studio portrait']) ?>
      </div>
    </div>

    <div class="about__body">
      <p class="eyebrow" data-reveal><?= e(numbered($a['eyebrow'] ?? '')) ?></p>
      <h2 class="display-md" id="about-title" data-split="words"><?= rich($a['heading'] ?? '') ?></h2>
      <?php foreach ((array) ($a['paragraphs'] ?? []) as $p): ?>
        <p class="about__p" data-reveal><?= e($p) ?></p>
      <?php endforeach; ?>

      <?php if ($stats !== []): ?>
      <ul class="stats" data-stats>
        <?php foreach ($stats as $s): ?>
          <li class="stat" data-reveal>
            <span class="stat__value">
              <span data-count="<?= (int) ($s['value'] ?? 0) ?>"><?= (int) ($s['value'] ?? 0) ?></span><span class="stat__suffix"><?= e($s['suffix'] ?? '') ?></span>
            </span>
            <span class="stat__label"><?= e($s['label'] ?? '') ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</section>
