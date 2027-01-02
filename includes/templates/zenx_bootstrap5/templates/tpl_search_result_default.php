<?php
/** zenX search results with chip filters (color, brand, price, availability). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$zenx_keyword = isset($_GET['keyword']) && is_string($_GET['keyword']) ? trim($_GET['keyword']) : '';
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
$zenx_price_labels = []; $zenx_price_ranges = [];
foreach (explode(',', zenx_tpl_setting('ZENX_TPL_SEARCH_PRICE_RANGES', '0-25,25-100,100-500,500+')) as $zenx_range) {
    $zenx_range = trim($zenx_range);
    if (preg_match('/^(\d+(?:\.\d+)?)-(\d+(?:\.\d+)?)$/', $zenx_range, $zenx_m)) {
        $zenx_lo = (float)$zenx_m[1]; $zenx_hi = (float)$zenx_m[2];
        $zenx_price_ranges[$zenx_range] = [$zenx_lo, $zenx_hi];
        $zenx_price_labels[$zenx_range] = $zenx_lo <= 0 ? 'Under $' . rtrim(rtrim(number_format($zenx_hi, 2), '0'), '.')
            : '$' . rtrim(rtrim(number_format($zenx_lo, 2), '0'), '.') . ' – $' . rtrim(rtrim(number_format($zenx_hi, 2), '0'), '.');
    } elseif (preg_match('/^(\d+(?:\.\d+)?)\+$/', $zenx_range, $zenx_m)) {
        $zenx_price_ranges[$zenx_range] = [(float)$zenx_m[1], null];
        $zenx_price_labels[$zenx_range] = '$' . rtrim(rtrim(number_format((float)$zenx_m[1], 2), '0'), '.') . ' & up';
    }
}
if (!$zenx_price_ranges) { $zenx_price_labels = ['0-25' => 'Under $25', '25-100' => '$25 – $100', '100-500' => '$100 – $500', '500+' => '$500 & up']; $zenx_price_ranges = ['0-25' => [0, 25], '25-100' => [25, 100], '100-500' => [100, 500], '500+' => [500, null]]; }

$zenx_ids = []; $zenx_total = 0; $zenx_color_counts = []; $zenx_brand_options = []; $zenx_brand_name = '';
if ($zenx_keyword !== '') {
    $kw = zen_db_input($zenx_keyword);
    $lang = (int)$_SESSION['languages_id'];
    // zenX: hide disabled-category (in-house Installations) products from
    // customer search; a product also linked to an enabled category shows.
    $keyword_where = "p.products_status = 1 AND EXISTS (SELECT 1 FROM " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c JOIN " . TABLE_CATEGORIES . " c ON c.categories_id = p2c.categories_id WHERE p2c.products_id = p.products_id AND c.categories_status = 1) AND (pd.products_name LIKE '%$kw%' OR p.products_model LIKE '%$kw%' OR pd.products_description LIKE '%$kw%')";
    $extra_where = [];
    if ($zenx_brand > 0) $extra_where[] = "p.manufacturers_id = " . $zenx_brand;
    if ($zenx_avail !== '') $extra_where[] = $zenx_avail_where[$zenx_avail];
    if (isset($zenx_price_ranges[$zenx_price])) {
        [$lo, $hi] = $zenx_price_ranges[$zenx_price];
        $extra_where[] = "p.products_price >= " . (float)$lo . ($hi !== null ? " AND p.products_price < " . (float)$hi : "");
    }
    $facet_where = $keyword_where;
    // Facet counts use keyword + price/stock, before brand/color selection.
    $facet_extra = array_filter($extra_where, function ($w) { return strpos($w, 'manufacturers_id') === false; });
    if ($facet_extra) $facet_where .= ' AND ' . implode(' AND ', $facet_extra);
    if (function_exists('zenx_has_table') && zenx_has_table('zenx_product_color_family')) {
        $r = $db->Execute("SELECT cf.color_family, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p
            JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = $lang
            JOIN " . zenx_resolved_table('zenx_product_color_family') . " cf ON cf.products_id = p.products_id
            WHERE $facet_where GROUP BY cf.color_family");
        while (!$r->EOF) { $zenx_color_counts[$r->fields['color_family']] = (int)$r->fields['n']; $r->MoveNext(); }
    }
    $r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p
        JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = $lang
        JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id
        WHERE $facet_where AND m.manufacturers_id NOT IN (" . implode(',', array_filter(array_map('intval', explode(',', zenx_tpl_setting('ZENX_TPL_BRANDS_HIDDEN', '')))) ?: [0]) . ") GROUP BY m.manufacturers_id, m.manufacturers_name ORDER BY n DESC, m.manufacturers_name LIMIT 40");
    while (!$r->EOF) { $zenx_brand_options[] = $r->fields; $r->MoveNext(); }
    if ($zenx_brand > 0) {
        foreach ($zenx_brand_options as $b) {
            if ((int)$b['manufacturers_id'] === $zenx_brand) { $zenx_brand_name = $b['manufacturers_name']; break; }
        }
        if ($zenx_brand_name === '') {
            $r = $db->Execute("SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS . " WHERE manufacturers_id = $zenx_brand LIMIT 1");
            if (!$r->EOF) $zenx_brand_name = $r->fields['manufacturers_name'];
        }
    }
    $where = $keyword_where . ($extra_where ? ' AND ' . implode(' AND ', $extra_where) : '');
    $join = '';
    if ($zenx_color !== '' && function_exists('zenx_has_table') && zenx_has_table('zenx_product_color_family')) {
        $join = " JOIN " . zenx_resolved_table('zenx_product_color_family') . " cf2 ON cf2.products_id = p.products_id AND cf2.color_family = '" . zen_db_input($zenx_color) . "'";
    }
    $order = [
        'name' => 'pd.products_name ASC', 'price_asc' => 'p.products_price ASC, pd.products_name ASC',
        'price_desc' => 'p.products_price DESC, pd.products_name ASC', 'model' => 'p.products_model ASC',
    ][$zenx_sort] ?? 'pd.products_name ASC';
    $r = $db->Execute("SELECT COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p $join
        JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = $lang
        WHERE $where");
    $zenx_total = $r->EOF ? 0 : (int)$r->fields['n'];
    $zenx_pages_tmp = max(1, (int)ceil($zenx_total / $zenx_per_page));
    $zenx_page = min($zenx_page, $zenx_pages_tmp);
    $offset = ($zenx_page - 1) * $zenx_per_page;
    $r = $db->Execute("SELECT p.products_id FROM " . TABLE_PRODUCTS . " p $join
        JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = $lang
        WHERE $where ORDER BY $order LIMIT $zenx_per_page OFFSET $offset");
    while (!$r->EOF) { $zenx_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
}
$zenx_pages = max(1, (int)ceil($zenx_total / $zenx_per_page));
function zenx_search_url($overrides = []) {
    global $zenx_keyword;
    $params = array_merge($_GET, $overrides);
    unset($params['x'], $params['y'], $params['main_page'], $params['sort']);
    $params['keyword'] = $zenx_keyword;
    foreach ($params as $k => $v) if ($v === '' || $v === null) unset($params[$k]);
    return str_replace('&amp;', '&', zen_href_link('search_result', http_build_query($params)));
}
$zenx_filter_active = ($zenx_color !== '' || $zenx_brand > 0 || $zenx_price !== '' || $zenx_avail !== '');
$zenx_active_chips = [];
if ($zenx_color !== '') $zenx_active_chips[] = ['Color: ' . zenx_color_families()[$zenx_color], zenx_search_url(['zenx_color' => '', 'page' => ''])];
if ($zenx_brand > 0) $zenx_active_chips[] = ['Brand: ' . ($zenx_brand_name !== '' ? $zenx_brand_name : $zenx_brand), zenx_search_url(['zenx_brand' => '', 'page' => ''])];
if (isset($zenx_price_labels[$zenx_price])) $zenx_active_chips[] = ['Price: ' . $zenx_price_labels[$zenx_price], zenx_search_url(['zenx_price' => '', 'page' => ''])];
if ($zenx_avail !== '') $zenx_active_chips[] = [$zenx_avail_labels[$zenx_avail], zenx_search_url(['zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])];

ob_start(); ?>
<div class="zenx-filter p-3">
  <h2>Filter</h2>
  <?php if ($zenx_color_counts) { ?>
  <h3 class="mt-3">Color</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach (zenx_color_families() as $key => $label) {
        if (empty($zenx_color_counts[$key])) continue; $on = $zenx_color === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_search_url(['zenx_color' => $on ? '' : $key, 'page' => ''])) ?>"><?= zenx_e($label) ?>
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
       href="<?= zenx_e(zenx_search_url(['zenx_brand' => $on ? '' : (int)$b['manufacturers_id'], 'page' => ''])) ?>"><?= zenx_e($b['manufacturers_name']) ?>
      <span class="badge <?= $on ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= number_format((int)$b['n']) ?></span></a>
    <?php } ?>
  </div>
  <?php } ?>
  <h3 class="mt-3">Price</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($zenx_price_labels as $key => $label) { $on = $zenx_price === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_search_url(['zenx_price' => $on ? '' : $key, 'page' => ''])) ?>"><?= zenx_e($label) ?></a>
    <?php } ?>
  </div>
  <h3 class="mt-3">Availability</h3>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($zenx_avail_labels as $key => $label) { $on = $zenx_avail === $key; ?>
    <a class="btn btn-sm rounded-pill zenx-filter-chip <?= $on ? 'btn-primary active' : 'btn-outline-secondary' ?>"
       aria-pressed="<?= $on ? 'true' : 'false' ?>"
       href="<?= zenx_e(zenx_search_url(['zenx_avail' => $on ? '' : $key, 'zenx_stock' => '', 'page' => ''])) ?>"><?= $on ? '✓ ' : '' ?><?= zenx_e($label) ?></a>
    <?php } ?>
  </div>
  <?php if ($zenx_filter_active) { ?>
  <a class="btn btn-outline-secondary btn-sm" href="<?= zenx_e(zenx_search_url(['zenx_color' => '', 'zenx_brand' => '', 'zenx_price' => '', 'zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])) ?>">Clear filters</a>
  <?php } ?>
</div>
<?php $zenx_filter_html = ob_get_clean(); ?>
<div class="centerColumn" id="searchResults">
  <h1>Search Results<?php if ($zenx_keyword !== '') { ?> for &ldquo;<?= zenx_e($zenx_keyword) ?>&rdquo;<?php } ?></h1>
  <?php if ($zenx_keyword !== '') { ?>
  <div class="row g-4">
    <aside class="col-lg-3 d-none d-lg-block" aria-label="Product filters"><?= $zenx_filter_html ?></aside>
    <div class="col-lg-9">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="mb-0 text-muted"><?= number_format($zenx_total) ?> product<?= $zenx_total === 1 ? '' : 's' ?> found.</p>
        <div class="d-flex gap-2 align-items-center">
          <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#zenxFilterOffcanvas" aria-controls="zenxFilterOffcanvas">Filter</button>
          <form method="get" action="<?= zenx_e(DIR_WS_CATALOG . 'index.php') ?>" class="d-flex align-items-center gap-2">
            <input type="hidden" name="main_page" value="search_result">
            <input type="hidden" name="keyword" value="<?= zenx_e($zenx_keyword) ?>">
            <?php foreach ($_GET as $k => $v) { if (!in_array($k, ['zenx_sort', 'page', 'main_page', 'keyword', 'sort'], true) && is_scalar($v)) { ?>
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
        <a class="btn btn-sm btn-link" href="<?= zenx_e(zenx_search_url(['zenx_color' => '', 'zenx_brand' => '', 'zenx_price' => '', 'zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])) ?>">Clear all</a>
      </div>
      <?php } ?>
      <?php if ($zenx_ids) { ?>
        <?= zenx_product_grid(zenx_product_rows($zenx_ids)) ?>
        <?php if ($zenx_pages > 1) { ?>
        <nav aria-label="Search result pages" class="mt-4">
          <ul class="pagination flex-wrap">
            <li class="page-item <?= $zenx_page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= zenx_e(zenx_search_url(['page' => max(1, $zenx_page - 1)])) ?>">Previous</a></li>
            <?php for ($i = max(1, $zenx_page - 3); $i <= min($zenx_pages, $zenx_page + 3); $i++) { ?>
            <li class="page-item <?= $i === $zenx_page ? 'active' : '' ?>">
              <a class="page-link" href="<?= zenx_e(zenx_search_url(['page' => $i])) ?>"><?= $i ?></a></li>
            <?php } ?>
            <li class="page-item <?= $zenx_page >= $zenx_pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= zenx_e(zenx_search_url(['page' => min($zenx_pages, $zenx_page + 1)])) ?>">Next</a></li>
          </ul>
          <p class="small text-muted">Page <?= $zenx_page ?> of <?= number_format($zenx_pages) ?></p>
        </nav>
        <?php } ?>
      <?php } else { ?>
        <p>No products matched<?php if ($zenx_filter_active) { ?> those filters — <a href="<?= zenx_e(zenx_search_url(['zenx_color' => '', 'zenx_brand' => '', 'zenx_price' => '', 'zenx_avail' => '', 'zenx_stock' => '', 'page' => ''])) ?>">clear filters</a><?php } ?>. Try a different word or model number<?php if (zenx_call_us_phone() !== '') { ?>, or call us at <?= zenx_call_us_phone_link_html() ?> — if we carry it, we'll find it<?php } ?>.</p>
      <?php } ?>
    </div>
  </div>
  <div class="offcanvas offcanvas-start" tabindex="-1" id="zenxFilterOffcanvas" aria-labelledby="zenxFilterLabel">
    <div class="offcanvas-header"><h2 class="offcanvas-title h5" id="zenxFilterLabel">Filter</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close filters"></button></div>
    <div class="offcanvas-body"><?= $zenx_filter_html ?></div>
  </div>
  <?php } else { ?>
  <p>Enter a word or model number to search<?php if (zenx_call_us_phone() !== '') { ?>, or call us at <?= zenx_call_us_phone_link_html() ?>.<?php } ?></p>
  <?php } ?>
</div>
