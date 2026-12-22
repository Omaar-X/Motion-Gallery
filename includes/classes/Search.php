<?php
/**
 * Public website search.
 *
 * Only what a visitor may already see is searched: published pictures in published collections (Catalog), published
 * collections, the categories in use and the pages of the main menu. Drafts are never part of it. No database: the
 * published content of a portfolio is small enough to be scanned on every request.
 *
 * Matching: every word of the query must appear somewhere (title, description, place, artist, year, category,
 * collection, alt text). Lower / upper case and Latin accents are ignored, so "cafe" finds "Café". Other scripts
 * (Bangla …) are compared as written. Words that start with a query word, and matches in the title, rank higher.
 */
declare(strict_types=1);

final class Search
{
    public const MAX_QUERY = 80;
    public const MAX_TERMS = 6;

    private const ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c', 'è' => 'e', 'é' => 'e',
        'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o',
        'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'ß' => 'ss',
        'À' => 'a', 'Á' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a', 'Å' => 'a', 'Æ' => 'ae', 'Ç' => 'c', 'È' => 'e', 'É' => 'e',
        'Ê' => 'e', 'Ë' => 'e', 'Ì' => 'i', 'Í' => 'i', 'Î' => 'i', 'Ï' => 'i', 'Ñ' => 'n', 'Ò' => 'o', 'Ó' => 'o', 'Ô' => 'o',
        'Õ' => 'o', 'Ö' => 'o', 'Ø' => 'o', 'Ù' => 'u', 'Ú' => 'u', 'Û' => 'u', 'Ü' => 'u', 'Ý' => 'y', 'œ' => 'oe', 'Œ' => 'oe',
        'š' => 's', 'Š' => 's', 'ž' => 'z', 'Ž' => 'z', 'ł' => 'l', 'Ł' => 'l', 'ğ' => 'g', 'ş' => 's', 'ı' => 'i', 'İ' => 'i',
    ];

    /** The query as typed, made safe: one line, single spaces, at most 80 characters ('' for anything unusable). */
    public static function clean(mixed $q): string
    {
        if (!is_string($q) || !preg_match('//u', $q)) {
            return '';
        }
        $q = (string) preg_replace('/[\p{C}\s]+/u', ' ', $q);
        return Text::cut(trim($q), self::MAX_QUERY);
    }

    /**
     * Text in the form that is compared: lower case, Latin accents removed, punctuation turned into spaces,
     * surrounded by single spaces (so " word" marks the start of a word). assets/js/modules/search.js does the same.
     */
    public static function fold(string $s): string
    {
        $s = strtolower(strtr($s, self::ACCENTS));                  // strtolower only touches A-Z: safe for UTF-8
        $s = (string) preg_replace('/[\p{P}\p{S}\p{Z}\s]+/u', ' ', $s);
        return ' ' . trim($s) . ' ';
    }

    /** @return list<string> the words of a query, at most 6, without repeats */
    public static function terms(string $q): array
    {
        $words = preg_split('/ +/', trim(self::fold($q))) ?: [];
        return array_slice(array_values(array_unique(array_filter($words, static fn (string $w): bool => $w !== ''))), 0, self::MAX_TERMS);
    }

    /** Everything a picture can be found by, folded. Printed on gallery items for the instant gallery search. */
    public static function haystack(array $image): string
    {
        return self::fold(implode(' ', array_map(static fn (string $k): string => (string) ($image[$k] ?? ''),
            ['title', 'description', 'location', 'artist', 'year', 'category_label', 'collection_title', 'alt'])));
    }

    /** @param list<string> $terms */
    public static function matches(string $haystack, array $terms): bool
    {
        foreach ($terms as $t) {
            if (!str_contains($haystack, $t)) {
                return false;
            }
        }
        return true;
    }

    /**
     * 0 when not every word is found; otherwise higher for title matches and for words that start with the query word.
     *
     * @param list<string> $terms
     */
    public static function score(string $title, string $haystack, array $terms): int
    {
        if ($terms === [] || !self::matches($haystack, $terms)) {
            return 0;
        }
        $title = self::fold($title);
        $score = 1;
        foreach ($terms as $t) {
            $score += str_contains($title, ' ' . $t) ? 8 : (str_contains($title, $t) ? 5 : (str_contains($haystack, ' ' . $t) ? 2 : 1));
        }
        if (trim($title) === implode(' ', $terms)) {
            $score += 10;                                            // exact title
        }
        return $score;
    }

    /**
     * Full results for the search page.
     *
     * @return array{collections: list<array<string,mixed>>, categories: list<array<string,mixed>>, images: list<array<string,mixed>>, pages: list<array<string,string>>, total: int}
     */
    public static function run(string $q): array
    {
        $terms = self::terms($q);
        $out   = ['collections' => [], 'categories' => [], 'images' => [], 'pages' => [], 'total' => 0];
        if ($terms === []) {
            return $out;
        }
        $rank = static function (array $rows, callable $title, callable $hay) use ($terms): array {
            $hits = [];
            foreach ($rows as $n => $row) {
                $s = self::score($title($row), $hay($row), $terms);
                if ($s > 0) {
                    $hits[] = [$s, $n, $row];
                }
            }
            usort($hits, static fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
            return array_map(static fn (array $h): array => $h[2], $hits);
        };

        $out['collections'] = $rank(Catalog::collections(), static fn (array $c): string => (string) ($c['title'] ?? ''), [self::class, 'collectionHaystack']);
        $out['categories']  = $rank(Catalog::categories(), static fn (array $c): string => (string) $c['label'], static fn (array $c): string => self::fold($c['label'] . ' ' . $c['slug']));
        $out['images']      = $rank(Catalog::images(), static fn (array $i): string => (string) $i['title'], [self::class, 'haystack']);
        $out['pages']       = $rank(self::pages(), static fn (array $p): string => $p['title'], static fn (array $p): string => self::fold($p['title'] . ' ' . $p['text'] . ' ' . $p['key']));
        $out['total'] = count($out['collections']) + count($out['categories']) + count($out['images']) + count($out['pages']);
        return $out;
    }

    public static function collectionHaystack(array $c): string
    {
        return self::fold(implode(' ', array_map(static fn (string $k): string => is_scalar($c[$k] ?? null) ? (string) $c[$k] : '',
            ['title', 'category', 'description', 'year', 'subtitle', 'location'])));
    }

    /** The pages of the main menu, with the text they can be found by. @return list<array{key:string,title:string,text:string,url:string}> */
    public static function pages(): array
    {
        $about = [
            'home'        => plain(Content::get('site.description', '')),
            'gallery'     => trim(plain(Content::get('gallery.page.intro', '')) . ' photographs pictures images'),
            'collections' => trim(plain(Content::get('collections.page.intro', '')) . ' series'),
            'about'       => trim(plain(Content::get('about.seo.description', '')) . ' studio story biography'),
            'contact'     => trim(plain(Content::get('contact.seo.description', '')) . ' email enquiry message'),
        ];
        $pages = [];
        foreach (real_items(Content::get('navigation.primary', [])) as $item) {
            $href = safe_href($item['href'] ?? '');
            $key  = (string) ($item['key'] ?? '');
            if ($href === '' || str_starts_with($href, '#')) {
                continue;
            }
            $pages[] = ['key' => $key, 'title' => (string) ($item['label'] ?? ''), 'text' => plain($about[$key] ?? ''), 'url' => $href];
        }
        return $pages;
    }

    /** Smallest real file of a picture for the result lists ('' when it has none yet). */
    public static function thumb(array $image): string
    {
        $files = Catalog::sources($image);
        return $files === [] ? '' : image_url($files[0]['path']);
    }

    public static function coverThumb(array $collection): string
    {
        $cover = Catalog::cover($collection);
        if ($cover['image'] === '') {
            return '';
        }
        $versions = image_versions($cover['image']);
        return image_url($versions !== [] ? $versions[0]['path'] : (string) $cover['image']);
    }

    /** @return array{o:string,p:string} */
    private static function plate(array $item): array
    {
        return ['o' => pick($item['tone'] ?? null, MEDIA_TONES, 'dusk'), 'p' => pick($item['shape'] ?? null, MEDIA_SHAPES, 'horizon')];
    }

    /**
     * Compact index for the instant search in the header (the whole published content, one request).
     * k: kind, t: title, s: second line, u: address, i: small picture, h: folded search text,
     * o + p: colour and shape of the CSS placeholder when there is no picture yet.
     *
     * @return list<array<string,string>>
     */
    public static function index(): array
    {
        $rows = [];
        foreach (Catalog::collections() as $c) {
            $rows[] = ['k' => 'collection', 't' => (string) ($c['title'] ?? ''), 's' => trim(Catalog::countLabel((int) ($c['count'] ?? 0)) . ' · ' . ($c['category'] ?? ''), ' ·'),
                'u' => url('collections/' . rawurlencode((string) $c['slug'])), 'i' => self::coverThumb($c), 'h' => self::collectionHaystack($c)] + self::plate($c);
        }
        foreach (Catalog::categories() as $c) {
            $rows[] = ['k' => 'category', 't' => (string) $c['label'], 's' => Catalog::countLabel((int) $c['count']),
                'u' => url('gallery') . '?category=' . rawurlencode((string) $c['slug']), 'i' => '', 'h' => self::fold($c['label'] . ' ' . $c['slug'])];
        }
        foreach (Catalog::images() as $n => $img) {
            $rows[] = ['k' => 'image', 't' => $img['title'] !== '' ? $img['title'] : 'Photograph ' . pad($n + 1),
                's' => implode(' · ', array_filter([$img['collection_title'], $img['category_label'], $img['location'], $img['year']], static fn ($v): bool => $v !== '')),
                'u' => url('image/' . $img['id']), 'i' => self::thumb($img), 'h' => self::haystack($img)] + self::plate($img);
        }
        foreach (self::pages() as $p) {
            $rows[] = ['k' => 'page', 't' => $p['title'], 's' => Text::cut($p['text'], 90), 'u' => $p['url'], 'i' => '', 'h' => self::fold($p['title'] . ' ' . $p['text'] . ' ' . $p['key'])];
        }
        return $rows;
    }
}
