<?php
/**
 * Reusable section heading.
 * Vars: $eyebrow, $title (supports *accent*), $text, $tag (h2 default), $class
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$tag   = pick($tag ?? 'h2', ['h1', 'h2', 'h3'], 'h2');
$class = isset($class) ? ' ' . $class : '';
?>
<header class="section-heading<?= e($class) ?>">
  <?php if (!empty($eyebrow)): ?>
    <p class="eyebrow" data-reveal><?= e(numbered($eyebrow)) ?></p>
  <?php endif; ?>
  <<?= $tag ?> class="section-heading__title display-md" data-split="words"><?= rich($title ?? '') ?></<?= $tag ?>>
  <?php if (!empty($text)): ?>
    <p class="section-heading__text lede" data-reveal><?= e($text) ?></p>
  <?php endif; ?>
</header>
