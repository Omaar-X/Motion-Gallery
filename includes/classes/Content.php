<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * JSON-based content store.
 *
 *   Content::load('site')            -> whole data/site.json as array
 *   Content::get('site.name')        -> dot-notation lookup
 *   Content::get('hero.slides.0.title')
 *
 * Files are read once per request. A missing or broken file never takes the
 * site down: it is logged and an empty array is returned (in local/debug mode
 * the exception is re-thrown so the problem is obvious while developing).
 */
final class Content
{
    /** @var array<string, array<mixed>> */
    private static array $cache = [];

    /** @return array<mixed> */
    public static function load(string $name): array
    {
        if (!preg_match('/^[a-z0-9_-]+$/i', $name)) {
            throw new InvalidArgumentException('Invalid content name: ' . $name);
        }
        if (isset(self::$cache[$name])) {
            return self::$cache[$name];
        }

        $file = rtrim((string) Config::get('paths.data'), '/\\') . '/' . $name . '.json';

        try {
            if (!is_file($file)) {
                throw new RuntimeException('Content file not found: ' . $name . '.json');
            }
            $raw = file_get_contents($file);
            if ($raw === false) {
                throw new RuntimeException('Could not read: ' . $name . '.json');
            }
            // Strip a UTF-8 BOM if an editor added one.
            if (str_starts_with($raw, "\xEF\xBB\xBF")) {
                $raw = substr($raw, 3);
            }
            $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                throw new RuntimeException($name . '.json must contain a JSON object or array');
            }
        } catch (Throwable $e) {
            error_log('[MotionGallery] ' . $e->getMessage());
            if (Config::isLocal()) {
                throw $e;
            }
            $data = [];
        }

        if (Preview::active()) {
            $data = Preview::overlay($name, $data);           // signed-in owner looking at saved drafts
        }
        return self::$cache[$name] = $data;
    }

    /** Like load(), but the file may be missing: optional settings that nobody has saved yet. @return array<mixed> */
    public static function optional(string $name): array
    {
        if (is_file(rtrim((string) Config::get('paths.data'), '/\\') . '/' . $name . '.json')) {
            return self::load($name);
        }
        return Preview::active() ? Preview::overlay($name, []) : [];
    }

    /** Forget what was read (after the admin panel saved something). */
    public static function flush(): void
    {
        self::$cache = [];
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        $segments = explode('.', $path);
        $value = self::load((string) array_shift($segments));
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value ?? $default;
    }

    /** Names of every JSON file in the data folder (used by tests / admin). @return list<string> */
    public static function names(): array
    {
        $dir = rtrim((string) Config::get('paths.data'), '/\\');
        $names = [];
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            $names[] = basename($file, '.json');
        }
        sort($names);
        return $names;
    }
}
