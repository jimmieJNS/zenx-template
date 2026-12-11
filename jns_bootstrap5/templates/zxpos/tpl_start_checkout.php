<?php
$payment_methods = array(array('id' => 'posinstorecash','text' => 'Cash'),
                        array('id' => 'posinstorezelle','text' => 'Zelle'),
                        array('id' => 'posinstorepayment','text' => 'Check / Other'),
						array('id' => 'moneyorder','text' => 'On Credit'),
                         array('id' => 'posinstorecard','text' => 'Credit Card'));

$orders_statuses = array();
$orders_status = $db->Execute("SELECT orders_status_id, orders_status_name
                               FROM " . TABLE_ORDERS_STATUS . "
                               WHERE language_id = " . (int)$_SESSION['languages_id'] . "
                               ORDER BY orders_status_id");

// only for 1.5.6 or higher, otherwise use block below
foreach ($orders_status as $status) {
    $orders_statuses[] = array(
        'id' => $status['orders_status_id'],
        'text' => $status['orders_status_name'] . ' [' . $status['orders_status_id'] . ']');
}

// some store settings might prevent these values from being set earlier so we check to make sure it's here and reset if needed
if(zen_is_logged_in()) {
    if (empty($_SESSION['sendto']) || empty($_SESSION['billto'])) {
        $check_customer_query = "SELECT customers_id, customers_firstname, customers_lastname, customers_password,
                                    customers_email_address, customers_default_address_id,
                                    customers_authorization, customers_referral
                           FROM " . TABLE_CUSTOMERS . "
                           WHERE customers_id = :customersID";

        $check_customer_query = $db->bindVars($check_customer_query, ':customersID', $_SESSION['customer_id'], 'string');
        $check_customer = $db->Execute($check_customer_query);
        $_SESSION['sendto'] = $_SESSION['billto'] = $_SESSION['customer_default_address_id'] = $check_customer->fields['customers_default_address_id'];
    }

    // added for Store Credit
    $customers_credit = 0;
    if(defined('TABLE_STORE_CREDIT')) {
        $check_query = $db->Execute("select amount from " . TABLE_STORE_CREDIT . " where customers_id = " . (int)$_SESSION['customer_id']);
        if (isset($check_query->fields['amount']) && $check_query->fields['amount'] > 0) {
            $customers_credit = $check_query->fields['amount'];
        }
    }
}

// JNS 2026-12-10: POS store-credit preview — run the REAL order-total
// pipeline (the same modules checkout_process runs) so the preview matches
// the placed order exactly, including fees a subtotal+tax-only estimate
// would miss (e.g. the $21.43 Tariff Fee on the Castleton/blade cart).
// Session flags are saved and restored around the run, so merely opening
// the modal changes nothing: storecredit is forced on for the preview and
// payment is forced to the POS default (Cash) because the fee module keys
// off the payment method and the form defaults to Cash.
$pos_credit_apply = 0;
$pos_credit_remaining = 0;
$pos_order_total = 0;
if (!empty($customers_credit) && isset($_SESSION['cart']) && $_SESSION['cart']->count_contents() > 0) {
    $pos_sc_saved = array_key_exists('storecredit', $_SESSION) ? $_SESSION['storecredit'] : null;
    $pos_pay_saved = array_key_exists('payment', $_SESSION) ? $_SESSION['payment'] : null;
    $_SESSION['storecredit'] = '1';
    $_SESSION['payment'] = 'posinstorecash';
    // The order/order_total classes are not loaded in the ajax context
    // (checkout_process requires them); load them here. The order-total
    // modules read the GLOBAL $order, so assign to it (saved/restored
    // below, like the session flags).
    global $order;
    $pos_order_saved = $order ?? null;
    require_once DIR_WS_CLASSES . 'order.php';
    require_once DIR_WS_CLASSES . 'order_total.php';
    $order = new order();
    $pos_order_total = $order->info['total'];
    $pos_ot_modules = new order_total();
    $pos_credit_remaining = $pos_ot_modules->pre_confirmation_check(true);
    // The deduction is what ot_sc itself recorded: the final total already
    // includes fees added by earlier modules (e.g. Tariff Fee), so
    // "pre-module total minus final total" would net the fee out of the
    // credit figure. ($pos_order_total above is the pre-module total and is
    // not displayed; the amount due is the final total.)
    $pos_credit_apply = isset($GLOBALS['ot_sc']) ? (float)$GLOBALS['ot_sc']->deduction : max(0, $pos_order_total - $pos_credit_remaining);
    $order = $pos_order_saved;
    if ($pos_sc_saved === null) { unset($_SESSION['storecredit']); } else { $_SESSION['storecredit'] = $pos_sc_saved; }
    if ($pos_pay_saved === null) { unset($_SESSION['payment']); } else { $_SESSION['payment'] = $pos_pay_saved; }
}

// use this block for 1.5.3
//while(!$orders_status->EOF) {
//    $orders_statuses[] = array(
//        'id' => $orders_status->fields['orders_status_id'],
//        'text' => $orders_status->fields['orders_status_name'] . ' [' . $orders_status->fields['orders_status_id'] . ']');
//    $orders_status->MoveNext();
//}

?>

<script>
    var config = {
        '#customer_list': {width: "95%", search_contains: true}
    }
    for (var selector in config) {
        $(selector).chosen(config[selector]);
    }

    // JNS 2026-12-10: POS store credit — update the preview lines when the
    // Apply Store Credit checkbox is toggled. The server reads the checkbox
    // state at Place Order; this only changes the preview text.
    $(document).on('change', '#opt_credit', function () {
        var box = $('#posCreditBox');
        var on = $(this).is(':checked');
        $('#posCreditApplied').text(on ? box.data('apply-on') : box.data('apply-off'));
        $('#posCreditRemaining').text(on ? box.data('remaining-on') : box.data('remaining-off'));
    });



        //--></script>

<div class="row">
    <div id="checkoutMain" class="col-12">
        <form name="checkoutPopup" class="needs-validation" id="mainCheckoutForm" novalidate >

            <div class="form-group row">
                <label for="paymentMethod" class="col-4 col-form-label"><?php echo TEXT_MODAL_PAYMENT_METHOD; ?></label>
                <div class="col-8">
                    <?php echo zen_draw_pull_down_menu('paymentMethod',$payment_methods, 'posinstorecash', 'class="form-control"'); ?>
                </div>
            </div>
            <div class="form-group row">
                <label for="status" class="col-4 col-form-label"><?php echo TEXT_MODAL_ORDER_STATUS; ?></label>
                <div class="col-8">
                    <?php echo zen_draw_pull_down_menu('status', $orders_statuses, ZX_POS_DEFAULT_ORDER_STATUS, 'id="status" class="form-control"'); ?>
                </div>
            </div>

            <div class="form-group row">
                <label for="comments" class="col-4 col-form-label"><?php echo TEXT_MODAL_ORDER_COMMENTS; ?></label>
                <div class="col-8">
                    <?php echo zen_draw_textarea_field('comments', '', '5', '', 'id="comments" class="form-control"'); ?>
                </div>
            </div>

            <?php if(!zen_is_logged_in()) { ?>

                <div id="checkoutPopupButtons" class="row">
                    <div class="col-md-4 col-sm-6 col-12 text-md-left text-center mt-3"><a href="#" class="controlButton checkoutNewCustomer" id="checkoutNewCustomer"><i class="fas fa-user-plus"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_NEW; ?></a></div>
                    <div class="col-md-4 col-sm-6 col-12 text-md-center text-center mt-3"><a href="#" class="controlButton checkoutExistingCustomer" id="checkoutExistingCustomer"><i class="fas fa-user"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_EXISTING; ?></a></div>
                    <div class="col-md-4 col-sm-12 col-12 text-md-right text-center mt-3"><a href="#" class="controlButton checkoutGuest" id="checkoutGuest"><i class="fas fa-user-secret"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_INSTORE; ?></a></div>
                </div>

                <div id="selectExisting" class="mt-3">
                    <span>Customer Lookup</span><br/>
                    <span><?php echo zen_draw_pull_down_menu('email_address', zen_bc_customer_lookup(), '', 'id="customer_list" data-placeholder="'. TEXT_MODAL_CUSTOMER_LOOKUP_PLACEHOLDER.'" '); ?></span>
                    <div class="col-12 text-center mt-2"><a href="#" class="controlButton checkoutExistingCustomerLogin" id="checkoutExistingCustomerLogin"><i class="fas fa-bolt"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_LOGIN; ?></a></div>
                </div>
            <?php } else { ?>
                <div class="col-12 text-center mt-2">
                    <a href="#" class="controlButton checkoutMainButton" id="checkoutMainButton"><i class="fas fa-bolt"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_EXISTING_CHECKOUT; ?></a>
                    <span class="loadingGif" style="display: none;"><img src="images/loading-zxpos.gif"></span>
                </div>
            <?php } ?>

            <div id="checkoutPopupStdCheckout" class="row">
                <?php if(!empty($customers_credit)) { ?>
                    <div class="col-12 my-2 alert alert-success" role="alert" id="posCreditBox"
                         data-credit-apply="<?php echo $pos_credit_apply; ?>"
                         data-order-total="<?php echo $pos_order_total; ?>"
                         data-apply-on="<?php echo htmlspecialchars('Credit applied: -' . $currencies->format($pos_credit_apply), ENT_QUOTES); ?>"
                         data-apply-off="<?php echo htmlspecialchars('Credit applied: ' . $currencies->format(0) . ' (not applied)', ENT_QUOTES); ?>"
                         data-remaining-on="<?php echo htmlspecialchars('Amount due after credit: ' . $currencies->format($pos_credit_remaining), ENT_QUOTES); ?>"
                         data-remaining-off="<?php echo htmlspecialchars('Amount due: ' . $currencies->format($pos_order_total) . ' (full total)', ENT_QUOTES); ?>">
                        <label class="d-block mb-1" style="cursor:pointer;">
                            <input type="checkbox" name="opt_credit" id="opt_credit" value="1" checked="checked" />
                            <?php echo 'Apply Store Credit (' . $currencies->format($customers_credit) . ' available)'; ?>
                        </label>
                        <div id="posCreditApplied"><?php echo 'Credit applied: -' . $currencies->format($pos_credit_apply); ?></div>
                        <div id="posCreditRemaining"><?php echo 'Amount due after credit: ' . $currencies->format($pos_credit_remaining); ?></div>
                        <small>Uncheck to leave the full balance on the customer's account. Any balance left over stays as store credit.</small>
                    </div>
                <?php } ?>
                <div class="col-12 mt-5"><a href="<?php echo zen_href_link(FILENAME_CHECKOUT_SHIPPING); ?>" class="controlButton checkoutStandard" id="checkoutStandard"><i class="fas fa-truck"></i> <?php echo TEXT_MODAL_BUTTON_STANDARD_CHECKOUT; ?></a></div>
            </div>
        </form>

    </div>
</div>

<?php
if(!zen_is_logged_in()) {
    require($template->get_template_dir('/tpl_customer_create_account_checkout.php', DIR_WS_TEMPLATE, $current_page_base, 'templates/zxpos') . '/tpl_customer_create_account_checkout.php');
} ?>