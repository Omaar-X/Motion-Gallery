<?php
/**
 * MOTION GALLERY — homepage.
 * All copy lives in /data/*.json; this file only composes components.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$page = [
    'title'      => '',                       // empty => "Motion Gallery — Light, in motion."
    'path'       => '/',
    'body_class' => 'page-home',
    'intro'      => true,                     // play the preloader once per session
    'styles'     => ['home.css'],
];
$page = seo_page($page, (array) Content::get('home.seo', []));

// Which sections are shown, and in which order (admin panel › Homepage). The hero is always first: it carries the page title.
$sections = page_sections(Content::get('home.sections', []), HOME_SECTIONS);

include MG_ROOT . '/includes/partials/head.php';

component('preloader');
component('cursor');
component('header', ['active' => 'home']);
?>
<main id="main">
<?php
component('hero');
if (!in_array('statement', $sections, true)) {
    echo '<span id="intro"></span>';           // target of the hero's "Scroll" link
}
foreach ($sections as $section) {
    component($section);
}
?>
</main>
<?php
component('footer');
include MG_ROOT . '/includes/partials/foot.php';
