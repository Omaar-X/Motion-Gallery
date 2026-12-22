<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Read-only access to config/app.php using dot notation:
 *   Config::get('assets.gsap_source')
 */
final class Config
{
    private static ?array $data = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$data === null) {
            $loaded = require MG_ROOT . '/config/app.php';
            self::$data = is_array($loaded) ? $loaded : [];
        }
        return self::$data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value ?? $default;
    }

    /** True for localhost, 127.0.0.1, *.test, *.local and PHP's built-in server. */
    public static function isLocal(): bool
    {
        $env = (string) self::get('env', 'auto');
        if ($env === 'local') {
            return true;
        }
        if ($env === 'production') {
            return false;
        }
        if (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli') {
            return true;
        }
        $host = strtolower((string) ($_SERVER['SERVER_NAME'] ?? ''));
        return $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');
    }
}
