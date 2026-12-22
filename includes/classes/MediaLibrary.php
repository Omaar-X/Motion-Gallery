<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * The image library (library.json in the private folder).
 *
 *   <private>/originals/   the uploaded files, exactly as they came. Never public.
 *   <private>/media/       optimised versions of every image, drafts included
 *   uploads/media/         copies of those versions that PUBLISHED content uses. Maintained by syncPublic().
 *
 * Content files refer to an image by the public path of its large version ("uploads/media/name-1a2b3c4d5e-large.webp").
 * The path is the same whether the copy is public yet or not, so publishing never changes any content.
 */
final class MediaLibrary
{
    public const PUBLIC_DIR = 'uploads/media/';
    public const MAX_BYTES  = 83886080;                     // 80 MB per photograph

    /** @return list<array<string,mixed>> newest first */
    public static function all(): array
    {
        $all = array_values(array_filter(Store::read('@library'), 'is_array'));
        usort($all, static fn (array $a, array $b): int => strcmp((string) $b['uploaded'], (string) $a['uploaded']) ?: strcmp((string) $b['id'], (string) $a['id']));
        return $all;
    }

    /** @return array<string,mixed> */
    public static function get(mixed $id): array
    {
        $a = is_string($id) ? (Store::read('@library')[$id] ?? null) : null;
        return is_array($a) ? $a : throw new UserError('This image is no longer in the library.', 404);
    }

    /** Public paths of the versions: ['large' => 'uploads/media/…', 'medium' => …, 'thumb' => …]. @return array<string,string> */
    public static function paths(array $asset): array
    {
        return array_map(static fn (string $f): string => self::PUBLIC_DIR . $f, (array) $asset['files']);
    }

    /* --------------------------------------------------------------- upload */

    /**
     * Take a finished upload into the library.
     *
     * @param string|null $replace id of the image whose picture is exchanged; every place that shows it follows
     * @return array<string,mixed> the library entry
     */
    public static function add(string $tmp, string $name, ?string $replace = null): array
    {
        $old  = $replace !== null ? self::get($replace) : null;
        $info = ImageTool::inspect($tmp);
        $name = Text::cut(Text::clean(preg_replace('#^.*[\\\\/]#', '', $name)), 160);
        $base = Text::slug((string) preg_replace('/\.[^.]*$/', '', $name), 'image', 40) . '-' . bin2hex(random_bytes(5));
        $made = ImageTool::derive($tmp, Vault::dir('media') . '/' . $base);

        $original = Vault::dir('originals') . '/' . $base . '.' . $info['ext'];
        if (!@rename($tmp, $original) && !@copy($tmp, $original)) {
            self::discard($made);
            throw new UserError('The original could not be stored. The disk may be full.', 500);
        }
        @unlink($tmp);
        @chmod($original, 0600);

        $asset = [
            'id'       => $old['id'] ?? 'm' . bin2hex(random_bytes(5)),
            'name'     => $name !== '' ? $name : $base . '.' . $info['ext'],
            'hidden' => $old['hidden'] ?? false,
            'restoreOnly' => $old['restoreOnly'] ?? false,
            'files'    => $made,
            'original' => basename($original),
            'w'        => $info['w'],
            'h'        => $info['h'],
            'mime'     => $info['mime'],
            'bytes'    => (int) filesize($original),
            'hash'     => (string) hash_file('sha256', $original),
            'uploaded' => $old['uploaded'] ?? gmdate('Y-m-d\TH:i:s\Z'),
        ];
        if ($old !== null) {
            $asset['replaced'] = gmdate('Y-m-d\TH:i:s\Z');
        }
        Store::transaction(static function () use ($asset, $old): void {
            $lib = Store::read('@library');
            $lib[$asset['id']] = $asset;
            Store::write('@library', $lib);
            if ($old !== null) {
                self::rewrite($old, $asset);
                self::deleteFiles($old);
                self::syncPublic();
            }
        });
        Activity::log($old !== null ? 'Image replaced' : 'Image uploaded', $asset['name']);
        return $asset;
    }

    /** An earlier upload with exactly the same content, or null. */
    public static function twin(array $asset): ?string
    {
        foreach (Store::read('@library') as $a) {
            if (($a['id'] ?? '') !== $asset['id'] && ($a['hash'] ?? '') === $asset['hash']) {
                return (string) $a['name'];
            }
        }
        return null;
    }

    public static function rename(string $id, string $name): void
    {
        $name = Text::clean($name);
        if ($name === '' || Text::length($name) > 160) {
            throw new UserError('Please enter a name of 1 to 160 characters.');
        }
        Store::transaction(static function () use ($id, $name): void {
            $asset = self::get($id);
            $asset['name'] = $name;
            Store::write('@library', [$id => $asset] + Store::read('@library'));
        });
    }

    /* --------------------------------------------------------------- delete */

    /**
     * Delete images completely. Gallery entries that show them disappear too; other places fall back to the placeholder.
     *
     * @param list<string> $ids
     */
    public static function delete(array $ids): int
    {
        return Store::transaction(static function () use ($ids): int {
            $lib  = Store::read('@library');
            $gone = array_intersect_key($lib, array_flip(array_filter($ids, 'is_string')));
            if ($gone === []) {
                throw new UserError('These images are no longer in the library.', 404);
            }
            $g = Store::read('gallery');
            $g['items'] = array_values(array_filter((array) ($g['items'] ?? []), static fn ($i): bool => !is_array($i) || !isset($gone[$i['media'] ?? ''])));
            Store::write('gallery', $g);
            $empty = [];
            foreach ($gone as $asset) {
                $empty += array_fill_keys(array_values(self::paths($asset)), '') + array_fill_keys(self::extras($asset), '');
            }
            self::rewriteAll($empty);
            Store::write('@library', array_diff_key($lib, $gone));
            foreach ($gone as $asset) {
                self::deleteFiles($asset);
                Activity::log('Image deleted', (string) $asset['name']);
            }
            self::syncPublic();
            return count($gone);
        });
    }

    /** @param array<string,string> $files */
    private static function discard(array $files): void
    {
        foreach ($files as $f) {
            @unlink(Vault::dir('media') . '/' . $f);
        }
    }

    private static function deleteFiles(array $asset): void
    {
        self::discard((array) $asset['files']);
        self::discard(array_map('basename', self::extras($asset)));
        @unlink(Vault::dir('originals') . '/' . basename((string) $asset['original']));
    }

    /** Favicon and social card made from this image. @return list<string> public paths */
    private static function extras(array $asset): array
    {
        $base = preg_replace('/-large\.[a-z]+$/', '', (string) ($asset['files']['large'] ?? '-'));
        return array_map(static fn (string $f): string => self::PUBLIC_DIR . basename($f), glob(Vault::dir('media') . '/' . $base . '-{icon,touch,social}.*', GLOB_BRACE) ?: []);
    }

    /* ----------------------------------------------------------- references */

    /** Library image that belongs to a public path, or null. @return array<string,mixed>|null */
    public static function byPath(string $path): ?array
    {
        foreach (Store::read('@library') as $asset) {
            if (in_array($path, self::paths($asset), true)) {
                return $asset;
            }
        }
        return null;
    }

    /** Every content file that can mention an image. @return list<string> */
    private static function documents(): array
    {
        return array_merge(Content::names(), ['@drafts']);
    }

    private static function rewrite(array $old, array $new): void
    {
        $map   = [];
        $fresh = self::paths($new);
        foreach (self::paths($old) as $version => $path) {
            $map[$path] = $fresh[$version] ?? $fresh['large'];
        }
        foreach (self::extras($old) as $path) {                                         // favicon / social card: draw them again
            preg_match('/-(icon|touch|social)\./', $path, $m);
            $map[$path] = self::extra($new, $m[1]);
        }
        $g = Store::read('gallery');
        foreach ((array) ($g['items'] ?? []) as $n => $item) {
            if (is_array($item) && ($item['media'] ?? '') === $new['id']) {
                $g['items'][$n] = self::fields($new) + array_diff_key($item, array_flip(['thumb', 'medium', 'large', 'image', 'width', 'height']));
            }
        }
        Store::write('gallery', $g);
        self::rewriteAll($map);
    }

    /** @param array<string,string> $map exact old path => new path */
    private static function rewriteAll(array $map): void
    {
        foreach (self::documents() as $doc) {
            $data = Store::read($doc);
            $hit  = false;
            array_walk_recursive($data, static function (&$v) use ($map, &$hit): void {
                if (is_string($v) && isset($map[$v])) {
                    $v   = $map[$v];
                    $hit = true;
                }
            });
            if ($hit) {
                Store::write($doc, $data);
            }
        }
    }

    /** Gallery fields that describe the picture itself. @return array<string,mixed> */
    public static function fields(array $asset): array
    {
        $p = self::paths($asset);
        return ['media' => $asset['id'], 'thumb' => $p['thumb'] ?? '', 'medium' => $p['medium'] ?? '', 'large' => $p['large'], 'image' => '', 'width' => $asset['w'], 'height' => $asset['h']];
    }

    /** favicon ("icon", "touch") or link-preview card ("social") of an image; made on first use. */
    public static function extra(array $asset, string $kind): string
    {
        $base = preg_replace('/-large\.[a-z]+$/', '', (string) $asset['files']['large']);
        $file = Vault::dir('media') . '/' . $asset['files']['large'];
        $name = ImageTool::box($file, Vault::dir('media') . '/' . $base . '-' . $kind, ...match ($kind) {
            'icon'   => [96, 96, false],
            'touch'  => [180, 180, false],
            'social' => [1200, 630, true],
        });
        return self::PUBLIC_DIR . $name;
    }

    /**
     * Where each image is used, in words. @return array<string,list<string>> asset id => places
     */
    public static function usage(): array
    {
        $owner = [];
        foreach (Store::read('@library') as $id => $asset) {
            foreach (array_merge(self::paths($asset), self::extras($asset)) as $p) {
                $owner[$p] = $id;
            }
        }
        $names = ['hero' => 'Homepage hero', 'home' => 'Homepage', 'frames' => 'Homepage frames', 'collections' => 'Collection cover', 'about' => 'About page', 'branding' => 'Branding', 'seo' => 'SEO', 'site' => 'Website settings', '@drafts' => 'Saved draft'];
        $out   = [];
        foreach (self::documents() as $doc) {
            $data = Store::read($doc);
            if ($doc === 'gallery') {
                foreach ((array) ($data['items'] ?? []) as $i) {
                    if (is_array($i) && isset($i['media'])) {
                        $out[$i['media']][] = 'Gallery: ' . (trim((string) ($i['title'] ?? '')) ?: 'entry without a title yet');
                    }
                }
                continue;
            }
            array_walk_recursive($data, static function ($v) use (&$out, $owner, $names, $doc): void {
                if (is_string($v) && isset($owner[$v])) {
                    $out[$owner[$v]][] = $names[$doc] ?? ucfirst($doc);
                }
            });
        }
        return array_map(static fn (array $l): array => array_values(array_unique($l)), $out);
    }

    /* --------------------------------------------------------- public copies */

    /**
     * Make uploads/media/ match what is published: copy what is needed, remove what is not. Images of drafts, of hidden
     * collections or that nobody uses are therefore not on the public side at all. Only touches files of the library.
     */
    public static function syncPublic(): void
    {
        Store::transaction(static function (): void {
            $wanted = [];
            $walk = static function (mixed $v) use (&$walk, &$wanted): void {
                if (is_string($v)) {
                    if (str_starts_with($v, self::PUBLIC_DIR)) {
                        $wanted[basename($v)] = true;
                        if (preg_match('/^(.+)-large\.([a-z]+)$/', basename($v), $m)) {
                            $wanted["{$m[1]}-medium.{$m[2]}"] = $wanted["{$m[1]}-thumb.{$m[2]}"] = true;
                        }
                    }
                } elseif (is_array($v) && ($v['visible'] ?? true) !== false && Catalog::isPublished($v)) {
                    array_walk($v, static fn ($x) => $walk($x));
                }
            };
            foreach (Content::names() as $doc) {
                $data = Store::read($doc);
                if ($doc === 'gallery') {
                    $closed = [];
                    foreach ((array) (Store::read('collections')['items'] ?? []) as $c) {
                        if (is_array($c) && !Catalog::isPublished($c)) {
                            $closed[Catalog::slug($c['slug'] ?? '')] = true;
                        }
                    }
                    $data['items'] = array_filter((array) ($data['items'] ?? []), static fn ($i): bool => is_array($i) && !isset($closed[Catalog::slug($i['collection'] ?? '')]));
                }
                $walk($data);
            }

            foreach (Store::read('@library') as $asset) {
                if (empty($asset['hidden'])) continue;
                foreach (array_merge(self::paths($asset), self::extras($asset)) as $path) {
                    unset($wanted[basename($path)]);
                }
            }
            $from = Vault::dir('media');
            $to   = MG_ROOT . '/' . rtrim(self::PUBLIC_DIR, '/');
            if (!is_dir($to) && !@mkdir($to, 0755, true) && !is_dir($to)) {
                throw new UserError('The folder uploads/ is not writable. Set its permissions to 755 on the server.', 500);
            }
            foreach (array_map('basename', glob($from . '/*.*') ?: []) as $f) {
                $public = $to . '/' . $f;
                if (isset($wanted[$f]) && !is_file($public)) {
                    if (!@copy($from . '/' . $f, $public . '.tmp') || !@rename($public . '.tmp', $public)) {
                        throw new UserError('An image could not be published. The disk may be full.', 500);
                    }
                    @chmod($public, 0644);
                } elseif (!isset($wanted[$f]) && is_file($public)) {
                    if (!@unlink($public)) throw new UserError('Cannot withdraw public copy. Check upload permissions.', 500);
                }
                unset($wanted[$f]);
            }
            foreach (glob($to . '/*.*') ?: [] as $public) {              // left over from an image that was deleted or replaced
                if (!is_file($from . '/' . basename($public)) && preg_match('/-[0-9a-f]{10}-(large|medium|thumb|icon|touch|social)\.[a-z]+$/', $public)) {
                    @unlink($public);
                }
            }
        });
    }

    public static function withdrawn(string $path): bool
    {
        static $paths = null;
        if ($paths === null) {
            $paths = [];
            foreach (Store::read('gallery')['items'] ?? [] as $row) {
                if (($row['visibility'] ?? '') !== 'unpublished' || !empty($row['media'])) continue;
                foreach (['image','large','medium','thumb','original'] as $field) {
                    if (!empty($row[$field])) $paths[strtolower(ltrim($row[$field], '/'))] = true;
                }
            }
        }
        return isset($paths[strtolower($path)]);
    }

    /** Absolute file of a public path: the public copy, else the private master (owner only). */
    public static function locate(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if (str_starts_with($path, self::PUBLIC_DIR)) {
            $name = substr($path, strlen(self::PUBLIC_DIR));
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
                return null;
            }
            $file = Vault::dir('media') . '/' . $name;
            if (is_file($file)) {
                return $file;
            }
        }
        if (preg_match('#^uploads/[^/]+\.(jpe?g|png|webp|avif|gif)$#iD', $path) && is_file(MG_ROOT . '/' . $path)) {
            return MG_ROOT . '/' . $path;
        }
        $p = usable_image($path);
        return $p !== null ? MG_ROOT . '/' . $p : null;
    }

    public static function original(string $id): string
    {
        $file = Vault::dir('originals') . '/' . basename((string) self::get($id)['original']);
        return is_file($file) ? $file : throw new UserError('The original file is missing.', 404);
    }

    /** @return array{originals:int,versions:int,public:int,backups:int} bytes */
    public static function storage(): array
    {
        $sum = static fn (string $pattern): int => array_sum(array_map(static fn (string $f): int => is_file($f) ? (int) filesize($f) : 0, glob($pattern) ?: []));
        return [
            'capacity' => @disk_total_space(Vault::dir()) ?: null,
            'free' => ($free = @disk_free_space(Vault::dir())) === false ? null : $free,
            'originals' => $sum(Vault::dir('originals') . '/*'),
            'versions'  => $sum(Vault::dir('media') . '/*'),
            'public'    => $sum(MG_ROOT . '/uploads/*') + $sum(MG_ROOT . '/uploads/media/*'),
            'backups'   => $sum(Vault::dir('backups') . '/*'),
            'legacy'    => $sum(MG_ROOT . '/uploads/*'),           // pictures placed by hand before the admin panel; they go into full backups too
        ];
    }
}
