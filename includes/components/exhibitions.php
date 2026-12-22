<?php
/**
 * Exhibitions (Phase 07, optional): grouped as Ongoing, Upcoming and Past from their dates in Asia/Dhaka time
 * (exhibition_status() in helpers.php; an explicit status wins). Only published entries with a title are shown; with none,
 * the section is not printed. Data: data/exhibitions.json (admin panel › Homepage › Exhibitions).
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$doc    = Content::load('exhibitions');
$groups = exhibitions_grouped($doc);
if ($groups === []) {
    return;
}
$names = ['ongoing' => 'Now on view', 'upcoming' => 'Upcoming', 'past' => 'Past'];
?>
<section class="ah-exhibitions ah-section" id="exhibitions" data-section="exhibitions" aria-labelledby="exhibitions-title">
  <div class="container">
    <div class="ah-head">
      <h2 class="ah-heading ah-reveal" id="exhibitions-title"><?= rich(($doc['heading'] ?? '') ?: 'Exhibitions') ?></h2>
      <?php if (trim((string) ($doc['intro'] ?? '')) !== ''): ?><p class="ah-head__intro ah-reveal" style="--d:1"><?= e($doc['intro']) ?></p><?php endif; ?>
    </div>
    <div class="ah-exh__groups">
      <?php foreach ($groups as $status => $list): ?>
        <div class="ah-exh__group">
          <h3 class="ah-exh__group-title ah-reveal"><b><?= e($names[$status]) ?></b><span><?= count($list) ?></span></h3>
          <div class="ah-exh__list">
            <?php foreach ($list as $i => $x):
                $cta = (array) ($x['cta'] ?? []); ?>
              <article class="ah-exh">
                <?php if (usable_image($x['image'] ?? '') !== null): ?>
                  <span class="ah-exh__media ah-mask" style="--d:<?= $i % 2 ?>"><?= media($x, ['fill' => true, 'sizes' => '(min-width: 768px) 50vw, 100vw', 'alt' => (string) (($x['alt'] ?? '') ?: $x['title'])]) ?></span>
                <?php endif; ?>
                <p class="ah-exh__status ah-exh__status--<?= e($status) ?> ah-reveal"><?= e($names[$status]) ?></p>
                <h4 class="ah-exh__title ah-reveal"><?= e($x['title']) ?></h4>
                <div class="ah-exh__meta ah-reveal">
                  <?php if (trim((string) ($x['artist'] ?? '')) !== ''): ?><span><?= e($x['artist']) ?></span><?php endif; ?>
                  <?php if (($dates = exhibition_dates($x)) !== ''): ?><span><?= e($dates) ?></span><?php endif; ?>
                  <?php if (trim((string) ($x['venue'] ?? '')) !== ''): ?><span><?= e($x['venue']) ?></span><?php endif; ?>
                </div>
                <?php if (trim((string) ($x['text'] ?? '')) !== ''): ?><p class="ah-exh__text ah-reveal"><?= e($x['text']) ?></p><?php endif; ?>
                <?php if (trim((string) ($cta['label'] ?? '')) !== '' && trim((string) ($cta['href'] ?? '')) !== ''): ?>
                  <p class="ah-reveal"><a class="ah-btn" href="<?= e(safe_href($cta['href'])) ?>"><span class="ah-btn__label"><?= e($cta['label']) ?></span></a></p>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
