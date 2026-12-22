<?php
/** Admin API: POST /admin/api.php?do=<action> with JSON (or pieces of a file). Signed-in owner + CSRF token only. */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$answer = static function (int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

try {
    Preview::off();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        throw new UserError('Only POST is allowed.', 405);
    }
    if (!Auth::check()) {
        throw new UserError('You have been signed out. Please sign in again.', 401);
    }
    Auth::verifyToken($_SERVER['HTTP_X_CSRF'] ?? null);

    $in = $_POST;
    if (str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        $in = json_decode((string) file_get_contents('php://input'), true, 32);
        if (!is_array($in)) {
            throw new UserError('The request could not be read.', 400);
        }
    }
    $action = is_string($_GET['do'] ?? null) ? $_GET['do'] : '';
    if (!str_starts_with($action, 'account.')) {
        Auth::release();                       // other requests of this browser need not wait
    }
    $answer(200, ['ok' => true] + AdminApi::run($action, $in));
} catch (UserError $e) {
    $answer($e->status, ['ok' => false, 'error' => $e->getMessage(), 'fields' => (object) $e->fields]);
} catch (Throwable $e) {
    error_log('[MotionGallery] admin: ' . $e::class . ': ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
    $answer(500, ['ok' => false, 'error' => 'Something went wrong on the server. Nothing was saved. The details are in the PHP error log.', 'fields' => (object) []]);
}
