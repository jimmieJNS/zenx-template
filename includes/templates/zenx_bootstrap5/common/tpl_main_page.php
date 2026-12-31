<?php
/** zenX main page — single-column Bootstrap layout, no sidebox columns.
 *  Filtering lives in the listing template itself (left filter on lg+, offcanvas on mobile). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$body_id = ($this_is_home_page) ? 'indexHome' : str_replace('_', '', isset($_GET['main_page']) && is_string($_GET['main_page']) ? $_GET['main_page'] : 'index');
// Point-of-sale register screens (when a POS plugin provides them):
// full-screen, no store header/footer/nav. Inert on a stock store.
$zenx_is_pos = ($current_page_base === 'zxpos' && isset($_SESSION['POStoken']));
$zenx_image_style = zenx_tpl_image_style();
$zenx_image_slider = in_array($zenx_image_style, ['slider-lightbox', 'slider-zoom-lightbox'], true);
$zenx_image_lightbox = $zenx_image_style !== 'zen-default';
$zenx_image_hover_zoom = $zenx_image_style === 'slider-zoom-lightbox';
?>
<body id="<?= zenx_e($body_id) ?>Body"<?php if (!empty($zv_onload)) echo ' onload="' . zenx_e($zv_onload) . '"'; ?> class="zenx-bs5 <?= zenx_e(zenx_tpl_style_classes()) ?> zenx-layout-<?= zenx_tpl_layout_mode() ?> tpl_<?= zenx_e($template_dir) ?><?= zenx_tpl_enabled('ZENX_TPL_IMG_HOVER_SWAP', true) ? '' : ' zenx-no-hover-swap' ?><?= $zenx_image_hover_zoom ? '' : ' zenx-no-hover-zoom' ?>" data-zenx-img-style="<?= zenx_e($zenx_image_style) ?>" data-zenx-img-slider="<?= $zenx_image_slider ? '1' : '0' ?>" data-zenx-img-lightbox="<?= $zenx_image_lightbox ? '1' : '0' ?>" data-zenx-mega-menu="<?= zenx_tpl_enabled('ZENX_TPL_MEGA_MENU', false) ? '1' : '0' ?>" data-zenx-layout="<?= zenx_tpl_layout_mode() ?>" data-zenx-popup-cart="<?= zenx_tpl_enabled('ZENX_TPL_POPUP_CART', false) ? '1' : '0' ?>" data-zenx-quickview-enabled="<?= zenx_quickview_enabled() ? '1' : '0' ?>" data-call-us-phone="<?= zenx_e(zenx_call_us_phone()) ?>" data-call-us-tel="<?= zenx_e(zenx_phone_tel_href(zenx_call_us_phone())) ?>" data-label-color-options="<?= zenx_e(zenx_label('ZENX_TPL_LABEL_COLOR_OPTIONS', 'Color Options')) ?>" data-label-calculator="<?= zenx_e(zenx_label('ZENX_TPL_LABEL_CALCULATOR', 'Quantity Calculator')) ?>" data-zenx-recent-days="<?= (int)zenx_tpl_setting('ZENX_TPL_RECENTLY_VIEWED_DAYS', '30') ?>" data-zenx-cookie-days="<?= (int)zenx_tpl_setting('ZENX_TPL_COOKIE_NOTICE_DAYS', '180') ?>" data-zenx-underlayment-roll="<?= (int)zenx_tpl_setting('ZENX_TPL_UNDERLAYMENT_ROLL_SQFT', '100') ?>" data-zenx-calc-tile-l="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_LENGTH', '12')) ?>" data-zenx-calc-tile-w="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_WIDTH', '12')) ?>" data-zenx-calc-tile-t="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_THICKNESS', '0.375')) ?>">
<?php if (!$zenx_is_pos) echo zenx_page_loader_html(); ?>
<?php $zco_notifier->notify('NOTIFY_PAGE_BODY_BEGIN', $current_page); ?>
<?php
if (CUSTOMERS_APPROVAL_AUTHORIZATION == 1 && CUSTOMERS_AUTHORIZATION_HEADER_OFF == 'true' && ($_SESSION['customers_authorization'] != 0 || !zen_is_logged_in())) {
    $flag_disable_header = true;
}
if (!$zenx_is_pos) require $template->get_template_dir('tpl_header.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_header.php';
?>
<main id="zenxMain" class="<?= $zenx_is_pos ? 'container-fluid px-3 py-2' : 'container-xl py-4' ?>">
  <?php if (!$zenx_is_pos && !$this_is_home_page && (DEFINE_BREADCRUMB_STATUS == '1' || DEFINE_BREADCRUMB_STATUS == '2')) { ?>
  <?= zenx_breadcrumb_html($breadcrumb) ?>
  <?php } ?>
  <?php
  // Contact map below the breadcrumb, everything else underneath: both the
  // contact_us form page and the /contact EZ-Page (pages_id 17).
  $zenx_is_contact_page = (($_GET['main_page'] ?? '') === 'contact_us');
  if ($zenx_is_contact_page && zenx_tpl_enabled('ZENX_TPL_MAP_ON_CONTACT', true)) {
      $zenx_map_html = zenx_tpl_map_html();
      if ($zenx_map_html !== '') {
          $GLOBALS['zenx_map_rendered'] = true;
  ?>
  <section class="zenx-contact-map mb-4" aria-label="Store location map">
    <h2 class="h4">Visit Us</h2>
    <p class="mb-3"><?= zenx_e(zenx_store_name()) ?><?php $zenx_addr = trim(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', '')); if ($zenx_addr !== '') echo ', ' . zenx_e($zenx_addr); if (zenx_store_phone() !== '') echo ' &middot; ' . zenx_phone_link_html(); ?></p>
    <?= $zenx_map_html ?>
  </section>
  <?php } } ?>
  <?php if ($messageStack->size('upload') > 0) echo $messageStack->output('upload'); ?>
  <?php if ($messageStack->size('main_content') > 0) echo $messageStack->output('main_content'); ?>
  <?php require $body_code; ?>
</main>
<?php
if (CUSTOMERS_APPROVAL_AUTHORIZATION == 1 && CUSTOMERS_AUTHORIZATION_FOOTER_OFF == 'true' && ($_SESSION['customers_authorization'] != 0 || empty($_SESSION['customer_id']))) {
    $flag_disable_footer = true;
}
if (!$zenx_is_pos) require $template->get_template_dir('tpl_footer.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_footer.php';
$zco_notifier->notify('NOTIFY_FOOTER_END', $current_page);
if (!$zenx_is_pos && zenx_tpl_enabled('ZENX_TPL_POPUP_CART', false)) { ?>
<div class="offcanvas offcanvas-end zenx-cart-popup" tabindex="-1" id="zenxCartPopup"
     aria-labelledby="zenxCartPopupLabel" aria-live="polite"
     data-zenx-cart-endpoint="<?= zenx_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=' . zenx_ajax_act_name('Cart')) ?>"
     data-zenx-security-token="<?= zenx_e($_SESSION['securityToken'] ?? '') ?>">
  <div class="offcanvas-header border-bottom">
    <h2 class="offcanvas-title h5" id="zenxCartPopupLabel">Your Cart</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close cart"></button>
  </div>
  <div class="offcanvas-body zenx-cart-layout">
    <aside id="zenxCartPopupAccessories" class="zenx-cart-accessories d-none" aria-label="You may also need"></aside>
    <div class="zenx-cart-main d-flex flex-column">
    <div id="zenxFreeShippingBanner" class="zenx-free-shipping" role="status">
      <?php $zenx_fs_amount = function_exists('zenx_money') ? preg_replace('/[.,]00(?!\d)/', '', zenx_money((float)zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_THRESHOLD', '0'))) : '$' . rtrim(rtrim(number_format((float)zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_THRESHOLD', '0'), 2), '0'), '.'); ?>
      <div id="zenxFreeShippingText" class="zenx-free-shipping-text"><?= zenx_e(str_replace('{amount}', $zenx_fs_amount, zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_BANNER_TEXT', 'FREE shipping on eligible orders over {amount}'))) ?></div>
      <div class="progress zenx-free-shipping-progress" role="progressbar" aria-label="Progress toward free shipping" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="zenxFreeShippingBarWrap">
        <div id="zenxFreeShippingBar" class="progress-bar" style="width:0%"></div>
      </div>
      <?php $zenx_fs_note = trim(str_replace('{amount}', $zenx_fs_amount, zenx_tpl_setting('ZENX_TPL_FREE_SHIPPING_BANNER_NOTE', 'FREE shipping applies to eligible items on orders over {amount}. Items that do not count toward the threshold have their shipping calculated at checkout.'))); if ($zenx_fs_note !== '') { ?><p class="small text-muted mb-0 mt-2"><?= zenx_e($zenx_fs_note) ?></p><?php } ?>
    </div>
    <div id="zenxCartPopupMessage" class="alert alert-success d-none" role="status"></div>
    <div id="zenxCartPopupItems" class="flex-grow-1"></div>
    <div class="border-top pt-3 mt-3">
      <?php /* Discount coupon + order instructions, ported from the old
       * cart drawer: one compact row each when
       * closed, so the footer stays short and the product list gets
       * the height. The collapsed row shows the saved state ("BF5
       * applied" / "Added: <preview>"), so nothing is hidden without
       * a trace. Both are closed by default; the state is filled by
       * the pop-up JS from the cart state response, so it survives
       * closing + reopening the pop-up. */ ?>
      <div class="mb-2">
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#zenxCartCouponBody" aria-expanded="false" aria-controls="zenxCartCouponBody">
          <span>Discount coupon</span>
          <span><span id="zenxCartCouponState" class="fw-semibold"></span> <span aria-hidden="true">&#9662;</span></span>
        </button>
        <div class="collapse mt-2" id="zenxCartCouponBody">
          <label class="form-label small mb-1" for="zenxCartCouponCode">Discount coupon</label>
          <div id="zenxCartCouponEntry">
            <div class="input-group input-group-sm mb-2">
              <input type="text" id="zenxCartCouponCode" class="form-control" placeholder="Enter coupon code" autocomplete="off" autocapitalize="characters">
              <button type="button" class="btn btn-primary" id="zenxCartCouponApply">Apply</button>
            </div>
            <select id="zenxCartCouponSelect" class="form-select form-select-sm d-none" aria-label="Choose a current promotion">
              <option value="">Or choose a current promotion&hellip;</option>
            </select>
          </div>
          <p id="zenxCartCouponError" class="small text-danger mb-1 d-none" role="alert"></p>
          <div id="zenxCartCouponApplied" class="d-none small">
            <span id="zenxCartCouponAppliedCode"></span>
            <button type="button" class="btn btn-link btn-sm p-0 ms-2" id="zenxCartCouponRemove">Remove</button>
          </div>
        </div>
      </div>
      <div class="mb-3">
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#zenxCartNotesBody" aria-expanded="false" aria-controls="zenxCartNotesBody">
          <span>Order instructions</span>
          <span><span id="zenxCartNotesState" class="fw-semibold small"></span> <span aria-hidden="true">&#9662;</span></span>
        </button>
        <div class="collapse mt-2" id="zenxCartNotesBody">
          <label class="form-label small mb-1" for="zenxCartNotesInput">Order instructions <span class="text-muted">(optional)</span></label>
          <textarea id="zenxCartNotesInput" class="form-control form-control-sm" rows="2" placeholder="Anything we should know? Delivery notes, gate codes, a good time to call&hellip;"></textarea>
          <p id="zenxCartNotesSaved" class="small text-success mb-0 d-none" aria-live="polite">Saved — it will show on your order.</p>
        </div>
      </div>
      <div id="zenxCartPopupDiscountRow" class="d-none d-flex justify-content-between mb-1">
        <span id="zenxCartPopupDiscountLabel">Discount</span><span id="zenxCartPopupDiscount"></span>
      </div>
      <div id="zenxCartPopupTotalRow" class="d-none d-flex justify-content-between fs-5 fw-bold mb-3">
        <span>Total</span><span id="zenxCartPopupTotal"></span>
      </div>
      <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
        <span>Subtotal</span><span id="zenxCartPopupSubtotal">$0.00</span>
      </div>
      <div class="d-grid gap-2">
        <a id="zenxCartPopupCheckout" class="btn btn-primary btn-lg" href="<?= zenx_url_e(zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL')) ?>">Checkout</a>
        <a id="zenxCartPopupView" class="btn btn-outline-secondary" href="<?= zenx_url_e(zen_href_link(FILENAME_SHOPPING_CART)) ?>">View Cart</a>
        <button type="button" class="btn btn-link" data-bs-dismiss="offcanvas">Continue Shopping</button>
      </div>
      <p class="small text-muted mt-2 mb-0">Shipping and tax calculated at checkout.<?php if (zenx_call_us_phone() !== '') { ?> Questions? Call <?= zenx_call_us_phone_link_html() ?>.<?php } ?></p>
    </div>
    </div>
  </div>
</div>
<?php } ?>

<?php if (!$zenx_is_pos && zenx_quickview_enabled()) { ?>
<div class="modal fade zenx-quickview-modal" id="zenxQuickviewModal" tabindex="-1"
     aria-labelledby="zenxQuickviewTitle" aria-hidden="true"
     data-zenx-quickview-endpoint="<?= zenx_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=' . zenx_ajax_act_name('Quickview')) ?>"
     data-zenx-security-token="<?= zenx_e($_SESSION['securityToken'] ?? '') ?>">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
    <div class="modal-content rounded-4">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h5 visually-hidden" id="zenxQuickviewTitle">Product Quick View</h2>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close Quick View"></button>
      </div>
      <div class="modal-body pt-0" id="zenxQuickviewBody" aria-live="polite">
        <p class="text-muted mb-0">Loading product…</p>
      </div>
    </div>
  </div>
</div>
<?php } ?>
<?php
if (!$zenx_is_pos && $this_is_home_page) {
    require_once $template->get_template_dir('zenx_newsletter_popup.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_newsletter_popup.php';
    echo zenx_newsletter_popup_html();
}
?>
<?php
if (!$zenx_is_pos) {
    require_once $template->get_template_dir('zenx_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_home_polish.php';
    echo zenx_polish_footer_html();
    echo zenx_google_customer_reviews_html();
}
?>
</body>
