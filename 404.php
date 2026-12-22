<?php
/**
 * 404 page. Also acts as the "coming soon" page for routes that belong to
 * later build phases (see config/app.php › planned_routes).
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$requested = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
$base      = trim(base_path(), '/');
if ($base !== '' && str_starts_with($requested, $base)) {
    $requested = trim(substr($requested, strlen($base)), '/');
}
$first     = strtolower(explode('/', $requested)[0] ?? '');
$planned   = $first !== '' && in_array($first, (array) Config::get('planned_routes', []), true);

if (!headers_sent()) {
    http_response_code($planned ? 200 : 404);
}

$page = [
    'title'      => $planned ? 'Coming soon' : 'Page not found',
    'path'       => '/' . $requested,
    'body_class' => 'page-error',
    'noindex'    => true,
];

include MG_ROOT . '/includes/partials/head.php';
component('cursor');
component('header', ['active' => '']);
?>
<main id="main" class="error-page">
  <div class="container error-page__inner">
    <p class="eyebrow"><?= $planned ? 'In production' : 'Error 404' ?></p>
    <h1 class="display-xl">
      <?= $planned ? 'This frame is <em>still developing.</em>' : 'Lost in the <em>dark room.</em>' ?>
    </h1>
    <p class="lede">
      <?= $planned
        ? 'This page is part of an upcoming build phase of Motion Gallery. The homepage is ready to explore.'
        : 'The page you are looking for has moved, or never existed.' ?>
    </p>
    <a class="btn btn--primary" href="<?= e(url('/')) ?>" data-magnetic>
      <span class="btn__label">Back to the gallery</span><?= icon('arrow-right', 'icon btn__icon') ?>
    </a>
  </div>
</main>
<?php
component('footer');
include MG_ROOT . '/includes/partials/foot.php';
