<?php
/** Large scroll-scrubbed manifesto paragraph. Data: home.json › statement. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$s = (array) Content::get('home.statement', []);
$animate = ($s['animate'] ?? true) !== false;
?>
<section class="statement section" id="intro" data-section="intro">
  <div class="container statement__grid">
    <p class="eyebrow statement__eyebrow" data-reveal><?= e(numbered($s['eyebrow'] ?? '')) ?></p>
    <div class="statement__body">
      <p class="statement__text display-md"<?= $animate ? ' data-scrub' : '' ?>><?= rich($s['text'] ?? '') ?></p>
      <?php if (!empty($s['description'])): ?>
        <p class="lede statement__more" data-reveal><?= nl2br(e($s['description'])) ?></p>
      <?php endif; ?>
      <?php if (!empty($s['cta']['label'])): ?>
        <a class="link-arrow" href="<?= e(safe_href($s['cta']['href'] ?? '/#about')) ?>" data-reveal>
          <span><?= e($s['cta']['label']) ?></span><?= icon('arrow-right', 'icon') ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>
