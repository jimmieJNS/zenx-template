<?php
/** zenX product listing with left filter (color families, brand, price, availability).
 *  Own query so color filtering/pagination counts are exact; no qty box on listings. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';

$jns_cat_id = (int)($current_category_id ?? 0);
$jns_mfr_id = (int)($_GET['manufacturers_id'] ?? 0);
$jns_is_flooring = $jns_cat_id > 0 && jns_in_named_tree($jns_cat_id, ['Flooring']);
$jns_color = $_GET['jns_color'] ?? '';
if (!isset(jns_color_families()[$jns_color]) || !jns_has_table('jns_product_color_family')) $jns_color = '';
$jns_brand = (int)($_GET['jns_brand'] ?? 0);
$jns_price = $_GET['jns_price'] ?? '';
// Availability filter: single-select. Legacy jns_stock=1 still means In Stock.
// In Stock = Shipping 'Stock' AND qty on hand > 0. Ships from Vendor =
// everything else: Stock products at qty 0 (orderable from the vendor,
// not truly out of stock) plus all non-Stock products (vendor shipping
// method names, blank included). The two options partition the whole
// active catalog. Legacy jns_avail=out/drop both map to vendor.
$jns_avail = $_GET['jns_avail'] ?? '';
if ($jns_avail === 'out' || $jns_avail === 'drop') $jns_avail = 'vendor';
if (!in_array($jns_avail, ['in', 'vendor'], true)) $jns_avail = '';
if ($jns_avail === '' && !empty($_GET['jns_stock'])) $jns_avail = 'in';
$jns_avail_labels = ['in' => 'In Stock only', 'vendor' => 'Ships from Vendor'];
// Availability filter. The store's own Shipping column ('Stock' = on the
// shelf) does not exist on a stock Zen Cart store; there, In Stock is
// simply quantity on hand > 0 and Ships from Vendor is the rest.
$jns_has_shipping_col = jns_has_column(TABLE_PRODUCTS, 'Shipping');
$jns_avail_where = $jns_has_shipping_col ? [
    'in' => "p.Shipping = 'Stock' AND COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) > 0",
    'vendor' => "((p.Shipping = 'Stock' AND COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) <= 0) OR p.Shipping IS NULL OR TRIM(p.Shipping) = '' OR p.Shipping <> 'Stock')",
] : [
    'in' => "COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) > 0",
    'vendor' => "COALESCE(CAST(p.products_quantity AS DECIMAL(20,4)), 0) <= 0",
];
$jns_sort = $_GET['jns_sort'] ?? 'name';
$jns_page = max(1, (int)($_GET['page'] ?? 1));
$jns_per_page = 24;

$jns_where = ["p.products_status = 1"];
$jns_join = "";
if ($jns_cat_id > 0) {
    $jns_join .= " JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p2c.products_id = p.products_id AND p2c.categories_id = " . $jns_cat_id;
}
if ($jns_mfr_id > 0) $jns_where[] = "p.manufacturers_id = " . $jns_mfr_id;
if ($jns_brand > 0) $jns_where[] = "p.manufacturers_id = " . $jns_brand;
if ($jns_avail !== '') $jns_where[] = $jns_avail_where[$jns_avail];
$jns_price_ranges = ['0-25' => [0, 25], '25-100' => [25, 100], '100-500' => [100, 500], '500+' => [500, null]];
if (isset($jns_price_ranges[$jns_price])) {
    [$lo, $hi] = $jns_price_ranges[$jns_price];
    $jns_where[] = "p.products_price >= " . (float)$lo . ($hi !== null ? " AND p.products_price < " . (float)$hi : "");
}
$jns_base_where = implode(' AND ', $jns_where);

// Color facet counts (base set, before color selection)
$jns_color_counts = [];
if ($jns_is_flooring && jns_has_table('jns_product_color_family')) {
    $r = $db->Execute("SELECT cf.color_family, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $jns_join
        JOIN " . jns_resolved_table('jns_product_color_family') . " cf ON cf.products_id = p.products_id
        WHERE $jns_base_where GROUP BY cf.color_family");
    while (!$r->EOF) { $jns_color_counts[$r->fields['color_family']] = (int)$r->fields['n']; $r->MoveNext(); }
}
// Brand facet (within category listings)
$jns_brand_options = [];
if ($jns_cat_id > 0 && $jns_mfr_id === 0) {
    $r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $jns_join
        JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id
        WHERE p.products_status = 1 GROUP BY m.manufacturers_id, m.manufacturers_name ORDER BY m.manufacturers_name LIMIT 60");
    while (!$r->EOF) { $jns_brand_options[] = $r->fields; $r->MoveNext(); }
}

if ($jns_color !== '' && jns_has_table('jns_product_color_family')) {
    $jns_join .= " JOIN " . jns_resolved_table('jns_product_color_family') . " cf2 ON cf2.products_id = p.products_id AND cf2.color_family = '" . zen_db_input($jns_color) . "'";
}
$jns_order = [
    'name' => 'pd.products_name ASC', 'price_asc' => 'p.products_price ASC, pd.products_name ASC',
    'price_desc' => 'p.products_price DESC, pd.products_name ASC', 'model' => 'p.products_model ASC',
][$jns_sort] ?? 'pd.products_name ASC';

$jns_count_r = $db->Execute("SELECT COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $jns_join
    JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
    WHERE $jns_base_where");
$jns_total = $jns_count_r->EOF ? 0 : (int)$jns_count_r->fields['n'];
$jns_pages = max(1, (int)ceil($jns_total / $jns_per_page));
$jns_page = min($jns_page, $jns_pages);
$jns_offset = ($jns_page - 1) * $jns_per_page;

$r = $db->Execute("SELECT p.products_id FROM " . TABLE_PRODUCTS . " p $jns_join
    JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
    WHERE $jns_base_where ORDER BY $jns_order LIMIT $jns_per_page OFFSET $jns_offset");
$jns_ids = [];
while (!$r->EOF) { $jns_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
$jns_rows = jns_product_rows($jns_ids);

$jns_title = $current_categories_name ?? '';
if ($jns_mfr_id > 0) {
    $r = $db->Execute("SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS . " WHERE manufacturers_id = $jns_mfr_id LIMIT 1");
    if (!$r->EOF) $jns_title = $r->fields['manufacturers_name'];
}
$jns_price_labels = ['0-25' => 'Under $25', '25-100' => '$25 – $100', '100-500' => '$100 – $500', '500+' => '$500 & up'];
$jns_brand_name = '';
if ($jns_brand > 0) {
    foreach ($jns_brand_options as $b) {
        if ((int)$b['manufacturers_id'] === $jns_brand) { $jns_brand_name = $b['manufacturers_name']; break; }
    }
    if ($jns_brand_name === '') {
        $r = $db->Execute("SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS . " WHERE manufacturers_id = $jns_brand LIMIT 1");
        if (!$r->EOF) $jns_brand_name = $r->fields['manufacturers_name'];
    }
}
function jns_listing_url($overrides = []) {
    global $jns_cat_id, $jns_mfr_id;
    $params = array_merge($_GET, $overrides);
    // Never carry main_page in the query: on a Ceon pretty URL that makes
    // Ceon canonicalise to /?jns_stock=1 (the homepage) and drops the
    // category/brand context. cPath/manufacturers_id is what Ceon maps.
    unset($params['x'], $params['y'], $params['main_page'], $params['sort']);
    if ($jns_cat_id > 0) $params['cPath'] = jns_cpath($jns_cat_id);
    if ($jns_mfr_id > 0) $params['manufacturers_id'] = $jns_mfr_id;
    foreach ($params as $k => $v) if ($v === '' || $v === null) unset($params[$k]);
    // zen_href_link already entity-encodes separators; decode so the
    // template's jns_e() encodes exactly once (was &amp;amp;).
    return str_replace('&amp;', '&', zen_href_link(FILENAME_DEFAULT, http_build_query($params)));
}
$jns_filter_active = ($jns_color !== '' || $jns_brand > 0 || $jns_price !== '' || $jns_avail !== '');
$jns_active_chips = [];
if ($jns_color !== '') $jns_active_chips[] = ['Color: ' . jns_color_families()[$jns_color], jns_listing_url(['jns_color' => '', 'page' => ''])];
if ($jns_brand > 0) $jns_active_chips[] = ['Brand: ' . ($jns_brand_name !== '' ? $jns_brand_name : $jns_brand), jns_listing_url(['jns_brand' => '', 'page' => ''])];
if (isset($jns_price_labels[$jns_price])) $jns_active_chips[] = ['Price: ' . $jns_price_labels[$jns_price], jns_listing_url(['jns_price' => '', 'page' => ''])];
if ($jns_avail !== '') $jns_active_chips[] = [$jns_avail_labels[$jns_avail], jns_listing_url(['jns_avail' => '', 'jns_stock' => '', 'page' => ''])];
ob_start(); ?>
<div class="jns-filter p-3">
  <h2>Filter</h2>
  <?php if ($jns_is_flooring && $jns_color_counts) { ?>
  <h3 class="mt-3">Color</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach (jns_color_families() as $key => $label) {
        if (empty($jns_color_counts[$key])) continue; $on = $jns_color === $key; ?>
    <a class="btn btn-sm rounded-pill jns-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= jns_e(jns_listing_url(['jns_color' => $on ? '' : $key, 'page' => ''])) ?>"><?= jns_e($label) ?>
      <span class="badge <?= $on ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= number_format($jns_color_counts[$key]) ?></span></a>
    <?php } ?>
  </div>
  <?php } ?>
  <?php if ($jns_brand_options) { ?>
  <h3 class="mt-3">Brand</h3>
  <div class="d-flex flex-wrap gap-2 mb-3" style="max-height:16rem;overflow:auto">
    <?php foreach ($jns_brand_options as $b) { $on = $jns_brand === (int)$b['manufacturers_id']; ?>
    <a class="btn btn-sm rounded-pill jns-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= jns_e(jns_listing_url(['jns_brand' => $on ? '' : (int)$b['manufacturers_id'], 'page' => ''])) ?>"><?= jns_e($b['manufacturers_name']) ?>
      <span class="badge <?= $on ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= number_format((int)$b['n']) ?></span></a>
    <?php } ?>
  </div>
  <?php } ?>
  <h3 class="mt-3">Price</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($jns_price_labels as $key => $label) { $on = $jns_price === $key; ?>
    <a class="btn btn-sm rounded-pill jns-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= jns_e(jns_listing_url(['jns_price' => $on ? '' : $key, 'page' => ''])) ?>"><?= jns_e($label) ?></a>
    <?php } ?>
  </div>
  <h3 class="mt-3">Availability</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($jns_avail_labels as $key => $label) { $on = $jns_avail === $key; ?>
    <a class="btn btn-sm rounded-pill jns-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= jns_e(jns_listing_url(['jns_avail' => $on ? '' : $key, 'jns_stock' => '', 'page' => ''])) ?>"><?= $on ? '✓ ' : '' ?><?= jns_e($label) ?></a>
    <?php } ?>
  </div>
  <?php if ($jns_filter_active) { ?>
  <a class="btn btn-outline-secondary btn-sm" href="<?= jns_e(jns_listing_url(['jns_color' => '', 'jns_brand' => '', 'jns_price' => '', 'jns_avail' => '', 'jns_stock' => '', 'page' => ''])) ?>">Clear filters</a>
  <?php } ?>
</div>
<?php $jns_filter_html = ob_get_clean(); ?>

<div class="centerColumn" id="indexProductList">
  <h1><?= jns_e($jns_title) ?></h1>
  <?php if (!empty($current_categories_description)) { ?><div class="content mb-4"><?= $current_categories_description ?></div><?php } ?>
  <div class="row g-4">
    <aside class="col-lg-3 d-none d-lg-block" aria-label="Product filters"><?= $jns_filter_html ?></aside>
    <div class="col-lg-9">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="mb-0 text-muted"><?= number_format($jns_total) ?> product<?= $jns_total === 1 ? '' : 's' ?></p>
        <div class="d-flex gap-2 align-items-center">
          <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#jnsFilterOffcanvas" aria-controls="jnsFilterOffcanvas">Filter</button>
          <button class="btn btn-outline-secondary" type="button" id="jnsViewToggle" aria-pressed="false">List view</button>
          <form method="get" action="<?= jns_e(DIR_WS_CATALOG . 'index.php') ?>" class="d-flex align-items-center gap-2">
            <input type="hidden" name="main_page" value="<?= jns_e(FILENAME_DEFAULT) ?>">
            <?php if ($jns_cat_id > 0) { ?><input type="hidden" name="cPath" value="<?= jns_e(jns_cpath($jns_cat_id)) ?>"><?php } ?>
            <?php if ($jns_mfr_id > 0) { ?><input type="hidden" name="manufacturers_id" value="<?= (int)$jns_mfr_id ?>"><?php } ?>
            <?php foreach ($_GET as $k => $v) { if (!in_array($k, ['jns_sort', 'page', 'main_page', 'cPath', 'manufacturers_id', 'sort'], true) && is_scalar($v)) { ?>
            <input type="hidden" name="<?= jns_e($k) ?>" value="<?= jns_e($v) ?>"><?php } } ?>
            <label for="jnsSort" class="form-label mb-0">Sort</label>
            <select id="jnsSort" name="jns_sort" class="form-select" onchange="this.form.submit()">
              <?php foreach (['name' => 'Name A–Z', 'price_asc' => 'Price low–high', 'price_desc' => 'Price high–low', 'model' => 'Model'] as $key => $label) { ?>
              <option value="<?= $key ?>" <?= $jns_sort === $key ? 'selected' : '' ?>><?= $label ?></option>
              <?php } ?>
            </select>
          </form>
        </div>
      </div>
      <?php if ($jns_active_chips) { ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-label="Active filters">
        <span class="small fw-bold text-muted">Active filters:</span>
        <?php foreach ($jns_active_chips as [$chip_label, $chip_url]) { ?>
        <a class="btn btn-sm rounded-pill btn-primary jns-active-chip" href="<?= jns_e($chip_url) ?>"
           aria-label="Remove filter <?= jns_e($chip_label) ?>"><?= jns_e($chip_label) ?> <span aria-hidden="true">×</span></a>
        <?php } ?>
        <a class="btn btn-sm btn-link" href="<?= jns_e(jns_listing_url(['jns_color' => '', 'jns_brand' => '', 'jns_price' => '', 'jns_avail' => '', 'jns_stock' => '', 'page' => ''])) ?>">Clear all</a>
      </div>
      <?php } ?>
      <div id="jnsListingGrid">
        <?= jns_product_grid($jns_rows, $cPath ?? '') ?>
      </div>
      <?php if ($jns_pages > 1) { ?>
      <nav aria-label="Product pages" class="mt-4">
        <ul class="pagination flex-wrap">
          <li class="page-item <?= $jns_page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= jns_e(jns_listing_url(['page' => max(1, $jns_page - 1)])) ?>">Previous</a></li>
          <?php
          $start = max(1, $jns_page - 3); $end = min($jns_pages, $jns_page + 3);
          for ($i = $start; $i <= $end; $i++) { ?>
          <li class="page-item <?= $i === $jns_page ? 'active' : '' ?>"><a class="page-link" href="<?= jns_e(jns_listing_url(['page' => $i])) ?>"><?= $i ?></a></li>
          <?php } ?>
          <li class="page-item <?= $jns_page >= $jns_pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= jns_e(jns_listing_url(['page' => min($jns_pages, $jns_page + 1)])) ?>">Next</a></li>
        </ul>
        <p class="small text-muted">Page <?= $jns_page ?> of <?= number_format($jns_pages) ?></p>
      </nav>
      <?php } ?>
    </div>
  </div>
  <div class="offcanvas offcanvas-start" tabindex="-1" id="jnsFilterOffcanvas" aria-labelledby="jnsFilterLabel">
    <div class="offcanvas-header"><h2 class="offcanvas-title h5" id="jnsFilterLabel">Filter</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close filters"></button></div>
    <div class="offcanvas-body"><?= $jns_filter_html ?></div>
  </div>
</div>
