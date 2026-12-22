<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Safe reading and writing of the JSON content files.
 *
 *   Store::transaction(function () {          one writer at a time (file lock)
 *       $d = Store::read('gallery');
 *       ...
 *       Store::write('gallery', $d);          temp file + rename: a reader never sees half a file
 *   });
 *
 * Names: 'gallery' is data/gallery.json (public content), '@library' is library.json in the private folder.
 * The previous version of a public content file is kept in <private>/history (last 20 per file).
 */
final class Store
{
    private const HISTORY = 20;

    private static int $depth = 0;

    public static function path(string $doc): string
    {
        if (!preg_match('/^@?[a-z0-9-]+$/', $doc)) {
            throw new InvalidArgumentException('Invalid document name.');
        }
        return $doc[0] === '@'
            ? Vault::dir() . '/' . substr($doc, 1) . '.json'
            : rtrim((string) Config::get('paths.data'), '/\\') . '/' . $doc . '.json';
    }

    /** @template T @param callable():T $fn @return T */
    public static function transaction(callable $fn): mixed
    {
        if (self::$depth > 0) {
            return $fn();
        }
        $lock = @fopen(Vault::dir() . '/write.lock', 'c');
        if ($lock === false) {
            throw new UserError('The private folder is not writable.', 500);
        }
        $until = microtime(true) + 15;
        while (!flock($lock, LOCK_EX | LOCK_NB)) {
            if (microtime(true) > $until) {
                fclose($lock);
                throw new UserError('Another change is still being saved. Please try again in a moment.', 503);
            }
            usleep(50000);
        }
        self::$depth++;
        try {
            return $fn();
        } finally {
            self::$depth--;
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function exists(string $doc): bool
    {
        return is_file(self::path($doc));
    }

    /** @return array<mixed> an empty array when the file does not exist */
    public static function read(string $doc): array
    {
        $file = self::path($doc);
        if (!is_file($file)) {
            return [];
        }
        $raw = false;
        for ($try = 0; $try < 5 && $raw === false; $try++) {      // Windows can refuse for a moment while the file is being replaced
            $raw = @file_get_contents($file);
            if ($raw === false) {
                usleep(20000);
            }
        }
        $data = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw) ?? '', true, 64);
        if (!is_array($data)) {
            throw new UserError(ltrim($doc, '@') . '.json is damaged. Restore a backup (System › Backup & Restore).', 500);
        }
        return $data;
    }

    /** @param array<mixed> $data */
    public static function write(string $doc, array $data): void
    {
        if (self::$depth === 0) {
            throw new LogicException('Store::write() must run inside Store::transaction().');
        }
        $file = self::path($doc);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        if ($doc[0] !== '@' && is_file($file)) {
            if ((string) @file_get_contents($file) === $json) {
                return;
            }
            self::remember($doc, $file);
        }
        self::put($file, $json);
        Content::flush();
        Catalog::flush();
    }

    public static function remove(string $doc): void
    {
        $file = self::path($doc);
        if (is_file($file)) {
            if ($doc[0] !== '@') {
                self::remember($doc, $file);
            }
            @unlink($file);
        }
        Content::flush();
        Catalog::flush();
    }

    /** Write a file completely or not at all. */
    public static function put(string $file, string $bytes): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $fh  = @fopen($tmp, 'xb');
        if ($fh === false) {
            throw new UserError('Cannot write to the folder "' . basename(dirname($file)) . '". Check its permissions (755) on the server.', 500);
        }
        $ok = fwrite($fh, $bytes) === strlen($bytes) && fflush($fh);
        if (function_exists('fsync')) {
            @fsync($fh);
        }
        fclose($fh);
        for ($try = 0; $ok && $try < 20; $try++) {
            if (@rename($tmp, $file)) {
                @chmod($file, str_starts_with(basename($file), 'admin') ? 0600 : 0644);
                return;
            }
            usleep(50000);
        }
        @unlink($tmp);
        throw new UserError('The file ' . basename($file) . ' could not be saved. The previous version is unchanged.', 500);
    }

    /** Short fingerprint of a value; used to notice that something changed since a form was opened. */
    public static function rev(mixed $value): string
    {
        return substr(sha1((string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)), 0, 16);
    }

    private static function remember(string $doc, string $file): void
    {
        $dir = Vault::dir('history/' . $doc);
        @copy($file, $dir . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.json');
        $old = glob($dir . '/*.json') ?: [];
        sort($old);
        foreach (array_slice($old, 0, max(0, count($old) - self::HISTORY)) as $f) {
            @unlink($f);
        }
    }
}
