<?php
/** zenX product listing with left filter (color families, brand, price, availability).
 *  Own query so color filtering/pagination counts are exact; no qty box on listings. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';

$zenx_cat_id = (int)($current_category_id ?? 0);
$zenx_mfr_id = isset($_GET['manufacturers_id']) && is_scalar($_GET['manufacturers_id']) ? (int)$_GET['manufacturers_id'] : 0;
$zenx_is_flooring = $zenx_cat_id > 0 && zenx_in_named_tree($zenx_cat_id, [zenx_flooring_name()]);
$zenx_color = isset($_GET['zenx_color']) && is_string($_GET['zenx_color']) ? $_GET['zenx_color'] : '';
if (!isset(zenx_color_families()[$zenx_color]) || !function_exists('zenx_has_table') || !zenx_has_table('zenx_product_color_family')) $zenx_color = '';
$zenx_brand = isset($_GET['zenx_brand']) && is_scalar($_GET['zenx_brand']) ? (int)$_GET['zenx_brand'] : 0;
$zenx_price = isset($_GET['zenx_price']) && is_string($_GET['zenx_price']) ? $_GET['zenx_price'] : '';
// Availability filter: single-select. Legacy zenx_stock=1 still means In Stock.
// The options mirror the stock badge / product-page availability wording:
// In Stock = Shipping 'Stock' AND qty on hand > 0. Ships from Vendor =
// Stock at qty 0 (orderable from the vendor), a vendor shipping method/tag
// in Shipping, the ships_from_vendor flag, or Flooring (never stocked).
// Special Order = what is left (blank Shipping, not vendor-shipped).
// Legacy zenx_avail=out/drop both map to vendor.
$zenx_avail = isset($_GET['zenx_avail']) && is_string($_GET['zenx_avail']) ? $_GET['zenx_avail'] : '';
if ($zenx_avail === 'out' || $zenx_avail === 'drop') $zenx_avail = 'vendor';
if (!in_array($zenx_avail, ['in', 'vendor', 'special'], true)) $zenx_avail = '';
if ($zenx_avail === '' && !empty($_GET['zenx_stock'])) $zenx_avail = 'in';
$zenx_avail_labels = ['in' => zenx_label('ZENX_TPL_LABEL_IN_STOCK', 'In Stock') . ' only', 'vendor' => zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor'), 'special' => zenx_label('ZENX_TPL_LABEL_SPECIAL_ORDER', 'Special Order')];
// Availability filter. The store's own Shipping column ('Stock' = on the
// shelf) does not exist on a stock Zen Cart store; there, In Stock is
// simply quantity on hand > 0 and Special Order is the rest.
$zenx_has_shipping_col = function_exists('zenx_has_column') && defined('TABLE_PRODUCTS')
    && zenx_has_column(TABLE_PRODUCTS, 'Shipping');
if ($zenx_has_shipping_col) {
    $zenx_qty = "COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0)";
    $zenx_vendor_flag = function_exists('zenx_has_column') && zenx_has_column(TABLE_PRODUCTS, 'ships_from_vendor')
        ? "COALESCE(p.ships_from_vendor, 0) <> 0" : "1 = 0";
    $zenx_flooring_root = function_exists('zenx_category_id_by_name') ? zenx_category_id_by_name(zenx_flooring_name()) : 0;
    $zenx_flooring_ids = $zenx_flooring_root > 0 && function_exists('zenx_category_descendant_ids')
        ? zenx_category_descendant_ids($zenx_flooring_root) : [];
    $zenx_flooring_sql = $zenx_flooring_ids
        ? "p.master_categories_id IN (" . implode(',', array_map('intval', $zenx_flooring_ids)) . ")" : "1 = 0";
    $zenx_stock_sql = "'" . zen_db_input(zenx_stock_value()) . "'";
    $zenx_avail_where = [
        'in' => "p.Shipping = $zenx_stock_sql AND $zenx_qty > 0",
        'vendor' => "(p.Shipping IS NULL OR NOT (p.Shipping = $zenx_stock_sql AND $zenx_qty > 0) AND ((p.Shipping = $zenx_stock_sql AND $zenx_qty <= 0) OR (TRIM(COALESCE(p.Shipping, '')) <> '' AND p.Shipping <> $zenx_stock_sql) OR $zenx_vendor_flag OR $zenx_flooring_sql))",
        'special' => "((p.Shipping IS NULL OR TRIM(p.Shipping) = '') AND NOT ($zenx_vendor_flag) AND NOT ($zenx_flooring_sql))",
    ];
} else {
    // No Shipping column (stock store): qty 0 is Special Order, matching
    // the stock badge — not "Ships from Vendor".
    unset($zenx_avail_labels['vendor']);
    if ($zenx_avail === 'vendor') $zenx_avail = 'special';
    $zenx_avail_where = [
        'in' => "COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) > 0",
        'special' => "COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) <= 0",
    ];
}
$zenx_sort = isset($_GET['zenx_sort']) && is_string($_GET['zenx_sort']) ? $_GET['zenx_sort'] : 'name';
$zenx_page = max(1, isset($_GET['page']) && is_scalar($_GET['page']) ? (int)$_GET['page'] : 1);
$zenx_per_page = 24;

$zenx_where = ["p.products_status = 1"];
$zenx_join = "";
if ($zenx_cat_id > 0) {
    $zenx_join .= " JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p2c.products_id = p.products_id AND p2c.categories_id = " . $zenx_cat_id;
}
if ($zenx_mfr_id > 0) $zenx_where[] = "p.manufacturers_id = " . $zenx_mfr_id;
if ($zenx_brand > 0) $zenx_where[] = "p.manufacturers_id = " . $zenx_brand;
if ($zenx_avail !== '') $zenx_where[] = $zenx_avail_where[$zenx_avail];
$zenx_price_ranges = ['0-25' => [0, 25], '25-100' => [25, 100], '100-500' => [100, 500], '500+' => [500, null]];
if (isset($zenx_price_ranges[$zenx_price])) {
    [$lo, $hi] = $zenx_price_ranges[$zenx_price];
    $zenx_where[] = "p.products_price >= " . (float)$lo . ($hi !== null ? " AND p.products_price < " . (float)$hi : "");
}
$zenx_base_where = implode(' AND ', $zenx_where);

// Color facet counts (base set, before color selection)
$zenx_color_counts = [];
if ($zenx_is_flooring && function_exists('zenx_has_table') && zenx_has_table('zenx_product_color_family')) {
    $r = $db->Execute("SELECT cf.color_family, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $zenx_join
        JOIN " . zenx_resolved_table('zenx_product_color_family') . " cf ON cf.products_id = p.products_id
        WHERE $zenx_base_where GROUP BY cf.color_family");
    while (!$r->EOF) { $zenx_color_counts[$r->fields['color_family']] = (int)$r->fields['n']; $r->MoveNext(); }
}
// Brand facet (within category listings)
$zenx_brand_options = [];
if ($zenx_cat_id > 0 && $zenx_mfr_id === 0) {
    $r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $zenx_join
        JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id
        WHERE p.products_status = 1 AND m.manufacturers_id NOT IN (" . implode(',', array_filter(array_map('intval', explode(',', zenx_tpl_setting('ZENX_TPL_BRANDS_HIDDEN', '')))) ?: [0]) . ") GROUP BY m.manufacturers_id, m.manufacturers_name ORDER BY m.manufacturers_name LIMIT 60");
    while (!$r->EOF) { $zenx_brand_options[] = $r->fields; $r->MoveNext(); }
}

if ($zenx_color !== '' && function_exists('zenx_has_table') && zenx_has_table('zenx_product_color_family')) {
    $zenx_join .= " JOIN " . zenx_resolved_table('zenx_product_color_family') . " cf2 ON cf2.products_id = p.products_id AND cf2.color_family = '" . zen_db_input($zenx_color) . "'";
}
$zenx_order = [
    'name' => 'pd.products_name ASC', 'price_asc' => 'p.products_price ASC, pd.products_name ASC',
    'price_desc' => 'p.products_price DESC, pd.products_name ASC', 'model' => 'p.products_model ASC',
][$zenx_sort] ?? 'pd.products_name ASC';

$zenx_count_r = $db->Execute("SELECT COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $zenx_join
    JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
    WHERE $zenx_base_where");
$zenx_total = $zenx_count_r->EOF ? 0 : (int)$zenx_count_r->fields['n'];
$zenx_pages = max(1, (int)ceil($zenx_total / $zenx_per_page));
$zenx_page = min($zenx_page, $zenx_pages);
$zenx_offset = ($zenx_page - 1) * $zenx_per_page;

$r = $db->Execute("SELECT p.products_id FROM " . TABLE_PRODUCTS . " p $zenx_join
    JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
    WHERE $zenx_base_where ORDER BY $zenx_order LIMIT $zenx_per_page OFFSET $zenx_offset");
$zenx_ids = [];
while (!$r->EOF) { $zenx_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$zenx_rows = zenx_product_rows($zenx_ids);

$zenx_title = $current_categories_name ?? '';
if ($zenx_mfr_id > 0) {
    $r = $db->Execute("SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS . " WHERE manufacturers_id = $zenx_mfr_id LIMIT 1");
    if (!$r->EOF) $zenx_title = $r->fields['manufacturers_name'];
}
$zenx_price_labels = ['0-25' => 'Under $25', '25-100' => '$25 – $100', '100-500' => '$100 – $500', '500+' => '$500 & up'];
$zenx_brand_name = '';
if ($zenx_brand > 0) {
    foreach ($zenx_brand_options as $b) {
        if ((int)$b['manufacturers_id'] === $zenx_brand) { $zenx_brand_name = $b['manufacturers_name']; break; }
    }
    if ($zenx_brand_name === '') {
        $r = $db->Execute("SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS . " WHERE manufacturers_id = $zenx_brand LIMIT 1");
        if (!$r->EOF) $zenx_brand_name = $r->fields['manufacturers_name'];
    }
}
function zenx_listing_url($overrides = []) {
    global $zenx_cat_id, $zenx_mfr_id;
    $params = array_merge($_GET, $overrides);
    // Never carry main_page in the query: on a pretty URL that makes
    // the URL mapper canonicalise to /?zenx_stock=1 (the homepage) and drops the
    // category/brand context. cPath/manufacturers_id is what the URL mapper maps.
    unset($params['x'], $params['y'], $params['main_page'], $params['sort']);
    if ($zenx_cat_id > 0) $params['cPath'] = zenx_cpath($zenx_cat_id);
    if ($zenx_mfr_id > 0) $params['manufacturers_id'] = $zenx_mfr_id;
    foreach ($params as $k => $v) if ($v === '' || $v === null) unset($params[$k]);
    // zen_href_link already entity-encodes separators; decode so the
    // template's zenx_e() encodes exactly once (was &amp;amp;).
    return str_replace('&amp;', '&', zen_href_link(FILENAME_DEFAULT, http_build_query($params)));
}
$zenx_filter_active = ($zenx_color !== '' || $zenx_brand > 0 || $zenx_price !== '' || $zenx_avail !== '');
$zenx_active_chips = [];
if ($zenx_color !== '') $zenx_active_chips[] = ['Color: ' . zenx_color_families()[$zenx_color], zenx_listing_url(['zenx_color' => '', 'page' => ''])];
if ($zenx_brand > 0) $zenx_active_chips[] = ['Brand: ' . ($zenx_brand_name !== '' ? $zenx_brand_name : $zenx_brand), zenx_listing_url(['zenx_brand' => '', 'page' => ''])];
if (isset($zenx_price_labels[$zenx_price])) $zenx_active_chips[] = ['Price: ' . $zenx_price_labels[$zenx_price], zenx_listing_url(['zenx_price' => '', 'page' => ''])];
if ($zenx_avail !== '') $zenx_active_chips[] = [$zenx_avail_labels[$zenx_avail], zenx_listing_url(['zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])];
ob_start(); ?>
<div class="zenx-filter p-3">
  <h2>Filter</h2>
  <?php if ($zenx_is_flooring && $zenx_color_counts) { ?>
  <h3 class="mt-3">Color</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach (zenx_color_families() as $key => $label) {
        if (empty($zenx_color_counts[$key])) continue; $on = $zenx_color === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_listing_url(['zenx_color' => $on ? '' : $key, 'page' => ''])) ?>"><?= zenx_e($label) ?>
      <span class="badge <?= $on ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= number_format($zenx_color_counts[$key]) ?></span></a>
    <?php } ?>
  </div>
  <?php } ?>
  <?php if ($zenx_brand_options) { ?>
  <h3 class="mt-3">Brand</h3>
  <div class="d-flex flex-wrap gap-2 mb-3" style="max-height:16rem;overflow:auto">
    <?php foreach ($zenx_brand_options as $b) { $on = $zenx_brand === (int)$b['manufacturers_id']; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_listing_url(['zenx_brand' => $on ? '' : (int)$b['manufacturers_id'], 'page' => ''])) ?>"><?= zenx_e($b['manufacturers_name']) ?>
      <span class="badge <?= $on ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= number_format((int)$b['n']) ?></span></a>
    <?php } ?>
  </div>
  <?php } ?>
  <h3 class="mt-3">Price</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($zenx_price_labels as $key => $label) { $on = $zenx_price === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_listing_url(['zenx_price' => $on ? '' : $key, 'page' => ''])) ?>"><?= zenx_e($label) ?></a>
    <?php } ?>
  </div>
  <h3 class="mt-3">Availability</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($zenx_avail_labels as $key => $label) { $on = $zenx_avail === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_listing_url(['zenx_avail' => $on ? '' : $key, 'zenx_stock' => '', 'page' => ''])) ?>"><?= $on ? '✓ ' : '' ?><?= zenx_e($label) ?></a>
    <?php } ?>
  </div>
  <?php if ($zenx_filter_active) { ?>
  <a class="btn btn-outline-secondary btn-sm" href="<?= zenx_e(zenx_listing_url(['zenx_color' => '', 'zenx_brand' => '', 'zenx_price' => '', 'zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])) ?>">Clear filters</a>
  <?php } ?>
</div>
<?php $zenx_filter_html = ob_get_clean(); ?>

<div class="centerColumn" id="indexProductList">
  <h1><?= zenx_e($zenx_title) ?></h1>
  <?php if (!empty($current_categories_description)) { ?><div class="content mb-4"><?= $current_categories_description ?></div><?php } ?>
  <div class="row g-4">
    <aside class="col-lg-3 d-none d-lg-block" aria-label="Product filters"><?= $zenx_filter_html ?></aside>
    <div class="col-lg-9">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="mb-0 text-muted"><?= number_format($zenx_total) ?> product<?= $zenx_total === 1 ? '' : 's' ?></p>
        <div class="d-flex gap-2 align-items-center">
          <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#zenxFilterOffcanvas" aria-controls="zenxFilterOffcanvas">Filter</button>
          <button class="btn btn-outline-secondary" type="button" id="zenxViewToggle" aria-pressed="false">List view</button>
          <form method="get" action="<?= zenx_e(DIR_WS_CATALOG . 'index.php') ?>" class="d-flex align-items-center gap-2">
            <input type="hidden" name="main_page" value="<?= zenx_e(FILENAME_DEFAULT) ?>">
            <?php if ($zenx_cat_id > 0) { ?><input type="hidden" name="cPath" value="<?= zenx_e(zenx_cpath($zenx_cat_id)) ?>"><?php } ?>
            <?php if ($zenx_mfr_id > 0) { ?><input type="hidden" name="manufacturers_id" value="<?= (int)$zenx_mfr_id ?>"><?php } ?>
            <?php foreach ($_GET as $k => $v) { if (!in_array($k, ['zenx_sort', 'page', 'main_page', 'cPath', 'manufacturers_id', 'sort'], true) && is_scalar($v)) { ?>
            <input type="hidden" name="<?= zenx_e($k) ?>" value="<?= zenx_e($v) ?>"><?php } } ?>
            <label for="zenxSort" class="form-label mb-0">Sort</label>
            <select id="zenxSort" name="zenx_sort" class="form-select" onchange="this.form.submit()">
              <?php foreach (['name' => 'Name A–Z', 'price_asc' => 'Price low–high', 'price_desc' => 'Price high–low', 'model' => 'Model'] as $key => $label) { ?>
              <option value="<?= $key ?>" <?= $zenx_sort === $key ? 'selected' : '' ?>><?= $label ?></option>
              <?php } ?>
            </select>
          </form>
        </div>
      </div>
      <?php if ($zenx_active_chips) { ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-label="Active filters">
        <span class="small fw-bold text-muted">Active filters:</span>
        <?php foreach ($zenx_active_chips as [$chip_label, $chip_url]) { ?>
        <a class="btn btn-sm rounded-pill btn-primary zenx-active-chip" href="<?= zenx_e($chip_url) ?>"
           aria-label="Remove filter <?= zenx_e($chip_label) ?>"><?= zenx_e($chip_label) ?> <span aria-hidden="true">×</span></a>
        <?php } ?>
        <a class="btn btn-sm btn-link" href="<?= zenx_e(zenx_listing_url(['zenx_color' => '', 'zenx_brand' => '', 'zenx_price' => '', 'zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])) ?>">Clear all</a>
      </div>
      <?php } ?>
      <div id="zenxListingGrid">
        <?= zenx_product_grid($zenx_rows, $cPath ?? '') ?>
      </div>
      <?php if ($zenx_pages > 1) { ?>
      <nav aria-label="Product pages" class="mt-4">
        <ul class="pagination flex-wrap">
          <li class="page-item <?= $zenx_page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= zenx_e(zenx_listing_url(['page' => max(1, $zenx_page - 1)])) ?>">Previous</a></li>
          <?php
          $start = max(1, $zenx_page - 3); $end = min($zenx_pages, $zenx_page + 3);
          for ($i = $start; $i <= $end; $i++) { ?>
          <li class="page-item <?= $i === $zenx_page ? 'active' : '' ?>"><a class="page-link" href="<?= zenx_e(zenx_listing_url(['page' => $i])) ?>"><?= $i ?></a></li>
          <?php } ?>
          <li class="page-item <?= $zenx_page >= $zenx_pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= zenx_e(zenx_listing_url(['page' => min($zenx_pages, $zenx_page + 1)])) ?>">Next</a></li>
        </ul>
        <p class="small text-muted">Page <?= $zenx_page ?> of <?= number_format($zenx_pages) ?></p>
      </nav>
      <?php } ?>
    </div>
  </div>
  <div class="offcanvas offcanvas-start" tabindex="-1" id="zenxFilterOffcanvas" aria-labelledby="zenxFilterLabel">
    <div class="offcanvas-header"><h2 class="offcanvas-title h5" id="zenxFilterLabel">Filter</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close filters"></button></div>
    <div class="offcanvas-body"><?= $zenx_filter_html ?></div>
  </div>
</div>
