<?php
/** Chosen gallery images, in a chosen order (admin panel › Homepage). Data: home.json › featured. Not printed while nothing is chosen. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$f     = (array) Content::get('home.featured', []);
$items = array_values(array_filter(array_map([Catalog::class, 'find'], (array) ($f['ids'] ?? []))));      // published images only
$chosen = array_column($items, 'id');
foreach (Catalog::images() as $photo) {
    if (!empty($photo['featured']) && !in_array($photo['id'], $chosen, true) && Catalog::sources($photo)) {
        $items[] = $photo;
    }
}
if ($items === []) {
    return;
}
$rhythm = [['lg', 'start'], ['md', 'end'], ['wide', 'center'], ['sm', 'start'], ['md', 'end'], ['lg', 'start'], ['sm', 'center'], ['md', 'end']];
?>
<section class="frames section" id="featured" data-section="featured" aria-labelledby="featured-title">
  <div class="container">
    <header class="section-heading section-heading--split">
      <div>
        <?php if (!empty($f['eyebrow'])): ?><p class="eyebrow" data-reveal><?= e(numbered($f['eyebrow'])) ?></p><?php endif; ?>
        <h2 class="section-heading__title display-md" id="featured-title" data-split="words"><?= rich(($f['heading'] ?? '') ?: 'Featured *images*') ?></h2>
      </div>
      <?php if (!empty($f['intro'])): ?><p class="lede" data-reveal><?= e($f['intro']) ?></p><?php endif; ?>
    </header>

    <ul class="frames__grid">
      <?php foreach ($items as $i => $item): [$size, $align] = $rhythm[$i % count($rhythm)];
          $files = Catalog::sources($item);
          $best  = $files === [] ? null : $files[count($files) - 1];
          $name  = $item['title'] !== '' ? $item['title'] : 'Photograph ' . pad($i + 1); ?>
        <li class="frame frame--<?= $size ?> frame--<?= $align ?>">
          <figure class="frame__figure">
            <a class="frame__media frame__media--link" href="<?= e(url('image/' . $item['id'])) ?>" data-reveal="mask" data-cursor="View" data-curtain-title="<?= e($item['title']) ?>" aria-label="<?= e('View ' . $name) ?>">
              <div class="frame__parallax" data-parallax="<?= $i % 2 ? '8' : '-8' ?>">
                <?= media($item, ['ratio' => $best !== null ? $best['w'] . '/' . $best['h'] : $item['ratio'], 'alt' => $item['alt'] !== '' ? $item['alt'] : $name, 'sources' => $files, 'sizes' => '(min-width: 900px) 50vw, 92vw']) ?>
              </div>
            </a>
            <figcaption class="frame__caption">
              <span class="frame__num"><?= e(pad($i + 1)) ?></span>
              <span class="frame__title"><?= e($item['title']) ?></span>
              <span class="frame__meta"><?= e(implode(' · ', array_filter([$item['collection_title'], $item['year']], static fn (string $v): bool => $v !== ''))) ?></span>
            </figcaption>
          </figure>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
