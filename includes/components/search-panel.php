<?php
/**
 * Full-screen instant search, opened by the search button in the header, "/" or Ctrl+K.
 * Behaviour: assets/js/modules/search.js (results appear while typing; Enter opens /search?q=… with every result).
 * Vars: $placeholder (navigation.json search.placeholder)
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$placeholder = trim((string) ($placeholder ?? '')) ?: 'Search photographs, collections, places …';
?>
<div class="search-panel" id="search-panel" data-search-panel data-index="<?= e(url('search') . '?format=index') ?>"
     role="dialog" aria-modal="true" aria-labelledby="search-panel-label" inert>
  <div class="search-panel__inner">
    <div class="search-panel__head">
      <p class="eyebrow search-panel__label" id="search-panel-label">Search</p>
      <button class="search-panel__close" type="button" data-search-close>
        <span class="search-panel__close-text">Close</span><?= icon('close') ?>
      </button>
    </div>
    <form class="search-panel__form" action="<?= e(url('search')) ?>" method="get" role="search" data-search-form>
      <label class="sr-only" for="search-panel-q">Search the website</label>
      <?= icon('search', 'icon search-panel__icon') ?>
      <input class="search-panel__input" id="search-panel-q" type="search" name="q" placeholder="<?= e($placeholder) ?>"
             maxlength="<?= Search::MAX_QUERY ?>" autocomplete="off" spellcheck="false" enterkeyhint="search"
             role="combobox" aria-expanded="false" aria-controls="search-panel-results" aria-autocomplete="list" data-search-input>
    </form>
    <div class="search-panel__results" id="search-panel-results" data-search-results></div>
    <p class="search-panel__status sr-only" aria-live="polite" data-search-status></p>
    <p class="search-panel__hint" data-search-hint><kbd>Enter</kbd> all results <span aria-hidden="true">·</span> <kbd>↑</kbd><kbd>↓</kbd> choose <span aria-hidden="true">·</span> <kbd>Esc</kbd> close</p>
  </div>
</div>
