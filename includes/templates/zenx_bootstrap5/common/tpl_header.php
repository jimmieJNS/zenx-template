<?php
/** Universal Bootstrap 5 header. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
if ($messageStack->size('header') > 0) echo $messageStack->output('header');
if (!empty($_GET['error_message']) && is_string($_GET['error_message'])) echo '<div class="alert alert-danger m-2">' . zen_output_string_protected(urldecode($_GET['error_message'])) . '</div>';
if (!empty($_GET['info_message']) && is_string($_GET['info_message'])) echo '<div class="alert alert-info m-2">' . zen_output_string_protected($_GET['info_message']) . '</div>';
if (isset($flag_disable_header) && $flag_disable_header === true) return;
$zenx_cart_count = isset($_SESSION['cart']) ? (int)$_SESSION['cart']->count_contents() : 0;
$zenx_logged_in = zen_is_logged_in() && !zen_in_guest_checkout();
$zenx_nav = zenx_nav_items_visible();
$zenx_sticky = zenx_tpl_enabled('ZENX_TPL_STICKY_HEADER', true);
$zenx_mega = zenx_tpl_enabled('ZENX_TPL_MEGA_MENU', true);
$zenx_mega_style = zenx_tpl_setting('ZENX_TPL_MEGA_MENU_STYLE', 'full');
if (!in_array($zenx_mega_style, ['full', 'dropdown', 'vertical', 'simple'], true)) $zenx_mega_style = 'full';
$zenx_mega_pics = zenx_tpl_enabled('ZENX_TPL_MEGA_MENU_PICTURES', true);
$zenx_mega_counts = $zenx_mega && zenx_tpl_enabled('ZENX_TPL_MEGA_MENU_COUNTS', false)
    ? zenx_category_product_counts() : [];
$zenx_mega_cols = max(2, min(5, (int)zenx_tpl_setting('ZENX_TPL_MEGA_MENU_COLUMNS', '4')));
$zenx_utility_position = zenx_tpl_setting('ZENX_TPL_UTILITY_POSITION', 'below-banner');
if (!in_array($zenx_utility_position, ['below-banner', 'above-banner', 'below-nav'], true)) $zenx_utility_position = 'below-banner';
$zenx_utility_html = zenx_utility_banner_html($zenx_logged_in);
$zenx_search_phrases_default = "Search entire store here..\nSearch products...\nSearch services...\nSearch brands...\nSearch by keyword...\nSearch by SKU, Brand or Model#...";
/* Decode repeatedly: scripted admin saves have re-encoded "&" into
   "&amp;amp;..." in this setting more than once; shoppers must never
   see the encoded form in the placeholder. */
$zenx_search_phrases_raw = zenx_tpl_setting('ZENX_TPL_SEARCH_PLACEHOLDER_PHRASES', $zenx_search_phrases_default);
for ($zenx_decode_pass = 0; $zenx_decode_pass < 5; $zenx_decode_pass++) {
    $zenx_decoded = html_entity_decode($zenx_search_phrases_raw, ENT_QUOTES, 'UTF-8');
    if ($zenx_decoded === $zenx_search_phrases_raw) break;
    $zenx_search_phrases_raw = $zenx_decoded;
}
$zenx_search_phrases = array_values(array_filter(array_map('trim',
    preg_split('/\R/', $zenx_search_phrases_raw))));
if (!$zenx_search_phrases) $zenx_search_phrases = explode("\n", $zenx_search_phrases_default);
$zenx_search_rotate = zenx_tpl_enabled('ZENX_TPL_SEARCH_PLACEHOLDER_ROTATE', true)
    && count($zenx_search_phrases) > 1;
$zenx_search_speed = max(30, min(300, (int)zenx_tpl_setting('ZENX_TPL_SEARCH_PLACEHOLDER_SPEED', '85')));
$zenx_suggest = zenx_search_suggestions_enabled();
$zenx_suggest_min = max(1, min(10, (int)zenx_tpl_setting('ZENX_TPL_SEARCH_SUGGESTIONS_MIN_CHARS', '2')));
$zenx_suggest_max = max(1, min(20, (int)zenx_tpl_setting('ZENX_TPL_SEARCH_SUGGESTIONS_MAX_RESULTS', '8')));
$zenx_nav_subs = [];
$zenx_nav_grandkids = [];
foreach ($zenx_nav as [$zenx_label_tmp, $zenx_cat_tmp]) {
    if ($zenx_cat_tmp > 0) $zenx_nav_subs[$zenx_cat_tmp] = zenx_subcategories($zenx_cat_tmp);
}
if ($zenx_mega && $zenx_mega_style !== 'simple') {
    $zenx_sub_ids = [];
    foreach ($zenx_nav_subs as $zenx_sub_list) {
        foreach ($zenx_sub_list as $zenx_sub_tmp) $zenx_sub_ids[] = (int)$zenx_sub_tmp['categories_id'];
    }
    $zenx_nav_grandkids = zenx_subcategories_grouped($zenx_sub_ids);
}
?>
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#zenxMain">Skip to main content</a>
<?php if ($zenx_utility_position === 'above-banner') echo $zenx_utility_html; ?>
<?php if (zenx_tpl_enabled('ZENX_TPL_BANNER_ENABLED', true)) { ?>
<div class="zenx-topbar text-center py-2 px-3"><?= zenx_e(zenx_tpl_setting('ZENX_TPL_BANNER_TEXT', 'Welcome — shop online or contact us for help')) ?></div>
<?php } ?>
<?php if ($zenx_utility_position === 'below-banner') echo $zenx_utility_html; ?>
<header class="zenx-header border-bottom<?= $zenx_sticky ? ' zenx-header--sticky' : '' ?>">
  <div class="container-xl py-3 zenx-header-main">
    <div class="row align-items-center g-3">
      <div class="col-12 col-lg-4">
        <a class="zenx-logo text-decoration-none" href="<?= HTTP_SERVER . DIR_WS_CATALOG ?>" aria-label="<?= zenx_e(zenx_store_name()) ?> home">
          <?= zenx_tpl_logo_html('header') ?>
        </a>
        <div class="small text-muted mt-1 zenx-header-meta"><?php if (zenx_tpl_enabled('ZENX_TPL_HEADER_ADDRESS_ENABLED', true)) echo zenx_e(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', '')) . '<br>'; ?><?php if (zenx_tpl_enabled('ZENX_TPL_HEADER_HOURS_ENABLED', true)) echo zenx_e(zenx_tpl_setting('ZENX_TPL_HEADER_HOURS', '')); ?></div>
      </div>
      <div class="col-12 col-md-7 col-lg-5">
        <form class="d-flex position-relative zenx-search-form" role="search" action="<?= zen_href_link(FILENAME_ADVANCED_SEARCH_RESULT, '', 'NONSSL', false) ?>" method="get">
          <input type="hidden" name="main_page" value="<?= FILENAME_ADVANCED_SEARCH_RESULT ?>">
          <label class="visually-hidden" for="zenxSearch">Search products</label>
          <input id="zenxSearch" class="form-control form-control-lg" type="search" name="keyword" placeholder="<?= zenx_e($zenx_search_phrases[0]) ?>" aria-label="Search products" autocomplete="off"<?= $zenx_suggest ? ' role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="zenxSearchSuggestions" data-zenx-search-suggest="1" data-zenx-search-endpoint="' . zenx_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=' . zenx_ajax_act_name('SearchSuggestions') . '&method=suggest') . '" data-zenx-search-min="' . $zenx_suggest_min . '" data-zenx-search-max="' . $zenx_suggest_max . '" data-zenx-security-token="' . zenx_e($_SESSION['securityToken'] ?? '') . '"' : '' ?><?= $zenx_search_rotate ? ' data-zenx-search-phrases="' . zenx_e(json_encode($zenx_search_phrases, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" data-zenx-search-speed="' . $zenx_search_speed . '"' : '' ?> value="<?= zenx_e(isset($_GET['keyword']) && is_string($_GET['keyword']) ? $_GET['keyword'] : '') ?>">
          <button class="btn btn-primary btn-lg ms-2" type="submit">Search</button>
          <?php if ($zenx_suggest) { ?><div id="zenxSearchSuggestions" class="zenx-search-suggestions" role="listbox" aria-label="Search suggestions" hidden></div><?php } ?>
        </form>
        <?php if (zenx_tpl_enabled('ZENX_TPL_HEADER_PHONE_ENABLED', true)) { $zenx_phone = zenx_store_phone(); $zenx_text_phone = trim(zenx_tpl_setting('ZENX_TPL_HEADER_TEXT_PHONE', '')); if ($zenx_phone !== '' || $zenx_text_phone !== '') { ?><div class="small mt-1 zenx-header-phone"><?php if ($zenx_phone !== '') echo zenx_phone_link_html(null, $zenx_phone, 'fw-semibold'); ?><?php if ($zenx_text_phone !== '') { ?> <span class="text-muted"><?php if ($zenx_phone !== '') echo '· '; ?>Text us @ <?= zenx_phone_link_html(null, $zenx_text_phone) ?></span><?php } ?></div><?php } } ?>
      </div>
      <div class="col-12 col-md-5 col-lg-3 d-flex justify-content-md-end gap-2 zenx-header-actions">
        <?php if ($zenx_logged_in) { ?>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_ACCOUNT, '', 'SSL') ?>">My Account</a>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_LOGOFF, '', 'SSL') ?>">Log Off</a>
        <?php } else { ?>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_LOGIN, '', 'SSL') ?>">Sign In</a>
        <?php } ?>
        <a class="btn btn-primary position-relative" href="<?= zen_href_link(FILENAME_SHOPPING_CART, '', 'NONSSL') ?>"<?php if (zenx_tpl_enabled('ZENX_TPL_POPUP_CART', false)) { ?> data-zenx-cart-open="1" data-bs-toggle="offcanvas" data-bs-target="#zenxCartPopup" aria-controls="zenxCartPopup"<?php } ?>>
          My Cart
          <span id="zenxCartCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger<?= $zenx_cart_count > 0 ? '' : ' d-none' ?>"><?= $zenx_cart_count ?><span class="visually-hidden">items in cart</span></span>
        </a>
      </div>
    </div>
  </div>
  <nav class="navbar navbar-expand-lg zenx-nav<?= $zenx_mega && $zenx_mega_style === 'vertical' ? ' zenx-nav--vertical' : '' ?>" aria-label="Main categories">
    <div class="container-xl">
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#zenxMobileNav" aria-controls="zenxMobileNav" aria-label="Open menu">
        <span class="navbar-toggler-icon"></span> <span class="fw-semibold">Shop Categories</span>
      </button>
      <?php if ($zenx_mega && $zenx_mega_style === 'vertical') { ?>
      <button class="btn btn-primary zenx-vertical-toggle d-none d-lg-inline-flex align-items-center gap-2" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="zenxVerticalRail">
        <span aria-hidden="true">&#9776;</span> Shop Categories <span aria-hidden="true">&#8250;</span>
      </button>
      <?php } ?>
      <div class="collapse navbar-collapse<?= $zenx_mega && $zenx_mega_style === 'vertical' ? ' zenx-vertical-rail' : '' ?>"<?= $zenx_mega && $zenx_mega_style === 'vertical' ? ' id="zenxVerticalRail"' : '' ?>>
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <?php foreach ($zenx_nav as [$label, $cat_id]) {
              $url = $cat_id > 0 ? zenx_category_url($cat_id) : zen_href_link('brands');
              $subs = $cat_id > 0 ? ($zenx_nav_subs[$cat_id] ?? []) : [];
              $is_mega = $zenx_mega && $zenx_mega_style !== 'simple' && $subs;
              $banner = $is_mega ? zenx_mega_banner($cat_id) : [];
          ?>
          <li class="nav-item <?= $subs ? 'dropdown' : '' ?><?= $is_mega ? ' zenx-nav-item--mega' : ($subs ? ' zenx-nav-item--simple' : '') ?><?= $is_mega && $zenx_mega_style === 'full' ? ' position-static' : '' ?>">
            <?php if ($subs) { ?>
            <a class="nav-link dropdown-toggle<?= $is_mega ? ' zenx-nav-link--mega' : ' zenx-nav-link--simple' ?>" href="<?= zenx_url_e($url) ?>"<?= $is_mega ? '' : ' role="button" data-bs-toggle="dropdown"' ?> aria-haspopup="true" aria-expanded="false"><?= zenx_e($label) ?></a>
            <?php if ($is_mega) { ?>
            <div class="dropdown-menu zenx-mega-menu zenx-mega-menu--<?= zenx_e($zenx_mega_style) ?><?= $zenx_mega_pics ? ' zenx-mega-menu--pics' : '' ?>" style="--zenx-mega-cols:<?= $zenx_mega_cols ?>" aria-label="<?= zenx_e($label) ?> subcategories">
              <div class="zenx-mega-head">
                <a class="zenx-mega-all" href="<?= zenx_url_e($url) ?>">All <?= zenx_e($label) ?> <span aria-hidden="true">&rarr;</span></a>
                <?php if (isset($zenx_mega_counts[$cat_id])) { ?><span class="zenx-mega-count"><?= number_format($zenx_mega_counts[$cat_id]) ?> products</span><?php } ?>
              </div>
              <div class="zenx-mega-layout<?= $banner && $banner['position'] === 'side' ? ' zenx-mega-layout--side-banner' : '' ?>">
                <div class="zenx-mega-grid">
                  <?php foreach ($subs as $sub) {
                      $sub_id = (int)$sub['categories_id'];
                      $sub_url = zenx_category_url($sub_id, zenx_cpath($sub_id));
                      $sub_img = $zenx_mega_pics ? zenx_category_image_url($sub['categories_image'] ?? '') : '';
                      $kids = array_slice($zenx_nav_grandkids[$sub_id] ?? [], 0, 8);
                  ?>
                  <div class="zenx-mega-col">
                    <a class="zenx-mega-cat" href="<?= zenx_url_e($sub_url) ?>">
                      <?php if ($sub_img) { ?><img src="<?= zenx_e($sub_img) ?>" alt="" loading="lazy" decoding="async"><?php } ?>
                      <span><?= zenx_e($sub['categories_name']) ?><?php if (isset($zenx_mega_counts[$sub_id])) { ?> <span class="zenx-mega-count">(<?= number_format($zenx_mega_counts[$sub_id]) ?>)</span><?php } ?></span>
                    </a>
                    <?php if ($kids) { ?>
                    <ul class="zenx-mega-kids">
                      <?php foreach ($kids as $kid) { ?>
                      <li><a href="<?= zenx_url_e(zenx_category_url((int)$kid['categories_id'], zenx_cpath((int)$kid['categories_id']))) ?>"><?= zenx_e($kid['categories_name']) ?></a></li>
                      <?php } ?>
                      <?php if (count($zenx_nav_grandkids[$sub_id] ?? []) > 8) { ?>
                      <li><a class="zenx-mega-more" href="<?= zenx_url_e($sub_url) ?>">View all &rarr;</a></li>
                      <?php } ?>
                    </ul>
                    <?php } ?>
                  </div>
                  <?php } ?>
                </div>
                <?php if ($banner && $banner['position'] === 'side') echo zenx_mega_banner_html($banner); ?>
              </div>
              <?php if ($banner && $banner['position'] === 'bottom') echo zenx_mega_banner_html($banner); ?>
            </div>
            <?php } else { ?>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item fw-semibold" href="<?= zenx_url_e($url) ?>">All <?= zenx_e($label) ?></a></li>
              <?php foreach ($subs as $sub) { ?>
              <li><a class="dropdown-item" href="<?= zenx_url_e(zenx_category_url($sub['categories_id'], zenx_cpath($sub['categories_id']))) ?>"><?= zenx_e($sub['categories_name']) ?></a></li>
              <?php } ?>
            </ul>
            <?php } ?>
            <?php } else { ?>
            <a class="nav-link" href="<?= zenx_url_e($url) ?>"><?= zenx_e($label) ?></a>
            <?php } ?>
          </li>
          <?php } ?>
        </ul>
      </div>
    </div>
  </nav>
  <?php if ($zenx_utility_position === 'below-nav') echo $zenx_utility_html; ?>
  <div class="offcanvas offcanvas-start" tabindex="-1" id="zenxMobileNav" aria-labelledby="zenxMobileNavLabel">
    <div class="offcanvas-header">
      <h2 class="offcanvas-title h5" id="zenxMobileNavLabel">Shop <?= zenx_e(zenx_store_name()) ?></h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body">
      <div class="accordion accordion-flush zenx-mobile-accordion <?= ($zenx_mega && $zenx_mega_style !== 'simple') ? 'zenx-mobile-accordion--mega' . ($zenx_mega_style === 'vertical' ? ' zenx-mobile-accordion--vertical' : '') : 'zenx-mobile-accordion--simple' ?>" id="zenxMobileAccordion">
        <?php foreach ($zenx_nav as $zenx_i => [$label, $cat_id]) {
            $url = $cat_id > 0 ? zenx_category_url($cat_id) : zen_href_link('brands');
            $subs = $cat_id > 0 ? ($zenx_nav_subs[$cat_id] ?? []) : [];
            $banner = ($zenx_mega && $cat_id > 0) ? zenx_mega_banner($cat_id) : [];
        ?>
        <div class="accordion-item">
          <?php if ($subs) { ?>
          <h3 class="accordion-header">
            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse"
              data-bs-target="#zenxMobileCat<?= $zenx_i ?>" aria-expanded="false" aria-controls="zenxMobileCat<?= $zenx_i ?>"><?= zenx_e($label) ?></button>
          </h3>
          <div id="zenxMobileCat<?= $zenx_i ?>" class="accordion-collapse collapse" data-bs-parent="#zenxMobileAccordion">
            <div class="accordion-body py-2">
              <div class="list-group list-group-flush">
                <a class="list-group-item list-group-item-action fw-semibold" href="<?= zenx_url_e($url) ?>">All <?= zenx_e($label) ?></a>
                <?php foreach ($subs as $sub) {
                    $sub_img = $zenx_mega_pics ? zenx_category_image_url($sub['categories_image'] ?? '') : '';
                ?>
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= zenx_url_e(zenx_category_url($sub['categories_id'], zenx_cpath($sub['categories_id']))) ?>">
                  <?php if ($sub_img) { ?><img class="zenx-mobile-cat-img" src="<?= zenx_e($sub_img) ?>" alt="" loading="lazy" decoding="async"><?php } ?>
                  <span><?= zenx_e($sub['categories_name']) ?><?php if (isset($zenx_mega_counts[(int)$sub['categories_id']])) { ?> <span class="text-muted small">(<?= number_format($zenx_mega_counts[(int)$sub['categories_id']]) ?>)</span><?php } ?></span>
                </a>
                <?php } ?>
              </div>
              <?php if ($banner) echo zenx_mega_banner_html($banner, 'zenx-mega-banner--mobile'); ?>
            </div>
          </div>
          <?php } else { ?>
          <a class="accordion-button collapsed fw-semibold text-decoration-none zenx-mobile-accordion-link" href="<?= zenx_url_e($url) ?>"><?= zenx_e($label) ?></a>
          <?php } ?>
        </div>
        <?php } ?>
      </div>
      <hr>
      <?php $zenx_mobile_contact = array_filter([zenx_e(trim(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', ''))), zenx_e(trim(zenx_tpl_setting('ZENX_TPL_HEADER_HOURS', ''))), zenx_phone_link_html()]); if ($zenx_mobile_contact) { ?><p class="small text-muted"><?= implode('<br>', $zenx_mobile_contact) ?></p><?php } ?>
    </div>
  </div>
</header>
