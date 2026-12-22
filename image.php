<?php
/**
 * Shareable link of one published image: /image/<id>
 *
 * Renders the page the image lives in with the fullscreen viewer already open on it:
 *   /image/g07                               the gallery
 *   /image/g07?category=nature&view=editorial the gallery, filtered (viewer keeps that order)
 *   /image/g07?from=collection               its collection page
 * Unknown, draft or hidden ids answer with a real 404, exactly like an id that never existed.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$viewerOpen = Catalog::find($_GET['id'] ?? '');
if ($viewerOpen === null) {
    require __DIR__ . '/404.php';
    exit;
}

if (($_GET['from'] ?? '') === 'collection' && $viewerOpen['collection'] !== '') {
    $_GET['slug'] = $viewerOpen['collection'];
    require __DIR__ . '/collection.php';
    return;
}

// A filter that does not contain this image would hide it: ignore the filter.
if (Catalog::slug(is_string($_GET['category'] ?? null) ? $_GET['category'] : '') !== $viewerOpen['category']) {
    unset($_GET['category']);
}
require __DIR__ . '/gallery.php';
