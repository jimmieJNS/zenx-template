<?php
/**
 * Flexible Returns Authorization (RMA) template — Bootstrap 5.
 * Adapted from Flexible Return Authorization (RMA) by divavocals
 * (with rbarbour), itself based on the original Returns Authorization
 * by Clyde Jones. Original plugin: Zen Cart Plugin Library #1692.
 * Ported from the store's previous template tpl_returns_default.php (RA v1.6a).
 * Display only: the RMA write happens in the page header on POST,
 * so refreshing the success page cannot duplicate the RMA record.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn" id="returnAuthorization">
<h1 id="returnAuthorizationHeading"><?php echo HEADING_TITLE; ?></h1>

<?php if (isset($_GET['action']) && $_GET['action'] === 'success') { ?>
<div class="mainContent success">
  <?php echo '<div id="returnSuccess">' . ((defined('SEND_EMAILS') && SEND_EMAILS === 'true') ? TEXT_SUCCESS : TEXT_SUCCESS_NO_EMAIL) . TEXT_SUCCESS_RMA_REFERENCE . '<a href="javascript:popupWindow(\'' . zen_href_link(FILENAME_POPUP_RETURNS, 'action=success&order_id=' . $order_number) . '\')">' . TEXT_SUCCESS_POPUP . '</a>' . TEXT_SUCCESS_RMA_REFERENCE1 . '</div>'; ?>
  <br><br>
  <div id="returnAddressWrapper">
    <?php echo TEXT_SUCCESS_RMA_ID; ?><span id="returnRMA"><?php echo zen_output_string_protected($rma_success_number); ?></span>
    <div id="returnAddress"><?php echo TEXT_SUCCESS_RMA_RETURN_ADDRESS; ?></div>
    <br>
    <?php if (defined('RETURN_STORE_NAME_ADDRESS_SUCCESS') && RETURN_STORE_NAME_ADDRESS_SUCCESS === 'true') { ?>
    <address><?php echo nl2br(zen_output_string_protected(STORE_NAME_ADDRESS)); ?></address>
    <?php } else { ?>
    <address><?php echo nl2br(RETURN_STORE_NAME_ADDRESS_DIFF); ?></address>
    <?php } ?>
    <?php echo TEXT_SUCCESS_RMA_THANKS; ?>
  </div>
</div>
<?php } elseif (!empty($return_grace_expired)) { ?>
<div class="alert alert-warning" id="returnSuccess"><?php echo TEXT_RETURN_GRACE_PERIOD_EXPIRED; ?></div>
<?php } else { ?>

<?php if (defined('RETURN_STORE_NAME_ADDRESS') && RETURN_STORE_NAME_ADDRESS === 'true') { ?>
<address><?php echo nl2br(zen_output_string_protected(STORE_NAME_ADDRESS)); ?></address>
<?php } ?>

<?php if (defined('DEFINE_RETURNS_STATUS') && DEFINE_RETURNS_STATUS >= '1' && DEFINE_RETURNS_STATUS <= '2') { ?>
<div id="returnAuthorizationMainContent"><?php require $define_page; ?></div>
<?php } ?>

<?php if ($messageStack->size('returns') > 0) { echo $messageStack->output('returns'); } ?>
<div class="alert" id="back"><?php echo RETURN_REQUIRED_IMAGE . RETURN_REQUIRED_INFORMATION . RETURN_OPTIONAL_IMAGE . RETURN_OPTIONAL_INFORMATION; ?></div>

<?php echo zen_draw_form('returns', zen_href_link(FILENAME_RETURNS, 'action=send&order_id=' . $order_number, 'SSL')); ?>
<?php
// Field renderer honouring the RETURN_* display settings:
// 0 = optional, 1 = required, 2 = do not display.
$zenx_return_field = static function ($setting, $label, $field_name, $field_value, $field_id, $has_error, $error_text, $type = 'text') {
    if ((string)$setting === '2') {
        return;
    }
    $required = (string)$setting === '1';
    echo '<div class="mb-3">';
    echo '<label class="inputLabel form-label" for="' . $field_id . '">' . $label
        . ($required ? RETURN_REQUIRED_IMAGE : RETURN_OPTIONAL_IMAGE) . '</label>';
    echo zen_draw_input_field($field_name, $field_value, 'id="' . $field_id . '" class="form-control"' . ($required ? ' required' : ''), $type);
    if ($has_error) {
        echo $error_text;
    }
    echo '</div>';
};
?>
<fieldset>
<legend class="personal"><?php echo CONTACT_INFORMATION; ?></legend>
<?php
$zenx_return_field(RETURN_NAME, ENTRY_NAME, 'contactname', $name, 'contactname', $entry_name_error, ENTRY_NAME_ERROR);
$zenx_return_field(RETURN_EMAIL, ENTRY_EMAIL, 'email', $email, 'emailaddress', $entry_email_error, ENTRY_EMAIL_ERROR, 'email');
$zenx_return_field(RETURN_PHONE, ENTRY_TELEPHONE, 'telephone', $telephone, 'telephone', $entry_telephone_error, ENTRY_TELEPHONE_ERROR, 'tel');
$zenx_return_field(RETURN_STREET, ENTRY_ADDRESS, 'address', $address, 'address', $entry_street_address_error, ENTRY_ADDRESS_ERROR);
$zenx_return_field(RETURN_CITY, RETURNS_ENTRY_CITY, 'city', $city, 'city', $entry_city_error, ENTRY_CITY_TEXT_ERROR);
$zenx_return_field(RETURN_STATE, RETURNS_ENTRY_STATE, 'state', $state, 'state', $entry_state_error, ENTRY_STATE_TEXT_ERROR);
$zenx_return_field(RETURN_POSTCODE, ENTRY_POSTCODE, 'postcode', $postcode, 'postcode', $entry_postcode_error, ENTRY_POSTCODE_ERROR);
$zenx_return_field(RETURN_COUNTRY, RETURNS_ENTRY_COUNTRY, 'country', $country, 'country', $entry_country_error, ENTRY_COUNTRY_TEXT_ERROR);
?>
</fieldset>

<fieldset>
<legend class="order"><?php echo ORDER_INFORMATION; ?></legend>
<?php
$zenx_return_field(RETURN_ORDER_NUMBER, ENTRY_ORDER_NUMBER, 'order_number', $order_number, 'order_number', $entry_order_number_error, ENTRY_ORDER_NUMBER_ERROR);
if ((string)RETURN_ORDER_NUMBER === '2') {
    echo zen_draw_hidden_field('order_number', $order_number);
}
$zenx_return_field(RETURN_ITEM_NAME, ENTRY_ITEM_NAME, 'item_name', $item_name, 'item_name', $entry_item_name_error, ENTRY_ITEM_NAME_ERROR);
$zenx_return_field(RETURN_ITEM_NUMBER, ENTRY_ITEM_NUMBER, 'item_number', $item_number, 'item_number', $entry_item_number_error, ENTRY_ITEM_NUMBER_ERROR);
$zenx_return_field(RETURN_VALUE, ENTRY_VALUE, 'total_value', $value, 'total_value', $entry_value_error, ENTRY_VALUE_ERROR);

$entry_action_array = [];
foreach (array_filter(array_map('trim', explode(',', (string)RETURN_ACTION_LIST_OPTIONS))) as $option) {
    $entry_action_array[] = ['id' => $option, 'text' => $option];
}
if ($entry_action_array !== [] && (string)RETURN_ACTION_LIST !== '2') {
    $action_required = (string)RETURN_ACTION_LIST === '1';
    echo '<div class="mb-3"><h4>' . ENTRY_ACTION_INFO . '</h4>';
    echo '<label class="inputLabel form-label" for="return-action">' . ENTRY_ACTION
        . ($action_required ? RETURN_REQUIRED_IMAGE : RETURN_OPTIONAL_IMAGE) . '</label>';
    echo zen_draw_pull_down_menu('action', $entry_action_array, $action, 'id="return-action" class="form-select"' . ($action_required ? ' required' : ''));
    echo '</div>';
}
?>
</fieldset>

<fieldset>
<legend class="write"><?php echo ENTRY_REASON; ?></legend>
<div class="mb-3">
<label class="inputLabel form-label" for="reason"><?php echo ENTRY_REASON_TEXT . ((string)RETURN_REASON === '1' ? RETURN_REQUIRED_IMAGE : RETURN_OPTIONAL_IMAGE); ?></label>
<?php echo zen_draw_textarea_field('reason', '30', '7', $reason, 'id="reason" class="form-control"' . ((string)RETURN_REASON === '1' ? ' required' : '')); ?>
<?php if ($entry_reason_error) { echo ENTRY_REASON_TEXT_ERROR; } ?>
</div>
</fieldset>

<div class="buttonRow forward"><?php echo zen_image_submit(BUTTON_IMAGE_SEND, BUTTON_SEND_ALT); ?></div>
<div class="buttonRow back"><?php echo zen_back_link() . zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) . '</a>'; ?></div>
</form>
<?php } ?>
</div>
