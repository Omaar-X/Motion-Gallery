<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

// Only hand-placed photos at the root of uploads. Managed photos use syncPublic().
$request = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$name = basename($request);
$path = 'uploads/' . $name;
$file = MG_ROOT . '/' . $path;
$types = ['jpg'=>'jpeg','jpeg'=>'jpeg','png'=>'png','webp'=>'webp','avif'=>'avif','gif'=>'gif'];
$type = $types[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? null;
header('Cache-Control: no-cache, must-revalidate');
if (!$type || !str_ends_with($request, '/' . $path) || strpbrk($name, ":\\\0") !== false
    || str_starts_with($name, '.') || !is_file($file) || is_link($file) || MediaLibrary::withdrawn($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/' . $type);
header('Content-Length: ' . filesize($file));
readfile($file);
