<?php
/**
 * Static version of one image for /image/<id>. Only visible when the fullscreen viewer cannot run
 * (JavaScript off or failed), so a shared link always shows the photograph.
 * Vars: $item (Catalog image), $images (ordered list the image belongs to), $back (url of that page)
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$info  = Catalog::publicImage($item);
$files = Catalog::sources($item);
$name  = $info['title'] ?? 'Photograph ' . $item['id'];
$ids   = array_column($images, 'id');
$at    = (int) array_search($item['id'], $ids, true);
$n     = count($ids);
$q     = ($_SERVER['QUERY_STRING'] ?? '') !== '' && isset($_GET['from']) ? '?from=collection' : '';
?>
<section class="single container" aria-label="<?= e($name) ?>">
  <figure class="single__figure" style="--ratio-n:<?= e($info['ratio']) ?>">
    <?php if ($files !== []): $best = $files[count($files) - 1]; ?>
      <img class="single__img" src="<?= e(image_url($best['path'])) ?>" width="<?= $best['w'] ?>" height="<?= $best['h'] ?>" alt="<?= e($info['alt'] ?? $name) ?>">
    <?php else: ?>
      <div class="single__img"><?= media($item, ['alt' => $name]) ?></div>
    <?php endif; ?>
    <figcaption class="single__cap">
      <h2 class="single__title"><?= e($name) ?></h2>
      <?php foreach (['artist', 'description'] as $key): if (isset($info[$key])): ?><p><?= e($info[$key]) ?></p><?php endif; endforeach; ?>
      <p class="single__links">
        <?php if ($n > 1): ?>
          <a class="link-underline" href="<?= e(url('image/' . $ids[($at - 1 + $n) % $n]) . $q) ?>">Previous</a>
          <a class="link-underline" href="<?= e(url('image/' . $ids[($at + 1) % $n]) . $q) ?>">Next</a>
        <?php endif; ?>
        <a class="link-underline" href="<?= e($back) ?>">Back to all images</a>
      </p>
    </figcaption>
  </figure>
</section>
