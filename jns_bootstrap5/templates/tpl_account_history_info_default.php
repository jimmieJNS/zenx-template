<?php
/**
 * Displays information related to a single specific order, both for checkout_success and in account_history_info
 *
 * @copyright Copyright 2003-2025 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: Scott Wilson 2024 Sep 30 Modified in v2.2.0 $
 */
?>

<?php
// ----- zenX Print Invoice (catalog invoice print / save-as-PDF view) -----
// Security: this template only renders after account_history_info/header_php.php
// has verified the visitor is logged in AND the order belongs to that customer
// (Customer::isSameAsLoggedIn), so an invoice can never show another customer's order.
if (($_GET['action'] ?? '') === 'print_invoice' && $current_page != FILENAME_CHECKOUT_SUCCESS) {
    $jns_inv_e = static function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    $jns_inv_store = function_exists('jns_store_name') ? jns_store_name() : (defined('STORE_NAME') ? STORE_NAME : 'Our Store');
    $jns_inv_addr = function_exists('jns_tpl_setting') ? trim((string)jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')) : '';
    $jns_inv_phone = function_exists('jns_store_phone') ? jns_store_phone() : '';
    $jns_inv_status = '';
    if (!empty($order->statuses)) {
        $jns_last_status = end($order->statuses);
        $jns_inv_status = (string)($jns_last_status['orders_status_name'] ?? '');
    }
    $jns_inv_order_id = (int)($_GET['order_id'] ?? ($order->info['order_id'] ?? 0));
?>
<style>
.jns-invoice{max-width:900px;margin:0 auto;background:#fff;color:#111;border:1px solid #dee2e6;border-radius:12px;padding:2rem}
.jns-invoice h1{font-size:1.75rem;margin:0}
.jns-invoice table{width:100%;border-collapse:collapse}
.jns-invoice th,.jns-invoice td{padding:.55rem .65rem;border-bottom:1px solid #e5e7eb;vertical-align:top}
.jns-invoice .num{text-align:right;white-space:nowrap}
.jns-invoice .totals td{border-bottom:0}
@media print{
  .jns-utility-bar,.jns-topbar,.jns-header,.jns-nav,.jns-footer,.jns-breadcrumb,.jns-page-loader,.jns-back-to-top,.jns-cookie-notice,.jns-invoice-actions{display:none!important}
  #jnsMain{padding:0!important;max-width:none!important}
  .jns-invoice{border:0;border-radius:0;padding:0;max-width:none}
  body{background:#fff!important}
}
</style>
<div class="jns-invoice-actions d-flex gap-2 flex-wrap mb-3" style="max-width:900px;margin:0 auto">
  <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
  <a class="btn btn-outline-secondary" href="<?php echo zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id=' . $jns_inv_order_id, 'SSL'); ?>">Back to Order</a>
  <a class="btn btn-outline-secondary" href="<?php echo zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'); ?>">All Orders</a>
</div>
<div class="jns-invoice" id="jnsPrintInvoice">
  <div class="d-flex justify-content-between flex-wrap gap-3 border-bottom pb-3 mb-3">
    <div>
      <h1><?php echo $jns_inv_e($jns_inv_store); ?></h1>
      <?php if ($jns_inv_addr !== '') { ?><div><?php echo $jns_inv_e($jns_inv_addr); ?></div><?php } ?>
      <?php if ($jns_inv_phone !== '') { ?><div><?php echo $jns_inv_e($jns_inv_phone); ?></div><?php } ?>
    </div>
    <div class="text-md-end">
      <div class="h3 mb-1">Invoice</div>
      <div><strong>Order #<?php echo $jns_inv_order_id; ?></strong></div>
      <div><?php echo $jns_inv_e(zen_date_long($order->info['date_purchased'])); ?></div>
      <?php if ($jns_inv_status !== '') { ?><div>Status: <?php echo $jns_inv_e($jns_inv_status); ?></div><?php } ?>
    </div>
  </div>
  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <h2 class="h6 text-uppercase">Billing Address</h2>
      <address class="mb-0"><?php echo zen_address_format($order->billing['format_id'], $order->billing, 1, ' ', '<br>'); ?></address>
      <?php if (!empty($order->customer['email_address'])) { ?><div><?php echo $jns_inv_e($order->customer['email_address']); ?></div><?php } ?>
      <?php if (!empty($order->customer['telephone'])) { ?><div><?php echo $jns_inv_e($order->customer['telephone']); ?></div><?php } ?>
    </div>
    <div class="col-md-6">
      <h2 class="h6 text-uppercase">Delivery Address</h2>
      <?php if (!empty($order->delivery['format_id'])) { ?>
      <address class="mb-0"><?php echo zen_address_format($order->delivery['format_id'], $order->delivery, 1, ' ', '<br>'); ?></address>
      <?php } else { ?><div>Same as billing / pickup</div><?php } ?>
    </div>
  </div>
  <table aria-label="Invoice items">
    <thead><tr><th>Qty</th><th>Product</th><th class="num">Unit Price</th><th class="num">Total</th></tr></thead>
    <tbody>
<?php foreach ($order->products as $op) {
    $jns_unit = zen_round(zen_add_tax($op['final_price'], $op['tax']), $currencies->get_decimal_places($order->info['currency']));
    $jns_line = $jns_unit * $op['qty'];
?>
      <tr>
        <td><?php echo $jns_inv_e($op['qty']); ?></td>
        <td>
          <strong><?php echo $jns_inv_e($op['name']); ?></strong>
          <?php if (!empty($op['model'])) { ?><div class="small text-muted">Model: <?php echo $jns_inv_e($op['model']); ?></div><?php } ?>
          <?php if (!empty($op['attributes'])) { ?><ul class="mb-0 small"><?php foreach ($op['attributes'] as $attr) { ?><li><?php echo $jns_inv_e($attr['option']); ?>: <?php echo $jns_inv_e($attr['value']); ?></li><?php } ?></ul><?php } ?>
        </td>
        <td class="num"><?php echo $currencies->format($jns_unit, true, $order->info['currency'], $order->info['currency_value']); ?></td>
        <td class="num"><?php echo $currencies->format($jns_line, true, $order->info['currency'], $order->info['currency_value']); ?></td>
      </tr>
<?php } ?>
    </tbody>
  </table>
  <div class="row mt-3">
    <div class="col-md-6">
      <?php if (!empty($order->info['payment_method'])) { ?><div><strong>Payment Method:</strong> <?php echo $jns_inv_e(strip_tags((string)$order->info['payment_method'])); ?></div><?php } ?>
      <?php if (!empty($order->info['shipping_method'])) { ?><div><strong>Shipping Method:</strong> <?php echo $jns_inv_e(strip_tags((string)$order->info['shipping_method'])); ?></div><?php } ?>
    </div>
    <div class="col-md-6">
      <table class="totals" aria-label="Invoice totals">
<?php foreach ($order->totals as $ot) { ?>
        <tr><td class="num"><?php echo $jns_inv_e(strip_tags((string)$ot['title'])); ?></td><td class="num"><strong><?php echo $jns_inv_e(strip_tags((string)$ot['text'])); ?></strong></td></tr>
<?php } ?>
      </table>
    </div>
  </div>
  <div class="border-top mt-4 pt-3 small text-muted">Thank you for your business. Questions about this invoice? <?php if ($jns_inv_phone !== '') { ?>Call <?php echo $jns_inv_e($jns_inv_phone); ?>.<?php } ?></div>
</div>
<?php
    return;
}
if ($current_page != FILENAME_CHECKOUT_SUCCESS) {
?>
<div class="d-flex justify-content-end mb-3 d-print-none">
  <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="<?php echo zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id=' . (int)($_GET['order_id'] ?? 0) . '&action=print_invoice', 'SSL'); ?>">Print Invoice</a>
</div>
<?php } ?>

<div class="centerColumn" id="accountHistInfo">

<div class="forward"><?php echo HEADING_ORDER_DATE . ' ' . zen_date_long($order->info['date_purchased']); ?></div>
<br class="clearBoth">

<?php if ($current_page != FILENAME_CHECKOUT_SUCCESS) { ?>
<h2 id="orderHistoryDetailedOrder"><?php echo HEADING_TITLE . ORDER_HEADING_DIVIDER . sprintf(HEADING_ORDER_NUMBER, zen_output_string_protected($_GET['order_id'])); ?></h2>

<?php }

$extra_headings = [];
$zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_HEADING', $order, $extra_headings);
?>

<table id="orderHistoryHeading">
    <tr class="tableHeading">
        <th scope="col" id="myAccountQuantity"><?php echo HEADING_QUANTITY; ?></th>
        <th scope="col" id="myAccountProducts"><?php echo HEADING_PRODUCTS; ?></th>
<?php
  if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) {
?>
        <th scope="col" id="myAccountTax"><?php echo HEADING_TAX; ?></th>
<?php
 }
?>
        <th scope="col" id="myAccountTotal"><?php echo HEADING_TOTAL; ?></th>
<?php
  if (is_array($extra_headings)) {
    foreach ($extra_headings as $heading_info) {
?>
        <th scope="col"<?php echo empty($heading_info['params']) ? '' : " {$heading_info['params']}" ?>><?php echo $heading_info['text']; ?></th>
<?php
    }
  }
?>
    </tr>
<?php
  foreach($order->products as $op) {
    $extra_data = [];
    $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_DATA', [ 'order' => $order, 'orders_product' => $op ], $extra_data);
  ?>
    <tr>
        <td class="accountQuantityDisplay"><?php echo $op['qty'] . CART_QUANTITY_SUFFIX; ?></td>
        <td class="accountProductDisplay">
<a href="<?php echo zen_href_link(zen_get_info_page($op['id']), 'products_id=' . $op['id']); ?>"><?php echo $op['name']; ?></a>
<?php
    if (isset($op['attributes']) && !empty($op['attributes'])) {
      echo '<ul class="orderAttribsList">';
      foreach($op['attributes'] as $attr) {
        echo '<li>' . $attr['option'] . TEXT_OPTION_DIVIDER . nl2br(zen_output_string_protected($attr['value'])) . '</li>';
      }
        echo '</ul>';
    }
?>
        </td>
<?php
    if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) {
?>
        <td class="accountTaxDisplay"><?php echo zen_display_tax_value($op['tax']) . '%' ?></td>
<?php
    }
?>
        <td class="accountTotalDisplay">
        <?php
         $ppe = zen_round(zen_add_tax($op['final_price'], $op['tax']), $currencies->get_decimal_places($order->info['currency']));
         $ppt = $ppe * $op['qty'];
        //        echo $currencies->format(zen_add_tax($op['final_price'], $op['tax']) * $op['qty'], true, $order->info['currency'], $order->info['currency_value']) . ($op['onetime_charges'] != 0 ? '<br>' . $currencies->format(zen_add_tax($op['onetime_charges'], $op['tax']), true, $order->info['currency'], $order->info['currency_value']) : '')
        echo $currencies->format($ppt, true, $order->info['currency'], $order->info['currency_value']) . ($op['onetime_charges'] != 0 ? '<br>' . $currencies->format(zen_add_tax($op['onetime_charges'], $op['tax']), true, $order->info['currency'], $order->info['currency_value']) : '');
        ?></td>
<?php
    if (!empty($extra_data)) {
      foreach ($extra_data as $data_info) {
?>
        <td<?php echo empty($data_info['params']) ? '' : " {$data_info['params']}" ?>><?php echo $data_info['text']; ?></td>
<?php
      }
    }
?>
    </tr>
<?php
  }
?>
</table>
<hr>
<div id="orderTotals">
<?php
  foreach($order->totals as $ot) {
?>
     <div class="amount larger forward"><?php echo $ot['text'] ?></div>
     <div class="lineTitle larger forward"><?php echo $ot['title'] ?></div>
<br class="clearBoth">
<?php
  }
?>

</div>

<?php
/**
 * Used to display any downloads associated with the cutomers account
 */
  if (DOWNLOAD_ENABLED == 'true') require($template->get_template_dir('tpl_modules_downloads.php',DIR_WS_TEMPLATE, $current_page_base,'templates'). '/tpl_modules_downloads.php');
?>

<?php
  $additional_content = false;
  $zco_notifier->notify('NOTIFY_INVOICE_ADDITIONAL_DATA_MIDDLE', $order, $additional_content);
    if ($additional_content !== false) {
?>
    <table class="table">
        <tr><td class="main additional_data" colspan="2"><?php echo $additional_content; ?></td></tr>
    </table>
<?php
    }
?>

<?php
/**
 * Used to loop thru and display order status information
 */
if (!empty($order->statuses)) {
?>
<h2 id="orderHistoryStatus"><?php echo HEADING_ORDER_HISTORY; ?></h2>
<table id="myAccountOrdersStatus">
    <tr class="tableHeading">
        <th scope="col" id="myAccountStatusDate"><?php echo TABLE_HEADING_STATUS_DATE; ?></th>
        <th scope="col" id="myAccountStatus"><?php echo TABLE_HEADING_STATUS_ORDER_STATUS; ?></th>
<?php
    $extra_headings = [];
    $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_OSH_HEADINGS', $order, $extra_headings);
    foreach ($extra_headings as $next_heading) {
?>
        <th scope="col"><?= $next_heading ?></th>
<?php
    }
?>
        <th scope="col" id="myAccountStatusComments"><?php echo TABLE_HEADING_STATUS_COMMENTS; ?></th>
    </tr>
<?php
    // -----
    // The *first* comment, made by the customer, is 'protected' from using HTML taga; all others are
    // made by the admin or a 'known' entity and HTML is allowed.
    //
    $protected = true;
    foreach ($order->statuses as $statuses) {
?>
    <tr>
        <td><?php echo zen_date_short($statuses['date_added']); ?></td>
        <td><?php echo $statuses['orders_status_name']; ?></td>
<?php
        $extra_data = [];
        $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_OSH_DATA', $statuses, $extra_data);
        foreach ($extra_data as $next_data) {
            if ($protected === true) {
                $next_data = zen_output_string_protected($next_data);
            }
?>
        <td><?= $next_data ?></td>
<?php
        }
?>
        <td>
<?php
        if (!empty($statuses['comments'])) {
           echo nl2br(zen_output_string($statuses['comments'], false, $protected));
        }
?>
       </td>
    </tr>
<?php
        $protected = false;
    }
?>
</table>
<?php
}
?>

<hr>
<div id="myAccountShipInfo" class="floatingBox back">
<?php
  if (!empty($order->delivery['format_id'])) {
?>
<h3><?php echo HEADING_DELIVERY_ADDRESS; ?></h3>
<address><?php echo zen_address_format($order->delivery['format_id'], $order->delivery, 1, ' ', '<br>'); ?></address>
<?php
  }
?>

<?php
    if (!empty($order->info['shipping_method'])) {
?>
<h4><?php echo HEADING_SHIPPING_METHOD; ?></h4>
<div><?php echo $order->info['shipping_method']; ?></div>
<?php } else { ?>
<div><?php echo TEXT_MISSING_SHIPPING_INFO; ?></div>
<?php
    }
?>
</div>

<div id="myAccountPaymentInfo" class="floatingBox forward">
<h3><?php echo HEADING_BILLING_ADDRESS; ?></h3>
<address><?php echo zen_address_format($order->billing['format_id'], $order->billing, 1, ' ', '<br>'); ?></address>

<h4><?php echo HEADING_PAYMENT_METHOD; ?></h4>
<div><?php echo $order->info['payment_method']; ?></div>
</div>
<br class="clearBoth">
<?php
// ----- Flexible Returns Authorization (RMA) -----
if (defined('FILENAME_RETURNS') && defined('ORDER_STATUS_COMPARE')) {
    $jns_rma_order_id = (int)($_GET['order_id'] ?? 0);
    $jns_shipped_date = '';
    if (!empty($order->statuses)) {
        foreach ($order->statuses as $jns_status) {
            if ((int)$jns_status['orders_status_id'] === (int)ORDER_STATUS_COMPARE) {
                $jns_shipped_date = substr((string)$jns_status['date_added'], 0, 10);
            }
        }
    }
    $jns_grace_cutoff = date('Y-m-d', strtotime('-' . (int)(defined('RETURN_GRACE_PERIOD') ? RETURN_GRACE_PERIOD : 30) . ' days'));
    if ($jns_shipped_date !== '' && $jns_shipped_date <= $jns_grace_cutoff) {
        echo '<div class="alert alert-warning" id="returnSuccess">' . TEXT_RETURN_GRACE_PERIOD_EXPIRED . '</div>';
    } elseif (defined('DEFINE_BUTTON_LINK') && DEFINE_BUTTON_LINK === '0') {
        echo '<div class="rmaRequestButton"><h4>' . TEXT_ACCOUNT_INFO_RETURNS_BUTTON_HEADER . '</h4><a class="btn btn-primary" href="'
            . zen_href_link(FILENAME_RETURNS, (isset($_GET['page']) ? 'page=' . (int)$_GET['page'] . '&' : '') . 'order_id=' . $jns_rma_order_id, 'SSL')
            . '">' . BUTTON_SUBMIT_ALT . '</a></div>';
    } else {
        echo '<div class="rmaRequestButton"><h4>' . TEXT_ACCOUNT_INFO_RETURNS_TEXT_LINK_HEADER . '</h4>'
            . (defined('TEXT_DEFINE_BUTTON_LINK') ? TEXT_DEFINE_BUTTON_LINK : '') . '&nbsp;&nbsp;<a href="'
            . zen_href_link(FILENAME_RETURNS, (isset($_GET['page']) ? 'page=' . (int)$_GET['page'] . '&' : '') . 'order_id=' . $jns_rma_order_id, 'SSL')
            . '">' . TEXT_DEFINE_BUTTON_LINK2 . '</a>' . TEXT_DEFINE_BUTTON_LINK3 . '</div>';
    }
}
?>
</div>
