<?php
/**
 * Homepage opening (THE ART HOUSE): the title on the left, the picture on the right, fading into the dark ground.
 * With more than one picture they change slowly; two quiet text buttons (Previous / Next) are then shown.
 * assets/js/modules/hero.js runs the change, swipe and keyboard. Data: data/hero.json (admin panel › Homepage › Hero).
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$hero   = Content::load('hero');
$slides = array_values(array_filter(real_items($hero['slides'] ?? []), static fn (array $s): bool =>
    empty($s['image']) || usable_image($s['image']) !== null
));
usort($slides, static fn (array $a, array $b): int => !empty($b['featured']) <=> !empty($a['featured']));
$slides = $slides ?: [['title' => '', 'tone' => 'mono', 'shape' => 'arch']];
$total  = count($slides);
$lines  = array_slice(array_values(array_filter((array) ($hero['title_lines'] ?? ['Art is not', 'just seen.', '*It is felt.*']), 'is_string')), 0, 3);
$delay  = max(3000, (int) ($hero['autoplay_ms'] ?? 6500));
$cta    = (array) ($hero['primary_cta'] ?? []);
$cta2   = (array) ($hero['secondary_cta'] ?? []);
?>
<section class="ah-hero" id="top" data-hero data-autoplay="<?= $delay ?>" data-section="top"
         <?= $total > 1 ? 'aria-roledescription="carousel" aria-label="Featured pictures"' : 'aria-label="Introduction"' ?>>

  <div class="ah-hero__media" data-hero-slides>
    <?php foreach ($slides as $i => $slide): ?>
      <figure class="ah-hero__slide<?= $i === 0 ? ' is-active' : '' ?>" data-slide
              <?= $total > 1 ? 'aria-roledescription="slide" aria-label="' . ($i + 1) . ' of ' . $total . '"' : '' ?><?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
        <?= media($slide, ['fill' => true, 'eager' => $i === 0, 'sizes' => '(min-width: 900px) 62vw, 100vw', 'alt' => (string) (($slide['alt'] ?? '') ?: ($slide['title'] ?? ''))]) ?>
      </figure>
    <?php endforeach; ?>
  </div>

  <div class="ah-hero__inner container">
    <div class="ah-hero__text">
      <?php if (!empty($hero['eyebrow'])): ?>
        <p class="ah-hero__eyebrow" data-hero-fade><?= e($hero['eyebrow']) ?></p>
      <?php endif; ?>

      <h1 class="ah-hero__title" data-hero-title>
        <?php foreach ($lines as $line): ?>
          <span class="line"><span class="line__in"><?= rich($line) ?></span></span>
        <?php endforeach; ?>
      </h1>

      <?php if (!empty($hero['lede'])): ?>
        <p class="ah-hero__lede" data-hero-fade><?= e($hero['lede']) ?></p>
      <?php endif; ?>

      <?php if (!empty($cta['label']) || !empty($cta2['label'])): ?>
      <p class="ah-hero__actions" data-hero-fade>
        <?php if (!empty($cta['label'])): ?>
          <a class="ah-link" href="<?= e(safe_href($cta['href'] ?? '/gallery')) ?>"><?= e($cta['label']) ?></a>
        <?php endif; ?>
        <?php if (!empty($cta2['label'])): ?>
          <a class="ah-link ah-link--quiet" href="<?= e(safe_href($cta2['href'] ?? '/about')) ?>"><?= e($cta2['label']) ?></a>
        <?php endif; ?>
      </p>
      <?php endif; ?>
    </div>

    <?php if ($total > 1): ?>
      <p class="ah-hero__controls">
        <button type="button" data-hero-prev>Previous</button>
        <button type="button" data-hero-next>Next</button>
      </p>
    <?php endif; ?>
  </div>
</section>
