<?php
/** /robots.txt — always names the sitemap of the saved domain. "Hide from search engines" in Website Settings closes the whole site. */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

Preview::off();
if (!headers_sent()) {
    header('Content-Type: text/plain; charset=utf-8');
}
echo "User-agent: *\n";
echo empty(Content::load('site')['noindex']) ? "Allow: /\nDisallow: /admin/\n\nSitemap: " . public_url() . "/sitemap.xml\n" : "Disallow: /\n";
