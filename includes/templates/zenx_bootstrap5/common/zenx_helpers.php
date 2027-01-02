<?php
/**
 * zenX template helpers.
 * zenX-owned, override-based; no core edits. Porting note for Zen Cart 3.0:
 * move this file into an encapsulated plugin and keep function names stable.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (defined('ZENX_BS5_HELPERS')) { return; }
define('ZENX_BS5_HELPERS', true);

function zenx_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/** Escape a URL for an href exactly once. zen_href_link() already
 * entity-encodes its separators (&amp;), so passing its output through
 * zenx_e() again double-escapes them (&amp;amp;). Decode first, then
 * escape once; raw URLs (external links, settings) escape the same way. */
function zenx_url_e($url) {
    return htmlspecialchars(html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
}
/**
 * Plain-text template settings are stored unencoded and escaped at render.
 * Legacy values were multiply entity-encoded by repeated admin saves
 * ("&" -> "&amp;amp;amp;"); decode repeatedly before escaping so shoppers
 * never see the encoded form. Admin save now normalizes storage too.
 */
function zenx_decode_entities($s) {
    $s = (string)$s;
    for ($pass = 0; $pass < 10; $pass++) {
        $decoded = html_entity_decode($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($decoded === $s) break;
        $s = $decoded;
    }
    return $s;
}

function zenx_product_url($id, $cpath = '') {
    $params = ($cpath !== '' && $cpath !== null ? 'cPath=' . $cpath . '&' : '') . 'products_id=' . (int)$id;
    return zen_href_link(zen_get_info_page((int)$id), $params);
}
function zenx_category_url($id, $path = '') {
    $cpath = $path !== '' ? $path : (string)(int)$id;
    return zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cpath);
}
/** Ancestor category ids for a category (including itself), cached. */
function zenx_category_ancestors($cat_id) {
    static $cache = [];
    global $db;
    $cat_id = (int)$cat_id;
    if ($cat_id <= 0) return [];
    if (isset($cache[$cat_id])) return $cache[$cat_id];
    $ids = []; $cur = $cat_id; $guard = 0;
    while ($cur > 0 && $guard++ < 12) {
        $ids[] = $cur;
        $r = $db->Execute("SELECT parent_id FROM " . TABLE_CATEGORIES . " WHERE categories_id = " . (int)$cur . " LIMIT 1");
        if ($r->EOF) break;
        $cur = (int)$r->fields['parent_id'];
    }
    return $cache[$cat_id] = $ids;
}
function zenx_in_tree($cat_id, $root_id) {
    return in_array((int)$root_id, zenx_category_ancestors($cat_id), true);
}
/** Full cPath string for a category, e.g. 9_13_2494. */
function zenx_cpath($cat_id) {
    $ids = array_reverse(zenx_category_ancestors($cat_id));
    return implode('_', $ids);
}
/** Category chain names (root..leaf) for suppression checks. */
function zenx_category_chain_names($cat_id) {
    global $db;
    $ids = zenx_category_ancestors($cat_id);
    if (!$ids) return [];
    $r = $db->Execute("SELECT cd.categories_name FROM " . TABLE_CATEGORIES_DESCRIPTION . " cd WHERE cd.categories_id IN (" . implode(',', array_map('intval', $ids)) . ") AND cd.language_id = " . (int)$_SESSION['languages_id']);
    $names = [];
    while (!$r->EOF) { $names[] = strtolower($r->fields['categories_name']); $r->MoveNext(); }
    return $names;
}
/** Category id by exact name (case-insensitive), 0 when absent. Cached. */
function zenx_category_id_by_name($name) {
    static $cache = [];
    $key = strtolower(trim((string)$name));
    if (isset($cache[$key])) return $cache[$key];
    global $db;
    $id = 0;
    if (!empty($db) && defined('TABLE_CATEGORIES_DESCRIPTION')) {
        $r = $db->Execute("SELECT categories_id FROM " . TABLE_CATEGORIES_DESCRIPTION
            . " WHERE LOWER(categories_name) = '" . zen_db_input($key) . "'"
            . " AND language_id = " . (int)($_SESSION['languages_id'] ?? 1)
            . " ORDER BY categories_id ASC LIMIT 1");
        if (!$r->EOF) $id = (int)$r->fields['categories_id'];
    }
    return $cache[$key] = $id;
}
/** True when $cat_id is in the tree of a category with one of $names. */
function zenx_in_named_tree($cat_id, array $names) {
    foreach ($names as $name) {
        $root = zenx_category_id_by_name($name);
        if ($root > 0 && zenx_in_tree($cat_id, $root)) return true;
    }
    return false;
}
/** Category id plus every descendant id (for SQL IN lists that must
 * mirror zenx_in_named_tree, e.g. the availability filter). */
function zenx_category_descendant_ids($root_id) {
    global $db;
    $root_id = (int)$root_id;
    if ($root_id <= 0 || !isset($db)) return [];
    static $cache = [];
    if (isset($cache[$root_id])) return $cache[$root_id];
    $children = [];
    $r = $db->Execute("SELECT categories_id, parent_id FROM " . TABLE_CATEGORIES);
    while (!$r->EOF) {
        $children[(int)$r->fields['parent_id']][] = (int)$r->fields['categories_id'];
        $r->MoveNext();
    }
    $ids = []; $stack = [$root_id]; $guard = 0;
    while ($stack && $guard++ < 100000) {
        $id = array_pop($stack);
        if (isset($ids[$id])) continue;
        $ids[$id] = $id;
        foreach ($children[$id] ?? [] as $child) $stack[] = $child;
    }
    return $cache[$root_id] = array_values($ids);
}
/** Comma separated setting as a clean lower-case list; blank means none. */
function zenx_setting_list($key, $default = '') {
    $list = [];
    foreach (explode(',', zenx_tpl_setting($key, $default)) as $word) {
        $word = strtolower(trim($word));
        if ($word !== '') $list[] = $word;
    }
    return $list;
}
/** True when $text holds one of the words. Very short words (pad, lvt) match only as whole words. */
function zenx_has_word($text, array $words) {
    $text = strtolower((string)$text);
    foreach ($words as $word) {
        $edge = strlen($word) <= 3 ? '\\b' : '';
        if (preg_match('/' . $edge . preg_quote($word, '/') . $edge . '/', $text)) return true;
    }
    return false;
}
/** Name of the store's flooring category; blank when the store has none. */
function zenx_flooring_name() {
    return trim(zenx_tpl_setting('ZENX_TPL_FLOORING_CATEGORY', ''));
}
/**
 * Color-option swatches: optional category module.
 * Suppressed for carpet pad/underlayment (285), moldings, adhesives,
 * moisture, trim/coping, tools/supplies — per store policy.
 */
function zenx_swatches_allowed($master_cat_id, $product_name = '') {
    $master_cat_id = (int)$master_cat_id;
    // Flooring tree only, resolved by category name so no store-specific
    // category ids are assumed. With no "Flooring" category the
    // suppression rules below still apply.
    $flooring = zenx_flooring_name();
    // Color Options only where the owner has named the category tree
    // for it; with no flooring category named, show no swatch row
    // (otherwise every product, saws included, offers "colors").
    if ($flooring === '' || zenx_category_id_by_name($flooring) <= 0
        || !zenx_in_named_tree($master_cat_id, [$flooring])) return false;
    foreach (zenx_setting_list('ZENX_TPL_SWATCH_EXCLUDE_CATEGORY_IDS', '') as $zenx_exclude_id) {
        if (zenx_in_tree($master_cat_id, (int)$zenx_exclude_id)) return false;
    }
    foreach (zenx_category_chain_names($master_cat_id) as $n) {
        if (zenx_has_word($n, zenx_setting_list('ZENX_TPL_ACCESSORY_CATEGORY_WORDS', ''))) return false;
    }
    foreach (zenx_setting_list('ZENX_TPL_ACCESSORY_PRODUCT_WORDS', '') as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $product_name)) return false;
    }
    return true;
}
/** Unit label from category ancestry: flooring is priced per sq ft (carpet/carpet tile/sheet vinyl included; the calculator shows the sq yd equivalent at price x 9). */
function zenx_unit_label($master_cat_id) {
    $chain = implode(' ', zenx_category_chain_names($master_cat_id));
    if (zenx_has_word($chain, zenx_setting_list('ZENX_TPL_PER_ROLL_WORDS', ''))) return ''; // priced per roll
    // Owner-named category ids win outright: when the list is set, the
    // label follows those categories only and category names are ignored.
    $sqft_ids = zenx_setting_list('ZENX_TPL_PER_SQFT_CATEGORY_IDS', '');
    if ($sqft_ids !== []) {
        foreach ($sqft_ids as $zenx_sqft_id) {
            if (zenx_in_tree($master_cat_id, (int)$zenx_sqft_id)) return '/sq ft';
        }
        return '';
    }
    $per_sqft = array_merge(
        zenx_setting_list('ZENX_TPL_CARPET_WORDS', ''),
        zenx_setting_list('ZENX_TPL_SHEET_WORDS', ''),
        zenx_setting_list('ZENX_TPL_PLANK_WORDS', ''));
    if (zenx_has_word($chain, $per_sqft)) return '/sq ft';
    return '';
}
/**
 * True when a product's price comes from its attributes (options carry a
 * price, a one-time charge, a price factor, or word/letter pricing) even
 * though the base products_price is 0. Zen Cart sells these as
 * "Starting at: ..." — they are NOT Call for Price.
 */
function zenx_has_priced_attributes($product_id) {
    static $cache = [];
    $product_id = (int)$product_id;
    if ($product_id <= 0) return false;
    if (array_key_exists($product_id, $cache)) return $cache[$product_id];
    global $db;
    $found = false;
    if (!empty($db) && defined('TABLE_PRODUCTS_ATTRIBUTES')) {
        $r = $db->Execute("SELECT products_attributes_id FROM " . TABLE_PRODUCTS_ATTRIBUTES . "
            WHERE products_id = $product_id
              AND (options_values_price <> 0
                OR attributes_price_onetime <> 0
                OR attributes_price_factor <> 0
                OR attributes_price_factor_onetime <> 0
                OR attributes_price_words <> 0
                OR attributes_price_letters <> 0
                OR (attributes_qty_prices IS NOT NULL AND attributes_qty_prices <> ''))
            LIMIT 1");
        $found = !$r->EOF;
    }
    return $cache[$product_id] = $found;
}
/**
 * Call for Price: the product is flagged product_is_call, or it has no
 * price at all — base price 0, not free, and no priced attributes to
 * price it by. A base price of 0 alone is not enough: products priced
 * by attributes have a base price of 0 and must stay buyable.
 */
function zenx_is_cfp($row) {
    if ((int)($row['product_is_call'] ?? 0) === 1) return true;
    if ((float)($row['products_price'] ?? 0) > 0) return false;
    if ((int)($row['product_is_free'] ?? 0) === 1) return false;
    return !zenx_has_priced_attributes((int)($row['products_id'] ?? 0));
}
/**
 * Does a table / column exist? The template was built on a store with
 * several optional data sources (Numinix Product Fields MAP columns,
 * the store's own Shipping column, the color-family table). On a stock
 * Zen Cart store those do not exist, and selecting them directly would
 * fatal the page. Callers check first and degrade gracefully instead.
 */
/** Actual companion-table name honouring DB_PREFIX, '' when absent. */
function zenx_resolved_table($table) {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    global $db;
    $found = '';
    if (!empty($db)) {
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $names = [$table];
        // Pre-rename companion tables keep their old name until migrated.
        if (strpos($table, 'zenx_') === 0) $names[] = 'jns_' . substr($table, 5);
        $candidates = [];
        foreach ($names as $name) { $candidates[] = $prefix . $name; $candidates[] = $name; }
        foreach (array_unique($candidates) as $candidate) {
            $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $candidate);
            $r = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
            if (!$r->EOF) { $found = $candidate; break; }
        }
    }
    return $cache[$table] = $found;
}
function zenx_has_table($table) {
    return zenx_resolved_table($table) !== '';
}
function zenx_has_column($table, $column) {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    global $db;
    $exists = false;
    if (!empty($db)) {
        $r = $db->Execute("SHOW COLUMNS FROM " . $table . " LIKE '" . zen_db_input($column) . "'");
        $exists = !$r->EOF;
    }
    $cache[$key] = $exists;
    return $exists;
}
/**
 * MAP columns (map_enabled / map_price) come from the Numinix Product Fields
 * plugin. On a stock Zen Cart store those columns do not exist, so selecting
 * them directly would fatal the page. This returns a SELECT fragment that
 * reads the real columns when present and harmless 0/NULL stand-ins when not,
 * so every caller can keep using $row['map_enabled'] / $row['map_price'].
 */
function zenx_map_cols() {
    return zenx_has_column(TABLE_PRODUCTS, 'map_enabled')
        ? 'p.map_enabled, p.map_price,'
        : '0 AS map_enabled, NULL AS map_price,';
}
/**
 * SELECT list for the products table in zenx_product_rows(): every wanted
 * column if it exists, a NULL stand-in if it does not (the store's own
 * Shipping column is optional the same way). Callers keep reading
 * $row['Shipping'] etc. and get an empty value instead of a fatal error.
 */
function zenx_product_row_cols() {
    static $fragment = null;
    if ($fragment !== null) return $fragment;
    $want = ['products_id', 'products_image', 'products_price', 'product_is_call',
        'product_is_free', 'products_quantity', 'master_categories_id',
        'manufacturers_id', 'products_model', 'products_quantity_order_min',
        'products_quantity_order_units', 'Shipping', 'ships_from_vendor'];
    $parts = [];
    foreach ($want as $col) {
        $parts[] = zenx_has_column(TABLE_PRODUCTS, $col) ? 'p.' . $col : 'NULL AS ' . $col;
    }
    $fragment = implode(', ', $parts);
    return $fragment;
}
/** MAP (Minimum Advertised Price), ported from the reference store. Wording
 *  matches the live observer auto.map_minimum_advertised_price.php, which
 *  covers core zen_get_products_display_price() paths; this helper covers
 *  the Bootstrap 5 template paths that bypass that function. */
function zenx_is_map($row) {
    return (int)($row['map_enabled'] ?? 0) === 1;
}
function zenx_map_message_text($row) {
    $map_price = (float)($row['map_price'] ?? 0);
    if ($map_price > 0) {
        return zenx_money($map_price) . ' For an even lower price, add to cart.';
    }
    return "Priced so low, we're not able to advertise it. Add to cart for price.";
}
function zenx_price_html($row) {
    global $currencies;
    if (zenx_is_map($row)) {
        return '<span class="map_pricing">' . zenx_e(zenx_map_message_text($row)) . '</span>';
    }
    if (zenx_is_cfp($row)) {
        return '<span class="zenx-cfp">' . zenx_e(zenx_call_for_price_text()) . '</span>';
    }
    $price = (float)($row['products_price'] ?? 0);
    if ($price <= 0) {
        // Priced by attributes (or free): let core format it, so the
        // card/page reads "Starting at: $..." (or the free wording)
        // exactly as the stock template does, specials included.
        $pid = (int)($row['products_id'] ?? 0);
        if ($pid > 0 && function_exists('zen_get_products_display_price')) {
            $display = trim((string)zen_get_products_display_price($pid));
            if ($display !== '') {
                $unit = zenx_unit_label((int)($row['master_categories_id'] ?? 0));
                return '<span class="zenx-price">' . $display . '</span>'
                     . ($unit ? '<span class="zenx-unit">' . $unit . '</span>' : '');
            }
        }
    }
    $special = isset($row['specials_new_products_price']) && $row['specials_new_products_price'] !== null && (float)$row['specials_new_products_price'] > 0
        ? (float)$row['specials_new_products_price'] : null;
    $unit = zenx_unit_label((int)($row['master_categories_id'] ?? 0));
    if ($special !== null && $special < $price) {
        return '<span class="text-decoration-line-through text-muted small">' . $currencies->format($price) . '</span> '
             . '<span class="zenx-price text-danger">' . $currencies->format($special) . '</span>'
             . ($unit ? '<span class="zenx-unit">' . $unit . '</span>' : '');
    }
    return '<span class="zenx-price">' . $currencies->format($price) . '</span>'
         . ($unit ? '<span class="zenx-unit">' . $unit . '</span>' : '');
}
/** The Shipping field word that means "on our own shelf". */
function zenx_stock_value() {
    return trim(zenx_tpl_setting('ZENX_TPL_STOCK_VALUE', 'Stock')) ?: 'Stock';
}
/** True when a Shipping field value is one of the "ships from the supplier" flooring words. */
function zenx_is_dropship_value($value) {
    $value = strtolower(trim((string)$value));
    return $value !== '' && in_array($value, zenx_setting_list('ZENX_TPL_DROPSHIP_VALUES', 'DropShips, DropShip, Drop Ships, Drop Ship'), true);
}
/** True when the store has its own Shipping product column (the stock word =
 * on the shelf). A stock Zen Cart store does not have that column; there
 * the stock wording falls back to quantity on hand alone. */
function zenx_has_shipping_column() {
    return defined('TABLE_PRODUCTS') && function_exists('zenx_has_column')
        && zenx_has_column(TABLE_PRODUCTS, 'Shipping');
}
function zenx_stock_badge($row) {
    $qty = (float)($row['products_quantity'] ?? 0);
    if (!zenx_has_shipping_column()) {
        // Stock store (no Shipping column): quantity on hand is the only
        // truth available — In Stock when there is some, Special Order
        // when there is none. Never "Ships from Vendor": nothing on a
        // stock store says a vendor ships it.
        if ($qty > 0) {
            return '<span class="badge text-bg-success">' . zenx_e(zenx_label('ZENX_TPL_LABEL_IN_STOCK', 'In Stock')) . '</span>';
        }
        return '<span class="badge text-bg-light text-dark border">' . zenx_e(zenx_label('ZENX_TPL_LABEL_SPECIAL_ORDER', 'Special Order')) . '</span>';
    }
    $ship = trim((string)($row['Shipping'] ?? ''));
    if (strcasecmp($ship, zenx_stock_value()) === 0) {
        // Stock with nothing on hand is orderable from the vendor, not
        // "In Stock": the badge must agree with the availability wording
        // on the product page and with the availability filter, both of
        // which call this Ships from Vendor.
        if ($qty > 0) {
            return '<span class="badge text-bg-success">' . zenx_e(zenx_label('ZENX_TPL_LABEL_IN_STOCK', 'In Stock')) . '</span>';
        }
        return '<span class="badge text-bg-secondary">' . zenx_e(zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor')) . '</span>';
    }
    // Dec 23 2026 (Jimmie): a non-Stock Shipping value is a vendor
    // shipping method/tag (e.g. RobertsQEP) — the vendor ships it, so
    // it is Ships from Vendor, not Special Order. Same when the
    // ships_from_vendor flag is set, and for Flooring (never stocked).
    // Special Order is only what is left: not stocked, no vendor
    // shipping method, not flagged vendor-shipped (e.g. labor/service
    // items with a blank Shipping field). This matches the listing
    // availability filter and the product page Availability line.
    if ($ship !== '' || !empty($row['ships_from_vendor'])
        || zenx_in_named_tree((int)($row['master_categories_id'] ?? 0), [zenx_flooring_name()])) {
        return '<span class="badge text-bg-secondary">' . zenx_e(zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor')) . '</span>';
    }
    return '<span class="badge text-bg-light text-dark border">' . zenx_e(zenx_label('ZENX_TPL_LABEL_SPECIAL_ORDER', 'Special Order')) . '</span>';
}
function zenx_product_image_url($image) {
    if (empty($image)) return '';
    return DIR_WS_IMAGES . $image;
}
/**
 * Filename-based additional images next to the main image:
 * name_01.ext, name_02.ext, ... (room scenes are usually _01).
 * Returns image paths relative to DIR_WS_IMAGES, main image NOT included.
 */
function zenx_additional_images($image, $max = 20) {
    if (empty($image)) return [];
    $base = preg_replace('/\.[^.]+$/', '', $image);
    $ext = pathinfo($image, PATHINFO_EXTENSION);
    if ($ext === '') return [];
    $out = [];
    for ($i = 1; $i <= $max; $i++) {
        $candidate = $base . '_' . sprintf('%02d', $i) . '.' . $ext;
        if (file_exists(DIR_FS_CATALOG . DIR_WS_IMAGES . $candidate)) $out[] = $candidate;
    }
    return $out;
}
/** Database additional images (zenX Additional Images manager), in sort order. */
function zenx_db_additional_images($products_id, $max = 20) {
    global $db;
    $products_id = (int)$products_id;
    if ($products_id <= 0 || !isset($db)) return [];
    $zenx_ai_table = zenx_resolved_table('products_additional_images');
    if ($zenx_ai_table === '') return [];
    $out = [];
    $r = $db->Execute("SELECT additional_image FROM " . $zenx_ai_table . "
                       WHERE products_id = " . $products_id . "
                       ORDER BY sort_order, id LIMIT " . max(1, (int)$max));
    while (!$r->EOF) {
        $file = trim((string)$r->fields['additional_image']);
        if ($file !== '' && file_exists(DIR_FS_CATALOG . DIR_WS_IMAGES . $file)) $out[] = $file;
        $r->MoveNext();
    }
    return $out;
}
/**
 * All gallery images for a product: main first, then database additional
 * images in manager sort order, then any filename-matched images not yet
 * imported into the manager (de-duplicated).
 */
function zenx_gallery_images($image, $max_additional = 20, $products_id = 0) {
    $db_images = zenx_db_additional_images($products_id, $max_additional);
    if (empty($image)) return array_slice($db_images, 0, $max_additional);
    $out = [$image];
    foreach (array_merge($db_images, zenx_additional_images($image, $max_additional)) as $file) {
        if (!in_array($file, $out, true)) $out[] = $file;
        if (count($out) > $max_additional) break;
    }
    return $out;
}
/** Fetch card rows for a list of product ids, preserving order. */
function zenx_product_rows($ids) {
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
    if (!$ids) return [];
    $sql = "SELECT " . zenx_product_row_cols() . ", " . zenx_map_cols() . " pd.products_name,
                   m.manufacturers_name, s.specials_new_products_price
            FROM " . TABLE_PRODUCTS . " p
            JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
            LEFT JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id
            LEFT JOIN " . TABLE_SPECIALS . " s ON s.products_id = p.products_id AND s.status = 1
            WHERE p.products_status = 1 AND p.products_id IN (" . implode(',', $ids) . ")";
    $r = $db->Execute($sql);
    $by = [];
    while (!$r->EOF) { $by[(int)$r->fields['products_id']] = $r->fields; $r->MoveNext(); }
    $out = [];
    foreach ($ids as $id) if (isset($by[$id])) $out[] = $by[$id];
    return $out;
}
function zenx_product_card($row, $cpath = '') {
    $id = (int)$row['products_id'];
    $url = zenx_product_url($id, $cpath);
    $img = zenx_product_image_url($row['products_image'] ?? '');
    $name = $row['products_name'] ?? '';
    // Hover swap: first additional image (usually the room scene) if present.
    $hover = '';
    if ($img) {
        $addl = zenx_additional_images($row['products_image'], 1);
        if ($addl) $hover = zenx_product_image_url($addl[0]);
    }
    $on_sale = !zenx_is_map($row) && !zenx_is_cfp($row) && isset($row['specials_new_products_price']) && $row['specials_new_products_price'] !== null
        && (float)$row['specials_new_products_price'] > 0
        && (float)$row['specials_new_products_price'] < (float)($row['products_price'] ?? 0);
    ob_start(); ?>
    <div class="col">
      <article class="card h-100 zenx-card">
        <a class="zenx-card-img<?= $hover ? ' zenx-card-img--swap' : '' ?>" href="<?= zenx_url_e($url) ?>" aria-label="<?= zenx_e($name) ?>">
          <?php if ($img) { ?>
          <img class="zenx-card-img-main" src="<?= zenx_e($img) ?>" alt="<?= zenx_e($name) ?>" loading="lazy" decoding="async">
          <?php if ($hover) { ?><img class="zenx-card-img-hover" src="<?= zenx_e($hover) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async"><?php } ?>
          <?php } else { ?><span class="zenx-noimg">Picture Coming Soon</span><?php } ?>
          <?php if ($on_sale) { ?><span class="badge text-bg-danger zenx-card-badge">Sale</span><?php } ?>
          <?php if (zenx_is_cfp($row)) { ?><span class="badge text-bg-warning zenx-card-badge zenx-card-badge--cfp"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_CALL_FOR_PRICE', 'Call for Price')) ?></span><?php } ?>
        </a>
        <div class="card-body d-flex flex-column">
          <?php if (!empty($row['manufacturers_name'])) { ?><div class="zenx-brand"><?= zenx_e($row['manufacturers_name']) ?></div><?php } ?>
          <h3 class="card-title zenx-card-title"><a href="<?= zenx_url_e($url) ?>"><?= zenx_e($name) ?></a></h3>
          <?php if (!empty($row['products_model'])) { ?><div class="small text-muted"><?= zenx_e($row['products_model']) ?></div><?php } ?>
          <div class="mt-auto pt-2">
            <div><?= zenx_price_html($row) ?></div>
            <div class="mt-1"><?= zenx_stock_badge($row) ?></div>
            <?php
            $zenx_card_qty = (float)($row['products_quantity_order_min'] ?? 1); if ($zenx_card_qty < 1) $zenx_card_qty = 1;
            $zenx_show_add = zenx_tpl_enabled('ZENX_TPL_POPUP_CART', false) && !zenx_is_cfp($row);
            // Calculator products (flooring/thinset/grout/etc.) must not be
            // added straight from a card: that bypasses the quantity
            // calculator on the product page (Dec 19, 2026). Those
            // cards get Choose Options -> product page calculator instead.
            $zenx_card_calc_mode = function_exists('zenx_calculator_mode') ? (int)zenx_calculator_mode($row) : 0;
            // Attribute products likewise: options must be chosen on the
            // product page, not bypassed from the card.
            $zenx_card_has_attributes = function_exists('zen_has_product_attributes')
                && zen_has_product_attributes($id);
            $zenx_choose_options = $zenx_show_add
                && ($zenx_card_calc_mode > 0 || $zenx_card_has_attributes);
            $zenx_choose_url = $zenx_card_calc_mode > 0 ? $url . '#zenxCalcHeading' : $url;
            $zenx_show_quickview = zenx_quickview_enabled();
            if ($zenx_show_add || $zenx_show_quickview) { ?>
            <div class="d-flex gap-2 mt-2 zenx-card-actions">
              <?php if ($zenx_show_quickview) { ?>
              <button type="button" class="btn btn-outline-primary flex-fill zenx-quickview-btn"
                      data-zenx-quickview="<?= $id ?>"
                      aria-haspopup="dialog" aria-controls="zenxQuickviewModal"
                      aria-label="Quick view <?= zenx_e($name) ?>">Quick View</button>
              <?php } ?>
              <?php if ($zenx_choose_options) { ?>
              <a class="btn btn-primary flex-fill zenx-choose-options"
                 href="<?= zenx_url_e($zenx_choose_url) ?>"
                 aria-label="Choose options for <?= zenx_e($name) ?>"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_CHOOSE_OPTIONS', 'Choose Options')) ?></a>
              <?php } elseif ($zenx_show_add) { ?>
              <button type="button" class="btn btn-primary flex-fill zenx-add-cart"
                      data-zenx-add-cart="<?= $id ?>" data-zenx-qty="<?= zenx_e(rtrim(rtrim(number_format($zenx_card_qty, 2, '.', ''), '0'), '.')) ?>"
                      aria-label="Add <?= zenx_e($name) ?> to cart">Add to Cart</button>
              <?php } ?>
            </div>
            <?php } ?>
          </div>
        </div>
      </article>
    </div>
    <?php return ob_get_clean();
}
function zenx_product_grid($rows, $cpath = '', $cols = 'row-cols-2 row-cols-md-3 row-cols-xl-4') {
    if (!$rows) return '<p class="text-muted">No products found.</p>';
    $html = '<div class="row ' . $cols . ' g-3">';
    foreach ($rows as $row) $html .= zenx_product_card($row, $cpath);
    return $html . '</div>';
}
/**
 * Top nav items: every active top-level category, in category sort order,
 * plus Brands (id 0). The legacy Parts shortcut (Replacement Parts, id 220)
 * is preserved when that category is active and is not itself top-level, so
 * expanding the checklist does not silently remove a currently shown item.
 */
function zenx_nav_items() {
    static $items = null;
    if ($items !== null) return $items;
    global $db;
    $items = [];
    if (!empty($db) && defined('TABLE_CATEGORIES') && defined('TABLE_CATEGORIES_DESCRIPTION')) {
        $language_id = (int)($_SESSION['languages_id'] ?? 1);
        if ($language_id <= 0) $language_id = 1;
        $r = $db->Execute("SELECT c.categories_id, cd.categories_name
            FROM " . TABLE_CATEGORIES . " c
            LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd
              ON cd.categories_id = c.categories_id AND cd.language_id = " . $language_id . "
            WHERE c.parent_id = 0 AND c.categories_status = 1
            ORDER BY c.sort_order, cd.categories_name, c.categories_id");
        while (!$r->EOF) {
            $id = (int)$r->fields['categories_id'];
            $label = trim((string)($r->fields['categories_name'] ?? ''));
            $items[] = [$label !== '' ? $label : 'Category #' . $id, $id];
            $r->MoveNext();
        }
        // An extra top-level link to one nested category, chosen by name in
        // Template Settings (blank = no extra link).
        $parts_name = trim(zenx_tpl_setting('ZENX_TPL_PARTS_CATEGORY', 'Replacement Parts'));
        $parts_id = $parts_name !== '' ? zenx_category_id_by_name($parts_name) : 0;
        $ids = array_map(function ($item) { return (int)$item[1]; }, $items);
        if ($parts_id > 0 && !in_array($parts_id, $ids, true)) {
            $r = $db->Execute("SELECT categories_id FROM " . TABLE_CATEGORIES
                . " WHERE categories_id = " . $parts_id . " AND categories_status = 1 LIMIT 1");
            if (!$r->EOF) $items[] = [trim(zenx_tpl_setting('ZENX_TPL_PARTS_LABEL', 'Parts')) ?: 'Parts', $parts_id];
        }
    }
    // No fallback category list: a store with no top-level categories
    // simply shows the Brands link below rather than another store's ids.
    $items[] = ['Brands', 0];
    return $items;
}
function zenx_subcategories($parent_id) {
    global $db;
    $r = $db->Execute("SELECT c.categories_id, cd.categories_name, c.categories_image
        FROM " . TABLE_CATEGORIES . " c
        JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd ON cd.categories_id = c.categories_id AND cd.language_id = " . (int)$_SESSION['languages_id'] . "
        WHERE c.parent_id = " . (int)$parent_id . " AND c.categories_status = 1
        ORDER BY c.sort_order, cd.categories_name");
    $out = [];
    while (!$r->EOF) { $out[] = $r->fields; $r->MoveNext(); }
    return $out;
}
/** Main menu items after admin show/hide choices (Header & Menu tab). */
function zenx_nav_items_visible() {
    $hidden = array_filter(array_map('trim', explode(',', zenx_tpl_setting('ZENX_TPL_NAV_HIDDEN_CATEGORIES', ''))), 'strlen');
    $hidden = array_map('intval', $hidden);
    $out = [];
    foreach (zenx_nav_items() as $item) {
        if (!in_array((int)$item[1], $hidden, true)) $out[] = $item;
    }
    return $out ?: zenx_nav_items();
}
/** Subcategories for many parents in one query, grouped by parent_id. */
function zenx_subcategories_grouped($parent_ids) {
    global $db;
    $parent_ids = array_values(array_unique(array_filter(array_map('intval', (array)$parent_ids))));
    if (!$parent_ids) return [];
    $r = $db->Execute("SELECT c.parent_id, c.categories_id, cd.categories_name, c.categories_image
        FROM " . TABLE_CATEGORIES . " c
        JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd ON cd.categories_id = c.categories_id AND cd.language_id = " . (int)$_SESSION['languages_id'] . "
        WHERE c.parent_id IN (" . implode(',', $parent_ids) . ") AND c.categories_status = 1
        ORDER BY c.parent_id, c.sort_order, cd.categories_name");
    $out = [];
    while (!$r->EOF) { $out[(int)$r->fields['parent_id']][] = $r->fields; $r->MoveNext(); }
    return $out;
}
/**
 * Active product counts per category including descendants, aggregated in
 * PHP from master_categories_id (2 queries, once per request). Only called
 * when the mega menu counts toggle is on.
 */
function zenx_category_product_counts() {
    static $counts = null;
    if ($counts !== null) return $counts;
    global $db;
    $parent = [];
    $r = $db->Execute("SELECT categories_id, parent_id FROM " . TABLE_CATEGORIES . " WHERE categories_status = 1");
    while (!$r->EOF) { $parent[(int)$r->fields['categories_id']] = (int)$r->fields['parent_id']; $r->MoveNext(); }
    $counts = [];
    $r = $db->Execute("SELECT master_categories_id, COUNT(*) AS n FROM " . TABLE_PRODUCTS
        . " WHERE products_status = 1 AND master_categories_id > 0 GROUP BY master_categories_id");
    while (!$r->EOF) {
        $cur = (int)$r->fields['master_categories_id'];
        $n = (int)$r->fields['n'];
        $guard = 0;
        while ($cur > 0 && $guard++ < 12) {
            $counts[$cur] = ($counts[$cur] ?? 0) + $n;
            $cur = $parent[$cur] ?? 0;
        }
        $r->MoveNext();
    }
    return $counts;
}
/** Category picture URL if the image file exists, else ''. */
function zenx_category_image_url($image) {
    $image = trim((string)$image);
    if ($image === '') return '';
    return is_file(DIR_FS_CATALOG . DIR_WS_IMAGES . $image) ? DIR_WS_IMAGES . $image : '';
}
/**
 * Mega menu promo banner for a main category: global banner with optional
 * per-category override (position side/bottom/off, title, text, link, image).
 * Returns [] when off or empty.
 */
function zenx_mega_banner($cat_id) {
    $banner = [
        'position' => zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_POSITION', 'off'),
        'title' => trim(zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_TITLE', '')),
        'text' => trim(zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_TEXT', '')),
        'link' => trim(zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_LINK', '')),
        'image' => basename(zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_IMAGE', '')),
    ];
    $overrides = json_decode(zenx_tpl_setting('ZENX_TPL_MEGA_BANNER_OVERRIDES', ''), true);
    $ov = (is_array($overrides) && isset($overrides[(string)(int)$cat_id]) && is_array($overrides[(string)(int)$cat_id]))
        ? $overrides[(string)(int)$cat_id] : null;
    if ($ov) {
        $pos = (string)($ov['position'] ?? 'inherit');
        if ($pos === 'off') return [];
        if (in_array($pos, ['side', 'bottom'], true)) $banner['position'] = $pos;
        foreach (['title', 'text', 'link'] as $k) {
            if (isset($ov[$k]) && trim((string)$ov[$k]) !== '') $banner[$k] = trim((string)$ov[$k]);
        }
        if (!empty($ov['image'])) $banner['image'] = basename((string)$ov['image']);
    }
    if (!in_array($banner['position'], ['side', 'bottom'], true)) return [];
    $img = '';
    if (preg_match('/^zenx-mega-banner-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', $banner['image'])) {
        $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $banner['image'];
        if (is_file($path)) $img = DIR_WS_TEMPLATE . 'images/' . $banner['image'];
    }
    if ($img === '' && $banner['title'] === '' && $banner['text'] === '') return [];
    $link = $banner['link'];
    if ($link !== '' && !preg_match('~^(?:https?://|/|\#)~i', $link)) $link = '';
    return ['position' => $banner['position'], 'title' => $banner['title'],
        'text' => $banner['text'], 'link' => $link, 'image' => $img];
}
function zenx_mega_banner_html($banner, $extra_class = '') {
    if (!$banner) return '';
    $inner = '';
    if ($banner['image'] !== '') {
        $inner .= '<img src="' . zenx_e($banner['image']) . '" alt="' . zenx_e($banner['title']) . '" loading="lazy" decoding="async">';
    }
    if ($banner['title'] !== '' || $banner['text'] !== '') {
        $inner .= '<span class="zenx-mega-banner-copy">';
        if ($banner['title'] !== '') $inner .= '<strong>' . zenx_e($banner['title']) . '</strong>';
        if ($banner['text'] !== '') $inner .= '<span>' . zenx_e($banner['text']) . '</span>';
        $inner .= '</span>';
    }
    $class = 'zenx-mega-banner zenx-mega-banner--' . $banner['position'] . ($extra_class ? ' ' . $extra_class : '');
    if ($banner['link'] !== '') {
        return '<a class="' . $class . '" href="' . zenx_e($banner['link']) . '">' . $inner . '</a>';
    }
    return '<div class="' . $class . '">' . $inner . '</div>';
}
/** Default homepage hero slides (mirrors the admin defaults). */
function zenx_home_hero_default_slides() {
    return [
        ['enabled' => 1, 'sort' => 10, 'headline' => 'Welcome to Our Store',
         'text' => 'Shop our products and services, or contact us for help choosing the right option.',
         'button' => 'Shop Now', 'link' => '/', 'image' => '', 'alt' => ''],
        ['enabled' => 1, 'sort' => 20, 'headline' => 'Visit Us',
         'text' => 'Stop by or call us — we are happy to help.',
         'button' => 'Contact Us', 'link' => '/index.php?main_page=contact_us', 'image' => '', 'alt' => ''],
    ];
}
/** Enabled homepage hero slides in display order, images resolved. */
function zenx_home_hero_slides() {
    global $db;
    $slides = json_decode(zenx_tpl_setting('ZENX_TPL_HOME_HERO_SLIDES', ''), true);
    if (!is_array($slides) || !$slides) $slides = zenx_home_hero_default_slides();
    $clean = [];
    foreach (array_slice($slides, 0, 8) as $i => $slide) {
        if (!is_array($slide) || empty($slide['enabled'])) continue;
        $image = trim((string)($slide['image'] ?? ''));
        $imageUrl = '';
        if (preg_match('/^category:(\d+)$/', $image, $m)) {
            $r = $db->Execute("SELECT categories_image FROM " . TABLE_CATEGORIES
                . " WHERE categories_id = " . (int)$m[1] . " LIMIT 1");
            if (!$r->EOF && !empty($r->fields['categories_image'])) {
                $imageUrl = zenx_category_image_url($r->fields['categories_image']);
            }
        } elseif (preg_match('/^zenx-home-slide-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', basename($image))) {
            $file = basename($image);
            if (is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file)) {
                $imageUrl = DIR_WS_TEMPLATE . 'images/' . $file;
            }
        }
        $link = trim((string)($slide['link'] ?? ''));
        if ($link !== '' && !preg_match('~^(?:https?://|/|\#|tel:|mailto:)~i', $link)) $link = '';
        $entry = [
            'sort' => max(1, min(999, (int)($slide['sort'] ?? (($i + 1) * 10)))),
            'headline' => trim((string)($slide['headline'] ?? '')),
            'text' => trim((string)($slide['text'] ?? '')),
            'button' => trim((string)($slide['button'] ?? '')),
            'link' => $link,
            'image_url' => $imageUrl,
            'alt' => trim((string)($slide['alt'] ?? '')),
            '_index' => $i,
        ];
        if ($entry['headline'] !== '' || $entry['text'] !== '' || $entry['image_url'] !== '') {
            $clean[] = $entry;
        }
    }
    usort($clean, function ($a, $b) {
        return ($a['sort'] <=> $b['sort']) ?: ($a['_index'] <=> $b['_index']);
    });
    foreach ($clean as &$entry) unset($entry['_index']);
    return $clean;
}
/**
 * Homepage hero slideshow HTML, or '' for the static banner.
 * Static is the default and renders the original banner in the template;
 * slideshow with no enabled slides also falls back to static.
 */
function zenx_home_hero_html() {
    if (zenx_tpl_setting('ZENX_TPL_HOME_HERO_MODE', 'static') !== 'slideshow') return '';
    $slides = zenx_home_hero_slides();
    if (!$slides) return '';
    $autoplay = zenx_tpl_enabled('ZENX_TPL_HOME_HERO_AUTOPLAY', true);
    $interval = max(3, min(15, (int)zenx_tpl_setting('ZENX_TPL_HOME_HERO_INTERVAL', '6')));
    $arrows = zenx_tpl_enabled('ZENX_TPL_HOME_HERO_ARROWS', true) && count($slides) > 1;
    $dots = zenx_tpl_enabled('ZENX_TPL_HOME_HERO_DOTS', true) && count($slides) > 1;
    ob_start(); ?>
<section class="zenx-hero zenx-hero--slideshow carousel slide mb-4" id="zenxHomeHero"
  data-zenx-home-hero data-zenx-hero-autoplay="<?= $autoplay ? '1' : '0' ?>"
  data-zenx-hero-interval="<?= $interval ?>"
  aria-roledescription="carousel" aria-label="Homepage highlights">
  <?php if ($dots) { ?>
  <div class="carousel-indicators">
    <?php foreach ($slides as $i => $slide) { ?>
    <button type="button" data-bs-target="#zenxHomeHero" data-bs-slide-to="<?= $i ?>"
      class="<?= $i === 0 ? 'active' : '' ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?>
      aria-label="Slide <?= $i + 1 ?><?= $slide['headline'] !== '' ? ': ' . zenx_e($slide['headline']) : '' ?>"></button>
    <?php } ?>
  </div>
  <?php } ?>
  <div class="carousel-inner">
    <?php foreach ($slides as $i => $slide) { ?>
    <article class="carousel-item zenx-hero-slide<?= $i === 0 ? ' active' : '' ?>"
      aria-roledescription="slide" aria-label="<?= ($i + 1) . ' of ' . count($slides) ?>">
      <?php if ($slide['image_url'] !== '') { ?>
      <img class="zenx-hero-slide-img" src="<?= zenx_e($slide['image_url']) ?>"
        alt="<?= zenx_e($slide['alt']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
      <div class="zenx-hero-slide-shade" aria-hidden="true"></div>
      <?php } ?>
      <div class="zenx-hero-slide-copy">
        <?php if ($slide['headline'] !== '') {
            $tag = $i === 0 ? 'h1' : 'h2'; ?>
        <<?= $tag ?> class="display-6"><?= zenx_e($slide['headline']) ?></<?= $tag ?>>
        <?php } ?>
        <?php if ($slide['text'] !== '') { ?><p class="lead mb-3"><?= zenx_e($slide['text']) ?></p><?php } ?>
        <?php if ($slide['button'] !== '' && $slide['link'] !== '') { ?>
        <div><a class="btn btn-light btn-lg fw-semibold" href="<?= zenx_e($slide['link']) ?>"><?= zenx_e($slide['button']) ?></a></div>
        <?php } ?>
      </div>
    </article>
    <?php } ?>
  </div>
  <?php if ($arrows) { ?>
  <button class="carousel-control-prev" type="button" data-bs-target="#zenxHomeHero" data-bs-slide="prev">
    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Previous slide</span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#zenxHomeHero" data-bs-slide="next">
    <span class="carousel-control-next-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Next slide</span>
  </button>
  <?php } ?>
</section>
<?php
    return ob_get_clean();
}
/** Extra utility-banner links from a Label | URL textarea. */
function zenx_utility_custom_links($setting_key) {
    $links = [];
    foreach (preg_split('/\r\n|\r|\n/', zenx_decode_entities(zenx_tpl_setting($setting_key, ''))) as $line) {
        $parts = array_map('trim', explode('|', trim($line), 2));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') continue;
        if (!preg_match('~^(?:https?://|/|\#)~i', $parts[1])) continue;
        $links[] = ['label' => $parts[0], 'url' => $parts[1], 'external' => (bool)preg_match('~^https?://~i', $parts[1])];
    }
    return $links;
}
/**
 * Resources dropdown links: EZ-Pages marked for the header, in header sort
 * order (same source as the the previous template Resources dropdown), plus any extra
 * Label | URL links from Template Settings.
 */
function zenx_utility_resource_links() {
    global $db;
    $links = [];
    if (!empty($db) && defined('TABLE_EZPAGES') && defined('TABLE_EZPAGES_CONTENT')) {
        $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
        $r = $db->Execute("SELECT e.pages_id, e.alt_url, e.alt_url_external,
                e.page_open_new_window, e.page_is_ssl, c.pages_title
            FROM " . TABLE_EZPAGES . " e
            JOIN " . TABLE_EZPAGES_CONTENT . " c
              ON c.pages_id = e.pages_id AND c.languages_id = " . $language_id . "
            WHERE e.status_header = 1
            ORDER BY e.header_sort_order, c.pages_title, e.pages_id");
        while (!$r->EOF) {
            $label = trim((string)$r->fields['pages_title']);
            $alt = trim((string)($r->fields['alt_url'] ?? ''));
            $alt_external = trim((string)($r->fields['alt_url_external'] ?? ''));
            if ($label !== '') {
                if ($alt_external !== '') {
                    $url = $alt_external;
                    $external = true;
                } elseif ($alt !== '') {
                    $url = $alt;
                    $external = (bool)preg_match('~^https?://~i', $alt);
                } else {
                    $page = defined('FILENAME_PAGE') ? FILENAME_PAGE : 'page';
                    $url = zen_href_link($page, 'id=' . (int)$r->fields['pages_id'],
                        !empty($r->fields['page_is_ssl']) ? 'SSL' : 'NONSSL');
                    $external = false;
                }
                $links[] = ['label' => $label, 'url' => $url, 'external' => $external,
                    'new_window' => !empty($r->fields['page_open_new_window'])];
            }
            $r->MoveNext();
        }
    }
    $catalog_links = [];
    $catalog_helper = __DIR__ . '/zenx_catalog_downloads.php';
    if (is_file($catalog_helper)) {
        require_once $catalog_helper;
        if (function_exists('zenx_catalog_available') && zenx_catalog_available()) {
            $catalog_links[] = ['label' => 'Download Our Catalog',
                'url' => zenx_catalog_page_url(),
                'external' => false, 'new_window' => false];
        }
    }
    return array_merge($catalog_links, $links, zenx_utility_custom_links('ZENX_TPL_UTILITY_RESOURCES_LINKS'));
}
/** Customer Services dropdown links (same set as the the previous template dropdown). */
function zenx_utility_customer_links($logged_in = false) {
    $links = [];
    $add = function ($label, $page, $params = '', $ssl = 'SSL') use (&$links) {
        if ($page) $links[] = ['label' => $label, 'url' => zen_href_link($page, $params, $ssl), 'external' => false];
    };
    if (!defined('DEFINE_SHIPPINGINFO_STATUS') || DEFINE_SHIPPINGINFO_STATUS <= 1) {
        $add('Shipping & Returns', defined('FILENAME_SHIPPING') ? FILENAME_SHIPPING : 'shippinginfo');
    }
    if (!defined('DEFINE_PRIVACY_STATUS') || DEFINE_PRIVACY_STATUS <= 1) {
        $add('Privacy Notice', defined('FILENAME_PRIVACY') ? FILENAME_PRIVACY : 'privacy');
    }
    if (!defined('DEFINE_CONDITIONS_STATUS') || DEFINE_CONDITIONS_STATUS <= 1) {
        $add('Conditions of Use', defined('FILENAME_CONDITIONS') ? FILENAME_CONDITIONS : 'conditions');
    }
    $add('Contact Us', defined('FILENAME_CONTACT_US') ? FILENAME_CONTACT_US : 'contact_us');
    if (defined('FILENAME_ORDER_STATUS')) $add('Order Status', FILENAME_ORDER_STATUS);
    if ($logged_in && defined('FILENAME_ACCOUNT_HISTORY')) {
        $add('Returns', FILENAME_ACCOUNT_HISTORY, 'action=returns_request');
    } elseif (defined('FILENAME_RETURNS_REQUEST')) {
        // Guest: order lookup first (the returns form itself needs an order).
        $add('Returns', FILENAME_RETURNS_REQUEST);
    } elseif (defined('FILENAME_RETURNS')) {
        $add('Returns', FILENAME_RETURNS);
    }
    return array_merge($links, zenx_utility_custom_links('ZENX_TPL_UTILITY_CUSTOMER_LINKS'));
}
function zenx_utility_dropdown_html($id, $label, $links) {
    if (!$links || trim((string)$label) === '') return '';
    $html = '<div class="dropdown zenx-utility-dropdown">'
        . '<button class="btn btn-link zenx-utility-link dropdown-toggle" type="button" id="' . zenx_e($id) . '"'
        . ' data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">' . zenx_e($label) . '</button>'
        . '<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="' . zenx_e($id) . '">';
    foreach ($links as $link) {
        $target = (!empty($link['external']) || !empty($link['new_window']))
            ? ' target="_blank" rel="noopener"' : '';
        $html .= '<li><a class="dropdown-item" href="' . zenx_url_e($link['url']) . '"' . $target . '>'
            . zenx_e($link['label']) . '</a></li>';
    }
    return $html . '</ul></div>';
}
/**
 * Second top utility banner: rotating welcome messages left, Resources and
 * Customer Services dropdowns right . Returns ''
 * when disabled or when there is nothing to show.
 */
function zenx_utility_banner_html($logged_in = false) {
    if (!zenx_tpl_enabled('ZENX_TPL_UTILITY_ENABLED', true)) return '';
    $messages = [];
    $default_messages = "Welcome to our store\nShop products and services online\nContact us for help";
    foreach (preg_split('/\r\n|\r|\n/', zenx_decode_entities(zenx_tpl_setting('ZENX_TPL_UTILITY_MESSAGES', $default_messages))) as $line) {
        $line = trim($line);
        if ($line !== '') $messages[] = $line;
    }
    $resources = zenx_tpl_enabled('ZENX_TPL_UTILITY_RESOURCES_ENABLED', true)
        ? zenx_utility_dropdown_html('zenxUtilityResources',
            zenx_decode_entities(zenx_tpl_setting('ZENX_TPL_UTILITY_RESOURCES_LABEL', 'Resources')),
            zenx_utility_resource_links()) : '';
    $customer = zenx_tpl_enabled('ZENX_TPL_UTILITY_CUSTOMER_ENABLED', true)
        ? zenx_utility_dropdown_html('zenxUtilityCustomer',
            zenx_decode_entities(zenx_tpl_setting('ZENX_TPL_UTILITY_CUSTOMER_LABEL', 'Customer Services')),
            zenx_utility_customer_links($logged_in)) : '';
    $phone_html = '';
    if (zenx_tpl_enabled('ZENX_TPL_UTILITY_SHOW_PHONE', false)) {
        $phone_html = zenx_call_us_phone_link_html(null, 'zenx-utility-link');
    }
    $hours_html = '';
    if (zenx_tpl_enabled('ZENX_TPL_UTILITY_SHOW_HOURS', false)) {
        $hours = trim(zenx_tpl_setting('ZENX_TPL_HEADER_HOURS', ''));
        if ($hours !== '') $hours_html = '<span class="zenx-utility-hours">' . zenx_e($hours) . '</span>';
    }
    $account_html = '';
    if (zenx_tpl_enabled('ZENX_TPL_UTILITY_SHOW_ACCOUNT', false)) {
        $account_html = $logged_in
            ? '<a class="zenx-utility-link" href="' . zenx_url_e(zen_href_link(defined('FILENAME_ACCOUNT') ? FILENAME_ACCOUNT : 'account', '', 'SSL')) . '">My Account</a>'
            : '<a class="zenx-utility-link" href="' . zenx_url_e(zen_href_link(defined('FILENAME_LOGIN') ? FILENAME_LOGIN : 'login', '', 'SSL')) . '">Sign In</a>';
    }
    if (!$messages && $resources === '' && $customer === ''
        && $phone_html === '' && $hours_html === '' && $account_html === '') return '';
    $bg = zenx_tpl_setting('ZENX_TPL_UTILITY_BG', '#0f2745');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) $bg = '#0f2745';
    $text = zenx_tpl_setting('ZENX_TPL_UTILITY_TEXT', '#ffffff');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $text)) $text = '#ffffff';
    // Same contrast guard as the header/footer pairs: a text colour that
    // fails WCAG 4.5:1 on the chosen banner background swaps to white or
    // navy, whichever reads best, so the banner never goes white-on-white.
    $text = zenx_contrast_guard_text(strtolower($bg), strtolower($text));
    $rotate = count($messages) > 1 && zenx_tpl_enabled('ZENX_TPL_UTILITY_ROTATE', true);
    $html = '<div class="zenx-utility-bar" style="--zenx-utility-bg:' . zenx_e(strtolower($bg))
        . ';--zenx-utility-text:' . zenx_e(strtolower($text)) . '">'
        . '<div class="container-xl zenx-utility-inner">';
    if ($messages) {
        $html .= '<div class="zenx-utility-messages"' . ($rotate ? ' data-zenx-utility-rotate="1"' : '') . '>';
        foreach ($messages as $i => $message) {
            $html .= '<span class="zenx-utility-message' . ($i === 0 ? ' is-active' : '') . '">'
                . zenx_e($message) . '</span>';
        }
        $html .= '</div>';
    }
    $html .= '<nav class="zenx-utility-links" aria-label="Resources and customer services">'
        . $hours_html . $phone_html . $account_html . $resources . $customer
        . '</nav></div></div>';
    return $html;
}
function zenx_color_families() {
    return [
        'tan' => 'Tan & Beige', 'gray' => 'Gray & Silver', 'brown' => 'Brown',
        'white' => 'White & Cream', 'blue' => 'Blue', 'black' => 'Black',
        'green' => 'Green', 'red' => 'Red & Burgundy', 'orange' => 'Orange & Rust',
        'yellow' => 'Yellow & Gold', 'pink' => 'Pink & Purple', 'multi' => 'Multi / Other',
    ];
}

/** Template Settings (Tools > zenX Template Settings). Safe defaults if plugin absent. */
/**
 * Setting lookup with legacy dual-read: the zenX name wins, and the
 * pre-rename legacy name (same key with the old prefix, as stored by
 * companion plugins installed before the rename) is honoured when the
 * zenX name is not defined. Returns [found, value].
 */
function zenx_setting_value($key) {
    if (defined($key)) return [true, constant($key)];
    if (strpos($key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr($key, 5);
        if (defined($legacy)) return [true, constant($legacy)];
    }
    return [false, null];
}
function zenx_tpl_setting($key, $default = '') {
    [$found, $value] = zenx_setting_value($key);
    return $found ? (string)$value : (string)$default;
}
function zenx_tpl_layout_mode() {
    return zenx_tpl_setting('ZENX_TPL_LAYOUT_MODE', 'wide') === 'boxed' ? 'boxed' : 'wide';
}
/** Validated zenX style variant classes for the body element. */
function zenx_tpl_style_classes() {
    $styles = [
        'ZENX_TPL_HEADER_STYLE' => ['zenx-header-style-', ['classic','centered','compact','dark','minimal','search-first']],
        'ZENX_TPL_HOME_LAYOUT' => ['zenx-home-layout-', ['classic','showcase','compact','editorial','catalog','centered']],
        'ZENX_TPL_FOOTER_STYLE' => ['zenx-footer-style-', ['classic','centered','compact','light','minimal','mega']],
        'ZENX_TPL_CATEGORY_TILE_STYLE' => ['zenx-category-tile-', ['classic','overlay','circle','list','minimal','editorial']],
        'ZENX_TPL_CATEGORY_LABEL_STYLE' => ['zenx-category-label-', ['classic','centered','uppercase','pill','bar','overlay','accent']],
        'ZENX_TPL_PRODUCT_BADGE_STYLE' => ['zenx-product-badge-', ['classic','pill','ribbon','circle','corner','minimal','bottom']],
        'ZENX_TPL_LISTING_STYLE' => ['zenx-listing-', ['classic','compact','borderless','shadow','list','editorial']],
    ];
    $classes = [];
    foreach ($styles as $key => [$prefix, $allowed]) {
        $value = zenx_tpl_setting($key, 'classic');
        $classes[] = $prefix . (in_array($value, $allowed, true) ? $value : 'classic');
    }
    return implode(' ', $classes);
}
/** Breadcrumb style settings, validated. Defaults = the classic simple trail. */
function zenx_breadcrumb_style() {
    $style = zenx_tpl_setting('ZENX_TPL_BREADCRUMB_STYLE', 'simple');
    return in_array($style, ['simple', 'pill', 'chevron', 'slash'], true) ? $style : 'simple';
}
function zenx_breadcrumb_separator() {
    $choice = zenx_tpl_setting('ZENX_TPL_BREADCRUMB_SEPARATOR', 'auto');
    if (zenx_breadcrumb_style() === 'chevron') return '';
    $map = ['chevron' => '›', 'slash' => '/', 'arrow' => '→', 'dot' => '•', 'pipe' => '|', 'none' => ''];
    if (isset($map[$choice])) return $map[$choice];
    return zenx_breadcrumb_style() === 'slash' ? '/' : '›';
}
/**
 * Breadcrumb trail HTML in the chosen style. Visual only: the SEO
 * BreadcrumbList JSON-LD is built separately by zenX Structured Data
 * from the same trail data and is not affected by styling.
 */
function zenx_breadcrumb_html($breadcrumb) {
    $style = zenx_breadcrumb_style();
    $sep = zenx_breadcrumb_separator();
    $sepHtml = $sep === '' ? '' : '<span class="zenx-crumb-sep" aria-hidden="true">' . zenx_e($sep) . '</span>';
    $trail = $breadcrumb->trail($sepHtml, '<span class="zenx-crumb">', '</span>');
    // Mark the final crumb as the current page for assistive tech.
    $pos = strrpos($trail, '<span class="zenx-crumb">');
    if ($pos !== false) {
        $trail = substr_replace($trail, '<span class="zenx-crumb" aria-current="page">', $pos, strlen('<span class="zenx-crumb">'));
    }
    if (zenx_tpl_enabled('ZENX_TPL_BREADCRUMB_HOME_ICON', false)) {
        $icon = '<span class="zenx-crumb-home" aria-hidden="true"><svg viewBox="0 0 16 16" width="1em" height="1em" fill="currentColor" focusable="false"><path d="M8 1 1 7h2v7h4V9h2v5h4V7h2z"/></svg></span>';
        $linkPos = strpos($trail, '<a ');
        $textPos = $linkPos === false ? false : strpos($trail, '>', $linkPos);
        if ($textPos !== false) {
            $trail = substr_replace($trail, $icon, $textPos + 1, 0);
        } else {
            $trail = str_replace('<span class="zenx-crumb">', '<span class="zenx-crumb">' . $icon, $trail);
        }
    }
    $color = static function ($key, $default) {
        $value = strtolower(trim(zenx_tpl_setting($key, $default)));
        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : $default;
    };
    $size = (int)zenx_tpl_setting('ZENX_TPL_BREADCRUMB_SIZE', '14');
    $size = max(11, min(20, $size));
    // Guard link/text against the background they actually sit on: the
    // pill/chevron chip colour, or the white page for simple/slash.
    $crumbBg = $color('ZENX_TPL_BREADCRUMB_COLOR_BG', '#eef4fa');
    $crumbOn = in_array($style, ['pill', 'chevron'], true) ? $crumbBg : '#ffffff';
    $vars = '--zenx-crumb-link:' . zenx_contrast_guard_text($crumbOn, $color('ZENX_TPL_BREADCRUMB_COLOR_LINK', '#1f6fb2'))
        . ';--zenx-crumb-text:' . zenx_contrast_guard_text($crumbOn, $color('ZENX_TPL_BREADCRUMB_COLOR_TEXT', '#6c757d'))
        . ';--zenx-crumb-bg:' . $crumbBg
        . ';--zenx-crumb-sep:' . $color('ZENX_TPL_BREADCRUMB_COLOR_SEPARATOR', '#adb5bd')
        . ';--zenx-crumb-size:' . $size . 'px';
    return '<nav aria-label="Breadcrumb" class="zenx-breadcrumb zenx-breadcrumb--' . $style
        . ' mb-3" style="' . $vars . '">' . $trail . '</nav>';
}
function zenx_tpl_enabled($key, $default = false) {
    [$found, $value] = zenx_setting_value($key);
    if (!$found) return (bool)$default;
    return $value === '1' || $value === 1 || $value === true;
}

/**
 * Optional companion-plugin endpoints. These features are OFF by default in
 * the template alone: they render only when the matching setting has been
 * explicitly turned on (the constant exists and is '1') AND the endpoint
 * that serves them is actually present, so a stock store never shows a
 * form, button or link that posts to a missing endpoint.
 */
function zenx_tpl_setting_explicitly_on($key) {
    [$found, $value] = zenx_setting_value($key);
    return $found && ($value === '1' || $value === 1 || $value === true);
}
/** True when an Ajax endpoint class file ships in an installed plugin or the catalog tree.
 * The pre-rename legacy class name (zcJns*) is accepted as a fallback so
 * companion plugins installed before the rename keep working. */
function zenx_ajax_endpoint_exists($class) {
    $classes = [$class];
    if (strpos($class, 'zcZenx') === 0) $classes[] = 'zcJns' . substr($class, 6);
    foreach ($classes as $candidate_class) {
        if (class_exists($candidate_class, false)) return true;
        if (!defined('DIR_FS_CATALOG')) continue;
        if (is_file(DIR_FS_CATALOG . 'includes/classes/ajax/' . $candidate_class . '.php')) return true;
        $glob = glob(DIR_FS_CATALOG . 'zc_plugins/*/v*/catalog/includes/classes/ajax/' . $candidate_class . '.php');
        if (!empty($glob)) return true;
    }
    return false;
}
/** Ajax act name for an endpoint suffix ('Cart', 'Quickview', ...):
 * the zenX act when that class exists, else the legacy act name. */
function zenx_ajax_class_file_exists($class) {
    if (class_exists($class, false)) return true;
    if (!defined('DIR_FS_CATALOG')) return false;
    if (is_file(DIR_FS_CATALOG . 'includes/classes/ajax/' . $class . '.php')) return true;
    $glob = glob(DIR_FS_CATALOG . 'zc_plugins/*/v*/catalog/includes/classes/ajax/' . $class . '.php');
    return !empty($glob);
}
function zenx_ajax_act_name($suffix) {
    if (zenx_ajax_class_file_exists('zcZenx' . $suffix)) return 'zenx' . $suffix;
    if (zenx_ajax_class_file_exists('zcJns' . $suffix)) return 'jns' . $suffix;
    return 'zenx' . $suffix;
}
function zenx_newsletter_endpoint_exists() {
    // Legacy names are the pre-rename companion plugin's; either works.
    if (defined('TABLE_ZENX_NEWSLETTER_SIGNUPS') || defined('TABLE_JNS_NEWSLETTER_SIGNUPS')) return true;
    if (class_exists('zcObserverZenxNewsletterSignup', false)
        || class_exists('zcObserverJnsNewsletterSignup', false)) return true;
    if (!defined('DIR_FS_CATALOG')) return false;
    if (is_file(DIR_FS_CATALOG . 'zenx-newsletter-signup.php')
        || is_file(DIR_FS_CATALOG . 'jns-newsletter-signup.php')) return true;
    foreach (['zcZenxNewsletterSignup', 'zcJnsNewsletterSignup'] as $ajax_class) {
        $glob = glob(DIR_FS_CATALOG . 'zc_plugins/*/v*/catalog/includes/classes/ajax/' . $ajax_class . '.php');
        if (!empty($glob)) return true;
    }
    return false;
}
/** Signup endpoint filename that actually exists (zenX name preferred,
 * legacy pre-rename name as fallback). */
function zenx_newsletter_signup_file() {
    if (defined('DIR_FS_CATALOG') && !is_file(DIR_FS_CATALOG . 'zenx-newsletter-signup.php')
        && is_file(DIR_FS_CATALOG . 'jns-newsletter-signup.php')) {
        return 'jns-newsletter-signup.php';
    }
    return 'zenx-newsletter-signup.php';
}
/** Footer newsletter form: explicit setting + signup endpoint present. */
function zenx_newsletter_footer_enabled() {
    return zenx_tpl_setting_explicitly_on('ZENX_TPL_NEWSLETTER_ENABLED')
        && zenx_newsletter_endpoint_exists();
}
/** Homepage newsletter pop-up: explicit setting + signup endpoint present. */
function zenx_newsletter_popup_enabled() {
    return zenx_tpl_setting_explicitly_on('ZENX_TPL_NEWSLETTER_POPUP_ENABLED')
        && zenx_newsletter_endpoint_exists();
}
/** Product Quick View: explicit setting + Ajax endpoint present. */
function zenx_quickview_enabled() {
    return zenx_tpl_setting_explicitly_on('ZENX_TPL_QUICKVIEW')
        && zenx_ajax_endpoint_exists('zcZenxQuickview');
}
/** Instant search suggestions: explicit setting + Ajax endpoint present. */
function zenx_search_suggestions_enabled() {
    return zenx_tpl_setting_explicitly_on('ZENX_TPL_SEARCH_SUGGESTIONS')
        && zenx_ajax_endpoint_exists('zcZenxSearchSuggestions');
}
/** True when a report_a_price page actually exists in this store: either
 * copied into the catalog tree or provided by an installed encapsulated
 * plugin (the zenX Beat-a-Price / Report a Price companion plugin). */
function zenx_report_price_page_exists() {
    if (!defined('DIR_FS_CATALOG')) return false;
    if (is_file(DIR_FS_CATALOG . 'includes/modules/pages/report_a_price/header_php.php')) return true;
    $glob = glob(DIR_FS_CATALOG . 'zc_plugins/*/v*/catalog/includes/modules/pages/report_a_price/header_php.php');
    return !empty($glob);
}
/** Product-page "Report a Price" button + Beat-a-Price promise: only when
 * the companion plugin has explicitly turned it on (its installer sets
 * ZENX_REPORT_PRICE_ENABLED) AND the page it links to exists. Off by
 * default on a stock store, which has neither. */
function zenx_report_price_enabled() {
    return zenx_tpl_setting_explicitly_on('ZENX_REPORT_PRICE_ENABLED')
        && zenx_report_price_page_exists();
}
/** GA4 Measurement ID, validated; '' when unset/invalid. */
function zenx_tpl_ga4_id() {
    $id = strtoupper(trim(zenx_tpl_setting('ZENX_TPL_GA4_MEASUREMENT_ID', '')));
    return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : '';
}
/**
 * Google Analytics 4 storefront tag + ecommerce events.
 * Emits nothing unless enabled in Template Settings AND a valid
 * Measurement ID is saved (off by default, so a test store sends no data).
 * Events: page_view (automatic via config), view_item, add_to_cart,
 * begin_checkout, purchase (once, just-completed order only), search.
 */
function zenx_tpl_ga4_html($current_page_base = '') {
    if (!zenx_tpl_enabled('ZENX_TPL_GA4_ENABLED', false)) return '';
    $id = zenx_tpl_ga4_id();
    if ($id === '') return '';
    $page = (string)$current_page_base;
    if (stripos($page, 'zxpos') !== false) return ''; // point-of-sale screens are staff, not shoppers
    global $db;
    $currency = defined('DEFAULT_CURRENCY') ? DEFAULT_CURRENCY : 'USD';
    $events = [];
    $item = function ($pid, $name, $model, $price, $qty = 1) {
        $it = ['item_id' => (string)($model !== '' && $model !== null ? $model : $pid),
               'item_name' => (string)$name, 'quantity' => max(1, (float)$qty)];
        if ($price !== null && $price !== '' && (float)$price > 0) $it['price'] = round((float)$price, 2);
        return $it;
    };
    // view_item on product pages (price omitted for Call for Price).
    if (zenx_tpl_enabled('ZENX_TPL_GA4_EVENT_VIEW_ITEM', true)
        && preg_match('/product_info/', $page) && !empty($_GET['products_id']) && is_scalar($_GET['products_id'])) {
        $pid = (int)$_GET['products_id'];
        $r = $db->Execute("SELECT p.products_model, p.products_price, p.product_is_call, " . zenx_map_cols() . "
                pd.products_name, s.specials_new_products_price
            FROM " . TABLE_PRODUCTS . " p
            LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id
                AND pd.language_id = " . (int)($_SESSION['languages_id'] ?? 1) . "
            LEFT JOIN " . TABLE_SPECIALS . " s ON s.products_id = p.products_id AND s.status = 1
            WHERE p.products_id = " . $pid . " LIMIT 1");
        if (!$r->EOF) {
            $price = !empty($r->fields['product_is_call']) ? null
                : (!empty($r->fields['map_enabled']) && (float)($r->fields['map_price'] ?? 0) > 0
                    ? $r->fields['map_price']
                    : ($r->fields['specials_new_products_price'] ?? $r->fields['products_price']));
            $events[] = ['view_item', ['currency' => $currency,
                'value' => $price === null ? 0 : round((float)$price, 2),
                'items' => [$item($pid, $r->fields['products_name'] ?? '', $r->fields['products_model'] ?? '', $price)]]];
        }
    }
    // search on results page.
    if (zenx_tpl_enabled('ZENX_TPL_GA4_EVENT_SEARCH', true)
        && $page === 'advanced_search_result' && !empty($_GET['keyword']) && is_string($_GET['keyword'])) {
        $events[] = ['search', ['search_term' => substr(strip_tags($_GET['keyword']), 0, 100)]];
    }
    // begin_checkout on first checkout step, with cart items.
    if (zenx_tpl_enabled('ZENX_TPL_GA4_EVENT_BEGIN_CHECKOUT', true)
        && in_array($page, ['checkout_one', 'checkout_shipping'], true)
        && isset($_SESSION['cart']) && is_object($_SESSION['cart'])
        && method_exists($_SESSION['cart'], 'get_products')) {
        $items = []; $value = 0;
        foreach ((array)$_SESSION['cart']->get_products() as $cp) {
            $items[] = $item($cp['id'] ?? '', $cp['name'] ?? '', $cp['model'] ?? '',
                $cp['final_price'] ?? ($cp['price'] ?? null), $cp['quantity'] ?? 1);
            $value += (float)($cp['final_price'] ?? ($cp['price'] ?? 0)) * (float)($cp['quantity'] ?? 1);
        }
        if ($items) {
            $events[] = ['begin_checkout', ['currency' => $currency,
                'value' => round($value, 2), 'items' => $items]];
        }
    }
    // purchase once: only when checkout_success carries a just-created
    // order summary (core unsets it, so a refresh does not re-fire).
    if (zenx_tpl_enabled('ZENX_TPL_GA4_EVENT_PURCHASE', true)
        && $page === 'checkout_success'
        && !empty($GLOBALS['order_summary']) && !empty($GLOBALS['zv_orders_id'])) {
        $oid = (int)$GLOBALS['zv_orders_id'];
        $o = $db->Execute("SELECT currency FROM " . TABLE_ORDERS
            . " WHERE orders_id = " . $oid
            . " AND customers_id = " . (int)($_SESSION['customer_id'] ?? 0) . " LIMIT 1");
        if (!$o->EOF) {
            $totals = [];
            $t = $db->Execute("SELECT class, value FROM " . TABLE_ORDERS_TOTAL
                . " WHERE orders_id = " . $oid);
            while (!$t->EOF) { $totals[$t->fields['class']] = (float)$t->fields['value']; $t->MoveNext(); }
            $items = [];
            $ip = $db->Execute("SELECT products_id, products_model, products_name,"
                . " products_price, products_quantity FROM " . TABLE_ORDERS_PRODUCTS
                . " WHERE orders_id = " . $oid);
            while (!$ip->EOF) {
                $items[] = $item($ip->fields['products_id'], $ip->fields['products_name'],
                    $ip->fields['products_model'], $ip->fields['products_price'],
                    $ip->fields['products_quantity']);
                $ip->MoveNext();
            }
            $events[] = ['purchase', [
                'transaction_id' => (string)$oid,
                'currency' => $o->fields['currency'] ?: $currency,
                'value' => round($totals['ot_total'] ?? 0, 2),
                'shipping' => round($totals['ot_shipping'] ?? 0, 2),
                'tax' => round($totals['ot_tax'] ?? 0, 2),
                'items' => $items,
            ]];
        }
    }
    $html = '<!-- Google Analytics 4 (zenX Template Settings) -->' . "\n"
        . '<script async src="https://www.googletagmanager.com/gtag/js?id=' . zenx_e($id) . '"></script>' . "\n"
        . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
        . 'gtag("js",new Date());gtag("config",' . json_encode($id) . ');';
    foreach ($events as [$name, $params]) {
        $html .= 'gtag("event",' . json_encode($name) . ','
            . json_encode($params, JSON_UNESCAPED_SLASHES) . ');';
    }
    if (zenx_tpl_enabled('ZENX_TPL_GA4_EVENT_ADD_TO_CART', true)) {
        // add_to_cart on product-page form submit and buy-now links.
        $html .= 'document.addEventListener("submit",function(e){var f=e.target;'
            . 'if(!f||!f.action||f.action.indexOf("action=add_product")===-1)return;'
            . 'var pid=(f.querySelector("[name=products_id]")||{}).value||"";'
            . 'var qty=parseFloat((f.querySelector("[name=cart_quantity]")||{}).value)||1;'
            . 'gtag("event","add_to_cart",{currency:' . json_encode($currency)
            . ',items:[{item_id:String(pid),quantity:qty}]});},true);'
            . 'document.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("a"):null;'
            . 'if(!a||!a.href||a.href.indexOf("action=buy_now")===-1)return;'
            . 'var m=a.href.match(/products_id=(\\d+)/);'
            . 'gtag("event","add_to_cart",{currency:' . json_encode($currency)
            . ',items:[{item_id:m?m[1]:"",quantity:1}]});},true);';
    }
    return $html . '</script>' . "\n";
}
/** Store phone: the Template Settings "Store phone" value
 * (ZENX_TPL_HEADER_PHONE) wins; when it is blank the store's own
 * customer-service / store telephone (Admin > Configuration > My Store)
 * is used, so call-us sections never show an empty number on a store
 * that has a telephone configured. No number is hard-coded. */
function zenx_store_phone() {
    $phone = trim(zenx_tpl_setting('ZENX_TPL_HEADER_PHONE', ''));
    if ($phone !== '') return $phone;
    foreach (['STORE_TELEPHONE_CUSTSERVICE', 'STORE_TELEPHONE'] as $constant) {
        if (defined($constant) && trim((string)constant($constant)) !== '') {
            return trim((string)constant($constant));
        }
    }
    return '';
}
/** "Call us" phone: ZENX_TPL_CALL_US_PHONE (Template Settings) when set,
 * otherwise the store phone above. This is the one number every "call us"
 * section shows (product help, footer message, Call for Price, home page
 * banner, pop-up cart, Quick View, newsletter messages, catalog downloads,
 * shipping-estimator note); the header, footer contact block, contact-page
 * map heading and invoice keep the store phone. */
function zenx_call_us_phone() {
    $phone = trim(zenx_tpl_setting('ZENX_TPL_CALL_US_PHONE', ''));
    return $phone !== '' ? $phone : zenx_store_phone();
}
/**
 * True when the store's own country (Admin > Configuration > My Store >
 * Country, STORE_COUNTRY) is in the North American Numbering Plan, where
 * numbers dial with country code +1: the United States and Canada, the US
 * territories, Bermuda and the NANP Caribbean countries. Ids are Zen
 * Cart's countries table ids (the same in 2.0.1 and 2.2.3).
 */
function zenx_store_country_is_nanp() {
    if (!defined('STORE_COUNTRY')) return false;
    $nanp = [223, 38,              // United States, Canada
        172, 88, 232, 4, 159,      // Puerto Rico, Guam, U.S. Virgin Islands,
                                   // American Samoa, Northern Mariana Islands
        7, 9, 16, 19, 24, 40, 59, 60, 86, 106, 143, 178, 179, 180, 213,
        217, 231, 248];            // Anguilla, Antigua and Barbuda, Bahamas,
                                   // Barbados, Bermuda, Cayman Islands,
                                   // Dominica, Dominican Republic, Grenada,
                                   // Jamaica, Montserrat, Saint Kitts and
                                   // Nevis, Saint Lucia, Saint Vincent and
                                   // the Grenadines, Trinidad and Tobago,
                                   // Turks and Caicos Islands, British Virgin
                                   // Islands, Sint Maarten
    return in_array((int)STORE_COUNTRY, $nanp, true);
}
/**
 * The one place a tel: link is built, for every phone link in the template.
 * A leading "+" the store typed is kept (+44 20 ... dials as +4420...;
 * "(+44) 20 ..." and the trunk zero in "+44 (0)20 ..." are understood too).
 * Without a "+", +1 is added only when the store's own country uses +1
 * (zenx_store_country_is_nanp) and the number is a ten-digit NANP number
 * (area code starting 2-9), and an eleven-digit number starting with 1 is
 * normalised to +1... only for those stores. A store anywhere else gets
 * its number dialled exactly as typed, digits only, with no country code
 * invented — a ten-digit Indian number or an eleven-digit Chinese number
 * starting with 1 is never turned into a +1 number. Anything else
 * (020 ..., 01 23 ..., short numbers) is likewise used as typed. An
 * extension ("ext. 12", "x12", "#12") is dropped from the link. Returns
 * '' when there is no dialable number.
 */
function zenx_phone_tel_href($phone) {
    $phone = trim((string)$phone);
    if ($phone === '') return '';
    // Only the first number when two are in one setting. A slash, "&" or a
    // comma can also sit inside one number, so those need more than 17 digits.
    $first = preg_split('~\s+(?:or|and)\s+|\s*[;|]\s*~i', $phone)[0];
    if (strlen(preg_replace('/\D+/', '', $first)) >= 7) $phone = $first;
    if (strlen(preg_replace('/\D+/', '', $phone)) > 17) {
        $first = preg_split('~\s*[/&,]\s*~', $phone)[0];
        if (strlen(preg_replace('/\D+/', '', $first)) >= 7) $phone = $first;
    }
    // The extension goes first, before any letter becomes a digit.
    $main = preg_replace('/(?<![a-z])(?:extension|ext)[\s.:]*\d.*$/is', '', $phone);
    $main = preg_replace('/[\s,;]*(?<![a-z])(?:x|#)\s*\d+\s*$/i', '', $main);
    // Toll-free words such as 1-800-FLOWERS.
    if (preg_match('/^((?:\+?1[\s.-]*)?\(?8(?:00|33|44|55|66|77|88)\)?)([A-Z0-9\s.-]*[A-Z][A-Z0-9\s.-]*)$/i', $main, $m)
        && !preg_match('/^(?:\D*\d){7}/', $m[2])) {
        $word = preg_replace('/[^A-Z0-9]+/', '', strtoupper($m[2]));
        if (strlen($word) < 7) return '';
        $main = $m[1] . strtr(substr($word, 0, 7), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', '22233344455566677778889999');
    }
    $main = trim($main);
    $main = ltrim($main, " \t(");
    if (strpos($main, '+') === 0) {
        // "+44 (0)20 ..." — the (0) is the local trunk prefix, not dialled
        // after a country code.
        // Italy (+39) dials that zero, so it stays.
        $main = preg_replace('/^\+\s*(\d+)\)/', '+$1', $main);
        $main = preg_replace('/^\+(?!39\b)\s*(\d[\d\s.-]*?)\(0\)/', '+$1', $main, 1);
        $digits = preg_replace('/\D+/', '', $main);
        return $digits === '' ? '' : 'tel:+' . $digits;
    }
    $digits = preg_replace('/\D+/', '', $main);
    if ($digits === '') return '';
    if (zenx_store_country_is_nanp()) {
        if (strlen($digits) === 10 && $digits[0] >= '2') return 'tel:+1' . $digits;
        if (strlen($digits) === 11 && $digits[0] === '1') return 'tel:+' . $digits;
    }
    return 'tel:' . $digits;
}
/**
 * Contrast guard shared by the configured colour pairs: if $text fails
 * WCAG 4.5:1 on $bg, return white, navy or black, whichever reads best
 * on $bg (black is what passes on a mid-gray such as #777777).
 * Both colours must be #rrggbb. html_header.php has its own copy for the
 * CSS variables it emits before this file's helpers are needed there.
 */
function zenx_contrast_guard_text($bg, $text) {
    $lum = function ($hex) {
        $c = [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
        foreach ($c as &$v) { $v /= 255; $v = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };
    $ratio = function ($a, $b) use ($lum) {
        $la = $lum($a); $lb = $lum($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    };
    if ($ratio($bg, $text) >= 4.5) return $text;
    $best = $ratio($bg, '#17365d') > $ratio($bg, '#ffffff') ? '#17365d' : '#ffffff';
    if ($ratio($bg, $best) >= 4.5) return $best;
    return $ratio($bg, '#000000') > $ratio($bg, $best) ? '#000000' : $best;
}
/** Plain-text price in the shopper's currency. */
function zenx_money($amount, $currency = null) {
    global $currencies;
    if (is_object($currencies)) {
        // $currency set: format in that currency (e.g. the store default
        // for a cached catalog PDF) instead of the shopper's own.
        $formatted = $currency !== null && $currency !== ''
            ? $currencies->format((float)$amount, true, $currency)
            : $currencies->format((float)$amount);
        return html_entity_decode(strip_tags($formatted), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '$' . number_format((float)$amount, 2);
}
/** Price in the store default currency, for shared/cached documents. */
function zenx_money_store_currency($amount) {
    return zenx_money($amount, defined('DEFAULT_CURRENCY') ? DEFAULT_CURRENCY : null);
}
function zenx_store_name() { return defined('STORE_NAME') && trim((string)STORE_NAME) !== '' ? trim((string)STORE_NAME) : 'Our Store'; }
function zenx_label($key, $default) {
    // Owner setting wins; then a language-file define (ZENX_TPL_TEXT_<name>
    // for ZENX_TPL_LABEL_<name>) so labels can be translated; then default.
    [$found, $value] = zenx_setting_value($key);
    if ($found && trim((string)$value) !== '') return trim(zenx_decode_entities((string)$value));
    $lang_key = 'ZENX_TPL_TEXT_' . preg_replace('/^ZENX_TPL_(?:LABEL_)?/', '', $key);
    if (defined($lang_key) && trim((string)constant($lang_key)) !== '') return (string)constant($lang_key);
    return $default;
}
function zenx_call_for_price_text() { $phone = zenx_call_us_phone(); return zenx_label('ZENX_TPL_LABEL_CALL_FOR_PRICE', 'Call for Price') . ($phone !== '' ? ' — ' . $phone : ''); }
function zenx_phone_link_html($label = null, $phone = null, $class = '') {
    $phone = $phone === null ? zenx_store_phone() : trim((string)$phone);
    if ($phone === '') return '';
    $href = zenx_phone_tel_href($phone);
    $text = zenx_e($label ?? $phone);
    if ($href === '') return $text;
    return '<a href="' . zenx_e($href) . '"'
        . ($class !== '' ? ' class="' . zenx_e($class) . '"' : '')
        . '>' . $text . '</a>';
}
/** Linked call-us number (see zenx_call_us_phone); '' when none is set. */
function zenx_call_us_phone_link_html($label = null, $class = '') {
    $phone = zenx_call_us_phone();
    return zenx_phone_link_html($label ?? $phone, $phone, $class);
}
function zenx_tpl_thumb_position() {
    $position = zenx_tpl_setting('ZENX_TPL_IMG_THUMB_POSITION', 'bottom');
    return in_array($position, ['bottom', 'left', 'right'], true) ? $position : 'bottom';
}
function zenx_tpl_image_style() {
    $styles = ['zen-default', 'lightbox', 'slider-lightbox',
        'slider-zoom-lightbox', 'elevate-vertical', 'elevate-horizontal'];
    $style = zenx_tpl_setting('ZENX_TPL_IMG_STYLE', '');
    if (in_array($style, $styles, true)) return $style;
    // Preserve the old separate toggles until the style setting is first saved.
    if (zenx_setting_value('ZENX_TPL_IMG_SLIDER')[0] || zenx_setting_value('ZENX_TPL_IMG_LIGHTBOX')[0] || zenx_setting_value('ZENX_TPL_IMG_HOVER_ZOOM')[0]) {
        $slider = zenx_tpl_enabled('ZENX_TPL_IMG_SLIDER', true);
        $lightbox = zenx_tpl_enabled('ZENX_TPL_IMG_LIGHTBOX', true);
        $zoom = zenx_tpl_enabled('ZENX_TPL_IMG_HOVER_ZOOM', true);
        if ($slider && $lightbox && $zoom) return 'slider-zoom-lightbox';
        if ($slider && $lightbox) return 'slider-lightbox';
        if (!$slider && $lightbox) return 'lightbox';
        return 'zen-default';
    }
    return 'slider-zoom-lightbox';
}
/**
 * Editable Define Pages text (Tools > Define Pages Editor).
 * The base file makes the entry appear in the editor dropdown; Zen Cart then
 * edits/renders the current template override when one exists. {phone} is
 * replaced with the linked call-us phone. Blank content hides the block.
 */
/** Define-page filename from its FILENAME_DEFINE_* constant (with or
 * without the .php suffix), or the zenX default filename. */
function zenx_define_page_filename($constant, $fallback) {
    if (!defined($constant)) return $fallback;
    $name = basename((string)constant($constant));
    return substr($name, -4) === '.php' ? $name : $name . '.php';
}
/**
 * A message for a store with no phone number at all. The owner's wording
 * is never rewritten: a message that does not mention {phone} is shown
 * exactly as typed, and a message that does contain {phone} is hidden as
 * a whole (return '') rather than edited into different words — so with
 * no number set, anything else in that message (opening hours, say) is
 * hidden with it; remove {phone} from the message, or set a number, to
 * show it. The two messages that ship with the template are the one
 * exception, matched exactly: the shipped footer message is hidden, and
 * the shipped product-help message shows without its call sentence.
 * No pattern here assumes UTF-8, so a message saved in another encoding
 * passes through untouched.
 */
function zenx_strip_phone_placeholder($html) {
    $html = (string)$html;
    if (strpos($html, '{phone}') === false) return $html;
    $visible = trim(preg_replace('/\s+/', ' ',
        str_replace(["\xc2\xa0", "\xe2\x80\x99", "\xe2\x80\x94"], [' ', "'", '-'],
            html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    if ($visible === "Questions about this product? Call us at {phone} - we're happy to help.") {
        return "Questions about this product? We're happy to help.";
    }
    return '';
}
function zenx_define_page_html($filename, $default = '') {
    $language = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($_SESSION['language'] ?? 'english'));
    if ($language === '') $language = 'english';
    $filename = basename((string)$filename);
    $path = function_exists('zen_get_file_directory')
        ? zen_get_file_directory(DIR_WS_LANGUAGES . $language . '/html_includes/', $filename, 'false')
        : DIR_WS_LANGUAGES . $language . '/html_includes/' . $filename;
    if (!is_file($path) && strpos($filename, 'define_zenx_') === 0) {
        // Edited before the rename: fall back to the legacy define file.
        $legacy = 'define_jns_' . substr($filename, 12);
        $legacy_path = function_exists('zen_get_file_directory')
            ? zen_get_file_directory(DIR_WS_LANGUAGES . $language . '/html_includes/', $legacy, 'false')
            : DIR_WS_LANGUAGES . $language . '/html_includes/' . $legacy;
        if (is_file($legacy_path)) $path = $legacy_path;
    }
    if (is_file($path)) {
        ob_start();
        include $path;
        $html = (string)ob_get_clean();
    } else {
        $html = (string)$default;
    }
    $html = preg_replace('/<!--.*?-->/s', '', $html);
    $visible = trim(str_replace("\xc2\xa0", ' ', strip_tags($html)));
    if ($visible === '') return '';
    $html = strip_tags($html, '<p><br><strong><b><em><i><a><span>');
    // Rebuild each allowed tag with nothing but its class, so event and style
    // attributes go while the words between tags are never touched. Links are
    // rebuilt below.
    $html = preg_replace_callback('/<(\/?)(p|br|strong|b|em|i|span)\b([^>]*)>/i', function ($m) {
        $keep = '';
        $rules = ['class' => '[A-Za-z0-9_ :./\[\]-]*', 'lang' => '[A-Za-z0-9-]{2,12}', 'dir' => 'ltr|rtl|auto'];
        foreach ($rules as $name => $allowed) {
            if (preg_match('/(?:^|\s)' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i', $m[3], $a)) {
                $value = implode('', array_slice($a, 1));
                if (preg_match('~^(?:' . $allowed . ')$~i', $value)) $keep .= ' ' . $name . '="' . $value . '"';
            }
        }
        return '<' . $m[1] . strtolower($m[2]) . ($m[1] === '' ? $keep : '') . '>';
    }, $html);
    $html = preg_replace_callback('/<a\b([^>]*)>/i', function ($m) {
        if (!preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $m[1], $href)) return '<a>';
        $url = trim(html_entity_decode($href[2], ENT_QUOTES, 'UTF-8'));
        if (!preg_match('~^(?:https?://|mailto:|tel:|/|\#)~i', $url)) return '<a>';
        return '<a href="' . zenx_e($url) . '">';
    }, $html);
    $phoneHtml = zenx_call_us_phone_link_html();
    if ($phoneHtml === '') {
        // No number anywhere: never rewrite the owner's wording. A message
        // without {phone} shows exactly as typed; a message with {phone}
        // is hidden whole (see zenx_strip_phone_placeholder), instead of
        // leaving "Questions? Call ." or edited words behind.
        $html = zenx_strip_phone_placeholder($html);
        if (trim(strip_tags($html)) === '') return '';
    } else {
        $html = str_replace('{phone}', $phoneHtml, $html);
    }
    return trim($html);
}
/**
 * Product calculator mode: 1 carpet, 2 hard surface (by box), 3 thinset,
 * 4 grout, 5 patch/leveler, 6 sheet vinyl, 0 none. Tools > zenX Template
 * Settings > Product Page: Auto follows categories_description.calculator_mode
 * on the product's master category (walking up ancestors) for every mode;
 * Flooring only shows/infers only flooring modes 1/2/6; None hides all.
 */
function zenx_calculator_mode($row) {
    $setting = strtolower(zenx_tpl_setting('ZENX_TPL_CALCULATOR_MODE', 'auto'));
    if ($setting === 'none') return 0;
    global $db;
    $master = (int)($row['master_categories_id'] ?? 0);
    $ancestors = zenx_category_ancestors($master);
    if ($ancestors && zenx_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) {
        $r = $db->Execute("SELECT categories_id, calculator_mode FROM " . TABLE_CATEGORIES_DESCRIPTION . "
            WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")
              AND language_id = " . (int)$_SESSION['languages_id']);
        $modes = [];
        while (!$r->EOF) { $modes[(int)$r->fields['categories_id']] = (int)$r->fields['calculator_mode']; $r->MoveNext(); }
        foreach ($ancestors as $cat_id) {
            $mode = $modes[$cat_id] ?? 0;
            if (in_array($mode, [1, 2, 6], true)) return $mode;
            if ($mode >= 3 && $mode <= 5) return $setting === 'flooring' ? 0 : $mode;
        }
    }
    if ($setting !== 'flooring') return 0;
    if (!zenx_swatches_allowed($master, $row['products_name'] ?? '')) return 0;
    $chain = implode(' ', zenx_category_chain_names($master));
    if (zenx_has_word($chain, zenx_setting_list('ZENX_TPL_CARPET_WORDS', ''))) return 1;
    if (zenx_has_word($chain, zenx_setting_list('ZENX_TPL_SHEET_WORDS', ''))) return 6;
    foreach (zenx_setting_list('ZENX_TPL_AREA_MODE1_CATEGORY_IDS', '') as $zenx_mode_id) {
        if (zenx_in_tree($master, (int)$zenx_mode_id)) return 1;
    }
    foreach (zenx_setting_list('ZENX_TPL_AREA_MODE6_CATEGORY_IDS', '') as $zenx_mode_id) {
        if (zenx_in_tree($master, (int)$zenx_mode_id)) return 6;
    }
    return zenx_calculator_coverage($row) > 1 ? 2 : 0;
}
/**
 * Hard-surface flooring sold by the box (calculator mode 2 on the master
 * category or an ancestor), regardless of the Product Page calculator
 * display setting — the box size is real even when the calculator is off.
 */
function zenx_is_box_product($row) {
    global $db;
    $master = (int)($row['master_categories_id'] ?? 0);
    $ancestors = zenx_category_ancestors($master);
    if (!$ancestors || !zenx_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) return false;
    $r = $db->Execute("SELECT calculator_mode FROM " . TABLE_CATEGORIES_DESCRIPTION . "
        WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")
          AND language_id = " . (int)$_SESSION['languages_id']);
    while (!$r->EOF) {
        if ((int)$r->fields['calculator_mode'] === 2) return true;
        $r->MoveNext();
    }
    return false;
}
/** Sq ft per box/carton: order units when set, else the order minimum (live rule). */
function zenx_calculator_coverage($row) {
    $units = (float)($row['products_quantity_order_units'] ?? 0);
    $min = (float)($row['products_quantity_order_min'] ?? 0);
    if ($units > 1) return $units;
    return $min > 0 ? $min : 1;
}
/**
 * Floating Roomvo visualizer, flooring products only (
 * assistant.js, middle-left, en-us). Live gated on calculator modes 1/2;
 * the gate is on the flooring tree itself so turning calculators off
 * does not kill Roomvo, and moldings/pad/adhesives stay excluded via
 * zenx_swatches_allowed(). Settings: Tools > zenX Template Settings >
 * Product Page.
 */
function zenx_roomvo_html($row) {
    if (!zenx_tpl_enabled('ZENX_TPL_ROOMVO_ENABLED', false)) return '';
    $master = (int)($row['master_categories_id'] ?? 0);
    if (!zenx_swatches_allowed($master, $row['products_name'] ?? '')) return '';
    $is_flooring = zenx_in_named_tree($master, zenx_setting_list('ZENX_TPL_ROOMVO_CATEGORIES', ''));
    if (!$is_flooring) { foreach (zenx_setting_list('ZENX_TPL_VISUALIZER_CATEGORY_IDS', '') as $root) { if (zenx_in_tree($master, (int)$root)) { $is_flooring = true; break; } } }
    if (!$is_flooring) {
        // Fall back to live's gate: category calculator mode 1/2/6.
        global $db;
        $ancestors = zenx_category_ancestors($master);
        if ($ancestors && zenx_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) {
            $r = $db->Execute("SELECT calculator_mode FROM " . TABLE_CATEGORIES_DESCRIPTION . "
                WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")
                  AND language_id = " . (int)$_SESSION['languages_id']);
            while (!$r->EOF) {
                if (in_array((int)$r->fields['calculator_mode'], [1, 2, 6], true)) { $is_flooring = true; break; }
                $r->MoveNext();
            }
        }
    }
    if (!$is_flooring) return '';
    $position = strtolower(trim(zenx_tpl_setting('ZENX_TPL_ROOMVO_POSITION', 'middle-left')));
    if (!in_array($position, ['middle-left', 'middle-right', 'bottom-left', 'bottom-right'], true)) $position = 'middle-left';
    $locale = strtolower(trim(zenx_tpl_setting('ZENX_TPL_ROOMVO_LOCALE', 'en-us')));
    if (!preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $locale)) $locale = 'en-us';
    return '<!-- RoomVo floating visualizer (flooring only) -->' . "\n"
        . '<script async id="roomvoAssistant" type="text/javascript" data-locale="' . zenx_e($locale)
        . '" data-position="' . zenx_e($position)
        . '" src="https://www.roomvo.com/static/scripts/b2b/common/assistant.js"></script>';
}
function zenx_tpl_map_url() {
    if (!zenx_tpl_enabled('ZENX_TPL_MAP_ENABLED', true)) return '';
    $url = zenx_tpl_setting('ZENX_TPL_MAP_EMBED_URL', '');
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    $path = $p['path'] ?? '';
    $ok = ($p['scheme'] ?? '') === 'https' && (($host === 'www.google.com' && strpos($path, '/maps/embed') === 0)
        || ($host === 'maps.google.com' && ($path === '/maps' || strpos($path, '/maps/embed') === 0)));
    return $ok ? $url : '';
}
function zenx_tpl_map_html() {
    $url = zenx_tpl_map_url();
    if ($url === '') return '';
    $h = max(150, min(900, (int)zenx_tpl_setting('ZENX_TPL_MAP_HEIGHT', '350')));
    $title = zenx_tpl_setting('ZENX_TPL_MAP_TITLE', 'Map to our store');
    return '<div class="zenx-map" style="height:' . $h . 'px"><iframe src="' . zenx_e($url) . '" title="' . zenx_e($title)
        . '" style="border:0;width:100%;height:100%" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
}


/**
 * Google Customer Reviews + Google Business Profile reviews.
 * Settings: Tools > zenX Template Settings > Google Reviews.
 * Merchant/Place IDs default to the live GCR module values; the Places API
 * key is a masked Template Settings secret (never hardcoded here).
 * Homepage reviews are REAL cached Google reviews only: with no API key the
 * last cache keeps showing, and with no cache the section hides itself.
 */
function zenx_google_merchant_id() {
    $id = preg_replace('/\D+/', '', zenx_tpl_setting('ZENX_TPL_GREVIEWS_MERCHANT_ID', ''));
    if ($id === '' && defined('GCR_ID')) $id = preg_replace('/\D+/', '', (string)GCR_ID);
    return $id;
}
function zenx_google_reviews_cache_file() {
    return (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . 'cache/zenx_google_reviews.json';
}
function zenx_google_reviews_sanitize($rows, $min_rating, $limit) {
    $out = [];
    foreach ((array)$rows as $row) {
        if (!is_array($row)) continue;
        $rating = max(0, min(5, (int)($row['rating'] ?? 0)));
        $text = trim(strip_tags((string)($row['text'] ?? '')));
        $author = trim(strip_tags((string)($row['author'] ?? '')));
        if ($rating < $min_rating || $text === '') continue;
        if (function_exists('mb_strlen') && mb_strlen($text) > 400) $text = mb_substr($text, 0, 397) . '...';
        $out[] = ['author' => $author !== '' ? $author : 'Google Customer',
                  'rating' => $rating, 'text' => $text];
        if (count($out) >= $limit) break;
    }
    return $out;
}
/** Returns ['reviews'=>[...], 'rating'=>float|null, 'count'=>int|null]. */
function zenx_google_reviews_data() {
    $min = max(1, min(5, (int)zenx_tpl_setting('ZENX_TPL_GREVIEWS_MIN_RATING', '4')));
    $limit = max(1, min(20, (int)zenx_tpl_setting('ZENX_TPL_GREVIEWS_LIMIT', '8')));
    $file = zenx_google_reviews_cache_file();
    $cached = null; $cached_at = 0;
    if (is_file($file)) {
        $cached_at = (int)@filemtime($file);
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded)) {
            // Live cache is a plain list; refreshed cache adds rating/count meta.
            $cached = isset($decoded['reviews']) && is_array($decoded['reviews'])
                ? ['reviews' => $decoded['reviews'],
                   'rating' => isset($decoded['rating']) ? (float)$decoded['rating'] : null,
                   'count' => isset($decoded['count']) ? (int)$decoded['count'] : null]
                : ['reviews' => $decoded, 'rating' => null, 'count' => null];
        }
    }
    $api_key = trim(zenx_tpl_setting('ZENX_TPL_GREVIEWS_PLACES_API_KEY', ''));
    $place_id = trim(zenx_tpl_setting('ZENX_TPL_GREVIEWS_PLACE_ID', ''));
    $stale = $cached === null || (time() - $cached_at >= 86400);
    if ($stale && $api_key !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $place_id)
        && function_exists('curl_init')) {
        $ch = curl_init('https://places.googleapis.com/v1/places/' . urlencode($place_id));
        if ($ch) {
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json',
                    'X-Goog-Api-Key: ' . $api_key,
                    'X-Goog-FieldMask: reviews,rating,userRatingCount']]);
            $response = curl_exec($ch);
            $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $data = $http === 200 ? json_decode((string)$response, true) : null;
            if (is_array($data) && !empty($data['reviews']) && is_array($data['reviews'])) {
                $rows = [];
                foreach ($data['reviews'] as $rev) {
                    $rows[] = ['author' => $rev['authorAttribution']['displayName'] ?? 'Google Customer',
                               'rating' => (int)($rev['rating'] ?? 0),
                               'text' => trim((string)($rev['text']['text'] ?? ''))];
                }
                $fresh = ['reviews' => zenx_google_reviews_sanitize($rows, 1, 20),
                          'rating' => isset($data['rating']) ? (float)$data['rating'] : null,
                          'count' => isset($data['userRatingCount']) ? (int)$data['userRatingCount'] : null,
                          'fetched' => time()];
                if ($fresh['reviews']) {
                    @file_put_contents($file, json_encode($fresh), LOCK_EX);
                    $cached = $fresh;
                }
            }
        }
    }
    if ($cached === null) return ['reviews' => [], 'rating' => null, 'count' => null];
    return ['reviews' => zenx_google_reviews_sanitize($cached['reviews'], $min, $limit),
            'rating' => $cached['rating'], 'count' => $cached['count']];
}
function zenx_google_reviews_url() {
    $url = trim(zenx_tpl_setting('ZENX_TPL_GREVIEWS_URL', ''));
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    if (($p['scheme'] ?? '') === 'https'
        && in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true)) return $url;
    $place_id = trim(zenx_tpl_setting('ZENX_TPL_GREVIEWS_PLACE_ID', ''));
    return $place_id !== ''
        ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(zenx_store_name()) . '&query_place_id=' . urlencode($place_id)
        : '';
}
function zenx_google_stars_html($rating) {
    $rating = max(0, min(5, (int)round((float)$rating)));
    $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    return '<span class="zenx-review-stars" role="img" aria-label="Rated ' . $rating
        . ' out of 5 stars on Google">' . $stars . '</span>';
}

/** Homepage Google reviews display style. Scroller is the
 *  preserved default; invalid/missing values safely fall back to it. */
function zenx_google_reviews_style() {
    $style = strtolower(trim((string)zenx_tpl_setting('ZENX_TPL_GREVIEWS_STYLE', 'scroller')));
    return in_array($style, ['scroller', 'grid', 'list', 'cards', 'badge', 'carousel'], true)
        ? $style : 'scroller';
}
function zenx_google_review_card_html($rev, $style = 'scroller') {
    $stars = zenx_google_stars_html($rev['rating'] ?? 0);
    $text = '<p class="zenx-review-text">&ldquo;' . zenx_e($rev['text'] ?? '') . '&rdquo;</p>';
    $author = '<p class="zenx-review-author mb-0"><strong>' . zenx_e($rev['author'] ?? 'Google Customer') . '</strong><br>'
        . '<span class="text-muted small">Google review</span></p>';
    if ($style === 'list') {
        return '<article class="zenx-review-card zenx-review-card--list"><div class="zenx-review-meta">'
            . $stars . $author . '</div>' . $text . '</article>';
    }
    return '<article class="zenx-review-card">' . $stars . $text . $author . '</article>';
}
/** Render the homepage Google reviews section in the selected style.
 *  $data may be supplied by tests; normally real cached reviews are loaded. */
function zenx_google_reviews_section_html($data = null) {
    if (!zenx_tpl_enabled('ZENX_TPL_GREVIEWS_ENABLED', true)) return '';
    if ($data === null) $data = zenx_google_reviews_data();
    $reviews = array_values(array_filter((array)($data['reviews'] ?? []), 'is_array'));
    if (!$reviews) return '';
    $style = zenx_google_reviews_style();
    $heading = trim((string)zenx_tpl_setting('ZENX_TPL_GREVIEWS_HEADING', 'What Our Customers Say on Google'));
    if ($heading === '') $heading = 'What Our Customers Say on Google';
    $url = zenx_google_reviews_url();
    $rating = isset($data['rating']) && $data['rating'] !== null ? (float)$data['rating'] : null;
    $count = isset($data['count']) && $data['count'] !== null ? (int)$data['count'] : null;
    if ($rating === null) {
        $ratings = array_map(static function ($rev) { return max(0, min(5, (int)($rev['rating'] ?? 0))); }, $reviews);
        $rating = $ratings ? array_sum($ratings) / count($ratings) : 0;
    }
    $html = '<section aria-labelledby="zenxGoogleReviews" class="zenx-review-section zenx-review-section--'
        . zenx_e($style) . ' mb-5">'
        . '<div class="d-flex justify-content-between align-items-baseline gap-3">'
        . '<h2 id="zenxGoogleReviews" class="h3 fw-bold mb-3">' . zenx_e($heading) . '</h2>';
    if ($url !== '') {
        $html .= '<a href="' . zenx_e($url) . '" target="_blank" rel="noopener">Read more on Google</a>';
    }
    $html .= '</div>';

    if ($style === 'badge') {
        $count_text = $count
            ? 'from ' . $count . ' Google reviews'
            : 'from ' . count($reviews) . ' featured Google reviews';
        $html .= '<div class="zenx-google-review-badge"><div class="zenx-google-review-badge-score">'
            . '<span class="zenx-google-review-badge-g" aria-hidden="true">G</span>'
            . '<strong>' . zenx_e(number_format($rating, 1)) . '</strong>'
            . zenx_google_stars_html($rating)
            . '<span>' . zenx_e($count_text) . '</span>';
        if ($url !== '') {
            $html .= '<a class="btn btn-outline-primary btn-sm rounded-pill" href="' . zenx_e($url)
                . '" target="_blank" rel="noopener">Read reviews on Google</a>';
        }
        $html .= '</div><div class="zenx-google-review-badge-quotes">';
        foreach (array_slice($reviews, 0, 3) as $rev) {
            $html .= '<article class="zenx-google-review-badge-quote">' . zenx_google_stars_html($rev['rating'] ?? 0)
                . '<p>&ldquo;' . zenx_e($rev['text'] ?? '') . '&rdquo;</p>'
                . '<p class="mb-0"><strong>' . zenx_e($rev['author'] ?? 'Google Customer') . '</strong></p></article>';
        }
        return $html . '</div></div></section>';
    }

    if ($count) {
        $html .= '<p class="mb-3">' . zenx_google_stars_html($rating)
            . ' <strong>' . zenx_e(number_format($rating, 1)) . '</strong> from ' . $count . ' Google reviews</p>';
    }

    if ($style === 'grid') {
        $html .= '<div class="zenx-google-reviews-grid row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">';
        foreach ($reviews as $rev) $html .= '<div class="col">' . zenx_google_review_card_html($rev, $style) . '</div>';
        $html .= '</div>';
    } elseif ($style === 'list') {
        $html .= '<div class="zenx-google-reviews-list">';
        foreach ($reviews as $rev) $html .= zenx_google_review_card_html($rev, $style);
        $html .= '</div>';
    } elseif ($style === 'cards') {
        $html .= '<div class="zenx-google-reviews-cards">';
        foreach ($reviews as $rev) $html .= zenx_google_review_card_html($rev, $style);
        $html .= '</div>';
    } elseif ($style === 'carousel' && function_exists('zenx_carousel_html')) {
        $items = [];
        foreach ($reviews as $rev) {
            $items[] = '<div class="zenx-carousel-item">' . zenx_google_review_card_html($rev, $style) . '</div>';
        }
        $html .= zenx_carousel_html($items, 'Google customer reviews', 'reviews');
    } else {
        // Scroller (default), and the safe carousel fallback if the shared
        // carousel helper has not been loaded in a non-homepage context.
        $autoscroll = zenx_tpl_enabled('ZENX_TPL_GREVIEWS_AUTOSCROLL', true);
        $speed = max(5, min(120, (int)zenx_tpl_setting('ZENX_TPL_GREVIEWS_SPEED', '20')));
        $html .= '<div class="zenx-brand-scroller zenx-review-scroller" data-zenx-review-scroller'
            . ' data-autoscroll="' . ($autoscroll ? '1' : '0') . '" data-speed="' . $speed . '">'
            . '<button type="button" class="zenx-brand-scroller-btn" data-zenx-review-prev aria-label="Scroll reviews left">&#8249;</button>'
            . '<div class="zenx-brand-scroller-track zenx-review-scroller-track" data-zenx-review-track tabindex="0" role="region" aria-label="Google customer reviews">';
        foreach ($reviews as $rev) $html .= zenx_google_review_card_html($rev, 'scroller');
        $html .= '</div><button type="button" class="zenx-brand-scroller-btn" data-zenx-review-next aria-label="Scroll reviews right">&#8250;</button></div>';
    }
    return $html . '</section>';
}
/**
 * Google rating badge (sitewide, like live GCR_BADGE) and survey opt-in
 * (checkout_success only, OFF by default so a test store sends no mail).
 * One platform.js load serves both. Merchant ID is output as a string so
 * the 20-digit ID is not rounded by JavaScript number precision.
 */
function zenx_google_customer_reviews_html() {
    $merchant = zenx_google_merchant_id();
    if ($merchant === '') return '';
    $badge = zenx_tpl_enabled('ZENX_TPL_GREVIEWS_BADGE_ENABLED', true);
    $optin = null;
    if (zenx_tpl_enabled('ZENX_TPL_GREVIEWS_OPTIN_ENABLED', false)
        && (($_GET['main_page'] ?? '') === (defined('FILENAME_CHECKOUT_SUCCESS') ? FILENAME_CHECKOUT_SUCCESS : 'checkout_success'))
        && !empty($_SESSION['customer_id'])) {
        global $db;
        $r = $db->Execute("SELECT orders_id, customers_email_address, delivery_country, billing_country
            FROM " . TABLE_ORDERS . " WHERE customers_id = " . (int)$_SESSION['customer_id']
            . " ORDER BY orders_id DESC LIMIT 1");
        if (!$r->EOF && !empty($r->fields['customers_email_address'])) {
            $country_name = trim((string)($r->fields['delivery_country'] ?: $r->fields['billing_country']));
            $iso = 'US';
            if ($country_name !== '') {
                $c = $db->Execute("SELECT countries_iso_code_2 FROM " . TABLE_COUNTRIES
                    . " WHERE countries_name = '" . zen_db_input($country_name) . "' LIMIT 1");
                if (!$c->EOF && !empty($c->fields['countries_iso_code_2'])) $iso = $c->fields['countries_iso_code_2'];
            }
            $days = max(0, min(60, (int)zenx_tpl_setting('ZENX_TPL_GREVIEWS_DELIVERY_DAYS', '4')));
            $optin = ['merchant_id' => $merchant,
                      'order_id' => (string)(int)$r->fields['orders_id'],
                      'email' => (string)$r->fields['customers_email_address'],
                      'delivery_country' => $iso,
                      'estimated_delivery_date' => date('Y-m-d', time() + $days * 86400)];
        }
    }
    if (!$badge && $optin === null) return '';
    $position = zenx_tpl_setting('ZENX_TPL_GREVIEWS_BADGE_POSITION', 'bottom-left') === 'bottom-right'
        ? 'BOTTOM_RIGHT' : 'BOTTOM_LEFT';
    $html = '<script>window.zenxGoogleReviewsOnload=function(){';
    if ($badge) {
        $html .= 'var c=document.createElement("div");document.body.appendChild(c);'
            . 'window.gapi.load("ratingbadge",function(){window.gapi.ratingbadge.render(c,'
            . json_encode(['merchant_id' => $merchant, 'position' => $position]) . ');});';
    }
    if ($optin !== null) {
        $html .= 'window.gapi.load("surveyoptin",function(){window.gapi.surveyoptin.render('
            . json_encode($optin) . ');});';
    }
    $html .= '};</script>'
        . '<script src="https://apis.google.com/js/platform.js?onload=zenxGoogleReviewsOnload" async defer></script>';
    return $html;
}

/** Uploaded logo (Tools > zenX Template Settings > Logo), text fallback. */
function zenx_tpl_logo_file() {
    $file = basename(zenx_tpl_setting('ZENX_TPL_LOGO_FILE', ''));
    if (!preg_match('/^(?:zenx|jns)-logo-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', $file)) return '';
    $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file;
    if (is_file($path)) return $file;
    // Configured before the rename: try the same file under the zenX prefix.
    $renamed = preg_replace('/^jns-logo-/i', 'zenx-logo-', $file);
    return $renamed !== $file && is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $renamed) ? $renamed : '';
}
/** Favicon <link> tags (Tools > zenX Template Settings > Logo & Favicon). */
function zenx_tpl_favicon_html() {
    $file = basename(zenx_tpl_setting('ZENX_TPL_FAVICON_FILE', ''));
    if (!preg_match('/^(?:zenx|jns)-favicon-[A-Za-z0-9_-]+\.(ico|png|svg)$/i', $file)) {
        $file = 'zenx-favicon-default.svg';
    } elseif (!is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file)) {
        // Configured before the rename: try the zenX-prefixed copy.
        $renamed = preg_replace('/^jns-favicon-/i', 'zenx-favicon-', $file);
        $file = $renamed !== $file && is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $renamed)
            ? $renamed : 'zenx-favicon-default.svg';
    }
    $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file;
    if (!is_file($path)) {
        return defined('FAVICON') && FAVICON !== ''
            ? '<link rel="icon" href="' . zenx_e(FAVICON) . '" type="image/x-icon">' . "\n"
            : '';
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = ['ico' => 'image/x-icon', 'png' => 'image/png', 'svg' => 'image/svg+xml'];
    $url = DIR_WS_TEMPLATE . 'images/' . $file . '?v=' . (int)@filemtime($path);
    $sizes = 'any';
    $apple = '';
    if ($ext === 'png') {
        $info = @getimagesize($path);
        if ($info) {
            $sizes = (int)$info[0] . 'x' . (int)$info[1];
            if ((int)$info[0] >= 180) {
                $apple = '<link rel="apple-touch-icon" sizes="180x180" href="' . zenx_e($url) . '">' . "\n";
            }
        }
    } elseif ($ext === 'ico') {
        $data = (string)@file_get_contents($path, false, null, 0, 65536);
        if (strlen($data) >= 6) {
            $head = unpack('vreserved/vtype/vcount', substr($data, 0, 6));
            $found = [];
            if ($head && $head['count'] >= 1 && $head['count'] <= 64 && strlen($data) >= 6 + ($head['count'] * 16)) {
                for ($i = 0; $i < $head['count']; $i++) {
                    $entry = unpack('Cwidth/Cheight', substr($data, 6 + ($i * 16), 2));
                    if ($entry) $found[] = ($entry['width'] ?: 256) . 'x' . ($entry['height'] ?: 256);
                }
            }
            if ($found) $sizes = implode(' ', array_values(array_unique($found)));
        }
    }
    return '<link rel="icon" href="' . zenx_e($url) . '" type="' . $types[$ext] . '" sizes="' . zenx_e($sizes) . '">' . "\n"
        . ($ext === 'ico' ? '<link rel="shortcut icon" href="' . zenx_e($url) . '" type="image/x-icon">' . "\n" : '')
        . $apple;
}
function zenx_tpl_logo_html($context = 'header') {
    $toggle = $context === 'footer' ? 'ZENX_TPL_LOGO_ON_FOOTER' : 'ZENX_TPL_LOGO_ON_HEADER';
    $file = zenx_tpl_logo_file();
    if ($file !== '' && zenx_tpl_enabled($toggle, true)) {
        $w = max(50, min(800, (int)zenx_tpl_setting('ZENX_TPL_LOGO_WIDTH', '300')));
        $h = max(0, min(400, (int)zenx_tpl_setting('ZENX_TPL_LOGO_HEIGHT', '0')));
        $alt = zenx_tpl_setting('ZENX_TPL_LOGO_ALT', defined('STORE_NAME') ? STORE_NAME : 'Store logo');
        $style = 'width:' . $w . 'px;max-width:100%;' . ($h > 0 ? 'height:' . $h . 'px;object-fit:contain;' : 'height:auto;');
        $heightAttr = $h > 0 ? ' height="' . $h . '"' : '';
        return '<img class="zenx-logo-img" src="' . zenx_e(DIR_WS_TEMPLATE . 'images/' . $file) . '" alt="' . zenx_e($alt)
            . '" width="' . $w . '"' . $heightAttr . ' style="' . $style . '">';
    }
    $textClass = $context === 'footer' ? 'zenx-logo-text zenx-logo-text--footer' : 'zenx-logo-text';
    $joiner = $context === 'footer' ? ' ' : '';
    $storeName = defined('STORE_NAME') && STORE_NAME !== '' ? STORE_NAME : 'My Store';
    return '<span class="' . $textClass . '">' . zenx_e($storeName) . '</span>';
}

/**
 * Page loader (Tools > zenX Template Settings > General).
 * Off / Default spinner / Custom image, logo, or text. The overlay is
 * rendered first in <body>, fades out on DOMContentLoaded, and a hard
 * maximum timeout plus <noscript> rule guarantee it can never trap the
 * page. Reduced-motion visitors get no spin/pulse/fade. Callers exclude
 * the POS register; admin never loads this template.
 */
function zenx_page_loader_html() {
    $mode = strtolower(zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_MODE', 'default'));
    if (!in_array($mode, ['default', 'custom'], true)) return '';
    $color = zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_COLOR', '#1f6fb2');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#1f6fb2';
    $bg = zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_BG', '#ffffff');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) $bg = '#ffffff';
    $timeout = max(1, min(10, (int)zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_TIMEOUT', '4')));
    $text = trim(zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_TEXT', 'Loading…'));
    if ($text === '') $text = 'Loading…';

    $imageHtml = '';
    if ($mode === 'custom') {
        $file = basename(zenx_tpl_setting('ZENX_TPL_PAGE_LOADER_IMAGE', ''));
        if (preg_match('/^zenx-loader-[A-Za-z0-9_-]+\.(png|jpe?g|gif|svg|webp)$/i', $file)
            && is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file)) {
            $imageHtml = '<img class="zenx-page-loader-img" src="'
                . zenx_e(DIR_WS_TEMPLATE . 'images/' . $file) . '" alt="">';
        }
    }
    if ($imageHtml === '' && zenx_tpl_enabled('ZENX_TPL_PAGE_LOADER_USE_LOGO', true)) {
        $logoFile = zenx_tpl_logo_file();
        if ($logoFile !== '') {
            $imageHtml = '<img class="zenx-page-loader-img" src="'
                . zenx_e(DIR_WS_TEMPLATE . 'images/' . $logoFile) . '" alt="">';
        }
    }

    $visual = $imageHtml;
    if ($mode === 'default' || $imageHtml === '') {
        $visual .= '<span class="zenx-page-loader-spinner" aria-hidden="true"></span>';
    }
    $color = zenx_contrast_guard_text(strtolower($bg), strtolower($color));
    $style = '--zenx-loader-color:' . $color . ';--zenx-loader-bg:' . strtolower($bg);
    return '<div id="zenxPageLoader" class="zenx-page-loader zenx-page-loader--' . $mode . '" style="' . $style
        . '" role="status" aria-label="' . zenx_e($text) . '" data-zenx-loader-timeout="' . $timeout . '">'
        . '<div class="zenx-page-loader-inner">' . $visual
        . '<span class="zenx-page-loader-text">' . zenx_e($text) . '</span></div></div>'
        . '<noscript><style>#zenxPageLoader{display:none!important}</style></noscript>'
        . '<script>(function(){var el=document.getElementById("zenxPageLoader");if(!el)return;'
        . 'var done=false;var hide=function(){if(done)return;done=true;el.classList.add("is-hidden");'
        . 'window.setTimeout(function(){if(el.parentNode)el.parentNode.removeChild(el);},450);};'
        . 'var max=parseInt(el.getAttribute("data-zenx-loader-timeout")||"4",10);'
        . 'if(!(max>=1&&max<=10))max=4;window.setTimeout(hide,max*1000);'
        . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){window.setTimeout(hide,120);});}'
        . 'else{window.setTimeout(hide,120);}'
        . 'window.addEventListener("load",hide);})();</script>' . "\n";
}

/** Per-product coverage override (live product_extra_fields JSON calc object). */
function zenx_calculator_override($products_id) {
    global $db;
    $zenx_pef_table = zenx_resolved_table('product_extra_fields');
    if ($zenx_pef_table === '') return null;
    $r = $db->Execute("SELECT extra_field FROM " . $zenx_pef_table . " WHERE products_id = " . (int)$products_id . " LIMIT 1");
    if ($r->EOF || empty($r->fields['extra_field'])) return null;
    $data = json_decode($r->fields['extra_field'], true);
    return (is_array($data) && isset($data['calc']) && is_array($data['calc'])) ? $data['calc'] : null;
}

// Legacy pre-rename function aliases for older companion plugins.
require_once __DIR__ . '/zenx_legacy_aliases.php';
