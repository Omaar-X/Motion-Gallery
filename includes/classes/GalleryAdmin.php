<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Writing side of gallery.json and collections.json (Catalog is the reading side).
 *
 * Rules that never change: an image keeps its id (and with it its public address /image/<id>) for its whole life, a slug
 * changes only when the owner edits it, and removing a collection never removes an image.
 */
final class GalleryAdmin
{
    /** Editable texts of an image: key => [label, max length, multi-line] */
    private const TEXTS = ['title' => ['Title', 160, false], 'artist' => ['Artist', 120, false], 'description' => ['Description', 2000, true], 'year' => ['Year', 30, false], 'location' => ['Location', 160, false],
        'dimensions' => ['Dimensions', 100, false], 'copyright' => ['Copyright', 200, false], 'alt' => ['Alternative text', 300, false]];
    private const SEO = ['title' => ['Meta title', 90], 'description' => ['Meta description', 300], 'og_title' => ['Title when shared', 120], 'og_description' => ['Text when shared', 300]];

    /* -------------------------------------------------------------- images */

    /** Every image in display order, with explicit id and order. @return list<array<string,mixed>> */
    public static function images(): array
    {
        $items = array_values(array_filter((array) (Store::read('gallery')['items'] ?? []), 'is_array'));
        $seen  = [];
        foreach ($items as $n => &$i) {
            $id = Catalog::slug($i['id'] ?? '');
            if ($id === '' || isset($seen[$id])) {
                $id = 'img-' . ($n + 1);                           // the address Catalog already gives this entry
            }
            $seen[$id] = true;
            $i['id']   = $id;
            $i['_o']   = is_numeric($i['order'] ?? null) ? (float) $i['order'] : (float) ($n + 1);
        }
        unset($i);
        usort($items, static fn (array $a, array $b): int => $a['_o'] <=> $b['_o']);
        foreach ($items as $n => &$i) {
            unset($i['_o']);
            $i['order'] = $n + 1;
        }
        unset($i);
        return $items;
    }

    /** What the admin panel shows for each image. @return list<array<string,mixed>> */
    public static function listing(): array
    {
        $closed = [];
        foreach ((array) (Store::read('collections')['items'] ?? []) as $c) {
            if (is_array($c) && !Catalog::isPublished($c)) {
                $closed[$c['slug'] ?? ''] = true;
            }
        }
        return array_map(static function (array $i) use ($closed): array {
            $out = ['id' => $i['id'], 'rev' => Store::rev($i), 'media' => (string) ($i['media'] ?? ''), 'published' => Catalog::isPublished($i), 'unpublished' => ($i['visibility'] ?? '') === 'unpublished', 'held' => isset($closed[$i['collection'] ?? '']),
                'category' => (string) ($i['category'] ?? ''), 'collection' => (string) ($i['collection'] ?? ''), 'featured' => filter_var($i['featured'] ?? false, FILTER_VALIDATE_BOOL), 'order' => $i['order'],
                'thumb' => self::thumb($i), 'full' => self::thumb($i, true), 'tone' => $i['tone'] ?? 'dusk', 'width' => (int) ($i['width'] ?? 0), 'height' => (int) ($i['height'] ?? 0), 'seo' => (object) ($i['seo'] ?? []), 'created' => (string) ($i['created'] ?? '')];
            foreach (self::TEXTS as $k => $_) {
                $out[$k] = (string) ($i[$k] ?? '');
            }
            return $out;
        }, self::images());
    }

    /** First picture file of an entry that exists, as a public path. */
    private static function thumb(array $i, bool $large = false): string
    {
        foreach ($large ? ['large', 'image', 'medium', 'thumb'] : ['thumb', 'medium', 'large', 'image'] as $k) {
            if (!empty($i[$k]) && MediaLibrary::locate((string) $i[$k]) !== null) {
                return (string) $i[$k];
            }
        }
        return '';
    }

    /** @param list<array<string,mixed>> $items */
    private static function store(array $items): void
    {
        // A file can back several entries. Suppress all live uses together,
        // preserving unrelated drafts and their collection assignments.
        $previous = array_column(self::images(), null, 'id');
        $changes = [];
        foreach ($items as $i) {
            $visibility = $i['visibility'] ?? 'published';
            if (!empty($i['media']) && (isset($previous[$i['id']]) ? ($previous[$i['id']]['visibility'] ?? 'published') : '') !== $visibility
                && in_array($visibility, ['published', 'unpublished'], true)) {
                $changes[$i['media']] = $visibility;
            }
        }
        if ($changes) {
            $library = Store::read('@library');
            foreach ($changes as $id => $status) {
                if (isset($library[$id])) {
                    $library[$id]['hidden'] = $status === 'unpublished';
                    unset($library[$id]['restoreOnly']);
                }
            }
            Store::write('@library', $library);
            foreach ($items as &$row) {
                $next = $changes[$row['media'] ?? ''] ?? null;
                if ($next && (Catalog::isPublished($row) || ($row['visibility'] ?? '') === 'unpublished')) {
                    self::publish($row, $next === 'published');
                }
            }
            unset($row);
        }
        $g = Store::read('gallery');
        foreach (array_values($items) as $n => $i) {
            $items[$n]['order'] = $n + 1;
        }
        $g['items'] = array_values($items);
        Store::write('gallery', $g);
        MediaLibrary::syncPublic();
    }

    /**
     * Put library images into the gallery.
     *
     * @param list<string> $media
     * @return list<string> ids of the new entries
     */
    public static function add(array $media, string $collection, string $category, bool $publish): array
    {
        return Store::transaction(static function () use ($media, $collection, $category, $publish): array {
            self::known($collection, $category);
            $items = self::images();
            $new   = [];
            foreach ($media as $id) {
                $asset = MediaLibrary::get($id);
                // A first title from the file name ("river-at-dusk_02.jpg" -> "river at dusk 02"); the owner can change it.
                $title = Text::cut(trim((string) preg_replace('/[\s_-]+/u', ' ', (string) preg_replace('/\.[a-z0-9]{2,5}$/i', '', (string) ($asset['name'] ?? '')))), 160);
                $new[] = ['id' => 'p' . bin2hex(random_bytes(4)), 'title' => $title, 'category' => $category, 'collection' => $collection, 'year' => '', 'tone' => 'mono', 'shape' => 'horizon', 'ratio' => '4/5',
                    'visibility' => $publish ? 'published' : 'draft', 'created' => gmdate('Y-m-d')] + MediaLibrary::fields($asset);
            }
            self::store(array_merge($items, $new));
            Activity::log(count($new) === 1 ? 'Image added to the gallery' : count($new) . ' images added to the gallery', $publish ? 'published' : 'draft');
            return array_column($new, 'id');
        });
    }

    private static function known(string $collection, string $category): void
    {
        if ($collection !== '' && self::collectionIndex($collection) === null) {
            throw new UserError('This collection does not exist any more.');
        }
        if ($category !== '' && !in_array($category, array_column(self::categories(), 'slug'), true)) {
            throw new UserError('This category does not exist any more.');
        }
    }

    /** Save the edited fields of one image. @param array<string,mixed> $in @return array<string,mixed> listing entry */
    public static function save(string $id, array $in, string $rev): array
    {
        return Store::transaction(static function () use ($id, $in, $rev): array {
            $items = self::images();
            $n     = self::position($items, $id);
            $i     = $items[$n];
            if (!hash_equals(Store::rev($i), $rev)) {
                throw new UserError('This image was changed in another window. Close this panel and open it again to see the current version.', 409);
            }
            $errors = [];
            foreach (self::TEXTS as $k => [$label, $max, $multi]) {
                if (array_key_exists($k, $in)) {
                    $i[$k] = Text::clean($in[$k], $multi);
                    if (Text::length($i[$k]) > $max) {
                        $errors[$k] = "{$label}: at most {$max} characters.";
                    }
                }
            }
            if ($errors !== []) {
                throw new UserError((string) reset($errors), 422, $errors);
            }
            if (isset($in['collection']) || isset($in['category'])) {
                $i['collection'] = (string) ($in['collection'] ?? $i['collection'] ?? '');
                $i['category']   = (string) ($in['category'] ?? $i['category'] ?? '');
                self::known($i['collection'], $i['category']);
            }
            if (isset($in['featured'])) {
                $i['featured'] = (bool) $in['featured'];
            }
            if (isset($in['published']) && (bool) $in['published'] !== Catalog::isPublished($i)) {
                self::publish($i, (bool) $in['published']);
            }
            if (isset($in['seo'])) {
                $i = self::seo($i, (array) $in['seo']);
            }
            if (isset($in['media']) && $in['media'] !== ($i['media'] ?? '')) {             // other picture, same entry, same address
                $i = array_merge(array_diff_key($i, ['original' => 1]), MediaLibrary::fields(MediaLibrary::get($in['media'])));
            }
            $items[$n] = $i;
            if (isset($in['order']) && is_numeric($in['order'])) {
                array_splice($items, $n, 1);
                array_splice($items, max(0, min(count($items), (int) $in['order'] - 1)), 0, [$i]);
            }
            self::store($items);
            Activity::log('Image details saved', $i['title'] !== '' ? $i['title'] : $id);
            return self::one($id);
        });
    }

    /** @return array<string,mixed> */
    private static function one(string $id): array
    {
        foreach (self::listing() as $i) {
            if ($i['id'] === $id) {
                return $i;
            }
        }
        throw new UserError('This image is no longer in the gallery.', 404);
    }

    /** @param list<array<string,mixed>> $items */
    private static function position(array $items, string $id): int
    {
        $n = array_search($id, array_column($items, 'id'), true);
        return is_int($n) ? $n : throw new UserError('This image is no longer in the gallery.', 404);
    }

    /** @param array<string,mixed> $entry */
    private static function publish(array &$entry, bool $on): void
    {
        unset($entry['published']);
        $entry['visibility'] = $on ? 'published' : 'unpublished';
    }

    /** @param array<string,mixed> $entry @param array<string,mixed> $seo @return array<string,mixed> */
    private static function seo(array $entry, array $seo): array
    {
        $out = [];
        foreach (self::SEO as $k => [$label, $max]) {
            $out[$k] = Text::clean($seo[$k] ?? '');
            if (Text::length($out[$k]) > $max) {
                throw new UserError("{$label}: at most {$max} characters.", 422, ["seo.{$k}" => "At most {$max} characters"]);
            }
        }
        $image = (string) ($seo['image'] ?? '');
        if ($image !== '') {
            $asset = MediaLibrary::byPath($image);
            $out['image'] = $asset !== null ? MediaLibrary::extra($asset, 'social') : (MediaLibrary::locate($image) !== null ? $image : '');
        }
        $entry['seo'] = array_filter($out, static fn (string $v): bool => $v !== '');
        if ($entry['seo'] === []) {
            unset($entry['seo']);
        }
        return $entry;
    }

    /** One change for many images. @param list<string> $ids */
    public static function bulk(array $ids, string $action, string $value = ''): int
    {
        return Store::transaction(static function () use ($ids, $action, $value): int {
            $items = self::images();
            $mine  = array_flip(array_filter($ids, 'is_string'));
            if ($action === 'collection' || $action === 'category') {
                self::known($action === 'collection' ? $value : '', $action === 'category' ? $value : '');
            }
            $count = 0;
            foreach ($items as $n => &$i) {
                if (!isset($mine[$i['id']])) {
                    continue;
                }
                $count++;
                match ($action) {
                    'publish'    => self::publish($i, true),
                    'draft' => $i['visibility'] = 'draft',
                    'unpublish' => self::publish($i, false),
                    'feature'    => $i['featured'] = true,
                    'unfeature'  => $i['featured'] = false,
                    'collection' => $i['collection'] = $value,
                    'category'   => $i['category'] = $value,
                    'remove'     => $i = null,
                    default      => throw new UserError('Unknown action.'),
                };
            }
            unset($i);
            if ($count === 0) {
                throw new UserError('Please choose at least one image.');
            }
            self::store(array_values(array_filter($items)));
            $words = ['unpublish' => 'unpublished', 'publish' => 'published', 'draft' => 'set to draft', 'feature' => 'marked as featured', 'unfeature' => 'no longer featured', 'collection' => 'moved to a collection', 'category' => 'given a category', 'remove' => 'removed from the gallery'];
            Activity::log($count . ($count === 1 ? ' image ' : ' images ') . $words[$action], $value);
            return $count;
        });
    }

    /**
     * New order. The given ids share out the places they hold now, so arranging one collection (or a filtered list)
     * never disturbs the rest of the gallery.
     *
     * @param list<string> $ids
     */
    public static function reorder(array $ids): void
    {
        Store::transaction(static function () use ($ids): void {
            $items = self::images();
            $byId  = array_column($items, null, 'id');
            $ids   = array_values(array_unique(array_filter($ids, static fn ($id): bool => is_string($id) && isset($byId[$id]))));
            $want  = array_flip($ids);
            $next  = 0;
            foreach ($items as $n => $i) {
                if (isset($want[$i['id']])) {
                    $items[$n] = $byId[$ids[$next++]];
                }
            }
            self::store($items);
            Activity::log('Images rearranged', count($ids) . ' images');
        });
    }

    /* ---------------------------------------------------------- categories */

    /** @return list<array{slug:string,label:string}> */
    public static function categories(): array
    {
        return array_values(array_filter((array) (Store::read('gallery')['categories'] ?? []), static fn ($c): bool => is_array($c) && ($c['slug'] ?? '') !== ''));
    }

    /** @param list<array<string,mixed>> $list slug '' = new category */
    public static function saveCategories(array $list): void
    {
        Store::transaction(static function () use ($list): void {
            $g    = Store::read('gallery');
            $old  = array_column(self::categories(), 'slug');
            $out  = [];
            foreach (array_filter($list, 'is_array') as $c) {
                $label = Text::clean($c['label'] ?? '');
                if ($label === '' || Text::length($label) > 40) {
                    throw new UserError('Each category needs a name of 1 to 40 characters.');
                }
                $slug = in_array($c['slug'] ?? '', $old, true) ? $c['slug'] : self::unique(Text::slug($label, 'category', 32), array_merge($old, array_column($out, 'slug')));
                $out[] = ['slug' => $slug, 'label' => $label];
            }
            $gone = array_diff($old, array_column($out, 'slug'));
            foreach ((array) ($g['items'] ?? []) as $n => $i) {
                if (in_array($i['category'] ?? '', $gone, true)) {
                    $g['items'][$n]['category'] = '';
                }
            }
            $g['categories'] = $out;
            Store::write('gallery', $g);
            Activity::log('Categories saved');
        });
    }

    /** @param list<string> $taken */
    private static function unique(string $slug, array $taken): string
    {
        $try = $slug;
        for ($n = 2; in_array($try, $taken, true); $n++) {
            $try = $slug . '-' . $n;
        }
        return $try;
    }

    /* --------------------------------------------------------- collections */

    /** @return list<array<string,mixed>> */
    public static function collections(): array
    {
        $count = array_count_values(array_filter(array_map(static fn (array $i): string => (string) ($i['collection'] ?? ''), self::images())));
        $live  = array_count_values(array_filter(array_map(static fn (array $i): string => Catalog::isPublished($i) ? (string) ($i['collection'] ?? '') : '', self::images())));
        $first = [];
        foreach (self::images() as $i) {
            $first[$i['collection'] ?? ''] ??= ($t = self::thumb($i)) !== '' ? $t : null;
        }
        return array_values(array_map(static fn (array $c): array => [
            'slug' => (string) $c['slug'], 'rev' => Store::rev($c), 'title' => (string) ($c['title'] ?? ''), 'category' => (string) ($c['category'] ?? ''), 'year' => (string) ($c['year'] ?? ''),
            'description' => (string) ($c['description'] ?? ''), 'image' => (string) ($c['image'] ?? ''), 'cover' => MediaLibrary::locate((string) ($c['image'] ?? '')) !== null ? (string) $c['image'] : ($first[$c['slug']] ?? ''),
            'tone' => $c['tone'] ?? 'dusk', 'status' => Catalog::isPublished($c) ? 'published' : ($c['visibility'] ?? 'draft'),
            'featured' => !empty($c['featured']), 'count' => $count[$c['slug']] ?? 0, 'live' => $live[$c['slug']] ?? 0, 'seo' => (object) ($c['seo'] ?? []),
        ], self::rawCollections()));
    }

    /** @return list<array<string,mixed>> */
    private static function rawCollections(): array
    {
        return array_values(array_filter((array) (Store::read('collections')['items'] ?? []), static fn ($c): bool => is_array($c) && Catalog::slug($c['slug'] ?? '') !== ''));
    }

    private static function collectionIndex(string $slug): ?int
    {
        $n = array_search($slug, array_column(self::rawCollections(), 'slug'), true);
        return is_int($n) ? $n : null;
    }

    /** @param list<array<string,mixed>> $items */
    private static function storeCollections(array $items): void
    {
        Store::write('collections', ['items' => array_values($items)] + Store::read('collections'));
        MediaLibrary::syncPublic();
    }

    /** Create ($slug '') or edit a collection. @param array<string,mixed> $in @return string its slug */
    public static function saveCollection(string $slug, array $in, string $rev): string
    {
        return Store::transaction(static function () use ($slug, $in, $rev): string {
            $items = self::rawCollections();
            $n     = $slug !== '' ? self::collectionIndex($slug) : count($items);
            if ($n === null) {
                throw new UserError('This collection does not exist any more.', 404);
            }
            $c = $items[$n] ?? ['slug' => '', 'title' => '', 'category' => '', 'year' => '', 'tone' => MEDIA_TONES[$n % 8], 'shape' => MEDIA_SHAPES[$n % 5], 'ratio' => $n % 2 ? '3/4' : '4/5', 'image' => '', 'description' => '', 'visibility' => 'draft'];
            if ($slug !== '' && !hash_equals(Store::rev($c), $rev)) {
                throw new UserError('This collection was changed in another window. Close this panel and open it again to see the current version.', 409);
            }
            foreach (['title' => ['Name', 100, false], 'category' => ['Subtitle', 80, false], 'year' => ['Year', 30, false], 'description' => ['Description', 1000, true]] as $k => [$label, $max, $multi]) {
                if (array_key_exists($k, $in)) {
                    $c[$k] = Text::clean($in[$k], $multi);
                    if (Text::length($c[$k]) > $max) {
                        throw new UserError("{$label}: at most {$max} characters.", 422, [$k => "At most {$max} characters"]);
                    }
                }
            }
            if ($c['title'] === '') {
                throw new UserError('Please enter a name for the collection.', 422, ['title' => 'Please fill in']);
            }
            $taken = array_diff(array_column($items, 'slug'), [$slug]);
            $want  = Text::slug((string) ($in['slug'] ?? ''), '', 60);
            if ($want === '') {
                $want = $slug !== '' ? $slug : self::unique(Text::slug($c['title'], 'collection', 60), $taken);
            } elseif (in_array($want, $taken, true)) {
                throw new UserError("The address “{$want}” is already used by another collection.", 422, ['slug' => 'Already used']);
            }
            if (isset($in['featured'])) $c['featured'] = (bool) $in['featured'];
            if (array_key_exists('image', $in)) {
                $image = (string) $in['image'];
                if ($image !== '' && MediaLibrary::locate($image) === null) {
                    throw new UserError('The cover is no longer in the library. Please choose another one.');
                }
                $c['image'] = $image;
            }
            if (isset($in['seo'])) {
                $c = self::seo($c, (array) $in['seo']);
            }
            if (isset($in['status'])) {
                $c = self::status($c, (string) $in['status']);
            }
            $c['slug'] = $want;
            if ($slug !== '' && $want !== $slug) {
                self::follow($slug, $want);
            }
            $items[$n] = $c;
            self::storeCollections($items);
            Activity::log($slug === '' ? 'Collection created' : 'Collection saved', $c['title']);
            return $want;
        });
    }

    /** Images, homepage selection and links follow a changed address. */
    private static function follow(string $old, string $new): void
    {
        $g = Store::read('gallery');
        foreach ((array) ($g['items'] ?? []) as $n => $i) {
            if (($i['collection'] ?? '') === $old) {
                $g['items'][$n]['collection'] = $new;
            }
        }
        Store::write('gallery', $g);
        foreach (['home', 'hero', 'about', 'navigation'] as $doc) {
            $data = Store::read($doc);
            array_walk_recursive($data, static function (&$v) use ($old, $new): void {
                if ($v === "/collections/{$old}") {
                    $v = "/collections/{$new}";
                }
            });
            if ($doc === 'home' && isset($data['collections']['ids'])) {
                $data['collections']['ids'] = array_map(static fn ($s) => $s === $old ? $new : $s, (array) $data['collections']['ids']);
            }
            Store::write($doc, $data);
        }
    }

    /** @param array<string,mixed> $c @return array<string,mixed> */
    private static function status(array $c, string $status): array
    {
        if (!in_array($status, ['published', 'draft', 'unpublished', 'archived'], true)) {
            throw new UserError('Unknown status.');
        }
        unset($c['published']);
        return ['visibility' => $status] + $c;
    }

    public static function setStatus(string $slug, string $status): void
    {
        Store::transaction(static function () use ($slug, $status): void {
            $n     = self::collectionIndex($slug) ?? throw new UserError('This collection does not exist any more.', 404);
            $items = self::rawCollections();
            $items[$n] = self::status($items[$n], $status);
            self::storeCollections($items);
            Activity::log('Collection ' . $status, (string) ($items[$n]['title'] ?? $slug));
        });
    }

    /** Remove a collection. Its images stay in the gallery, as drafts when the collection was not public. */
    public static function removeCollection(string $slug): int
    {
        return Store::transaction(static function () use ($slug): int {
            $n     = self::collectionIndex($slug) ?? throw new UserError('This collection does not exist any more.', 404);
            $items = self::rawCollections();
            $was   = $items[$n];
            $count = 0;
            $g     = Store::read('gallery');
            foreach ((array) ($g['items'] ?? []) as $k => $i) {
                if (($i['collection'] ?? '') === $slug) {
                    $count++;
                    $g['items'][$k]['collection'] = '';
                    if (!Catalog::isPublished($was)) {                    // hidden until now: must not become public by accident
                        if (Catalog::isPublished($i)) $g['items'][$k]['visibility'] = 'draft';
                    }
                }
            }
            Store::write('gallery', $g);
            array_splice($items, $n, 1);
            self::storeCollections($items);
            Activity::log('Collection removed', (string) ($was['title'] ?? $slug) . " ({$count} images kept)");
            return $count;
        });
    }

    /** @param list<string> $slugs */
    public static function reorderCollections(array $slugs): void
    {
        Store::transaction(static function () use ($slugs): void {
            $place = array_flip(array_values(array_filter($slugs, 'is_string')));
            $items = self::rawCollections();
            usort($items, static fn (array $a, array $b): int => ($place[$a['slug']] ?? PHP_INT_MAX) <=> ($place[$b['slug']] ?? PHP_INT_MAX));
            self::storeCollections($items);
            Activity::log('Collections rearranged');
        });
    }

    /* ----------------------------------------------------------- dashboard */

    /** Real numbers only: everything is counted from the stored content. @return array<string,mixed> */
    public static function overview(): array
    {
        $all  = self::listing();
        $real = array_filter($all, static fn (array $i): bool => $i['thumb'] !== '');
        $live = static fn (array $i): bool => $i['published'] && !$i['held'];
        return [
            'uploaded'     => count(Store::read('@library')),
            'published'    => count(array_filter($real, $live)),
            'placeholders' => count($all) - count($real),
            'drafts'       => count(array_filter($real, static fn (array $i): bool => !$live($i))),
            'collections'  => count(self::rawCollections()),
            'collections_live' => count(array_filter(self::rawCollections(), Catalog::isPublished(...))),
            'featured'     => count(array_filter($real, static fn (array $i): bool => $live($i) && $i['featured'])),
        ];
    }
}
