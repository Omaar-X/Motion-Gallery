<?php
/** Small bar for the signed-in owner while previewing drafts. Printed by foot.php in preview mode only. */
declare(strict_types=1);

defined('MG_ROOT') or exit;
?>
<div class="preview-bar" role="status" style="position:fixed;left:50%;bottom:14px;transform:translateX(-50%);z-index:99;display:flex;gap:14px;align-items:center;max-width:calc(100vw - 24px);padding:9px 10px 9px 18px;border:1px solid var(--line-strong);border-radius:999px;background:rgba(17,15,13,.96);color:var(--fg);font:500 13px/1.3 var(--font-ui);white-space:nowrap">
  <span><b style="color:var(--amber-soft);font-weight:500">Preview</b>&ensp;drafts visible to you only</span>
  <a href="<?= e(url('admin/preview.php') . '?off=1') ?>" data-no-transition style="padding:7px 14px;border-radius:999px;background:var(--amber);color:var(--ink-950)">Exit</a>
</div>
