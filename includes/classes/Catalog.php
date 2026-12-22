<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Read-only view over gallery.json + collections.json.
 *
 * One place that knows how images, categories and collections relate, so every page
 * (gallery, collections, single collection, homepage rail) shows the same numbers.
 * The admin panel only edits the two JSON files.
 *
 *   Catalog::collections()            every collection, with computed 'count' and 'categories'
 *   Catalog::collection('slug')       one collection or null
 *   Catalog::images()                 every image (optionally filtered by collection / category)
 *   Catalog::categories()             categories that have at least one image, with counts
 *   Catalog::cover($collection)       media() input for a collection's cover image
 *   Catalog::neighbours('slug')       [previous, next] collections (wraps around)
 *   Catalog::find('g07')              one PUBLISHED image by its stable id, or null
 *   Catalog::sources($image)          existing public files of an image, smallest first
 *   Catalog::publicImage($image)      the data the fullscreen viewer may see (no private fields)
 *   Catalog::original('g07')          private original file on disk (owner tools only, never printed)
 *
 * Visibility: an image or collection is public unless its "visibility" says something other than "published"
 * (or "published" is false). Images of an unpublished collection are not public either. Unpublished entries never
 * leave this class, so no page, count, link or JSON block can expose them.
 */
final class Catalog
{
    /** @var array{categories: list<array<string,mixed>>, images: list<array<string,mixed>>, collections: list<array<string,mixed>>}|null */
    private static ?array $cache = null;

    /** Reset (used by tests that swap the content files). */
    public static function flush(): void
    {
        self::$cache = null;
    }

    /** Lower-case [a-z0-9-] slug; anything else is dropped. */
    public static function slug(mixed $value): string
    {
        return (string) preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string) $value)));
    }

    /** Anything that is not clearly published stays private. @param array<string,mixed> $entry */
    public static function isPublished(array $entry): bool
    {
        if (array_key_exists('published', $entry) && !filter_var($entry['published'], FILTER_VALIDATE_BOOL)) {
            return false;
        }
        $v = strtolower(trim((string) ($entry['visibility'] ?? '')));
        return $v === '' || $v === 'published' || $v === 'public';
    }

    /**
     * Demonstration content ("demo": true, delivered with the site) that still has no real picture. It stays in the files
     * and the admin panel, and shows in the owner's preview (and on a local copy with samples switched on), never on the
     * public website. The flag alone decides, never the name: a real photograph given to such an entry makes it genuine.
     * @param array<string,mixed> $entry
     */
    public static function isDemo(array $entry): bool
    {
        if (empty($entry['demo'])) {
            return false;
        }
        foreach (['image', 'large', 'medium'] as $k) {
            if (is_string($entry[$k] ?? null) && $entry[$k] !== '' && usable_image($entry[$k]) !== null) {
                return false;
            }
        }
        return true;
    }

    /** Demonstration content is visible here: owner preview, or a local copy that shows samples. */
    private static function demoShown(): bool
    {
        return Preview::active() || samples_visible();
    }

    /** Published, or a draft that the signed-in owner is previewing. @param array<string,mixed> $entry */
    private static function shown(array $entry): bool
    {
        if (self::isDemo($entry) && !self::demoShown()) {
            return false;
        }
        return self::isPublished($entry) || (($entry['visibility'] ?? '') === 'draft' && Preview::active());
    }

    /** @return array{categories: list<array<string,mixed>>, images: list<array<string,mixed>>, collections: list<array<string,mixed>>} */
    private static function data(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $gallery = Content::load('gallery');
        $source  = Content::load('collections');

        // ---- categories ----------------------------------------------------
        $categories = [];
        foreach ((array) ($gallery['categories'] ?? []) as $cat) {
            $slug = is_array($cat) ? self::slug($cat['slug'] ?? '') : '';
            if ($slug === '' || isset($categories[$slug])) {
                continue;
            }
            $categories[$slug] = ['slug' => $slug, 'label' => (string) ($cat['label'] ?? ucfirst($slug))];
        }

        // ---- collections (base) --------------------------------------------
        $collections = [];
        $private     = [];                        // slugs of unpublished collections
        foreach ((array) ($source['items'] ?? []) as $item) {
            $slug = is_array($item) ? self::slug($item['slug'] ?? '') : '';
            if ($slug === '' || isset($collections[$slug])) {
                continue;
            }
            if (!self::shown($item)) {
                if (!self::isDemo($item)) {
                    $private[$slug] = true;      // unpublished: its images are private too (a demo collection is merely not listed)
                }
                continue;
            }
            $collections[$slug] = $item + ['slug' => $slug];
            $collections[$slug]['slug'] = $slug;
        }

        // ---- images ----------------------------------------------------------
        $images = [];
        $seen   = [];
        foreach ((array) ($gallery['items'] ?? []) as $n => $img) {
            if (!is_array($img)) {
                continue;
            }
            $id = self::slug($img['id'] ?? '');
            if ($id === '' || isset($seen[$id])) {
                $id = 'img-' . ($n + 1);          // never trust ids to be unique
            }
            $seen[$id] = true;                    // reserved even when unpublished, so ids never shift

            $cat = self::slug($img['category'] ?? '');
            $col = self::slug($img['collection'] ?? '');
            if (!self::shown($img) || isset($private[$col])) {
                continue;
            }
            $text = static fn (string $key): string => is_scalar($img[$key] ?? null) ? trim((string) $img[$key]) : '';
            $images[] = [
                'id'              => $id,
                'title'           => trim((string) ($img['title'] ?? '')),
                'category'        => isset($categories[$cat]) ? $cat : '',
                'category_label'  => $categories[$cat]['label'] ?? '',
                'collection'      => isset($collections[$col]) ? $col : '',
                'collection_title' => (string) ($collections[$col]['title'] ?? ''),
                'year'            => (string) ($img['year'] ?? ''),
                'tone'            => $img['tone'] ?? null,
                'shape'           => $img['shape'] ?? null,
                'ratio'           => $img['ratio'] ?? '4/5',
                'image'           => (string) ($img['image'] ?? ''),
                'alt'             => (string) ($img['alt'] ?? ''),
                // Optional fields (Phase 03). Missing values stay empty and are simply not shown.
                'thumb'           => $text('thumb'),
                'medium'          => $text('medium'),
                'large'           => $text('large'),
                'description'     => $text('description'),
                'artist'          => $text('artist'),
                'location'        => $text('location'),
                'dimensions'      => $text('dimensions'),
                'width'           => max(0, (int) $text('width')),
                'height'          => max(0, (int) $text('height')),
                'copyright'       => $text('copyright'),
                'created'         => $text('created'),
                'featured'        => filter_var($img['featured'] ?? false, FILTER_VALIDATE_BOOL),
                'seo'             => (array) ($img['seo'] ?? []),
                'order'           => is_numeric($img['order'] ?? null) ? (float) $img['order'] : (float) ($n + 1),
            ];
        }
        // Display order: "order" when given, otherwise the position in the file (usort is stable in PHP 8).
        usort($images, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        // ---- collections: computed fields ----------------------------------
        foreach ($collections as $slug => &$col) {
            $mine = array_values(array_filter($images, static fn (array $i): bool => $i['collection'] === $slug));
            $used = [];
            foreach ($mine as $i) {
                if ($i['category'] !== '') {
                    $used[$i['category']] = true;
                }
            }
            $col['count']      = count($mine);
            $col['categories'] = array_values(array_filter(array_keys($categories), static fn (string $c): bool => isset($used[$c])));
        }
        unset($col);

        // ---- categories: only those that are in use, with counts -----------
        $counts = [];
        foreach ($images as $i) {
            if ($i['category'] !== '') {
                $counts[$i['category']] = ($counts[$i['category']] ?? 0) + 1;
            }
        }
        $used = [];
        foreach ($categories as $slug => $cat) {
            if (($counts[$slug] ?? 0) > 0) {
                $used[] = $cat + ['count' => $counts[$slug]];
            }
        }

        return self::$cache = [
            'categories'  => $used,
            'images'      => $images,
            'collections' => array_values($collections),
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function categories(): array
    {
        return self::data()['categories'];
    }

    /** @return list<array<string,mixed>> */
    public static function collections(): array
    {
        return self::data()['collections'];
    }

    /** @return array<string,mixed>|null */
    public static function collection(string $slug): ?array
    {
        $slug = self::slug($slug);
        foreach (self::data()['collections'] as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    /** @return list<array<string,mixed>> */
    public static function images(?string $collection = null, ?string $category = null): array
    {
        $collection = $collection !== null ? self::slug($collection) : null;
        $category   = $category !== null ? self::slug($category) : null;
        return array_values(array_filter(
            self::data()['images'],
            static fn (array $i): bool => ($collection === null || $i['collection'] === $collection)
                && ($category === null || $i['category'] === $category)
        ));
    }

    public static function hasCategory(string $slug): bool
    {
        foreach (self::data()['categories'] as $c) {
            if ($c['slug'] === $slug) {
                return true;
            }
        }
        return false;
    }

    /**
     * media() input for a collection cover: its own image, else its featured (or first) real photograph,
     * else the CSS placeholder described by the collection itself.
     *
     * @param array<string,mixed> $collection
     * @return array<string,mixed>
     */
    public static function cover(array $collection): array
    {
        $cover = [
            'title' => (string) ($collection['title'] ?? ''),
            'tone'  => $collection['tone'] ?? null,
            'shape' => $collection['shape'] ?? null,
            'ratio' => $collection['ratio'] ?? '4/5',
            'image' => '',
        ];
        if (usable_image($collection['image'] ?? '') !== null) {
            $cover['image'] = (string) $collection['image'];
            return $cover;
        }
        $mine = self::images((string) ($collection['slug'] ?? ''));
        usort($mine, static fn (array $a, array $b): int => (int) $b['featured'] <=> (int) $a['featured']);
        foreach ($mine as $i) {
            $files = self::sources($i);
            if ($files !== []) {
                $cover['image'] = $files[count($files) - 1]['path'];
                break;
            }
        }
        return $cover;
    }

    /** One published image by id. @return array<string,mixed>|null */
    public static function find(mixed $id): ?array
    {
        $id = is_scalar($id) ? self::slug($id) : '';
        foreach ($id === '' ? [] : self::data()['images'] as $i) {
            if ($i['id'] === $id) {
                return $i;
            }
        }
        return null;
    }

    /**
     * The public files of an image that really exist, smallest first. "image" is the classic single-file field and
     * counts as the large version. A version whose proportions differ from the largest one (a cropped thumbnail)
     * is left out, so the artwork is never shown cropped or stretched.
     *
     * @param array<string,mixed> $image
     * @return list<array{path:string,w:int,h:int}>
     */
    public static function sources(array $image): array
    {
        static $cache = [];
        $key = implode('|', array_map(static fn (string $k): string => (string) ($image[$k] ?? ''), ['large', 'image', 'medium', 'thumb']));
        return $cache[$key] ??= self::findSources($image);
    }

    /** @param array<string,mixed> $image @return list<array{path:string,w:int,h:int}> */
    private static function findSources(array $image): array
    {
        $files = [];
        foreach (['large', 'image', 'medium', 'thumb'] as $key) {
            $path = usable_image($image[$key] ?? '');
            if ($path === null || isset($files[$path])) {
                continue;
            }
            $size = image_size($path);
            if ($size !== null) {
                $files[$path] = ['path' => $path, 'w' => $size[0], 'h' => $size[1]];
            }
        }
        $files = array_values($files);
        usort($files, static fn (array $a, array $b): int => $a['w'] <=> $b['w']);
        if ($files === []) {
            return [];
        }
        $best  = $files[count($files) - 1];
        $ratio = $best['w'] / $best['h'];
        return array_values(array_filter($files, static fn (array $f): bool => abs($f['w'] / $f['h'] / $ratio - 1) < 0.02));
    }

    /**
     * Everything the browser may know about an image. Empty values are left out; the private original,
     * creation date and internal flags are never included.
     *
     * @param array<string,mixed> $image
     * @return array<string,mixed>
     */
    public static function publicImage(array $image): array
    {
        $files = self::sources($image);
        $best  = $files === [] ? null : $files[count($files) - 1];
        $dims  = $image['dimensions'];
        if ($dims === '' && $image['width'] > 0 && $image['height'] > 0) {
            $dims = $image['width'] . ' × ' . $image['height'] . ' px';
        } elseif ($dims === '' && $best !== null) {
            $dims = $best['w'] . ' × ' . $best['h'] . ' px';
        }
        $out = [
            'id'          => $image['id'],
            'url'         => url('image/' . $image['id']),
            'title'       => $image['title'],
            'description' => $image['description'],
            'artist'      => $image['artist'],
            'collection'  => $image['collection_title'],
            'href'        => $image['collection'] !== '' ? url('collections/' . $image['collection']) : '',
            'year'        => $image['year'],
            'location'    => $image['location'],
            'dimensions'  => $dims,
            'copyright'   => $image['copyright'],
            'alt'         => trim($image['alt']),
        ];
        $out = array_filter($out, static fn (string $v): bool => $v !== '');
        $out['ratio'] = $best !== null ? round($best['w'] / $best['h'], 5) : ratio_value($image['ratio'], 0.8);
        if ($best !== null) {
            $out['src'] = array_map(static fn (array $f): array => [image_url($f['path']), $f['w'], $f['h']], $files);
        } else {
            $out['tone']  = pick($image['tone'], MEDIA_TONES, 'dusk');
            $out['shape'] = pick($image['shape'], MEDIA_SHAPES, 'horizon');
        }
        return $out;
    }

    /**
     * Absolute path of the private original ("original": "storage/originals/…"), for owner tools only.
     * storage/ is never served by the web server and no public page calls this.
     */
    public static function original(string $id): ?string
    {
        $id = self::slug($id);
        foreach ((array) (Content::load('gallery')['items'] ?? []) as $img) {
            if (!is_array($img) || $id === '' || self::slug($img['id'] ?? '') !== $id) {
                continue;
            }
            $p = ltrim(str_replace('\\', '/', trim((string) ($img['original'] ?? ''))), '/');
            if (str_starts_with($p, 'storage/originals/') && !str_contains($p, '..') && is_file(MG_ROOT . '/' . $p)) {
                return MG_ROOT . '/' . $p;
            }
        }
        return null;
    }

    /** @return array{0: array<string,mixed>|null, 1: array<string,mixed>|null} */
    public static function neighbours(string $slug): array
    {
        $all = self::data()['collections'];
        $n   = count($all);
        foreach ($all as $i => $c) {
            if ($c['slug'] === self::slug($slug)) {
                return $n > 1 ? [$all[($i - 1 + $n) % $n], $all[($i + 1) % $n]] : [null, null];
            }
        }
        return [null, null];
    }

    /** Human label for an image count: "1 image", "12 images". */
    public static function countLabel(int $n): string
    {
        return $n . ' ' . ($n === 1 ? 'image' : 'images');
    }
}