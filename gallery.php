<?php
/**
 * Gallery — every photograph, filterable by category, in two viewing modes.
 * Content: data/gallery.json (+ collections.json for the "collection" link of each image).
 * Works without JS too: ?category=portrait&view=editorial&q=river is rendered server-side.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$g      = Content::load('gallery');
$pg     = (array) ($g['page'] ?? []);
$cats   = Catalog::categories();
$images = Catalog::images();

$viewerOpen = $viewerOpen ?? null;      // set by image.php when a shared image link is opened

$cat = Catalog::slug(is_string($_GET['category'] ?? null) ? $_GET['category'] : '');
if ($cat !== '' && !Catalog::hasCategory($cat)) {
    $cat = '';
}
$view   = pick($_GET['view'] ?? ($pg['default_view'] ?? 'grid'), ['grid', 'editorial'], 'grid');
$titles = ($pg['show_titles'] ?? true) !== false;
$find   = ($pg['show_search'] ?? true) !== false;            // admin › Gallery page texts › Show the search field
$q      = $find ? Search::clean($_GET['q'] ?? '') : '';
$terms  = Search::terms($q);
$hay    = array_map([Search::class, 'haystack'], $images);
$fits   = static fn (int $n): bool => ($cat === '' || $images[$n]['category'] === $cat) && Search::matches($hay[$n], $terms);
$total  = count($images);
$shown  = count(array_filter(array_keys($images), $fits));

/** Filter / view links keep the other setting so they also work with JavaScript disabled. */
$link = static function (?string $category, ?string $mode, ?string $words = null) use ($cat, $view, $q): string {
    $query = array_filter([
        'category' => $category ?? $cat,
        'view'     => ($mode ?? $view) === 'grid' ? '' : ($mode ?? $view),
        'q'        => $words ?? $q,
    ], static fn ($v): bool => $v !== '' && $v !== null);
    return url('gallery') . ($query !== [] ? '?' . http_build_query($query) : '');
};

$sizes = Settings::gallerySizes();
$page = [
    'title'       => (string) ($pg['seo']['title'] ?? 'Gallery'),
    'description' => (string) ($pg['seo']['description'] ?? ''),
    'path'        => '/gallery',
    'body_class'  => 'page-gallery',
    'styles'      => ['pages.css', 'viewer.css'],
    'nav'         => 'gallery',
];
$page = seo_page($page, array_diff_key((array) ($pg['seo'] ?? []), ['title' => 1]) + ['title' => $pg['seo']['meta_title'] ?? '']);
if ($viewerOpen !== null) {
    $page = viewer_page($page, $viewerOpen);
}

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'gallery']);
?>
<main id="main">
<?php
if ($viewerOpen !== null) {
    component('single-image', ['item' => $viewerOpen, 'images' => $images, 'back' => $link(null, null)]);
}
component('page-head', [
    'eyebrow' => $pg['eyebrow'] ?? '(02) Gallery',
    'lines'   => $pg['title_lines'] ?? ['The *Gallery*'],
    'intro'   => $pg['intro'] ?? '',
]);
?>
  <section class="gallery-section" data-gallery-root aria-label="Photographs">
    <div class="container">
      <div class="gallery-bar" data-reveal>
        <nav class="filters" aria-label="Filter by category">
          <a class="chip<?= $cat === '' ? ' is-active' : '' ?>" href="<?= e($link('', null)) ?>" data-filter="all"<?= $cat === '' ? ' aria-current="true"' : '' ?>>
            <span>All</span><sup><?= (int) $total ?></sup>
          </a>
          <?php foreach ($cats as $c): ?>
            <a class="chip<?= $cat === $c['slug'] ? ' is-active' : '' ?>" href="<?= e($link($c['slug'], null)) ?>" data-filter="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' aria-current="true"' : '' ?>>
              <span><?= e($c['label']) ?></span><sup><?= (int) $c['count'] ?></sup>
            </a>
          <?php endforeach; ?>
        </nav>

        <div class="gallery-bar__right">
          <?php if ($find): ?>
            <form class="field-search gallery-search" action="<?= e(url('gallery')) ?>" method="get" role="search" data-gallery-search>
              <?php if ($cat !== ''): ?><input type="hidden" name="category" value="<?= e($cat) ?>"><?php endif; ?>
              <?php if ($view !== 'grid'): ?><input type="hidden" name="view" value="<?= e($view) ?>"><?php endif; ?>
              <label class="sr-only" for="gallery-q">Search the gallery</label>
              <?= icon('search') ?>
              <input id="gallery-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search the gallery" maxlength="<?= Search::MAX_QUERY ?>"
                     autocomplete="off" spellcheck="false" enterkeyhint="search" data-gallery-q>
            </form>
          <?php endif; ?>
          <p class="gallery-count" aria-live="polite"><b data-gallery-count><?= (int) $shown ?></b> <span data-gallery-count-label><?= $shown === 1 ? 'image' : 'images' ?></span></p>
          <div class="view-switch" role="group" aria-label="View mode">
            <a class="view-switch__btn<?= $view === 'grid' ? ' is-active' : '' ?>" href="<?= e($link(null, 'grid')) ?>" data-view="grid"<?= $view === 'grid' ? ' aria-current="true"' : '' ?>>
              <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="2.5" y="2.5" width="6" height="8"/><rect x="11.5" y="2.5" width="6" height="5"/><rect x="2.5" y="13" width="6" height="4.5"/><rect x="11.5" y="10" width="6" height="7.5"/></svg>
              <span>Grid</span>
            </a>
            <a class="view-switch__btn<?= $view === 'editorial' ? ' is-active' : '' ?>" href="<?= e($link(null, 'editorial')) ?>" data-view="editorial"<?= $view === 'editorial' ? ' aria-current="true"' : '' ?>>
              <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="2.5" y="3" width="10" height="6.5"/><rect x="8" y="12" width="9.5" height="5"/></svg>
              <span>Editorial</span>
            </a>
          </div>
        </div>
      </div>

      <ul class="gallery gallery--<?= e($view) ?>" data-gallery data-view="<?= e($view) ?>"
          data-sizes-grid="<?= e($sizes['grid']) ?>" data-sizes-editorial="<?= e($sizes['editorial']) ?>">
        <?php $visible = 0; foreach ($images as $i => $img):
            $show = $fits($i);
            component('gallery-item', [
                'item'        => $img,
                'index'       => $i,
                'pos'         => $show ? $visible++ : 0,
                'show_titles' => $titles,
                'hidden'      => !$show,
                'sizes'       => $sizes[$view],
                'collection_link' => true,
                'search'      => $find ? $hay[$i] : null,
            ]);
        endforeach; ?>
      </ul>
      <p class="gallery-empty" data-gallery-empty data-empty-text="No images in this category yet."<?= $shown > 0 ? ' hidden' : '' ?>>
        <span data-gallery-empty-text><?= $q !== '' ? 'No pictures match “' . e($q) . '”' . ($cat !== '' ? ' in this category' : '') . '.' : 'No images in this category yet.' ?></span>
        <a class="link-underline gallery-empty__clear" href="<?= e($link(null, null, '')) ?>" data-gallery-clear<?= $q === '' ? ' hidden' : '' ?>>Clear the search</a>
      </p>
    </div>
  </section>
</main>
<?php
component('footer');
component('viewer', ['images' => $images, 'open' => $viewerOpen['id'] ?? '', 'home' => $link(null, null), 'title' => (string) ($pg['seo']['title'] ?? 'Gallery')]);
include MG_ROOT . '/includes/partials/foot.php';