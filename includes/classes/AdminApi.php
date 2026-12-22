<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Everything the admin panel can do, by name. Called by admin/api.php, which has already checked the session and the
 * CSRF token. Each action returns the data the browser needs next.
 */
final class AdminApi
{
    /** @param array<string,mixed> $in @return array<string,mixed> */
    public static function run(string $action, array $in): array
    {
        $s    = static fn (string $k): string => is_scalar($in[$k] ?? null) ? trim((string) $in[$k]) : '';
        $list = static fn (string $k): array => array_values(array_filter((array) ($in[$k] ?? []), 'is_string'));
        $map  = static fn (string $k): array => is_array($in[$k] ?? null) ? $in[$k] : [];

        switch ($action) {
            // ------------------------------------------------ images
            case 'media.piece':
                Auth::release();
                $file = Uploads::piece($_POST, $_FILES['piece'] ?? null, MediaLibrary::MAX_BYTES);
                if ($file === null) {
                    return ['more' => true];
                }
                try {
                    $replace = $s('replace') !== '' ? $s('replace') : null;
                    $asset   = MediaLibrary::add($file, $s('name'), $replace);
                } finally {
                    @unlink($file);
                }
                $twin = MediaLibrary::twin($asset);
                $ids  = [];
                if ($replace === null && in_array($s('target'), ['draft', 'published'], true)) {
                    $ids = GalleryAdmin::add([$asset['id']], $s('collection'), $s('category'), $s('target') === 'published');
                }
                return ['asset' => self::asset($asset), 'added' => $ids, 'twin' => $twin];
            case 'media.cancel':
                Uploads::cancel($in['uid'] ?? '');
                return [];
            case 'media.manage':
                return Store::transaction(static function () use ($list, $s): array {
                    $action = $s('action');
                    if (!in_array($action, ['publish','unpublish','feature','unfeature','collection'], true)) throw new UserError('Invalid action');
                    $ids = array_unique($list('ids'));
                    $rows = GalleryAdmin::images();
                    $selected = array_filter($rows, static fn ($i) => in_array($i['media'] ?? '', $ids, true));
                    $missing = array_diff($ids, array_column($selected, 'media'));
                    foreach ($ids as $id) MediaLibrary::get($id);
                    if ($action === 'collection' && $s('value') !== '' &&
                        !in_array($s('value'), array_column(GalleryAdmin::collections(), 'slug'), true)) {
                        throw new UserError('Choose an existing collection.');
                    }
                    // Restoring a shared photograph must not also publish unrelated draft entries.
                    if ($action === 'publish') {
                        $restore = array_column(array_filter($selected, static fn ($i) =>
                            ($i['visibility'] ?? '') === 'unpublished' || Catalog::isPublished($i)), 'media');
                        $selected = array_filter($selected, static fn ($i) =>
                            !in_array($i['media'], $restore, true) || ($i['visibility'] ?? '') === 'unpublished');
                    } elseif ($action === 'unpublish') {
                        $selected = array_filter($selected, Catalog::isPublished(...));
                    }
                    $lib = Store::read('@library');
                    $standalone = [];
                    if ($action === 'publish') {
                        foreach ($ids as $id) {
                            if (!empty($lib[$id]['restoreOnly'])) $standalone[] = $id;
                        }
                        $selected = array_filter($selected, static fn ($i) => !in_array($i['media'], $standalone, true));
                        $missing = array_diff($missing, $standalone);
                    }
                    $entries = array_column($selected, 'id');
                    if ($missing && $action !== 'unpublish') {
                        $entries = array_merge($entries, GalleryAdmin::add($missing, '', '', false));
                    }
                    if ($entries) GalleryAdmin::bulk($entries, $action, $s('value'));
                    $standalone = $action === 'unpublish' ? array_diff($ids, array_column($selected,'media')) : $standalone;
                    if ($standalone) {
                        $lib = Store::read('@library');
                        foreach ($standalone as $id) {
                            $asset = $lib[$id];
                            $lib[$id]['restoreOnly'] = $action === 'unpublish' &&
                                (!empty($asset['restoreOnly']) || is_file(MG_ROOT . '/' . MediaLibrary::paths($asset)['large']));
                            $lib[$id]['hidden'] = $action === 'unpublish';
                        }
                        Store::write('@library', $lib);
                        MediaLibrary::syncPublic();
                        Activity::log($action === 'publish' ? 'Media published' : 'Media unpublished');
                    }
                    return self::library() + self::gallery();
                });
            case 'media.list':
                return self::library();
            case 'media.rename':
                MediaLibrary::rename($s('id'), $s('name'));
                return self::library();
            case 'media.delete':
                return ['count' => MediaLibrary::delete($list('ids'))] + self::library() + self::gallery();

            // ------------------------------------------------ gallery
            case 'gallery.list':
                return self::gallery();
            case 'gallery.add':
                return ['added' => GalleryAdmin::add($list('media'), $s('collection'), $s('category'), !empty($in['publish']))] + self::gallery();
            case 'gallery.save':
                return ['item' => GalleryAdmin::save($s('id'), $map('values'), $s('rev'))] + self::gallery();
            case 'gallery.bulk':
                return ['count' => GalleryAdmin::bulk($list('ids'), $s('action'), $s('value'))] + self::gallery();
            case 'gallery.order':
                GalleryAdmin::reorder($list('ids'));
                return self::gallery();
            case 'gallery.categories':
                GalleryAdmin::saveCategories($map('categories'));
                return self::gallery();

            // ------------------------------------------------ collections
            case 'collections.bulk':
                return Store::transaction(static function () use ($s, $list): array {
                    $slugs = array_unique($list('slugs'));
                    $action = $s('action');
                    if (!in_array($action, ['published','unpublished','delete'], true)
                        || array_diff($slugs, array_column(GalleryAdmin::collections(), 'slug'))) {
                        throw new UserError('Check the selected collections and try again.');
                    }
                    foreach ($slugs as $slug) {
                        if ($action === 'delete') GalleryAdmin::removeCollection($slug);
                        else GalleryAdmin::setStatus($slug, $action);
                    }
                    return self::gallery();
                });
            case 'collections.save':
                return ['slug' => GalleryAdmin::saveCollection($s('slug'), $map('values'), $s('rev'))] + self::gallery();
            case 'collections.status':
                GalleryAdmin::setStatus($s('slug'), $s('status'));
                return self::gallery();
            case 'collections.order':
                GalleryAdmin::reorderCollections($list('slugs'));
                return self::gallery();
            case 'collections.remove':
                return ['count' => GalleryAdmin::removeCollection($s('slug'))] + self::gallery();

            // ------------------------------------------------ settings pages
            case 'form.load':
                return Forms::state($s('page'));
            case 'form.save':
                return Forms::save($s('page'), $map('values'), $s('rev'), !empty($in['publish']));
            case 'form.discard':
                return Forms::discard($s('page'));
            case 'form.reset':
                return Forms::reset($s('page'));
            case 'form.sample':
                Forms::confirmSample($s('key'));
                return Forms::state($s('page'));
            case 'appearance.vars':
                return ['vars' => (object) Forms::previewVars($map('values'))];

            // ------------------------------------------------ backups
            case 'backup.list':
                return ['backups' => Backup::all()];
            case 'backup.create':
                Auth::release();
                return ['name' => Backup::create(!empty($in['full'])), 'backups' => Backup::all()];
            case 'backup.delete':
                Backup::delete($s('name'));
                return ['backups' => Backup::all()];
            case 'backup.piece':
                Auth::release();
                $file = Uploads::piece($_POST, $_FILES['piece'] ?? null, Backup::MAX_UPLOAD);
                return $file === null ? ['more' => true] : ['name' => Backup::import($file), 'backups' => Backup::all()];
            case 'backup.restore':
                Auth::release();
                return ['recovery' => Backup::restore($s('name'), $s('confirm')), 'backups' => Backup::all()];

            // ------------------------------------------------ account (passwords are never trimmed or logged)
            case 'account.password':
                Auth::changePassword((string) ($in['current'] ?? ''), (string) ($in['new'] ?? ''));
                return ['csrf' => Auth::token(), 'account' => Auth::info()];
            case 'account.username':
                Auth::changeUsername((string) ($in['current'] ?? ''), $s('username'));
                return ['account' => Auth::info()];
            case 'account.others':
                Auth::signOutOthers();
                return ['csrf' => Auth::token()];
            case 'dashboard.refresh':
                return self::library() + self::gallery();
            case 'dashboard.stats':
                return ['storage' => MediaLibrary::storage(), 'activity' => Activity::recent(8)];
            case 'activity.list':
                return ['activity' => Activity::recent(200)];
        }
        throw new UserError('Unknown action.', 404);
    }

    /** Data a panel page starts with. @return array<string,mixed> */
    public static function page(string $page): array
    {
        if (isset(Forms::PAGES[$page])) {
            return ['form' => Forms::state($page)] + self::library() + self::gallery();
        }
        return match ($page) {
            'dashboard'   => ['overview' => GalleryAdmin::overview(), 'storage' => MediaLibrary::storage(), 'recent' => array_slice(self::library()['library'], 0, 8), 'activity' => Activity::recent(8),
                'drafts' => array_map(static fn (string $k): array => ['page' => $k, 'title' => Forms::PAGES[$k] ?? $k], array_keys(Store::read('@drafts'))), 'account' => Auth::info()] + self::gallery(),
            'media', 'gallery', 'collections' => self::library() + self::gallery(),
            'backup'      => ['backups' => Backup::all(), 'zip' => Backup::available(), 'storage' => MediaLibrary::storage()],
            'account'     => ['account' => Auth::info(), 'min' => Auth::MIN_PASSWORD, 'activity' => Activity::recent(30)],
            default       => [],
        };
    }

    /** @param array<string,mixed> $a @return array<string,mixed> */
    private static function asset(array $a): array
    {
        $p = MediaLibrary::paths($a);
        return ['id' => $a['id'], 'hidden' => !empty($a['hidden']), 'live' => is_file(MG_ROOT . '/' . $p['large']), 'name' => $a['name'], 'path' => $p['large'], 'thumb' => $p['thumb'] ?? $p['medium'] ?? $p['large'], 'versions' => array_keys($p), 'w' => $a['w'], 'h' => $a['h'], 'bytes' => $a['bytes'],
            'type' => strtoupper(str_replace(['image/', 'jpeg'], ['', 'jpg'], (string) $a['mime'])), 'uploaded' => $a['uploaded'], 'replaced' => $a['replaced'] ?? null];
    }

    /** @return array<string,mixed> */
    private static function library(): array
    {
        $usage = MediaLibrary::usage();
        return ['library' => array_map(static fn (array $a): array => self::asset($a) + ['usage' => $usage[$a['id']] ?? []], MediaLibrary::all())];
    }

    /** @return array<string,mixed> */
    private static function gallery(): array
    {
        return ['images' => GalleryAdmin::listing(), 'collections' => GalleryAdmin::collections(), 'categories' => GalleryAdmin::categories()];
    }

    /** Facts about this server for Website Settings. @return array<string,mixed> */
    public static function server(): array
    {
        return ['php' => PHP_VERSION, 'images' => ImageTool::abilities(), 'zip' => Backup::available(), 'memory' => (string) ini_get('memory_limit'), 'upload' => (string) ini_get('upload_max_filesize'), 'time' => (int) ini_get('max_execution_time'),
            'private' => Vault::dir(), 'inside' => Vault::insideWebRoot(), 'local' => Config::isLocal(), 'https' => str_starts_with(site_url(), 'https:'), 'free' => (int) (@disk_free_space(Vault::dir()) ?: 0)];
    }
}
