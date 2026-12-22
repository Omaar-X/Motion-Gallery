<?php
/**
 * Owner panel.  /admin  and  /admin/<page>
 *   no account yet   -> first setup (needs the one-time key from the server)
 *   not signed in    -> login (works without JavaScript)
 *   signed in        -> the panel; the browser draws the page from the data below and talks to admin/api.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header('Referrer-Policy: same-origin');
Preview::off();

/** Menu: section => [page => [title, icon]] */
const ADMIN_MENU = [
    ''              => ['dashboard' => ['Dashboard', 'grid']],
    'Content'       => ['media' => ['Media Library', 'images'], 'gallery' => ['Gallery Manager', 'frame'], 'collections' => ['Collections', 'layers'], 'homepage' => ['Homepage', 'home'], 'about' => ['About Page', 'text'], 'contact' => ['Contact Page', 'mail']],
    'Customization' => ['appearance' => ['Appearance', 'palette'], 'branding' => ['Logo & Branding', 'badge'], 'motion' => ['Animation Settings', 'motion'], 'navigation' => ['Navigation', 'menu'], 'footer' => ['Footer Settings', 'footer']],
    'System'        => ['seo' => ['SEO Settings', 'search'], 'backup' => ['Backup & Restore', 'archive'], 'account' => ['Admin Account', 'user'], 'website' => ['Website Settings', 'settings']],
];

$show = static function (string $view, array $vars = []): never {
    extract($vars, EXTR_SKIP);
    require MG_ROOT . '/includes/admin/' . $view . '.php';
    exit;
};

$titles = ['gallery-page' => 'Gallery page texts', 'collections-page' => 'Collections page texts'];
foreach (ADMIN_MENU as $group) {
    foreach ($group as $key => [$title]) {
        $titles[$key] = $title;
    }
}
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'dashboard';
$post = static fn (string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$here = static fn (string $p): string => url('admin/' . ($p === 'dashboard' ? '' : $p));

try {
    $signedIn = Auth::check();
    $error    = null;
    $fields   = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        try {
            Auth::verifyToken($_POST['csrf'] ?? null);
            $do = $post('do');
            if ($do === 'logout') {
                Auth::logout();
                header('Location: ' . url('admin/') . '?bye=1', true, 303);
                exit;
            }
            if ($do === 'setup') {
                if (!hash_equals($post('password'), $post('repeat'))) {
                    throw new UserError('The two passwords are not the same.', 422, ['repeat' => 'Not the same']);
                }
                Auth::setup($post('key'), trim($post('username')), $post('password'));
            } elseif ($do === 'login') {
                Auth::login(trim($post('username')), $post('password'));
            }
            header('Location: ' . $here(isset($titles[$page]) ? $page : 'dashboard'), true, 303);
            exit;
        } catch (UserError $e) {
            http_response_code($e->status);
            $error  = $e->getMessage();
            $fields = $e->fields;
        }
    }

    if (!Auth::exists()) {
        Auth::prepareSetup();
        $show('gate', ['mode' => 'setup', 'error' => $error, 'fields' => $fields, 'username' => $post('username')]);
    }
    if (!$signedIn) {
        $show('gate', ['mode' => 'login', 'error' => $error, 'fields' => $fields, 'username' => $post('username')]);
    }
    if (!isset($titles[$page])) {
        http_response_code(404);
    }
    $token = Auth::token();
    Auth::release();
    $show('shell', ['page' => $page, 'title' => $titles[$page] ?? 'Page not found', 'token' => $token, 'data' => isset($titles[$page]) ? AdminApi::page($page) + ($page === 'website' || $page === 'media' ? ['server' => AdminApi::server()] : []) : []]);
} catch (Throwable $e) {
    error_log('[MotionGallery] admin: ' . $e::class . ': ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    $show('gate', ['mode' => 'broken', 'error' => $e instanceof UserError ? $e->getMessage() : 'The admin panel could not start. The details are in the PHP error log.', 'fields' => [], 'username' => '']);
}
