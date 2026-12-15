<?php
/** zenX main page — single-column Bootstrap layout, no sidebox columns.
 *  Filtering lives in the listing template itself (left filter on lg+, offcanvas on mobile). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
$body_id = ($this_is_home_page) ? 'indexHome' : str_replace('_', '', $_GET['main_page'] ?? 'index');
// ZX POS register: full-screen, no store header/footer/nav (live Wokiee parity).
$jns_is_pos = ($current_page_base === 'zxpos' && isset($_SESSION['POStoken']));
$jns_image_style = jns_tpl_image_style();
$jns_image_slider = in_array($jns_image_style, ['slider-lightbox', 'slider-zoom-lightbox'], true);
$jns_image_lightbox = $jns_image_style !== 'zen-default';
$jns_image_hover_zoom = $jns_image_style === 'slider-zoom-lightbox';
?>
<body id="<?= jns_e($body_id) ?>Body"<?php if (!empty($zv_onload)) echo ' onload="' . jns_e($zv_onload) . '"'; ?> class="jns-bs5 <?= jns_e(jns_tpl_style_classes()) ?> jns-layout-<?= jns_tpl_layout_mode() ?> tpl_<?= jns_e($template_dir) ?><?= jns_tpl_enabled('JNS_TPL_IMG_HOVER_SWAP', true) ? '' : ' jns-no-hover-swap' ?><?= $jns_image_hover_zoom ? '' : ' jns-no-hover-zoom' ?>" data-jns-img-style="<?= jns_e($jns_image_style) ?>" data-jns-img-slider="<?= $jns_image_slider ? '1' : '0' ?>" data-jns-img-lightbox="<?= $jns_image_lightbox ? '1' : '0' ?>" data-jns-mega-menu="<?= jns_tpl_enabled('JNS_TPL_MEGA_MENU', false) ? '1' : '0' ?>" data-jns-layout="<?= jns_tpl_layout_mode() ?>" data-jns-popup-cart="<?= jns_tpl_enabled('JNS_TPL_POPUP_CART', false) ? '1' : '0' ?>" data-jns-quickview-enabled="<?= jns_tpl_enabled('JNS_TPL_QUICKVIEW', true) ? '1' : '0' ?>" data-store-phone="<?= jns_e(jns_store_phone()) ?>" data-label-color-options="<?= jns_e(jns_label('JNS_TPL_LABEL_COLOR_OPTIONS', 'Color Options')) ?>" data-label-calculator="<?= jns_e(jns_label('JNS_TPL_LABEL_CALCULATOR', 'Quantity Calculator')) ?>">
<?php if (!$jns_is_pos) echo jns_page_loader_html(); ?>
<?php $zco_notifier->notify('NOTIFY_PAGE_BODY_BEGIN', $current_page); ?>
<?php
if (CUSTOMERS_APPROVAL_AUTHORIZATION == 1 && CUSTOMERS_AUTHORIZATION_HEADER_OFF == 'true' && ($_SESSION['customers_authorization'] != 0 || !zen_is_logged_in())) {
    $flag_disable_header = true;
}
if (!$jns_is_pos) require $template->get_template_dir('tpl_header.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_header.php';
?>
<main id="jnsMain" class="<?= $jns_is_pos ? 'container-fluid px-3 py-2' : 'container-xl py-4' ?>">
  <?php if (!$jns_is_pos && !$this_is_home_page && (DEFINE_BREADCRUMB_STATUS == '1' || DEFINE_BREADCRUMB_STATUS == '2')) { ?>
  <nav aria-label="Breadcrumb" class="jns-breadcrumb mb-3"><?= $breadcrumb->trail(' <span aria-hidden="true">›</span> ') ?></nav>
  <?php } ?>
  <?php
  // Contact map below the breadcrumb, everything else underneath: both the
  // contact_us form page and the Ceon /contact EZ-Page (pages_id 17).
  $jns_is_contact_page = (($_GET['main_page'] ?? '') === 'contact_us');
  if ($jns_is_contact_page && jns_tpl_enabled('JNS_TPL_MAP_ON_CONTACT', true)) {
      $jns_map_html = jns_tpl_map_html();
      if ($jns_map_html !== '') {
          $GLOBALS['jns_map_rendered'] = true;
  ?>
  <section class="jns-contact-map mb-4" aria-label="Store location map">
    <h2 class="h4">Visit Us</h2>
    <p class="mb-3"><?= jns_e(jns_store_name()) ?><?php $jns_addr = trim(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')); if ($jns_addr !== '') echo ', ' . jns_e($jns_addr); if (jns_store_phone() !== '') echo ' &middot; ' . jns_phone_link_html(); ?></p>
    <?= $jns_map_html ?>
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
if (!$jns_is_pos) require $template->get_template_dir('tpl_footer.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_footer.php';
$zco_notifier->notify('NOTIFY_FOOTER_END', $current_page);
if (!$jns_is_pos && jns_tpl_enabled('JNS_TPL_POPUP_CART', false)) { ?>
<div class="offcanvas offcanvas-end jns-cart-popup" tabindex="-1" id="jnsCartPopup"
     aria-labelledby="jnsCartPopupLabel" aria-live="polite"
     data-jns-cart-endpoint="<?= jns_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=jnsCart') ?>"
     data-jns-security-token="<?= jns_e($_SESSION['securityToken'] ?? '') ?>">
  <div class="offcanvas-header border-bottom">
    <h2 class="offcanvas-title h5" id="jnsCartPopupLabel">Your Cart</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close cart"></button>
  </div>
  <div class="offcanvas-body jns-cart-layout">
    <aside id="jnsCartPopupAccessories" class="jns-cart-accessories d-none" aria-label="You may also need"></aside>
    <div class="jns-cart-main d-flex flex-column">
    <div id="jnsFreeShippingBanner" class="jns-free-shipping" role="status">
      <?php $jns_fs_threshold = rtrim(rtrim(number_format((float)jns_tpl_setting('JNS_TPL_FREE_SHIPPING_THRESHOLD', '100'), 2), '0'), '.'); ?>
      <div id="jnsFreeShippingText" class="jns-free-shipping-text">FREE shipping on eligible orders over $<?= jns_e($jns_fs_threshold) ?></div>
      <div class="progress jns-free-shipping-progress" role="progressbar" aria-label="Progress toward free shipping" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="jnsFreeShippingBarWrap">
        <div id="jnsFreeShippingBar" class="progress-bar" style="width:0%"></div>
      </div>
      <p class="small text-muted mb-0 mt-2">FREE shipping applies to eligible items on orders over $<?= jns_e($jns_fs_threshold) ?>. Items that do not count toward the threshold have their shipping calculated at checkout.</p>
    </div>
    <div id="jnsCartPopupMessage" class="alert alert-success d-none" role="status"></div>
    <div id="jnsCartPopupItems" class="flex-grow-1"></div>
    <div class="border-top pt-3 mt-3">
      <?php /* Discount coupon + order instructions, ported from the old
       * test-site cart drawer (Dec 6 2026): one compact row each when
       * closed, so the footer stays short and the product list gets
       * the height. The collapsed row shows the saved state ("BF5
       * applied" / "Added: <preview>"), so nothing is hidden without
       * a trace. Both are closed by default; the state is filled by
       * the pop-up JS from the cart state response, so it survives
       * closing + reopening the pop-up. */ ?>
      <div class="mb-2">
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#jnsCartCouponBody" aria-expanded="false" aria-controls="jnsCartCouponBody">
          <span>Discount coupon</span>
          <span><span id="jnsCartCouponState" class="fw-semibold"></span> <span aria-hidden="true">&#9662;</span></span>
        </button>
        <div class="collapse mt-2" id="jnsCartCouponBody">
          <label class="form-label small mb-1" for="jnsCartCouponCode">Discount coupon</label>
          <div id="jnsCartCouponEntry">
            <div class="input-group input-group-sm mb-2">
              <input type="text" id="jnsCartCouponCode" class="form-control" placeholder="Enter coupon code" autocomplete="off" autocapitalize="characters">
              <button type="button" class="btn btn-primary" id="jnsCartCouponApply">Apply</button>
            </div>
            <select id="jnsCartCouponSelect" class="form-select form-select-sm d-none" aria-label="Choose a current promotion">
              <option value="">Or choose a current promotion&hellip;</option>
            </select>
          </div>
          <p id="jnsCartCouponError" class="small text-danger mb-1 d-none" role="alert"></p>
          <div id="jnsCartCouponApplied" class="d-none small">
            <span id="jnsCartCouponAppliedCode"></span>
            <button type="button" class="btn btn-link btn-sm p-0 ms-2" id="jnsCartCouponRemove">Remove</button>
          </div>
        </div>
      </div>
      <div class="mb-3">
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#jnsCartNotesBody" aria-expanded="false" aria-controls="jnsCartNotesBody">
          <span>Order instructions</span>
          <span><span id="jnsCartNotesState" class="fw-semibold small"></span> <span aria-hidden="true">&#9662;</span></span>
        </button>
        <div class="collapse mt-2" id="jnsCartNotesBody">
          <label class="form-label small mb-1" for="jnsCartNotesInput">Order instructions <span class="text-muted">(optional)</span></label>
          <textarea id="jnsCartNotesInput" class="form-control form-control-sm" rows="2" placeholder="Anything we should know? Delivery notes, gate codes, a good time to call&hellip;"></textarea>
          <p id="jnsCartNotesSaved" class="small text-success mb-0 d-none" aria-live="polite">Saved — it will show on your order.</p>
        </div>
      </div>
      <div id="jnsCartPopupDiscountRow" class="d-none d-flex justify-content-between mb-1">
        <span id="jnsCartPopupDiscountLabel">Discount</span><span id="jnsCartPopupDiscount"></span>
      </div>
      <div id="jnsCartPopupTotalRow" class="d-none d-flex justify-content-between fs-5 fw-bold mb-3">
        <span>Total</span><span id="jnsCartPopupTotal"></span>
      </div>
      <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
        <span>Subtotal</span><span id="jnsCartPopupSubtotal">$0.00</span>
      </div>
      <div class="d-grid gap-2">
        <a id="jnsCartPopupCheckout" class="btn btn-primary btn-lg" href="<?= jns_e(zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL')) ?>">Checkout</a>
        <a id="jnsCartPopupView" class="btn btn-outline-secondary" href="<?= jns_e(zen_href_link(FILENAME_SHOPPING_CART)) ?>">View Cart</a>
        <button type="button" class="btn btn-link" data-bs-dismiss="offcanvas">Continue Shopping</button>
      </div>
      <p class="small text-muted mt-2 mb-0">Shipping and tax calculated at checkout. Questions? Call <?= jns_phone_link_html() ?>.</p>
    </div>
    </div>
  </div>
</div>
<?php } ?>

<?php if (!$jns_is_pos && jns_tpl_enabled('JNS_TPL_QUICKVIEW', true)) { ?>
<div class="modal fade jns-quickview-modal" id="jnsQuickviewModal" tabindex="-1"
     aria-labelledby="jnsQuickviewTitle" aria-hidden="true"
     data-jns-quickview-endpoint="<?= jns_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=jnsQuickview') ?>"
     data-jns-security-token="<?= jns_e($_SESSION['securityToken'] ?? '') ?>">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
    <div class="modal-content rounded-4">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h5 visually-hidden" id="jnsQuickviewTitle">Product Quick View</h2>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close Quick View"></button>
      </div>
      <div class="modal-body pt-0" id="jnsQuickviewBody" aria-live="polite">
        <p class="text-muted mb-0">Loading product…</p>
      </div>
    </div>
  </div>
</div>
<?php } ?>
<?php
if (!$jns_is_pos && $this_is_home_page) {
    require_once $template->get_template_dir('jns_newsletter_popup.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_newsletter_popup.php';
    echo jns_newsletter_popup_html();
}
?>
<?php
if (!$jns_is_pos) {
    require_once $template->get_template_dir('jns_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_home_polish.php';
    echo jns_polish_footer_html();
    echo jns_google_customer_reviews_html();
}
?>
</body>
