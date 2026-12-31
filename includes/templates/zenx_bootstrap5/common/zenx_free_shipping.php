<?php
/**
 * zenX per-product free-shipping message (buy box), Bootstrap 5 template.
 *
 * Disjoint include: the product template only needs
 *   require_once $template->get_template_dir('zenx_free_shipping.php',
 *       DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_free_shipping.php';
 *   echo zenx_free_shipping_message_html($zenx_p, $zenx_calc_mode);
 *
 * Semantics audited against the reference store:
 *  - The previous template tpl_product_info_display.php: unit actual price
 *    (zen_get_products_actual_price(), specials included; quantity and
 *    order-minimum are NOT multiplied in) >= $100 shows the free-shipping
 *    icon, under $100 shows "Spend $100 or more and this product qualifies
 *    for free shipping!". Kill switches: product_is_always_free_shipping
 *    status 3 (never free), Call for Price, calculator modes 1-6
 *    (flooring / install materials), flooring tree, literal DropShips.
 *    NOTE: ships_from_vendor is NOT a kill switch.
 *    Most eligible tools (BetterTools, Marshalltown, TaylorTools, ...)
 *    ship from the vendor AND count toward the free-shipping method
 *    free-over-$100 in the cart; hiding them left 6,442 of 7,550
 *    eligible products with no message. Flooring DropShips stay hidden
 *    via the flooring-tree / calculator-mode switches above.
 *  - Cart eligibility: a line counts toward the threshold only when its
 *    Shipping field value is one of the owner-named free-shipping tags
 *    (ZENX_TPL_FREE_SHIPPING_TAGS, empty by default; case-insensitive)
 *    or the product is always-free-shipping (status 1); status 3 never
 *    counts. No shipping rule number is ever assumed to be the free one.
 * This helper applies BOTH: it never promises free shipping the cart would
 * not count, and never shows on flooring/calculator/CFP/status-3
 * products. Deliberate safety additions over the live block: MAP products
 * are hidden (the real price is not advertised, so a $100 claim would leak
 * the hidden price bracket) and a $0/free product is hidden. An always-free
 * (status 1) product that passes every kill switch shows the free message
 * at any price, because it does ship free; live shows it the under-$100
 * upsell instead.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (defined('ZENX_BS5_FREE_SHIPPING')) { return; }
define('ZENX_BS5_FREE_SHIPPING', true);

/** $100 threshold, same as the free-shipping method and the cart bar. */
function zenx_free_shipping_threshold() {
    $v = function_exists('zenx_tpl_setting')
        ? trim((string)zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_THRESHOLD', '0')) : '0';
    // Blank, 0 or junk means no free shipping amount (same default as
    // Template Settings and the pop-up cart bar): promise nothing.
    return is_numeric($v) && (float)$v > 0 ? (float)$v : 0.0;
}

/**
 * Shipping field values (tags) the owner says count toward free shipping.
 *
 * The owner names them in ZENX_TPL_FREE_SHIPPING_TAGS (comma-separated,
 * empty by default): nothing is promised until the owner says which tags
 * ship free. A shipping module's rule number is never guessed at — in
 * zenX Shipping rule 1 is just the first rule the owner added, which may
 * be a UPS or freight rule, so reading it as "the free one" promised
 * free shipping checkout would not give (v1.0.30 defect).
 *
 * Legacy exception: a store still on Advanced Shipper (no zenX Shipping
 * tables) with no owner tags keeps its old behaviour, because there
 * method 1 really is the free-shipping method. Once zenX Shipping tables
 * exist, leftover Advanced Shipper data is ignored; the owner enters the
 * tags that ship free (advice: a migrated store with no tags entered
 * shows no message rather than a wrong one).
 * Returns a set: lowercase value => true.
 */
function zenx_free_shipping_eligible_values() {
    static $values = null;
    if ($values !== null) return $values;
    global $db;
    $values = [];
    $owner_tags = function_exists('zenx_tpl_setting')
        ? (string)zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_TAGS', '') : '';
    foreach (explode(',', $owner_tags) as $tag) {
        $tag = strtolower(trim($tag));
        if ($tag !== '') $values[$tag] = true;
    }
    if ($values !== [] || empty($db)) return $values;
    $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
    $zenxTable = $prefix . 'zenx_shipping_tag_methods';
    if ($db->Execute("SHOW TABLES LIKE '" . str_replace('_', '\\_', $zenxTable) . "'")->RecordCount() > 0) {
        return $values; // zenX Shipping store, no owner tags: promise nothing.
    }
    $table = defined('TABLE_ADVANCED_SHIPPER_METHOD_CUSTOM_PRODUCT_FIELD_VALUES')
        ? TABLE_ADVANCED_SHIPPER_METHOD_CUSTOM_PRODUCT_FIELD_VALUES
        : $prefix . 'advshipper_method_custom_product_field_values';
    if ($db->Execute("SHOW TABLES LIKE '" . $table . "'")->RecordCount() > 0) {
        $r = $db->Execute("SELECT field_value FROM " . $table . " WHERE method = 1");
        while (!$r->EOF) {
            $values[strtolower(trim((string)$r->fields['field_value']))] = true;
            $r->MoveNext();
        }
    }
    return $values;
}

/**
 * zenX Shipping's own free-shipping switch, when that module is present:
 * true/false when its setting is defined, null when it is not installed.
 * Its threshold likewise overrides the template amount when set, so the
 * product page never promises at an amount checkout would not honour.
 */
function zenx_fs_zenx_shipping_free_rule() {
    if (!defined('MODULE_SHIPPING_ZENXSHIPPING_FREE_SHIPPING')) return null;
    $v = strtolower(trim((string)MODULE_SHIPPING_ZENXSHIPPING_FREE_SHIPPING));
    return in_array($v, ['1', 'true', 'yes', 'on'], true);
}
function zenx_fs_effective_threshold() {
    if (defined('MODULE_SHIPPING_ZENXSHIPPING_FREE_THRESHOLD')
        && is_numeric(MODULE_SHIPPING_ZENXSHIPPING_FREE_THRESHOLD)
        && (float)MODULE_SHIPPING_ZENXSHIPPING_FREE_THRESHOLD > 0) {
        return (float)MODULE_SHIPPING_ZENXSHIPPING_FREE_THRESHOLD;
    }
    return zenx_free_shipping_threshold();
}

/** Ancestor category ids (itself first), internal so no helper dependency. */
function zenx_fs_category_ancestors($cat_id) {
    static $cache = [];
    global $db;
    $cat_id = (int)$cat_id;
    if ($cat_id <= 0 || empty($db)) return [];
    if (isset($cache[$cat_id])) return $cache[$cat_id];
    $ids = []; $cur = $cat_id; $guard = 0;
    while ($cur > 0 && $guard++ < 12) {
        $ids[] = $cur;
        $r = $db->Execute("SELECT parent_id FROM " . TABLE_CATEGORIES
            . " WHERE categories_id = " . (int)$cur . " LIMIT 1");
        if ($r->EOF) break;
        $cur = (int)$r->fields['parent_id'];
    }
    return $cache[$cat_id] = $ids;
}

/**
 * Raw calculator mode from categories_description (nearest ancestor with a
 * mode 1-6), ignoring the template calculator display setting: turning the
 * calculator display off must not make thinset/flooring look free-shippable.
 */
function zenx_fs_raw_calculator_mode($master_cat_id) {
    global $db;
    $ancestors = zenx_fs_category_ancestors($master_cat_id);
    if (!$ancestors || empty($db)) return 0;
    if (function_exists('zenx_has_column') ? !zenx_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')
        : $db->Execute("SHOW COLUMNS FROM " . TABLE_CATEGORIES_DESCRIPTION . " LIKE 'calculator_mode'")->EOF) return 0;
    $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
    $r = $db->Execute("SELECT categories_id, calculator_mode FROM "
        . TABLE_CATEGORIES_DESCRIPTION
        . " WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")"
        . " AND language_id = " . $language_id);
    $modes = [];
    while (!$r->EOF) {
        $modes[(int)$r->fields['categories_id']] = (int)$r->fields['calculator_mode'];
        $r->MoveNext();
    }
    foreach ($ancestors as $cat_id) {
        $mode = $modes[$cat_id] ?? 0;
        if ($mode >= 1 && $mode <= 6) return $mode;
    }
    return 0;
}

/**
 * Fresh safety fields for a product id. Columns are checked first so a
 * missing optional column (e.g. MAP on an older schema) cannot fatal.
 */
function zenx_fs_fetch_row($products_id) {
    static $columns = null;
    global $db;
    $products_id = (int)$products_id;
    if ($products_id <= 0 || empty($db)) return null;
    if ($columns === null) {
        $columns = [];
        $r = $db->Execute("SHOW COLUMNS FROM " . TABLE_PRODUCTS);
        while (!$r->EOF) { $columns[$r->fields['Field']] = true; $r->MoveNext(); }
    }
    $want = ['products_id', 'products_status', 'products_price', 'product_is_call',
        'product_is_free', 'product_is_always_free_shipping', 'Shipping',
        'ships_from_vendor', 'master_categories_id', 'map_enabled', 'map_price',
        'products_virtual', 'products_quantity_order_min', 'products_length'];
    $select = [];
    foreach ($want as $col) {
        $select[] = isset($columns[$col]) ? 'p.' . $col : "'' AS " . $col;
    }
    $r = $db->Execute("SELECT " . implode(', ', $select)
        . ", s.specials_new_products_price FROM " . TABLE_PRODUCTS . " p"
        . " LEFT JOIN " . TABLE_SPECIALS . " s ON s.products_id = p.products_id AND s.status = 1"
        . " WHERE p.products_id = " . $products_id . " LIMIT 1");
    return $r->EOF ? null : $r->fields;
}

/**
 * Decide the message for a product row (e.g. $zenx_p) or a bare products_id.
 * A row carrying products_id is re-fetched so safety fields the buy box did
 * not select (status, ships_from_vendor, always-free flag) are authoritative.
 * $calc_mode is the template's displayed calculator mode when known; the raw
 * category mode is always checked as well.
 *
 * Returns ['show' => bool, 'kind' => 'free'|'upsell'|null,
 *          'reason' => string, 'price' => float, 'threshold' => float].
 * Price is the unit actual price; quantity/order-minimum never multiply in
 * (live semantics).
 */
function zenx_free_shipping_state($row_or_id, $calc_mode = null) {
    $threshold = zenx_fs_effective_threshold();
    $hide = static function ($reason, $price = 0.0) use ($threshold) {
        return ['show' => false, 'kind' => null, 'reason' => $reason,
            'price' => (float)$price, 'threshold' => $threshold];
    };

    $row = null;
    if (is_array($row_or_id)) {
        $row = $row_or_id;
        if (!empty($row['products_id'])) {
            $fresh = zenx_fs_fetch_row((int)$row['products_id']);
            if ($fresh === null) return $hide('not_found');
            $row = array_merge($row, $fresh);
        }
    } elseif (is_numeric($row_or_id)) {
        $row = zenx_fs_fetch_row((int)$row_or_id);
        if ($row === null) return $hide('not_found');
    }
    if (!is_array($row) || $row === []) return $hide('not_found');

    $pid = (int)($row['products_id'] ?? 0);
    $base_price = (float)($row['products_price'] ?? 0);
    $special = isset($row['specials_new_products_price'])
        && $row['specials_new_products_price'] !== null
        && (float)$row['specials_new_products_price'] > 0
        && (float)$row['specials_new_products_price'] < $base_price
        ? (float)$row['specials_new_products_price'] : null;
    $price = $special !== null ? $special : $base_price;
    if ($pid > 0 && function_exists('zen_get_products_actual_price')) {
        $actual = (float)zen_get_products_actual_price($pid);
        if ($actual > 0) $price = $actual;
    }

    if (isset($row['products_status']) && (string)$row['products_status'] !== ''
        && (int)$row['products_status'] !== 1) {
        return $hide('inactive', $price);
    }
    $is_cfp = function_exists('zenx_is_cfp') ? zenx_is_cfp($row)
        : ((int)($row['product_is_call'] ?? 0) === 1
            || ($base_price <= 0 && (int)($row['product_is_free'] ?? 0) !== 1));
    if ($is_cfp) return $hide('call_for_price', $price);
    if ($price <= 0) return $hide('no_price', $price);
    $is_map = function_exists('zenx_is_map') ? zenx_is_map($row)
        : (int)($row['map_enabled'] ?? 0) === 1;
    if ($is_map) return $hide('map', $price);

    $always_free = (int)($row['product_is_always_free_shipping'] ?? 0);
    if ($always_free === 3) return $hide('never_free_status_3', $price);

    $shipping = (string)($row['Shipping'] ?? '');
    // ships_from_vendor alone does not hide: vendor-shipped eligible tools
    // count toward free-over-$100. Only a literal DropShips Shipping value
    // (flooring-style) hides here; flooring/calculator switches below too.
    if (function_exists('zenx_is_dropship_value') && zenx_is_dropship_value($shipping)) {
        return $hide('dropships', $price);
    }

    $master = (int)($row['master_categories_id'] ?? 0);
    $mode = (int)($calc_mode ?? 0);
    if ($mode < 1 || $mode > 6) $mode = zenx_fs_raw_calculator_mode($master);
    if ($mode >= 1 && $mode <= 6) return $hide('calculator_mode_' . $mode, $price);
    $excluded = function_exists('zenx_tpl_setting')
        ? array_filter(array_map('intval', explode(',', (string)zenx_tpl_setting('ZENX_TPL_NO_FREE_SHIP_CATEGORIES', '')))) : [];
    if (array_intersect($excluded, zenx_fs_category_ancestors($master))) {
        return $hide('excluded_category', $price);
    }

    // zenX Shipping's free rule switched off: promise nothing (an
    // always-free product still ships free by its own flag).
    if ($always_free !== 1 && zenx_fs_zenx_shipping_free_rule() === false) {
        return $hide('zenx_shipping_free_rule_off', $price);
    }
    // A freight tag never ships free under zenX Shipping's free rule,
    // even if the owner listed it by mistake.
    if ($always_free !== 1 && stripos($shipping, 'freight') !== false) {
        return $hide('freight_tag', $price);
    }
    // Longer than zenX Shipping's free-shipping limit: no promise.
    if ($always_free !== 1 && defined('MODULE_SHIPPING_ZENXSHIPPING_FREE_MAX_LENGTH')
        && is_numeric(MODULE_SHIPPING_ZENXSHIPPING_FREE_MAX_LENGTH)
        && (float)MODULE_SHIPPING_ZENXSHIPPING_FREE_MAX_LENGTH > 0
        && isset($row['products_length']) && is_numeric($row['products_length'])
        && (float)$row['products_length'] > (float)MODULE_SHIPPING_ZENXSHIPPING_FREE_MAX_LENGTH) {
        return $hide('over_free_max_length', $price);
    }
    // Cart eligibility: always-free status 1, or an owner-named free tag
    // (case-insensitive, exactly as the cart and shipping module match it).
    $eligible_values = zenx_free_shipping_eligible_values();
    if ($always_free !== 1 && !isset($eligible_values[strtolower(trim($shipping))])) {
        return $hide('shipping_not_eligible', $price);
    }

    if ($always_free !== 1 && $threshold <= 0) return $hide('threshold_off', $price);
    // zenX Shipping's rule needs MORE than the threshold, so exactly the
    // threshold amount is not yet free there; other setups use >=.
    $over = zenx_fs_zenx_shipping_free_rule() !== null
        ? $price > $threshold : $price >= $threshold;
    $kind = ($always_free === 1 || $over) ? 'free' : 'upsell';
    return ['show' => true, 'kind' => $kind,
        'reason' => $always_free === 1 ? 'always_free_status_1'
            : ($kind === 'free' ? 'price_at_or_over_threshold' : 'price_under_threshold'),
        'price' => $price, 'threshold' => $threshold];
}

/**
 * Buy-box HTML, or '' when the message must not show. Bootstrap classes only
 * (no template CSS dependency); parent may restyle .zenx-free-shipping-message.
 * Ids match the live block (freeShippingOver / freeShippingUnder). The live
 * icon images are not in this template, so an inline SVG truck is used.
 */
function zenx_free_shipping_message_html($row_or_id, $calc_mode = null) {
    $state = zenx_free_shipping_state($row_or_id, $calc_mode);
    if (!$state['show']) return '';
    $free = $state['kind'] === 'free';
    // "May qualify": free shipping at checkout also depends on everything
    // else in the same shipment, which a product page cannot know.
    $amount = function_exists('zenx_money')
        ? preg_replace('/[.,]00(?!\d)/', '', zenx_money($state['threshold']))
        : '$' . number_format($state['threshold'], 2);
    $strict = zenx_fs_zenx_shipping_free_rule() !== null;
    $text = $free
        ? 'This product may qualify for FREE shipping!'
        : 'Spend ' . ($strict ? 'more than ' : '') . $amount
          . ($strict ? '' : ' or more')
          . ' and this product may qualify for free shipping!';
    $icon = '<svg class="zenx-free-shipping-icon" width="18" height="18" viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"'
        . ' stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/>'
        . '<circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>';
    return '<div id="' . ($free ? 'freeShippingOver' : 'freeShippingUnder') . '"'
        . ' class="zenx-free-shipping-message zenx-free-shipping-message--' . $state['kind']
        . ' alert ' . ($free ? 'alert-success' : 'alert-info')
        . ' d-flex align-items-center gap-2 py-2 px-3 small fw-semibold" role="status">'
        . $icon . '<span>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span></div>';
}
