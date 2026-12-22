<?php
/** About — editorial story page. All copy: data/about.json (nothing here is hard-coded). Section order and visibility: about.sections. */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$a     = Content::load('about');
$hero  = (array) ($a['hero'] ?? []);
$intro = (array) ($a['introduction'] ?? []);
$band  = (array) ($a['band'] ?? []);
$story = (array) ($a['story'] ?? []);
$phil  = (array) ($a['philosophy'] ?? []);
$close = (array) ($a['closing'] ?? []);
$rows  = real_items($story['sections'] ?? []);
$ideas = real_items($phil['principles'] ?? []);
$aims  = array_values(array_filter([$a['mission'] ?? null, $a['vision'] ?? null], static fn ($p): bool => is_array($p) && trim((string) ($p['text'] ?? '')) !== ''));

$page = [
    'title'       => (string) ($a['seo']['title'] ?? 'About'),
    'description' => (string) ($a['seo']['description'] ?? ''),
    'path'        => '/about',
    'body_class'  => 'page-about',
    'styles'      => real_items($a['quotes']['items'] ?? []) !== [] ? ['home.css', 'pages.css'] : ['pages.css'],
    'nav'         => 'about',
];
$page = seo_page($page, array_diff_key((array) ($a['seo'] ?? []), ['title' => 1]) + ['title' => $a['seo']['meta_title'] ?? '']);

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'about']);
?>
<main id="main">
<?php
component('page-head', [
    'eyebrow' => $hero['eyebrow'] ?? '(04) About',
    'lines'   => $hero['title_lines'] ?? ['*About*'],
    'intro'   => $hero['intro'] ?? '',
]);

foreach (page_sections($a['sections'] ?? [], ABOUT_SECTIONS) as $section):
    switch ($section):
        case 'introduction': ?>
  <?php if ($intro !== []): $img = (array) ($intro['image'] ?? []); $hasImg = usable_image($img['image'] ?? '') !== null; ?>
  <section class="about-intro section" aria-labelledby="about-intro-title">
    <div class="container about-intro__grid<?= $hasImg ? '' : ' about-intro__grid--solo' ?>">
      <div class="about-intro__text">
        <p class="eyebrow" data-reveal><?= e(numbered($intro['label'] ?? '')) ?></p>
        <h2 class="display-md" id="about-intro-title" data-split="words"><?= rich($intro['heading'] ?? '') ?></h2>
        <?php foreach ((array) ($intro['paragraphs'] ?? []) as $p): if (!is_string($p)) { continue; } ?>
          <p class="about-intro__p" data-reveal><?= e($p) ?></p>
        <?php endforeach; ?>
      </div>
      <?php if ($hasImg): /* no picture: the text stands alone, never a placeholder */ ?>
      <figure class="about-intro__figure">
        <div class="about-intro__frame" data-reveal="mask">
          <div class="about-intro__parallax" data-parallax="9">
            <?= media($img, ['fill' => true, 'alt' => (string) ($img['caption'] ?? 'Gallery'), 'label' => 'Gallery']) ?>
          </div>
        </div>
        <?php if (!empty($img['caption'])): ?><figcaption class="figcap" data-reveal><?= e($img['caption']) ?></figcaption><?php endif; ?>
      </figure>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>
<?php break;
        case 'band': ?>
  <?php if (trim((string) ($band['statement'] ?? '')) !== '' || usable_image($band['image'] ?? '') !== null): ?>
  <section class="about-band" aria-label="<?= e(plain($band['statement'] ?? 'Statement')) ?>">
    <?php if (usable_image($band['image'] ?? '') !== null): ?>
    <div class="about-band__media" data-reveal="mask">
      <div class="about-band__parallax" data-parallax="10">
        <?= media($band, ['fill' => true, 'alt' => (string) ($band['caption'] ?? ''), 'label' => 'Full width']) ?>
      </div>
    </div>
    <?php endif; ?>
    <div class="about-band__shade" aria-hidden="true"></div>
    <div class="container about-band__inner">
      <p class="about-band__statement display-md" data-split="words"><?= rich($band['statement'] ?? '') ?></p>
    </div>
  </section>
  <?php endif; ?>
<?php break;
        case 'story': ?>
  <?php if ($rows !== []): ?>
  <section class="about-story section" aria-labelledby="about-story-title">
    <div class="container">
      <header class="section-heading">
        <h2 class="display-md" id="about-story-title" data-split="words"><?= rich($story['heading'] ?? '') ?></h2>
      </header>
      <ol class="about-story__list">
        <?php foreach ($rows as $i => $s): $img = (array) ($s['image'] ?? []); $hasImg = usable_image($img['image'] ?? '') !== null; ?>
          <li class="story-row<?= $i % 2 ? ' story-row--flip' : '' ?><?= $hasImg ? '' : ' story-row--text' ?>">
            <?php if ($hasImg): ?>
            <div class="story-row__media">
              <div class="story-row__frame" data-reveal="mask">
                <div class="story-row__parallax" data-parallax="<?= $i % 2 ? '-7' : '7' ?>">
                  <?= media($img, ['fill' => true, 'alt' => (string) ($s['title'] ?? ''), 'label' => 'Story ' . pad($i + 1)]) ?>
                </div>
              </div>
              <?php if (!empty($img['caption'])): ?><p class="figcap" data-reveal><?= e($img['caption']) ?></p><?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="story-row__text">
              <p class="story-row__num" data-num aria-hidden="true"><?= e(pad($i + 1)) ?></p>
              <h3 class="story-row__title" data-split="words"><?= e($s['title'] ?? '') ?></h3>
              <p class="story-row__p" data-reveal><?= nl2br(e($s['text'] ?? '')) ?></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>
  <?php endif; ?>
<?php break;
        case 'purpose': ?>
  <?php if ($aims !== []): ?>
  <section class="philosophy section" aria-label="Mission and vision">
    <div class="container">
      <ul class="philosophy__grid philosophy__grid--two">
        <?php foreach ($aims as $p): ?>
          <li class="principle" data-reveal>
            <h2 class="principle__title"><?= rich($p['heading'] ?? '') ?></h2>
            <p class="principle__text"><?= nl2br(e($p['text'])) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>
<?php break;
        case 'philosophy': ?>
  <?php if ($ideas !== []): ?>
  <section class="philosophy section" aria-labelledby="philosophy-title">
    <div class="container">
      <header class="section-heading section-heading--split">
        <div>
          <p class="eyebrow" data-reveal><?= e(numbered($phil['label'] ?? '')) ?></p>
          <h2 class="display-md" id="philosophy-title" data-split="words"><?= rich($phil['heading'] ?? '') ?></h2>
        </div>
        <p class="lede" data-reveal><?= e($phil['intro'] ?? '') ?></p>
      </header>
      <ol class="philosophy__grid">
        <?php foreach ($ideas as $i => $p): ?>
          <li class="principle" data-reveal>
            <span class="principle__num" aria-hidden="true"><?= e(pad($i + 1)) ?></span>
            <h3 class="principle__title"><?= e($p['title'] ?? '') ?></h3>
            <p class="principle__text"><?= e($p['text'] ?? '') ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>
  <?php endif; ?>
<?php break;
        case 'quotes':
            component('quotes', ['quotes' => (array) ($a['quotes'] ?? [])]);
            break;
        case 'closing':
            component('closing', [
                'eyebrow'   => $close['eyebrow'] ?? '',
                'heading'   => $close['heading'] ?? '',
                'primary'   => $close['primary'] ?? null,
                'secondary' => $close['secondary'] ?? null,
            ]);
            break;
    endswitch;
endforeach;
?>
</main>
<?php
component('footer');
include MG_ROOT . '/includes/partials/foot.php';
