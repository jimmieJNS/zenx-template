<?php
/** Homepage polish: sale countdown, shop by room,
 *  recently viewed, back-to-top, cookie notice.
 *  Settings: Tools > zenX Template Settings > Homepage Polish. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once __DIR__ . '/zenx_helpers.php';

/** Nearest real sale end: manual override, else active special/coupon
 *  expiring within the configured window. Returns [timestamp,label,url] or null. */
function zenx_sale_countdown_data() {
    global $db;
    if (!zenx_tpl_enabled('ZENX_TPL_COUNTDOWN_ENABLED', true)) return null;
    $now = time();
    $manual = trim(zenx_tpl_setting('ZENX_TPL_COUNTDOWN_MANUAL_END', ''));
    if ($manual !== '') {
        $ts = strtotime($manual);
        if ($ts && $ts > $now) {
            return [$ts, trim(zenx_tpl_setting('ZENX_TPL_COUNTDOWN_HEADING', 'Sale ends soon')), zen_href_link(FILENAME_SPECIALS)];
        }
        return null; // manual date set but past/invalid: stay hidden
    }
    $window = max(1, min(365, (int)zenx_tpl_setting('ZENX_TPL_COUNTDOWN_WINDOW_DAYS', '30'))) * 86400;
    $best = null;
    // Active specials with a real future expiry (0001-01-01 = no expiry).
    $r = $db->Execute("SELECT MIN(expires_date) AS ends, COUNT(*) AS n FROM " . TABLE_SPECIALS .
        " WHERE status = 1 AND expires_date > NOW()
          AND (specials_date_available IS NULL OR specials_date_available <= NOW())");
    if (!$r->EOF && !empty($r->fields['ends'])) {
        $ts = strtotime($r->fields['ends']);
        if ($ts > $now && $ts - $now <= $window) {
            $best = [$ts, 'Specials end soon', zen_href_link(FILENAME_SPECIALS)];
        }
    }
    // Active coupons expiring soon.
    if (defined('TABLE_COUPONS')) {
        $r = $db->Execute("SELECT coupon_code, coupon_type, coupon_amount, coupon_expire_date
            FROM " . TABLE_COUPONS . "
            WHERE coupon_active = 'Y' AND coupon_start_date <= NOW() AND coupon_expire_date > NOW()
            ORDER BY coupon_expire_date ASC LIMIT 5");
        while (!$r->EOF) {
            $ts = strtotime($r->fields['coupon_expire_date']);
            if ($ts > $now && $ts - $now <= $window && ($best === null || $ts < $best[0])) {
                $amount = ($r->fields['coupon_type'] === 'P')
                    ? rtrim(rtrim(number_format((float)$r->fields['coupon_amount'], 2), '0'), '.') . '% off'
                    : zenx_money($r->fields['coupon_amount']) . ' off';
                $best = [$ts, $amount . ' with code ' . $r->fields['coupon_code'] . ' ends soon',
                    zen_href_link(FILENAME_SPECIALS)];
            }
            $r->MoveNext();
        }
    }
    return $best;
}

function zenx_sale_countdown_html() {
    $data = zenx_sale_countdown_data();
    if (!$data) return '';
    [$ts, $label, $url] = $data;
    $heading = trim(zenx_tpl_setting('ZENX_TPL_COUNTDOWN_HEADING', 'Sale ends soon'));
    return '<section class="zenx-countdown mb-4" aria-label="Sale countdown">'
        . '<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">'
        . '<div><h2 class="h4 fw-bold mb-1">' . zenx_e($heading !== '' ? $heading : 'Sale ends soon') . '</h2>'
        . '<p class="mb-0">' . zenx_e($label) . ' — ends ' . zenx_e(date('M j, Y g:i A', $ts)) . '.</p></div>'
        . '<div class="d-flex align-items-center gap-3">'
        . '<div class="zenx-countdown-clock" data-zenx-countdown data-ends="' . (int)$ts . '" role="timer" aria-label="Time remaining">'
        . '<span><strong data-zenx-cd-d>–</strong><small>days</small></span>'
        . '<span><strong data-zenx-cd-h>–</strong><small>hrs</small></span>'
        . '<span><strong data-zenx-cd-m>–</strong><small>min</small></span>'
        . '<span><strong data-zenx-cd-s>–</strong><small>sec</small></span></div>'
        . '<a class="btn btn-light fw-semibold" href="' . zenx_url_e($url) . '">Shop Specials</a>'
        . '</div></div></section>';
}

/** Product-page sale countdown: this product's own active special expiry,
 *  shown in the buy box only when it ends within the configured window.
 *  Zen Cart specials expire at the start of expires_date, so the clock
 *  counts to that midnight. Settings: Template Settings > Product Page. */
function zenx_product_sale_countdown_html($products_id) {
    global $db;
    if (!zenx_tpl_enabled('ZENX_TPL_PRODUCT_COUNTDOWN_ENABLED', true)) return '';
    $products_id = (int)$products_id;
    if ($products_id <= 0) return '';
    $window = max(1, min(365, (int)zenx_tpl_setting('ZENX_TPL_PRODUCT_COUNTDOWN_WINDOW_DAYS', '30'))) * 86400;
    $r = $db->Execute("SELECT s.expires_date, s.specials_new_products_price, p.products_price
        FROM " . TABLE_SPECIALS . " s
        JOIN " . TABLE_PRODUCTS . " p ON p.products_id = s.products_id
        WHERE s.products_id = " . $products_id . "
          AND s.status = 1 AND p.products_status = 1
          AND s.expires_date > CURDATE()
          AND (s.specials_date_available IS NULL OR s.specials_date_available = '0001-01-01'
               OR s.specials_date_available <= CURDATE())
        ORDER BY s.expires_date ASC LIMIT 1");
    if ($r->EOF || empty($r->fields['expires_date'])) return '';
    // Only count down a real price cut.
    if ((float)$r->fields['specials_new_products_price'] <= 0
        || (float)$r->fields['specials_new_products_price'] >= (float)$r->fields['products_price']) return '';
    $ts = strtotime($r->fields['expires_date']);
    $now = time();
    if (!$ts || $ts <= $now || $ts - $now > $window) return '';
    $heading = trim(zenx_tpl_setting('ZENX_TPL_PRODUCT_COUNTDOWN_HEADING', 'Sale ends soon'));
    return '<section class="zenx-countdown zenx-countdown--product mb-3" aria-label="Sale countdown">'
        . '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">'
        . '<div><strong class="d-block">' . zenx_e($heading !== '' ? $heading : 'Sale ends soon') . '</strong>'
        . '<span class="small">Sale price ends ' . zenx_e(date('M j, Y', $ts - 60)) . '.</span></div>'
        . '<div class="zenx-countdown-clock" data-zenx-countdown data-ends="' . (int)$ts . '" role="timer" aria-label="Time remaining at this sale price">'
        . '<span><strong data-zenx-cd-d>–</strong><small>days</small></span>'
        . '<span><strong data-zenx-cd-h>–</strong><small>hrs</small></span>'
        . '<span><strong data-zenx-cd-m>–</strong><small>min</small></span>'
        . '<span><strong data-zenx-cd-s>–</strong><small>sec</small></span></div>'
        . '</div></section>';
}

/** Shop by category: the store's own top-level categories (up to 6). */
function zenx_shop_by_room_html() {
    global $db;
    if (!zenx_tpl_enabled('ZENX_TPL_SHOP_ROOM_ENABLED', true)) return '';
    $rooms = [];
    foreach (preg_split('/\r\n|\r|\n/', zenx_tpl_setting('ZENX_TPL_SHOP_ROOM_TILES', '')) as $zenx_tile_line) {
        $zenx_tile_parts = array_map('trim', explode('|', (string)$zenx_tile_line));
        if (count($zenx_tile_parts) >= 3 && $zenx_tile_parts[0] !== '' && (int)$zenx_tile_parts[2] > 0) {
            $rooms[] = [$zenx_tile_parts[0], $zenx_tile_parts[1], (int)$zenx_tile_parts[2], ''];
        }
    }
    if (!$rooms && !empty($db) && defined('TABLE_CATEGORIES') && defined('TABLE_CATEGORIES_DESCRIPTION')) {
        $r = $db->Execute("SELECT c.categories_id, c.categories_image, cd.categories_name
            FROM " . TABLE_CATEGORIES . " c
            LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd
              ON cd.categories_id = c.categories_id AND cd.language_id = " . (int)($_SESSION['languages_id'] ?? 1) . "
            WHERE c.parent_id = 0 AND c.categories_status = 1
            ORDER BY c.sort_order, cd.categories_name, c.categories_id LIMIT 6");
        while (!$r->EOF) {
            $label = trim((string)($r->fields['categories_name'] ?? ''));
            if ($label !== '') {
                $rooms[] = [$label, '', (int)$r->fields['categories_id'],
                            (string)($r->fields['categories_image'] ?? '')];
            }
            $r->MoveNext();
        }
    }
    if (!$rooms) return '';
    $heading = trim(zenx_tpl_setting('ZENX_TPL_SHOP_ROOM_HEADING', 'Shop by Category'));
    $html = '<section aria-labelledby="zenxShopRoom" class="mb-5">'
        . '<h2 id="zenxShopRoom" class="h3 fw-bold mb-3">' . zenx_e($heading !== '' ? $heading : 'Shop by Category') . '</h2>'
        . '<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3">';
    foreach ($rooms as [$label, $sub, $cid, $image]) {
        $img = $image !== '' ? DIR_WS_IMAGES . $image : '';
        $html .= '<div class="col"><a class="zenx-tile d-block text-decoration-none text-dark" href="'
            . zenx_url_e(zenx_category_url($cid)) . '"><span class="zenx-tile-img">'
            . ($img !== '' ? '<img src="' . zenx_e($img) . '" alt="" loading="lazy">'
                           : '<span class="zenx-tile-fallback" aria-hidden="true">' . zenx_e(mb_substr($label, 0, 1)) . '</span>')
            . '</span><span class="d-block p-3"><span class="fw-semibold d-block">' . zenx_e($label)
            . '</span>' . ($sub !== '' ? '<span class="small text-muted">' . zenx_e($sub) . '</span>' : '')
            . '</span></a></div>';
    }
    return $html . '</div></section>';
}

/** Recently viewed: ids from the zenx_recently_viewed cookie (set by JS on
 *  product pages), newest first. Hidden until the shopper views a product. */
function zenx_recently_viewed_html() {
    if (!zenx_tpl_enabled('ZENX_TPL_RECENTLY_VIEWED_ENABLED', true)) return '';
    $limit = max(2, min(12, (int)zenx_tpl_setting('ZENX_TPL_RECENTLY_VIEWED_LIMIT', '8')));
    $ids = [];
    foreach (explode(',', isset($_COOKIE['zenx_recently_viewed']) && is_string($_COOKIE['zenx_recently_viewed']) ? $_COOKIE['zenx_recently_viewed'] : '') as $id) {
        $id = (int)$id;
        if ($id > 0 && !in_array($id, $ids, true)) $ids[] = $id;
        if (count($ids) >= $limit) break;
    }
    if (!$ids) return '';
    $rows = zenx_product_rows($ids);
    if (!$rows) return '';
    // Preserve cookie order (newest first).
    $byId = [];
    foreach ($rows as $row) $byId[(int)$row['products_id']] = $row;
    $ordered = [];
    foreach ($ids as $id) if (isset($byId[$id])) $ordered[] = $byId[$id];
    if (!$ordered) return '';
    return '<section aria-labelledby="zenxRecentlyViewed" class="mb-5">'
        . '<div class="d-flex justify-content-between align-items-baseline">'
        . '<h2 id="zenxRecentlyViewed" class="h3 fw-bold mb-3">Recently Viewed</h2>'
        . '<button type="button" class="btn btn-link btn-sm" data-zenx-recent-clear>Clear</button></div>'
        . zenx_home_products_html($ordered, 'ZENX_TPL_HOME_RECENT_LAYOUT', 'Recently Viewed') . '</section>';
}

/** Back-to-top button + cookie notice (all pages, never POS). */
function zenx_polish_footer_html() {
    $html = '';
    if (zenx_tpl_enabled('ZENX_TPL_BACK_TO_TOP_ENABLED', true)) {
        $threshold = max(100, min(3000, (int)zenx_tpl_setting('ZENX_TPL_BACK_TO_TOP_THRESHOLD', '600')));
        $html .= '<button type="button" class="zenx-back-to-top" data-zenx-back-to-top data-threshold="'
            . $threshold . '" aria-label="Back to top" hidden>'
            . '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<path d="M12 19V5m0 0-6 6m6-6 6 6" stroke="currentColor" stroke-width="2.4" '
            . 'stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
    }
    if (zenx_tpl_enabled('ZENX_TPL_COOKIE_NOTICE_ENABLED', true)
        && ($_COOKIE['zenx_cookie_notice'] ?? '') !== 'accepted') {
        $text = trim(zenx_tpl_setting('ZENX_TPL_COOKIE_NOTICE_TEXT',
            'We use cookies to keep your cart, remember products you viewed, and improve the store.'));
        $html .= '<div class="zenx-cookie-notice" data-zenx-cookie-notice role="region" aria-label="Cookie notice">'
            . '<p class="mb-0">' . zenx_e($text !== '' ? $text : 'We use cookies to keep your cart and improve the store.')
            . ' <a href="' . zenx_url_e(zen_href_link(FILENAME_PRIVACY)) . '">Privacy Policy</a></p>'
            . '<button type="button" class="btn btn-primary" data-zenx-cookie-accept>Got it</button></div>';
    }
    return $html;
}

/** Homepage carousels: grid/carousel per homepage section.
 *  Settings: Tools > zenX Template Settings > Homepage Carousels.
 *  Every section defaults to grid (the current look); Best Sellers and
 *  Testimonials are new sections and default off. */
function zenx_home_layout($key) {
    return zenx_tpl_setting($key, 'grid') === 'carousel' ? 'carousel' : 'grid';
}

/** Wrap item HTML strings in a swipeable carousel with arrows/dots.
 *  $kind: products|categories|testimonials (controls item widths). */
function zenx_carousel_html($items, $label, $kind = 'products') {
    $items = array_values(array_filter((array)$items, 'strlen'));
    if (!$items) return '';
    static $seq = 0;
    $seq++;
    $id = 'zenxCarousel' . $seq;
    $autoplay = zenx_tpl_enabled('ZENX_TPL_CAROUSEL_AUTOPLAY', true) ? '1' : '0';
    $interval = max(3, min(15, (int)zenx_tpl_setting('ZENX_TPL_CAROUSEL_INTERVAL', '5'))) * 1000;
    $arrows = zenx_tpl_enabled('ZENX_TPL_CAROUSEL_ARROWS', true);
    $dots = zenx_tpl_enabled('ZENX_TPL_CAROUSEL_DOTS', true);
    $pause = zenx_tpl_enabled('ZENX_TPL_CAROUSEL_PAUSE_HOVER', true) ? '1' : '0';
    $html = '<div class="zenx-carousel zenx-carousel--' . zenx_e($kind) . '" data-zenx-carousel'
        . ' data-autoplay="' . $autoplay . '" data-interval="' . $interval . '"'
        . ' data-pause-hover="' . $pause . '" data-dots="' . ($dots ? '1' : '0') . '">';
    if ($arrows) {
        $html .= '<button type="button" class="zenx-carousel-btn" data-zenx-carousel-prev'
            . ' aria-controls="' . $id . '" aria-label="Scroll ' . zenx_e($label) . ' left">&#8249;</button>';
    }
    $html .= '<div class="zenx-carousel-track" id="' . $id . '" data-zenx-carousel-track'
        . ' tabindex="0" role="region" aria-label="' . zenx_e($label) . ' carousel">';
    foreach ($items as $item) $html .= $item;
    $html .= '</div>';
    if ($arrows) {
        $html .= '<button type="button" class="zenx-carousel-btn" data-zenx-carousel-next'
            . ' aria-controls="' . $id . '" aria-label="Scroll ' . zenx_e($label) . ' right">&#8250;</button>';
    }
    if ($dots) $html .= '<div class="zenx-carousel-dots" data-zenx-carousel-dots aria-hidden="true"></div>';
    return $html . '</div>';
}

/** Product rows as grid (default) or carousel, per section setting. */
function zenx_home_products_html($rows, $layoutKey, $label) {
    if (!$rows) return '';
    if (zenx_home_layout($layoutKey) !== 'carousel') return zenx_product_grid($rows);
    $items = [];
    foreach ($rows as $row) $items[] = zenx_product_card($row);
    return zenx_carousel_html($items, $label, 'products');
}

/** Best Sellers: active products ranked by units ordered. Hidden when
 *  the section is off or there is no order history. */
function zenx_best_sellers_html() {
    global $db;
    if (!zenx_tpl_enabled('ZENX_TPL_HOME_BESTSELLERS_ENABLED', false)) return '';
    $limit = max(4, min(24, (int)zenx_tpl_setting('ZENX_TPL_HOME_BESTSELLERS_LIMIT', '8')));
    $ids = [];
    $r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS .
        " WHERE products_status = 1 AND products_ordered > 0
          ORDER BY products_ordered DESC, products_id DESC LIMIT " . $limit);
    while (!$r->EOF) { $ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if (!$ids) return '';
    $rows = zenx_product_rows($ids);
    if (!$rows) return '';
    return '<section aria-labelledby="zenxBestSellers" class="mb-5">'
        . '<h2 id="zenxBestSellers" class="h3 fw-bold mb-3">Best Sellers</h2>'
        . zenx_home_products_html($rows, 'ZENX_TPL_HOME_BESTSELLERS_LAYOUT', 'Best Sellers')
        . '</section>';
}

/** Manual testimonials: Quote | Name | Detail per line. Slider (one at a
 *  time, default) or grid. Off and empty by default. */
function zenx_testimonials_html() {
    if (!zenx_tpl_enabled('ZENX_TPL_TESTIMONIALS_ENABLED', false)) return '';
    $entries = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)zenx_tpl_setting('ZENX_TPL_TESTIMONIALS_ENTRIES', '')) as $line) {
        $parts = array_map('trim', explode('|', $line, 3));
        if (($parts[0] ?? '') === '') continue;
        $entries[] = [$parts[0], $parts[1] ?? '', $parts[2] ?? ''];
        if (count($entries) >= 24) break;
    }
    if (!$entries) return '';
    $heading = trim(zenx_tpl_setting('ZENX_TPL_TESTIMONIALS_HEADING', 'What Our Customers Say'));
    if ($heading === '') $heading = 'What Our Customers Say';
    $cards = [];
    foreach ($entries as [$quote, $name, $detail]) {
        $card = '<figure class="zenx-testimonial-card">'
            . '<div class="zenx-review-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>'
            . '<blockquote class="zenx-testimonial-quote">&ldquo;' . zenx_e($quote) . '&rdquo;</blockquote>';
        if ($name !== '' || $detail !== '') {
            $card .= '<figcaption class="zenx-testimonial-author"><strong>' . zenx_e($name) . '</strong>'
                . ($detail !== '' ? '<br><span class="text-muted small">' . zenx_e($detail) . '</span>' : '')
                . '</figcaption>';
        }
        $cards[] = $card . '</figure>';
    }
    $layout = zenx_tpl_setting('ZENX_TPL_TESTIMONIALS_LAYOUT', 'slider') === 'grid' ? 'grid' : 'slider';
    if ($layout === 'grid') {
        $body = '<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">';
        foreach ($cards as $card) $body .= '<div class="col">' . $card . '</div>';
        $body .= '</div>';
    } else {
        $items = [];
        foreach ($cards as $card) $items[] = '<div class="zenx-carousel-item">' . $card . '</div>';
        $body = zenx_carousel_html($items, $heading, 'testimonials');
    }
    return '<section aria-labelledby="zenxTestimonials" class="mb-5">'
        . '<h2 id="zenxTestimonials" class="h3 fw-bold mb-3">' . zenx_e($heading) . '</h2>'
        . $body . '</section>';
}
