<?php
/**
 * Page Template
 *
 * Loaded automatically by index.php?main_page=account_history.
 * Displays all customers previous orders
 *
 * @copyright Copyright 2003-2022 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: lat9 2022 Jul 23 Modified in v1.5.8-alpha2 $
 * zenX override: Flexible Returns Authorization intro when
 * action=returns_request, Print Invoice button, and a customer
 * order-history search (product, model, order number, date, status).
 * Search is always scoped to the logged-in customer's own orders.
 */

$jns_order_search = '';
if (isset($_GET['order_search']) && is_scalar($_GET['order_search'])) {
    $jns_order_search = trim((string)preg_replace('/\s+/', ' ', (string)$_GET['order_search']));
    $jns_order_search = substr($jns_order_search, 0, 100);
}
$jns_order_search_terms = $jns_order_search === ''
    ? []
    : array_slice(array_values(array_filter(explode(' ', $jns_order_search))), 0, 6);
$jns_order_search_active = $jns_order_search_terms !== [];
$jns_has_any_orders = !empty($accountHistory);

if ($jns_order_search_active) {
    $jns_customer_id = (int)($_SESSION['customer_id'] ?? 0);
    $jns_is_guest = function_exists('zen_in_guest_checkout') && zen_in_guest_checkout();

    if ($jns_customer_id > 0 && !$jns_is_guest) {
        $jns_language_id = (int)($_SESSION['languages_id'] ?? 1);
        $jns_term_conditions = [];

        foreach ($jns_order_search_terms as $jns_term) {
            $jns_like = "'" . zen_db_input('%' . addcslashes($jns_term, '%_\\') . '%') . "'";
            $jns_term_conditions[] = "(
                CAST(o.orders_id AS CHAR) LIKE $jns_like
                OR DATE_FORMAT(o.date_purchased, '%Y-%m-%d') LIKE $jns_like
                OR DATE_FORMAT(o.date_purchased, '%m/%d/%Y') LIKE $jns_like
                OR DATE_FORMAT(o.date_purchased, '%c/%e/%Y') LIKE $jns_like
                OR DATE_FORMAT(o.date_purchased, '%M %e, %Y') LIKE $jns_like
                OR DATE_FORMAT(o.date_purchased, '%b %e, %Y') LIKE $jns_like
                OR s.orders_status_name LIKE $jns_like
                OR o.delivery_name LIKE $jns_like
                OR o.billing_name LIKE $jns_like
                OR o.payment_method LIKE $jns_like
                OR o.shipping_method LIKE $jns_like
                OR EXISTS (
                    SELECT 1
                      FROM " . TABLE_ORDERS_PRODUCTS . " op
                      LEFT JOIN " . TABLE_ORDERS_PRODUCTS_ATTRIBUTES . " opa
                        ON opa.orders_products_id = op.orders_products_id
                     WHERE op.orders_id = o.orders_id
                       AND (
                           op.products_name LIKE $jns_like
                           OR op.products_model LIKE $jns_like
                           OR opa.products_options_values LIKE $jns_like
                       )
                )
            )";
        }

        $jns_search_sql =
            "SELECT o.orders_id, o.date_purchased, o.delivery_name,
                    o.order_total, o.currency, o.currency_value,
                    o.delivery_country, o.billing_name, o.billing_country,
                    o.orders_status, s.orders_status_name,
                    o.language_code
               FROM " . TABLE_ORDERS . " o
               LEFT JOIN " . TABLE_ORDERS_STATUS . " s
                 ON s.orders_status_id = o.orders_status
                AND s.language_id = " . $jns_language_id . "
              WHERE o.customers_id = " . $jns_customer_id . "
                AND " . implode("\n                AND ", $jns_term_conditions) . "
              ORDER BY o.orders_id DESC";

        $jns_max_rows = defined('MAX_DISPLAY_ORDER_HISTORY') ? (int)MAX_DISPLAY_ORDER_HISTORY : 20;
        if ($jns_max_rows <= 0) {
            $jns_max_rows = 20;
        }

        $history_split = new splitPageResults($jns_search_sql, $jns_max_rows);
        $jns_search_results = $db->Execute($history_split->sql_query);
        $accountHistory = [];

        foreach ($jns_search_results as $jns_result) {
            if (!empty($jns_result['delivery_name'])) {
                $jns_order_type = defined('TEXT_ORDER_SHIPPED_TO') ? TEXT_ORDER_SHIPPED_TO : 'Shipped To:';
                $jns_order_name = $jns_result['delivery_name'];
                $jns_order_country = $jns_result['delivery_country'];
            } else {
                $jns_order_type = defined('TEXT_ORDER_BILLED_TO') ? TEXT_ORDER_BILLED_TO : 'Billed To:';
                $jns_order_name = $jns_result['billing_name'];
                $jns_order_country = $jns_result['billing_country'];
            }

            $jns_products = $db->Execute(
                "SELECT products_name, products_model
                   FROM " . TABLE_ORDERS_PRODUCTS . "
                  WHERE orders_id = " . (int)$jns_result['orders_id'] . "
                  ORDER BY orders_products_id"
            );
            $jns_product_count = 0;
            $jns_matched_items = [];
            foreach ($jns_products as $jns_product) {
                $jns_product_count++;
                foreach ($jns_order_search_terms as $jns_term) {
                    if (stripos((string)$jns_product['products_name'], $jns_term) !== false
                        || stripos((string)$jns_product['products_model'], $jns_term) !== false) {
                        $jns_matched_items[] = [
                            'name' => (string)$jns_product['products_name'],
                            'model' => (string)$jns_product['products_model'],
                        ];
                        break;
                    }
                }
            }

            $accountHistory[] = [
                'orders_id' => (int)$jns_result['orders_id'],
                'date_purchased' => $jns_result['date_purchased'],
                'order_type' => $jns_order_type,
                'order_name' => $jns_order_name,
                'order_country' => $jns_order_country,
                'orders_status_name' => $jns_result['orders_status_name']
                    ?? sprintf(TEXT_UNKNOWN_ORDERS_STATUS_NAME, (int)$jns_result['orders_status']),
                'order_total' => $currencies->format(
                    $jns_result['order_total'],
                    true,
                    $jns_result['currency'],
                    $jns_result['currency_value']
                ),
                'order_total_raw' => $jns_result['order_total'],
                'currency' => $jns_result['currency'],
                'currency_value' => $jns_result['currency_value'],
                'language_code' => $jns_result['language_code'],
                'product_count' => $jns_product_count,
                'matched_items' => $jns_matched_items,
            ];
        }
        $accountHasHistory = !empty($accountHistory);
    } else {
        // Guests / no customer session never search order history.
        $accountHistory = [];
        $accountHasHistory = false;
    }
}
?>
<div class="centerColumn" id="accountHistoryDefault">
<?php if (isset($_GET['action']) && $_GET['action'] === 'returns_request' && defined('TEXT_RETURN_INFO_FROM_RETURNS_REQUEST_PAGE')) { ?>
<div class="alert alert-info"><?php echo TEXT_RETURN_INFO_FROM_RETURNS_REQUEST_PAGE; ?></div>
<?php } ?>

    <h1 id="accountHistoryDefaultHeading"><?php echo HEADING_TITLE; ?></h1>

<?php if ($jns_has_any_orders || $jns_order_search_active) { ?>
    <form method="get" action="<?php echo jns_e(DIR_WS_CATALOG . 'index.php'); ?>" class="card card-body mb-4" role="search" aria-label="Search your orders">
        <input type="hidden" name="main_page" value="<?php echo jns_e(FILENAME_ACCOUNT_HISTORY); ?>">
<?php if (isset($_GET['action']) && $_GET['action'] === 'returns_request') { ?>
        <input type="hidden" name="action" value="returns_request">
<?php } ?>
        <label class="form-label fw-semibold" for="jnsOrderSearch">Search your orders</label>
        <div class="d-flex flex-column flex-sm-row gap-2">
            <input class="form-control" type="search" id="jnsOrderSearch" name="order_search"
                   value="<?php echo jns_e($jns_order_search); ?>" maxlength="100"
                   placeholder="Product, model, order #, date, or status" autocomplete="off">
            <button class="btn btn-primary text-nowrap" type="submit">Search</button>
<?php if ($jns_order_search_active) { ?>
            <a class="btn btn-outline-secondary text-nowrap" href="<?php echo jns_e(zen_href_link(FILENAME_ACCOUNT_HISTORY, (isset($_GET['action']) && $_GET['action'] === 'returns_request' ? 'action=returns_request' : ''), 'SSL')); ?>">Clear</a>
<?php } ?>
        </div>
        <div class="form-text">Search by product name, model number, order number, order date, or order status.</div>
    </form>
<?php } ?>

<?php if ($jns_order_search_active) { ?>
    <p class="text-muted" aria-live="polite">
<?php
    $jns_match_count = isset($history_split->number_of_rows) ? (int)$history_split->number_of_rows : count($accountHistory);
    echo $jns_match_count === 1
        ? '1 order matches'
        : number_format($jns_match_count) . ' orders match';
    echo ' &ldquo;' . jns_e($jns_order_search) . '&rdquo;.';
?>
    </p>
<?php } ?>

<?php
if (!empty($accountHistory)) {
    foreach ($accountHistory as $history) {
?>
    <fieldset class="mb-4">
        <legend><?php echo TEXT_ORDER_NUMBER . (int)$history['orders_id']; ?></legend>
        <div class="notice forward"><?php echo TEXT_ORDER_STATUS . jns_e($history['orders_status_name']); ?></div>
        <br class="clearBoth">
    <div class="d-flex flex-wrap gap-4 mb-2">
        <div class="content back">
            <?php echo '<strong>' . TEXT_ORDER_DATE . '</strong> ' . zen_date_long($history['date_purchased']) . '<br><strong>' . jns_e($history['order_type']) . '</strong> ' . zen_output_string_protected($history['order_name']); ?>
        </div>
        <div class="content">
            <?php echo '<strong>' . TEXT_ORDER_PRODUCTS . '</strong> ' . (int)$history['product_count'] . '<br><strong>' . TEXT_ORDER_COST . '</strong> ' . strip_tags($history['order_total']); ?>
<?php if (!empty($history['matched_items'])) { ?>
            <br><strong>Matching items:</strong>
            <?php
            $jns_shown_items = array_slice($history['matched_items'], 0, 5);
            $jns_item_labels = [];
            foreach ($jns_shown_items as $jns_item) {
                $jns_label = $jns_item['name'];
                if ($jns_item['model'] !== '') {
                    $jns_label .= ' (' . $jns_item['model'] . ')';
                }
                $jns_item_labels[] = jns_e($jns_label);
            }
            echo implode('; ', $jns_item_labels);
            if (count($history['matched_items']) > count($jns_shown_items)) {
                echo '; +' . (count($history['matched_items']) - count($jns_shown_items)) . ' more';
            }
            ?>
<?php } ?>
        </div>
    </div>
        <div class="content forward d-flex gap-2 flex-wrap justify-content-end mt-2">
            <?php echo '<a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="' . zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id=' . (int)$history['orders_id'] . '&action=print_invoice', 'SSL') . '">Print Invoice</a>'; ?>
            <?php echo '<a class="btn btn-outline-secondary btn-sm" href="' . zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, (isset($_GET['page']) ? 'page=' . (int)$_GET['page'] . '&' : '') . 'order_id=' . (int)$history['orders_id'], 'SSL') . '">' . BUTTON_VIEW_SMALL_ALT . '</a>'; ?>
        </div>
        <br class="clearBoth">
    </fieldset>
<?php
    }
?>
    <div class="navSplitPagesLinks forward">
        <?php echo TEXT_RESULT_PAGE . $history_split->display_links($max_display_page_links, zen_get_all_get_params(['page', 'info', 'x', 'y', 'main_page']), $paginateAsUL); ?>
    </div>
    <div class="navSplitPagesResult">
        <?php echo $history_split->display_count(TEXT_DISPLAY_NUMBER_OF_ORDERS); ?>
    </div>
<?php
} elseif ($jns_order_search_active) {
?>
    <div class="alert alert-light border" id="noAcctHistorySearchResults">
        No orders match &ldquo;<?php echo jns_e($jns_order_search); ?>&rdquo;.
        <a href="<?php echo jns_e(zen_href_link(FILENAME_ACCOUNT_HISTORY, (isset($_GET['action']) && $_GET['action'] === 'returns_request' ? 'action=returns_request' : ''), 'SSL')); ?>">Clear search</a>
        to see all of your orders.
    </div>
<?php
} else {
?>
    <div class="centerColumn" id="noAcctHistoryDefault">
        <?php echo TEXT_NO_PURCHASES; ?>
    </div>
<?php
}
?>
    <div class="buttonRow forward">
        <?php echo '<a href="' . zen_href_link(FILENAME_ACCOUNT, '', 'SSL') . '">' . zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) . '</a>'; ?>
    </div>
</div>
