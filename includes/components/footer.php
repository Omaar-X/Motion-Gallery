<?php
/**
 * Site footer (Phase 07, dark band): the wordmark and one line; then columns that appear only with real content —
 * the footer links, the confirmed contact details (e-mail, phone, WhatsApp, address, opening hours) and social icons.
 * A last row with the copyright year (computed), the tagline and a back-to-top button. Nothing is invented: sample
 * details are already removed by site_info(), and an empty column is not printed at all.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$site    = site_info();
$nav     = Content::load('navigation');
$foot    = Content::optional('footer');
$links   = real_items($nav['footer'] ?? []);
$social  = ($foot['show_social'] ?? true) !== false ? social_links($site) : [];
$info    = contact_info($site);
$logo    = usable_image(Settings::group('branding')['logo_footer']);
$name    = (string) ($site['name'] ?? 'The Art House');
$word    = trim(implode(' ', array_map('strval', (array) ($site['wordmark'] ?? ['THE ART', 'HOUSE.']))));
$credit  = trim((string) ($foot['copyright'] ?? '')) !== '' ? (string) $foot['copyright'] : $name . '. All rights reserved.';
$line    = trim((string) ($foot['note'] ?? '')) !== '' ? (string) $foot['note'] : 'An online exhibition of contemporary art.';
$motto   = (string) ($site['tagline'] ?? '');
$direct  = array_values(array_filter($info['channels'], static fn (array $c): bool => in_array($c['key'], ['email', 'phone', 'whatsapp'], true)));
$icons   = array_combine($k = ['facebook', 'instagram', 'whatsapp', 'linkedin', 'youtube'], $k);
$contact = $direct !== [] || $info['address'] !== '' || $info['hours'] !== '';
$cols    = ($links !== [] ? 1 : 0) + ($contact || $social !== [] ? 1 : 0);
?>
<footer class="site-footer ah-foot" style="--foot-cols: <?= max(1, $cols) ?>">
  <div class="container ah-foot__top">
    <div class="ah-foot__brand">
      <?php if ($logo !== null): ?>
        <img class="site-footer__logo" src="<?= e(image_url($logo)) ?>" alt="<?= e($name) ?>" loading="lazy">
      <?php else: ?>
        <p class="ah-foot__name"><?= e($word !== '' ? $word : $name) ?></p>
      <?php endif; ?>
      <p class="ah-foot__line"><?= e($line) ?></p>
    </div>

    <?php if ($links !== []): ?>
    <nav class="ah-foot__col" aria-label="Footer">
      <p class="ah-foot__label">Explore</p>
      <ul class="ah-foot__list">
        <?php foreach ($links as $l): ?>
          <li><a href="<?= e(safe_href($l['href'] ?? '/')) ?>"><?= e($l['label'] ?? '') ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <?php if ($contact || $social !== []): ?>
    <div class="ah-foot__col">
      <p class="ah-foot__label"><?= $contact ? 'Contact' : 'Follow' ?></p>
      <?php if ($contact): ?>
      <ul class="ah-foot__contact">
        <?php foreach ($direct as $c): $external = str_starts_with($c['href'], 'http'); ?>
          <li><a href="<?= e($c['href']) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon($c['key'] === 'email' ? 'mail' : $c['key']) ?><span><?= e($c['value']) ?></span></a></li>
        <?php endforeach; ?>
        <?php if ($info['address'] !== ''): ?>
          <li><?php if ($info['maps'] !== ''): ?><a href="<?= e($info['maps']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('pin') ?><span><?= e($info['address']) ?></span></a><?php else: ?><span><?= icon('pin') ?><?= e($info['address']) ?></span><?php endif; ?></li>
        <?php endif; ?>
        <?php if ($info['hours'] !== ''): ?>
          <li><span><?= icon('clock') ?><?= nl2br(e($info['hours'])) ?></span></li>
        <?php endif; ?>
      </ul>
      <?php endif; ?>
      <?php if ($social !== []): ?>
      <ul class="ah-foot__social" aria-label="Elsewhere">
        <?php foreach ($social as $s): $key = strtolower($s['label']); ?>
          <li><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>">
            <?= isset($icons[$key]) ? icon($icons[$key]) : '<span class="ah-foot__social-word">' . e($s['label']) . '</span>' ?>
          </a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="container ah-foot__legal">
    <p>&copy; <?= e(date('Y')) ?> <?= e($credit) ?></p>
    <?php if ($motto !== ''): ?><p class="ah-foot__motto"><?= e($motto) ?></p><?php endif; ?>
    <a class="ah-foot__top-btn" href="#top" data-to-top><span>Back to top</span></a>
  </div>
</footer>
