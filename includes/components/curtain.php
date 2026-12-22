<?php
/**
 * Page-transition curtain. Hidden by default; head.php's inline script adds html.is-entering when the
 * visitor arrived through an internal link, so the new page starts covered and then lifts (transitions.js).
 * Vars: $label (destination page name, shown while covered)
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;
?>
<div class="curtain" data-curtain aria-hidden="true">
  <div class="curtain__inner">
    <svg class="curtain__mark" viewBox="0 0 40 40" fill="none" focusable="false">
      <circle cx="24" cy="20" r="11.5" stroke="currentColor" stroke-width="1"/>
      <circle cx="24" cy="20" r="4" fill="var(--amber)"/>
      <path d="M2 14h10M0 20h8M3 26h9" stroke="currentColor" stroke-width="1" stroke-linecap="round"/>
    </svg>
    <p class="curtain__label" data-curtain-label><?= e($label ?? '') ?></p>
  </div>
</div>