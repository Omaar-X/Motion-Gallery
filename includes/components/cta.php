<?php
/** Closing call-to-action. Data: home.json › cta, site.json (email, social). */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$c    = (array) Content::get('home.cta', []);
$site = site_info();
$mail = in_array('email', (array) ($site['hidden_channels'] ?? []), true) ? '' : (string) ($site['email'] ?? '');
$links = social_links($site);
?>
<section class="cta section" id="contact" data-section="contact" aria-labelledby="cta-title">
  <div class="container cta__inner">
    <p class="eyebrow" data-reveal><?= e(numbered($c['eyebrow'] ?? '')) ?></p>
    <h2 class="cta__title display-lg" id="cta-title" data-split="words"><?= rich($c['heading'] ?? '') ?></h2>

    <div class="cta__row">
      <p class="lede" data-reveal><?= e($c['text'] ?? '') ?></p>
      <?php if ($mail !== ''): ?>
        <a class="btn btn--primary btn--lg" href="mailto:<?= e($mail) ?>" data-magnetic data-reveal>
          <span class="btn__label"><?= e($c['button']['label'] ?? 'Start a conversation') ?></span><?= icon('arrow-up-right', 'icon btn__icon') ?>
        </a>
      <?php else: ?>
        <a class="btn btn--primary btn--lg" href="<?= e(url('contact')) ?>" data-magnetic data-reveal>
          <span class="btn__label"><?= e($c['button']['label'] ?? 'Start a conversation') ?></span><?= icon('arrow-right', 'icon btn__icon') ?>
        </a>
      <?php endif; ?>
    </div>

    <?php if ($mail !== '' || $links !== []): ?>
    <div class="cta__details" data-reveal>
      <?php if ($mail !== ''): ?>
        <a class="link-underline cta__mail" href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a>
      <?php endif; ?>
      <ul class="social" aria-label="Social profiles">
        <?php foreach ($links as $s): ?>
          <li><a class="link-underline" href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</section>

