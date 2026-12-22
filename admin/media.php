<?php
/**
 * Private files for the signed-in owner. Anybody else gets a plain 404.
 *   ?f=<file name>     optimised version (also of drafts)
 *   ?p=<public path>   any picture a content file mentions
 *   ?original=<id>     download of the original photograph
 *   ?backup=<name>     download of a backup
 */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

ini_set('display_errors', '0');
header('X-Robots-Tag: noindex, nofollow');
$file = null;
$name = null;
try {
    if (Auth::check()) {
        Auth::release();
        $q = static fn (string $k): ?string => is_string($_GET[$k] ?? null) ? $_GET[$k] : null;
        if ($q('f') !== null) {
            $file = MediaLibrary::locate(MediaLibrary::PUBLIC_DIR . $q('f'));
        } elseif ($q('p') !== null) {
            $file = MediaLibrary::locate((string) $q('p'));
        } elseif ($q('original') !== null) {
            $file = MediaLibrary::original((string) $q('original'));
            $name = (string) MediaLibrary::get($q('original'))['name'];
        } elseif ($q('backup') !== null) {
            $file = Backup::path($q('backup'));
            $name = basename($file);
        }
    }
} catch (Throwable) {
    $file = null;
}
$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'avif' => 'image/avif', 'svg' => 'image/svg+xml', 'zip' => 'application/zip'];
$type  = $file !== null ? ($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null) : null;
if ($type === null) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit('Not found');
}
@set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $type);
header('Content-Length: ' . filesize($file));
header('Cache-Control: ' . ($name !== null ? 'no-store' : 'private, max-age=86400'));
if ($name !== null) {
    header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) . "\"; filename*=UTF-8''" . rawurlencode($name));
}
readfile($file);
