<?php
/**
 * zenX template helpers.
 * JNS-owned, override-based; no core edits. Porting note for Zen Cart 3.0:
 * move this file into an encapsulated plugin and keep function names stable.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (defined('JNS_BS5_HELPERS')) { return; }
define('JNS_BS5_HELPERS', true);

function jns_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/**
 * Plain-text template settings are stored unencoded and escaped at render.
 * Legacy values were multiply entity-encoded by repeated admin saves
 * ("&" -> "&amp;amp;amp;"); decode repeatedly before escaping so shoppers
 * never see the encoded form. Admin save now normalizes storage too.
 */
function jns_decode_entities($s) {
    $s = (string)$s;
    for ($pass = 0; $pass < 10; $pass++) {
        $decoded = html_entity_decode($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($decoded === $s) break;
        $s = $decoded;
    }
    return $s;
}

function jns_product_url($id, $cpath = '') {
    $params = ($cpath !== '' && $cpath !== null ? 'cPath=' . $cpath . '&' : '') . 'products_id=' . (int)$id;
    return zen_href_link(zen_get_info_page((int)$id), $params);
}
function jns_category_url($id, $path = '') {
    $cpath = $path !== '' ? $path : (string)(int)$id;
    return zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cpath);
}
/** Ancestor category ids for a category (including itself), cached. */
function jns_category_ancestors($cat_id) {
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
function jns_in_tree($cat_id, $root_id) {
    return in_array((int)$root_id, jns_category_ancestors($cat_id), true);
}
/** Full cPath string for a category, e.g. 9_13_2494. */
function jns_cpath($cat_id) {
    $ids = array_reverse(jns_category_ancestors($cat_id));
    return implode('_', $ids);
}
/** Category chain names (root..leaf) for suppression checks. */
function jns_category_chain_names($cat_id) {
    global $db;
    $ids = jns_category_ancestors($cat_id);
    if (!$ids) return [];
    $r = $db->Execute("SELECT cd.categories_name FROM " . TABLE_CATEGORIES_DESCRIPTION . " cd WHERE cd.categories_id IN (" . implode(',', array_map('intval', $ids)) . ") AND cd.language_id = " . (int)$_SESSION['languages_id']);
    $names = [];
    while (!$r->EOF) { $names[] = strtolower($r->fields['categories_name']); $r->MoveNext(); }
    return $names;
}
/** Category id by exact name (case-insensitive), 0 when absent. Cached. */
function jns_category_id_by_name($name) {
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
function jns_in_named_tree($cat_id, array $names) {
    foreach ($names as $name) {
        $root = jns_category_id_by_name($name);
        if ($root > 0 && jns_in_tree($cat_id, $root)) return true;
    }
    return false;
}
/**
 * Color-option swatches: optional category module.
 * Suppressed for carpet pad/underlayment (285), moldings, adhesives,
 * moisture, trim/coping, tools/supplies — per Dec 9 2026 live fix.
 */
function jns_swatches_allowed($master_cat_id, $product_name = '') {
    $master_cat_id = (int)$master_cat_id;
    // Flooring tree only, resolved by category name so no store-specific
    // category ids are assumed. With no "Flooring" category the
    // suppression rules below still apply.
    if (jns_category_id_by_name('Flooring') > 0
        && !jns_in_named_tree($master_cat_id, ['Flooring'])) return false;
    foreach (jns_category_chain_names($master_cat_id) as $n) {
        if (preg_match('/molding|underlayment|adhesive|moisture|\bpad\b|trim|coping/', $n)) return false;
    }
    if (preg_match('/\b(end cap|reducer|t-molding|quarter round|stair nose|threshold|adhesive|moisture barrier|underlayment|carpet pad|cushion)\b/i', $product_name)) return false;
    return true;
}
/** Unit label from category ancestry: carpet/sheet = sq yd, plank/laminate/hardwood/tile = sq ft. */
function jns_unit_label($master_cat_id) {
    $chain = implode(' ', jns_category_chain_names($master_cat_id));
    if (preg_match('/underlayment|\bpad\b/', $chain)) return ''; // pad rolls priced per roll
    if (preg_match('/carpet|sheet vinyl|sheet flooring/', $chain)) return '/sq yd';
    if (preg_match('/plank|laminate|hardwood|vinyl tile|\blvt\b|\blvp\b/', $chain)) return '/sq ft';
    return '';
}
function jns_is_cfp($row) {
    return ((int)($row['product_is_call'] ?? 0) === 1) || ((float)($row['products_price'] ?? 0) <= 0 && (int)($row['product_is_free'] ?? 0) !== 1);
}
/**
 * Does a table / column exist? The template was built on a store with
 * several optional data sources (Numinix Product Fields MAP columns,
 * the store's own Shipping column, the color-family table). On a stock
 * Zen Cart store those do not exist, and selecting them directly would
 * fatal the page. Callers check first and degrade gracefully instead.
 */
/** Actual companion-table name honouring DB_PREFIX, '' when absent. */
function jns_resolved_table($table) {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    global $db;
    $found = '';
    if (!empty($db)) {
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        foreach (array_unique([$prefix . $table, $table]) as $candidate) {
            $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $candidate);
            $r = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
            if (!$r->EOF) { $found = $candidate; break; }
        }
    }
    return $cache[$table] = $found;
}
function jns_has_table($table) {
    return jns_resolved_table($table) !== '';
}
function jns_has_column($table, $column) {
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
function jns_map_cols() {
    return jns_has_column(TABLE_PRODUCTS, 'map_enabled')
        ? 'p.map_enabled, p.map_price,'
        : '0 AS map_enabled, NULL AS map_price,';
}
/**
 * SELECT list for the products table in jns_product_rows(): every wanted
 * column if it exists, a NULL stand-in if it does not (the store's own
 * Shipping column is optional the same way). Callers keep reading
 * $row['Shipping'] etc. and get an empty value instead of a fatal error.
 */
function jns_product_row_cols() {
    static $fragment = null;
    if ($fragment !== null) return $fragment;
    $want = ['products_id', 'products_image', 'products_price', 'product_is_call',
        'product_is_free', 'products_quantity', 'master_categories_id',
        'manufacturers_id', 'products_model', 'products_quantity_order_min',
        'products_quantity_order_units', 'Shipping'];
    $parts = [];
    foreach ($want as $col) {
        $parts[] = jns_has_column(TABLE_PRODUCTS, $col) ? 'p.' . $col : 'NULL AS ' . $col;
    }
    $fragment = implode(', ', $parts);
    return $fragment;
}
/** MAP (Minimum Advertised Price), ported from live 2026-12-10. Wording
 *  matches the live observer auto.map_minimum_advertised_price.php, which
 *  covers core zen_get_products_display_price() paths; this helper covers
 *  the Bootstrap 5 template paths that bypass that function. */
function jns_is_map($row) {
    return (int)($row['map_enabled'] ?? 0) === 1;
}
function jns_map_message_text($row) {
    $map_price = (float)($row['map_price'] ?? 0);
    if ($map_price > 0) {
        return '$' . round($map_price, 2) . ' For an even lower price, add to cart.';
    }
    return "Priced so low, we're not able to advertise it. Add to cart for price.";
}
function jns_price_html($row) {
    global $currencies;
    if (jns_is_map($row)) {
        return '<span class="map_pricing">' . jns_e(jns_map_message_text($row)) . '</span>';
    }
    if (jns_is_cfp($row)) {
        return '<span class="jns-cfp">' . jns_e(jns_call_for_price_text()) . '</span>';
    }
    $price = (float)$row['products_price'];
    $special = isset($row['specials_new_products_price']) && $row['specials_new_products_price'] !== null && (float)$row['specials_new_products_price'] > 0
        ? (float)$row['specials_new_products_price'] : null;
    $unit = jns_unit_label((int)($row['master_categories_id'] ?? 0));
    if ($special !== null && $special < $price) {
        return '<span class="text-decoration-line-through text-muted small">' . $currencies->format($price) . '</span> '
             . '<span class="jns-price text-danger">' . $currencies->format($special) . '</span>'
             . ($unit ? '<span class="jns-unit">' . $unit . '</span>' : '');
    }
    return '<span class="jns-price">' . $currencies->format($price) . '</span>'
         . ($unit ? '<span class="jns-unit">' . $unit . '</span>' : '');
}
function jns_stock_badge($row) {
    $ship = trim((string)($row['Shipping'] ?? ''));
    if (strcasecmp($ship, 'Stock') === 0) {
        // Stock with nothing on hand is out of stock, not "In Stock":
        // 1,222 Stock products sit at qty 0. The badge must agree with
        // the availability wording on the product page.
        if ((float)($row['products_quantity'] ?? 0) > 0) {
            return '<span class="badge text-bg-success">In Stock</span>';
        }
        return '<span class="badge text-bg-danger">Out of Stock</span>';
    }
    if (jns_in_tree((int)($row['master_categories_id'] ?? 0), 9)) {
        return '<span class="badge text-bg-secondary">' . jns_e(jns_label('JNS_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor')) . '</span>';
    }
    return '<span class="badge text-bg-light text-dark border">Special Order</span>';
}
function jns_product_image_url($image) {
    if (empty($image)) return '';
    return DIR_WS_IMAGES . $image;
}
/**
 * Filename-based additional images next to the main image:
 * name_01.ext, name_02.ext, ... (room scenes are usually _01).
 * Returns image paths relative to DIR_WS_IMAGES, main image NOT included.
 */
function jns_additional_images($image, $max = 20) {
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
function jns_db_additional_images($products_id, $max = 20) {
    global $db;
    $products_id = (int)$products_id;
    if ($products_id <= 0 || !isset($db)) return [];
    $jns_ai_table = jns_resolved_table('products_additional_images');
    if ($jns_ai_table === '') return [];
    $out = [];
    $r = $db->Execute("SELECT additional_image FROM " . $jns_ai_table . "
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
function jns_gallery_images($image, $max_additional = 20, $products_id = 0) {
    $db_images = jns_db_additional_images($products_id, $max_additional);
    if (empty($image)) return array_slice($db_images, 0, $max_additional);
    $out = [$image];
    foreach (array_merge($db_images, jns_additional_images($image, $max_additional)) as $file) {
        if (!in_array($file, $out, true)) $out[] = $file;
        if (count($out) > $max_additional) break;
    }
    return $out;
}
/** Fetch card rows for a list of product ids, preserving order. */
function jns_product_rows($ids) {
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
    if (!$ids) return [];
    $sql = "SELECT " . jns_product_row_cols() . ", " . jns_map_cols() . " pd.products_name,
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
function jns_product_card($row, $cpath = '') {
    $id = (int)$row['products_id'];
    $url = jns_product_url($id, $cpath);
    $img = jns_product_image_url($row['products_image'] ?? '');
    $name = $row['products_name'] ?? '';
    // Hover swap: first additional image (usually the room scene) if present.
    $hover = '';
    if ($img) {
        $addl = jns_additional_images($row['products_image'], 1);
        if ($addl) $hover = jns_product_image_url($addl[0]);
    }
    $on_sale = !jns_is_map($row) && !jns_is_cfp($row) && isset($row['specials_new_products_price']) && $row['specials_new_products_price'] !== null
        && (float)$row['specials_new_products_price'] > 0
        && (float)$row['specials_new_products_price'] < (float)($row['products_price'] ?? 0);
    ob_start(); ?>
    <div class="col">
      <article class="card h-100 jns-card">
        <a class="jns-card-img<?= $hover ? ' jns-card-img--swap' : '' ?>" href="<?= jns_e($url) ?>" aria-label="<?= jns_e($name) ?>">
          <?php if ($img) { ?>
          <img class="jns-card-img-main" src="<?= jns_e($img) ?>" alt="<?= jns_e($name) ?>" loading="lazy" decoding="async">
          <?php if ($hover) { ?><img class="jns-card-img-hover" src="<?= jns_e($hover) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async"><?php } ?>
          <?php } else { ?><span class="jns-noimg">Picture Coming Soon</span><?php } ?>
          <?php if ($on_sale) { ?><span class="badge text-bg-danger jns-card-badge">Sale</span><?php } ?>
          <?php if (jns_is_cfp($row)) { ?><span class="badge text-bg-warning jns-card-badge jns-card-badge--cfp">Call for Price</span><?php } ?>
        </a>
        <div class="card-body d-flex flex-column">
          <?php if (!empty($row['manufacturers_name'])) { ?><div class="jns-brand"><?= jns_e($row['manufacturers_name']) ?></div><?php } ?>
          <h3 class="card-title jns-card-title"><a href="<?= jns_e($url) ?>"><?= jns_e($name) ?></a></h3>
          <?php if (!empty($row['products_model'])) { ?><div class="small text-muted"><?= jns_e($row['products_model']) ?></div><?php } ?>
          <div class="mt-auto pt-2">
            <div><?= jns_price_html($row) ?></div>
            <div class="mt-1"><?= jns_stock_badge($row) ?></div>
            <?php
            $jns_card_qty = (float)($row['products_quantity_order_min'] ?? 1); if ($jns_card_qty < 1) $jns_card_qty = 1;
            $jns_show_add = jns_tpl_enabled('JNS_TPL_POPUP_CART', false) && !jns_is_cfp($row);
            $jns_show_quickview = jns_tpl_enabled('JNS_TPL_QUICKVIEW', true);
            if ($jns_show_add || $jns_show_quickview) { ?>
            <div class="d-flex gap-2 mt-2">
              <?php if ($jns_show_quickview) { ?>
              <button type="button" class="btn btn-outline-primary flex-fill jns-quickview-btn"
                      data-jns-quickview="<?= $id ?>"
                      aria-haspopup="dialog" aria-controls="jnsQuickviewModal"
                      aria-label="Quick view <?= jns_e($name) ?>">Quick View</button>
              <?php } ?>
              <?php if ($jns_show_add) { ?>
              <button type="button" class="btn btn-primary flex-fill jns-add-cart"
                      data-jns-add-cart="<?= $id ?>" data-jns-qty="<?= jns_e(rtrim(rtrim(number_format($jns_card_qty, 2, '.', ''), '0'), '.')) ?>"
                      aria-label="Add <?= jns_e($name) ?> to cart">Add to Cart</button>
              <?php } ?>
            </div>
            <?php } ?>
          </div>
        </div>
      </article>
    </div>
    <?php return ob_get_clean();
}
function jns_product_grid($rows, $cpath = '', $cols = 'row-cols-2 row-cols-md-3 row-cols-xl-4') {
    if (!$rows) return '<p class="text-muted">No products found.</p>';
    $html = '<div class="row ' . $cols . ' g-3">';
    foreach ($rows as $row) $html .= jns_product_card($row, $cpath);
    return $html . '</div>';
}
/**
 * Top nav items: every active top-level category, in category sort order,
 * plus Brands (id 0). The legacy Parts shortcut (Replacement Parts, id 220)
 * is preserved when that category is active and is not itself top-level, so
 * expanding the checklist does not silently remove a currently shown item.
 */
function jns_nav_items() {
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
        // A nested "Replacement Parts" category, when the store has one,
        // also gets a top-level Parts link (resolved by name, not id).
        $parts_id = jns_category_id_by_name('Replacement Parts');
        $ids = array_map(function ($item) { return (int)$item[1]; }, $items);
        if ($parts_id > 0 && !in_array($parts_id, $ids, true)) {
            $r = $db->Execute("SELECT categories_id FROM " . TABLE_CATEGORIES
                . " WHERE categories_id = " . $parts_id . " AND categories_status = 1 LIMIT 1");
            if (!$r->EOF) $items[] = ['Parts', $parts_id];
        }
    }
    // No fallback category list: a store with no top-level categories
    // simply shows the Brands link below rather than another store's ids.
    $items[] = ['Brands', 0];
    return $items;
}
function jns_subcategories($parent_id) {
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
function jns_nav_items_visible() {
    $hidden = array_filter(array_map('trim', explode(',', jns_tpl_setting('JNS_TPL_NAV_HIDDEN_CATEGORIES', ''))), 'strlen');
    $hidden = array_map('intval', $hidden);
    $out = [];
    foreach (jns_nav_items() as $item) {
        if (!in_array((int)$item[1], $hidden, true)) $out[] = $item;
    }
    return $out ?: jns_nav_items();
}
/** Subcategories for many parents in one query, grouped by parent_id. */
function jns_subcategories_grouped($parent_ids) {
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
function jns_category_product_counts() {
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
function jns_category_image_url($image) {
    $image = trim((string)$image);
    if ($image === '') return '';
    return is_file(DIR_FS_CATALOG . DIR_WS_IMAGES . $image) ? DIR_WS_IMAGES . $image : '';
}
/**
 * Mega menu promo banner for a main category: global banner with optional
 * per-category override (position side/bottom/off, title, text, link, image).
 * Returns [] when off or empty.
 */
function jns_mega_banner($cat_id) {
    $banner = [
        'position' => jns_tpl_setting('JNS_TPL_MEGA_BANNER_POSITION', 'off'),
        'title' => trim(jns_tpl_setting('JNS_TPL_MEGA_BANNER_TITLE', '')),
        'text' => trim(jns_tpl_setting('JNS_TPL_MEGA_BANNER_TEXT', '')),
        'link' => trim(jns_tpl_setting('JNS_TPL_MEGA_BANNER_LINK', '')),
        'image' => basename(jns_tpl_setting('JNS_TPL_MEGA_BANNER_IMAGE', '')),
    ];
    $overrides = json_decode(jns_tpl_setting('JNS_TPL_MEGA_BANNER_OVERRIDES', ''), true);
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
    if (preg_match('/^jns-mega-banner-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', $banner['image'])) {
        $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $banner['image'];
        if (is_file($path)) $img = DIR_WS_TEMPLATE . 'images/' . $banner['image'];
    }
    if ($img === '' && $banner['title'] === '' && $banner['text'] === '') return [];
    $link = $banner['link'];
    if ($link !== '' && !preg_match('~^(?:https?://|/|\#)~i', $link)) $link = '';
    return ['position' => $banner['position'], 'title' => $banner['title'],
        'text' => $banner['text'], 'link' => $link, 'image' => $img];
}
function jns_mega_banner_html($banner, $extra_class = '') {
    if (!$banner) return '';
    $inner = '';
    if ($banner['image'] !== '') {
        $inner .= '<img src="' . jns_e($banner['image']) . '" alt="' . jns_e($banner['title']) . '" loading="lazy" decoding="async">';
    }
    if ($banner['title'] !== '' || $banner['text'] !== '') {
        $inner .= '<span class="jns-mega-banner-copy">';
        if ($banner['title'] !== '') $inner .= '<strong>' . jns_e($banner['title']) . '</strong>';
        if ($banner['text'] !== '') $inner .= '<span>' . jns_e($banner['text']) . '</span>';
        $inner .= '</span>';
    }
    $class = 'jns-mega-banner jns-mega-banner--' . $banner['position'] . ($extra_class ? ' ' . $extra_class : '');
    if ($banner['link'] !== '') {
        return '<a class="' . $class . '" href="' . jns_e($banner['link']) . '">' . $inner . '</a>';
    }
    return '<div class="' . $class . '">' . $inner . '</div>';
}
/** Default homepage hero slides (mirrors the admin defaults). */
function jns_home_hero_default_slides() {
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
function jns_home_hero_slides() {
    global $db;
    $slides = json_decode(jns_tpl_setting('JNS_TPL_HOME_HERO_SLIDES', ''), true);
    if (!is_array($slides) || !$slides) $slides = jns_home_hero_default_slides();
    $clean = [];
    foreach (array_slice($slides, 0, 8) as $i => $slide) {
        if (!is_array($slide) || empty($slide['enabled'])) continue;
        $image = trim((string)($slide['image'] ?? ''));
        $imageUrl = '';
        if (preg_match('/^category:(\d+)$/', $image, $m)) {
            $r = $db->Execute("SELECT categories_image FROM " . TABLE_CATEGORIES
                . " WHERE categories_id = " . (int)$m[1] . " LIMIT 1");
            if (!$r->EOF && !empty($r->fields['categories_image'])) {
                $imageUrl = jns_category_image_url($r->fields['categories_image']);
            }
        } elseif (preg_match('/^jns-home-slide-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', basename($image))) {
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
function jns_home_hero_html() {
    if (jns_tpl_setting('JNS_TPL_HOME_HERO_MODE', 'static') !== 'slideshow') return '';
    $slides = jns_home_hero_slides();
    if (!$slides) return '';
    $autoplay = jns_tpl_enabled('JNS_TPL_HOME_HERO_AUTOPLAY', true);
    $interval = max(3, min(15, (int)jns_tpl_setting('JNS_TPL_HOME_HERO_INTERVAL', '6')));
    $arrows = jns_tpl_enabled('JNS_TPL_HOME_HERO_ARROWS', true) && count($slides) > 1;
    $dots = jns_tpl_enabled('JNS_TPL_HOME_HERO_DOTS', true) && count($slides) > 1;
    ob_start(); ?>
<section class="jns-hero jns-hero--slideshow carousel slide mb-4" id="jnsHomeHero"
  data-jns-home-hero data-jns-hero-autoplay="<?= $autoplay ? '1' : '0' ?>"
  data-jns-hero-interval="<?= $interval ?>"
  aria-roledescription="carousel" aria-label="Homepage highlights">
  <?php if ($dots) { ?>
  <div class="carousel-indicators">
    <?php foreach ($slides as $i => $slide) { ?>
    <button type="button" data-bs-target="#jnsHomeHero" data-bs-slide-to="<?= $i ?>"
      class="<?= $i === 0 ? 'active' : '' ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?>
      aria-label="Slide <?= $i + 1 ?><?= $slide['headline'] !== '' ? ': ' . jns_e($slide['headline']) : '' ?>"></button>
    <?php } ?>
  </div>
  <?php } ?>
  <div class="carousel-inner">
    <?php foreach ($slides as $i => $slide) { ?>
    <article class="carousel-item jns-hero-slide<?= $i === 0 ? ' active' : '' ?>"
      aria-roledescription="slide" aria-label="<?= ($i + 1) . ' of ' . count($slides) ?>">
      <?php if ($slide['image_url'] !== '') { ?>
      <img class="jns-hero-slide-img" src="<?= jns_e($slide['image_url']) ?>"
        alt="<?= jns_e($slide['alt']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
      <div class="jns-hero-slide-shade" aria-hidden="true"></div>
      <?php } ?>
      <div class="jns-hero-slide-copy">
        <?php if ($slide['headline'] !== '') {
            $tag = $i === 0 ? 'h1' : 'h2'; ?>
        <<?= $tag ?> class="display-6"><?= jns_e($slide['headline']) ?></<?= $tag ?>>
        <?php } ?>
        <?php if ($slide['text'] !== '') { ?><p class="lead mb-3"><?= jns_e($slide['text']) ?></p><?php } ?>
        <?php if ($slide['button'] !== '' && $slide['link'] !== '') { ?>
        <div><a class="btn btn-light btn-lg fw-semibold" href="<?= jns_e($slide['link']) ?>"><?= jns_e($slide['button']) ?></a></div>
        <?php } ?>
      </div>
    </article>
    <?php } ?>
  </div>
  <?php if ($arrows) { ?>
  <button class="carousel-control-prev" type="button" data-bs-target="#jnsHomeHero" data-bs-slide="prev">
    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Previous slide</span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#jnsHomeHero" data-bs-slide="next">
    <span class="carousel-control-next-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Next slide</span>
  </button>
  <?php } ?>
</section>
<?php
    return ob_get_clean();
}
/** Extra utility-banner links from a Label | URL textarea. */
function jns_utility_custom_links($setting_key) {
    $links = [];
    foreach (preg_split('/\r\n|\r|\n/', jns_decode_entities(jns_tpl_setting($setting_key, ''))) as $line) {
        $parts = array_map('trim', explode('|', trim($line), 2));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') continue;
        if (!preg_match('~^(?:https?://|/|\#)~i', $parts[1])) continue;
        $links[] = ['label' => $parts[0], 'url' => $parts[1], 'external' => (bool)preg_match('~^https?://~i', $parts[1])];
    }
    return $links;
}
/**
 * Resources dropdown links: EZ-Pages marked for the header, in header sort
 * order (same source as the live Wokiee Resources dropdown), plus any extra
 * Label | URL links from Template Settings.
 */
function jns_utility_resource_links() {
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
    $catalog_helper = __DIR__ . '/jns_catalog_downloads.php';
    if (is_file($catalog_helper)) {
        require_once $catalog_helper;
        if (jns_catalog_enabled()) {
            $catalog_links[] = ['label' => 'Download Our Catalog',
                'url' => jns_catalog_page_url(),
                'external' => false, 'new_window' => false];
        }
    }
    return array_merge($catalog_links, $links, jns_utility_custom_links('JNS_TPL_UTILITY_RESOURCES_LINKS'));
}
/** Customer Services dropdown links (same set as the live Wokiee dropdown). */
function jns_utility_customer_links($logged_in = false) {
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
    return array_merge($links, jns_utility_custom_links('JNS_TPL_UTILITY_CUSTOMER_LINKS'));
}
function jns_utility_dropdown_html($id, $label, $links) {
    if (!$links || trim((string)$label) === '') return '';
    $html = '<div class="dropdown jns-utility-dropdown">'
        . '<button class="btn btn-link jns-utility-link dropdown-toggle" type="button" id="' . jns_e($id) . '"'
        . ' data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">' . jns_e($label) . '</button>'
        . '<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="' . jns_e($id) . '">';
    foreach ($links as $link) {
        $target = (!empty($link['external']) || !empty($link['new_window']))
            ? ' target="_blank" rel="noopener"' : '';
        $html .= '<li><a class="dropdown-item" href="' . jns_e($link['url']) . '"' . $target . '>'
            . jns_e($link['label']) . '</a></li>';
    }
    return $html . '</ul></div>';
}
/**
 * Second top utility banner: rotating welcome messages left, Resources and
 * Customer Services dropdowns right (live Wokiee second top bar). Returns ''
 * when disabled or when there is nothing to show.
 */
function jns_utility_banner_html($logged_in = false) {
    if (!jns_tpl_enabled('JNS_TPL_UTILITY_ENABLED', true)) return '';
    $messages = [];
    $default_messages = "Welcome to our store\nShop products and services online\nContact us for help";
    foreach (preg_split('/\r\n|\r|\n/', jns_decode_entities(jns_tpl_setting('JNS_TPL_UTILITY_MESSAGES', $default_messages))) as $line) {
        $line = trim($line);
        if ($line !== '') $messages[] = $line;
    }
    $resources = jns_tpl_enabled('JNS_TPL_UTILITY_RESOURCES_ENABLED', true)
        ? jns_utility_dropdown_html('jnsUtilityResources',
            jns_decode_entities(jns_tpl_setting('JNS_TPL_UTILITY_RESOURCES_LABEL', 'Resources')),
            jns_utility_resource_links()) : '';
    $customer = jns_tpl_enabled('JNS_TPL_UTILITY_CUSTOMER_ENABLED', true)
        ? jns_utility_dropdown_html('jnsUtilityCustomer',
            jns_decode_entities(jns_tpl_setting('JNS_TPL_UTILITY_CUSTOMER_LABEL', 'Customer Services')),
            jns_utility_customer_links($logged_in)) : '';
    $phone_html = '';
    if (jns_tpl_enabled('JNS_TPL_UTILITY_SHOW_PHONE', false)) {
        $phone = trim(jns_store_phone());
        if ($phone !== '') {
            $phone_html = '<a class="jns-utility-link" href="tel:+1'
                . jns_e(preg_replace('/\D/', '', $phone)) . '">' . jns_e($phone) . '</a>';
        }
    }
    $hours_html = '';
    if (jns_tpl_enabled('JNS_TPL_UTILITY_SHOW_HOURS', false)) {
        $hours = trim(jns_tpl_setting('JNS_TPL_HEADER_HOURS', ''));
        if ($hours !== '') $hours_html = '<span class="jns-utility-hours">' . jns_e($hours) . '</span>';
    }
    $account_html = '';
    if (jns_tpl_enabled('JNS_TPL_UTILITY_SHOW_ACCOUNT', false)) {
        $account_html = $logged_in
            ? '<a class="jns-utility-link" href="' . jns_e(zen_href_link(defined('FILENAME_ACCOUNT') ? FILENAME_ACCOUNT : 'account', '', 'SSL')) . '">My Account</a>'
            : '<a class="jns-utility-link" href="' . jns_e(zen_href_link(defined('FILENAME_LOGIN') ? FILENAME_LOGIN : 'login', '', 'SSL')) . '">Sign In</a>';
    }
    if (!$messages && $resources === '' && $customer === ''
        && $phone_html === '' && $hours_html === '' && $account_html === '') return '';
    $bg = jns_tpl_setting('JNS_TPL_UTILITY_BG', '#0f2745');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) $bg = '#0f2745';
    $text = jns_tpl_setting('JNS_TPL_UTILITY_TEXT', '#ffffff');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $text)) $text = '#ffffff';
    $rotate = count($messages) > 1 && jns_tpl_enabled('JNS_TPL_UTILITY_ROTATE', true);
    $html = '<div class="jns-utility-bar" style="--jns-utility-bg:' . jns_e(strtolower($bg))
        . ';--jns-utility-text:' . jns_e(strtolower($text)) . '">'
        . '<div class="container-xl jns-utility-inner">';
    if ($messages) {
        $html .= '<div class="jns-utility-messages"' . ($rotate ? ' data-jns-utility-rotate="1"' : '') . '>';
        foreach ($messages as $i => $message) {
            $html .= '<span class="jns-utility-message' . ($i === 0 ? ' is-active' : '') . '">'
                . jns_e($message) . '</span>';
        }
        $html .= '</div>';
    }
    $html .= '<nav class="jns-utility-links" aria-label="Resources and customer services">'
        . $hours_html . $phone_html . $account_html . $resources . $customer
        . '</nav></div></div>';
    return $html;
}
function jns_color_families() {
    return [
        'tan' => 'Tan & Beige', 'gray' => 'Gray & Silver', 'brown' => 'Brown',
        'white' => 'White & Cream', 'blue' => 'Blue', 'black' => 'Black',
        'green' => 'Green', 'red' => 'Red & Burgundy', 'orange' => 'Orange & Rust',
        'yellow' => 'Yellow & Gold', 'pink' => 'Pink & Purple', 'multi' => 'Multi / Other',
    ];
}

/** Template Settings (Tools > zenX Template Settings). Safe defaults if plugin absent. */
function jns_tpl_setting($key, $default = '') {
    return defined($key) ? (string)constant($key) : (string)$default;
}
function jns_tpl_layout_mode() {
    return jns_tpl_setting('JNS_TPL_LAYOUT_MODE', 'wide') === 'boxed' ? 'boxed' : 'wide';
}
/** Validated zenX style variant classes for the body element. */
function jns_tpl_style_classes() {
    $styles = [
        'JNS_TPL_HEADER_STYLE' => ['jns-header-style-', ['classic','centered','compact','dark','minimal','search-first']],
        'JNS_TPL_HOME_LAYOUT' => ['jns-home-layout-', ['classic','showcase','compact','editorial','catalog','centered']],
        'JNS_TPL_FOOTER_STYLE' => ['jns-footer-style-', ['classic','centered','compact','light','minimal','mega']],
        'JNS_TPL_CATEGORY_TILE_STYLE' => ['jns-category-tile-', ['classic','overlay','circle','list','minimal','editorial']],
        'JNS_TPL_CATEGORY_LABEL_STYLE' => ['jns-category-label-', ['classic','centered','uppercase','pill','bar','overlay','accent']],
        'JNS_TPL_PRODUCT_BADGE_STYLE' => ['jns-product-badge-', ['classic','pill','ribbon','circle','corner','minimal','bottom']],
        'JNS_TPL_LISTING_STYLE' => ['jns-listing-', ['classic','compact','borderless','shadow','list','editorial']],
    ];
    $classes = [];
    foreach ($styles as $key => [$prefix, $allowed]) {
        $value = jns_tpl_setting($key, 'classic');
        $classes[] = $prefix . (in_array($value, $allowed, true) ? $value : 'classic');
    }
    return implode(' ', $classes);
}
function jns_tpl_enabled($key, $default = false) {
    if (!defined($key)) return (bool)$default;
    return constant($key) === '1' || constant($key) === 1 || constant($key) === true;
}
/** GA4 Measurement ID, validated; '' when unset/invalid. */
function jns_tpl_ga4_id() {
    $id = strtoupper(trim(jns_tpl_setting('JNS_TPL_GA4_MEASUREMENT_ID', '')));
    return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : '';
}
/**
 * Google Analytics 4 storefront tag + ecommerce events.
 * Emits nothing unless enabled in Template Settings AND a valid
 * Measurement ID is saved (off by default, so staging sends no data).
 * Events: page_view (automatic via config), view_item, add_to_cart,
 * begin_checkout, purchase (once, just-completed order only), search.
 */
function jns_tpl_ga4_html($current_page_base = '') {
    if (!jns_tpl_enabled('JNS_TPL_GA4_ENABLED', false)) return '';
    $id = jns_tpl_ga4_id();
    if ($id === '') return '';
    $page = (string)$current_page_base;
    if (stripos($page, 'zxpos') !== false) return ''; // POS is staff, not shoppers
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
    if (jns_tpl_enabled('JNS_TPL_GA4_EVENT_VIEW_ITEM', true)
        && preg_match('/product_info/', $page) && !empty($_GET['products_id'])) {
        $pid = (int)$_GET['products_id'];
        $r = $db->Execute("SELECT p.products_model, p.products_price, p.product_is_call, " . jns_map_cols() . "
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
    if (jns_tpl_enabled('JNS_TPL_GA4_EVENT_SEARCH', true)
        && $page === 'advanced_search_result' && !empty($_GET['keyword'])) {
        $events[] = ['search', ['search_term' => substr(strip_tags((string)$_GET['keyword']), 0, 100)]];
    }
    // begin_checkout on first checkout step, with cart items.
    if (jns_tpl_enabled('JNS_TPL_GA4_EVENT_BEGIN_CHECKOUT', true)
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
    if (jns_tpl_enabled('JNS_TPL_GA4_EVENT_PURCHASE', true)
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
        . '<script async src="https://www.googletagmanager.com/gtag/js?id=' . jns_e($id) . '"></script>' . "\n"
        . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
        . 'gtag("js",new Date());gtag("config",' . json_encode($id) . ');';
    foreach ($events as [$name, $params]) {
        $html .= 'gtag("event",' . json_encode($name) . ','
            . json_encode($params, JSON_UNESCAPED_SLASHES) . ');';
    }
    if (jns_tpl_enabled('JNS_TPL_GA4_EVENT_ADD_TO_CART', true)) {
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
function jns_store_phone() { return trim(jns_tpl_setting('JNS_TPL_HEADER_PHONE', '')); }
function jns_store_name() { return defined('STORE_NAME') && trim((string)STORE_NAME) !== '' ? trim((string)STORE_NAME) : 'Our Store'; }
function jns_label($key, $default) { $v = trim(jns_decode_entities(jns_tpl_setting($key, $default))); return $v !== '' ? $v : $default; }
function jns_call_for_price_text() { $phone = jns_store_phone(); return 'Call for Price' . ($phone !== '' ? ' — ' . $phone : ''); }
function jns_phone_link_html($label = null) {
    $phone = jns_store_phone(); if ($phone === '') return '';
    $digits = preg_replace('/\D+/', '', $phone);
    return '<a href="tel:' . (strlen($digits) === 10 ? '+1' : '+') . jns_e($digits) . '">' . jns_e($label ?? $phone) . '</a>';
}
function jns_tpl_thumb_position() {
    $position = jns_tpl_setting('JNS_TPL_IMG_THUMB_POSITION', 'bottom');
    return in_array($position, ['bottom', 'left', 'right'], true) ? $position : 'bottom';
}
function jns_tpl_image_style() {
    $styles = ['zen-default', 'lightbox', 'slider-lightbox',
        'slider-zoom-lightbox', 'elevate-vertical', 'elevate-horizontal'];
    $style = jns_tpl_setting('JNS_TPL_IMG_STYLE', '');
    if (in_array($style, $styles, true)) return $style;
    // Preserve the old separate toggles until the style setting is first saved.
    if (defined('JNS_TPL_IMG_SLIDER') || defined('JNS_TPL_IMG_LIGHTBOX') || defined('JNS_TPL_IMG_HOVER_ZOOM')) {
        $slider = jns_tpl_enabled('JNS_TPL_IMG_SLIDER', true);
        $lightbox = jns_tpl_enabled('JNS_TPL_IMG_LIGHTBOX', true);
        $zoom = jns_tpl_enabled('JNS_TPL_IMG_HOVER_ZOOM', true);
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
 * replaced with the linked Header phone. Blank content hides the block.
 */
function jns_define_page_html($filename, $default = '') {
    $language = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($_SESSION['language'] ?? 'english'));
    if ($language === '') $language = 'english';
    $filename = basename((string)$filename);
    $path = function_exists('zen_get_file_directory')
        ? zen_get_file_directory(DIR_WS_LANGUAGES . $language . '/html_includes/', $filename, 'false')
        : DIR_WS_LANGUAGES . $language . '/html_includes/' . $filename;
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
    $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html);
    $html = preg_replace_callback('/<a\b([^>]*)>/i', function ($m) {
        if (!preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $m[1], $href)) return '<a>';
        $url = trim(html_entity_decode($href[2], ENT_QUOTES, 'UTF-8'));
        if (!preg_match('~^(?:https?://|mailto:|tel:|/|\#)~i', $url)) return '<a>';
        return '<a href="' . jns_e($url) . '">';
    }, $html);
    $phone = trim(jns_store_phone());
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    $phoneHtml = $phone === '' ? '' : ($phoneDigits !== ''
        ? '<a href="tel:+' . (strlen($phoneDigits) === 10 ? '1' : '') . $phoneDigits . '">' . jns_e($phone) . '</a>'
        : jns_e($phone));
    $html = str_replace('{phone}', $phoneHtml, $html);
    return trim($html);
}
/**
 * Product calculator mode: 1 carpet, 2 hard surface (by box), 3 thinset,
 * 4 grout, 5 patch/leveler, 6 sheet vinyl, 0 none. Tools > JNS Template
 * Settings > Product Page: Auto follows categories_description.calculator_mode
 * on the product's master category (walking up ancestors) for every mode;
 * Flooring only shows/infers only flooring modes 1/2/6; None hides all.
 */
function jns_calculator_mode($row) {
    $setting = strtolower(jns_tpl_setting('JNS_TPL_CALCULATOR_MODE', 'auto'));
    if ($setting === 'none') return 0;
    global $db;
    $master = (int)($row['master_categories_id'] ?? 0);
    $ancestors = jns_category_ancestors($master);
    if ($ancestors && jns_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) {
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
    if (!jns_swatches_allowed($master, $row['products_name'] ?? '')) return 0;
    $chain = implode(' ', jns_category_chain_names($master));
    if (preg_match('/carpet/', $chain)) return 1;
    if (preg_match('/sheet vinyl|sheet flooring/', $chain)) return 6;
    return jns_calculator_coverage($row) > 1 ? 2 : 0;
}
/**
 * Hard-surface flooring sold by the box (calculator mode 2 on the master
 * category or an ancestor), regardless of the Product Page calculator
 * display setting — the box size is real even when the calculator is off.
 */
function jns_is_box_product($row) {
    global $db;
    $master = (int)($row['master_categories_id'] ?? 0);
    $ancestors = jns_category_ancestors($master);
    if (!$ancestors || !jns_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) return false;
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
function jns_calculator_coverage($row) {
    $units = (float)($row['products_quantity_order_units'] ?? 0);
    $min = (float)($row['products_quantity_order_min'] ?? 0);
    if ($units > 1) return $units;
    return $min > 0 ? $min : 1;
}
/**
 * Floating Roomvo visualizer, flooring products only (live parity:
 * assistant.js, middle-left, en-us). Live gated on calculator modes 1/2;
 * staging gates on the flooring tree itself so turning calculators off
 * does not kill Roomvo, and moldings/pad/adhesives stay excluded via
 * jns_swatches_allowed(). Settings: Tools > zenX Template Settings >
 * Product Page.
 */
function jns_roomvo_html($row) {
    if (!jns_tpl_enabled('JNS_TPL_ROOMVO_ENABLED', false)) return '';
    $master = (int)($row['master_categories_id'] ?? 0);
    if (!jns_swatches_allowed($master, $row['products_name'] ?? '')) return '';
    $is_flooring = jns_in_named_tree($master, ['Flooring', 'Carpet', 'Carpet Tile',
        'Vinyl Plank', 'Laminate', 'Hardwood', 'Sheet Vinyl', 'VCT', 'Rubber', 'Turf']);
    if (!$is_flooring) {
        // Fall back to live's gate: category calculator mode 1/2/6.
        global $db;
        $ancestors = jns_category_ancestors($master);
        if ($ancestors && jns_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) {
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
    $position = strtolower(trim(jns_tpl_setting('JNS_TPL_ROOMVO_POSITION', 'middle-left')));
    if (!in_array($position, ['middle-left', 'middle-right', 'bottom-left', 'bottom-right'], true)) $position = 'middle-left';
    $locale = strtolower(trim(jns_tpl_setting('JNS_TPL_ROOMVO_LOCALE', 'en-us')));
    if (!preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $locale)) $locale = 'en-us';
    return '<!-- RoomVo floating visualizer (flooring only) -->' . "\n"
        . '<script async id="roomvoAssistant" type="text/javascript" data-locale="' . jns_e($locale)
        . '" data-position="' . jns_e($position)
        . '" src="https://www.roomvo.com/static/scripts/b2b/common/assistant.js"></script>';
}
function jns_tpl_map_url() {
    if (!jns_tpl_enabled('JNS_TPL_MAP_ENABLED', true)) return '';
    $url = jns_tpl_setting('JNS_TPL_MAP_EMBED_URL', '');
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    $path = $p['path'] ?? '';
    $ok = ($p['scheme'] ?? '') === 'https' && (($host === 'www.google.com' && strpos($path, '/maps/embed') === 0)
        || ($host === 'maps.google.com' && ($path === '/maps' || strpos($path, '/maps/embed') === 0)));
    return $ok ? $url : '';
}
function jns_tpl_map_html() {
    $url = jns_tpl_map_url();
    if ($url === '') return '';
    $h = max(150, min(900, (int)jns_tpl_setting('JNS_TPL_MAP_HEIGHT', '350')));
    $title = jns_tpl_setting('JNS_TPL_MAP_TITLE', 'Map to our store');
    return '<div class="jns-map" style="height:' . $h . 'px"><iframe src="' . jns_e($url) . '" title="' . jns_e($title)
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
function jns_google_merchant_id() {
    $id = preg_replace('/\D+/', '', jns_tpl_setting('JNS_TPL_GREVIEWS_MERCHANT_ID', ''));
    if ($id === '' && defined('GCR_ID')) $id = preg_replace('/\D+/', '', (string)GCR_ID);
    return $id;
}
function jns_google_reviews_cache_file() {
    return (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . 'cache/jns_google_reviews.json';
}
function jns_google_reviews_sanitize($rows, $min_rating, $limit) {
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
function jns_google_reviews_data() {
    $min = max(1, min(5, (int)jns_tpl_setting('JNS_TPL_GREVIEWS_MIN_RATING', '4')));
    $limit = max(1, min(20, (int)jns_tpl_setting('JNS_TPL_GREVIEWS_LIMIT', '8')));
    $file = jns_google_reviews_cache_file();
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
    $api_key = trim(jns_tpl_setting('JNS_TPL_GREVIEWS_PLACES_API_KEY', ''));
    $place_id = trim(jns_tpl_setting('JNS_TPL_GREVIEWS_PLACE_ID', ''));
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
                $fresh = ['reviews' => jns_google_reviews_sanitize($rows, 1, 20),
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
    return ['reviews' => jns_google_reviews_sanitize($cached['reviews'], $min, $limit),
            'rating' => $cached['rating'], 'count' => $cached['count']];
}
function jns_google_reviews_url() {
    $url = trim(jns_tpl_setting('JNS_TPL_GREVIEWS_URL', ''));
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    if (($p['scheme'] ?? '') === 'https'
        && in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true)) return $url;
    $place_id = trim(jns_tpl_setting('JNS_TPL_GREVIEWS_PLACE_ID', ''));
    return $place_id !== ''
        ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(jns_store_name()) . '&query_place_id=' . urlencode($place_id)
        : '';
}
function jns_google_stars_html($rating) {
    $rating = max(0, min(5, (int)round((float)$rating)));
    $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    return '<span class="jns-review-stars" role="img" aria-label="Rated ' . $rating
        . ' out of 5 stars on Google">' . $stars . '</span>';
}

/** Homepage Google reviews display style (Dec 10 2026). Scroller is the
 *  preserved default; invalid/missing values safely fall back to it. */
function jns_google_reviews_style() {
    $style = strtolower(trim((string)jns_tpl_setting('JNS_TPL_GREVIEWS_STYLE', 'scroller')));
    return in_array($style, ['scroller', 'grid', 'list', 'cards', 'badge', 'carousel'], true)
        ? $style : 'scroller';
}
function jns_google_review_card_html($rev, $style = 'scroller') {
    $stars = jns_google_stars_html($rev['rating'] ?? 0);
    $text = '<p class="jns-review-text">&ldquo;' . jns_e($rev['text'] ?? '') . '&rdquo;</p>';
    $author = '<p class="jns-review-author mb-0"><strong>' . jns_e($rev['author'] ?? 'Google Customer') . '</strong><br>'
        . '<span class="text-muted small">Google review</span></p>';
    if ($style === 'list') {
        return '<article class="jns-review-card jns-review-card--list"><div class="jns-review-meta">'
            . $stars . $author . '</div>' . $text . '</article>';
    }
    return '<article class="jns-review-card">' . $stars . $text . $author . '</article>';
}
/** Render the homepage Google reviews section in the selected style.
 *  $data may be supplied by tests; normally real cached reviews are loaded. */
function jns_google_reviews_section_html($data = null) {
    if (!jns_tpl_enabled('JNS_TPL_GREVIEWS_ENABLED', true)) return '';
    if ($data === null) $data = jns_google_reviews_data();
    $reviews = array_values(array_filter((array)($data['reviews'] ?? []), 'is_array'));
    if (!$reviews) return '';
    $style = jns_google_reviews_style();
    $heading = trim((string)jns_tpl_setting('JNS_TPL_GREVIEWS_HEADING', 'What Our Customers Say on Google'));
    if ($heading === '') $heading = 'What Our Customers Say on Google';
    $url = jns_google_reviews_url();
    $rating = isset($data['rating']) && $data['rating'] !== null ? (float)$data['rating'] : null;
    $count = isset($data['count']) && $data['count'] !== null ? (int)$data['count'] : null;
    if ($rating === null) {
        $ratings = array_map(static function ($rev) { return max(0, min(5, (int)($rev['rating'] ?? 0))); }, $reviews);
        $rating = $ratings ? array_sum($ratings) / count($ratings) : 0;
    }
    $html = '<section aria-labelledby="jnsGoogleReviews" class="jns-review-section jns-review-section--'
        . jns_e($style) . ' mb-5">'
        . '<div class="d-flex justify-content-between align-items-baseline gap-3">'
        . '<h2 id="jnsGoogleReviews" class="h3 fw-bold mb-3">' . jns_e($heading) . '</h2>';
    if ($url !== '') {
        $html .= '<a href="' . jns_e($url) . '" target="_blank" rel="noopener">Read more on Google</a>';
    }
    $html .= '</div>';

    if ($style === 'badge') {
        $count_text = $count
            ? 'from ' . $count . ' Google reviews'
            : 'from ' . count($reviews) . ' featured Google reviews';
        $html .= '<div class="jns-google-review-badge"><div class="jns-google-review-badge-score">'
            . '<span class="jns-google-review-badge-g" aria-hidden="true">G</span>'
            . '<strong>' . jns_e(number_format($rating, 1)) . '</strong>'
            . jns_google_stars_html($rating)
            . '<span>' . jns_e($count_text) . '</span>';
        if ($url !== '') {
            $html .= '<a class="btn btn-outline-primary btn-sm rounded-pill" href="' . jns_e($url)
                . '" target="_blank" rel="noopener">Read reviews on Google</a>';
        }
        $html .= '</div><div class="jns-google-review-badge-quotes">';
        foreach (array_slice($reviews, 0, 3) as $rev) {
            $html .= '<article class="jns-google-review-badge-quote">' . jns_google_stars_html($rev['rating'] ?? 0)
                . '<p>&ldquo;' . jns_e($rev['text'] ?? '') . '&rdquo;</p>'
                . '<p class="mb-0"><strong>' . jns_e($rev['author'] ?? 'Google Customer') . '</strong></p></article>';
        }
        return $html . '</div></div></section>';
    }

    if ($count) {
        $html .= '<p class="mb-3">' . jns_google_stars_html($rating)
            . ' <strong>' . jns_e(number_format($rating, 1)) . '</strong> from ' . $count . ' Google reviews</p>';
    }

    if ($style === 'grid') {
        $html .= '<div class="jns-google-reviews-grid row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">';
        foreach ($reviews as $rev) $html .= '<div class="col">' . jns_google_review_card_html($rev, $style) . '</div>';
        $html .= '</div>';
    } elseif ($style === 'list') {
        $html .= '<div class="jns-google-reviews-list">';
        foreach ($reviews as $rev) $html .= jns_google_review_card_html($rev, $style);
        $html .= '</div>';
    } elseif ($style === 'cards') {
        $html .= '<div class="jns-google-reviews-cards">';
        foreach ($reviews as $rev) $html .= jns_google_review_card_html($rev, $style);
        $html .= '</div>';
    } elseif ($style === 'carousel' && function_exists('jns_carousel_html')) {
        $items = [];
        foreach ($reviews as $rev) {
            $items[] = '<div class="jns-carousel-item">' . jns_google_review_card_html($rev, $style) . '</div>';
        }
        $html .= jns_carousel_html($items, 'Google customer reviews', 'reviews');
    } else {
        // Scroller (default), and the safe carousel fallback if the shared
        // carousel helper has not been loaded in a non-homepage context.
        $autoscroll = jns_tpl_enabled('JNS_TPL_GREVIEWS_AUTOSCROLL', true);
        $speed = max(5, min(120, (int)jns_tpl_setting('JNS_TPL_GREVIEWS_SPEED', '20')));
        $html .= '<div class="jns-brand-scroller jns-review-scroller" data-jns-review-scroller'
            . ' data-autoscroll="' . ($autoscroll ? '1' : '0') . '" data-speed="' . $speed . '">'
            . '<button type="button" class="jns-brand-scroller-btn" data-jns-review-prev aria-label="Scroll reviews left">&#8249;</button>'
            . '<div class="jns-brand-scroller-track jns-review-scroller-track" data-jns-review-track tabindex="0" role="region" aria-label="Google customer reviews">';
        foreach ($reviews as $rev) $html .= jns_google_review_card_html($rev, 'scroller');
        $html .= '</div><button type="button" class="jns-brand-scroller-btn" data-jns-review-next aria-label="Scroll reviews right">&#8250;</button></div>';
    }
    return $html . '</section>';
}
/**
 * Google rating badge (sitewide, like live GCR_BADGE) and survey opt-in
 * (checkout_success only, OFF by default so staging sends no mail).
 * One platform.js load serves both. Merchant ID is output as a string so
 * the 20-digit ID is not rounded by JavaScript number precision.
 */
function jns_google_customer_reviews_html() {
    $merchant = jns_google_merchant_id();
    if ($merchant === '') return '';
    $badge = jns_tpl_enabled('JNS_TPL_GREVIEWS_BADGE_ENABLED', true);
    $optin = null;
    if (jns_tpl_enabled('JNS_TPL_GREVIEWS_OPTIN_ENABLED', false)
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
            $days = max(0, min(60, (int)jns_tpl_setting('JNS_TPL_GREVIEWS_DELIVERY_DAYS', '4')));
            $optin = ['merchant_id' => $merchant,
                      'order_id' => (string)(int)$r->fields['orders_id'],
                      'email' => (string)$r->fields['customers_email_address'],
                      'delivery_country' => $iso,
                      'estimated_delivery_date' => date('Y-m-d', time() + $days * 86400)];
        }
    }
    if (!$badge && $optin === null) return '';
    $position = jns_tpl_setting('JNS_TPL_GREVIEWS_BADGE_POSITION', 'bottom-left') === 'bottom-right'
        ? 'BOTTOM_RIGHT' : 'BOTTOM_LEFT';
    $html = '<script>window.jnsGoogleReviewsOnload=function(){';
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
        . '<script src="https://apis.google.com/js/platform.js?onload=jnsGoogleReviewsOnload" async defer></script>';
    return $html;
}

/** Uploaded logo (Tools > zenX Template Settings > Logo), text fallback. */
function jns_tpl_logo_file() {
    $file = basename(jns_tpl_setting('JNS_TPL_LOGO_FILE', ''));
    if (!preg_match('/^jns-logo-[A-Za-z0-9_-]+\.(png|jpe?g|svg|webp)$/i', $file)) return '';
    $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file;
    return is_file($path) ? $file : '';
}
/** Favicon <link> tags (Tools > zenX Template Settings > Logo & Favicon). */
function jns_tpl_favicon_html() {
    $file = basename(jns_tpl_setting('JNS_TPL_FAVICON_FILE', ''));
    if (!preg_match('/^jns-favicon-[A-Za-z0-9_-]+\.(ico|png|svg)$/i', $file)
        || !is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file)) {
        $file = 'jns-favicon-default.svg';
    }
    $path = DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file;
    if (!is_file($path)) {
        return defined('FAVICON') && FAVICON !== ''
            ? '<link rel="icon" href="' . jns_e(FAVICON) . '" type="image/x-icon">' . "\n"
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
                $apple = '<link rel="apple-touch-icon" sizes="180x180" href="' . jns_e($url) . '">' . "\n";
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
    return '<link rel="icon" href="' . jns_e($url) . '" type="' . $types[$ext] . '" sizes="' . jns_e($sizes) . '">' . "\n"
        . ($ext === 'ico' ? '<link rel="shortcut icon" href="' . jns_e($url) . '" type="image/x-icon">' . "\n" : '')
        . $apple;
}
function jns_tpl_logo_html($context = 'header') {
    $toggle = $context === 'footer' ? 'JNS_TPL_LOGO_ON_FOOTER' : 'JNS_TPL_LOGO_ON_HEADER';
    $file = jns_tpl_logo_file();
    if ($file !== '' && jns_tpl_enabled($toggle, true)) {
        $w = max(50, min(800, (int)jns_tpl_setting('JNS_TPL_LOGO_WIDTH', '300')));
        $h = max(0, min(400, (int)jns_tpl_setting('JNS_TPL_LOGO_HEIGHT', '0')));
        $alt = jns_tpl_setting('JNS_TPL_LOGO_ALT', defined('STORE_NAME') ? STORE_NAME : 'Store logo');
        $style = 'width:' . $w . 'px;max-width:100%;' . ($h > 0 ? 'height:' . $h . 'px;object-fit:contain;' : 'height:auto;');
        $heightAttr = $h > 0 ? ' height="' . $h . '"' : '';
        return '<img class="jns-logo-img" src="' . jns_e(DIR_WS_TEMPLATE . 'images/' . $file) . '" alt="' . jns_e($alt)
            . '" width="' . $w . '"' . $heightAttr . ' style="' . $style . '">';
    }
    $textClass = $context === 'footer' ? 'jns-logo-text text-white' : 'jns-logo-text';
    $joiner = $context === 'footer' ? ' ' : '';
    $storeName = defined('STORE_NAME') && STORE_NAME !== '' ? STORE_NAME : 'My Store';
    return '<span class="' . $textClass . '">' . jns_e($storeName) . '</span>';
}

/**
 * Page loader (Tools > zenX Template Settings > General).
 * Off / Default spinner / Custom image, logo, or text. The overlay is
 * rendered first in <body>, fades out on DOMContentLoaded, and a hard
 * maximum timeout plus <noscript> rule guarantee it can never trap the
 * page. Reduced-motion visitors get no spin/pulse/fade. Callers exclude
 * the POS register; admin never loads this template.
 */
function jns_page_loader_html() {
    $mode = strtolower(jns_tpl_setting('JNS_TPL_PAGE_LOADER_MODE', 'default'));
    if (!in_array($mode, ['default', 'custom'], true)) return '';
    $color = jns_tpl_setting('JNS_TPL_PAGE_LOADER_COLOR', '#1f6fb2');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#1f6fb2';
    $bg = jns_tpl_setting('JNS_TPL_PAGE_LOADER_BG', '#ffffff');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) $bg = '#ffffff';
    $timeout = max(1, min(10, (int)jns_tpl_setting('JNS_TPL_PAGE_LOADER_TIMEOUT', '4')));
    $text = trim(jns_tpl_setting('JNS_TPL_PAGE_LOADER_TEXT', 'Loading…'));
    if ($text === '') $text = 'Loading…';

    $imageHtml = '';
    if ($mode === 'custom') {
        $file = basename(jns_tpl_setting('JNS_TPL_PAGE_LOADER_IMAGE', ''));
        if (preg_match('/^jns-loader-[A-Za-z0-9_-]+\.(png|jpe?g|gif|svg|webp)$/i', $file)
            && is_file(DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'images/' . $file)) {
            $imageHtml = '<img class="jns-page-loader-img" src="'
                . jns_e(DIR_WS_TEMPLATE . 'images/' . $file) . '" alt="">';
        }
    }
    if ($imageHtml === '' && jns_tpl_enabled('JNS_TPL_PAGE_LOADER_USE_LOGO', true)) {
        $logoFile = jns_tpl_logo_file();
        if ($logoFile !== '') {
            $imageHtml = '<img class="jns-page-loader-img" src="'
                . jns_e(DIR_WS_TEMPLATE . 'images/' . $logoFile) . '" alt="">';
        }
    }

    $visual = $imageHtml;
    if ($mode === 'default' || $imageHtml === '') {
        $visual .= '<span class="jns-page-loader-spinner" aria-hidden="true"></span>';
    }
    $style = '--jns-loader-color:' . strtolower($color) . ';--jns-loader-bg:' . strtolower($bg);
    return '<div id="jnsPageLoader" class="jns-page-loader jns-page-loader--' . $mode . '" style="' . $style
        . '" role="status" aria-label="' . jns_e($text) . '" data-jns-loader-timeout="' . $timeout . '">'
        . '<div class="jns-page-loader-inner">' . $visual
        . '<span class="jns-page-loader-text">' . jns_e($text) . '</span></div></div>'
        . '<noscript><style>#jnsPageLoader{display:none!important}</style></noscript>'
        . '<script>(function(){var el=document.getElementById("jnsPageLoader");if(!el)return;'
        . 'var done=false;var hide=function(){if(done)return;done=true;el.classList.add("is-hidden");'
        . 'window.setTimeout(function(){if(el.parentNode)el.parentNode.removeChild(el);},450);};'
        . 'var max=parseInt(el.getAttribute("data-jns-loader-timeout")||"4",10);'
        . 'if(!(max>=1&&max<=10))max=4;window.setTimeout(hide,max*1000);'
        . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){window.setTimeout(hide,120);});}'
        . 'else{window.setTimeout(hide,120);}'
        . 'window.addEventListener("load",hide);})();</script>' . "\n";
}

/** Per-product coverage override (live product_extra_fields JSON calc object). */
function jns_calculator_override($products_id) {
    global $db;
    $jns_pef_table = jns_resolved_table('product_extra_fields');
    if ($jns_pef_table === '') return null;
    $r = $db->Execute("SELECT extra_field FROM " . $jns_pef_table . " WHERE products_id = " . (int)$products_id . " LIMIT 1");
    if ($r->EOF || empty($r->fields['extra_field'])) return null;
    $data = json_decode($r->fields['extra_field'], true);
    return (is_array($data) && isset($data['calc']) && is_array($data['calc'])) ? $data['calc'] : null;
}
