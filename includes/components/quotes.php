<?php
/** Quotes. Vars: $quotes (heading, items; default: home.json › quotes). Entries marked "demo" never appear on the live site. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$q     = (array) ($quotes ?? Content::get('home.quotes', []));
$items = real_items($q['items'] ?? []);
if ($items === []) {
    return;
}
?>
<section class="quotes section section--tight" aria-labelledby="quotes-title">
  <div class="container">
    <h2 class="eyebrow quotes__title" id="quotes-title" data-reveal><?= plain($q['heading'] ?? 'Kind words') ?></h2>
    <ul class="quotes__grid">
      <?php foreach ($items as $i => $item): ?>
        <li class="quote" data-reveal>
          <span class="quote__mark" aria-hidden="true">&ldquo;</span>
          <blockquote class="quote__text"><p><?= e($item['text'] ?? '') ?></p></blockquote>
          <p class="quote__by"><strong><?= e($item['author'] ?? '') ?></strong><span><?= e($item['role'] ?? '') ?></span></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
