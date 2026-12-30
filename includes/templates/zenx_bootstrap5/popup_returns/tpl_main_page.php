<?php
/**
 * Flexible Returns Authorization (RMA) printable label popup.
 * Adapted from Flexible Return Authorization (RMA) by divavocals
 * (with rbarbour), itself based on the original Returns Authorization
 * by Clyde Jones. Original plugin: Zen Cart Plugin Library #1692.
 * Ported from the store's previous popup (RA v1.6a); ownership + RMA lookup are done in the
 * page header ($popup_rma_number), display only here.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<body id="popupReturns">
<table border="0" width="100%" cellspacing="0" cellpadding="0">
  <tr>
    <td align="center"><?php echo '<a href="' . HTTP_SERVER . DIR_WS_CATALOG . '">' . zen_image($template->get_template_dir(HEADER_LOGO_IMAGE, DIR_WS_TEMPLATE, $current_page_base, 'images') . '/' . HEADER_LOGO_IMAGE, HEADER_ALT_TEXT) . '</a>'; ?></td>
  </tr>
  <tr>
    <td align="center"><?php
        if (defined('RETURN_STORE_NAME_ADDRESS_SUCCESS') && RETURN_STORE_NAME_ADDRESS_SUCCESS === 'true') {
            echo '<address>' . nl2br(zen_output_string_protected(STORE_NAME_ADDRESS)) . '</address>';
        } else {
            echo '<address>' . nl2br(RETURN_STORE_NAME_ADDRESS_DIFF) . '</address>';
        }
    ?></td>
  </tr>
  <tr>
    <td align="center"><?php echo '<div id="returnRMA">' . TEXT_SUCCESS_RMA_ID . zen_output_string_protected($popup_rma_number) . '</div>'; ?></td>
  </tr>
  <tr>
    <td align="center"><div class="buttonRow"><a href="javascript:window.print()">Print</a></div></td>
  </tr>
</table>
</body>
