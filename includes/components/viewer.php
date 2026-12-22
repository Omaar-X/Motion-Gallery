<?php
/**
 * Fullscreen image viewer (markup + data). Behaviour: assets/js/modules/viewer.js, styles: assets/css/viewer.css.
 * Vars: $images (published Catalog images of this page, in display order), $open (id to open on arrival or ''),
 *       $home + $title (URL and page title to fall back to when an image that was opened directly is closed)
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$data = array_map([Catalog::class, 'publicImage'], array_values((array) ($images ?? [])));
$btn  = static function (string $action, string $icon, string $label, string $class = '', string $attrs = ''): string {
    return '<button class="viewer__btn' . ($class !== '' ? ' ' . $class : '') . '" type="button" data-v="' . $action . '" aria-label="' . e($label)
        . '" title="' . e($label) . '"' . ($attrs !== '' ? ' ' . $attrs : '') . '>' . $icon . '</button>';
};
?>
<div class="viewer" data-viewer data-open="<?= e($open ?? '') ?>" data-home="<?= e($home ?? '') ?>" data-title="<?= e($title ?? '') ?>" role="dialog" aria-modal="true" aria-label="Image viewer" tabindex="-1" hidden>
  <div class="viewer__bg" data-v-bg></div>
  <div class="viewer__stage" data-v-stage></div>

  <div class="viewer__status" data-v-status hidden>
    <p data-v-status-text>This image could not be loaded.</p>
    <button class="viewer__text-btn" type="button" data-v="retry">Try again</button>
  </div>
  <div class="viewer__loading" data-v-loading aria-hidden="true"></div>

  <div class="viewer__ui viewer__top" data-v-ui>
    <p class="viewer__counter" aria-hidden="true"><span class="viewer__count" data-v-count>01</span><i></i><span data-v-total>01</span></p>
    <div class="viewer__tools" role="toolbar" aria-label="Viewer tools">
      <div class="viewer__zoom viewer__wide">
        <?= $btn('zoom-out', icon('minus'), 'Zoom out') ?>
        <?= $btn('fit', '<span data-v-zoom>Fit</span>', 'Fit to screen', 'viewer__btn--text') ?>
        <?= $btn('zoom-in', icon('plus'), 'Zoom in') ?>
        <?= $btn('actual', '<span>1:1</span>', 'Actual size', 'viewer__btn--text') ?>
      </div>
      <?= $btn('fullscreen', icon('fullscreen'), 'Browser fullscreen (F)', 'viewer__wide', 'aria-pressed="false"') ?>
      <?= $btn('immersive', icon('eye-off'), 'Immersive mode: hide the interface (H)') ?>
      <div class="viewer__share">
        <?= $btn('share', icon('share'), 'Share', '', 'aria-expanded="false" aria-controls="viewer-share"') ?>
        <div class="viewer__pop" id="viewer-share" data-v-share hidden>
          <button type="button" data-v="copy"><?= icon('link') ?><span>Copy link</span></button>
          <button type="button" data-v="native" hidden><?= icon('share') ?><span>Share…</span></button>
        </div>
      </div>
      <?= $btn('info', icon('info'), 'Image information (I)', '', 'aria-expanded="false" aria-controls="viewer-info"') ?>
      <?= $btn('close', icon('close'), 'Close viewer (Esc)', 'viewer__btn--close') ?>
    </div>
  </div>

  <?= $btn('prev', icon('arrow-left'), 'Previous image', 'viewer__side viewer__side--prev viewer__wide', 'data-v-nav data-v-ui') ?>
  <?= $btn('next', icon('arrow-right'), 'Next image', 'viewer__side viewer__side--next viewer__wide', 'data-v-nav data-v-ui') ?>

  <div class="viewer__ui viewer__bottom" data-v-ui data-v-bottom>
    <div class="viewer__bar">
      <div class="viewer__caption" data-v-caption>
        <p class="viewer__title" data-v-title></p>
        <p class="viewer__meta" data-v-meta></p>
        <p class="viewer__desc" data-v-desc></p>
      </div>
      <div class="viewer__controls" role="toolbar" aria-label="Slideshow and thumbnails">
        <?= $btn('prev', icon('arrow-left'), 'Previous image', 'viewer__narrow', 'data-v-nav') ?>
        <?= $btn('film', icon('film'), 'Show or hide thumbnails', '', 'data-v-nav aria-pressed="false" aria-controls="viewer-film"') ?>
        <?= $btn('interval', '<span data-v-interval>5s</span>', 'Slideshow speed: 5 seconds', 'viewer__btn--text', 'data-v-nav') ?>
        <?= $btn('play', icon('play', 'icon viewer__i-play') . icon('pause', 'icon viewer__i-pause'), 'Play slideshow (Space)', 'viewer__btn--play', 'data-v-nav aria-pressed="false"') ?>
        <?= $btn('loop', icon('loop'), 'Repeat slideshow', '', 'data-v-nav aria-pressed="false"') ?>
        <?= $btn('zoom-toggle', icon('zoom'), 'Zoom (Z)', 'viewer__narrow', 'aria-pressed="false"') ?>
        <?= $btn('next', icon('arrow-right'), 'Next image', 'viewer__narrow', 'data-v-nav') ?>
      </div>
    </div>
    <div class="viewer__film" id="viewer-film" data-v-film role="group" aria-label="Thumbnails" hidden></div>
  </div>

  <div class="viewer__progress" data-v-progress aria-hidden="true"><i></i></div>

  <aside class="viewer__info" id="viewer-info" data-v-info data-v-ui aria-label="Image information" hidden>
    <span class="viewer__grip" aria-hidden="true"></span>
    <?= $btn('info-close', icon('close'), 'Close information', 'viewer__info-close') ?>
    <div class="viewer__info-body" data-v-info-body tabindex="0" role="region" aria-label="Details"></div>
  </aside>

  <p class="viewer__toast" data-v-toast role="status"></p>
  <p class="sr-only" data-v-live aria-live="polite"></p>
  <script type="application/json" nonce="<?= e(csp_nonce()) ?>" data-v-data><?= json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</div>
