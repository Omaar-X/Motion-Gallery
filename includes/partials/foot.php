<?php
/** Closing scripts + </body></html>. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$gsapSource  = (string) Config::get('assets.gsap_source', 'cdn');
$gsapVersion = (string) Config::get('assets.gsap_version', '3.13.0');
$cdnHost     = rtrim((string) Config::get('assets.cdn_host', 'https://cdn.jsdelivr.net'), '/');
?>
<?php if (Preview::active()) { component('preview-bar'); } ?>
<?php if ($gsapSource === 'local'): ?>
<script src="<?= e(asset('vendor/gsap.min.js')) ?>" defer></script>
<script src="<?= e(asset('vendor/ScrollTrigger.min.js')) ?>" defer></script>
<?php elseif ($gsapSource === 'cdn'): ?>
<script src="<?= e($cdnHost . '/npm/gsap@' . $gsapVersion . '/dist/gsap.min.js') ?>" defer></script>
<script src="<?= e($cdnHost . '/npm/gsap@' . $gsapVersion . '/dist/ScrollTrigger.min.js') ?>" defer></script>
<?php endif; ?>
<script type="module" src="<?= e(asset('js/main.js')) ?>"></script>
</body>
</html>
