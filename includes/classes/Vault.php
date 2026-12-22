<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * The private folder: owner account, sessions, drafts, image library, original photographs and backups.
 * It lives NEXT TO the website folder, not inside it, so the web server can never hand out anything from it:
 *
 *   /home/user/public_html            website
 *   /home/user/public_html-private    this folder
 *
 * Override with 'paths' => ['private' => '/absolute/path'] in config/local.php. When the host does not allow a folder
 * outside the website, storage/private/ is used; it is closed by .htaccess and the admin panel shows a notice.
 */
final class Vault
{
    private static ?string $root = null;

    /** Absolute path of the private folder or one of its sub-folders (created when missing). */
    public static function dir(string $sub = ''): string
    {
        self::$root ??= self::locate();
        if ($sub === '') {
            return self::$root;
        }
        if (!preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*$#', $sub)) {
            throw new InvalidArgumentException('Invalid private folder.');
        }
        $dir = self::$root . '/' . $sub;
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new UserError('The private folder is not writable: ' . $sub, 500);
        }
        return $dir;
    }

    public static function file(string $name): string
    {
        if (!preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*\.[a-z0-9]+$#', $name)) {
            throw new InvalidArgumentException('Invalid private file.');
        }
        return self::dir() . '/' . $name;
    }

    /** True when the folder had to be placed inside the public website folder. */
    public static function insideWebRoot(): bool
    {
        $dir = self::norm(self::dir());
        foreach ([MG_ROOT, (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')] as $web) {
            $web = self::norm($web);
            if ($web !== '' && str_starts_with($dir . '/', $web . '/')) {
                return true;
            }
        }
        return false;
    }

    private static function norm(string $path): string
    {
        $real = $path !== '' ? realpath($path) : false;
        return rtrim(str_replace('\\', '/', $real !== false ? $real : $path), '/');
    }

    private static function locate(): string
    {
        $configured = Config::get('paths.private');
        if (is_string($configured) && $configured !== '') {
            return self::prepare($configured) ?? throw new UserError('paths.private in config/local.php is not a writable folder.', 500);
        }

        // The command line does not know the document root, so the place that was chosen first is remembered.
        $note  = MG_ROOT . '/storage/private-folder.json';
        $saved = is_file($note) ? json_decode((string) @file_get_contents($note), true) : null;
        if (is_array($saved) && ($saved['site'] ?? '') === md5(self::norm(MG_ROOT)) && is_string($saved['folder'] ?? null) && is_dir($saved['folder']) && is_writable($saved['folder'])) {
            return self::norm($saved['folder']);
        }

        $site = self::norm(MG_ROOT);
        $doc  = self::norm((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $web  = $doc !== '' && str_starts_with($site . '/', $doc . '/') ? $doc : $site;       // site in a sub-folder: go above the web root
        $name = basename($web) . '-private' . ($web !== $site ? '-' . preg_replace('/[^A-Za-z0-9-]+/', '-', trim(substr($site, strlen($web)), '/')) : '');
        $dir  = self::prepare(dirname($web) . '/' . $name) ?? self::prepare(MG_ROOT . '/storage/private');
        if ($dir === null) {
            throw new UserError('No writable private folder. Create one outside the website and set paths.private in config/local.php.', 500);
        }
        @file_put_contents($note, json_encode(['site' => md5($site), 'folder' => $dir], JSON_UNESCAPED_SLASHES));
        return $dir;
    }

    private static function prepare(string $dir): ?string
    {
        if (!@is_dir($dir) && !@mkdir($dir, 0700, true)) {
            return null;
        }
        if (!@is_writable($dir)) {
            return null;
        }
        if (!is_file($dir . '/.htaccess')) {              // second lock, in case the folder ever ends up inside a website
            @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
        return self::norm($dir);
    }
}
