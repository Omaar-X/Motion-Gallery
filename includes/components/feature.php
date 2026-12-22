<?php
/** Featured exhibition / story split section. Data: home.json › feature */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$f = (array) Content::get('home.feature', []);
$meta = real_items($f['meta'] ?? []);
?>
<section class="feature section" id="story" data-section="story" aria-labelledby="feature-title">
  <div class="container feature__grid">
    <div class="feature__media" data-reveal="mask">
      <div class="feature__parallax" data-parallax="-10">
        <?= media($f, ['fill' => true, 'label' => 'Now showing', 'alt' => plain($f['title'] ?? 'Featured series')]) ?>
      </div>
      <span class="feature__badge" aria-hidden="true"><i></i> <?= e($f['eyebrow'] ?? 'Now showing') ?></span>
    </div>

    <div class="feature__body">
      <p class="eyebrow" data-reveal><?= e($f['eyebrow'] ?? '') ?></p>
      <h2 class="display-lg" id="feature-title" data-split="words"><?= rich($f['title'] ?? '') ?></h2>
      <p class="lede" data-reveal><?= e($f['text'] ?? '') ?></p>

      <?php if ($meta !== []): ?>
      <dl class="feature__meta" data-reveal>
        <?php foreach ($meta as $m): ?>
          <div>
            <dt><?= e($m['label'] ?? '') ?></dt>
            <dd><?= e($m['value'] ?? '') ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>

      <?php if (!empty($f['cta']['label'])): ?>
        <a class="btn btn--primary" href="<?= e(safe_href($f['cta']['href'] ?? '/')) ?>" data-magnetic data-reveal>
          <span class="btn__label"><?= e($f['cta']['label']) ?></span><?= icon('arrow-right', 'icon btn__icon') ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>
