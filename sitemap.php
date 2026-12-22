<?php
/** /sitemap.xml — published pages only: no drafts, no hidden collections, no admin. Built on every request, so it is never out of date. */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

Preview::off();
if (!headers_sent()) {
    header('Content-Type: application/xml; charset=utf-8');
}
$dir   = rtrim((string) Config::get('paths.data'), '/\\');
$date  = static fn (string ...$docs): string => gmdate('Y-m-d', max(array_map(static fn (string $d): int => (int) @filemtime("$dir/$d.json"), $docs)) ?: time());
$x     = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$abs   = static fn (string $path): string => public_url() . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
$urls  = [['/', $date('home', 'hero', 'frames'), []], ['/gallery', $date('gallery'), []], ['/collections', $date('collections'), []], ['/about', $date('about'), []], ['/contact', $date('contact', 'site'), []]];
foreach (Catalog::collections() as $c) {
    $urls[] = ['/collections/' . $c['slug'], $date('collections', 'gallery'), []];
}
foreach (Catalog::images() as $i) {
    $files = Catalog::sources($i);
    if ($files !== []) {                                   // CSS placeholders are not worth a search result
        $urls[] = ['/image/' . $i['id'], $date('gallery'), [$files[count($files) - 1]['path']]];
    }
}
if (!empty(Content::load('site')['noindex'])) {
    $urls = [];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as [$path, $mod, $images]) {
    echo '  <url><loc>' . $x($path === '/' ? public_url() . '/' : $abs($path)) . '</loc><lastmod>' . $mod . '</lastmod>';
    foreach ($images as $img) {
        echo '<image:image><image:loc>' . $x($abs($img)) . '</image:loc></image:image>';
    }
    echo "</url>\n";
}
echo "</urlset>\n";
