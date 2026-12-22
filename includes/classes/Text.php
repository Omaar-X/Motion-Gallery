<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/** UTF-8 text helpers that do not need the mbstring extension. */
final class Text
{
    public static function length(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    public static function cut(string $s, int $max): string
    {
        return self::length($s) <= $max ? $s : (string) preg_replace('/^(.{' . max(1, $max - 1) . '}).*$/us', '$1…', $s);
    }

    /** Valid UTF-8, no control characters, normal line breaks, no space at the ends. */
    public static function clean(mixed $value, bool $multiline = false): string
    {
        $s = is_scalar($value) ? (string) $value : '';
        if (preg_match('//u', $s) !== 1) {
            return '';
        }
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        $s = (string) preg_replace($multiline ? '/[^\P{C}\n\x{200c}\x{200d}]/u' : '/[^\P{C}\x{200c}\x{200d}]+/u', $multiline ? '' : ' ', $s);     // ZWJ / ZWNJ are needed by Bangla
        return trim($s);
    }

    /** "Silt & Sky" => "silt-sky". Text without Latin letters gives the fallback. */
    public static function slug(string $s, string $fallback = 'item', int $max = 48): string
    {
        $latin = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) : $s;
        $slug  = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) ($latin !== false ? $latin : $s))), '-');
        $slug  = trim(substr($slug, 0, $max), '-');
        return $slug !== '' ? $slug : $fallback;
    }

    public static function bytes(int|float $n): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($n < 1024 || $unit === 'GB') {
                return ($unit === 'B' ? (string) (int) $n : rtrim(rtrim(number_format($n, 1), '0'), '.')) . ' ' . $unit;
            }
            $n /= 1024;
        }
        return '';
    }
}
