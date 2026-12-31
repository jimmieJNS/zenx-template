<?php
/**
 * zenX — Volume Savings (quantity discount tiers) section.
 *
 * Disjoint helper for the product buy box: the parent template only needs
 * to require this file and echo zenx_volume_savings_html($zenx_pid, $zenx_p)
 * under the price. No CSS of its own (Bootstrap utility classes only).
 *
 * Pricing mirrors Zen Cart core cart pricing exactly
 * (includes/functions/functions_prices.php::zen_get_products_discount_price_qty
 * and includes/classes/shopping_cart.php), without calling that function per
 * threshold: core raises $check_qty to the mixed-discount quantity already
 * in the cart, which would price a low tier at a higher tier's price.
 *
 * Discount types (products.products_discount_type):
 *   1 = percentage off, 2 = actual tier price, 3 = amount off.
 *   products_discount_type_from: 0 = discount from base price,
 *   1 = discount from special/sale price when one exists (types 1 and 3).
 *
 * A tier is only shown when it is meaningful: its price must beat the price
 * the customer actually pays below the first tier (special/sale price when
 * one applies, otherwise base price). That hides, for example, a 4%-off-base
 * tier on a product already on special for more than 4% off — the cart would
 * charge the tier price at that quantity, which is higher than the special.
 * Tiers must also improve on the previous shown tier, have a positive
 * threshold at or above the order minimum, and a positive price.
 *
 * Safety: nothing is rendered when the price itself must not be advertised —
 * MAP (map_enabled), Call for Price (product_is_call, or a zero price on a
 * non-free product), free products, inactive products, priced-by-attribute
 * products with attributes (the cart does not apply quantity discounts to
 * those), and the core hidden-price states (showcase store, login-for-price,
 * customer authorization pending).
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (defined('ZENX_BS5_VOLUME_SAVINGS')) { return; }
define('ZENX_BS5_VOLUME_SAVINGS', true);

/** Escape helper fallback if zenx_helpers.php has not been loaded yet. */
function zenx_volume_savings_e($s) {
    return function_exists('zenx_e') ? zenx_e($s)
        : htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Pure tier computation (no DB), so it can be unit-tested in a CLI harness.
 *
 * @param int   $discount_type  1 percentage, 2 actual price, 3 amount off
 * @param int   $discount_from  0 from base price, 1 from special/sale price
 * @param float $base_price     zen_get_products_base_price()
 * @param float|false $special_price zen_get_products_special_price($id, false)
 * @param float $reference_price price paid below the first tier
 *                               (zen_get_products_actual_price())
 * @param array $rows           [['discount_qty'=>, 'discount_price'=>], ...]
 *                              with discount_price already resolved for
 *                              retail vs wholesale
 * @param float $order_min      products_quantity_order_min
 * @return array tiers, each: qty, price, reference_price, save_percent,
 *               save_per_unit, save_total
 */
function zenx_volume_savings_compute($discount_type, $discount_from, $base_price,
                                    $special_price, $reference_price, $rows, $order_min = 1) {
    $discount_type = (int)$discount_type;
    if (!in_array($discount_type, [1, 2, 3], true)) return [];
    $base_price = (float)$base_price;
    $reference_price = (float)$reference_price;
    if ($base_price <= 0 || $reference_price <= 0) return [];
    $order_min = (float)$order_min;
    if ($order_min <= 0) $order_min = 1;

    // Core basis for types 1 and 3: base price when discounting "from" the
    // base, or when there is no special/sale price; otherwise the
    // special/sale price.
    $has_special = $special_price !== false && $special_price !== null
        && (float)$special_price > 0;
    $basis = ((int)$discount_from === 0 || !$has_special)
        ? $base_price : (float)$special_price;
    if ($basis <= 0) return [];

    // Sort by threshold; for duplicate thresholds keep the lowest price
    // (core picks one row ambiguously, so show the customer-favourable one).
    $by_qty = [];
    foreach ((array)$rows as $row) {
        $qty = (float)($row['discount_qty'] ?? 0);
        $value = (float)($row['discount_price'] ?? 0);
        if ($qty <= 0 || $value <= 0) continue;
        if ($qty < $order_min) continue; // unreachable as a volume threshold
        switch ($discount_type) {
            case 1:
                if ($value >= 100) continue 2;
                $price = $basis - ($basis * ($value / 100));
                break;
            case 2:
                $price = $value;
                break;
            default: // 3, amount off
                $price = $basis - $value;
                break;
        }
        if ($price <= 0) continue;
        $key = (string)$qty;
        if (!isset($by_qty[$key]) || $price < $by_qty[$key]['price']) {
            $by_qty[$key] = ['qty' => $qty, 'price' => $price];
        }
    }
    $tiers = array_values($by_qty);
    usort($tiers, static fn($a, $b) => $a['qty'] <=> $b['qty']);

    $out = [];
    $previous_price = $reference_price;
    foreach ($tiers as $tier) {
        // Only meaningful tiers: must beat both the price paid below the
        // first tier and the previous shown tier. A half-cent tolerance
        // keeps float noise (and sub-cent "savings") off the page.
        if ($tier['price'] >= $previous_price - 0.005) continue;
        $save_per_unit = $reference_price - $tier['price'];
        $out[] = [
            'qty' => $tier['qty'],
            'price' => $tier['price'],
            'reference_price' => $reference_price,
            'save_percent' => ($save_per_unit / $reference_price) * 100,
            'save_per_unit' => $save_per_unit,
            'save_total' => $save_per_unit * $tier['qty'],
        ];
        $previous_price = $tier['price'];
    }
    return $out;
}

/** Core hidden-price states (showcase / login-for-price / authorization). */
function zenx_volume_savings_price_hidden_by_store() {
    if (defined('STORE_STATUS') && (string)STORE_STATUS === '1') return true;
    $logged_in = function_exists('zen_is_logged_in') ? zen_is_logged_in() : false;
    if (defined('CUSTOMERS_APPROVAL')) {
        $approval = (string)CUSTOMERS_APPROVAL;
        if (!$logged_in && in_array($approval, ['1', '2'], true)) return true;
        if ($approval === '3' && defined('TEXT_LOGIN_FOR_PRICE_PRICE_SHOWROOM')
            && TEXT_LOGIN_FOR_PRICE_PRICE_SHOWROOM !== '') return true;
    }
    if (defined('CUSTOMERS_APPROVAL_AUTHORIZATION')) {
        $auth = (string)CUSTOMERS_APPROVAL_AUTHORIZATION;
        if ($auth !== '0' && $auth !== '3' && !$logged_in) return true;
        if ($auth !== '0' && $auth !== '3'
            && (int)($_SESSION['customers_authorization'] ?? 0) > 0) return true;
    }
    if ((int)($_SESSION['customers_authorization'] ?? 0) === 2) return true;
    return false;
}

/**
 * Quantity unit for tier thresholds and per-unit prices. Flooring cart
 * quantities are square feet (calculator modes 1 carpet / 2 hard surface /
 * 6 sheet vinyl), regardless of the template calculator display setting, so
 * the category calculator mode is read directly. Other flooring categories
 * follow the price unit label; everything else is each.
 *
 * @return array [threshold label, price suffix] e.g. ['Sq Ft', '/sq ft'],
 *               ['Sq Yd', '/sq yd'], ['ea', ' ea']
 */
function zenx_volume_savings_unit($row) {
    global $db;
    $master = (int)($row['master_categories_id'] ?? 0);
    if ($master > 0 && !empty($db) && function_exists('zenx_category_ancestors')) {
        $ancestors = zenx_category_ancestors($master);
        if ($ancestors && function_exists('zenx_has_column') && defined('TABLE_CATEGORIES_DESCRIPTION')
            && zenx_has_column(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) {
            $table = defined('TABLE_CATEGORIES_DESCRIPTION')
                ? TABLE_CATEGORIES_DESCRIPTION : 'categories_description';
            $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
            $r = $db->Execute("SELECT categories_id, calculator_mode FROM $table
                WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")
                  AND language_id = $language_id");
            $modes = [];
            while (!$r->EOF) {
                $modes[(int)$r->fields['categories_id']] = (int)$r->fields['calculator_mode'];
                $r->MoveNext();
            }
            foreach ($ancestors as $cat_id) {
                $mode = $modes[$cat_id] ?? 0;
                if (in_array($mode, [1, 2, 6], true)) return ['Sq Ft', '/sq ft'];
                if ($mode >= 3 && $mode <= 5) return ['ea', ' ea'];
            }
        }
    }
    if ($master > 0 && function_exists('zenx_unit_label')) {
        $unit = zenx_unit_label($master);
        if ($unit === '/sq ft') return ['Sq Ft', '/sq ft'];
        if ($unit === '/sq yd') return ['Sq Yd', '/sq yd'];
    }
    return ['ea', ' ea'];
}

/**
 * Meaningful Volume Savings tiers for a product, or [] when none should
 * show. $row is the optional product row already loaded by the template
 * (used for the unit label); discount/pricing fields are always read fresh
 * so an incomplete template row cannot leak a hidden price.
 */
function zenx_volume_savings_tiers($product_id, $row = null) {
    global $db;
    $product_id = (int)$product_id;
    if ($product_id <= 0 || empty($db)) return [];
    if (zenx_volume_savings_price_hidden_by_store()) return [];

    $products_table = defined('TABLE_PRODUCTS') ? TABLE_PRODUCTS : 'products';
    $discount_table = defined('TABLE_PRODUCTS_DISCOUNT_QUANTITY')
        ? TABLE_PRODUCTS_DISCOUNT_QUANTITY : 'products_discount_quantity';
    $mapCols = rtrim(function_exists('zenx_map_cols') ? str_replace('p.', '', zenx_map_cols()) : '0 AS map_enabled, NULL AS map_price,', ',');
    $r = $db->Execute("SELECT products_id, products_price, products_status,
            product_is_call, product_is_free, products_priced_by_attribute,
            products_discount_type, products_discount_type_from,
            products_quantity_order_min, products_tax_class_id,
            master_categories_id, " . $mapCols . "
        FROM $products_table WHERE products_id = $product_id LIMIT 1");
    if ($r->EOF) return [];
    $p = $r->fields;

    if ((int)$p['products_status'] !== 1) return [];
    if (!in_array((int)$p['products_discount_type'], [1, 2, 3], true)) return [];
    // MAP / Call for Price / free: never advertise tier prices either.
    if ((int)($p['map_enabled'] ?? 0) === 1) return [];
    if ((int)$p['product_is_free'] === 1) return [];
    if ((int)$p['product_is_call'] === 1) return [];
    if ((float)$p['products_price'] <= 0) return [];
    // The cart skips quantity discounts for priced-by-attribute products
    // that have attributes, so advertising tiers would be wrong.
    if ((int)$p['products_priced_by_attribute'] === 1
        && function_exists('zen_has_product_attributes')
        && zen_has_product_attributes($product_id, false)) return [];

    $r = $db->Execute("SELECT discount_qty, discount_price, discount_price_w
        FROM $discount_table
        WHERE products_id = $product_id AND discount_qty > 0
        ORDER BY discount_qty ASC");
    $rows = [];
    while (!$r->EOF) {
        $value = function_exists('zen_get_retail_or_wholesale_price')
            ? (float)zen_get_retail_or_wholesale_price(
                $r->fields['discount_price'], (string)$r->fields['discount_price_w'])
            : (float)$r->fields['discount_price'];
        $rows[] = ['discount_qty' => (float)$r->fields['discount_qty'],
                   'discount_price' => $value];
        $r->MoveNext();
    }
    if (!$rows) return [];

    $base_price = function_exists('zen_get_products_base_price')
        ? (float)zen_get_products_base_price($product_id)
        : (float)$p['products_price'];
    $special_price = function_exists('zen_get_products_special_price')
        ? zen_get_products_special_price($product_id, false) : false;
    $reference_price = function_exists('zen_get_products_actual_price')
        ? (float)zen_get_products_actual_price($product_id)
        : (($special_price !== false && (float)$special_price > 0)
            ? (float)$special_price : $base_price);

    $tiers = zenx_volume_savings_compute(
        (int)$p['products_discount_type'],
        (int)$p['products_discount_type_from'],
        $base_price, $special_price, $reference_price, $rows,
        (float)$p['products_quantity_order_min']);
    if (!$tiers) return [];

    $unit_row = is_array($row) && (int)($row['master_categories_id'] ?? 0) > 0
        ? $row : $p;
    [$unit_label, $price_suffix] = zenx_volume_savings_unit($unit_row);
    foreach ($tiers as &$tier) {
        $tier['unit_label'] = $unit_label;
        $tier['price_suffix'] = $price_suffix;
        $tier['tax_class_id'] = (int)$p['products_tax_class_id'];
    }
    unset($tier);
    return $tiers;
}

/** Threshold quantity: 500, 1,524, 1,276.2 (no trailing zeros). */
function zenx_volume_savings_format_qty($qty) {
    $qty = (float)$qty;
    $formatted = number_format($qty, 2, '.', ',');
    return rtrim(rtrim($formatted, '0'), '.');
}

/** Save percent: 10, 4, 70.5 (one decimal only when needed). */
function zenx_volume_savings_format_percent($percent) {
    $formatted = number_format((float)$percent, 1, '.', '');
    return rtrim(rtrim($formatted, '0'), '.');
}

/**
 * Volume Savings section HTML for the buy box, or '' when there is nothing
 * meaningful (or nothing that may be advertised). Example lines:
 *   Buy 500+ Sq Ft: $2.49/sq ft (Save 10% — $138.50 total)
 *   Buy 10+: $11.68 each (Save 5% — $6.15 total)
 */
function zenx_volume_savings_html($product_id, $row = null) {
    global $currencies;
    $tiers = zenx_volume_savings_tiers($product_id, $row);
    if (!$tiers) return '';

    $format_price = static function ($amount, $tax_class_id) use ($currencies) {
        if (!empty($currencies) && method_exists($currencies, 'display_price')) {
            $tax_rate = function_exists('zen_get_tax_rate')
                ? zen_get_tax_rate($tax_class_id) : 0;
            return $currencies->display_price($amount, $tax_rate);
        }
        return '$' . number_format((float)$amount, 2);
    };

    $heading_id = 'zenxVolumeSavingsHeading-' . (int)$product_id;
    $html = '<section class="zenx-volume-savings border-start border-success border-4 ps-3 my-3"'
        . ' aria-labelledby="' . zenx_volume_savings_e($heading_id) . '">'
        . '<h2 id="' . zenx_volume_savings_e($heading_id) . '"'
        . ' class="h6 text-uppercase fw-bold text-muted mb-1">' . zenx_volume_savings_e(function_exists('zenx_label') ? zenx_label('ZENX_TPL_LABEL_VOLUME_SAVINGS', 'Volume Savings') : 'Volume Savings') . '</h2>'
        . '<ul class="list-unstyled mb-0">';
    foreach ($tiers as $tier) {
        $is_each = $tier['unit_label'] === 'ea';
        $threshold_unit = $is_each ? '' : ' ' . $tier['unit_label'];
        $price_suffix = $is_each ? ' each' : $tier['price_suffix'];
        $html .= '<li data-zenx-volume-tier data-qty="'
            . zenx_volume_savings_e(zenx_volume_savings_format_qty($tier['qty'])) . '">'
            . '<strong>Buy ' . zenx_volume_savings_e(zenx_volume_savings_format_qty($tier['qty']))
            . '+' . zenx_volume_savings_e($threshold_unit) . ':</strong> '
            . zenx_volume_savings_e($format_price($tier['price'], $tier['tax_class_id']))
            . zenx_volume_savings_e($price_suffix)
            . ' <span class="text-success">(Save '
            . zenx_volume_savings_e(zenx_volume_savings_format_percent($tier['save_percent']))
            . '% &mdash; '
            . zenx_volume_savings_e($format_price($tier['save_total'], $tier['tax_class_id']))
            . ' total)</span></li>';
    }
    return $html . '</ul></section>';
}
