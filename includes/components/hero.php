<?php
/**
 * Homepage opening (THE ART HOUSE, Phase 07): a full-bleed gallery photograph, 85–95 % of the screen high, with the title
 * on a soft dark-to-clear shade on the left. With more than one picture they cross-fade every few seconds; a slide counter,
 * a thin gold progress line, previous / next and play / pause appear only then.
 * assets/js/modules/hero.js runs the slideshow (swipe, keyboard, pause when the tab is hidden, reduced motion).
 * Data: data/hero.json (admin panel › Homepage › Hero). A slide's "zoom" (default on) allows the slow camera movement —
 * switch it off for a photograph of a single artwork so the work is never magnified or cropped further.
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
$delay  = max(3000, (int) ($hero['autoplay_ms'] ?? 6000));
$cta    = (array) ($hero['primary_cta'] ?? []);
$cta2   = (array) ($hero['secondary_cta'] ?? []);
?>
<section class="ah-hero<?= $total > 1 ? ' is-slideshow' : '' ?>" id="top" data-hero data-autoplay="<?= $delay ?>" data-section="top"
         style="--hero-zoom: <?= $delay + 1000 ?>ms"
         <?= $total > 1 ? 'aria-roledescription="carousel" aria-label="Pictures from the gallery"' : 'aria-label="Introduction"' ?>>

  <div class="ah-hero__media" data-hero-slides>
    <?php foreach ($slides as $i => $slide): ?>
      <figure class="ah-hero__slide<?= $i === 0 ? ' is-active' : '' ?>" data-slide
              data-title="<?= e((string) ($slide['title'] ?? '')) ?>"<?= ($slide['zoom'] ?? true) !== false ? ' data-zoom' : '' ?>
              <?= $total > 1 ? 'role="group" aria-roledescription="slide" aria-label="' . ($i + 1) . ' of ' . $total . '"' : '' ?><?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
        <?= media($slide, ['fill' => true, 'eager' => $i === 0, 'sizes' => '(max-aspect-ratio: 4/3) 134vh, 100vw', 'alt' => (string) (($slide['alt'] ?? '') ?: ($slide['title'] ?? ''))]) ?>
      </figure>
    <?php endforeach; ?>
  </div>
  <div class="ah-hero__shade" aria-hidden="true"></div>

  <div class="ah-hero__inner container">
    <div class="ah-hero__text">
      <?php if (!empty($hero['eyebrow'])): ?>
        <p class="ah-hero__eyebrow" data-hero-fade><?= e($hero['eyebrow']) ?></p>
      <?php endif; ?>

      <h1 class="ah-hero__title" data-hero-title>
        <?php foreach ($lines as $i => $line): ?>
          <span class="line" style="--l:<?= (int) $i ?>"><span class="line__in"><?= rich($line) ?></span></span>
        <?php endforeach; ?>
      </h1>

      <?php if (!empty($hero['lede'])): ?>
        <p class="ah-hero__lede" data-hero-fade><?= e($hero['lede']) ?></p>
      <?php endif; ?>

      <?php if (!empty($cta['label']) || !empty($cta2['label'])): ?>
      <p class="ah-hero__actions" data-hero-fade>
        <?php if (!empty($cta['label'])): ?>
          <a class="ah-btn" href="<?= e(safe_href($cta['href'] ?? '/gallery')) ?>"><span class="ah-btn__label"><?= e($cta['label']) ?></span></a>
        <?php endif; ?>
        <?php if (!empty($cta2['label'])): ?>
          <a class="ah-link" href="<?= e(safe_href($cta2['href'] ?? '/about')) ?>"><?= e($cta2['label']) ?></a>
        <?php endif; ?>
      </p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($total > 1): ?>
    <div class="ah-hero__bar container" data-hero-bar>
      <p class="ah-hero__caption" data-hero-caption aria-hidden="true"><?= e((string) ($slides[0]['title'] ?? '')) ?></p>
      <button type="button" class="ah-hero__btn ah-hero__btn--toggle" data-hero-toggle aria-label="Pause the slideshow">
        <?= icon('pause', 'icon icon--pause') ?><?= icon('play', 'icon icon--play') ?>
      </button>
      <p class="sr-only" aria-live="polite" data-hero-live></p>
    </div>
  <?php endif; ?>
</section>
