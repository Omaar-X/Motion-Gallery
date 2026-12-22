<?php
/**
 * Site footer (dark): the name and one line on the left, the footer links and any real social addresses on the right,
 * copyright and tagline in a quiet last row. Social networks are written out as words and appear only with a real address.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site   = site_info();
$nav    = Content::load('navigation');
$foot   = Content::optional('footer');
$links  = real_items($nav['footer'] ?? []);
$social = ($foot['show_social'] ?? true) !== false ? social_links($site) : [];
$logo   = usable_image(Settings::group('branding')['logo_footer']);
$name   = (string) ($site['name'] ?? 'The Art House');
$word   = trim(implode(' ', array_map('strval', (array) ($site['wordmark'] ?? ['THE ART', 'HOUSE.']))));
$credit = trim((string) ($foot['copyright'] ?? '')) !== '' ? (string) $foot['copyright'] : $name . '. All rights reserved.';
$line   = trim((string) ($foot['note'] ?? '')) !== '' ? (string) $foot['note'] : 'An online exhibition of contemporary art.';
$motto  = (string) ($site['tagline'] ?? '');
$email  = (string) ($site['email'] ?? '');
?>
<footer class="site-footer ah-foot">
  <div class="container ah-foot__top">
    <div class="ah-foot__brand">
      <?php if ($logo !== null): ?>
        <img class="site-footer__logo" src="<?= e(image_url($logo)) ?>" alt="<?= e($name) ?>" loading="lazy">
      <?php else: ?>
        <p class="ah-foot__name"><?= e($word !== '' ? $word : $name) ?></p>
      <?php endif; ?>
      <p class="ah-foot__line"><?= e($line) ?></p>
    </div>

    <div class="ah-foot__links">
      <?php if ($links !== []): ?>
      <nav aria-label="Footer">
        <ul class="ah-foot__list">
          <?php foreach ($links as $l): ?>
            <li><a href="<?= e(safe_href($l['href'] ?? '/')) ?>"><?= e($l['label'] ?? '') ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <?php endif; ?>

      <?php if ($social !== [] || $email !== ''): ?>
      <ul class="ah-foot__list ah-foot__list--quiet" aria-label="Elsewhere">
        <?php foreach ($social as $s): ?>
          <li><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['label']) ?></a></li>
        <?php endforeach; ?>
        <?php if ($email !== ''): ?>
          <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
        <?php endif; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="container ah-foot__legal">
    <p>&copy; <?= e(date('Y')) ?> <?= e($credit) ?></p>
    <?php if ($motto !== ''): ?><p><?= e($motto) ?></p><?php endif; ?>
  </div>
</footer>
