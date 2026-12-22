<?php
/** One collection (/collections/<slug>). Entirely data-driven: collections.json + gallery.json. */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$viewerOpen = $viewerOpen ?? null;      // set by image.php when a shared image link is opened
$slug = Catalog::slug(is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '');
$col  = $slug !== '' ? Catalog::collection($slug) : null;

if ($col === null) {
    require __DIR__ . '/404.php';   // unknown slug => real 404 (not "coming soon")
    exit;
}

$images = Catalog::images($col['slug']);
$cats   = array_values(array_filter(
    Catalog::categories(),
    static fn (array $c): bool => in_array($c['slug'], (array) $col['categories'], true)
));
[$prev, $next] = Catalog::neighbours($col['slug']);
$title = (string) ($col['title'] ?? '');

$page = [
    'title'       => $title,
    'description' => (string) ($col['description'] ?? ''),
    'path'        => '/collections/' . $col['slug'],
    'body_class'  => 'page-collection',
    'styles'      => ['pages.css', 'viewer.css'],
    'nav'         => 'collections',
    'og_image'    => Catalog::cover($col)['image'] ?? '',
];
$page = seo_page($page, (array) ($col['seo'] ?? []));
if ($viewerOpen !== null) {
    $page = viewer_page($page, $viewerOpen);
}

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'collections']);
?>
<main id="main">
<?php
if ($viewerOpen !== null) {
    component('single-image', ['item' => $viewerOpen, 'images' => $images, 'back' => url('collections/' . $col['slug'])]);
}
component('page-head', [
    'eyebrow' => (string) ($col['category'] ?? 'Collection'),
    'lines'   => [$title],
    'intro'   => (string) ($col['description'] ?? ''),
    'meta'    => array_filter([
        Catalog::countLabel((int) $col['count']),
        (string) ($col['year'] ?? ''),
        implode(' / ', array_map(static fn (array $c): string => (string) $c['label'], $cats)),
    ]),
    'class'   => 'page-head--collection',
]);
?>
  <section class="cover container" aria-label="Cover image">
    <div class="cover__frame" data-reveal="mask">
      <div class="cover__parallax" data-parallax="8">
        <?= media(Catalog::cover($col), ['fill' => true, 'alt' => $title, 'label' => 'Cover', 'eager' => true]) ?>
      </div>
    </div>
  </section>

  <section class="gallery-section gallery-section--collection" aria-label="Photographs in <?= e($title) ?>">
    <div class="container">
      <?php if ($images === []): ?>
        <p class="gallery-empty">This collection has no images yet.</p>
      <?php else: ?>
        <ul class="gallery gallery--editorial" data-gallery data-view="editorial">
          <?php foreach ($images as $i => $img):
              component('gallery-item', ['item' => $img, 'index' => $i, 'show_titles' => true, 'sizes' => GALLERY_SIZES['editorial']]);
          endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($prev !== null && $next !== null): ?>
  <nav class="pager container" aria-label="More collections">
    <a class="pager__link pager__link--prev" href="<?= e(url('collections/' . $prev['slug'])) ?>" data-curtain-title="<?= e($prev['title']) ?>" data-cursor="Previous">
      <span class="eyebrow">Previous</span>
      <span class="pager__title"><?= e($prev['title']) ?></span>
    </a>
    <a class="pager__all" href="<?= e(url('collections')) ?>" data-curtain-title="Collections" aria-label="All collections">
      <?= icon('arrow-up-right', 'icon') ?><span>All collections</span>
    </a>
    <a class="pager__link pager__link--next" href="<?= e(url('collections/' . $next['slug'])) ?>" data-curtain-title="<?= e($next['title']) ?>" data-cursor="Next">
      <span class="eyebrow">Next</span>
      <span class="pager__title"><?= e($next['title']) ?></span>
    </a>
  </nav>
  <?php endif; ?>
</main>
<?php
component('footer');
if ($images !== []) {
    component('viewer', ['images' => $images, 'open' => $viewerOpen['id'] ?? '', 'home' => url('collections/' . $col['slug']), 'title' => $title]);
}
include MG_ROOT . '/includes/partials/foot.php';