<?php
/** zenX homepage. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
require_once $template->get_template_dir('jns_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_home_polish.php';

// Category tiles (real top categories + flooring children highlights)
$jns_tiles = [];
foreach (jns_nav_items_visible() as $jns_tile) { if ((int)$jns_tile[1] > 0) $jns_tiles[] = [$jns_tile[0], (int)$jns_tile[1]]; if (count($jns_tiles) >= 8) break; }
$jns_tile_images = [];
foreach ($jns_tiles as [$label, $cid]) {
    $r = $db->Execute("SELECT categories_image FROM " . TABLE_CATEGORIES . " WHERE categories_id = " . (int)$cid . " LIMIT 1");
    $jns_tile_images[$cid] = (!$r->EOF && !empty($r->fields['categories_image'])) ? DIR_WS_IMAGES . $r->fields['categories_image'] : '';
}
// Featured / specials / new (real products; "new" by date_added is bulk-rebuild noise, so cap + label honestly)
$jns_featured_ids = [];
$r = $db->Execute("SELECT f.products_id FROM " . TABLE_FEATURED . " f JOIN " . TABLE_PRODUCTS . " p ON p.products_id = f.products_id
    WHERE f.status = 1 AND p.products_status = 1 ORDER BY f.featured_id DESC LIMIT 8");
while (!$r->EOF) { $jns_featured_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$jns_special_ids = [];
$r = $db->Execute("SELECT s.products_id FROM " . TABLE_SPECIALS . " s JOIN " . TABLE_PRODUCTS . " p ON p.products_id = s.products_id
    WHERE s.status = 1 AND p.products_status = 1 ORDER BY s.specials_id DESC LIMIT 8");
while (!$r->EOF) { $jns_special_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$jns_new_ids = [];
$r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS . " WHERE products_status = 1 AND products_image IS NOT NULL AND products_image <> ''
    ORDER BY products_date_added DESC, products_id DESC LIMIT 8");
while (!$r->EOF) { $jns_new_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
// Homepage brand logo scroller (bottom): featured manufacturers by default,
// or all brands featured-first. Settings: Template Settings > Brands.
$jns_brands = [];
$jns_home_brands_enabled = jns_tpl_enabled('JNS_TPL_HOME_BRANDS_ENABLED', true);
$jns_home_brands_source = jns_tpl_setting('JNS_TPL_HOME_BRANDS_SOURCE', 'featured') === 'all' ? 'all' : 'featured';
$jns_home_brands_autoscroll = jns_tpl_enabled('JNS_TPL_HOME_BRANDS_AUTOSCROLL', true);
$jns_home_brands_speed = max(5, min(120, (int)jns_tpl_setting('JNS_TPL_HOME_BRANDS_SPEED', '40')));
$jns_home_brands_limit = max(4, min(200, (int)jns_tpl_setting('JNS_TPL_HOME_BRANDS_LIMIT', '52')));
if ($jns_home_brands_enabled) {
    $r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured, COUNT(p.products_id) AS n
        FROM " . TABLE_MANUFACTURERS . " m
        LEFT JOIN " . TABLE_PRODUCTS . " p ON p.manufacturers_id = m.manufacturers_id AND p.products_status = 1
        " . ($jns_home_brands_source === 'featured' ? "WHERE m.featured = 1 AND m.manufacturers_id NOT IN (116, 89)" : "WHERE m.manufacturers_id NOT IN (116, 89)") . "
        GROUP BY m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured
        HAVING n > 0 ORDER BY m.featured DESC, m.manufacturers_name LIMIT " . $jns_home_brands_limit);
    while (!$r->EOF) { $jns_brands[] = $r->fields; $r->MoveNext(); }
}
?>
<?php $jns_home_hero_html = jns_home_hero_html(); ?>
<?php if ($jns_home_hero_html !== '') { echo $jns_home_hero_html; } else { ?>
<section class="jns-hero p-4 p-lg-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-12 col-lg-8">
      <h1 class="display-6">Welcome to <?= jns_e(jns_store_name()) ?></h1>
      <p class="lead mb-3">Shop our products and services, or contact us for help choosing the right option.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light btn-lg fw-semibold" href="<?= jns_e(HTTP_SERVER . DIR_WS_CATALOG) ?>">Shop Now</a>
        <?= jns_phone_link_html('Call ' . jns_store_phone()) ?>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="bg-white text-dark rounded-3 p-3">
        <h2 class="h6 text-uppercase text-muted"><?= jns_e(jns_label('JNS_TPL_LABEL_VISIT_HEADING', 'Visit Us')) ?></h2>
        <p class="mb-1 fw-semibold"><?= jns_e(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')) ?></p>
        <p class="mb-0 small"><?= jns_e(jns_tpl_setting('JNS_TPL_HEADER_HOURS', '')) ?></p>
      </div>
    </div>
  </div>
</section>
<?php } ?>

<?= jns_sale_countdown_html() ?>

<section aria-labelledby="jnsShopCat" class="mb-5">
  <h2 id="jnsShopCat" class="h3 fw-bold mb-3">Shop by Category</h2>
  <?php
  $jns_tile_items = [];
  foreach ($jns_tiles as [$label, $cid]) {
      ob_start(); ?>
    <div class="col">
      <a class="jns-tile d-block text-decoration-none text-dark" href="<?= jns_e(jns_category_url($cid)) ?>">
        <span class="jns-tile-img">
          <?php if ($jns_tile_images[$cid]) { ?><img src="<?= jns_e($jns_tile_images[$cid]) ?>" alt="" loading="lazy"><?php }
                else { ?><span class="jns-tile-fallback" aria-hidden="true"><?= jns_e(substr($label, 0, 1)) ?></span><?php } ?>
        </span>
        <span class="d-block p-3 fw-semibold"><?= jns_e($label) ?></span>
      </a>
    </div>
  <?php $jns_tile_items[] = ob_get_clean(); }
  if (jns_home_layout('JNS_TPL_HOME_CATEGORY_LAYOUT') === 'carousel') {
      echo jns_carousel_html($jns_tile_items, 'Shop by Category', 'categories');
  } else {
      echo '<div class="row row-cols-2 row-cols-md-4 g-3">' . implode('', $jns_tile_items) . '</div>';
  } ?>
</section>

<?= jns_shop_by_room_html() ?>

<?php if ($jns_featured_ids) { ?>
<section aria-labelledby="jnsFeatured" class="mb-5">
  <h2 id="jnsFeatured" class="h3 fw-bold mb-3">Featured Products</h2>
  <?= jns_home_products_html(jns_product_rows($jns_featured_ids), 'JNS_TPL_HOME_FEATURED_LAYOUT', 'Featured Products') ?>
</section>
<?php } ?>

<?php if ($jns_special_ids) { ?>
<section aria-labelledby="jnsSpecials" class="mb-5">
  <div class="d-flex justify-content-between align-items-baseline">
    <h2 id="jnsSpecials" class="h3 fw-bold mb-3">Specials</h2>
    <a href="<?= zen_href_link(FILENAME_SPECIALS) ?>">View all specials</a>
  </div>
  <?= jns_home_products_html(jns_product_rows($jns_special_ids), 'JNS_TPL_HOME_SPECIALS_LAYOUT', 'Specials') ?>
</section>
<?php } ?>

<section aria-labelledby="jnsNew" class="mb-5">
  <h2 id="jnsNew" class="h3 fw-bold mb-3">New Arrivals</h2>
  <?= jns_home_products_html(jns_product_rows($jns_new_ids), 'JNS_TPL_HOME_NEW_LAYOUT', 'New Arrivals') ?>
</section>

<?= jns_best_sellers_html() ?>

<?= jns_recently_viewed_html() ?>

<?= jns_testimonials_html() ?>

<?php
// Homepage Google reviews: real cached Google reviews only; hides itself
// when none are available. Display style is selected in Template Settings.
echo jns_google_reviews_section_html();
?>

<?php
// Download Our Catalog homepage section is OFF by default (the store owner,
// 2026-12-10): the catalog lives on its own page, linked only from the
// top Resources dropdown. Settings: Template Settings > Catalog Downloads.
require_once $template->get_template_dir('jns_catalog_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_catalog_downloads.php';
if (jns_catalog_enabled() && jns_catalog_homepage_enabled()) {
    $jns_catalog_heading_level = 2;
    require $template->get_template_dir('jns_catalog_downloads_section.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_catalog_downloads_section.php';
}
?>
<?php if ($jns_brands) { ?>
<section aria-labelledby="jnsBrands" class="jns-brand-scroller-section mb-4">
  <div class="d-flex justify-content-between align-items-baseline gap-3">
    <h2 id="jnsBrands" class="h3 fw-bold mb-3">Shop by Brand</h2>
    <a href="<?= zen_href_link('brands') ?>">All brands</a>
  </div>
  <div class="jns-brand-scroller" data-jns-brand-scroller
       data-autoscroll="<?= $jns_home_brands_autoscroll ? '1' : '0' ?>"
       data-speed="<?= $jns_home_brands_speed ?>">
    <button type="button" class="jns-brand-scroller-btn" data-jns-brand-prev aria-label="Scroll brands left">&#8249;</button>
    <div class="jns-brand-scroller-track" data-jns-brand-track tabindex="0" role="region" aria-label="Brand logos">
      <?php foreach ($jns_brands as $b) { ?>
      <a class="jns-brand-logo-card" href="<?= zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . (int)$b['manufacturers_id']) ?>"
         aria-label="Shop <?= jns_e($b['manufacturers_name']) ?>">
        <?php if (!empty($b['manufacturers_image'])) { ?>
        <img src="<?= jns_e(DIR_WS_IMAGES . $b['manufacturers_image']) ?>" alt="<?= jns_e($b['manufacturers_name']) ?> logo" loading="lazy">
        <?php } else { ?>
        <span class="jns-brand-logo-fallback"><?= jns_e($b['manufacturers_name']) ?></span>
        <?php } ?>
        <span class="jns-brand-logo-name"><?= jns_e($b['manufacturers_name']) ?></span>
      </a>
      <?php } ?>
    </div>
    <button type="button" class="jns-brand-scroller-btn" data-jns-brand-next aria-label="Scroll brands right">&#8250;</button>
  </div>
</section>
<?php } ?>

<?php if (jns_tpl_enabled('JNS_TPL_MAP_ON_HOMEPAGE', false)) { ?>
<section aria-labelledby="jnsVisit" class="mb-4"><h2 id="jnsVisit" class="h3 fw-bold mb-3"><?= jns_e(jns_label('JNS_TPL_LABEL_VISIT_HEADING', 'Visit Us')) ?></h2><?= jns_tpl_map_html() ?></section>
<?php } ?>
