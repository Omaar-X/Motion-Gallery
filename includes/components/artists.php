<?php
/**
 * Featured artists (Phase 07, optional). Portrait, name, short biography, artist statement, one selected artwork and a
 * button. Only published entries with a name are shown; with none the section is not printed at all, so nothing is ever
 * invented or left empty. Data: data/artists.json (admin panel › Homepage › Featured artists).
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$doc     = Content::load('artists');
$artists = array_values(array_filter(real_items($doc['items'] ?? []), static fn (array $a): bool =>
    ($a['visible'] ?? false) === true && trim((string) ($a['name'] ?? '')) !== ''
));
if ($artists === []) {
    return;
}
$pic = static fn (array $a, string $key): ?array => usable_image($a[$key] ?? '') !== null
    ? ['image' => $a[$key], 'focus' => $a[$key . '_focus'] ?? '50% 50%'] : null;
?>
<section class="ah-artists-section ah-section ah-section--cream" id="artists" data-section="artists" aria-labelledby="artists-title">
  <div class="container">
    <div class="ah-head">
      <h2 class="ah-heading ah-reveal" id="artists-title"><?= rich(($doc['heading'] ?? '') ?: (count($artists) > 1 ? 'Featured artists' : 'Featured artist')) ?></h2>
      <?php if (trim((string) ($doc['intro'] ?? '')) !== ''): ?><p class="ah-head__intro ah-reveal" style="--d:1"><?= e($doc['intro']) ?></p><?php endif; ?>
    </div>
    <div class="ah-artists">
      <?php foreach ($artists as $a):
          $portrait = $pic($a, 'portrait');
          $work     = $pic($a, 'work');
          $cta      = (array) ($a['cta'] ?? []); ?>
        <article class="ah-artist">
          <?php if ($portrait): ?>
            <div class="ah-artist__portrait ah-mask"><?= media($portrait, ['fill' => true, 'sizes' => '(min-width: 900px) 30vw, 90vw', 'alt' => (string) (($a['portrait_alt'] ?? '') ?: 'Portrait of ' . $a['name'])]) ?></div>
          <?php endif; ?>
          <div class="ah-artist__body">
            <h3 class="ah-artist__name ah-reveal"><?= e($a['name']) ?></h3>
            <?php if (trim((string) ($a['bio'] ?? '')) !== ''): ?><p class="ah-artist__bio ah-reveal" style="--d:1"><?= e($a['bio']) ?></p><?php endif; ?>
            <?php if (trim((string) ($a['statement'] ?? '')) !== ''): ?><blockquote class="ah-artist__statement ah-reveal" style="--d:2"><p><?= e($a['statement']) ?></p></blockquote><?php endif; ?>
            <?php if ($work): ?>
              <figure class="ah-artist__work ah-reveal" style="--d:3">
                <span class="ah-artist__work-media"><?= media($work, ['fill' => true, 'sizes' => '(min-width: 900px) 30vw, 90vw', 'alt' => (string) (($a['work_alt'] ?? '') ?: ($a['work_title'] ?? '') ?: 'Artwork by ' . $a['name'])]) ?></span>
                <?php if (trim((string) ($a['work_title'] ?? '')) !== ''): ?><figcaption><?= e($a['work_title']) ?></figcaption><?php endif; ?>
              </figure>
            <?php endif; ?>
            <?php if (trim((string) ($cta['label'] ?? '')) !== '' && trim((string) ($cta['href'] ?? '')) !== ''): ?>
              <p class="ah-artist__actions ah-reveal" style="--d:4"><a class="ah-btn" href="<?= e(safe_href($cta['href'])) ?>"><span class="ah-btn__label"><?= e($cta['label']) ?></span></a></p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
