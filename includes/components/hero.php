<?php
/** Full-screen cinematic hero: slideshow + kinetic title + controls. Data: data/hero.json */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$hero   = Content::load('hero');
$slides = real_items($hero['slides'] ?? []) ?: [['title' => '', 'tone' => 'dusk', 'shape' => 'horizon']];
$slides = array_values(array_filter($slides, static fn ($s) =>
    empty($s['image']) || !str_starts_with($s['image'], 'uploads/media/') || usable_image($s['image']) !== null
)) ?: [['title' => '', 'tone' => 'dusk', 'shape' => 'horizon']];
usort($slides, static fn ($a,$b) => !empty($b['featured']) <=> !empty($a['featured']));
$total  = count($slides);
$lines  = (array) ($hero['title_lines'] ?? ['Light,', 'in *motion.*']);
$first  = $slides[0] ?? [];
$delay  = max(3000, (int) ($hero['autoplay_ms'] ?? 6500));
$meta   = static fn (array $s): string => implode(' · ', array_filter([(string) ($s['place'] ?? ''), (string) ($s['year'] ?? '')], static fn (string $v): bool => $v !== ''));
?>
<section class="hero" id="top" data-hero data-autoplay="<?= $delay ?>" data-section="top"
         aria-roledescription="carousel" aria-label="Featured series">

  <div class="hero__slides" data-hero-slides>
    <?php foreach ($slides as $i => $slide): ?>
      <article class="hero__slide<?= $i === 0 ? ' is-active' : '' ?>" data-slide
               data-title="<?= e($slide['title'] ?? '') ?>"
               data-place="<?= e($slide['place'] ?? '') ?>"
               data-year="<?= e($slide['year'] ?? '') ?>"
               data-href="<?= e(safe_href($slide['href'] ?? '/')) ?>"
               data-button="<?= e(($slide['button'] ?? '') ?: 'View series') ?>"
               aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= $total ?>"
               <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
        <div class="hero__media">
          <?= media($slide, ['fill' => true, 'eager' => $i === 0, 'label' => 'Frame ' . pad($i + 1)]) ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="hero__shade" aria-hidden="true"></div>

  <div class="hero__viewfinder" aria-hidden="true">
    <i class="vf vf--tl"></i><i class="vf vf--tr"></i><i class="vf vf--bl"></i><i class="vf vf--br"></i>
    <span class="hero__rec"><b></b> REC <time data-timecode>00:00:00</time></span>
  </div>

  <div class="hero__content container">
    <?php if (!empty($hero['eyebrow'])): ?>
      <p class="eyebrow hero__eyebrow" data-hero-fade><?= e($hero['eyebrow']) ?></p>
    <?php endif; ?>

    <h1 class="hero__title display-xl" data-hero-title>
      <?php foreach ($lines as $line): ?>
        <span class="line"><span class="line__in"><?= rich($line) ?></span></span>
      <?php endforeach; ?>
    </h1>

    <div class="hero__sub" data-hero-fade>
      <?php if (!empty($hero['lede'])): ?>
        <p class="hero__lede lede"><?= e($hero['lede']) ?></p>
      <?php endif; ?>
      <div class="hero__actions">
        <?php if (!empty($hero['primary_cta']['label'])): ?>
          <a class="btn btn--primary" href="<?= e(safe_href($hero['primary_cta']['href'] ?? '/#collections')) ?>" data-magnetic>
            <span class="btn__label"><?= e($hero['primary_cta']['label']) ?></span><?= icon('arrow-right', 'icon btn__icon') ?>
          </a>
        <?php endif; ?>
        <?php if (!empty($hero['secondary_cta']['label'])): ?>
          <a class="btn btn--text" href="<?= e(safe_href($hero['secondary_cta']['href'] ?? '/#about')) ?>">
            <span class="btn__label"><?= e($hero['secondary_cta']['label']) ?></span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="hero__bar container" data-hero-fade>
    <div class="hero__caption">
      <p class="hero__count" aria-hidden="true"><b data-hero-current>01</b><span>/</span><span data-hero-total><?= e(pad($total)) ?></span></p>
      <div class="hero__caption-text" data-hero-caption aria-live="off">
        <p class="hero__caption-title" data-caption-title><?= e($first['title'] ?? '') ?></p>
        <p class="hero__caption-meta" data-caption-meta><?= e($meta($first)) ?></p>
      </div>
      <a class="link-arrow hero__caption-link" href="<?= e(safe_href($first['href'] ?? '/')) ?>" data-caption-link data-cursor="View">
        <span data-caption-button><?= e(($first['button'] ?? '') ?: 'View series') ?></span><?= icon('arrow-up-right', 'icon') ?>
      </a>
    </div>

    <div class="hero__progress" aria-hidden="true"><span data-hero-progress></span></div>

    <div class="hero__controls"<?= $total < 2 ? ' hidden' : '' ?>>
      <button class="icon-btn" type="button" data-hero-prev aria-label="Previous slide"><?= icon('arrow-left') ?></button>
      <button class="icon-btn" type="button" data-hero-next aria-label="Next slide"><?= icon('arrow-right') ?></button>
    </div>
  </div>

  <a class="hero__scroll" href="#intro" aria-label="Scroll to content" data-hero-fade>
    <span>Scroll</span><i></i>
  </a>
</section>
