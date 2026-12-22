<?php
/**
 * Fixed ivory header (transparent over the homepage photograph until the visitor scrolls; wordmark left, navigation centred, search right) + full-screen mobile menu + search button (opens the search panel; a plain link to /search without JS).
 * Vars: $active (navigation.json "key" of the current page; collection pages use "collections")
 */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$nav    = Content::load('navigation');
$items  = real_items($nav['primary'] ?? []);
$cta    = ($nav['cta']['visible'] ?? true) !== false && trim((string) ($nav['cta']['label'] ?? '')) !== '' ? $nav['cta'] : null;
$site   = site_info();
$active = (string) ($active ?? '');
$search = ($nav['search']['visible'] ?? true) !== false;
?>
<header class="site-header is-pre" data-header>
  <div class="site-header__inner">
    <?php component('brand', ['class' => 'site-header__brand']); ?>

    <nav class="primary-nav" aria-label="Primary">
      <ul class="primary-nav__list">
        <?php foreach ($items as $item):
            $isActive = $active !== '' && ($item['key'] ?? '') === $active; ?>
          <li>
            <a class="primary-nav__link<?= $isActive ? ' is-active' : '' ?>" href="<?= e(safe_href($item['href'] ?? '/')) ?>"
               data-transition data-curtain-title="<?= e($item['label'] ?? '') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
              <span><?= e($item['label'] ?? '') ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <?php if ($search): ?>
      <a class="search-toggle" href="<?= e(url('search')) ?>" data-search-open aria-haspopup="dialog" aria-controls="search-panel"<?= $active === 'search' ? ' aria-current="page"' : '' ?>
         title="Search (press /)">
        <?= icon('search') ?><span class="sr-only">Search</span>
      </a>
    <?php endif; ?>

    <?php if (is_array($cta)): ?>
      <a class="btn btn--ghost btn--sm site-header__cta" href="<?= e(safe_href($cta['href'] ?? '/contact')) ?>" data-magnetic
         data-curtain-title="<?= e($cta['label'] ?? '') ?>">
        <span class="btn__label"><?= e($cta['label'] ?? 'Enquire') ?></span>
      </a>
    <?php endif; ?>

    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" data-menu-toggle>
      <span class="menu-toggle__bars" aria-hidden="true"><i></i><i></i></span>
      <span class="sr-only">Menu</span>
    </button>
  </div>
</header>

<div class="mobile-menu" id="mobile-menu" data-mobile-menu aria-label="Menu" role="dialog" aria-modal="true" inert>
  <div class="mobile-menu__inner">
    <ul class="mobile-menu__list">
      <?php foreach ($items as $i => $item):
          $isActive = $active !== '' && ($item['key'] ?? '') === $active; ?>
        <li style="--i:<?= (int) $i ?>">
          <a class="mobile-menu__link<?= $isActive ? ' is-active' : '' ?>" href="<?= e(safe_href($item['href'] ?? '/')) ?>" data-menu-link
             data-curtain-title="<?= e($item['label'] ?? '') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
            
            <span class="mobile-menu__text"><?= e($item['label'] ?? '') ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="mobile-menu__foot">
      <?php if (!empty($site['email'])): ?>
        <a class="link-underline" href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a>
      <?php endif; ?>
      <p class="muted"><?= e($site['location'] ?? '') ?></p>
    </div>
  </div>
</div>
<?php if ($search) { component('search-panel', ['placeholder' => (string) ($nav['search']['placeholder'] ?? '')]); } ?>
