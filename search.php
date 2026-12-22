<?php
/**
 * Search — results for /search?q=… (collections, categories, photographs, pages). Works without JavaScript.
 * /search?format=index gives the compact index for the instant search in the header (assets/js/modules/search.js).
 * Only published content is ever searched (see includes/classes/Search.php). Result pages are never indexed.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (($_GET['format'] ?? '') === 'index') {
    $json = json_encode(['v' => 1, 'items' => Search::index()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $etag = '"' . substr(sha1($json), 0, 20) . '"';
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: ' . (Preview::active() ? 'private, no-store' : 'public, no-cache'));
    header('X-Robots-Tag: noindex');
    header('ETag: ' . $etag);
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        exit;
    }
    echo $json;
    exit;
}

$q       = Search::clean($_GET['q'] ?? '');
$found   = Search::run($q);
$images  = $found['images'];
$terms   = Search::terms($q);
$sizes   = Settings::gallerySizes();
$label   = (string) Content::get('navigation.search.placeholder', '') ?: 'Search photographs, collections, places …';
$here    = url('search') . ($q !== '' ? '?' . http_build_query(['q' => $q]) : '');

$page = [
    'title'       => $q !== '' ? 'Search: ' . $q : 'Search',
    'description' => 'Search the photographs and collections.',
    'path'        => '/search',
    'body_class'  => 'page-search',
    'styles'      => ['pages.css', 'viewer.css'],
    'noindex'     => true,
];

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => 'search']);

$count = static fn (int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
?>
<main id="main">
<?php
component('page-head', [
    'eyebrow' => 'Search',
    'lines'   => ['*Search*'],
    'meta'    => $q !== '' ? [$count($found['total'], 'result', 'results')] : [],
    'class'   => 'page-head--compact',
]);
?>
  <section class="search-page" aria-label="Search results">
    <div class="container">
      <form class="search-form" action="<?= e(url('search')) ?>" method="get" role="search" data-reveal>
        <label class="sr-only" for="search-page-q">Search the website</label>
        <?= icon('search', 'icon search-form__icon') ?>
        <input class="search-form__input" id="search-page-q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e($label) ?>"
               maxlength="<?= Search::MAX_QUERY ?>" autocomplete="off" spellcheck="false" enterkeyhint="search"<?= $q === '' ? ' autofocus' : '' ?>>
        <button class="btn btn--primary btn--sm search-form__btn" type="submit"><span class="btn__label">Search</span></button>
      </form>

<?php if ($q === '' || $terms === []): ?>
      <div class="search-start" data-reveal>
        <p class="search-start__lead">Type a title, a place, a year, a subject or the name of a series.</p>
        <?php $tips = array_slice(array_merge(
            array_map(static fn (array $c): array => ['label' => (string) $c['label'], 'href' => url('gallery') . '?category=' . rawurlencode((string) $c['slug'])], Catalog::categories()),
            array_map(static fn (array $c): array => ['label' => (string) ($c['title'] ?? ''), 'href' => url('collections/' . rawurlencode((string) $c['slug']))], Catalog::collections())
        ), 0, 14); ?>
        <?php if ($tips !== []): ?>
          <p class="search-group__title">Browse</p>
          <ul class="search-tags">
            <?php foreach ($tips as $t): ?><li><a class="chip" href="<?= e($t['href']) ?>" data-curtain-title="<?= e($t['label']) ?>"><span><?= e($t['label']) ?></span></a></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
<?php elseif ($found['total'] === 0): ?>
      <div class="search-none" data-reveal>
        <p class="search-none__title">Nothing found for “<?= e($q) ?>”.</p>
        <p class="muted">Check the spelling, use fewer words, or browse the <a class="link-underline" href="<?= e(url('gallery')) ?>">gallery</a> and the <a class="link-underline" href="<?= e(url('collections')) ?>">collections</a>.</p>
      </div>
<?php else: ?>
      <?php if ($found['collections'] !== []): ?>
        <div class="search-group">
          <h2 class="search-group__title"><?= e($count(count($found['collections']), 'Collection', 'Collections')) ?></h2>
          <ul class="search-cards">
            <?php foreach ($found['collections'] as $i => $c):
                $title = (string) ($c['title'] ?? '');
                $href  = url('collections/' . rawurlencode((string) $c['slug'])); ?>
              <li>
                <a class="search-card" href="<?= e($href) ?>" data-cursor="Explore" data-curtain-title="<?= e($title) ?>">
                  <span class="search-card__media"><?= media(Catalog::cover($c), ['fill' => true, 'alt' => $title, 'label' => 'Series ' . pad($i + 1), 'sizes' => '(min-width: 900px) 25vw, 50vw']) ?></span>
                  <span class="search-card__title"><?= e($title) ?></span>
                  <span class="search-card__meta"><?= e(trim(Catalog::countLabel((int) ($c['count'] ?? 0)) . ' · ' . ($c['category'] ?? ''), ' ·')) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($found['categories'] !== []): ?>
        <div class="search-group">
          <h2 class="search-group__title"><?= e($count(count($found['categories']), 'Subject', 'Subjects')) ?></h2>
          <ul class="search-tags">
            <?php foreach ($found['categories'] as $c): ?>
              <li><a class="chip" href="<?= e(url('gallery') . '?category=' . rawurlencode((string) $c['slug'])) ?>" data-curtain-title="<?= e($c['label']) ?>">
                <span><?= e($c['label']) ?></span><sup><?= (int) $c['count'] ?></sup></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($images !== []): ?>
        <div class="search-group" data-gallery-root>
          <h2 class="search-group__title"><?= e($count(count($images), 'Photograph', 'Photographs')) ?></h2>
          <ul class="gallery gallery--grid" data-gallery data-view="grid" data-sizes-grid="<?= e($sizes['grid']) ?>">
            <?php foreach ($images as $i => $img) {
                component('gallery-item', ['item' => $img, 'index' => $i, 'pos' => $i, 'show_titles' => true, 'sizes' => $sizes['grid'], 'collection_link' => true]);
            } ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($found['pages'] !== []): ?>
        <div class="search-group">
          <h2 class="search-group__title"><?= e($count(count($found['pages']), 'Page', 'Pages')) ?></h2>
          <ul class="search-pages">
            <?php foreach ($found['pages'] as $p): ?>
              <li><a class="search-pages__link" href="<?= e($p['url']) ?>" data-curtain-title="<?= e($p['title']) ?>">
                <span class="search-pages__title"><?= e($p['title']) ?></span>
                <?php if ($p['text'] !== ''): ?><span class="search-pages__text"><?= e(Text::cut($p['text'], 140)) ?></span><?php endif; ?>
                <?= icon('arrow-right') ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
<?php endif; ?>
    </div>
  </section>
</main>
<?php
component('footer');
if ($images !== []) {
    component('viewer', ['images' => $images, 'open' => '', 'home' => $here, 'title' => $page['title']]);
}
include MG_ROOT . '/includes/partials/foot.php';
