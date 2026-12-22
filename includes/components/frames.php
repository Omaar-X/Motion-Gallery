<?php
/** Asymmetric "selected frames" grid with parallax. Data: frames.json */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$data  = Content::load('frames');
$items = real_items($data['items'] ?? []);
if ($items === []) {
    return;
}
?>
<section class="frames section" id="frames" data-section="frames" aria-labelledby="frames-title">
  <div class="container">
    <header class="section-heading section-heading--split">
      <div>
        <p class="eyebrow" data-reveal><?= e(numbered($data['eyebrow'] ?? '(03) Frames')) ?></p>
        <h2 class="section-heading__title display-md" id="frames-title" data-split="words"><?= rich($data['heading'] ?? 'Selected frames') ?></h2>
      </div>
      <p class="lede" data-reveal><?= e($data['intro'] ?? '') ?></p>
    </header>

    <ul class="frames__grid">
      <?php foreach ($items as $i => $item):
          $size  = pick($item['size']  ?? null, ['sm', 'md', 'lg', 'wide'], 'md');
          $align = pick($item['align'] ?? null, ['start', 'center', 'end'], 'start');
      ?>
        <li class="frame frame--<?= $size ?> frame--<?= $align ?>">
          <figure class="frame__figure">
            <div class="frame__media" data-reveal="mask">
              <div class="frame__parallax" data-parallax="<?= $i % 2 ? '8' : '-8' ?>">
                <?= media($item, ['label' => 'Frame ' . pad($i + 1)]) ?>
              </div>
            </div>
            <figcaption class="frame__caption">
              <span class="frame__num"><?= e(pad($i + 1)) ?></span>
              <span class="frame__title"><?= e($item['title'] ?? '') ?></span>
              <span class="frame__meta"><?= e(implode(' · ', array_filter([(string) ($item['collection'] ?? ''), (string) ($item['year'] ?? '')], static fn (string $v): bool => $v !== ''))) ?></span>
            </figcaption>
          </figure>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
