<?php
/**
 * Premium logo introduction. Only visible when <html> has .is-loading
 * (set once per session by head.php). The mark is drawn, the wordmark's letters
 * rise one by one, then the curtain lifts.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site = Content::load('site');
$word = $site['wordmark'] ?? ['MOTION', 'GALLERY'];
$logo = usable_image(Settings::group('branding')['logo_intro']);
?>
<div class="preloader" data-preloader aria-hidden="true">
  <div class="preloader__inner" data-preloader-inner>
    <?php if ($logo !== null): ?>
    <img class="preloader__logo" src="<?= e(image_url($logo)) ?>" alt="" data-preloader-logo>
    <?php else: ?>
    <svg class="preloader__mark" viewBox="0 0 40 40" fill="none" focusable="false">
      <circle class="pm-ring" cx="24" cy="20" r="11.5" stroke-width="1" data-pm-ring/>
      <circle class="pm-dot" cx="24" cy="20" r="4" data-pm-dot/>
      <path class="pm-trail" d="M2 14h10M0 20h8M3 26h9" stroke-width="1" stroke-linecap="round" data-pm-trail/>
    </svg>
    <p class="preloader__word" data-preloader-word>
      <span><?= e($word[0] ?? 'MOTION') ?></span>
      <span><?= e($word[1] ?? 'GALLERY') ?></span>
    </p>
    <?php endif; ?>
    <p class="preloader__tag" data-preloader-tag><?= e($site['tagline'] ?? '') ?></p>
  </div>
  <div class="preloader__foot">
    <span class="preloader__bar"><i data-preloader-bar></i></span>
    <span class="preloader__count"><span data-preloader-count>000</span><small>%</small></span>
  </div>
</div>
