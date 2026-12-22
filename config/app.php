<?php
/**
 * MOTION GALLERY — application configuration.
 *
 * Do NOT put secrets in this file. Create config/local.php (git-ignored,
 * same array shape) to override values per environment. It is merged on top
 * of the defaults below.
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$config = [
    // 'auto' => local when served from localhost / php -S, otherwise production.
    'env'      => 'auto',
    'timezone' => 'Asia/Dhaka',

    // Leave null to auto-detect (works in the web root and in sub-folders).
    'base_path' => null,
    // Leave null to build the absolute URL from the current request.
    'site_url'  => null,

    'paths' => [
        'data'    => MG_ROOT . '/data',
        'uploads' => MG_ROOT . '/uploads',
        'assets'  => MG_ROOT . '/assets',
        // Private folder (owner account, drafts, originals, backups). null => next to the website folder, see includes/classes/Vault.php.
        'private' => null,
    ],

    'assets' => [
        // 'local' => GSAP + ScrollTrigger are served from assets/vendor/ (self-hosted, default).
        // 'cdn'   => load GSAP from jsDelivr, fall back to assets/vendor/ automatically.
        'gsap_source'  => 'local',
        'gsap_version' => '3.13.0',
        'cdn_host'     => 'https://cdn.jsdelivr.net',
    ],

    // Fonts are self-hosted in assets/fonts (declared in assets/css/fonts.css).
    // 'preload' lists the files needed for the first paint (hero + body + first headings).
    'fonts' => [
        'preload' => [
            'BodoniModa-latin-opsz-normal.woff2',
            'CormorantGaramond-latin-wght-normal.woff2',
            'DMSans-latin-wght-normal.woff2',
        ],
    ],

    'security' => [
        'csp_enabled' => true,
        'hsts'        => false, // enable once the site is served over HTTPS only
    ],

    // Routes that belong to later build phases. They show a friendly
    // "coming soon" page instead of a hard 404 while the site is being built.
    // (Gallery, Collections, About and Contact are real pages since Phase 02.)
    'planned_routes' => [
        'exhibitions', 'journal', 'services',
    ],
];

$local = __DIR__ . '/local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;

