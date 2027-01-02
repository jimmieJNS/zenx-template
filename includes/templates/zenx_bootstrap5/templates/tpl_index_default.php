<?php
/** zenX homepage. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
require_once $template->get_template_dir('zenx_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_home_polish.php';

// Category tiles (real top categories + flooring children highlights)
$zenx_tiles = [];
foreach (zenx_nav_items_visible() as $zenx_tile) { if ((int)$zenx_tile[1] > 0) $zenx_tiles[] = [$zenx_tile[0], (int)$zenx_tile[1]]; if (count($zenx_tiles) >= 8) break; }
$zenx_tile_images = [];
foreach ($zenx_tiles as [$label, $cid]) {
    $r = $db->Execute("SELECT categories_image FROM " . TABLE_CATEGORIES . " WHERE categories_id = " . (int)$cid . " LIMIT 1");
    $zenx_tile_images[$cid] = (!$r->EOF && !empty($r->fields['categories_image'])) ? DIR_WS_IMAGES . $r->fields['categories_image'] : '';
}
// Featured / specials / new (real products; "new" by date_added is bulk-rebuild noise, so cap + label honestly)
$zenx_featured_ids = [];
$r = $db->Execute("SELECT f.products_id FROM " . TABLE_FEATURED . " f JOIN " . TABLE_PRODUCTS . " p ON p.products_id = f.products_id
    WHERE f.status = 1 AND p.products_status = 1 ORDER BY f.featured_id DESC LIMIT 8");
while (!$r->EOF) { $zenx_featured_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$zenx_special_ids = [];
$r = $db->Execute("SELECT s.products_id FROM " . TABLE_SPECIALS . " s JOIN " . TABLE_PRODUCTS . " p ON p.products_id = s.products_id
    WHERE s.status = 1 AND p.products_status = 1 ORDER BY s.specials_id DESC LIMIT 8");
while (!$r->EOF) { $zenx_special_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$zenx_new_ids = [];
$r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS . " WHERE products_status = 1 AND products_image IS NOT NULL AND products_image <> ''
    ORDER BY products_date_added DESC, products_id DESC LIMIT 8");
while (!$r->EOF) { $zenx_new_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
// Homepage brand logo scroller (bottom): featured manufacturers by default,
// or all brands featured-first. Settings: Template Settings > Brands.
$zenx_brands = [];
$zenx_home_brands_enabled = zenx_tpl_enabled('ZENX_TPL_HOME_BRANDS_ENABLED', true);
$zenx_home_brands_source = zenx_tpl_setting('ZENX_TPL_HOME_BRANDS_SOURCE', 'featured') === 'all' ? 'all' : 'featured';
$zenx_home_brands_autoscroll = zenx_tpl_enabled('ZENX_TPL_HOME_BRANDS_AUTOSCROLL', true);
$zenx_home_brands_speed = max(5, min(120, (int)zenx_tpl_setting('ZENX_TPL_HOME_BRANDS_SPEED', '40')));
$zenx_home_brands_limit = max(4, min(200, (int)zenx_tpl_setting('ZENX_TPL_HOME_BRANDS_LIMIT', '52')));
if ($zenx_home_brands_enabled) {
    $zenx_hidden_brand_ids = array_values(array_filter(array_map('intval',
        explode(',', zenx_tpl_setting('ZENX_TPL_BRANDS_HIDDEN', '')))));
    $zenx_brand_where = [];
    if ($zenx_home_brands_source === 'featured') $zenx_brand_where[] = 'm.featured = 1';
    if ($zenx_hidden_brand_ids) $zenx_brand_where[] = 'm.manufacturers_id NOT IN (' . implode(',', $zenx_hidden_brand_ids) . ')';
    $r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured, COUNT(p.products_id) AS n
        FROM " . TABLE_MANUFACTURERS . " m
        LEFT JOIN " . TABLE_PRODUCTS . " p ON p.manufacturers_id = m.manufacturers_id AND p.products_status = 1
        " . ($zenx_brand_where ? 'WHERE ' . implode(' AND ', $zenx_brand_where) : '') . "
        GROUP BY m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured
        HAVING n > 0 ORDER BY m.featured DESC, m.manufacturers_name LIMIT " . $zenx_home_brands_limit);
    while (!$r->EOF) { $zenx_brands[] = $r->fields; $r->MoveNext(); }
}
?>
<?php $zenx_home_hero_html = zenx_home_hero_html(); ?>
<?php if ($zenx_home_hero_html !== '') { echo $zenx_home_hero_html; } else { ?>
<section class="zenx-hero p-4 p-lg-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-12 col-lg-8">
      <h1 class="display-6">Welcome to <?= zenx_e(zenx_store_name()) ?></h1>
      <p class="lead mb-3">Shop our products and services, or contact us for help choosing the right option.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light btn-lg fw-semibold" href="<?= zenx_e(HTTP_SERVER . DIR_WS_CATALOG) ?>">Shop Now</a>
        <?php if (zenx_call_us_phone() !== '') echo zenx_call_us_phone_link_html('Call ' . zenx_call_us_phone(), 'btn btn-outline-light btn-lg fw-semibold'); ?>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="bg-white text-dark rounded-3 p-3">
        <h2 class="h6 text-uppercase text-muted"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_VISIT_HEADING', 'Visit Us')) ?></h2>
        <p class="mb-1 fw-semibold"><?= zenx_e(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', '')) ?></p>
        <p class="mb-0 small"><?= zenx_e(zenx_tpl_setting('ZENX_TPL_HEADER_HOURS', '')) ?></p>
      </div>
    </div>
  </div>
</section>
<?php } ?>

<?= zenx_sale_countdown_html() ?>

<section aria-labelledby="zenxShopCat" class="mb-5">
  <h2 id="zenxShopCat" class="h3 fw-bold mb-3">Shop by Category</h2>
  <?php
  $zenx_tile_items = [];
  foreach ($zenx_tiles as [$label, $cid]) {
      ob_start(); ?>
    <div class="col">
      <a class="zenx-tile d-block text-decoration-none text-dark" href="<?= zenx_url_e(zenx_category_url($cid)) ?>">
        <span class="zenx-tile-img">
          <?php if ($zenx_tile_images[$cid]) { ?><img src="<?= zenx_e($zenx_tile_images[$cid]) ?>" alt="" loading="lazy"><?php }
                else { ?><span class="zenx-tile-fallback" aria-hidden="true"><?= zenx_e(mb_substr($label, 0, 1)) ?></span><?php } ?>
        </span>
        <span class="d-block p-3 fw-semibold"><?= zenx_e($label) ?></span>
      </a>
    </div>
  <?php $zenx_tile_items[] = ob_get_clean(); }
  if (zenx_home_layout('ZENX_TPL_HOME_CATEGORY_LAYOUT') === 'carousel') {
      echo zenx_carousel_html($zenx_tile_items, 'Shop by Category', 'categories');
  } else {
      echo '<div class="row row-cols-2 row-cols-md-4 g-3">' . implode('', $zenx_tile_items) . '</div>';
  } ?>
</section>

<?= zenx_shop_by_room_html() ?>

<?php if ($zenx_featured_ids) { ?>
<section aria-labelledby="zenxFeatured" class="mb-5">
  <h2 id="zenxFeatured" class="h3 fw-bold mb-3">Featured Products</h2>
  <?= zenx_home_products_html(zenx_product_rows($zenx_featured_ids), 'ZENX_TPL_HOME_FEATURED_LAYOUT', 'Featured Products') ?>
</section>
<?php } ?>

<?php if ($zenx_special_ids) { ?>
<section aria-labelledby="zenxSpecials" class="mb-5">
  <div class="d-flex justify-content-between align-items-baseline">
    <h2 id="zenxSpecials" class="h3 fw-bold mb-3">Specials</h2>
    <a href="<?= zen_href_link(FILENAME_SPECIALS) ?>">View all specials</a>
  </div>
  <?= zenx_home_products_html(zenx_product_rows($zenx_special_ids), 'ZENX_TPL_HOME_SPECIALS_LAYOUT', 'Specials') ?>
</section>
<?php } ?>

<section aria-labelledby="zenxNew" class="mb-5">
  <h2 id="zenxNew" class="h3 fw-bold mb-3">New Arrivals</h2>
  <?= zenx_home_products_html(zenx_product_rows($zenx_new_ids), 'ZENX_TPL_HOME_NEW_LAYOUT', 'New Arrivals') ?>
</section>

<?= zenx_best_sellers_html() ?>

<?= zenx_recently_viewed_html() ?>

<?= zenx_testimonials_html() ?>

<?php
// Homepage Google reviews: real cached Google reviews only; hides itself
// when none are available. Display style is selected in Template Settings.
echo zenx_google_reviews_section_html();
?>

<?php
// Download Our Catalog homepage section is OFF by default, and only
// renders when catalog downloads are explicitly enabled and the catalog
// page/download endpoint are installed. Settings: Template Settings >
// Catalog Downloads.
require_once $template->get_template_dir('zenx_catalog_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_catalog_downloads.php';
if (zenx_catalog_available() && zenx_catalog_homepage_enabled()) {
    $zenx_catalog_heading_level = 2;
    require $template->get_template_dir('zenx_catalog_downloads_section.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_catalog_downloads_section.php';
}
?>
<?php if ($zenx_brands) { ?>
<section aria-labelledby="zenxBrands" class="zenx-brand-scroller-section mb-4">
  <div class="d-flex justify-content-between align-items-baseline gap-3">
    <h2 id="zenxBrands" class="h3 fw-bold mb-3">Shop by Brand</h2>
    <a href="<?= zen_href_link('brands') ?>">All brands</a>
  </div>
  <div class="zenx-brand-scroller" data-zenx-brand-scroller
       data-autoscroll="<?= $zenx_home_brands_autoscroll ? '1' : '0' ?>"
       data-speed="<?= $zenx_home_brands_speed ?>">
    <button type="button" class="zenx-brand-scroller-btn" data-zenx-brand-prev aria-label="Scroll brands left">&#8249;</button>
    <div class="zenx-brand-scroller-track" data-zenx-brand-track tabindex="0" role="region" aria-label="Brand logos">
      <?php foreach ($zenx_brands as $b) { ?>
      <a class="zenx-brand-logo-card" href="<?= zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . (int)$b['manufacturers_id']) ?>"
         aria-label="Shop <?= zenx_e($b['manufacturers_name']) ?>">
        <?php if (!empty($b['manufacturers_image'])) { ?>
        <img src="<?= zenx_e(DIR_WS_IMAGES . $b['manufacturers_image']) ?>" alt="<?= zenx_e($b['manufacturers_name']) ?> logo" loading="lazy">
        <?php } else { ?>
        <span class="zenx-brand-logo-fallback"><?= zenx_e($b['manufacturers_name']) ?></span>
        <?php } ?>
        <span class="zenx-brand-logo-name"><?= zenx_e($b['manufacturers_name']) ?></span>
      </a>
      <?php } ?>
    </div>
    <button type="button" class="zenx-brand-scroller-btn" data-zenx-brand-next aria-label="Scroll brands right">&#8250;</button>
  </div>
</section>
<?php } ?>

<?php if (zenx_tpl_enabled('ZENX_TPL_MAP_ON_HOMEPAGE', false)) { ?>
<section aria-labelledby="zenxVisit" class="mb-4"><h2 id="zenxVisit" class="h3 fw-bold mb-3"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_VISIT_HEADING', 'Visit Us')) ?></h2><?= zenx_tpl_map_html() ?></section>
<?php } ?>
