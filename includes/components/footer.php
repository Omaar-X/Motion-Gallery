<?php
/** Site footer with oversized wordmark. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site   = site_info();
$nav    = Content::load('navigation');
$foot   = Content::optional('footer');
$links  = real_items($nav['footer'] ?? []);
$social = ($foot['show_social'] ?? true) !== false ? social_links($site) : [];
$logo   = usable_image(Settings::group('branding')['logo_footer']);
$name   = (string) ($site['name'] ?? 'Motion Gallery');
$credit = trim((string) ($foot['copyright'] ?? '')) !== '' ? (string) $foot['copyright'] : $name . '. All rights reserved.';
$note   = (string) ($foot['note'] ?? 'All photographs © the artist. Placeholder visuals shown until originals are added.');
$word  = $site['wordmark'] ?? ['MOTION', 'GALLERY'];
?>
<footer class="site-footer">
  <div class="container site-footer__grid">
    <div class="site-footer__col site-footer__about">
      <?php if ($logo !== null): ?><img class="site-footer__logo" src="<?= e(image_url($logo)) ?>" alt="<?= e($name) ?>" loading="lazy"><?php endif; ?>
      <p class="site-footer__tag"><?= e($site['tagline'] ?? '') ?></p>
      <p class="muted"><?= e($site['location'] ?? '') ?></p>
    </div>

    <nav class="site-footer__col" aria-label="Footer">
      <p class="site-footer__label"><?= e(($foot['explore_label'] ?? '') ?: 'Explore') ?></p>
      <ul>
        <?php foreach ($links as $l): if (!is_array($l)) { continue; } ?>
          <li><a class="link-underline" href="<?= e(safe_href($l['href'] ?? '/')) ?>"><?= e($l['label'] ?? '') ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="site-footer__col">
      <?php if ($social !== []): ?>
      <p class="site-footer__label"><?= e(($foot['follow_label'] ?? '') ?: 'Follow') ?></p>
      <ul>
        <?php foreach ($social as $s): ?>
          <li><a class="link-underline" href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <div class="site-footer__col site-footer__top">
      <?php if (($foot['show_top'] ?? true) !== false): ?><a class="icon-btn icon-btn--lg" href="#top" aria-label="Back to top" data-to-top><?= icon('arrow-up') ?></a><?php endif; ?>
    </div>
  </div>

  <?php if (($foot['show_wordmark'] ?? true) !== false): ?>
  <p class="site-footer__word" aria-hidden="true"><span><?= e($word[0] ?? 'MOTION') ?></span><span><?= e($word[1] ?? 'GALLERY') ?></span></p>
  <?php endif; ?>

  <div class="container site-footer__legal">
    <p>&copy; <?= e(date('Y')) ?> <?= e($credit) ?></p>
    <?php if ($note !== ''): ?><p class="muted"><?= e($note) ?></p><?php endif; ?>
  </div>
</footer>
