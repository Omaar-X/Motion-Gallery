<?php
/** Switch the owner's preview of drafts on (?on=1&to=/page) or off (?off=1). */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
Preview::off();
if (!Auth::check()) {
    header('Location: ' . url('admin/'), true, 303);
    exit;
}
$on = isset($_GET['on']);
$to = is_string($_GET['to'] ?? null) && preg_match('#^/(?![/\\\\])[A-Za-z0-9/_-]*$#', $_GET['to']) ? $_GET['to'] : '/';
Preview::toggle($on);
header('Location: ' . url($on ? $to : 'admin/'), true, 303);
