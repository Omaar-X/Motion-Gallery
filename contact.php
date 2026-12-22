<?php
/**
 * Contact — minimalist. Channels (email, phone, WhatsApp, Facebook, Instagram, address, Google Maps)
 * come from data/site.json; any empty / invalid one is hidden (see contact_info()). Copy: data/contact.json.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$c    = Content::load('contact');
$site = site_info();
$info = contact_info($site);

$page = [
    'title'       => (string) ($c['seo']['title'] ?? 'Contact'),
    'description' => (string) ($c['seo']['description'] ?? ''),
    'path'        => '/contact',
    'body_class'  => 'page-contact',
    'styles'      => ['pages.css'],
    'nav'         => 'contact',
];
$page = seo_page($page, array_diff_key((array) ($c['seo'] ?? []), ['title' => 1]) + ['title' => $c['seo']['meta_title'] ?? '']);

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'contact']);
?>
<main id="main">
<?php
component('page-head', [
    'eyebrow' => $c['eyebrow'] ?? '(05) Contact',
    'lines'   => $c['title_lines'] ?? ['*Contact*'],
    'intro'   => $c['intro'] ?? '',
]);
?>
  <section class="contact section--tight" aria-label="Contact details">
    <div class="container contact__grid">
      <?php if ($info['channels'] !== []): ?>
      <div class="contact__channels">
        <h2 class="eyebrow" data-reveal><?= e($c['channels_heading'] ?? 'Reach us') ?></h2>
        <ul class="channel-list">
          <?php foreach ($info['channels'] as $ch): $external = str_starts_with($ch['href'], 'http'); ?>
            <li class="channel" data-reveal data-channel="<?= e($ch['key']) ?>">
              <a class="channel__link" href="<?= e($ch['href']) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?> data-cursor="<?= $external ? 'Open' : 'Write' ?>">
                <span class="channel__label"><?= e($ch['label']) ?></span>
                <span class="channel__value"><?= e($ch['value']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if ($info['address'] !== '' || $info['name'] !== '' || $info['hours'] !== ''): ?>
      <div class="contact__visit" data-channel="address">
        <h2 class="eyebrow" data-reveal><?= e($c['address_heading'] ?? 'Visit') ?></h2>
        <?php if ($info['address'] !== '' || $info['name'] !== ''): ?>
        <address class="contact__address" data-reveal><?= nl2br(e(trim($info['name'] . "\n" . $info['address']))) ?></address>
        <?php endif; ?>
        <?php if ($info['maps'] !== ''): ?>
          <a class="link-arrow" href="<?= e($info['maps']) ?>" target="_blank" rel="noopener noreferrer" data-reveal data-channel="maps">
            <span><?= e($c['maps_label'] ?? 'Open in Google Maps') ?></span>
          </a>
        <?php endif; ?>
        <?php if ($info['hours'] !== ''): ?>
          <h2 class="eyebrow contact__hours-title" data-reveal><?= e(($c['hours_heading'] ?? '') ?: 'Opening hours') ?></h2>
          <p class="contact__hours" data-reveal data-channel="hours"><?= nl2br(e($info['hours'])) ?></p>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ($info['channels'] === [] && $info['address'] === '' && $info['name'] === '' && $info['hours'] === ''): ?>
        <?php /* Nothing confirmed yet: no "coming soon" text and no invented details, only the way back into the collection. */ ?>
        <p class="contact__empty ah-reveal"><a class="ah-btn" href="<?= e(url('gallery')) ?>"><span class="ah-btn__label">View the collection</span></a></p>
      <?php endif; ?>
    </div>
    <?php if (!empty($c['note'])): ?>
      <p class="container contact__note" data-reveal><?= e($c['note']) ?></p>
    <?php endif; ?>
  </section>
</main>
<?php
component('footer');
include MG_ROOT . '/includes/partials/foot.php';