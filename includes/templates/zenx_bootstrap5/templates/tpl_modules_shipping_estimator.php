<?php
/**
 * Module Template - for shipping-estimator display
 *
 * @copyright Copyright 2003-2025 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: piloujp 2025 Oct 13 Modified in v2.2.0 $
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
if ($_SESSION['cart']->count_contents() === 0) {
    return;
}

// City field (v1.0.12): stock Zen Cart 2.2.2 never reads zone_city or
// sets cart_city, so on a stock store the typed city was dropped, the
// field came back empty and the quote summary never showed it. Handle
// it here in the template: remember it in the session (shipping
// modules that look for cart_city find it on the next quote) and put
// it on the delivery address the summary prints. A customized
// shipping_estimator.php that already sets either one is respected —
// a posted value only replaces it when the shopper actually submitted
// the estimator form.
if (isset($_POST['zone_city']) && is_string($_POST['zone_city'])) {
    $zenx_estimator_city = trim(strip_tags((string)$_POST['zone_city']));
    $zenx_estimator_city = function_exists('mb_substr')
        ? mb_substr($zenx_estimator_city, 0, 64)
        : substr($zenx_estimator_city, 0, 64);
    $_SESSION['cart_city'] = $zenx_estimator_city;
}
if (!empty($_SESSION['cart_city']) && empty($order->delivery['city'])) {
    $order->delivery['city'] = $_SESSION['cart_city'];
}

if (empty($extra)) {
    $extra = '';
} else {
    $extra = ' class="' . $extra . '"';
}
?>
<div id="shippingEstimatorContent" class="zenx-shipping-estimator">
    <h2><?= CART_SHIPPING_OPTIONS ?></h2>
<?php
if (!empty($totalsDisplay)) {
?>
    <div class="cartTotalsDisplay important"><?= $totalsDisplay ?></div>
<?php
}
?>
    <div class="row g-4 align-items-start zenx-estimator-grid">
        <div class="col-lg-5">
            <div class="zenx-estimator-card zenx-estimator-form-card">
    <?= zen_draw_form('estimator', zen_href_link($show_in . '#seView', '', $request_type), 'post') ?>
<?php
if (is_array($selected_shipping)) {
    echo zen_draw_hidden_field('scid', $selected_shipping['id']);
}
echo zen_draw_hidden_field('action', 'submit');

if (zen_is_logged_in() && !zen_in_guest_checkout()) {
    // only display addresses if more than 1
    if ($addresses->RecordCount() > 1) {
?>
    <div class="se-address-container">
    <label for="seAddressPulldown"><?= CART_SHIPPING_METHOD_ADDRESS ?></label>
    <?= zen_draw_pull_down_menu('address_id', $addresses_array, $selected_address, 'onchange="return shipincart_submit();" id="seAddressPulldown"') ?>
<?php
    }
?>
    <div class="se-address">
    <div class="bold" id="seShipTo"><?= CART_SHIPPING_METHOD_TO ?></div>
    <address>
        <?= zen_address_format($order->delivery['format_id'], $order->delivery, 1, ' ', '<br>') ?>
    </address>
    </div>
<?php
    if ($addresses->RecordCount() > 1) {
?>
    </div>
<?php
    }
} elseif ($_SESSION['cart']->get_content_type() !== 'virtual') {
    $flag_show_pulldown_states = (ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN === 'true');
?>
    <label class="inputLabel" for="country"><?= ENTRY_COUNTRY ?></label>
    <?= zen_get_country_list('zone_country_id', $selected_country, 'id="country"' . (($flag_show_pulldown_states) ? ' onchange="update_zone(this.form);"' : '')) ?>
    <br class="clearBoth">

    <a id="seView"></a>
    <label class="inputLabel" for="stateZone" id="zoneLabel"><?= ENTRY_STATE ?></label>
<?php
    if ($flag_show_pulldown_states) {
?>
    <?= zen_draw_pull_down_menu('zone_id', zen_prepare_country_zones_pull_down($selected_country), $state_zone_id, 'id="stateZone"') ?>
    <br class="clearBoth" id="stBreak">
<?php
    }
?>
    <label class="inputLabel" for="state" id="stateLabel"><?= ($state_field_label ?? '') ?></label>
    <?= zen_draw_input_field('state', $selectedState, zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_state', '40') . ' id="state"') .'&nbsp;<span class="alert" id="stText">&nbsp;</span>' ?>
    <br class="clearBoth">
<?php
    if (CART_SHIPPING_METHOD_ZIP_REQUIRED === 'true') {
?>
    <label class="inputLabel" for="postcode"><?= ENTRY_POST_CODE ?></label>
    <?= zen_draw_input_field('postcode', $postcode, 'size="7" id="postcode"') ?>
    <br class="clearBoth">
<?php
    }
?>
    <label class="inputLabel" for="zone_city"><?= ENTRY_CITY ?></label>
    <?= zen_draw_input_field('zone_city', $_SESSION['cart_city'] ?? '', 'size="18" id="zone_city"') ?>
    <br class="clearBoth">
    <div class="buttonRow forward"><?= zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT) ?></div>
    <br class="clearBoth">
<?php
}
echo '</form>';
?>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="zenx-estimator-card zenx-estimator-rates-card">
<?php
if (!isset($zenx_estimator_zip_entered)) {
    // Stock Zen Cart's shipping_estimator.php does not set this flag
    // (only JNS's customized copy does), so derive it here or the
    // rates table never shows on a stock store.
    $zenx_estimator_postcode = trim((string)($postcode ?? ($_SESSION['cart_postcode'] ?? '')));
    $zenx_estimator_zip_entered = (zen_is_logged_in() && !zen_in_guest_checkout())
        || (defined('CART_SHIPPING_METHOD_ZIP_REQUIRED')
            && CART_SHIPPING_METHOD_ZIP_REQUIRED !== 'true')
        || ($zenx_estimator_postcode !== ''
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9 -]{2,11}$/', $zenx_estimator_postcode));
}
$zenx_estimator_has_rates = false;
if (!empty($quotes) && is_array($quotes)) {
    foreach ($quotes as $zenx_q) {
        if (!empty($zenx_q['methods']) && is_array($zenx_q['methods'])) { $zenx_estimator_has_rates = true; break; }
    }
}
if (empty($zenx_estimator_zip_entered) && !$zenx_estimator_has_rates) {
    echo '<p class="zenx-estimator-zip-prompt mb-0">' . zen_output_string_protected(defined('ZENX_TPL_TEXT_ENTER_POSTCODE') ? ZENX_TPL_TEXT_ENTER_POSTCODE : 'Enter your zip code to see shipping rates.') . '</p>';
} elseif ($_SESSION['cart']->get_content_type() === 'virtual') {
    echo CART_SHIPPING_METHOD_FREE_TEXT . ' ' . CART_SHIPPING_METHOD_ALL_DOWNLOADS;
} elseif ($free_shipping == 1) {
    echo sprintf(FREE_SHIPPING_DESCRIPTION, $currencies->format(MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER));
} else {
?>
    <table id="seQuoteResults">
<?php
    if (!zen_is_logged_in() || zen_in_guest_checkout()) {
?>
        <tr>
            <td colspan="2" class="seDisplayedAddressLabel">
                <?= CART_SHIPPING_QUOTE_CRITERIA ?><br>
                <?= '<span class="seDisplayedAddressInfo">' .
                    (!empty($order->delivery['city']) ? zen_output_string_protected($order->delivery['city']) . ', ' : '') .
                    zen_get_zone_name((int)$selected_country, (int)$state_zone_id, '') .
                    ($selectedState != '' ? ' ' . $selectedState : '') . ' ' .
                    ($order->delivery['postcode'] ?? '') . ' ' .
                    zen_get_country_name($order->delivery['country_id']) .
                '</span>' ?>
            </td>
        </tr>
<?php
    }
?>
        <tr>
            <th scope="col" id="seProductsHeading"><?= CART_SHIPPING_METHOD_TEXT ?></th>
            <th scope="col" id="seTotalHeading"><?= CART_SHIPPING_METHOD_RATES ?></th>
        </tr>
<?php
    foreach ($quotes as $next_module) {
        $thisquoteid = '';
        if (empty($next_module['module'])) {
            continue;
        }

        if (!empty($next_module['error'])) {
?>
        <tr<?= $extra ?>>
            <td colspan="2">
                <?= $next_module['module'] ?>
                <?= !empty($next_module['icon']) ? $next_module['icon'] : '' ?>
                &nbsp;<?= $next_module['error'] ?>
            </td>
        </tr>
<?php
            continue;
        }

        if (empty($next_module['methods']) || !is_array($next_module['methods'])) {
            continue;
        }

        // shipping method with sub methods (multipickup) or none
        foreach ($next_module['methods'] as $next_method) {
            $thisquoteid = $next_module['id'] . '_' . $next_method['id'];
            $extra_class = ($selected_shipping['id'] === $thisquoteid) ? 'bold' : '';
?>
        <tr<?= $extra ?>>
            <td class="<?= $extra_class ?>">
                <?= $next_module['module'] ?>&nbsp;(<?= $next_method['title'] ?>)
            </td>
            <td class="cartTotalDisplay <?= $extra_class ?>">
                <?= $currencies->format(zen_add_tax($next_method['cost'], $next_module['tax'] ?? 0)) ?>
            </td>
       </tr>
<?php
        }
?>

<?php
    }
?>
    </table>

<?php
    if (empty($quotes)) {
?>
        <div id="noShippingAvailable" class="alert important">
            <?= TEXT_NO_SHIPPING_AVAILABLE_ESTIMATOR ?>
        </div>
<?php
    }
}
?>
            </div>
        </div>
    </div>
<?php // zenX: shipping-too-high help note. Template Settings:
 // ZENX_TPL_SHIPPING_NOTE_ENABLED (default on) turns it off;
 // ZENX_TPL_SHIPPING_NOTE_TEXT replaces the wording ({phone} = linked
 // call-us number, {contact} = linked "contact us"; blank = default).
if (!function_exists('zenx_tpl_enabled') || zenx_tpl_enabled('ZENX_TPL_SHIPPING_NOTE_ENABLED', true)) {
    $zenxShipPhone = function_exists('zenx_call_us_phone') ? zenx_call_us_phone()
        : (defined('STORE_TELEPHONE_CUSTSERVICE') ? trim((string)STORE_TELEPHONE_CUSTSERVICE) : '');
    $zenxShipContact = '<a href="' . (function_exists('zenx_url_e')
        ? zenx_url_e(zen_href_link(defined('FILENAME_CONTACT_US') ? FILENAME_CONTACT_US : 'contact_us'))
        : htmlspecialchars(html_entity_decode(zen_href_link(defined('FILENAME_CONTACT_US') ? FILENAME_CONTACT_US : 'contact_us'), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8')) . '">contact us</a>';
    $zenxShipPhoneHtml = function_exists('zenx_phone_link_html')
        ? zenx_phone_link_html(null, $zenxShipPhone) : '';
    $zenxShipText = function_exists('zenx_tpl_setting') ? trim(zenx_tpl_setting('ZENX_TPL_SHIPPING_NOTE_TEXT', '')) : '';
    $zenxShipHtml = '';
    if ($zenxShipText !== '') {
        // Custom wording is plain text: HTML in it shows as text, only the
        // {phone} and {contact} placeholders become links.
        if ($zenxShipPhoneHtml === '' && strpos($zenxShipText, '{phone}') !== false) {
            // No number: never rewrite the owner's wording — a custom note
            // that mentions {phone} falls back to the default note below,
            // which already reads correctly without a number.
            $zenxShipHtml = '';
        } else {
            $zenxShipHtml = htmlspecialchars($zenxShipText, ENT_QUOTES, 'UTF-8');
            $zenxShipHtml = str_replace(['{contact}', '{phone}'], [$zenxShipContact, $zenxShipPhoneHtml], $zenxShipHtml);
        }
    }
    if ($zenxShipHtml === '') {
        $zenxShipHtml = '<strong>Shipping look too high?</strong> Please ' . $zenxShipContact
            . ($zenxShipPhoneHtml !== '' ? ' or call ' . $zenxShipPhoneHtml : '')
            . ' before you check out &mdash; we may be able to find a better rate or correct the quote for you.';
    }
?>
<div class="alert alert-info small mt-3 zenx-shipping-help" role="note"><?php echo $zenxShipHtml; ?></div>
<?php } ?>
</div>
