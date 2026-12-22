<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Preview mode: the signed-in owner sees saved drafts on the real pages. It needs BOTH the preview cookie and a valid
 * admin session, so for every visitor (and for the owner outside preview) this class does nothing at all.
 */
final class Preview
{
    public const COOKIE = 'mg_preview';

    private static ?bool $on = null;

    public static function active(): bool
    {
        if (self::$on !== null) {
            return self::$on;
        }
        self::$on = false;
        if (PHP_SAPI !== 'cli' && ($_COOKIE[self::COOKIE] ?? '') === '1' && isset($_COOKIE[Auth::COOKIE]) && !headers_sent()) {
            try {
                self::$on = Auth::check();
                Auth::release();
            } catch (Throwable $e) {
                error_log('[MotionGallery] preview: ' . $e->getMessage());
            }
            if (self::$on) {
                header('Cache-Control: no-store, private');
                header('X-Robots-Tag: noindex, nofollow');
            }
        }
        return self::$on;
    }

    /** The admin panel itself always works with the published files. */
    public static function off(): void
    {
        self::$on = false;
    }

    public static function toggle(bool $on): void
    {
        setcookie(self::COOKIE, $on ? '1' : '', ['expires' => $on ? 0 : 1, 'path' => base_path() . '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => str_starts_with(site_url(), 'https:')]);
    }

    /**
     * Put the saved drafts of the admin forms on top of a published content file.
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function overlay(string $doc, array $data): array
    {
        foreach (Store::read('@drafts') as $page) {
            foreach ((array) ($page['values'][$doc] ?? []) as $path => $value) {
                $data = self::set($data, explode('.', (string) $path), $value);
            }
        }
        return $data;
    }

    /** @param array<mixed> $data @param list<string> $path @return array<mixed> */
    public static function set(array $data, array $path, mixed $value): array
    {
        $key = array_shift($path);
        $data[$key] = $path === [] ? $value : self::set(is_array($data[$key] ?? null) ? $data[$key] : [], $path, $value);
        return $data;
    }
}
