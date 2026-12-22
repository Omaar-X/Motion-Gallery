<?php
/** Collections — cinematic, asymmetric showcase. Content: data/collections.json (+ gallery.json for counts / covers). */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$data = Content::load('collections');
$pg   = (array) ($data['page'] ?? []);
$all  = Catalog::collections();
$find = ($pg['show_search'] ?? true) !== false && count($all) > 1;   // admin › Collections page texts › Show the search field
$q    = $find ? Search::clean($_GET['q'] ?? '') : '';
$hay  = array_map([Search::class, 'collectionHaystack'], $all);
$fit  = static fn (int $n): bool => Search::matches($hay[$n], Search::terms($q));
$hits = count(array_filter(array_keys($all), $fit));

$page = [
    'title'       => (string) ($pg['seo']['title'] ?? 'Collections'),
    'description' => (string) ($pg['seo']['description'] ?? ''),
    'path'        => '/collections',
    'body_class'  => 'page-collections',
    'styles'      => ['pages.css'],
    'nav'         => 'collections',
];
$page = seo_page($page, array_diff_key((array) ($pg['seo'] ?? []), ['title' => 1]) + ['title' => $pg['seo']['meta_title'] ?? '']);

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'collections']);
?>
<main id="main">
<?php
component('page-head', [
    'eyebrow' => $pg['eyebrow'] ?? '(03) Collections',
    'lines'   => $pg['title_lines'] ?? ['*Collections*'],
    'intro'   => $pg['intro'] ?? '',
    'meta'    => array_values(array_filter([$all !== [] ? pad(count($all)) . ' series' : '', Catalog::countLabel(count(Catalog::images())) . ' in total'])),
]);
?>
  <section class="showcase" aria-label="All collections">
    <?php if ($find): ?>
      <div class="container list-filter-wrap" data-reveal>
        <form class="field-search list-filter" action="<?= e(url('collections')) ?>" method="get" role="search" data-list-filter="#showcase-list">
          <label class="sr-only" for="collections-q">Search the collections</label>
          <?= icon('search') ?>
          <input id="collections-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search the collections" maxlength="<?= Search::MAX_QUERY ?>"
                 autocomplete="off" spellcheck="false" enterkeyhint="search">
          <span class="field-search__count" data-filter-count aria-live="polite"><?= $q !== '' ? e($hits . ' of ' . count($all)) : '' ?></span>
        </form>
        <p class="list-filter-empty" data-filter-empty<?= $hits > 0 ? ' hidden' : '' ?>>No collection matches “<span data-filter-word><?= e($q) ?></span>”.
          <a class="link-underline" href="<?= e(url('search')) ?>?q=<?= e(rawurlencode($q)) ?>" data-filter-everywhere>Search the whole website</a></p>
      </div>
    <?php endif; ?>
    <ol class="container showcase__list" id="showcase-list">
      <?php foreach ($all as $i => $c): ?>
        <?php component('showcase-item', ['collection' => $c, 'index' => $i, 'button' => (string) ($pg['button'] ?? 'Explore Collection'), 'search' => $find ? $hay[$i] : null, 'hidden' => !$fit($i)]); ?>
      <?php endforeach; ?>
    </ol>
  </section>
<?php
// Published exhibitions (Phase 07) appear here as well as on the homepage.
component('exhibitions');
// No series yet: lead into the collection by kind instead of an empty list — real photographs, real counts only.
if ($all === []) {
    component('kinds');
}
?>
<?php
$end = (array) ($pg['closing'] ?? []) + [
    'eyebrow'   => 'Every frame',
    'heading'   => 'See it *all*, in one place.',
    'primary'   => ['label' => 'Open the gallery', 'href' => '/gallery'],
    'secondary' => ['label' => 'Get in touch', 'href' => '/contact'],
];
component('closing', ['eyebrow' => $end['eyebrow'], 'heading' => $end['heading'], 'primary' => $end['primary'], 'secondary' => $end['secondary']]);
?>
</main>
<?php
component('footer');
include MG_ROOT . '/includes/partials/foot.php';