<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Backups of the content as ZIP files in the private folder.
 *
 *   content  texts, settings, image list, saved drafts
 *   full     the same + original photographs + optimised versions
 *
 * Never included: owner account, password hash, sessions, login log, setup key, config/local.php.
 * A restore checks the whole archive first, unpacks file by file under names it has verified itself (never extractTo()),
 * and makes a recovery backup of the present state before the first file is changed.
 */
final class Backup
{
    /** Content files that may be in a backup. Anything else is refused. */
    private const DOCS     = ['site', 'navigation', 'hero', 'home', 'frames', 'about', 'contact', 'collections', 'gallery', 'appearance', 'motion', 'branding', 'footer', 'artists', 'exhibitions'];
    private const REQUIRED = ['site', 'gallery', 'collections'];
    private const NAME     = '/^motion-gallery-\d{8}-\d{6}-[0-9a-f]{4}-(full|content)(-recovery|-uploaded)?\.zip$/';
    private const IMAGE    = '[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp|avif)';
    private const MAX_JSON = 20971520;
    public const MAX_UPLOAD = 4294967296;

    public static function available(): bool
    {
        return class_exists('ZipArchive');
    }

    private static function need(): void
    {
        if (!self::available()) {
            throw new UserError('Backups need the PHP extension "zip". Ask the hosting support to enable it.', 500);
        }
        @set_time_limit(0);
        ignore_user_abort(true);
    }

    /** @return list<array{name:string,date:string,bytes:int,kind:string,note:string}> newest first */
    public static function all(): array
    {
        $out = [];
        foreach (glob(Vault::dir('backups') . '/*.zip') ?: [] as $f) {
            if (preg_match(self::NAME, basename($f), $m)) {
                $out[] = ['name' => basename($f), 'date' => gmdate('c', (int) filemtime($f)), 'bytes' => (int) filesize($f), 'kind' => $m[1], 'note' => ltrim($m[2] ?? '', '-')];
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($b['name'], $a['name']));
        return $out;
    }

    public static function path(mixed $name): string
    {
        $file = is_string($name) && preg_match(self::NAME, $name) ? Vault::dir('backups') . '/' . $name : '';
        return $file !== '' && is_file($file) ? $file : throw new UserError('This backup does not exist.', 404);
    }

    private static function newName(string $kind, string $note): string
    {
        return 'motion-gallery-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '-' . $kind . ($note !== '' ? '-' . $note : '') . '.zip';
    }

    public static function create(bool $full, string $note = ''): string
    {
        self::need();
        return Store::transaction(static function () use ($full, $note): string {
            $files = [];
            foreach (self::DOCS as $doc) {
                if (Store::exists($doc)) {
                    $files["data/{$doc}.json"] = Store::path($doc);
                }
            }
            foreach (['library', 'drafts'] as $doc) {
                if (Store::exists('@' . $doc)) {
                    $files["private/{$doc}.json"] = Store::path('@' . $doc);
                }
            }
            if ($full) {
                foreach (['media', 'originals'] as $folder) {
                    foreach (glob(Vault::dir($folder) . '/*.*') ?: [] as $f) {
                        if (preg_match('/^' . self::IMAGE . '$/i', basename($f))) {
                            $files[$folder . '/' . basename($f)] = $f;
                        }
                    }
                }
                foreach (glob(MG_ROOT . '/uploads/*.*') ?: [] as $f) {                       // pictures placed there by hand
                    if (preg_match('/^' . self::IMAGE . '$/i', basename($f))) {
                        $files['uploads/' . basename($f)] = $f;
                    }
                }
            }
            $bytes = array_sum(array_map('filesize', $files));
            $free  = @disk_free_space(Vault::dir());
            if ($free !== false && $free < $bytes * 1.05 + 20971520) {
                throw new UserError('There is not enough free disk space for this backup (' . Text::bytes($bytes) . ' needed).', 507);
            }

            $name = self::newName($full ? 'full' : 'content', $note);
            $tmp  = Vault::dir('tmp') . '/' . $name . '.tmp';
            $zip  = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new UserError('The backup file could not be created.', 500);
            }
            $zip->addFromString('manifest.json', (string) json_encode(['app' => 'motion-gallery', 'format' => 1, 'created' => gmdate('c'), 'kind' => $full ? 'full' : 'content', 'files' => count($files)], JSON_PRETTY_PRINT));
            foreach ($files as $inside => $f) {
                $ok = $zip->addFile($f, $inside);
                if (!str_ends_with($inside, '.json')) {
                    $zip->setCompressionName($inside, ZipArchive::CM_STORE);                 // photographs do not get smaller
                }
                if (!$ok) {
                    throw new UserError('The backup could not be completed: ' . $inside, 500);
                }
            }
            if (!$zip->close() || !rename($tmp, Vault::dir('backups') . '/' . $name)) {
                @unlink($tmp);
                throw new UserError('The backup could not be saved. The disk may be full.', 500);
            }
            if ($note === 'recovery') {
                foreach (array_slice(array_filter(self::all(), static fn (array $b): bool => $b['note'] === 'recovery'), 5) as $old) {
                    @unlink(Vault::dir('backups') . '/' . $old['name']);
                }
            }
            Activity::log($note === 'recovery' ? 'Recovery backup created' : 'Backup created', $full ? 'with photographs' : 'content only');
            return $name;
        });
    }

    public static function delete(string $name): void
    {
        unlink(self::path($name));
        Activity::log('Backup deleted', $name);
    }

    /** Take in a ZIP that was downloaded earlier. */
    public static function import(string $file): string
    {
        self::need();
        try {
            $kind = self::inspect($file)['kind'];
        } catch (Throwable $e) {
            @unlink($file);
            throw $e;
        }
        $name = self::newName($kind, 'uploaded');
        if (!rename($file, Vault::dir('backups') . '/' . $name)) {
            throw new UserError('The backup could not be stored.', 500);
        }
        Activity::log('Backup uploaded', $name);
        return $name;
    }

    /**
     * Check a whole archive without unpacking anything.
     *
     * @return array{kind:string,created:string,entries:array<string,int>,docs:array<string,array<mixed>>,images:int}
     */
    public static function inspect(string $file): array
    {
        self::need();
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CHECKCONS) !== true) {
            throw new UserError('This is not a readable ZIP file, or it is damaged.');
        }
        try {
            if ($zip->numFiles < 1 || $zip->numFiles > 200000) {
                throw new UserError('This is not a Motion Gallery backup.');
            }
            $allowed = '#^(manifest\.json|data/(' . implode('|', self::DOCS) . ')\.json|private/(library|drafts)\.json|(media|originals|uploads)/' . self::IMAGE . ')$#iD';
            $entries = [];
            $total   = 0;
            for ($n = 0; $n < $zip->numFiles; $n++) {
                $s    = $zip->statIndex($n);
                $name = (string) ($s['name'] ?? '');
                if ($s === false || !preg_match($allowed, $name) || str_contains($name, '..') || isset($entries[strtolower($name)])) {
                    throw new UserError('This archive contains something that does not belong into a Motion Gallery backup: “' . Text::cut(Text::clean($name) ?: 'unreadable name', 80) . '”. Nothing was changed.');
                }
                $os = $attr = 0;
                if ($zip->getExternalAttributesIndex($n, $os, $attr) && $os === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    throw new UserError('This archive contains a link instead of a file. Nothing was changed.');
                }
                if (($s['encryption_method'] ?? 0) !== 0) {
                    throw new UserError('This archive is encrypted. Nothing was changed.');
                }
                $limit = str_ends_with(strtolower($name), '.json') ? self::MAX_JSON : 524288000;
                if ($s['size'] > $limit || ($s['size'] > 1048576 && $s['comp_size'] > 0 && $s['size'] / $s['comp_size'] > 300)) {
                    throw new UserError('A file in this archive is unreasonably large. Nothing was changed.');
                }
                $entries[strtolower($name)] = $n;
                $total += (int) $s['size'];
            }
            $free = @disk_free_space(Vault::dir());
            if ($free !== false && $free < $total * 1.1 + 20971520) {
                throw new UserError('There is not enough free disk space to restore this backup (' . Text::bytes($total) . ' needed).', 507);
            }
            $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
            if (!is_array($manifest) || ($manifest['app'] ?? '') !== 'motion-gallery' || ($manifest['format'] ?? 0) !== 1) {
                throw new UserError('This is not a Motion Gallery backup.');
            }
            $docs   = [];
            $images = 0;
            foreach ($entries as $name => $n) {
                if (preg_match('#^(data|private)/([a-z]+)\.json$#', $name, $m)) {
                    $d = json_decode((string) $zip->getFromIndex($n), true, 64);
                    if (!is_array($d)) {
                        throw new UserError("The file {$name} in this backup is damaged. Nothing was changed.");
                    }
                    $docs[($m[1] === 'private' ? '@' : '') . $m[2]] = $d;
                } elseif ($name !== 'manifest.json') {
                    $images++;
                }
            }
            foreach (self::REQUIRED as $doc) {
                if (!isset($docs[$doc])) {
                    throw new UserError("This backup is incomplete ({$doc}.json is missing). Nothing was changed.");
                }
            }
            foreach ($docs['@library'] ?? [] as $id => $a) {
                $names = is_array($a) ? array_merge([(string) ($a['original'] ?? '')], array_map('strval', (array) ($a['files'] ?? []))) : [''];
                if (!preg_match('/^m[0-9a-f]{10}$/', (string) $id) || ($a['id'] ?? '') !== $id || preg_grep('/^' . self::IMAGE . '$/iD', $names, PREG_GREP_INVERT) !== [] || !isset($a['files']['large'], $a['w'], $a['h'], $a['name'], $a['uploaded'])) {
                    throw new UserError('The image list in this backup is damaged. Nothing was changed.');
                }
            }
            return ['kind' => ($manifest['kind'] ?? '') === 'full' ? 'full' : 'content', 'created' => (string) ($manifest['created'] ?? ''), 'entries' => $entries, 'docs' => $docs, 'images' => $images];
        } finally {
            $zip->close();
        }
    }

    /** @return string name of the recovery backup that was made first */
    public static function restore(string $name, string $confirm): string
    {
        if ($confirm !== 'RESTORE') {
            throw new UserError('Type RESTORE to confirm that the present content may be overwritten.', 422, ['confirm' => 'Type RESTORE']);
        }
        $file = self::path($name);
        $info = self::inspect($file);
        $full = $info['kind'] === 'full';

        // 1) Unpack the pictures into a new temporary folder and check each one.
        $tmp = Vault::dir('tmp/restore-' . bin2hex(random_bytes(6)));
        try {
            $zip = new ZipArchive();
            $zip->open($file, ZipArchive::RDONLY);
            foreach ($info['entries'] as $n) {
                $inside = (string) $zip->getNameIndex($n);
                if (str_ends_with(strtolower($inside), '.json')) {
                    continue;
                }
                [$folder, $base] = explode('/', $inside, 2);
                if (!is_dir("{$tmp}/{$folder}")) {
                    mkdir("{$tmp}/{$folder}", 0700);
                }
                $in  = $zip->getStreamIndex($n);
                $out = fopen("{$tmp}/{$folder}/{$base}", 'xb');
                if ($in === false || $out === false || stream_copy_to_stream($in, $out) === false) {
                    throw new UserError("The picture {$base} could not be unpacked. Nothing was changed.", 500);
                }
                fclose($in);
                fclose($out);
                $size = @getimagesize("{$tmp}/{$folder}/{$base}");
                if ($size === false || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_AVIF], true)) {
                    throw new UserError("{$base} in this backup is not a picture. Nothing was changed.");
                }
            }
            $zip->close();

            // 2) Recovery backup, then exchange everything while nobody else can write.
            return Store::transaction(static function () use ($info, $full, $tmp): string {
                $recovery = self::create($full, 'recovery');
                foreach (['media' => Vault::dir('media'), 'originals' => Vault::dir('originals'), 'uploads' => MG_ROOT . '/uploads'] as $folder => $target) {
                    foreach (glob("{$tmp}/{$folder}/*") ?: [] as $f) {
                        if (!@rename($f, $target . '/' . basename($f)) && !@copy($f, $target . '/' . basename($f))) {
                            throw new UserError('A picture could not be restored. Use the recovery backup ' . $recovery . '.', 500);
                        }
                        @chmod($target . '/' . basename($f), $folder === 'uploads' ? 0644 : 0600);
                    }
                }
                foreach (self::DOCS as $doc) {
                    isset($info['docs'][$doc]) ? Store::write($doc, $info['docs'][$doc]) : Store::remove($doc);
                }
                Store::write('@drafts', $info['docs']['@drafts'] ?? []);
                if ($full) {
                    $library = $info['docs']['@library'] ?? [];
                    Store::write('@library', $library);
                    $keep = [];
                    foreach ($library as $a) {
                        $keep[$a['original']] = true;
                        $keep += array_fill_keys(array_values($a['files']), true);
                        $keep[preg_replace('/-large\.[a-z]+$/', '', $a['files']['large'])] = true;
                    }
                    foreach (['media', 'originals'] as $folder) {              // pictures uploaded after the backup: only in the recovery backup now
                        foreach (glob(Vault::dir($folder) . '/*.*') ?: [] as $f) {
                            $b = basename($f);
                            if (!isset($keep[$b]) && !isset($keep[preg_replace('/-(icon|touch|social)\.[a-z]+$/', '', $b)])) {
                                @unlink($f);
                            }
                        }
                    }
                }
                MediaLibrary::syncPublic();
                $made = strtotime((string) $info['created']);
                Activity::log('Backup restored', $made ? 'made on ' . date('j M Y, H:i', $made) : '');
                return $recovery;
            });
        } finally {
            foreach (glob($tmp . '/*/*') ?: [] as $f) { @unlink($f); }
            foreach (glob($tmp . '/*') ?: [] as $d) { @rmdir($d); }
            @rmdir($tmp);
        }
    }
}
