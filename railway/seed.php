<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$target = $argv[1] ?? '/gallery/data';
$files = glob(__DIR__ . '/seed/*.json') ?: [];
if (!$files || !is_writable($target)) throw new RuntimeException('Check the content volume and seed files.');
foreach ($files as $file) {
    $dest = $target . '/' . basename($file);
    if (is_file($dest)) continue;
    $json = file_get_contents($file);
    json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    if (file_put_contents($dest . '.tmp', $json) !== strlen($json) || !rename($dest . '.tmp', $dest)) {
        throw new RuntimeException('Cannot initialize ' . basename($file));
    }
}
