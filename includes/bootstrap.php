<?php
/**
 * MOTION GALLERY — bootstrap. Every public page starts with:
 *     require __DIR__ . '/includes/bootstrap.php';
 */
declare(strict_types=1);

if (defined('MG_BOOTED')) {
    return;
}

define('MG_BOOTED', true);
define('MG_ROOT', dirname(__DIR__));
define('MG_VERSION', '0.4.0');

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Motion Gallery requires PHP 8.1 or newer.');
}

spl_autoload_register(static function (string $class): void {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $class)) {
        return;
    }
    $file = MG_ROOT . '/includes/classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

date_default_timezone_set((string) Config::get('timezone', 'UTC'));

if (Config::isLocal()) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

Security::sendHeaders();

require MG_ROOT . '/includes/helpers.php';
