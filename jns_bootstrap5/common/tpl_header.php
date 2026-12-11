<?php
/** Universal Bootstrap 5 header. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
if ($messageStack->size('header') > 0) echo $messageStack->output('header');
if (!empty($_GET['error_message'])) echo '<div class="alert alert-danger m-2">' . zen_output_string_protected(urldecode($_GET['error_message'])) . '</div>';
if (!empty($_GET['info_message'])) echo '<div class="alert alert-info m-2">' . zen_output_string_protected($_GET['info_message']) . '</div>';
if (isset($flag_disable_header) && $flag_disable_header === true) return;
$jns_cart_count = isset($_SESSION['cart']) ? (int)$_SESSION['cart']->count_contents() : 0;
$jns_logged_in = zen_is_logged_in() && !zen_in_guest_checkout();
$jns_nav = jns_nav_items_visible();
$jns_sticky = jns_tpl_enabled('JNS_TPL_STICKY_HEADER', true);
$jns_mega = jns_tpl_enabled('JNS_TPL_MEGA_MENU', true);
$jns_mega_style = jns_tpl_setting('JNS_TPL_MEGA_MENU_STYLE', 'full');
if (!in_array($jns_mega_style, ['full', 'dropdown', 'vertical', 'simple'], true)) $jns_mega_style = 'full';
$jns_mega_pics = jns_tpl_enabled('JNS_TPL_MEGA_MENU_PICTURES', true);
$jns_mega_counts = $jns_mega && jns_tpl_enabled('JNS_TPL_MEGA_MENU_COUNTS', false)
    ? jns_category_product_counts() : [];
$jns_mega_cols = max(2, min(5, (int)jns_tpl_setting('JNS_TPL_MEGA_MENU_COLUMNS', '4')));
$jns_utility_position = jns_tpl_setting('JNS_TPL_UTILITY_POSITION', 'below-banner');
if (!in_array($jns_utility_position, ['below-banner', 'above-banner', 'below-nav'], true)) $jns_utility_position = 'below-banner';
$jns_utility_html = jns_utility_banner_html($jns_logged_in);
$jns_search_phrases_default = "Search entire store here..\nSearch products...\nSearch services...\nSearch brands...\nSearch by keyword...\nSearch by SKU, Brand or Model#...";
/* Decode repeatedly: scripted admin saves have re-encoded "&" into
   "&amp;amp;..." in this setting more than once; shoppers must never
   see the encoded form in the placeholder. */
$jns_search_phrases_raw = jns_tpl_setting('JNS_TPL_SEARCH_PLACEHOLDER_PHRASES', $jns_search_phrases_default);
for ($jns_decode_pass = 0; $jns_decode_pass < 5; $jns_decode_pass++) {
    $jns_decoded = html_entity_decode($jns_search_phrases_raw, ENT_QUOTES, 'UTF-8');
    if ($jns_decoded === $jns_search_phrases_raw) break;
    $jns_search_phrases_raw = $jns_decoded;
}
$jns_search_phrases = array_values(array_filter(array_map('trim',
    preg_split('/\R/', $jns_search_phrases_raw))));
if (!$jns_search_phrases) $jns_search_phrases = explode("\n", $jns_search_phrases_default);
$jns_search_rotate = jns_tpl_enabled('JNS_TPL_SEARCH_PLACEHOLDER_ROTATE', true)
    && count($jns_search_phrases) > 1;
$jns_search_speed = max(30, min(300, (int)jns_tpl_setting('JNS_TPL_SEARCH_PLACEHOLDER_SPEED', '85')));
$jns_suggest = jns_tpl_enabled('JNS_TPL_SEARCH_SUGGESTIONS', true);
$jns_suggest_min = max(1, min(10, (int)jns_tpl_setting('JNS_TPL_SEARCH_SUGGESTIONS_MIN_CHARS', '2')));
$jns_suggest_max = max(1, min(20, (int)jns_tpl_setting('JNS_TPL_SEARCH_SUGGESTIONS_MAX_RESULTS', '8')));
$jns_nav_subs = [];
$jns_nav_grandkids = [];
foreach ($jns_nav as [$jns_label_tmp, $jns_cat_tmp]) {
    if ($jns_cat_tmp > 0) $jns_nav_subs[$jns_cat_tmp] = jns_subcategories($jns_cat_tmp);
}
if ($jns_mega && $jns_mega_style !== 'simple') {
    $jns_sub_ids = [];
    foreach ($jns_nav_subs as $jns_sub_list) {
        foreach ($jns_sub_list as $jns_sub_tmp) $jns_sub_ids[] = (int)$jns_sub_tmp['categories_id'];
    }
    $jns_nav_grandkids = jns_subcategories_grouped($jns_sub_ids);
}
?>
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#jnsMain">Skip to main content</a>
<?php if ($jns_utility_position === 'above-banner') echo $jns_utility_html; ?>
<?php if (jns_tpl_enabled('JNS_TPL_BANNER_ENABLED', true)) { ?>
<div class="jns-topbar text-center py-2 px-3"><?= jns_e(jns_tpl_setting('JNS_TPL_BANNER_TEXT', 'Welcome — shop online or contact us for help')) ?></div>
<?php } ?>
<?php if ($jns_utility_position === 'below-banner') echo $jns_utility_html; ?>
<header class="jns-header border-bottom<?= $jns_sticky ? ' jns-header--sticky' : '' ?>">
  <div class="container-xl py-3 jns-header-main">
    <div class="row align-items-center g-3">
      <div class="col-12 col-lg-4">
        <a class="jns-logo text-decoration-none" href="<?= HTTP_SERVER . DIR_WS_CATALOG ?>" aria-label="<?= jns_e(jns_store_name()) ?> home">
          <?= jns_tpl_logo_html('header') ?>
        </a>
        <div class="small text-muted mt-1 jns-header-meta"><?php if (jns_tpl_enabled('JNS_TPL_HEADER_ADDRESS_ENABLED', true)) echo jns_e(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')) . '<br>'; ?><?php if (jns_tpl_enabled('JNS_TPL_HEADER_HOURS_ENABLED', true)) echo jns_e(jns_tpl_setting('JNS_TPL_HEADER_HOURS', '')); ?></div>
      </div>
      <div class="col-12 col-md-7 col-lg-5">
        <form class="d-flex position-relative jns-search-form" role="search" action="<?= zen_href_link(FILENAME_ADVANCED_SEARCH_RESULT, '', 'NONSSL', false) ?>" method="get">
          <input type="hidden" name="main_page" value="<?= FILENAME_ADVANCED_SEARCH_RESULT ?>">
          <label class="visually-hidden" for="jnsSearch">Search products</label>
          <input id="jnsSearch" class="form-control form-control-lg" type="search" name="keyword" placeholder="<?= jns_e($jns_search_phrases[0]) ?>" aria-label="Search products" autocomplete="off"<?= $jns_suggest ? ' role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="jnsSearchSuggestions" data-jns-search-suggest="1" data-jns-search-endpoint="' . jns_e(HTTP_SERVER . DIR_WS_CATALOG . 'ajax.php?act=jnsSearchSuggestions&method=suggest') . '" data-jns-search-min="' . $jns_suggest_min . '" data-jns-search-max="' . $jns_suggest_max . '" data-jns-security-token="' . jns_e($_SESSION['securityToken'] ?? '') . '"' : '' ?><?= $jns_search_rotate ? ' data-jns-search-phrases="' . jns_e(json_encode($jns_search_phrases, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" data-jns-search-speed="' . $jns_search_speed . '"' : '' ?> value="<?= jns_e($_GET['keyword'] ?? '') ?>">
          <button class="btn btn-primary btn-lg ms-2" type="submit">Search</button>
          <?php if ($jns_suggest) { ?><div id="jnsSearchSuggestions" class="jns-search-suggestions" role="listbox" aria-label="Search suggestions" hidden></div><?php } ?>
        </form>
        <?php if (jns_tpl_enabled('JNS_TPL_HEADER_PHONE_ENABLED', true)) { $jns_phone = jns_store_phone(); ?><div class="small mt-1 jns-header-phone"><a href="tel:+1<?= jns_e(preg_replace('/\D/', '', $jns_phone)) ?>" class="fw-semibold"><?= jns_e($jns_phone) ?></a> <?php $jns_text_phone = trim(jns_tpl_setting('JNS_TPL_HEADER_TEXT_PHONE', '')); if ($jns_text_phone !== '') { ?><span class="text-muted">· Text us @ <?= jns_e($jns_text_phone) ?></span><?php } ?></div><?php } ?>
      </div>
      <div class="col-12 col-md-5 col-lg-3 d-flex justify-content-md-end gap-2 jns-header-actions">
        <?php if ($jns_logged_in) { ?>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_ACCOUNT, '', 'SSL') ?>">My Account</a>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_LOGOFF, '', 'SSL') ?>">Log Off</a>
        <?php } else { ?>
          <a class="btn btn-outline-secondary" href="<?= zen_href_link(FILENAME_LOGIN, '', 'SSL') ?>">Sign In</a>
        <?php } ?>
        <a class="btn btn-primary position-relative" href="<?= zen_href_link(FILENAME_SHOPPING_CART, '', 'NONSSL') ?>"<?php if (jns_tpl_enabled('JNS_TPL_POPUP_CART', false)) { ?> data-jns-cart-open="1" data-bs-toggle="offcanvas" data-bs-target="#jnsCartPopup" aria-controls="jnsCartPopup"<?php } ?>>
          My Cart
          <span id="jnsCartCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger<?= $jns_cart_count > 0 ? '' : ' d-none' ?>"><?= $jns_cart_count ?><span class="visually-hidden">items in cart</span></span>
        </a>
      </div>
    </div>
  </div>
  <nav class="navbar navbar-expand-lg jns-nav<?= $jns_mega && $jns_mega_style === 'vertical' ? ' jns-nav--vertical' : '' ?>" aria-label="Main categories">
    <div class="container-xl">
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#jnsMobileNav" aria-controls="jnsMobileNav" aria-label="Open menu">
        <span class="navbar-toggler-icon"></span> <span class="fw-semibold">Shop Categories</span>
      </button>
      <?php if ($jns_mega && $jns_mega_style === 'vertical') { ?>
      <button class="btn btn-primary jns-vertical-toggle d-none d-lg-inline-flex align-items-center gap-2" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="jnsVerticalRail">
        <span aria-hidden="true">&#9776;</span> Shop Categories <span aria-hidden="true">&#8250;</span>
      </button>
      <?php } ?>
      <div class="collapse navbar-collapse<?= $jns_mega && $jns_mega_style === 'vertical' ? ' jns-vertical-rail' : '' ?>"<?= $jns_mega && $jns_mega_style === 'vertical' ? ' id="jnsVerticalRail"' : '' ?>>
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <?php foreach ($jns_nav as [$label, $cat_id]) {
              $url = $cat_id > 0 ? jns_category_url($cat_id) : zen_href_link('brands');
              $subs = $cat_id > 0 ? ($jns_nav_subs[$cat_id] ?? []) : [];
              $is_mega = $jns_mega && $jns_mega_style !== 'simple' && $subs;
              $banner = $is_mega ? jns_mega_banner($cat_id) : [];
          ?>
          <li class="nav-item <?= $subs ? 'dropdown' : '' ?><?= $is_mega ? ' jns-nav-item--mega' : ($subs ? ' jns-nav-item--simple' : '') ?><?= $is_mega && $jns_mega_style === 'full' ? ' position-static' : '' ?>">
            <?php if ($subs) { ?>
            <a class="nav-link dropdown-toggle<?= $is_mega ? ' jns-nav-link--mega' : ' jns-nav-link--simple' ?>" href="<?= jns_e($url) ?>"<?= $is_mega ? '' : ' role="button" data-bs-toggle="dropdown"' ?> aria-haspopup="true" aria-expanded="false"><?= jns_e($label) ?></a>
            <?php if ($is_mega) { ?>
            <div class="dropdown-menu jns-mega-menu jns-mega-menu--<?= jns_e($jns_mega_style) ?><?= $jns_mega_pics ? ' jns-mega-menu--pics' : '' ?>" style="--jns-mega-cols:<?= $jns_mega_cols ?>" aria-label="<?= jns_e($label) ?> subcategories">
              <div class="jns-mega-head">
                <a class="jns-mega-all" href="<?= jns_e($url) ?>">All <?= jns_e($label) ?> <span aria-hidden="true">&rarr;</span></a>
                <?php if (isset($jns_mega_counts[$cat_id])) { ?><span class="jns-mega-count"><?= number_format($jns_mega_counts[$cat_id]) ?> products</span><?php } ?>
              </div>
              <div class="jns-mega-layout<?= $banner && $banner['position'] === 'side' ? ' jns-mega-layout--side-banner' : '' ?>">
                <div class="jns-mega-grid">
                  <?php foreach ($subs as $sub) {
                      $sub_id = (int)$sub['categories_id'];
                      $sub_url = jns_category_url($sub_id, jns_cpath($sub_id));
                      $sub_img = $jns_mega_pics ? jns_category_image_url($sub['categories_image'] ?? '') : '';
                      $kids = array_slice($jns_nav_grandkids[$sub_id] ?? [], 0, 8);
                  ?>
                  <div class="jns-mega-col">
                    <a class="jns-mega-cat" href="<?= jns_e($sub_url) ?>">
                      <?php if ($sub_img) { ?><img src="<?= jns_e($sub_img) ?>" alt="" loading="lazy" decoding="async"><?php } ?>
                      <span><?= jns_e($sub['categories_name']) ?><?php if (isset($jns_mega_counts[$sub_id])) { ?> <span class="jns-mega-count">(<?= number_format($jns_mega_counts[$sub_id]) ?>)</span><?php } ?></span>
                    </a>
                    <?php if ($kids) { ?>
                    <ul class="jns-mega-kids">
                      <?php foreach ($kids as $kid) { ?>
                      <li><a href="<?= jns_e(jns_category_url((int)$kid['categories_id'], jns_cpath((int)$kid['categories_id']))) ?>"><?= jns_e($kid['categories_name']) ?></a></li>
                      <?php } ?>
                      <?php if (count($jns_nav_grandkids[$sub_id] ?? []) > 8) { ?>
                      <li><a class="jns-mega-more" href="<?= jns_e($sub_url) ?>">View all &rarr;</a></li>
                      <?php } ?>
                    </ul>
                    <?php } ?>
                  </div>
                  <?php } ?>
                </div>
                <?php if ($banner && $banner['position'] === 'side') echo jns_mega_banner_html($banner); ?>
              </div>
              <?php if ($banner && $banner['position'] === 'bottom') echo jns_mega_banner_html($banner); ?>
            </div>
            <?php } else { ?>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item fw-semibold" href="<?= jns_e($url) ?>">All <?= jns_e($label) ?></a></li>
              <?php foreach ($subs as $sub) { ?>
              <li><a class="dropdown-item" href="<?= jns_e(jns_category_url($sub['categories_id'], jns_cpath($sub['categories_id']))) ?>"><?= jns_e($sub['categories_name']) ?></a></li>
              <?php } ?>
            </ul>
            <?php } ?>
            <?php } else { ?>
            <a class="nav-link" href="<?= jns_e($url) ?>"><?= jns_e($label) ?></a>
            <?php } ?>
          </li>
          <?php } ?>
        </ul>
      </div>
    </div>
  </nav>
  <?php if ($jns_utility_position === 'below-nav') echo $jns_utility_html; ?>
  <div class="offcanvas offcanvas-start" tabindex="-1" id="jnsMobileNav" aria-labelledby="jnsMobileNavLabel">
    <div class="offcanvas-header">
      <h2 class="offcanvas-title h5" id="jnsMobileNavLabel">Shop JNS</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body">
      <div class="accordion accordion-flush jns-mobile-accordion <?= ($jns_mega && $jns_mega_style !== 'simple') ? 'jns-mobile-accordion--mega' . ($jns_mega_style === 'vertical' ? ' jns-mobile-accordion--vertical' : '') : 'jns-mobile-accordion--simple' ?>" id="jnsMobileAccordion">
        <?php foreach ($jns_nav as $jns_i => [$label, $cat_id]) {
            $url = $cat_id > 0 ? jns_category_url($cat_id) : zen_href_link('brands');
            $subs = $cat_id > 0 ? ($jns_nav_subs[$cat_id] ?? []) : [];
            $banner = ($jns_mega && $cat_id > 0) ? jns_mega_banner($cat_id) : [];
        ?>
        <div class="accordion-item">
          <?php if ($subs) { ?>
          <h3 class="accordion-header">
            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse"
              data-bs-target="#jnsMobileCat<?= $jns_i ?>" aria-expanded="false" aria-controls="jnsMobileCat<?= $jns_i ?>"><?= jns_e($label) ?></button>
          </h3>
          <div id="jnsMobileCat<?= $jns_i ?>" class="accordion-collapse collapse" data-bs-parent="#jnsMobileAccordion">
            <div class="accordion-body py-2">
              <div class="list-group list-group-flush">
                <a class="list-group-item list-group-item-action fw-semibold" href="<?= jns_e($url) ?>">All <?= jns_e($label) ?></a>
                <?php foreach ($subs as $sub) {
                    $sub_img = $jns_mega_pics ? jns_category_image_url($sub['categories_image'] ?? '') : '';
                ?>
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= jns_e(jns_category_url($sub['categories_id'], jns_cpath($sub['categories_id']))) ?>">
                  <?php if ($sub_img) { ?><img class="jns-mobile-cat-img" src="<?= jns_e($sub_img) ?>" alt="" loading="lazy" decoding="async"><?php } ?>
                  <span><?= jns_e($sub['categories_name']) ?><?php if (isset($jns_mega_counts[(int)$sub['categories_id']])) { ?> <span class="text-muted small">(<?= number_format($jns_mega_counts[(int)$sub['categories_id']]) ?>)</span><?php } ?></span>
                </a>
                <?php } ?>
              </div>
              <?php if ($banner) echo jns_mega_banner_html($banner, 'jns-mega-banner--mobile'); ?>
            </div>
          </div>
          <?php } else { ?>
          <a class="accordion-button collapsed fw-semibold text-decoration-none jns-mobile-accordion-link" href="<?= jns_e($url) ?>"><?= jns_e($label) ?></a>
          <?php } ?>
        </div>
        <?php } ?>
      </div>
      <hr>
      <p class="small text-muted"><?= jns_e(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')) ?><br><?= jns_e(jns_tpl_setting('JNS_TPL_HEADER_HOURS', '')) ?><br><?= jns_phone_link_html() ?></p>
    </div>
  </div>
</header>
