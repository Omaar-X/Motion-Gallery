<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Look, motion and logo settings. The defaults ARE the design of the site: as long as nothing is saved in the admin panel
 * the files data/appearance.json, data/motion.json and data/branding.json do not exist and no page changes at all.
 */
final class Settings
{
    public const DEFAULTS = [
        'appearance' => [
            'primary' => '#7a6449', 'accent' => '#7a6449', 'background' => '#f8f6f1', 'text' => '#242321',
            'font_hero' => 'cormorant', 'font_heading' => 'cormorant', 'font_body' => 'dmsans',
            'logo_scale' => 100, 'gallery_gap' => 'default', 'columns_desktop' => 'default', 'columns_mobile' => 'default',
        ],
        'motion' => [
            'intro' => false, 'intro_seconds' => 1.5, 'hero_autoplay' => true, 'transitions' => false, 'reveals' => true, 'cursor' => false,
            'parallax' => false, 'marquee_speed' => 1.0, 'gallery_seconds' => 0.85, 'slideshow_seconds' => 5,
        ],
        'branding' => [
            'logo' => '', 'logo_mobile' => '', 'logo_footer' => '', 'logo_intro' => '', 'favicon' => '', 'touch' => '',
            'width_desktop' => 180, 'width_mobile' => 130,
        ],
    ];

    /** Fonts that are installed in assets/fonts. key => [name shown in the admin panel, CSS stack] */
    public const FONTS = [
        'cormorant' => ['Cormorant Garamond', '"Cormorant Garamond", "Cormorant Garamond Fallback", "Garamond", "Georgia", serif'],
        'dmsans'   => ['DM Sans', '"DM Sans", "DM Sans Fallback", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif'],
        'playfair' => ['Playfair Display', '"Playfair Display", "Playfair Display Fallback", "Georgia", "Times New Roman", serif'],
        'inter'    => ['Inter', '"Inter", "Inter Fallback", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif'],
    ];

    private const GAPS = ['tight' => ['clamp(.4rem, .8vw, .8rem)', 'clamp(.7rem, 1.4vw, 1.2rem)'], 'wide' => ['clamp(1.6rem, 3.6vw, 3.6rem)', 'clamp(2.4rem, 5vw, 4.6rem)']];
    private const INKS  = ['950' => '#fcfbf8', '900' => '#f8f6f1', '850' => '#f3efe8', '800' => '#e9e4da', '700' => '#d8d0c2', '600' => '#bdb3a3'];   // = tokens.css (paper)
    private const BONES = ['50' => '#171614', '100' => '#242321', '300' => '#4c4944', '500' => '#6b665e', '700' => '#9b958b'];   // = tokens.css (ink)

    /** @return array<string,mixed> */
    public static function group(string $group): array
    {
        return array_merge(self::DEFAULTS[$group], array_intersect_key(Content::optional($group), self::DEFAULTS[$group]));
    }

    /**
     * CSS custom properties that differ from the design tokens. Every value is built here from validated input,
     * so nothing typed into a form can reach the style sheet as text.
     *
     * @param array<string,mixed>|null $a appearance values (default: the saved ones)
     * @return array<string,string>
     */
    public static function cssVars(?array $a = null): array
    {
        $a = array_merge(self::DEFAULTS['appearance'], $a ?? self::group('appearance'));
        $d = self::DEFAULTS['appearance'];
        $hex = static fn (string $k): string => preg_match('/^#[0-9a-f]{6}$/i', (string) $a[$k]) ? strtolower((string) $a[$k]) : $d[$k];
        $css = [];

        [$accent, $primary, $bg, $text] = [$hex('accent'), $hex('primary'), $hex('background'), $hex('text')];
        if ($accent !== $d['accent']) {
            $css['--amber']      = $accent;
            $css['--amber-soft'] = self::shift('#8d7556', $d['accent'], $accent);
            $css['--accent-rgb'] = implode(', ', self::rgb($accent));
        }
        if ($primary !== $accent) {
            $css['--btn-bg'] = $primary;
        }
        if (self::contrast($primary, self::INKS['950']) < 4.5) {
            $css['--btn-fg'] = self::BONES['50'];
        }
        if ($bg !== $d['background']) {
            foreach (self::INKS as $n => $c) {
                $css["--ink-{$n}"] = self::shift($c, $d['background'], $bg);
            }
            $css['--bg-rgb']    = implode(', ', self::rgb($bg));
            $css['--shade-rgb'] = implode(', ', self::rgb($css['--ink-950']));
        }
        if ($text !== $d['text']) {
            foreach (self::BONES as $n => $c) {
                $css["--bone-{$n}"] = self::shift($c, $d['text'], $text);
            }
            $css['--fg-rgb'] = implode(', ', self::rgb($text));
        }
        foreach (['font_hero' => '--font-hero', 'font_heading' => '--font-heading', 'font_body' => '--font-body'] as $k => $var) {
            if ($a[$k] !== $d[$k] && isset(self::FONTS[$a[$k]])) {
                $css[$var] = self::FONTS[$a[$k]][1];
            }
        }
        $scale = min(160, max(70, (int) $a['logo_scale']));
        if ($scale !== 100) {
            $css['--logo-scale'] = (string) ($scale / 100);
        }
        if (isset(self::GAPS[$a['gallery_gap']])) {
            [$css['--gallery-gap'], $css['--gallery-row-gap']] = self::GAPS[$a['gallery_gap']];
        }
        if (is_numeric($a['columns_desktop'])) {
            $css['--gallery-cols'] = (string) min(6, max(2, (int) $a['columns_desktop']));
        }
        if (is_numeric($a['columns_mobile'])) {
            $css['--gallery-cols-mobile'] = (string) min(3, max(1, (int) $a['columns_mobile']));
        }
        return $css;
    }

    /** The <style> content for the page head ('' while everything is at its default). */
    public static function css(): string
    {
        $css = self::cssVars();
        $b   = self::group('branding');
        if ($b['logo'] !== '' || $b['logo_mobile'] !== '') {
            $css['--logo-w']        = min(420, max(60, (int) $b['width_desktop'])) . 'px';
            $css['--logo-w-mobile'] = min(240, max(40, (int) $b['width_mobile'])) . 'px';
        }
        return $css === [] ? '' : ':root{' . implode('', array_map(static fn (string $k, string $v): string => "{$k}:{$v};", array_keys($css), $css)) . '}';
    }

    /** Motion settings for the scripts: only what differs from the default. @return array<string,mixed> */
    public static function motionChanges(): array
    {
        return array_filter(self::group('motion'), static fn (mixed $v, string $k): bool => $v != self::DEFAULTS['motion'][$k], ARRAY_FILTER_USE_BOTH);
    }

    /** CSS "sizes" of a gallery picture, in step with the chosen number of columns. @return array{grid:string,editorial:string} */
    public static function gallerySizes(): array
    {
        $a = self::group('appearance');
        $d = is_numeric($a['columns_desktop']) ? (int) $a['columns_desktop'] : 0;
        $m = is_numeric($a['columns_mobile']) ? (int) $a['columns_mobile'] : 0;
        if ($d === 0 && $m === 0) {
            return GALLERY_SIZES;
        }
        $wide  = $d > 0 ? '(min-width: 1000px) ' . (int) round(94 / $d) . 'vw' : '(min-width: 1700px) 380px, (min-width: 1000px) 32vw';
        $small = $m > 0 ? (int) round(92 / $m) . 'vw' : '(min-width: 520px) 47vw, 92vw';
        return ['grid' => $wide . ', ' . $small, 'editorial' => GALLERY_SIZES['editorial']];
    }

    /** WCAG contrast of two colours (1–21). */
    public static function contrast(string $a, string $b): float
    {
        $l = static function (string $hex): float {
            $c = array_map(static fn (int $v): float => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, self::rgb($hex));
            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        [$x, $y] = [$l($a), $l($b)];
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /** @return array{0:int,1:int,2:int} */
    public static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    /** Move a shade by the same step its base colour was moved. */
    private static function shift(string $shade, string $from, string $to): string
    {
        [$s, $f, $t] = [self::rgb($shade), self::rgb($from), self::rgb($to)];
        return sprintf('#%02x%02x%02x', ...array_map(static fn (int $i): int => max(0, min(255, $s[$i] + $t[$i] - $f[$i])), [0, 1, 2]));
    }
}
