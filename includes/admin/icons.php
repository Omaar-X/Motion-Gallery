<?php
/** Outline icons of the owner panel, once per page. Use: <svg class="i"><use href="#i-name"/></svg> */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$icons = [
    'grid'     => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
    'images'   => '<rect x="3.5" y="6.5" width="14" height="14" rx="2"/><path d="M7.5 3.5h11a2 2 0 0 1 2 2v11M3.5 17l4-4 4 4 2.5-2.5 3.5 3.5"/><circle cx="12.8" cy="11" r="1.2"/>',
    'frame'    => '<path d="M4 7h16v13H4zM8 7l4-3.5L16 7"/><path d="M7.5 16.5l3-3 2.5 2.5 1.5-1.5 2 2"/>',
    'layers'   => '<path d="M12 3.5l8.5 4.5L12 12.5 3.5 8zM3.5 12l8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5"/>',
    'home'     => '<path d="M4 11l8-7 8 7v9h-5.5v-5.5h-5V20H4z"/>',
    'text'     => '<path d="M5 5h14M5 9.7h14M5 14.3h9M5 19h6"/>',
    'mail'     => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
    'palette'  => '<path d="M12 3.5a8.5 8.5 0 1 0 0 17c1.3 0 1.8-.9 1.5-1.9-.4-1.400.500-2.600 1.900-2.600H17a3.500 3.500 0 0 0 3.500-3.500c0-5-3.800-9-8.500-9z"/><circle cx="8" cy="10.500" r=".9"/><circle cx="12" cy="7.800" r=".9"/><circle cx="16" cy="10.500" r=".9"/>',
    'badge'    => '<circle cx="12" cy="12" r="8.500"/><path d="M8 15.500v-7l4 4.500 4-4.500v7"/>',
    'motion'   => '<path d="M3.500 8h9M3.500 12h6M3.500 16h9"/><circle cx="16.500" cy="12" r="4"/>',
    'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'footer'   => '<rect x="3.500" y="4.500" width="17" height="15" rx="2"/><path d="M3.500 14.500h17"/>',
    'search'   => '<circle cx="10.800" cy="10.800" r="6.300"/><path d="M15.500 15.500l5 5"/>',
    'archive'  => '<rect x="3.500" y="4.500" width="17" height="4.500" rx="1"/><path d="M5 9v10.500h14V9M10 13h4"/>',
    'user'     => '<circle cx="12" cy="8.200" r="4"/><path d="M4.500 20.500c.6-4 3.600-6 7.500-6s6.900 2 7.500 6"/>',
    'settings' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'logout'   => '<path d="M14 4.500H5.500v15H14M10 12h10.500M17 8.500l3.500 3.500-3.500 3.500"/>',
    'fold'     => '<path d="M13 6.500L7.500 12l5.500 5.500M18.500 6.500L13 12l5.500 5.500"/>',
    'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
    'upload'   => '<path d="M12 16V4.500M7.500 9L12 4.500 16.500 9M4.500 15.500v4h15v-4"/>',
    'download' => '<path d="M12 4.500V16M7.500 11.500L12 16l4.500-4.500M4.500 19.500h15"/>',
    'external' => '<path d="M13.500 4.500h6v6M19.500 4.500L11 13M9.500 5.500h-5v14h14v-5"/>',
    'plus'     => '<path d="M12 5v14M5 12h14"/>',
    'trash'    => '<path d="M4.500 7h15M9.500 7V4.500h5V7M6.500 7l1 13h9l1-13M10 11v5.500M14 11v5.500"/>',
    'edit'     => '<path d="M4.500 19.500l1-4.500L16 4.500l3.500 3.500L9 18.500z"/>',
    'grip'     => '<path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" stroke-width="2.600"/>',
    'chevron'  => '<path d="M7 10l5 5 5-5"/>',
    'eye'      => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="2.800"/>',
    'eye-off'  => '<path d="M4 4l16 16M9.900 5.800A9 9 0 0 1 12 5.500c6 0 9.500 6.500 9.500 6.500a17 17 0 0 1-3 3.700M6.300 7.700A16.500 16.500 0 0 0 2.500 12S6 18.500 12 18.500a9 9 0 0 0 3.900-.9"/>',
    'star'     => '<path d="M12 4l2.500 5.200 5.700.8-4.100 4 1 5.700L12 17l-5.100 2.700 1-5.700-4.100-4 5.700-.8z"/>',
    'check'    => '<path d="M5 12.500l4.500 4.500L19 7.500"/>',
    'refresh'  => '<path d="M19.500 12a7.500 7.500 0 1 1-2.200-5.300L19.500 9M19.500 4.500V9H15"/>',
    'list'     => '<path d="M8.500 6.500h11M8.500 12h11M8.500 17.500h11M4.500 6.500h.01M4.500 12h.01M4.500 17.500h.01"/>',
    'swap'     => '<path d="M4.500 8.500h14M15 5l3.500 3.500L15 12M19.500 15.500h-14M9 12l-3.500 3.500L9 19"/>',
    'clock'    => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
    'disk'     => '<ellipse cx="12" cy="6.500" rx="7.500" ry="3"/><path d="M4.500 6.500v11c0 1.700 3.400 3 7.500 3s7.500-1.300 7.500-3v-11M4.500 12c0 1.700 3.400 3 7.500 3s7.500-1.300 7.500-3"/>',
    'phone'    => '<rect x="7" y="3.500" width="10" height="17" rx="2"/><path d="M11 17.500h2"/>',
    'desktop'  => '<rect x="3.500" y="4.500" width="17" height="11.500" rx="1.500"/><path d="M9 20h6M12 16v4"/>',
    'tag'      => '<path d="M4.500 4.500h7l8 8-7 7-8-8z"/><circle cx="8.500" cy="8.500" r="1.200"/>',
];
echo '<svg xmlns="http://www.w3.org/2000/svg" class="sprite" aria-hidden="true">';
foreach ($icons as $id => $shape) {
    echo '<symbol id="i-' . $id . '" viewBox="0 0 24 24">' . $shape . '</symbol>';
}
echo '</svg>';
