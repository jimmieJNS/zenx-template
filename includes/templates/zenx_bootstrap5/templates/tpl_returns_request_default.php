<?php
/**
 * Returns order-lookup template — Bootstrap 5.
 * Adapted from Flexible Return Authorization (RMA) by divavocals
 * (with rbarbour), itself based on the original Returns Authorization
 * by Clyde Jones. Original plugin: Zen Cart Plugin Library #1692.
 * Ported from the store's previous template tpl_returns_request_default.php (RA v1.6a):
 * guest login form, order lookup by number + email, order summary
 * with status history (incl. tracking IDs), and the RMA link/button
 * gated by the return grace period.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn" id="accountHistInfo">
<h1 id="orderHistoryHeading"><?php echo HEADING_TITLE; ?></h1>

<?php if (empty($order)) { ?>
<p><?php echo TEXT_RETURN_REQUEST_INTRO; ?></p>

<?php echo zen_draw_form('login', zen_href_link(FILENAME_LOGIN, 'action=process', 'SSL'), 'post', 'id="loginForm"'); ?>
<fieldset>
<legend><?php echo HEADING_RETURNING_CUSTOMER; ?></legend>
<div class="mb-3">
<label class="inputLabel form-label" for="login-email-address"><?php echo ENTRY_EMAIL_ADDRESS; ?></label>
<?php echo zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="login-email-address" class="form-control" autocomplete="email"'); ?>
</div>
<div class="mb-3">
<label class="inputLabel form-label" for="login-password"><?php echo ENTRY_PASSWORD; ?></label>
<?php echo zen_draw_password_field('password', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_password') . ' id="login-password" class="form-control" autocomplete="current-password"'); ?>
</div>
</fieldset>
<div class="buttonRow forward"><?php echo zen_image_submit(BUTTON_IMAGE_LOGIN, BUTTON_LOGIN_ALT); ?></div>
<div class="buttonRow back important"><?php echo '<a href="' . zen_href_link(FILENAME_PASSWORD_FORGOTTEN, '', 'SSL') . '">' . TEXT_PASSWORD_FORGOTTEN . '</a>'; ?></div>
</form>
<br class="clearBoth">
<?php } ?>

<?php if (!empty($order)) { ?>
<h2 id="orderHistoryDetailedOrder"><?php echo SUB_HEADING_TITLE . ORDER_HEADING_DIVIDER . sprintf(HEADING_ORDER_NUMBER, $lookup_order_id); ?></h2>
<div class="forward"><?php echo HEADING_ORDER_DATE . ' ' . zen_date_long($order->info['date_purchased']); ?></div>
<br class="clearBoth">
<table class="table" summary="Itemized listing of previous order, includes number ordered, items and prices">
  <tr class="tableHeading">
    <th scope="col" id="myAccountQuantity"><?php echo HEADING_QUANTITY; ?></th>
    <th scope="col" id="myAccountProducts"><?php echo HEADING_PRODUCTS; ?></th>
    <?php if (sizeof($order->info['tax_groups']) > 1) { ?>
    <th scope="col" id="myAccountTax"><?php echo HEADING_TAX; ?></th>
    <?php } ?>
    <th scope="col" id="myAccountTotal"><?php echo HEADING_TOTAL; ?></th>
  </tr>
  <?php for ($i = 0, $n = sizeof($order->products); $i < $n; $i++) { ?>
  <tr>
    <td class="accountQuantityDisplay"><?php echo $order->products[$i]['qty'] . QUANTITY_SUFFIX; ?></td>
    <td class="accountProductDisplay"><?php echo zen_output_string_protected($order->products[$i]['name']);
        if (!empty($order->products[$i]['attributes'])) {
            echo '<ul id="orderAttribsList">';
            foreach ($order->products[$i]['attributes'] as $attribute) {
                echo '<li>' . zen_output_string_protected($attribute['option']) . TEXT_OPTION_DIVIDER . nl2br(zen_output_string_protected($attribute['value'])) . '</li>';
            }
            echo '</ul>';
        } ?>
    </td>
    <?php if (sizeof($order->info['tax_groups']) > 1) { ?>
    <td class="accountTaxDisplay"><?php echo zen_display_tax_value($order->products[$i]['tax']) . '%'; ?></td>
    <?php } ?>
    <td class="accountTotalDisplay"><?php echo $currencies->format(zen_add_tax($order->products[$i]['final_price'], $order->products[$i]['tax']) * $order->products[$i]['qty'], true, $order->info['currency'], $order->info['currency_value']) . ($order->products[$i]['onetime_charges'] != 0 ? '<br>' . $currencies->format(zen_add_tax($order->products[$i]['onetime_charges'], $order->products[$i]['tax']), true, $order->info['currency'], $order->info['currency_value']) : ''); ?></td>
  </tr>
  <?php } ?>
</table>
<hr>
<div id="orderTotals">
  <?php foreach ($order->totals as $total) { ?>
  <div class="amount larger forward"><?php echo $total['text']; ?></div>
  <div class="lineTitle larger forward"><?php echo $total['title']; ?></div>
  <br class="clearBoth">
  <?php } ?>
</div>

<?php if (!empty($statusArray)) { ?>
<table class="table" id="myAccountOrdersStatus" summary="Table contains the date, order status and any comments regarding the order">
  <caption><h2 id="orderHistoryStatus"><?php echo HEADING_ORDER_HISTORY; ?></h2></caption>
  <tr class="tableHeading">
    <th scope="col" id="myAccountStatusDate"><?php echo TABLE_HEADING_STATUS_DATE; ?></th>
    <th scope="col" id="myAccountStatus"><?php echo TABLE_HEADING_STATUS_ORDER_STATUS; ?></th>
    <th scope="col" id="myAccountStatusComments"><?php echo TABLE_HEADING_STATUS_COMMENTS; ?></th>
  </tr>
  <?php foreach ($statusArray as $statuses) { ?>
  <tr>
    <td><?php echo zen_date_short($statuses['date_added']); ?></td>
    <td><?php echo zen_output_string_protected($statuses['orders_status_name']); ?></td>
    <td><?php
        $comment = empty($statuses['comments']) ? '' : nl2br(zen_output_string_protected($statuses['comments']));
        // Tracking IDs (Ty Package Tracker columns), as on account history.
        for ($t = 1; $t <= 5; $t++) {
            if (!empty($statuses['track_id' . $t]) && defined('CARRIER_NAME_' . $t) && defined('CARRIER_LINK_' . $t)) {
                $track_id = zen_output_string_protected(str_replace(' ', '', $statuses['track_id' . $t]));
                $comment .= ($comment !== '' ? '<br>' : '') . '<b>' . zen_output_string_protected(constant('CARRIER_NAME_' . $t)) . '</b>: <a href="' . zen_output_string_protected(constant('CARRIER_LINK_' . $t)) . $track_id . '" target="_blank" rel="noopener noreferrer">' . $track_id . '</a>';
            }
        }
        if (!empty($statuses['rma_number'])) {
            $comment .= ($comment !== '' ? '<br>' : '') . 'RMA# ' . zen_output_string_protected($statuses['rma_number']);
        }
        echo $comment === '' ? '&nbsp;' : $comment;
    ?></td>
  </tr>
  <?php } ?>
</table>
<?php } ?>

<hr>
<div id="myAccountShipInfo" class="floatingBox back">
  <?php if (zen_not_null($order->info['shipping_method'])) { ?>
  <h4><?php echo HEADING_SHIPPING_METHOD; ?></h4>
  <div><?php echo zen_output_string_protected($order->info['shipping_method']); ?></div>
  <?php } ?>
</div>
<div id="myAccountPaymentInfo" class="floatingBox forward">
  <h4><?php echo HEADING_PAYMENT_METHOD; ?></h4>
  <div><?php echo zen_output_string_protected($order->info['payment_method']); ?></div>
</div>
<br class="clearBoth">

<?php
// RMA link/button, gated by the grace period from the shipped date.
$zenx_shipped_date = '';
foreach ($statusArray as $statuses) {
    if (defined('ORDER_STATUS_COMPARE') && (int)$statuses['orders_status_id'] === (int)ORDER_STATUS_COMPARE) {
        $zenx_shipped_date = substr((string)$statuses['date_added'], 0, 10);
    }
}
$zenx_grace_cutoff = date('Y-m-d', strtotime('-' . (int)(defined('RETURN_GRACE_PERIOD') ? RETURN_GRACE_PERIOD : 30) . ' days'));
if ($zenx_shipped_date !== '' && $zenx_shipped_date <= $zenx_grace_cutoff) {
    echo '<div class="alert alert-warning" id="returnSuccess">' . TEXT_RETURN_GRACE_PERIOD_EXPIRED . '</div>';
} elseif (defined('DEFINE_BUTTON_LINK') && DEFINE_BUTTON_LINK === '0') {
    echo '<div class="rmaRequestButton"><h4>' . TEXT_ACCOUNT_INFO_RETURNS_BUTTON_HEADER . '</h4><a class="btn btn-primary" href="'
        . zen_href_link(FILENAME_RETURNS, 'order_id=' . $lookup_order_id, 'SSL') . '">' . BUTTON_SUBMIT_ALT . '</a></div>';
} else {
    echo '<div class="rmaRequestButton"><h4>' . TEXT_ACCOUNT_INFO_RETURNS_TEXT_LINK_HEADER . '</h4>'
        . (defined('TEXT_DEFINE_BUTTON_LINK') ? TEXT_DEFINE_BUTTON_LINK : '') . '&nbsp;&nbsp;<a href="'
        . zen_href_link(FILENAME_RETURNS, 'order_id=' . $lookup_order_id, 'SSL') . '">'
        . TEXT_DEFINE_BUTTON_LINK2 . '</a>' . TEXT_DEFINE_BUTTON_LINK3 . '</div>';
}
?>
<br class="clearBoth">
<?php } ?>

<?php echo zen_draw_form('rma_request', zen_href_link(FILENAME_RETURNS_REQUEST, '', 'SSL'), 'post') . zen_draw_hidden_field('action', 'process'); ?>
<fieldset>
<legend><?php echo !empty($order) ? HEADING_TITLE_1_ANOTHER : HEADING_TITLE_1; ?></legend>
<?php
if (isset($_POST['action']) && $_POST['action'] === 'process') {
    if ($errorInvalidID) { echo '<div class="alert alert-danger">' . ERROR_INVALID_ORDER . '</div>'; }
    if ($errorInvalidEmail) { echo '<div class="alert alert-danger">' . ERROR_INVALID_EMAIL . '</div>'; }
    if ($errorNoMatch) { echo '<div class="alert alert-danger">' . ERROR_NO_MATCH . '</div>'; }
}
?>
<p><?php echo TEXT_LOOKUP_INSTRUCTIONS; ?></p>
<div class="mb-3">
<label class="inputLabel form-label" for="query_email_address"><?php echo ENTRY_EMAIL; ?></label>
<?php echo zen_draw_input_field('query_email_address', '', 'size="35" id="query_email_address" class="form-control" autocomplete="email"'); ?>
</div>
<div class="mb-3">
<label class="inputLabel form-label" for="order_id"><?php echo ENTRY_ORDER_NUMBER; ?></label>
<?php echo zen_draw_input_field('order_id', '', 'size="20" id="order_id" class="form-control" inputmode="numeric"'); ?>
</div>
<div class="buttonRow forward"><?php echo zen_image_submit(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT); ?></div>
</fieldset>
</form>
</div>
