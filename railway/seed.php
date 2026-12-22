<?php
/**
 * Runs at every start on Railway, before Apache (railway/start.sh), as www-data.
 *
 *   php seed.php [data-dir] [private-dir] [uploads-dir]      defaults: /gallery/data /gallery/private /gallery/uploads
 *
 * 1. Content (data/*.json, shipped in /opt/gallery/seed/):
 *    - missing on the volume            → copied
 *    - still the untouched sample        → replaced by the shipped version (the old file goes to <private>/history/<name>/)
 *      "untouched" = equal to what this script wrote last time (seed-state.json) or to a version shipped earlier
 *      (seed-known.json). A file the owner has published from the admin panel never matches, so it is always kept.
 * 2. Pictures (/opt/gallery/seed-media): the website versions of the shipped photographs and their library entries.
 *    Added only when the library does not hold them yet; nothing in the library is ever changed or removed.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

$dataDir    = rtrim($argv[1] ?? '/gallery/data', '/');
$privateDir = rtrim($argv[2] ?? '/gallery/private', '/');
$uploadsDir = rtrim($argv[3] ?? '/gallery/uploads', '/');
$seedDir    = __DIR__ . '/seed';
$mediaDir   = __DIR__ . '/seed-media';

$say = static function (string $line): void { fwrite(STDOUT, "[seed] {$line}\n"); };

/** Write a file in one step (temporary file + rename), so a crash never leaves half a file. */
$put = static function (string $file, string $bytes, int $mode = 0644): void {
    $tmp = $file . '.tmp' . bin2hex(random_bytes(3));
    if (file_put_contents($tmp, $bytes) !== strlen($bytes) || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Cannot write ' . basename($file));
    }
    @chmod($file, $mode);
};
$dir = static function (string $path, int $mode): string {
    if (!is_dir($path) && !mkdir($path, $mode, true) && !is_dir($path)) {
        throw new RuntimeException('Cannot create ' . $path);
    }
    return $path;
};

$files = glob($seedDir . '/*.json') ?: [];
if (!$files || !is_writable($dataDir) || !is_writable($privateDir)) {
    throw new RuntimeException('Check the content volume and seed files.');
}

/* ---------------------------------------------------------------- 1. content */
$stateFile = $privateDir . '/seed-state.json';
$state = is_file($stateFile) ? (json_decode((string) file_get_contents($stateFile), true) ?: []) : [];
$known = is_file(__DIR__ . '/seed-known.json') ? (json_decode((string) file_get_contents(__DIR__ . '/seed-known.json'), true)['files'] ?? []) : [];

foreach ($files as $file) {
    $name = basename($file);
    $doc  = basename($name, '.json');
    $dest = $dataDir . '/' . $name;
    $json = (string) file_get_contents($file);
    json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    $new = hash('sha256', $json);

    if (!is_file($dest)) {
        $put($dest, $json);
        $state[$name] = $new;
        $say("{$name}: added");
        continue;
    }
    $cur = hash_file('sha256', $dest);
    if ($cur === $new) {
        $state[$name] = $new;
        continue;
    }
    $untouched = $cur === ($state[$name] ?? null) || in_array($cur, (array) ($known[$name] ?? []), true);
    if (!$untouched) {
        $say("{$name}: kept (changed in the admin panel)");
        continue;
    }
    if (preg_match('/^[a-z0-9-]+$/', $doc)) {
        copy($dest, $dir($privateDir . '/history/' . $doc, 0700) . '/' . gmdate('Ymd-His') . '-seed.json');
    }
    $put($dest, $json);
    $state[$name] = $new;
    $say("{$name}: updated to the new version");
}
$put($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", 0600);

/* --------------------------------------------------------------- 2. pictures */
$shipped = is_file($mediaDir . '/library.json') ? (json_decode((string) file_get_contents($mediaDir . '/library.json'), true) ?: []) : [];
if ($shipped !== []) {
    $libFile = $privateDir . '/library.json';
    $lib = is_file($libFile) ? json_decode((string) file_get_contents($libFile), true) : [];
    if (!is_array($lib)) {
        throw new RuntimeException('library.json is damaged.');
    }
    $media     = $dir($privateDir . '/media', 0700);
    $originals = $dir($privateDir . '/originals', 0700);
    $public    = $dir($uploadsDir . '/media', 0755);
    $taken = [];
    foreach ($lib as $asset) {
        foreach ((array) ($asset['files'] ?? []) as $f) { $taken[$f] = true; }
    }
    $added = 0;
    foreach ($shipped as $id => $asset) {
        if (isset($lib[$id]) || isset($taken[$asset['files']['large'] ?? ''])) {
            continue;
        }
        foreach ($asset['files'] as $f) {
            $src = $mediaDir . '/' . basename($f);
            if (!is_file($src)) {
                throw new RuntimeException('Missing picture ' . basename($f));
            }
            if (!is_file("{$media}/{$f}")) { copy($src, "{$media}/{$f}"); @chmod("{$media}/{$f}", 0600); }
            if (!is_file("{$public}/{$f}")) { copy($src, "{$public}/{$f}"); @chmod("{$public}/{$f}", 0644); }
        }
        $orig = basename((string) $asset['original']);
        if (!is_file("{$originals}/{$orig}")) { copy($mediaDir . '/' . $orig, "{$originals}/{$orig}"); @chmod("{$originals}/{$orig}", 0600); }
        $lib[$id] = $asset;
        $added++;
    }
    if ($added > 0) {
        $put($libFile, json_encode($lib, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        $say("{$added} pictures added to the library");
    }
}
