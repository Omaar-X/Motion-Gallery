<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * The settings pages of the admin panel. A page is described once (schema()); the browser draws the form from that
 * description and the server checks every value against the same description before anything is stored.
 *
 * Field key: "document:path.in.document", e.g. "hero:primary_cta.label" is data/hero.json › primary_cta › label.
 * Only the types below exist. No type accepts HTML, scripts or PHP: text is stored as text and escaped by the templates.
 */
final class Forms
{
    /** Pages that can be edited: key => title. */
    public const PAGES = [
        'homepage' => 'Homepage', 'about' => 'About Page', 'contact' => 'Contact Page', 'appearance' => 'Appearance', 'branding' => 'Logo & Branding',
        'motion' => 'Animation Settings', 'navigation' => 'Navigation', 'footer' => 'Footer Settings', 'seo' => 'SEO Settings', 'website' => 'Website Settings',
        'gallery-page' => 'Gallery page texts', 'collections-page' => 'Collections page texts',
    ];

    /** Address to open for "Preview". */
    private const VIEW = ['about' => '/about', 'contact' => '/contact', 'gallery-page' => '/gallery', 'collections-page' => '/collections'];

    private static function f(string $key, string $type, string $label, array $o = []): array
    {
        return ['key' => $key, 'type' => $type, 'label' => $label] + $o;
    }

    /** @return list<array{title:string,help?:string,fields:list<array<string,mixed>>}> */
    public static function schema(string $page): array
    {
        $f     = self::f(...);
        $mark  = 'Put *stars* around words to show them in the accent colour.';
        $cta   = static fn (string $base, string $name): array => [
            self::f("{$base}.label", 'text', "{$name}: text", ['max' => 40, 'half' => true]),
            self::f("{$base}.href", 'link', "{$name}: opens", ['half' => true]),
        ];
        $keep  = ['tone' => MEDIA_TONES, 'shape' => MEDIA_SHAPES];
        $quote = [$f('text', 'area', 'Quote', ['max' => 400, 'required' => true]), $f('author', 'text', 'Name', ['max' => 80, 'half' => true]), $f('role', 'text', 'Role / organisation', ['max' => 100, 'half' => true]),
            $f('demo', 'toggle', 'Sample text: hide on the live website', ['default' => false, 'sample' => true])];
        $seo   = static fn (string $base, string $title): array => ['title' => $title, 'closed' => true, 'fields' => [
            self::f("{$base}.meta_title", 'text', 'Meta title', ['max' => 70, 'help' => 'Empty: page name and website name.']),
            self::f("{$base}.description", 'area', 'Meta description', ['max' => 200, 'help' => 'One or two sentences for search results.']),
            self::f("{$base}.og_title", 'text', 'Title when shared', ['max' => 90, 'help' => 'Facebook, WhatsApp … Empty: same as the meta title.']),
            self::f("{$base}.og_description", 'area', 'Text when shared', ['max' => 200]),
            self::f("{$base}.image", 'image', 'Picture when shared', ['make' => 'social', 'help' => 'Shown as 1200 × 630. Empty: the default social picture.']),
        ]];

        return match ($page) {
            'homepage' => [
                ['title' => 'Hero slider', 'help' => 'The opening of the website: the title on the left, these pictures on the right. Click a picture to choose what must stay visible.', 'fields' => [
                    $f('hero:slides', 'list', 'Slides', ['item' => 'Slide', 'name' => 'title', 'max' => 40, 'keep' => $keep, 'thumb' => 'image', 'fields' => [
                        $f('image', 'image', 'Desktop banner', ['help' => 'Landscape, at least 2400 px wide is best.', 'focus' => 'focus', 'half' => true]),
                        $f('image_mobile', 'image', 'Mobile banner (optional)', ['help' => 'Portrait picture for phones.', 'half' => true]),
                        $f('title', 'text', 'Headline', ['max' => 80]),
                        $f('place', 'text', 'Subtitle', ['max' => 60, 'half' => true]),
                        $f('year', 'text', 'Year / second part', ['max' => 30, 'half' => true]),
                        $f('button', 'text', 'Button text', ['max' => 30, 'half' => true, 'default' => '', 'placeholder' => 'View series']),
                        $f('href', 'link', 'Button opens', ['half' => true]),
                        $f('alt', 'text', 'Alternative text of the picture', ['max' => 200]),
                        $f('featured', 'toggle', 'Featured slide', ['default' => false]),
                        $f('visible', 'toggle', 'Slide is shown', ['default' => true]),
                    ]]),
                    $f('motion:hero_autoplay', 'toggle', 'Change slides automatically', ['default' => true, 'half' => true]),
                    $f('hero:autoplay_ms', 'number', 'Seconds per slide', ['min' => 3, 'max' => 20, 'step' => 0.5, 'factor' => 1000, 'default' => 6500, 'half' => true]),
                ]],
                ['title' => 'Hero texts', 'closed' => true, 'fields' => array_merge([
                    $f('hero:eyebrow', 'text', 'Small line above the title', ['max' => 80]),
                    $f('hero:title_lines', 'lines', 'Large title', ['max' => 40, 'rows' => 3, 'required' => true, 'help' => "One line per row, up to 3. {$mark}"]),
                    $f('hero:lede', 'area', 'Introduction', ['max' => 240]),
                ], $cta('hero:primary_cta', 'First button'), $cta('hero:secondary_cta', 'Second button'))],
                ['title' => 'Sections: order and visibility', 'help' => 'The hero always comes first.', 'fields' => [
                    $f('home:sections', 'order', 'Homepage sections', ['options' => ['explore' => 'The collection (two pictures)', 'works' => 'Selected works', 'exhibition' => 'Featured exhibition (dark band)', 'artists' => 'Featured artists (hidden until one is published)', 'exhibitions' => 'Exhibitions (hidden until one is published)', 'marquee' => 'Moving text (marquee)', 'statement' => 'Manifesto', 'collections' => 'Featured collections', 'featured' => 'Featured images', 'frames' => 'Frames',
                        'feature' => 'Now showing', 'approach' => 'Approach', 'about' => 'Studio and statistics', 'quotes' => 'Quotes', 'cta' => 'Closing invitation'], 'defaults' => HOME_SECTIONS]),
                ]],
                ['title' => 'The collection (two pictures)', 'closed' => true, 'help' => 'Two pictures side by side, the first one wider, each with a title and one line beneath it. The whole picture is the link.', 'fields' => [
                    $f('home:explore.heading', 'text', 'Section title', ['max' => 80, 'placeholder' => 'The collection']),
                    $f('home:explore.cards', 'list', 'Cards', ['item' => 'Card', 'name' => 'title', 'max' => 4, 'thumb' => 'image', 'fields' => [
                        $f('image', 'image', 'Picture', ['half' => true, 'focus' => 'focus']),
                        $f('title', 'text', 'Title', ['max' => 40, 'required' => true, 'half' => true]),
                        $f('text', 'text', 'Line under the title', ['max' => 100]),
                        $f('href', 'link', 'The picture opens'),
                        $f('alt', 'text', 'Alternative text of the picture', ['max' => 200]),
                    ]]),
                ]],
                ['title' => 'Selected works', 'closed' => true, 'help' => 'Six pictures from the gallery: a tall one beside a wide one, a panorama, then three of one height. Choose them in that order (the third works best as a panorama). Each opens full screen with its title and description.', 'fields' => [
                    $f('home:works.heading', 'text', 'Section title', ['max' => 80, 'placeholder' => 'Selected works']),
                    $f('home:works.intro', 'text', 'Short line beside the title', ['max' => 160]),
                    $f('home:works.ids', 'picks', 'Images', ['from' => 'gallery', 'max' => 6, 'help' => 'Best with six.']),
                    $f('home:works.labels', 'lines', 'Captions under the pictures', ['max' => 60, 'rows' => 6, 'help' => 'One per row, in the same order as the images. An empty row shows the picture\'s own title.']),
                ]],
                ['title' => 'Featured exhibition (dark band)', 'closed' => true, 'fields' => array_merge([
                    $f('home:exhibition.heading', 'text', 'Title', ['max' => 80, 'placeholder' => 'In the main hall']),
                    $f('home:exhibition.text', 'area', 'Text', ['max' => 300]),
                    $f('home:exhibition.image', 'image', 'Wide picture', ['focus' => 'home:exhibition.focus', 'help' => 'A wide landscape or panorama works best.']),
                    $f('home:exhibition.alt', 'text', 'Alternative text of the picture', ['max' => 200]),
                ], $cta('home:exhibition.cta', 'Link'))],
                ['title' => 'Featured artists', 'closed' => true, 'help' => 'Real artists only. The section stays hidden on the website until at least one artist is published (switch "Published" on). Drag to change the order.', 'fields' => [
                    $f('artists:heading', 'text', 'Section title', ['max' => 80, 'placeholder' => 'Featured artist']),
                    $f('artists:intro', 'text', 'Short line beside the title', ['max' => 160]),
                    $f('artists:items', 'list', 'Artists', ['item' => 'Artist', 'name' => 'name', 'max' => 12, 'thumb' => 'portrait', 'fields' => [
                        $f('portrait', 'image', 'Portrait', ['half' => true, 'focus' => 'portrait_focus']),
                        $f('work', 'image', 'Selected artwork', ['half' => true, 'focus' => 'work_focus']),
                        $f('name', 'text', 'Name', ['max' => 80, 'required' => true, 'half' => true]),
                        $f('work_title', 'text', 'Title of the artwork', ['max' => 100, 'half' => true]),
                        $f('bio', 'area', 'Short biography', ['max' => 700]),
                        $f('statement', 'area', 'Artist statement', ['max' => 500]),
                        $f('cta.label', 'text', 'Button text', ['max' => 40, 'half' => true, 'placeholder' => 'Explore the artworks']),
                        $f('cta.href', 'link', 'Button opens', ['half' => true]),
                        $f('portrait_alt', 'text', 'Alternative text of the portrait', ['max' => 200, 'half' => true]),
                        $f('work_alt', 'text', 'Alternative text of the artwork', ['max' => 200, 'half' => true]),
                        $f('visible', 'toggle', 'Published', ['default' => false]),
                    ]]),
                ]],
                ['title' => 'Exhibitions', 'closed' => true, 'help' => 'Real exhibitions only. Upcoming, ongoing and past are worked out from the dates (Asia/Dhaka time); "Status" overrides that. The section stays hidden until one exhibition is published.', 'fields' => [
                    $f('exhibitions:heading', 'text', 'Section title', ['max' => 80, 'placeholder' => 'Exhibitions']),
                    $f('exhibitions:intro', 'text', 'Short line beside the title', ['max' => 160]),
                    $f('exhibitions:show_past', 'toggle', 'Also list past exhibitions', ['default' => true]),
                    $f('exhibitions:items', 'list', 'Exhibitions', ['item' => 'Exhibition', 'name' => 'title', 'max' => 24, 'thumb' => 'image', 'fields' => [
                        $f('image', 'image', 'Banner', ['focus' => 'focus', 'help' => 'A landscape picture, about 16:10.']),
                        $f('title', 'text', 'Title', ['max' => 100, 'required' => true, 'half' => true]),
                        $f('artist', 'text', 'Artist(s)', ['max' => 120, 'half' => true]),
                        $f('start', 'date', 'Opens', ['half' => true]),
                        $f('end', 'date', 'Closes', ['half' => true]),
                        $f('venue', 'text', 'Venue', ['max' => 120, 'half' => true]),
                        $f('status', 'select', 'Status', ['options' => ['auto' => 'From the dates', 'upcoming' => 'Upcoming', 'ongoing' => 'Ongoing', 'past' => 'Past'], 'default' => 'auto', 'half' => true]),
                        $f('text', 'area', 'Description', ['max' => 600]),
                        $f('cta.label', 'text', 'Button text', ['max' => 40, 'half' => true, 'placeholder' => 'Explore the exhibition']),
                        $f('cta.href', 'link', 'Button opens', ['half' => true]),
                        $f('alt', 'text', 'Alternative text of the banner', ['max' => 200]),
                        $f('visible', 'toggle', 'Published', ['default' => false]),
                    ]]),
                ]],
                ['title' => 'Moving text (marquee)', 'closed' => true, 'fields' => [
                    $f('home:marquee', 'words', 'Words', ['max' => 40, 'items' => 20, 'help' => 'Separate with commas.']),
                    $f('motion:marquee_speed', 'range', 'Speed', ['min' => 0.3, 'max' => 3, 'step' => 0.1, 'default' => 1, 'unit' => '×']),
                ]],
                ['title' => 'Manifesto', 'closed' => true, 'fields' => array_merge([
                    $f('home:statement.eyebrow', 'text', 'Small heading', ['max' => 80]),
                    $f('home:statement.text', 'area', 'Large text', ['max' => 600, 'help' => $mark]),
                    $f('home:statement.description', 'area', 'Description (optional)', ['max' => 800]),
                    $f('home:statement.animate', 'toggle', 'Light up word by word while scrolling', ['default' => true]),
                ], $cta('home:statement.cta', 'Link'))],
                ['title' => 'Featured collections', 'closed' => true, 'fields' => [
                    $f('home:collections.eyebrow', 'text', 'Small heading', ['max' => 80, 'default' => '(02) Work']),
                    $f('collections:heading', 'text', 'Heading', ['max' => 100, 'help' => $mark]),
                    $f('collections:intro', 'area', 'Introduction', ['max' => 300]),
                    $f('home:collections.ids', 'picks', 'Collections', ['from' => 'collections', 'max' => 24, 'help' => 'Nothing chosen: all published collections.']),
                ]],
                ['title' => 'Featured images', 'closed' => true, 'help' => 'Pictures from the gallery that open in the fullscreen viewer. The section appears as soon as one published image is chosen.', 'fields' => [
                    $f('home:featured.eyebrow', 'text', 'Small heading', ['max' => 80]),
                    $f('home:featured.heading', 'text', 'Section title', ['max' => 100, 'help' => $mark, 'placeholder' => 'Featured *images*']),
                    $f('home:featured.intro', 'area', 'Introduction', ['max' => 300]),
                    $f('home:featured.ids', 'picks', 'Images', ['from' => 'gallery', 'max' => 24]),
                ]],
                ['title' => 'Frames', 'closed' => true, 'fields' => [
                    $f('frames:eyebrow', 'text', 'Small heading', ['max' => 80, 'default' => '(03) Frames']),
                    $f('frames:heading', 'text', 'Heading', ['max' => 100, 'help' => $mark]),
                    $f('frames:intro', 'area', 'Introduction', ['max' => 300]),
                    $f('frames:items', 'list', 'Frames', ['item' => 'Frame', 'name' => 'title', 'max' => 40, 'keep' => $keep, 'thumb' => 'image', 'fields' => [
                        $f('image', 'image', 'Picture', ['half' => true, 'focus' => 'focus']),
                        $f('title', 'text', 'Caption', ['max' => 100, 'half' => true]),
                        $f('collection', 'text', 'Second line', ['max' => 80, 'half' => true]),
                        $f('year', 'text', 'Year', ['max' => 30, 'half' => true]),
                        $f('size', 'select', 'Size', ['options' => ['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'wide' => 'Wide'], 'default' => 'md', 'half' => true]),
                        $f('align', 'select', 'Position', ['options' => ['start' => 'Left', 'center' => 'Middle', 'end' => 'Right'], 'default' => 'start', 'half' => true]),
                        $f('ratio', 'select', 'Shape', ['options' => ['4/5' => 'Portrait 4:5', '3/4' => 'Portrait 3:4', '2/3' => 'Portrait 2:3', '1/1' => 'Square', '3/2' => 'Landscape 3:2', '16/10' => 'Landscape 16:10', '16/9' => 'Landscape 16:9'], 'default' => '4/5', 'half' => true]),
                        $f('alt', 'text', 'Alternative text', ['max' => 200, 'half' => true]),
                    ]]),
                ]],
                ['title' => 'Now showing', 'closed' => true, 'fields' => array_merge([
                    $f('home:feature.image', 'image', 'Artwork', ['focus' => 'home:feature.focus']),
                    $f('home:feature.eyebrow', 'text', 'Label', ['max' => 60]),
                    $f('home:feature.title', 'text', 'Title', ['max' => 100, 'help' => $mark]),
                    $f('home:feature.text', 'area', 'Description', ['max' => 700]),
                    $f('home:feature.meta', 'list', 'Facts', ['item' => 'Fact', 'name' => 'label', 'max' => 6, 'fields' => [
                        $f('label', 'text', 'Label', ['max' => 40, 'half' => true, 'required' => true]), $f('value', 'text', 'Value', ['max' => 80, 'half' => true]),
                        $f('demo', 'toggle', 'Sample: hide on the live website', ['default' => false, 'sample' => true]),
                    ]]),
                ], $cta('home:feature.cta', 'Button'))],
                ['title' => 'Approach', 'closed' => true, 'fields' => [
                    $f('home:approach.eyebrow', 'text', 'Small heading', ['max' => 80, 'default' => '(04) Approach']),
                    $f('home:approach.heading', 'text', 'Heading', ['max' => 100, 'help' => $mark]),
                    $f('home:approach.intro', 'area', 'Introduction', ['max' => 300]),
                    $f('home:approach.steps', 'list', 'Steps', ['item' => 'Step', 'name' => 'title', 'max' => 9, 'fields' => [$f('number', 'text', 'Number', ['max' => 6, 'half' => true, 'placeholder' => '01', 'help' => 'Empty: counted automatically.']), $f('title', 'text', 'Title', ['max' => 60, 'required' => true, 'half' => true]), $f('text', 'area', 'Text', ['max' => 300])]]),
                ]],
                ['title' => 'Studio and statistics', 'closed' => true, 'fields' => [
                    $f('home:about.image', 'image', 'Picture', ['focus' => 'home:about.focus']),
                    $f('home:about.eyebrow', 'text', 'Small heading', ['max' => 80]),
                    $f('home:about.heading', 'text', 'Heading', ['max' => 140, 'help' => $mark]),
                    $f('home:about.paragraphs', 'paras', 'Text', ['max' => 900, 'items' => 6, 'help' => 'Leave an empty line between paragraphs.']),
                    $f('home:about.show_stats', 'toggle', 'Show the statistics', ['default' => true]),
                    $f('home:about.stats', 'list', 'Statistics', ['item' => 'Number', 'name' => 'label', 'max' => 8, 'fields' => [
                        $f('value', 'number', 'Number', ['min' => 0, 'max' => 9999999, 'step' => 1, 'half' => true, 'default' => 0]), $f('suffix', 'text', 'After the number', ['max' => 6, 'half' => true, 'placeholder' => '+']),
                        $f('label', 'text', 'Label', ['max' => 60, 'required' => true]), $f('demo', 'toggle', 'Sample: hide on the live website', ['default' => false, 'sample' => true]),
                    ]]),
                ]],
                ['title' => 'Quotes', 'closed' => true, 'help' => 'Sample quotes are never shown on the live website. Switch the sample mark off only for real quotes you may publish.', 'fields' => [
                    $f('home:quotes.heading', 'text', 'Heading', ['max' => 80, 'help' => $mark]),
                    $f('home:quotes.items', 'list', 'Quotes', ['item' => 'Quote', 'name' => 'author', 'max' => 12, 'fields' => $quote]),
                ]],
                ['title' => 'Closing invitation', 'closed' => true, 'fields' => [
                    $f('home:cta.eyebrow', 'text', 'Small heading', ['max' => 80]), $f('home:cta.heading', 'text', 'Heading', ['max' => 120, 'help' => $mark]),
                    $f('home:cta.text', 'area', 'Text', ['max' => 400]), $f('home:cta.button.label', 'text', 'Button text', ['max' => 40, 'help' => 'The button writes to your e-mail address, or opens the Contact page when there is none.']),
                ]],
            ],

            'about' => [
                ['title' => 'Page heading', 'fields' => [
                    $f('about:hero.eyebrow', 'text', 'Small heading', ['max' => 80]),
                    $f('about:hero.title_lines', 'lines', 'Large title', ['max' => 40, 'rows' => 3, 'required' => true, 'help' => "One line per row, up to 3. {$mark}"]),
                    $f('about:hero.intro', 'area', 'Introduction', ['max' => 400]),
                ]],
                ['title' => 'Sections: order and visibility', 'help' => 'Sections without content are not shown.', 'fields' => [
                    $f('about:sections', 'order', 'About page sections', ['options' => ['introduction' => 'The gallery', 'band' => 'Full-width picture', 'story' => 'Story', 'purpose' => 'Mission and vision', 'philosophy' => 'Philosophy', 'quotes' => 'Quotes', 'closing' => 'Closing'], 'defaults' => ABOUT_SECTIONS]),
                ]],
                ['title' => 'The gallery', 'closed' => true, 'fields' => [
                    $f('about:introduction.label', 'text', 'Small heading', ['max' => 80]), $f('about:introduction.heading', 'text', 'Heading', ['max' => 140, 'help' => $mark]),
                    $f('about:introduction.paragraphs', 'paras', 'Gallery description', ['max' => 1200, 'items' => 10, 'help' => 'Leave an empty line between paragraphs.']),
                    $f('about:introduction.image.image', 'image', 'Picture', ['focus' => 'about:introduction.image.focus']), $f('about:introduction.image.caption', 'text', 'Caption', ['max' => 160]),
                ]],
                ['title' => 'Full-width picture', 'closed' => true, 'fields' => [
                    $f('about:band.image', 'image', 'Picture', ['focus' => 'about:band.focus']), $f('about:band.statement', 'text', 'Text on the picture', ['max' => 160, 'help' => $mark]), $f('about:band.caption', 'text', 'Description of the picture', ['max' => 160]),
                ]],
                ['title' => 'Story', 'closed' => true, 'fields' => [
                    $f('about:story.heading', 'text', 'Heading', ['max' => 100, 'help' => $mark]),
                    $f('about:story.sections', 'list', 'Story sections', ['item' => 'Section', 'name' => 'title', 'max' => 20, 'thumb' => 'image.image', 'fields' => [
                        $f('title', 'text', 'Title', ['max' => 100, 'required' => true]), $f('text', 'area', 'Text', ['max' => 1500]),
                        $f('image.image', 'image', 'Picture', ['focus' => 'image.focus', 'half' => true]), $f('image.caption', 'text', 'Caption', ['max' => 160, 'half' => true]),
                    ]]),
                ]],
                ['title' => 'Mission and vision', 'closed' => true, 'fields' => [
                    $f('about:mission.heading', 'text', 'Mission: heading', ['max' => 80, 'default' => 'Mission']), $f('about:mission.text', 'area', 'Mission: text', ['max' => 800]),
                    $f('about:vision.heading', 'text', 'Vision: heading', ['max' => 80, 'default' => 'Vision']), $f('about:vision.text', 'area', 'Vision: text', ['max' => 800]),
                ]],
                ['title' => 'Philosophy', 'closed' => true, 'fields' => [
                    $f('about:philosophy.label', 'text', 'Small heading', ['max' => 80]), $f('about:philosophy.heading', 'text', 'Heading', ['max' => 100, 'help' => $mark]), $f('about:philosophy.intro', 'area', 'Introduction', ['max' => 300]),
                    $f('about:philosophy.principles', 'list', 'Ideas', ['item' => 'Idea', 'name' => 'title', 'max' => 12, 'fields' => [$f('title', 'text', 'Title', ['max' => 80, 'required' => true]), $f('text', 'area', 'Text', ['max' => 400])]]),
                ]],
                ['title' => 'Quotes', 'closed' => true, 'fields' => [
                    $f('about:quotes.heading', 'text', 'Heading', ['max' => 80]), $f('about:quotes.items', 'list', 'Quotes', ['item' => 'Quote', 'name' => 'author', 'max' => 12, 'fields' => $quote]),
                ]],
                ['title' => 'Closing', 'closed' => true, 'fields' => array_merge([$f('about:closing.eyebrow', 'text', 'Small heading', ['max' => 80]), $f('about:closing.heading', 'text', 'Heading', ['max' => 120, 'help' => $mark])],
                    $cta('about:closing.primary', 'First button'), $cta('about:closing.secondary', 'Second button'))],
            ],

            'contact' => [
                ['title' => 'Contact details', 'help' => 'Empty fields are not shown. Fields marked “Sample” still hold the delivered example and never appear on the live website.', 'fields' => [
                    $f('site:business_name', 'text', 'Business name', ['max' => 100]),
                    $f('site:email', 'email', 'E-mail', ['half' => true]), $f('site:phone', 'phone', 'Phone', ['half' => true]),
                    $f('site:whatsapp', 'phone', 'WhatsApp number', ['help' => 'With country code, e.g. +880 …', 'half' => true]),
                    $f('site:location', 'text', 'City / country (menu and footer)', ['max' => 100, 'half' => true]),
                    $f('site:address', 'area', 'Address', ['max' => 300]), $f('site:hours', 'area', 'Opening hours', ['max' => 400, 'placeholder' => "Sat – Thu  10:00 – 18:00\nFriday closed"]),
                    $f('site:maps_url', 'url', 'Google Maps link', ['help' => 'Google Maps › Share › Copy link.']),
                ]],
                ['title' => 'Social media', 'fields' => [
                    $f('site:facebook', 'profile', 'Facebook', ['half' => true]), $f('site:instagram', 'profile', 'Instagram', ['half' => true]),
                    $f('site:linkedin', 'profile', 'LinkedIn', ['half' => true]), $f('site:youtube', 'profile', 'YouTube', ['half' => true]),
                    $f('site:hidden_channels', 'channels', 'Shown on the website', ['options' => ['email' => 'E-mail', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube']]),
                ]],
                ['title' => 'Texts of the page', 'closed' => true, 'fields' => [
                    $f('contact:eyebrow', 'text', 'Small heading', ['max' => 80]), $f('contact:title_lines', 'lines', 'Large title', ['max' => 40, 'rows' => 3, 'required' => true, 'help' => "One line per row, up to 3. {$mark}"]), $f('contact:intro', 'area', 'Introduction', ['max' => 400]),
                    $f('contact:channels_heading', 'text', 'Heading above the contact list', ['max' => 60, 'half' => true]), $f('contact:address_heading', 'text', 'Heading above the address', ['max' => 60, 'half' => true]),
                    $f('contact:hours_heading', 'text', 'Heading above the opening hours', ['max' => 60, 'half' => true, 'default' => 'Opening hours']), $f('contact:maps_label', 'text', 'Text of the map link', ['max' => 60, 'half' => true]),
                    $f('contact:note', 'area', 'Note at the bottom', ['max' => 300]),
                ]],
            ],

            'appearance' => [
                ['title' => 'Colours', 'help' => 'The website is designed as a light gallery: choose a light background and dark text. The hero, the “Now showing” band, the footer and the picture viewer stay dark.', 'fields' => [
                    $f('appearance:primary', 'color', 'Primary (main buttons)', ['half' => true]), $f('appearance:accent', 'color', 'Accent (highlights, lines, symbols)', ['half' => true]),
                    $f('appearance:background', 'color', 'Background', ['half' => true]), $f('appearance:text', 'color', 'Text', ['half' => true]),
                ]],
                ['title' => 'Fonts', 'fields' => array_map(static fn (string $k, string $l): array => self::f("appearance:{$k}", 'select', $l, ['options' => array_map(static fn (array $x): string => $x[0], Settings::FONTS)]),
                    ['font_hero', 'font_heading', 'font_body'], ['Large page titles', 'Headings', 'Body text, menu and buttons'])],
                ['title' => 'Logo', 'fields' => [$f('appearance:logo_scale', 'range', 'Size of the text logo', ['min' => 70, 'max' => 160, 'step' => 5, 'unit' => '%', 'help' => 'The width of an uploaded logo is set under Logo & Branding.'])]],
                ['title' => 'Gallery', 'fields' => [
                    $f('appearance:gallery_gap', 'select', 'Space between pictures', ['options' => ['default' => 'Normal', 'tight' => 'Tight', 'wide' => 'Wide'], 'half' => true]),
                    $f('gallery:page.default_view', 'select', 'View when the gallery opens', ['options' => ['grid' => 'Grid', 'editorial' => 'Editorial'], 'default' => 'grid', 'half' => true]),
                    $f('appearance:columns_desktop', 'select', 'Columns on computers', ['options' => ['default' => 'Automatic (3–4)', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'], 'half' => true]),
                    $f('appearance:columns_mobile', 'select', 'Columns on phones', ['options' => ['default' => 'Automatic (1–2)', '1' => '1', '2' => '2', '3' => '3'], 'half' => true]),
                ]],
            ],

            'branding' => [
                ['title' => 'Name', 'fields' => [
                    $f('site:name', 'text', 'Website name', ['max' => 60, 'required' => true, 'half' => true]), $f('site:tagline', 'text', 'Tagline', ['max' => 80, 'half' => true]),
                    $f('site:wordmark', 'lines', 'Text logo', ['max' => 16, 'rows' => 2, 'exact' => true, 'required' => true, 'help' => 'Two words, one per row. Used wherever no logo picture is chosen.']),
                ]],
                ['title' => 'Logo pictures', 'help' => 'PNG or WebP with a transparent background, light colours. Without a picture the text logo is shown.', 'fields' => [
                    $f('branding:logo', 'image', 'Main logo', ['half' => true, 'logo' => true]), $f('branding:logo_mobile', 'image', 'Logo on phones', ['half' => true, 'logo' => true, 'help' => 'Empty: the main logo.']),
                    $f('branding:logo_footer', 'image', 'Logo in the footer', ['half' => true, 'logo' => true]), $f('branding:logo_intro', 'image', 'Logo of the opening animation', ['half' => true, 'logo' => true]),
                    $f('branding:width_desktop', 'range', 'Logo width on computers', ['min' => 60, 'max' => 420, 'step' => 5, 'unit' => 'px', 'half' => true]), $f('branding:width_mobile', 'range', 'Logo width on phones', ['min' => 40, 'max' => 240, 'step' => 5, 'unit' => 'px', 'half' => true]),
                ]],
                ['title' => 'Browser and sharing', 'fields' => [
                    $f('branding:favicon', 'image', 'Browser symbol (favicon)', ['half' => true, 'logo' => true, 'make' => 'icon', 'help' => 'A square picture. Empty: the delivered symbol.']),
                    $f('site:og_image', 'image', 'Default social picture', ['half' => true, 'make' => 'social', 'help' => 'Shown when a page is shared, cropped to 1200 × 630.']),
                ]],
            ],

            'motion' => [
                ['title' => 'Opening', 'help' => 'Visitors who ask their device for reduced motion always get the calm version, whatever is chosen here.', 'fields' => [
                    $f('motion:intro', 'toggle', 'Logo animation on the first visit', ['half' => true]), $f('motion:intro_seconds', 'range', 'Length of the animation', ['min' => 0.8, 'max' => 3, 'step' => 0.1, 'unit' => 's', 'half' => true]),
                    $f('motion:hero_autoplay', 'toggle', 'Hero slides change automatically', ['half' => true]), $f('hero:autoplay_ms', 'range', 'Seconds per hero slide', ['min' => 3, 'max' => 20, 'step' => 0.5, 'factor' => 1000, 'default' => 6500, 'unit' => 's', 'half' => true]),
                ]],
                ['title' => 'Movement', 'fields' => [
                    $f('motion:transitions', 'toggle', 'Curtain between pages', ['half' => true]), $f('motion:reveals', 'toggle', 'Content appears while scrolling', ['half' => true]),
                    $f('motion:cursor', 'toggle', 'Custom cursor (computers)', ['half' => true]), $f('motion:parallax', 'toggle', 'Depth effect on pictures', ['half' => true]),
                    $f('motion:marquee_speed', 'range', 'Speed of the moving text', ['min' => 0.3, 'max' => 3, 'step' => 0.1, 'unit' => '×', 'half' => true]),
                    $f('motion:gallery_seconds', 'range', 'Length of gallery transitions', ['min' => 0.3, 'max' => 2, 'step' => 0.05, 'unit' => 's', 'half' => true]),
                    $f('motion:slideshow_seconds', 'range', 'Slideshow: seconds per image', ['min' => 2, 'max' => 20, 'step' => 1, 'unit' => 's', 'half' => true]),
                ]],
            ],

            'navigation' => [
                ['title' => 'Main menu', 'fields' => [
                    $f('navigation:primary', 'list', 'Links', ['item' => 'Link', 'name' => 'label', 'max' => 8, 'min' => 1, 'keep' => ['key' => ['home', 'gallery', 'collections', 'about', 'contact']], 'fields' => [
                        $f('label', 'text', 'Text', ['max' => 30, 'required' => true, 'half' => true]), $f('href', 'link', 'Opens', ['required' => true, 'half' => true]), $f('visible', 'toggle', 'Shown', ['default' => true]),
                    ]]),
                ]],
                ['title' => 'Button in the header', 'fields' => array_merge($cta('navigation:cta', 'Button'), [$f('navigation:cta.visible', 'toggle', 'Show the button', ['default' => true])])],
                ['title' => 'Search', 'help' => 'Visitors find published photographs, collections, subjects and pages. Drafts are never found.', 'fields' => [
                    $f('navigation:search.visible', 'toggle', 'Show the search button in the header', ['default' => true]),
                    $f('navigation:search.placeholder', 'text', 'Grey text in the empty search field', ['max' => 60, 'placeholder' => 'Search photographs, collections, places …']),
                ]],
                ['title' => 'Footer links', 'fields' => [
                    $f('navigation:footer', 'list', 'Links', ['item' => 'Link', 'name' => 'label', 'max' => 12, 'fields' => [
                        $f('label', 'text', 'Text', ['max' => 40, 'required' => true, 'half' => true]), $f('href', 'link', 'Opens', ['required' => true, 'half' => true]), $f('visible', 'toggle', 'Shown', ['default' => true]),
                    ]]),
                ]],
            ],

            'footer' => [
                ['title' => 'Texts', 'fields' => [
                    $f('footer:note', 'text', 'Line under the name', ['max' => 200, 'default' => 'An online exhibition of contemporary art.']),
                    $f('site:tagline', 'text', 'Tagline (also in the browser tab and at the bottom right)', ['max' => 80, 'half' => true]), $f('site:location', 'text', 'City / country', ['max' => 100, 'half' => true]),
                    $f('footer:copyright', 'text', 'Copyright line', ['max' => 140, 'placeholder' => 'The Art House. All rights reserved.', 'help' => 'The © and the current year are added automatically.']),
                ]],
                ['title' => 'Social links', 'fields' => [
                    $f('footer:show_social', 'toggle', 'Show social icons in the footer', ['default' => true, 'help' => 'An icon appears only for a network with a real address, plus the email address of the Contact page.']),
                    $f('site:social', 'list', 'Order and further networks', ['item' => 'Link', 'name' => 'label', 'max' => 12, 'help' => 'Facebook, Instagram, LinkedIn and YouTube use the addresses of the Contact page.', 'fields' => [
                        $f('label', 'text', 'Name', ['max' => 30, 'required' => true, 'half' => true]), $f('url', 'url', 'Address', ['half' => true]), $f('visible', 'toggle', 'Shown', ['default' => true]),
                    ]]),
                ]],
            ],

            'seo' => [
                ['title' => 'Whole website', 'fields' => [
                    $f('site:domain', 'url', 'Address of the live website', ['placeholder' => 'https://www.your-domain.com', 'help' => 'Used for canonical links, link previews and the sitemap. Empty: the address the visitor uses.']),
                    $f('site:description', 'area', 'Default description', ['max' => 300]),
                    $f('site:og_image', 'image', 'Default social picture', ['make' => 'social']),
                ]],
                ['title' => 'Homepage', 'closed' => true, 'fields' => array_map(static fn (array $x): array => $x['key'] === 'home:seo.meta_title' ? ['key' => 'home:seo.title', 'help' => 'Empty: website name and tagline.'] + $x : $x, $seo('home:seo', '')['fields'])],
                $seo('gallery:page.seo', 'Gallery'), $seo('collections:page.seo', 'Collections'), $seo('about:seo', 'About'), $seo('contact:seo', 'Contact'),
            ],

            'website' => [
                ['title' => 'General', 'fields' => [
                    $f('site:language', 'select', 'Language of the website', ['options' => ['en' => 'English', 'bn' => 'Bangla', 'en-GB' => 'English (UK)', 'en-US' => 'English (US)', 'hi' => 'Hindi', 'ar' => 'Arabic', 'fr' => 'French', 'de' => 'German', 'es' => 'Spanish'], 'default' => 'en', 'help' => 'Tells browsers and search engines the language. It does not translate anything.']),
                    $f('site:noindex', 'toggle', 'Hide the whole website from search engines', ['default' => false]),
                ]],
                ['title' => 'Sample content', 'help' => 'Sample statistics, quotes, facts and contact details are never shown on the live website. On this computer they are visible so the design can be judged.', 'fields' => [
                    $f('site:hide_samples', 'toggle', 'Hide sample content on this computer too', ['default' => false]),
                ]],
            ],

            'gallery-page' => [['title' => 'Gallery page', 'fields' => [
                $f('gallery:page.eyebrow', 'text', 'Small heading', ['max' => 80]), $f('gallery:page.title_lines', 'lines', 'Large title', ['max' => 40, 'rows' => 3, 'required' => true, 'help' => "One line per row, up to 3. {$mark}"]),
                $f('gallery:page.intro', 'area', 'Introduction', ['max' => 400]), $f('gallery:page.show_titles', 'toggle', 'Show titles below the pictures', ['default' => true]),
                $f('gallery:page.show_search', 'toggle', 'Show the search field above the pictures', ['default' => true]),
                $f('gallery:page.default_view', 'select', 'View when the gallery opens', ['options' => ['grid' => 'Grid', 'editorial' => 'Editorial'], 'default' => 'grid']),
            ]]],

            'collections-page' => [['title' => 'Collections page', 'fields' => array_merge([
                $f('collections:page.eyebrow', 'text', 'Small heading', ['max' => 80]), $f('collections:page.title_lines', 'lines', 'Large title', ['max' => 40, 'rows' => 3, 'required' => true, 'help' => "One line per row, up to 3. {$mark}"]),
                $f('collections:page.intro', 'area', 'Introduction', ['max' => 400]), $f('collections:page.button', 'text', 'Button of each collection', ['max' => 40]),
                $f('collections:page.show_search', 'toggle', 'Show the search field above the collections', ['default' => true]),
                $f('collections:page.closing.eyebrow', 'text', 'Closing: small heading', ['max' => 80, 'default' => 'Every frame']), $f('collections:page.closing.heading', 'text', 'Closing: heading', ['max' => 120, 'default' => 'See it *all*, in one place.']),
            ], [
                $f('collections:page.closing.primary.label', 'text', 'Closing, first button: text', ['max' => 40, 'half' => true, 'default' => 'Open the gallery']), $f('collections:page.closing.primary.href', 'link', 'Closing, first button: opens', ['half' => true, 'default' => '/gallery']),
                $f('collections:page.closing.secondary.label', 'text', 'Closing, second button: text', ['max' => 40, 'half' => true, 'default' => 'Get in touch']), $f('collections:page.closing.secondary.href', 'link', 'Closing, second button: opens', ['half' => true, 'default' => '/contact']),
            ])]],

            default => throw new UserError('Unknown page.', 404),
        };
    }

    /* ------------------------------------------------------------- reading */

    /** @return iterable<array{0:string,1:string,2:array<string,mixed>}> document, path, field */
    private static function fields(string $page): iterable
    {
        foreach (self::schema($page) as $section) {
            foreach ($section['fields'] as $f) {
                [$doc, $path] = explode(':', $f['key'], 2);
                yield [$doc, $path, $f];
                if (isset($f['focus'])) {
                    [$d2, $p2] = explode(':', $f['focus'], 2);
                    yield [$d2, $p2, ['key' => $f['focus'], 'type' => 'focus', 'label' => 'Focus']];
                }
            }
        }
    }

    private static function dig(array $data, string $path): mixed
    {
        foreach (explode('.', $path) as $k) {
            if (!is_array($data) || !array_key_exists($k, $data)) {
                return null;
            }
            $data = $data[$k];
        }
        return $data;
    }

    private static function fallback(string $doc, string $path, array $f): mixed
    {
        return Settings::DEFAULTS[$doc][$path] ?? $f['default'] ?? match ($f['type']) {
            'list', 'lines', 'paras', 'words', 'picks', 'order', 'channels' => [],
            'toggle' => false,
            'number', 'range' => $f['min'] ?? 0,
            default => '',
        };
    }

    /** Published values of a page. @return array<string,mixed> field key => value */
    public static function values(string $page): array
    {
        $docs = [];
        $out  = [];
        foreach (self::fields($page) as [$doc, $path, $f]) {
            $docs[$doc] ??= Store::read($doc);
            $v = self::dig($docs[$doc], $path) ?? self::fallback($doc, $path, $f);
            if ($f['type'] === 'order') {
                $v = self::fullOrder($v, $f['defaults']);
            }
            $out[$f['key']] = is_int($v) && isset($f['factor']) ? $v / $f['factor'] : $v;
        }
        return $out;
    }

    /** @return list<array{key:string,visible:bool}> */
    private static function fullOrder(mixed $saved, array $defaults): array
    {
        $out = [];
        foreach ((array) $saved as $s) {
            if (is_array($s) && isset($defaults[$s['key'] ?? ''])) {
                $out[$s['key']] = ['key' => $s['key'], 'visible' => ($s['visible'] ?? true) !== false];
            }
        }
        foreach ($defaults as $key => $visible) {
            $out[$key] ??= ['key' => $key, 'visible' => $visible];
        }
        return array_values($out);
    }

    /** Everything the browser needs to draw a page. @return array<string,mixed> */
    public static function state(string $page): array
    {
        $schema = self::schema($page);
        $live   = self::values($page);
        $draft  = Store::read('@drafts')[$page] ?? null;
        $values = $live;
        if (is_array($draft)) {
            foreach (self::fields($page) as [$doc, $path, $f]) {
                if (array_key_exists($path, (array) ($draft['values'][$doc] ?? []))) {
                    $v = $draft['values'][$doc][$path];
                    $values[$f['key']] = isset($f['factor']) ? $v / $f['factor'] : $v;
                }
            }
        }
        $samples = [];
        foreach ((array) (Store::read('site')['samples'] ?? []) as $key => $value) {
            $samples["site:{$key}"] = $value;
        }
        return ['page' => $page, 'title' => self::PAGES[$page], 'schema' => $schema, 'values' => $values, 'draft' => $draft['at'] ?? null, 'rev' => self::rev($page), 'view' => self::VIEW[$page] ?? '/', 'samples' => $samples, 'resettable' => $page === 'appearance' || $page === 'motion'];
    }

    private static function rev(string $page): string
    {
        return Store::rev([self::values($page), Store::read('@drafts')[$page] ?? null]);
    }

    /* -------------------------------------------------------------- saving */

    /**
     * @param array<string,mixed> $given field key => value
     * @return array<string,mixed> the new state
     */
    public static function save(string $page, array $given, string $rev, bool $publish): array
    {
        return Store::transaction(static function () use ($page, $given, $rev, $publish): array {
            self::schema($page);
            if (!hash_equals(self::rev($page), $rev)) {
                throw new UserError('These settings were changed in another window or on another device. Reload the page to see the current version.', 409);
            }
            $errors = [];
            $clean  = [];
            foreach (self::fields($page) as [$doc, $path, $f]) {
                if (!array_key_exists($f['key'], $given)) {
                    continue;                                   // not sent: stays as it is
                }
                $clean[$doc][$path] = self::check($f, $given[$f['key']], $f['key'], $errors);
            }
            if ($page === 'appearance' && $errors === []) {
                self::checkColours($clean['appearance'] ?? [], $errors);
            }
            if ($errors !== []) {
                throw new UserError(count($errors) === 1 ? (string) reset($errors) : count($errors) . ' fields need your attention.', 422, $errors);
            }

            $drafts = Store::read('@drafts');
            if (!$publish) {
                $drafts[$page] = ['at' => gmdate('c'), 'values' => $clean];
                Store::write('@drafts', $drafts);
                Activity::log('Draft saved', self::PAGES[$page]);
                return self::state($page);
            }
            foreach ($clean as $doc => $values) {
                $data = Store::read($doc);
                foreach ($values as $path => $v) {
                    $data = Preview::set($data, explode('.', $path), $v);
                }
                if ($doc === 'branding' && array_key_exists('favicon', $values)) {
                    $data['touch'] = $values['favicon'] === '' ? '' : self::sibling($values['favicon'], 'touch');
                }
                Store::write($doc, $data);
            }
            unset($drafts[$page]);
            Store::write('@drafts', $drafts);
            MediaLibrary::syncPublic();
            Activity::log('Changes published', self::PAGES[$page]);
            return self::state($page);
        });
    }

    /** Throw the draft away. @return array<string,mixed> */
    public static function discard(string $page): array
    {
        return Store::transaction(static function () use ($page): array {
            self::schema($page);
            $drafts = Store::read('@drafts');
            unset($drafts[$page]);
            Store::write('@drafts', $drafts);
            return self::state($page);
        });
    }

    /** Back to the delivered design (Appearance, Animation Settings). @return array<string,mixed> */
    public static function reset(string $page): array
    {
        if ($page !== 'appearance' && $page !== 'motion') {
            throw new UserError('This page has no defaults to restore.');
        }
        return Store::transaction(static function () use ($page): array {
            Store::remove($page);
            if ($page === 'appearance') {
                Store::write('gallery', Preview::set(Store::read('gallery'), ['page', 'default_view'], 'grid'));
            } else {
                Store::write('hero', ['autoplay_ms' => 6500] + Store::read('hero'));
            }
            Activity::log('Original design restored', self::PAGES[$page]);
            return self::discard($page);
        });
    }

    /** The owner confirms that a delivered sample value is in fact correct. */
    public static function confirmSample(string $key): void
    {
        Store::transaction(static function () use ($key): void {
            $site = Store::read('site');
            if (!isset($site['samples'][$key])) {
                throw new UserError('This value is not marked as a sample.');
            }
            unset($site['samples'][$key]);
            Store::write('site', $site);
            Activity::log('Sample value confirmed', $key);
        });
    }

    /* ---------------------------------------------------------- validation */

    /** @param array<string,string> $errors */
    private static function check(array $f, mixed $v, string $at, array &$errors): mixed
    {
        $label = $f['label'];
        $fail  = static function (string $why) use (&$errors, $at, $label): void {
            $errors[$at] ??= "{$label}: {$why}";
        };
        $max  = (int) ($f['max'] ?? 200);
        $text = static function (mixed $v, bool $multi = false) use ($f, $max, $fail): string {
            $s = Text::clean($v, $multi);
            if ($s === '' && !empty($f['required'])) {
                $fail('please fill in this field.');
            } elseif (Text::length($s) > $max) {
                $fail("at most {$max} characters (now " . Text::length($s) . ').');
            }
            return $s;
        };
        $rows = static function (array $list, int $most) use ($f, $max, $fail): array {
            $list = array_values(array_filter(array_map(static fn ($x): string => Text::clean($x), $list), static fn (string $s): bool => $s !== ''));
            if (count($list) > $most) {
                $fail("at most {$most} entries.");
            }
            foreach ($list as $s) {
                if (Text::length($s) > $max) {
                    $fail("each entry can have at most {$max} characters.");
                }
            }
            if ($list === [] && !empty($f['required'])) {
                $fail('please fill in this field.');
            }
            return $list;
        };

        switch ($f['type']) {
            case 'text':
                return $text($v);
            case 'area':
                return $text($v, true);
            case 'lines':
                $list = $rows((array) $v, (int) $f['rows']);
                if (!empty($f['exact']) && count($list) !== (int) $f['rows']) {
                    $fail("please enter exactly {$f['rows']} rows.");
                }
                return $list;
            case 'paras':
            case 'words':
                return $rows((array) $v, (int) $f['items']);
            case 'toggle':
                return filter_var($v, FILTER_VALIDATE_BOOL);
            case 'number':
            case 'range':
                if (!is_numeric($v) || $v < $f['min'] || $v > $f['max']) {
                    $fail("a number from {$f['min']} to {$f['max']}.");
                    return $f['min'];
                }
                $n = round((float) $v * ($f['factor'] ?? 1), 3);
                return $n === floor($n) ? (int) $n : $n;
            case 'select':
                if (!isset($f['options'][(string) (is_scalar($v) ? $v : '')])) {
                    $fail('please choose one of the options.');
                }
                return is_scalar($v) ? (string) $v : '';
            case 'color':
                if (!is_string($v) || !preg_match('/^#[0-9a-f]{6}$/i', $v)) {
                    $fail('a colour like #d9a65a.');
                    return '#000000';
                }
                return strtolower($v);
            case 'email':
                $s = Text::clean($v);
                if ($s !== '' && filter_var($s, FILTER_VALIDATE_EMAIL) === false) {
                    $fail('this is not a valid e-mail address.');
                }
                return $s;
            case 'phone':
                $s = Text::clean($v);
                if ($s !== '' && (!preg_match('/^[+\d][\d\s().\/-]{4,30}$/', $s) || strlen((string) preg_replace('/\D/', '', $s)) < 7)) {
                    $fail('a phone number like +880 1XXX-XXXXXX.');
                }
                return $s;
            case 'url':
                $s = Text::clean($v);
                if ($s !== '' && (!preg_match('#^https?://[^\s<>"]+$#i', $s) || filter_var($s, FILTER_VALIDATE_URL) === false)) {
                    $fail('a complete address that starts with https://');
                }
                return $s;
            case 'profile':
                $s = Text::clean($v);
                if ($s !== '' && profile_url($s, 'https://x.com/') === '') {
                    $fail('the address of your page (https://…) or your @name.');
                }
                return $s;
            case 'link':
                $s = Text::clean($v);
                if ($s === '' && !empty($f['required'])) {
                    $fail('please choose where the link leads.');
                } elseif ($s !== '' && !preg_match('#^(https?://[^\s<>"]+|mailto:[^\s<>"]+|tel:[+\d\s()-]+|\#[A-Za-z][\w-]*|/(?!/)[^\s<>"\\\\]*)$#i', $s)) {
                    $fail('a page like /gallery or a complete address that starts with https://');
                }
                return $s;
            case 'date':
                $s = Text::clean($v);
                if ($s !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
                    $fail('a date like 2027-03-14.');
                    return '';
                }
                return $s;
            case 'focus':
                return is_string($v) && preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', $v) ? $v : '50% 50%';
            case 'image':
                return self::image($f, $v, $fail);
            case 'order':
                return self::fullOrder($v, $f['defaults']);
            case 'channels':
                return array_values(array_intersect(array_keys($f['options']), array_filter((array) $v, 'is_string')));
            case 'picks':
                $known = $f['from'] === 'collections' ? array_column((array) (Store::read('collections')['items'] ?? []), 'slug') : array_column((array) (Store::read('gallery')['items'] ?? []), 'id');
                $list  = array_values(array_unique(array_intersect(array_filter((array) $v, 'is_string'), $known)));
                if (count($list) > $max) {
                    $fail("at most {$max} entries.");
                }
                return $list;
            case 'list':
                return self::items($f, $v, $at, $errors, $fail);
        }
        throw new LogicException('Unknown field type ' . $f['type']);
    }

    /** @param array<string,string> $errors @return list<array<string,mixed>> */
    private static function items(array $f, mixed $v, string $at, array &$errors, callable $fail): array
    {
        $list = array_values(array_filter((array) $v, 'is_array'));
        if (count($list) > $f['max']) {
            $fail("at most {$f['max']} entries.");
            return [];
        }
        if (count($list) < ($f['min'] ?? 0)) {
            $fail('at least one entry is needed.');
        }
        $out = [];
        foreach ($list as $n => $row) {
            $item = [];
            foreach ($f['keep'] ?? [] as $key => $allowed) {
                if (in_array($row[$key] ?? null, $allowed, true)) {
                    $item[$key] = $row[$key];
                } elseif ($key !== 'key') {
                    $item[$key] = $allowed[$n % count($allowed)];         // placeholder look of a new entry
                }
            }
            foreach ($f['fields'] as $sub) {
                $given = self::dig($row, $sub['key']) ?? $sub['default'] ?? ($sub['type'] === 'number' ? $sub['min'] : '');
                $item  = Preview::set($item, explode('.', $sub['key']), self::check($sub, $given, "{$at}.{$n}.{$sub['key']}", $errors));
                if (isset($sub['focus'])) {
                    $item = Preview::set($item, explode('.', $sub['focus']), self::check(['type' => 'focus', 'label' => 'Focus'], self::dig($row, $sub['focus']), $at, $errors));
                }
            }
            if (isset($row['image']) && is_array($row['image'])) {        // nested picture: keep its placeholder look
                foreach (['tone' => MEDIA_TONES, 'shape' => MEDIA_SHAPES] as $key => $allowed) {
                    $item['image'][$key] = pick($row['image'][$key] ?? null, $allowed, $allowed[$n % count($allowed)]);
                }
            }
            $out[] = $item;
        }
        return $out;
    }

    private static function image(array $f, mixed $v, callable $fail): string
    {
        $path = is_string($v) ? trim($v) : '';
        if ($path === '') {
            return '';
        }
        if (MediaLibrary::locate($path) === null) {
            $fail('this image is no longer in the library. Please choose another one.');
            return '';
        }
        $make = $f['make'] ?? null;
        if ($make === null || preg_match("/-{$make}\\./", $path)) {
            return $path;
        }
        $asset = MediaLibrary::byPath($path);
        if ($asset === null) {
            return $path;                                              // a file placed by hand: used as it is
        }
        if ($make === 'icon') {
            MediaLibrary::extra($asset, 'touch');
        }
        return MediaLibrary::extra($asset, $make);
    }

    private static function sibling(string $path, string $kind): string
    {
        $other = preg_replace('/-icon\./', "-{$kind}.", $path);
        return MediaLibrary::locate((string) $other) !== null ? (string) $other : $path;
    }

    /** @param array<string,string> $c @param array<string,string> $errors */
    private static function checkColours(array $c, array &$errors): void
    {
        $c += Settings::group('appearance');
        if (Settings::contrast($c['background'], '#000000') < 12) {
            $errors['appearance:background'] = 'Background: this colour is too dark for the design of the website. Please choose a lighter one.';
        } elseif (Settings::contrast($c['text'], $c['background']) < 7) {
            $errors['appearance:text'] = 'Text: too little contrast with the background. Please choose a darker colour.';
        } elseif (Settings::contrast($c['accent'], $c['background']) < 3) {
            $errors['appearance:accent'] = 'Accent: hard to see on this background. Please choose a darker colour.';
        }
    }

    /** CSS variables for the live preview of unsaved colours, fonts and columns. @param array<string,mixed> $given @return array<string,string> */
    public static function previewVars(array $given): array
    {
        $errors = [];
        $clean  = [];
        foreach (self::fields('appearance') as [$doc, $path, $f]) {
            if ($doc === 'appearance' && isset($given[$f['key']])) {
                $clean[$path] = self::check($f, $given[$f['key']], $f['key'], $errors);
            }
        }
        return Settings::cssVars($clean);
    }
}
