<?php
/** zenX product page. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
require_once $template->get_template_dir('zenx_volume_savings.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_volume_savings.php';
require_once $template->get_template_dir('zenx_free_shipping.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_free_shipping.php';
require_once $template->get_template_dir('zenx_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_home_polish.php';

$zenx_pid = isset($_GET['products_id']) && is_scalar($_GET['products_id']) ? (int)$_GET['products_id'] : 0;
$zenx_rows = zenx_product_rows([$zenx_pid]);
$zenx_p = $zenx_rows[0] ?? null;
if (!$zenx_p) { $zenx_call = zenx_call_us_phone_link_html(); echo '<p class="alert alert-warning">Product not found.' . ($zenx_call !== '' ? ' Call us at ' . $zenx_call . '.' : '') . '</p>'; return; }
$r = $db->Execute("SELECT products_description, products_url FROM " . TABLE_PRODUCTS_DESCRIPTION . "
    WHERE products_id = $zenx_pid AND language_id = " . (int)$_SESSION['languages_id'] . " LIMIT 1");
$zenx_desc = $r->EOF ? '' : $r->fields['products_description'];
$zenx_master = (int)$zenx_p['master_categories_id'];
// Product polish: Prop 65 flag + availability wording.
// Availability follows the same rules as the stock badge: a Stock item with
// quantity on hand is in the store, a Stock item at qty 0 is out of stock,
// and everything else (DropShips flooring / Special Order) ships from the
// vendor. This matches live's "Ships from Vendor / Ships from our store /
// Out of Stock" wording without contradicting the DropShips/In Stock badge.
$zenx_prop_65 = 0;
$r = $db->Execute("SHOW COLUMNS FROM " . TABLE_PRODUCTS . " LIKE 'prop_65'");
if (!$r->EOF) {
    $r = $db->Execute("SELECT prop_65 FROM " . TABLE_PRODUCTS . " WHERE products_id = $zenx_pid LIMIT 1");
    if (!$r->EOF) $zenx_prop_65 = (int)$r->fields['prop_65'];
}
if (!zenx_has_shipping_column()) {
    // Stock store (no Shipping column): quantity on hand decides, the
    // same fallback as the stock badge — never "Ships from Vendor".
    $zenx_availability = (float)($zenx_p['products_quantity'] ?? 0) > 0
        ? zenx_label('ZENX_TPL_LABEL_IN_STOCK', 'In Stock') : zenx_label('ZENX_TPL_LABEL_SPECIAL_ORDER', 'Special Order');
} elseif (strcasecmp(trim((string)($zenx_p['Shipping'] ?? '')), zenx_stock_value()) === 0) {
    $zenx_availability = (float)($zenx_p['products_quantity'] ?? 0) > 0
        ? zenx_label('ZENX_TPL_LABEL_IN_STORE', 'In Store — Ships from our store')
        : zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor');
} elseif (trim((string)($zenx_p['Shipping'] ?? '')) !== '' || !empty($zenx_p['ships_from_vendor'])
    || zenx_in_named_tree((int)($zenx_p['master_categories_id'] ?? 0), [zenx_flooring_name()])) {
    $zenx_availability = zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor');
} else {
    $zenx_availability = zenx_label('ZENX_TPL_LABEL_SPECIAL_ORDER', 'Special Order');
}
// Short description for the buy box: first ~300 chars of plain description
// text. Only shown when the full description is longer, so the buy box never
// duplicates the whole Description tab. Tables/figures/spec blocks are
// stripped first so flooring spec tables don't leak cell text into the box.
$zenx_short_desc = '';
$zenx_desc_plain = preg_replace('#<(script|style|table|figure|details)[^>]*>.*?</\1>#is', ' ', (string)$zenx_desc);
$zenx_desc_plain = html_entity_decode(strip_tags((string)$zenx_desc_plain), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$zenx_desc_plain = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $zenx_desc_plain)));
if (mb_strlen($zenx_desc_plain) > 340) {
    $zenx_short_desc = mb_substr($zenx_desc_plain, 0, 300);
    $zenx_cut = mb_strrpos($zenx_short_desc, ' ');
    if ($zenx_cut !== false && $zenx_cut > 200) $zenx_short_desc = mb_substr($zenx_short_desc, 0, $zenx_cut);
    $zenx_short_desc = rtrim($zenx_short_desc, " \t\n\r\0\x0B.,;:") . '…';
}

// Gallery: main + database additional images (zenX Additional Images
// manager, sort order) + filename-based images (_01, _02, ... room scenes)
$zenx_images = zenx_gallery_images($zenx_p['products_image'] ?? '', 20, $zenx_pid);
// Product videos: legacy YouTube rows plus uploaded MP4/WebM and Vimeo.
// Every enabled video gets its own gallery slide, in admin sort order.
$zenx_videos = [];
$zenx_videos_table = zenx_resolved_table('products_videos');
if ($zenx_videos_table !== '') {
    $zenx_video_columns = [];
    $r = $db->Execute("SHOW COLUMNS FROM " . $zenx_videos_table);
    while (!$r->EOF) { $zenx_video_columns[$r->fields['Field']] = true; $r->MoveNext(); }
    $zenx_video_select = "id, youtube_id";
    foreach (['video_type', 'video_url', 'title', 'poster_image', 'sort_order', 'status', 'mime_type'] as $zenx_col) {
        $zenx_video_select .= isset($zenx_video_columns[$zenx_col]) ? ", $zenx_col" : ", '' AS $zenx_col";
    }
    $zenx_video_where = isset($zenx_video_columns['status']) ? " AND status = 1" : "";
    $zenx_video_order = isset($zenx_video_columns['sort_order']) ? "sort_order, id" : "id";
    $r = $db->Execute("SELECT $zenx_video_select FROM " . $zenx_videos_table . " WHERE products_id = $zenx_pid$zenx_video_where ORDER BY $zenx_video_order");
    while (!$r->EOF) {
        $row = $r->fields;
        $type = trim((string)($row['video_type'] ?? '')) ?: 'youtube';
        $title = trim((string)($row['title'] ?? '')) ?: ($zenx_p['products_name'] . ' — video');
        $poster = trim((string)($row['poster_image'] ?? ''));
        $poster_url = $poster !== '' ? DIR_WS_IMAGES . ltrim($poster, '/') : '';
        $href = '';
        if ($type === 'youtube') {
            $youtube_id = trim((string)$row['youtube_id']);
            if (!preg_match('/^[A-Za-z0-9_-]{6,20}$/', $youtube_id)) { $r->MoveNext(); continue; }
            $href = 'https://www.youtube.com/watch?v=' . $youtube_id;
            if ($poster_url === '') $poster_url = 'https://i.ytimg.com/vi/' . $youtube_id . '/hqdefault.jpg';
        } elseif ($type === 'vimeo') {
            if (!preg_match('#^https://vimeo\.com/(\d{5,20})$#', trim((string)$row['video_url']))) { $r->MoveNext(); continue; }
            $href = trim((string)$row['video_url']);
        } elseif ($type === 'upload') {
            $path = ltrim(trim((string)$row['video_url']), '/');
            if (!preg_match('#^product_videos/\d+/[A-Za-z0-9._-]+\.(?:mp4|webm)$#i', $path)) { $r->MoveNext(); continue; }
            $href = DIR_WS_IMAGES . $path;
        } else {
            $r->MoveNext();
            continue;
        }
        if ($poster_url === '' && $zenx_images) $poster_url = DIR_WS_IMAGES . $zenx_images[0];
        $zenx_videos[] = [
            'type' => $type,
            'href' => $href,
            'title' => $title,
            'poster' => $poster_url,
            'mime' => trim((string)($row['mime_type'] ?? '')),
        ];
        $r->MoveNext();
    }
}
$zenx_slide_count = count($zenx_images) + count($zenx_videos);
$zenx_image_style = zenx_tpl_image_style();
$zenx_gallery_is_slider = in_array($zenx_image_style, ['slider-lightbox', 'slider-zoom-lightbox'], true);
$zenx_gallery_is_elevate = in_array($zenx_image_style, ['elevate-vertical', 'elevate-horizontal'], true);
$zenx_gallery_lightbox = $zenx_image_style !== 'zen-default';
$zenx_thumb_position = $zenx_image_style === 'elevate-vertical' ? 'left'
    : ($zenx_image_style === 'elevate-horizontal' ? 'bottom' : zenx_tpl_thumb_position());
// Collection Colors: sister colors are color-to-color xsell links within the same
// master category (live convention); other xsell links are Available Accessories.
// Flooring only, with pad/molding/adhesive suppression.
$zenx_swatches = [];
$zenx_accessories = [];
$zenx_xsell_table = zenx_resolved_table('products_xsell');
if ($zenx_xsell_table !== '') {
    $r = $db->Execute("SELECT xsell_id FROM " . $zenx_xsell_table . " WHERE products_id = $zenx_pid ORDER BY sort_order, xsell_id LIMIT 60");
    $ids = [];
    while (!$r->EOF) { $ids[] = (int)$r->fields['xsell_id']; $r->MoveNext(); }
    $ids = array_values(array_diff(array_unique($ids), [$zenx_pid]));
    if ($ids) {
        $rows = zenx_product_rows($ids);
        foreach ($rows as $row) {
            if ((int)$row['master_categories_id'] === $zenx_master && zenx_swatches_allowed($zenx_master, $zenx_p['products_name'])) {
                $zenx_swatches[] = $row;
            } else {
                $zenx_accessories[] = $row;
            }
        }
        if ($zenx_swatches) array_unshift($zenx_swatches, $zenx_p);
        $zenx_accessories = array_slice($zenx_accessories, 0, 8);
    }
}
// Sister colors fallback: all products in the same collection (master) category.
if (!$zenx_swatches && zenx_swatches_allowed($zenx_master, $zenx_p['products_name'])) {
    $r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $zenx_master ORDER BY products_id LIMIT 61");
    $ids = [];
    while (!$r->EOF) { $ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if (count($ids) > 1 && count($ids) <= 60) $zenx_swatches = zenx_product_rows($ids);
}
$zenx_min = (float)($zenx_p['products_quantity_order_min'] ?? 1);
if ($zenx_min <= 0) $zenx_min = 1;
// Product calculators (live modes 1/2/6 flooring, 3 thinset, 4 grout,
// 5 patch/leveler). Product Page setting: Auto / Flooring only / None.
$zenx_calc_mode = zenx_calculator_mode($zenx_p);
$zenx_calc_coverage = zenx_calculator_coverage($zenx_p);
$zenx_currency = $currencies->currencies[$_SESSION['currency'] ?? DEFAULT_CURRENCY] ?? [];
$zenx_calc_currency = [
    'left' => html_entity_decode($zenx_currency['symbol_left'] ?? '$', ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    'right' => html_entity_decode($zenx_currency['symbol_right'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    'point' => html_entity_decode($zenx_currency['decimal_point'] ?? '.', ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    'thousands' => html_entity_decode($zenx_currency['thousands_point'] ?? ',', ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    'places' => (int)($zenx_currency['decimal_places'] ?? 2),
    'rate' => (float)($zenx_currency['value'] ?? 1),
];
$zenx_calc_price = function_exists('zen_get_products_actual_price')
    ? (float)zen_get_products_actual_price($zenx_pid) : (float)($zenx_p['products_price'] ?? 0);
// MAP/CFP: never advertise the real price (incl. calculator data attributes).
$zenx_is_map = function_exists('zenx_is_map') && zenx_is_map($zenx_p);
$zenx_is_cfp = zenx_is_cfp($zenx_p);
$zenx_hide_price = $zenx_is_map || $zenx_is_cfp;
$zenx_hidden_price_text = $zenx_is_map ? zenx_map_message_text($zenx_p) : zenx_call_for_price_text();
$zenx_calc_waste = max(0, min(50, (int)zenx_tpl_setting('ZENX_TPL_CALCULATOR_WASTE', '0')));
$zenx_calc_overage = max(0, min(25, (int)zenx_tpl_setting('ZENX_TPL_COVERAGE_OVERAGE', '10')));
$zenx_calc_override = $zenx_calc_mode >= 3 && $zenx_calc_mode <= 5 ? zenx_calculator_override($zenx_pid) : null;
$zenx_qty_step = $zenx_calc_mode === 2 && $zenx_calc_coverage > 1
    ? rtrim(rtrim(number_format($zenx_calc_coverage, 2, '.', ''), '0'), '.') : 'any';
// Quantity on hand, shown in the buy box below: Stock items show their
// real on-hand number (only when sane — a handful of rows carry absurd
// quantities, e.g. linear feet in the thousands, and those show no number
// rather than a wrong one). Non-Stock items never carry a quantity: their
// qty is always 0 and the Availability wording already says Ships from Vendor.
$zenx_qty_on_hand = (float)($zenx_p['products_quantity'] ?? 0);
// With a Shipping column only 'Stock' items carry an on-hand number;
// without one (stock store) quantity on hand is the in-stock truth.
$zenx_is_stock_item = zenx_has_shipping_column()
    ? strcasecmp(trim((string)($zenx_p['Shipping'] ?? '')), zenx_stock_value()) === 0
    : $zenx_qty_on_hand > 0;
$zenx_show_qty_on_hand = $zenx_is_stock_item && $zenx_qty_on_hand > 0 && $zenx_qty_on_hand <= 10000;
$zenx_qty_on_hand_text = $zenx_show_qty_on_hand
    ? rtrim(rtrim(number_format($zenx_qty_on_hand, 2, '.', ''), '0'), '.') : '';
// Box size, shown in the buy box even when the calculator is off.
$zenx_show_box_size = $zenx_calc_coverage > 1 && function_exists('zenx_is_box_product') && zenx_is_box_product($zenx_p);

// Product information tabs: Description, Reviews, Product Resources, Specifications.
// Style (Tools > zenX Template Settings > Product Page): bottom (default,
// full-width under the product), accordion (under pricing/Add to Cart),
// or vertical (tabs down the left side).
$zenx_tabs_style = strtolower(zenx_tpl_setting('ZENX_TPL_PRODUCT_TABS_STYLE', 'bottom'));
if (!in_array($zenx_tabs_style, ['bottom', 'accordion', 'vertical'], true)) $zenx_tabs_style = 'bottom';
// Reviews (approved only)
$zenx_reviews = [];
$zenx_review_avg = 0;
$r = $db->Execute("SELECT r.reviews_id, r.customers_name, r.reviews_rating, r.date_added, rd.reviews_text
    FROM " . TABLE_REVIEWS . " r
    JOIN " . TABLE_REVIEWS_DESCRIPTION . " rd ON rd.reviews_id = r.reviews_id AND rd.languages_id = " . (int)$_SESSION['languages_id'] . "
    WHERE r.products_id = $zenx_pid AND r.status = 1 ORDER BY r.date_added DESC LIMIT 50");
while (!$r->EOF) { $zenx_reviews[] = $r->fields; $r->MoveNext(); }
if ($zenx_reviews) {
    $zenx_review_avg = array_sum(array_column($zenx_reviews, 'reviews_rating')) / count($zenx_reviews);
}
// PDFs: legacy product_extra_fields file_1..4 plus uploaded documents.
// The same row's extra_field / text_1..4 feed the More Info tab below
// (file_1..4 themselves stay in Product Resources, not duplicated).
$zenx_pdfs = [];
$zenx_more_info = [];
$zenx_pef_table = zenx_resolved_table('product_extra_fields');
if ($zenx_pef_table !== '') {
    $r = $db->Execute("SELECT extra_field, text_1, text_2, text_3, text_4,
            file_1, file_2, file_3, file_4, file_1_title, file_2_title, file_3_title, file_4_title
        FROM " . $zenx_pef_table . " WHERE products_id = $zenx_pid LIMIT 1");
    if (!$r->EOF) {
        // extra_field also holds calculator JSON ({"calc":...}) — that is
        // machine data for the calculators, never customer copy.
        $zenx_extra = trim((string)($r->fields['extra_field'] ?? ''));
        if ($zenx_extra !== '' && !is_array(json_decode($zenx_extra, true))) {
            $zenx_more_info[] = ['', $zenx_extra];
        }
        for ($i = 1; $i <= 4; $i++) {
            $zenx_text = trim((string)($r->fields['text_' . $i] ?? ''));
            if ($zenx_text !== '') {
                $zenx_label = defined('PRODUCT_TEXT_' . $i) ? trim((string)constant('PRODUCT_TEXT_' . $i)) : '';
                $zenx_more_info[] = [$zenx_label, $zenx_text];
            }
        }
        for ($i = 1; $i <= 4; $i++) {
            $file = trim((string)($r->fields['file_' . $i] ?? ''));
            if ($file === '' || !is_file(DIR_FS_CATALOG . 'product_documents/' . basename($file))) continue;
            $title = trim(rtrim(trim(strip_tags((string)($r->fields['file_' . $i . '_title'] ?? ''))), ':'));
            if ($title === '') $title = trim(str_replace(['_', '-'], ' ', pathinfo($file, PATHINFO_FILENAME)));
            $zenx_pdfs[] = ['title' => $title, 'url' => DIR_WS_CATALOG . 'product_documents/' . rawurlencode(basename($file)),
                'meta' => 'PDF', 'sort' => $i];
        }
    }
}
$zenx_docs_table = zenx_resolved_table('zenx_product_documents');
if ($zenx_docs_table !== '') {
    $r = $db->Execute("SELECT title, file_path, original_filename, file_size, sort_order
        FROM " . $zenx_docs_table . " WHERE products_id = $zenx_pid AND status = 1 ORDER BY sort_order, id");
    while (!$r->EOF) {
        $path = ltrim((string)$r->fields['file_path'], '/');
        if (preg_match('#^product_documents/\d+/[A-Za-z0-9._-]+\.pdf$#i', $path) && is_file(DIR_FS_CATALOG . $path)) {
            $zenx_pdfs[] = [
                'title' => trim((string)$r->fields['title']) !== '' ? $r->fields['title'] : 'PDF Document',
                'url' => DIR_WS_CATALOG . $path,
                'meta' => 'PDF' . ((int)$r->fields['file_size'] > 0 ? ' · ' . number_format((int)$r->fields['file_size'] / 1048576, 2) . ' MB' : ''),
                'sort' => 100 + (int)$r->fields['sort_order'],
            ];
        }
        $r->MoveNext();
    }
}
usort($zenx_pdfs, static fn($a, $b) => $a['sort'] <=> $b['sort']);
// Specifications: structured admin rows plus basic product data.
$zenx_specs = [];
if (!empty($zenx_p['manufacturers_name'])) $zenx_specs[] = ['Brand', $zenx_p['manufacturers_name']];
if (!empty($zenx_p['products_model'])) $zenx_specs[] = ['Model', $zenx_p['products_model']];
$zenx_spec_cols = ['products_mpn', 'products_weight', 'products_length', 'products_width', 'products_height'];
if (function_exists('zenx_has_column') && zenx_has_column(TABLE_PRODUCTS, 'products_barcode')) $zenx_spec_cols[] = 'products_barcode';
$r = $db->Execute("SELECT " . implode(', ', $zenx_spec_cols) . "
    FROM " . TABLE_PRODUCTS . " WHERE products_id = $zenx_pid LIMIT 1");
if (!$r->EOF) {
    if (trim((string)$r->fields['products_mpn']) !== '') $zenx_specs[] = ['Manufacturer Part Number', $r->fields['products_mpn']];
    if (trim((string)($r->fields['products_barcode'] ?? '')) !== '') $zenx_specs[] = ['UPC / Barcode', $r->fields['products_barcode']];
    if ((float)$r->fields['products_weight'] > 0) $zenx_specs[] = ['Weight', rtrim(rtrim(number_format((float)$r->fields['products_weight'], 2), '0'), '.') . ' lbs'];
    $zenx_dims = [];
    foreach (['products_length' => 'L', 'products_width' => 'W', 'products_height' => 'H'] as $col => $label) {
        if ((float)$r->fields[$col] > 0) $zenx_dims[] = rtrim(rtrim(number_format((float)$r->fields[$col], 2), '0'), '.') . '" ' . $label;
    }
    if ($zenx_dims) $zenx_specs[] = ['Dimensions', implode(' × ', $zenx_dims)];
}
$zenx_specs_table = zenx_resolved_table('zenx_product_specifications');
if ($zenx_specs_table !== '') {
    $r = $db->Execute("SELECT spec_name, spec_value FROM " . $zenx_specs_table . "
        WHERE products_id = $zenx_pid ORDER BY sort_order, id");
    while (!$r->EOF) {
        $zenx_specs[] = [$r->fields['spec_name'], $r->fields['spec_value']];
        $r->MoveNext();
    }
}
// Tab panels. Description always shows; Reviews always shows so shoppers can
// write one; Product Resources/Specifications only when they have content.
$zenx_tabs = [];
$zenx_tabs[] = ['id' => 'description', 'label' => 'Description', 'html' =>
    trim(strip_tags($zenx_desc)) !== '' ? '<div class="content">' . $zenx_desc . '</div>'
        : '<p class="text-muted mb-0">No description yet for this product.'
            . (zenx_call_us_phone() !== '' ? ' Call us at ' . zenx_call_us_phone_link_html() . ' with any questions.' : '') . '</p>'];
$zenx_reviews_html = '';
if ($zenx_reviews) {
    $zenx_reviews_html .= '<p class="mb-3"><strong>' . number_format($zenx_review_avg, 1) . ' out of 5</strong> based on '
        . count($zenx_reviews) . ' review' . (count($zenx_reviews) === 1 ? '' : 's') . '</p>';
    foreach ($zenx_reviews as $review) {
        $rating = max(0, min(5, (int)$review['reviews_rating']));
        $zenx_reviews_html .= '<article class="border rounded-4 p-3 mb-3">'
            . '<div class="d-flex flex-wrap justify-content-between gap-2"><strong>' . zenx_e($review['customers_name']) . '</strong>'
            . '<span class="text-warning" role="img" aria-label="Rated ' . $rating . ' out of 5">' . str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) . '</span></div>'
            . '<div class="small text-muted mb-2">' . zenx_e(date('F j, Y', strtotime((string)$review['date_added']))) . '</div>'
            . '<p class="mb-0">' . nl2br(zenx_e($review['reviews_text'])) . '</p></article>';
    }
} else {
    $zenx_reviews_html .= '<p>No reviews yet for this product. Be the first to share how it worked for you.</p>';
}
$zenx_reviews_html .= '<a class="btn btn-outline-primary rounded-pill" href="'
    . zenx_url_e(zen_href_link('product_reviews_write', 'products_id=' . $zenx_pid)) . '">Write a Review</a>';
$zenx_tabs[] = ['id' => 'reviews', 'label' => 'Reviews (' . count($zenx_reviews) . ')', 'html' => $zenx_reviews_html];
if ($zenx_more_info) {
    $zenx_more_html = '<ul class="list-unstyled mb-0">';
    foreach ($zenx_more_info as [$zenx_mi_label, $zenx_mi_value]) {
        // Admin-entered extra_field may carry simple HTML (live echoed it
        // raw); keep basic formatting tags, strip everything else.
        $zenx_mi_html = strpos($zenx_mi_value, '<') !== false
            ? strip_tags($zenx_mi_value, '<p><br><ul><ol><li><strong><em><b><i><a>')
            : nl2br(zenx_e($zenx_mi_value));
        $zenx_more_html .= '<li class="mb-2">'
            . ($zenx_mi_label !== '' ? '<strong>' . zenx_e(rtrim($zenx_mi_label, ':')) . ':</strong> ' : '')
            . $zenx_mi_html . '</li>';
    }
    $zenx_more_html .= '</ul>';
    $zenx_tabs[] = ['id' => 'more-info', 'label' => 'More Info', 'html' => $zenx_more_html];
}
if ($zenx_pdfs) {
    $zenx_pdfs_html = '<ul class="list-group list-group-flush">';
    foreach ($zenx_pdfs as $pdf) {
        $zenx_pdfs_html .= '<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0">'
            . '<span><strong>' . zenx_e($pdf['title']) . '</strong> <span class="small text-muted">' . zenx_e($pdf['meta']) . '</span></span>'
            . '<span class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary rounded-pill" href="' . zenx_e($pdf['url']) . '" target="_blank" rel="noopener">View PDF</a>'
            . '<a class="btn btn-sm btn-primary rounded-pill" href="' . zenx_e($pdf['url']) . '" download>Download</a></span></li>';
    }
    $zenx_pdfs_html .= '</ul>';
    $zenx_tabs[] = ['id' => 'pdfs', 'label' => 'Product Resources (' . count($zenx_pdfs) . ')', 'html' => $zenx_pdfs_html];
}
if ($zenx_specs) {
    $zenx_specs_html = '<div class="table-responsive"><table class="table table-striped align-middle mb-0"><tbody>';
    foreach ($zenx_specs as [$spec_name, $spec_value]) {
        $zenx_specs_html .= '<tr><th scope="row" style="width:32%">' . zenx_e($spec_name) . '</th><td>' . nl2br(zenx_e($spec_value)) . '</td></tr>';
    }
    $zenx_specs_html .= '</tbody></table></div>';
    $zenx_tabs[] = ['id' => 'specifications', 'label' => 'Specifications', 'html' => $zenx_specs_html];
}
// Also Purchased: real co-purchase data from orders_products when it exists
// (populates from real orders).
// Fallback is same-category related products, honestly labeled
// "You May Also Like" — never dressed up as purchase history. Sister colors
// and accessories already shown above are excluded from the fallback.
$zenx_also_purchased = [];
$zenx_also_heading = 'Also Purchased';
if ($db->Execute("SHOW TABLES LIKE '" . TABLE_ORDERS_PRODUCTS . "'")->RecordCount() > 0) {
    $r = $db->Execute("SELECT op2.products_id, COUNT(DISTINCT op2.orders_id) AS times_bought
        FROM " . TABLE_ORDERS_PRODUCTS . " op1
        JOIN " . TABLE_ORDERS_PRODUCTS . " op2
          ON op2.orders_id = op1.orders_id AND op2.products_id <> op1.products_id
        WHERE op1.products_id = $zenx_pid
        GROUP BY op2.products_id ORDER BY times_bought DESC, op2.products_id LIMIT 4");
    $zenx_also_ids = [];
    while (!$r->EOF) { $zenx_also_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if ($zenx_also_ids) $zenx_also_purchased = zenx_product_rows($zenx_also_ids);
}
if (!$zenx_also_purchased && $zenx_master > 0) {
    $zenx_exclude = array_merge([$zenx_pid],
        array_map(static fn($row) => (int)$row['products_id'], $zenx_swatches),
        array_map(static fn($row) => (int)$row['products_id'], $zenx_accessories));
    $r = $db->Execute("SELECT p.products_id FROM " . TABLE_PRODUCTS . " p
        JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
          ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
        WHERE p.products_status = 1 AND p.master_categories_id = $zenx_master
          AND p.products_id NOT IN (" . implode(',', array_map('intval', $zenx_exclude)) . ")
        ORDER BY p.products_sort_order, pd.products_name, p.products_id LIMIT 4");
    $zenx_also_ids = [];
    while (!$r->EOF) { $zenx_also_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if ($zenx_also_ids) {
        $zenx_also_purchased = zenx_product_rows($zenx_also_ids);
        $zenx_also_heading = 'You May Also Like';
    }
}
// Prev/Next product within the category. Core product_prev_next.php already
// ran in main_template_vars (PRODUCT_INFO_PREVIOUS_NEXT=1) using the listing
// sort order; reuse its $previous/$next_item, with an id-neighbour fallback
// in the master category if core vars are unavailable.
$zenx_prev_id = isset($previous) ? (int)$previous : 0;
$zenx_next_id = isset($next_item) ? (int)$next_item : 0;
if (($zenx_prev_id <= 0 || $zenx_next_id <= 0 || $zenx_prev_id === $zenx_pid || $zenx_next_id === $zenx_pid) && $zenx_master > 0) {
    $r = $db->Execute("SELECT MAX(products_id) AS prev_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $zenx_master AND products_id < $zenx_pid");
    $zenx_prev_id = (!$r->EOF && $r->fields['prev_id'] !== null) ? (int)$r->fields['prev_id'] : 0;
    $r = $db->Execute("SELECT MIN(products_id) AS next_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $zenx_master AND products_id > $zenx_pid");
    $zenx_next_id = (!$r->EOF && $r->fields['next_id'] !== null) ? (int)$r->fields['next_id'] : 0;
    if ($zenx_prev_id <= 0 || $zenx_next_id <= 0) {
        $r = $db->Execute("SELECT MIN(products_id) AS first_id, MAX(products_id) AS last_id, COUNT(*) AS c
            FROM " . TABLE_PRODUCTS . " WHERE products_status = 1 AND master_categories_id = $zenx_master");
        if (!$r->EOF && (int)$r->fields['c'] > 1) {
            if ($zenx_prev_id <= 0) $zenx_prev_id = (int)$r->fields['last_id'];
            if ($zenx_next_id <= 0) $zenx_next_id = (int)$r->fields['first_id'];
        }
    }
}
$zenx_prev_next_rows = [];
if ($zenx_prev_id > 0 && $zenx_prev_id !== $zenx_pid) $zenx_prev_next_rows['prev'] = zenx_product_rows([$zenx_prev_id])[0] ?? null;
if ($zenx_next_id > 0 && $zenx_next_id !== $zenx_pid) $zenx_prev_next_rows['next'] = zenx_product_rows([$zenx_next_id])[0] ?? null;
$zenx_prev_next_rows = array_filter($zenx_prev_next_rows);
$zenx_category_name = '';
if ($zenx_master > 0) {
    $r = $db->Execute("SELECT categories_name FROM " . TABLE_CATEGORIES_DESCRIPTION . "
        WHERE categories_id = $zenx_master AND language_id = " . (int)$_SESSION['languages_id'] . " LIMIT 1");
    if (!$r->EOF) $zenx_category_name = trim((string)$r->fields['categories_name']);
}
$zenx_prev_next_position = strtolower(zenx_tpl_setting('ZENX_TPL_PREV_NEXT_POSITION', 'both'));
if (!in_array($zenx_prev_next_position, ['top', 'bottom', 'both'], true)) $zenx_prev_next_position = 'both';
$zenx_render_prev_next = static function ($zenx_position) use ($zenx_prev_next_rows, $zenx_category_name, $zenx_master) {
    if (!$zenx_prev_next_rows) return '';
    $zenx_position = $zenx_position === 'bottom' ? 'bottom' : 'top';
    $zenx_classes = $zenx_position === 'bottom'
        ? 'zenx-prev-next zenx-prev-next--bottom d-flex flex-wrap justify-content-between align-items-center gap-2 mt-5 pt-4 border-top'
        : 'zenx-prev-next zenx-prev-next--top d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom';
    ob_start();
    ?>
  <nav class="<?= $zenx_classes ?>" data-zenx-prev-next="<?= $zenx_position ?>"
       aria-label="More products<?= $zenx_category_name !== '' ? ' in ' . zenx_e($zenx_category_name) : '' ?>">
    <span>
      <?php if (!empty($zenx_prev_next_rows['prev'])) { ?>
      <a class="btn btn-outline-primary rounded-pill" rel="prev"
         href="<?= zenx_url_e(zenx_product_url($zenx_prev_next_rows['prev']['products_id'], zenx_cpath($zenx_master))) ?>"
         title="<?= zenx_e($zenx_prev_next_rows['prev']['products_name']) ?>">&larr; Previous Product</a>
      <?php } ?>
    </span>
    <?php if ($zenx_category_name !== '' && $zenx_master > 0) { ?>
    <a class="btn btn-outline-primary rounded-pill" href="<?= zenx_url_e(zenx_category_url($zenx_master, zenx_cpath($zenx_master))) ?>">Back to <?= zenx_e($zenx_category_name) ?></a>
    <?php } ?>
    <span>
      <?php if (!empty($zenx_prev_next_rows['next'])) { ?>
      <a class="btn btn-outline-primary rounded-pill" rel="next"
         href="<?= zenx_url_e(zenx_product_url($zenx_prev_next_rows['next']['products_id'], zenx_cpath($zenx_master))) ?>"
         title="<?= zenx_e($zenx_prev_next_rows['next']['products_name']) ?>">Next Product &rarr;</a>
      <?php } ?>
    </span>
  </nav>
    <?php
    return ob_get_clean();
};
$zenx_render_tabs = static function () use ($zenx_tabs, $zenx_tabs_style, $zenx_pid) {
    ob_start();
    if ($zenx_tabs_style === 'accordion') { ?>
  <section class="zenx-product-tabs zenx-product-tabs--accordion mt-4" aria-label="Product information">
    <div class="accordion" id="zenxProductAccordion-<?= $zenx_pid ?>">
      <?php foreach ($zenx_tabs as $i => $tab) { ?>
      <div class="accordion-item">
        <h2 class="accordion-header" id="zenxAccHead-<?= $zenx_pid ?>-<?= $tab['id'] ?>">
          <button class="accordion-button<?= $i === 0 ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse"
                  data-bs-target="#zenxAcc-<?= $zenx_pid ?>-<?= $tab['id'] ?>"
                  aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>"
                  aria-controls="zenxAcc-<?= $zenx_pid ?>-<?= $tab['id'] ?>"><?= zenx_e($tab['label']) ?></button>
        </h2>
        <div id="zenxAcc-<?= $zenx_pid ?>-<?= $tab['id'] ?>" class="accordion-collapse collapse<?= $i === 0 ? ' show' : '' ?>"
             aria-labelledby="zenxAccHead-<?= $zenx_pid ?>-<?= $tab['id'] ?>" data-bs-parent="#zenxProductAccordion-<?= $zenx_pid ?>">
          <div class="accordion-body"><?= $tab['html'] ?></div>
        </div>
      </div>
      <?php } ?>
    </div>
  </section>
    <?php } elseif ($zenx_tabs_style === 'vertical') { ?>
  <section class="zenx-product-tabs zenx-product-tabs--vertical mt-5" aria-label="Product information">
    <div class="row g-3">
      <div class="col-12 col-md-3">
        <div class="nav flex-row flex-md-column nav-pills gap-2" role="tablist" aria-orientation="vertical">
          <?php foreach ($zenx_tabs as $i => $tab) { ?>
          <button class="nav-link text-start<?= $i === 0 ? ' active' : '' ?>" id="zenxTabBtn-<?= $zenx_pid ?>-<?= $tab['id'] ?>"
                  data-bs-toggle="pill" data-bs-target="#zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>" type="button" role="tab"
                  aria-controls="zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= zenx_e($tab['label']) ?></button>
          <?php } ?>
        </div>
      </div>
      <div class="col-12 col-md-9">
        <div class="tab-content border rounded-4 p-3 p-md-4 bg-white">
          <?php foreach ($zenx_tabs as $i => $tab) { ?>
          <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>"
               role="tabpanel" aria-labelledby="zenxTabBtn-<?= $zenx_pid ?>-<?= $tab['id'] ?>" tabindex="0"><?= $tab['html'] ?></div>
          <?php } ?>
        </div>
      </div>
    </div>
  </section>
    <?php } else { ?>
  <section class="zenx-product-tabs zenx-product-tabs--bottom mt-5" aria-label="Product information">
    <ul class="nav nav-tabs flex-nowrap overflow-auto" role="tablist">
      <?php foreach ($zenx_tabs as $i => $tab) { ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link text-nowrap<?= $i === 0 ? ' active' : '' ?>" id="zenxTabBtn-<?= $zenx_pid ?>-<?= $tab['id'] ?>"
                data-bs-toggle="tab" data-bs-target="#zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>" type="button" role="tab"
                aria-controls="zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= zenx_e($tab['label']) ?></button>
      </li>
      <?php } ?>
    </ul>
    <div class="tab-content border border-top-0 rounded-bottom-4 p-3 p-md-4 bg-white">
      <?php foreach ($zenx_tabs as $i => $tab) { ?>
      <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="zenxTab-<?= $zenx_pid ?>-<?= $tab['id'] ?>"
           role="tabpanel" aria-labelledby="zenxTabBtn-<?= $zenx_pid ?>-<?= $tab['id'] ?>" tabindex="0"><?= $tab['html'] ?></div>
      <?php } ?>
    </div>
  </section>
    <?php }
    return ob_get_clean();
};
?>
<div class="centerColumn" id="productInfo">
  <?= ($zenx_prev_next_position === 'top' || $zenx_prev_next_position === 'both') ? $zenx_render_prev_next('top') : '' ?>
  <div class="row g-4">
    <div class="col-12 col-lg-6">
      <?php if ($zenx_slide_count > 0) { ?>
      <div class="zenx-gallery zenx-gallery--style-<?= zenx_e($zenx_image_style) ?> zenx-gallery--thumbs-<?= zenx_e($zenx_thumb_position) ?>" data-zenx-gallery data-zenx-image-style="<?= zenx_e($zenx_image_style) ?>" data-zenx-thumb-position="<?= zenx_e($zenx_thumb_position) ?>">
        <div class="<?= $zenx_gallery_is_slider ? 'swiper' : 'zenx-gallery-static' ?> zenx-gallery-main" id="zenxGalleryMain" aria-label="<?= zenx_e($zenx_p['products_name']) ?> images">
          <div class="<?= $zenx_gallery_is_slider ? 'swiper-wrapper' : 'zenx-gallery-static-wrapper' ?>">
            <?php foreach ($zenx_images as $i => $img) { $full = DIR_WS_IMAGES . $img; ?>
            <div class="<?= $zenx_gallery_is_slider ? 'swiper-slide' : 'zenx-gallery-static-slide' ?><?= !$zenx_gallery_is_slider && $i === 0 ? ' is-active' : '' ?>" data-zenx-gallery-index="<?= $i ?>">
              <div class="<?= $zenx_gallery_is_slider ? 'swiper-zoom-container ' : '' ?>zenx-zoom-wrap">
                <a class="<?= $zenx_gallery_lightbox ? 'glightbox zenx-lightbox ' : '' ?>zenx-gallery-link" href="<?= zenx_e($full) ?>"
                   <?php if ($zenx_gallery_lightbox) { ?>data-gallery="zenx-product-<?= $zenx_pid ?>"
                   data-title="<?= zenx_e($zenx_p['products_name']) ?>"<?php } else { ?>target="_blank" rel="noopener"<?php } ?>
                   aria-label="View larger image <?= $i + 1 ?> of <?= $zenx_slide_count ?>: <?= zenx_e($zenx_p['products_name']) ?>">
                  <img src="<?= zenx_e($full) ?>"
                       alt="<?= zenx_e($zenx_p['products_name']) ?><?= $i > 0 ? ' — additional image ' . ($i + 1) : '' ?>"
                       <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                </a>
              </div>
            </div>
            <?php } ?>
            <?php foreach ($zenx_videos as $zenx_video_index => $zenx_video) { $zenx_gallery_index = count($zenx_images) + $zenx_video_index; ?>
            <div class="<?= $zenx_gallery_is_slider ? 'swiper-slide' : 'zenx-gallery-static-slide' ?><?= !$zenx_gallery_is_slider && $zenx_gallery_index === 0 ? ' is-active' : '' ?>" data-zenx-gallery-index="<?= $zenx_gallery_index ?>">
              <div class="zenx-zoom-wrap zenx-video-slide">
                <a class="<?= $zenx_gallery_lightbox ? 'glightbox zenx-lightbox ' : '' ?>zenx-gallery-link" href="<?= zenx_e($zenx_video['href']) ?>"
                   <?php if ($zenx_gallery_lightbox) { ?>data-gallery="zenx-product-<?= $zenx_pid ?>" data-type="video"
                   <?php if ($zenx_video['poster'] !== '') { ?>data-poster="<?= zenx_e($zenx_video['poster']) ?>"<?php } ?>
                   data-title="<?= zenx_e($zenx_video['title']) ?>"<?php } else { ?>target="_blank" rel="noopener"<?php } ?>
                   aria-label="Watch product video <?= $zenx_video_index + 1 ?> of <?= count($zenx_videos) ?>: <?= zenx_e($zenx_video['title']) ?>">
                  <?php if ($zenx_video['poster'] !== '') { ?><img src="<?= zenx_e($zenx_video['poster']) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
                  <?php } else { ?><span class="zenx-noimg">Product Video</span><?php } ?>
                  <span class="zenx-video-play" aria-hidden="true">&#9654;</span>
                  <span class="zenx-video-label" style="max-width:90%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= zenx_e($zenx_video['title']) ?></span>
                </a>
              </div>
            </div>
            <?php } ?>
          </div>
          <?php if ($zenx_slide_count > 1 && $zenx_image_style !== 'zen-default') { ?>
          <button type="button" class="<?= $zenx_gallery_is_slider ? 'swiper-button-prev' : 'zenx-gallery-static-prev' ?> zenx-gallery-btn" aria-label="Previous image"></button>
          <button type="button" class="<?= $zenx_gallery_is_slider ? 'swiper-button-next' : 'zenx-gallery-static-next' ?> zenx-gallery-btn" aria-label="Next image"></button>
          <?php if ($zenx_gallery_is_slider) { ?><div class="swiper-pagination zenx-gallery-pagination"></div><?php } ?>
          <?php } ?>
          <?php if ($zenx_image_style === 'slider-zoom-lightbox') { ?>
          <span class="zenx-zoom-hint" aria-hidden="true">Hover to zoom &middot; click for full screen</span>
          <?php } elseif ($zenx_gallery_is_elevate) { ?>
          <span class="zenx-zoom-hint" aria-hidden="true">Hover to magnify &middot; click for full screen</span>
          <?php } elseif ($zenx_gallery_lightbox) { ?>
          <span class="zenx-zoom-hint" aria-hidden="true">Click for full screen</span>
          <?php } ?>
        </div>
        <?php if ($zenx_slide_count > 1) { ?>
        <div class="<?= $zenx_gallery_is_slider ? 'swiper' : 'zenx-gallery-thumbs-static' ?> zenx-gallery-thumbs" id="zenxGalleryThumbs" aria-label="Product image thumbnails">
          <div class="<?= $zenx_gallery_is_slider ? 'swiper-wrapper' : 'zenx-gallery-thumbs-static-wrapper' ?>">
            <?php foreach ($zenx_images as $i => $img) { ?>
            <div class="<?= $zenx_gallery_is_slider ? 'swiper-slide' : 'zenx-thumb-static' ?> zenx-thumb-slide<?= !$zenx_gallery_is_slider && $i === 0 ? ' is-active' : '' ?>" data-zenx-gallery-index="<?= $i ?>"<?php if (!$zenx_gallery_is_slider) { ?> role="button" tabindex="0" aria-label="Show image <?= $i + 1 ?> of <?= $zenx_slide_count ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"<?php } ?>>
              <img src="<?= zenx_e(DIR_WS_IMAGES . $img) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
              <span class="visually-hidden">Image <?= $i + 1 ?></span>
            </div>
            <?php } ?>
            <?php foreach ($zenx_videos as $zenx_video_index => $zenx_video) { $zenx_gallery_index = count($zenx_images) + $zenx_video_index; ?>
            <div class="<?= $zenx_gallery_is_slider ? 'swiper-slide' : 'zenx-thumb-static' ?> zenx-thumb-slide zenx-thumb-video<?= !$zenx_gallery_is_slider && $zenx_gallery_index === 0 ? ' is-active' : '' ?>" data-zenx-gallery-index="<?= $zenx_gallery_index ?>" title="<?= zenx_e($zenx_video['title']) ?>"<?php if (!$zenx_gallery_is_slider) { ?> role="button" tabindex="0" aria-label="Show video <?= $zenx_video_index + 1 ?>: <?= zenx_e($zenx_video['title']) ?>" aria-pressed="<?= $zenx_gallery_index === 0 ? 'true' : 'false' ?>"<?php } ?>>
              <?php if ($zenx_video['poster'] !== '') { ?><img src="<?= zenx_e($zenx_video['poster']) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async"><?php } ?>
              <span class="zenx-video-play zenx-video-play--sm" aria-hidden="true">&#9654;</span>
              <span class="visually-hidden">Video <?= $zenx_video_index + 1 ?>: <?= zenx_e($zenx_video['title']) ?></span>
            </div>
            <?php } ?>
          </div>
        </div>
        <?php } ?>
      </div>
      <?php } else { ?>
      <div class="zenx-gallery-main zenx-gallery-empty"><span class="zenx-noimg py-5">Picture Coming Soon</span></div>
      <?php } ?>
    </div>
    <div class="col-12 col-lg-6">
      <?php if (!empty($zenx_p['manufacturers_name'])) { ?><div class="zenx-brand"><?= zenx_e($zenx_p['manufacturers_name']) ?></div><?php } ?>
      <h1 class="h2 fw-bold"><?= zenx_e($zenx_p['products_name']) ?></h1>
      <?php if (!empty($zenx_p['products_model'])) { ?><p class="text-muted mb-2">Model: <?= zenx_e($zenx_p['products_model']) ?></p><?php } ?>
      <?php
      // Stock line (Dec 26 2026, Jimmie): competitor-style bold labels
      // with pipe separators. Segments only from real data: box coverage
      // from the calculator coverage, minimum
      // only when it differs from box coverage. Green is genuine
      // in-store stock only; vendor/special stay neutral/amber.
      $zenx_stock_is_in = $zenx_show_qty_on_hand
          || (!zenx_has_shipping_column() && (float)($zenx_p['products_quantity'] ?? 0) > 0);
      $zenx_stock_text = $zenx_stock_is_in
          ? zenx_label('ZENX_TPL_LABEL_IN_STOCK', 'In Stock')
          : $zenx_availability;
      $zenx_stock_class = $zenx_stock_is_in ? 'text-success'
          : ($zenx_availability === zenx_label('ZENX_TPL_LABEL_SHIPS_FROM_VENDOR', 'Ships from Vendor') ? 'text-body-secondary' : 'text-warning-emphasis');
      $zenx_stock_segments = [];
      // Product label badge in place of an "Availability:" label
      // (Dec 26 2026, Jimmie) — badge only, no duplicate stock text.
      $zenx_stock_segments[] = zenx_stock_badge($zenx_p)
          . ($zenx_show_qty_on_hand ? ' <span class="zenx-stock-count fw-semibold text-success">(' . zenx_e($zenx_qty_on_hand_text) . ' ' . zenx_e(zenx_label('ZENX_TPL_LABEL_IN_STORE', 'in store')) . ')</span>' : '');
      if ($zenx_show_box_size) {
          $zenx_stock_segments[] = '<strong>' . zenx_e(zenx_label('ZENX_TPL_LABEL_BOX_COVERAGE', 'Box Coverage')) . ':</strong> '
              . zenx_e(rtrim(rtrim(number_format($zenx_calc_coverage, 2, '.', ''), '0'), '.')) . ' Sq Ft.';
      }
      if ($zenx_min > 1 && (!$zenx_show_box_size || abs($zenx_min - $zenx_calc_coverage) > 0.01)) {
          $zenx_stock_segments[] = '<strong>' . zenx_e(zenx_label('ZENX_TPL_LABEL_MINIMUM_ORDER', 'Minimum order')) . ':</strong> '
              . zenx_e(rtrim(rtrim(number_format($zenx_min, 2, '.', ''), '0'), '.'))
              . (zenx_unit_label($zenx_master) === '/sq ft' ? ' Sq Ft.' : '');
      }
      ?>
      <p class="zenx-stock-line mb-2"><?= implode(' <span class="zenx-stock-sep" aria-hidden="true">|</span> ', $zenx_stock_segments) ?></p>
      <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-2">
        <?php // "Price:" label is part of the static price so it shows with
              // the Dynamic Price Updater on or off. The updater JS sees the
              // label already present and does not add a second one; its
              // per-box total line carries its own label. MAP / call-for-
              // price / wholesale already render their own label text. ?>
        <div class="fs-3" id="productPrices"><?php if (!$zenx_hide_price && (float)($zenx_p['products_price'] ?? 0) > 0 && (!function_exists('zenx_wholesale_price') || zenx_wholesale_price($zenx_p) === null)) { ?><span class="zenx-price-main-label" data-zenx-price-label="1" style="font-weight:800"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_PRICE', 'Price')) ?>: </span><?php } ?><?= zenx_price_html($zenx_p) ?></div>
        <?php $zenx_stars_full = $zenx_reviews ? max(0, min(5, (int)round($zenx_review_avg))) : 0; ?>
        <a class="zenx-review-summary" href="#zenxTab-<?= $zenx_pid ?>-reviews" data-zenx-open-tab="reviews" data-zenx-pid="<?= $zenx_pid ?>"
           aria-label="<?= $zenx_reviews ? 'Rated ' . number_format($zenx_review_avg, 1) . ' out of 5 from ' . count($zenx_reviews) . ' review' . (count($zenx_reviews) === 1 ? '' : 's') . ' — read reviews' : 'No reviews yet — write a review' ?>">
          <span class="zenx-review-stars" aria-hidden="true"><?= str_repeat('★', $zenx_stars_full) . str_repeat('☆', 5 - $zenx_stars_full) ?></span>
          <span>(<?= count($zenx_reviews) ?> Review<?= count($zenx_reviews) === 1 ? '' : 's' ?>)</span>
        </a>
      </div>
      <?= zenx_volume_savings_html($zenx_pid, $zenx_p) ?>
      <?php if (!$zenx_hide_price) { ?><?= zenx_product_sale_countdown_html($zenx_pid) ?><?php } ?>
      <?php if (zenx_report_price_enabled()) { ?>
      <div class="zenx-beat-price mt-0 mb-3">
        <p class="mb-2"><strong><?= zenx_e(trim(zenx_tpl_setting('ZENX_REPORT_PRICE_GUARANTEE_TEXT', '')) !== '' ? zenx_tpl_setting('ZENX_REPORT_PRICE_GUARANTEE_TEXT', '') : "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)") ?></strong></p>
        <a class="btn btn-outline-primary" href="<?= zenx_url_e(zen_href_link(defined('FILENAME_REPORT_A_PRICE') ? FILENAME_REPORT_A_PRICE : 'report_a_price', 'products_id=' . (int)$zenx_pid)) ?>">Report a Price</a>
      </div>
      <?php } ?>
      <?= zenx_free_shipping_message_html($zenx_p, $zenx_calc_mode) ?>
      <?php if ($zenx_short_desc !== '' && zenx_tpl_enabled('ZENX_TPL_SHORT_DESCRIPTION', true)) { ?>
      <p class="zenx-short-desc"><?= zenx_e($zenx_short_desc) ?>
        <a href="#zenxTab-<?= $zenx_pid ?>-description" data-zenx-open-tab="description" data-zenx-pid="<?= $zenx_pid ?>">Read more</a></p>
      <?php } ?>
      <?php if ($zenx_prop_65 === 1) { ?>
      <div class="zenx-prop65 alert alert-warning d-flex align-items-center gap-2 py-2 px-3" role="note">
        <img src="<?= zenx_e(DIR_WS_CATALOG . 'images/uploads/warn-prop65.png') ?>" alt="Prop 65 Warning" width="41" height="33" loading="lazy">
        <a href="<?= zenx_url_e(zen_href_link('page', 'id=14')) ?>"><strong>California Residents: Proposition 65 Warning!</strong></a>
      </div>
      <?php } ?>

      <?php if ($zenx_swatches) { ?>
      <div class="mb-4">
        <h2 class="h6 fw-bold"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_COLOR_OPTIONS', 'Color Options')) ?>:</h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($zenx_swatches as $s) { ?>
          <a class="zenx-swatch <?= (int)$s['products_id'] === $zenx_pid ? 'active' : '' ?>" href="<?= zenx_url_e(zenx_product_url($s['products_id'])) ?>"
             title="<?= zenx_e($s['products_name']) ?>" <?= (int)$s['products_id'] === $zenx_pid ? 'aria-current="true"' : '' ?>>
            <?php if (!empty($s['products_image'])) { ?><img src="<?= zenx_e(DIR_WS_IMAGES . $s['products_image']) ?>" alt="" loading="lazy"><?php }
                  else { ?><span class="zenx-noimg" style="width:3.5rem;height:3.5rem;border-radius:.5rem">—</span><?php } ?>
            <span><?= zenx_e(mb_strimwidth($s['products_name'], 0, 28, '…')) ?></span>
          </a>
          <?php } ?>
        </div>
      </div>
      <?php } ?>

      <?php if (!$zenx_is_cfp) { ?><?= zen_draw_form('cart_quantity', zen_href_link(zen_get_info_page($zenx_pid), zen_get_all_get_params(['action']) . 'action=add_product', $request_type), 'post', 'enctype="multipart/form-data" id="addToCartForm"') ?><?php } ?>
        <?php
        // Attributes (core module) whenever the product has them, priced
        // or not, read-only included: zen_has_product_attributes_values()
        // is true only when an option carries a non-zero price, which hid
        // no-price options, and the default zen_has_product_attributes()
        // call ignores read-only options the stock template shows.
        if (zen_has_product_attributes($zenx_pid, false)) {
            require $template->get_template_dir('tpl_modules_attributes.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_attributes.php';
        }
        ?>
        <?php if ($zenx_calc_mode >= 3 && $zenx_calc_mode <= 5) { ?>
        <section class="card rounded-4 bg-light border mb-3" aria-labelledby="zenxCalcHeading"
                 data-zenx-calculator data-calc-mode="<?= $zenx_calc_mode ?>"
                 data-calc-price="<?= zenx_e(number_format($zenx_hide_price ? 0 : $zenx_calc_price, 4, '.', '')) ?>"
                 data-calc-currency="<?= zenx_e(json_encode($zenx_calc_currency)) ?>"
                 data-calc-min="<?= zenx_e(number_format($zenx_min, 2, '.', '')) ?>"
                 data-calc-cfp="<?= $zenx_hide_price ? '1' : '0' ?>"
                 data-calc-override="<?= zenx_e(json_encode($zenx_calc_override)) ?>">
          <div class="card-body">
            <h2 id="zenxCalcHeading" class="h6 fw-bold mb-3"><?= $zenx_calc_mode === 3 ? 'How Much Thinset Do I Need?' : ($zenx_calc_mode === 4 ? 'How Much Grout Do I Need?' : 'How Much Do I Need?') ?></h2>
            <div class="row g-2">
              <div class="col-12 col-sm-6">
                <label for="zenxCalcArea" class="form-label"><?= $zenx_calc_mode === 4 ? 'Area to Grout (Sq Ft)' : 'Area to Cover (Sq Ft)' ?></label>
                <input id="zenxCalcArea" class="form-control" type="number" inputmode="decimal" min="0" step="any" placeholder="e.g. 500" data-zenx-calc-area>
              </div>
              <?php if ($zenx_calc_mode === 3) { ?>
              <div class="col-12 col-sm-6">
                <label for="zenxCalcTrowel" class="form-label">Trowel Notch Size</label>
                <select id="zenxCalcTrowel" class="form-select" data-zenx-calc-trowel></select>
              </div>
              <?php } elseif ($zenx_calc_mode === 4) { ?>
              <div class="col-6 col-sm-3"><label for="zenxCalcTileL" class="form-label">Tile Length (in)</label><input id="zenxCalcTileL" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_LENGTH', '12')) ?>" data-zenx-calc-tile-l></div>
              <div class="col-6 col-sm-3"><label for="zenxCalcTileW" class="form-label">Tile Width (in)</label><input id="zenxCalcTileW" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_WIDTH', '12')) ?>" data-zenx-calc-tile-w></div>
              <div class="col-6 col-sm-3"><label for="zenxCalcTileT" class="form-label">Tile Thick (in)</label><input id="zenxCalcTileT" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="<?= zenx_e(zenx_tpl_setting('ZENX_TPL_CALC_TILE_THICKNESS', '0.375')) ?>" data-zenx-calc-tile-t></div>
              <div class="col-6 col-sm-3"><label for="zenxCalcJoint" class="form-label">Joint Width (in)</label><input id="zenxCalcJoint" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="0.125" data-zenx-calc-joint></div>
              <?php } else { ?>
              <div class="col-12 col-sm-6">
                <label for="zenxCalcThick" class="form-label">Pour Thickness (inches)</label>
                <input id="zenxCalcThick" class="form-control" type="number" inputmode="decimal" min="0" step="0.125" placeholder="e.g. 0.25" data-zenx-calc-thick>
                <div class="form-text" data-zenx-calc-thick-range></div>
              </div>
              <?php } ?>
              <div class="col-12 col-sm-6">
                <label for="zenxCalcOverage" class="form-label">Overage %</label>
                <select id="zenxCalcOverage" class="form-select" data-zenx-calc-overage>
                  <?php foreach ([0, 5, 10, 15, 20, 25] as $zenx_over) { ?><option value="<?= $zenx_over ?>"<?= $zenx_calc_overage === $zenx_over ? ' selected' : '' ?>><?= $zenx_over ?>%</option><?php } ?>
                  <?php if (!in_array($zenx_calc_overage, [0, 5, 10, 15, 20, 25], true)) { ?><option value="<?= $zenx_calc_overage ?>" selected><?= $zenx_calc_overage ?>%</option><?php } ?>
                </select>
              </div>
            </div>
            <div class="bg-white border rounded-3 p-3 mt-3" aria-live="polite">
              <div class="fs-6"><?= $zenx_calc_mode === 4 ? 'Units Needed:' : 'Bags Needed:' ?> <strong class="text-primary" data-zenx-calc-units>0</strong><?php if ($zenx_calc_mode === 4) { ?> <span data-zenx-calc-unit-label>bags</span><?php } ?></div>
              <div class="small text-muted" data-zenx-calc-detail></div>
              <div class="alert alert-warning py-2 px-3 mt-3 mb-0 d-none" data-zenx-calc-note></div>
              <div class="small text-muted mt-2">Estimate only — actual coverage varies with substrate flatness, tile back pattern, trowel angle, and installer technique. When in doubt, round up.</div>
            </div>
          </div>
        </section>
        <?php } elseif ($zenx_calc_mode > 0) { ?>
        <section class="card rounded-4 bg-light border mb-3" aria-labelledby="zenxCalcHeading"
                 data-zenx-calculator data-calc-mode="<?= $zenx_calc_mode ?>"
                 data-calc-coverage="<?= zenx_e(number_format($zenx_calc_coverage, 2, '.', '')) ?>"
                 data-calc-price="<?= zenx_e(number_format($zenx_hide_price ? 0 : $zenx_calc_price, 4, '.', '')) ?>"
                 data-calc-currency="<?= zenx_e(json_encode($zenx_calc_currency)) ?>"
                 data-calc-min="<?= zenx_e(number_format($zenx_min, 2, '.', '')) ?>"
                 data-calc-cfp="<?= $zenx_hide_price ? '1' : '0' ?>">
          <div class="card-body">
            <h2 id="zenxCalcHeading" class="h6 fw-bold mb-3"><?= zenx_e(zenx_label('ZENX_TPL_LABEL_CALCULATOR', 'Quantity Calculator')) ?></h2>
            <div class="row g-2">
              <div class="col-7">
                <label for="zenxCalcArea" class="form-label">Area to Cover (Sq Ft)</label>
                <input id="zenxCalcArea" class="form-control" type="number" inputmode="decimal"
                       min="0" step="any" placeholder="e.g. 500" data-zenx-calc-area>
              </div>
              <div class="col-5">
                <label for="zenxCalcWaste" class="form-label">Waste %</label>
                <input id="zenxCalcWaste" class="form-control" type="number" inputmode="decimal"
                       min="0" max="50" step="1" value="<?= $zenx_calc_waste ?>" data-zenx-calc-waste>
              </div>
            </div>
            <div class="bg-white border rounded-3 p-3 mt-3" aria-live="polite">
              <?php if ($zenx_calc_mode === 2) { ?>
              <div class="fw-semibold">Sold by the Box: <?= zenx_e(rtrim(rtrim(number_format($zenx_calc_coverage, 2), '0'), '.')) ?> sq ft per box</div>
              <div>Price per Sq Ft: <strong class="text-primary"><?= $zenx_hide_price ? zenx_e($zenx_hidden_price_text) : zenx_e($currencies->format($zenx_calc_price)) ?></strong></div>
              <div>Boxes Needed: <strong class="text-primary" data-zenx-calc-boxes>0</strong></div>
              <div>Total Coverage: <strong data-zenx-calc-coverage-total>0.00</strong> sq ft</div>
              <div class="small text-muted">Estimated Underlayment: <strong data-zenx-calc-underlayment>0</strong> rolls (<?= (int)zenx_tpl_setting('ZENX_TPL_UNDERLAYMENT_ROLL_SQFT', '100') ?> sq ft rolls)</div>
              <?php } else { ?>
              <div>Price per Sq Yd: <strong class="text-primary"><?= $zenx_hide_price ? zenx_e($zenx_hidden_price_text) : zenx_e($currencies->format($zenx_calc_price * 9)) ?></strong></div>
              <div>Total to Order: <strong class="text-success" data-zenx-calc-coverage-total>0.00</strong> sq ft</div>
              <div class="small text-muted">Equivalent to <strong data-zenx-calc-yards>0</strong> sq yards</div>
              <?php if ($zenx_calc_mode === 1) { ?>
              <div class="small text-muted">Estimated Pad Needed: <strong data-zenx-calc-pad>0</strong> rolls (30 yd rolls)</div>
              <?php } } ?>
            </div>
          </div>
        </section>
        <?php } ?>
        <?php if ($zenx_is_cfp) { ?>
        <div class="d-flex align-items-center gap-2 flex-wrap" id="cartAdd">
          <p class="mb-0 fw-semibold"><?= zenx_e(zenx_call_for_price_text()) ?> — please <?= zenx_call_us_phone() !== '' ? 'call us' : 'contact us' ?> for pricing and to order.</p>
          <?= zenx_call_us_phone() !== '' ? zenx_call_us_phone_link_html('Call ' . zenx_call_us_phone()) : '' ?>
        </div>
        <?php } else { ?>
        <div class="d-flex align-items-end gap-2 flex-wrap" id="cartAdd">
          <div>
            <label for="zenxQty" class="form-label">Quantity<?= in_array($zenx_calc_mode, [1, 2, 6], true) ? ' (sq ft)' : '' ?></label>
            <input id="zenxQty" class="form-control" type="number" name="cart_quantity" value="<?= zenx_e($products_get_buy_now_qty ?? $zenx_min) ?>" min="<?= zenx_e(rtrim(rtrim(number_format($zenx_min, 2, '.', ''), '0'), '.')) ?>" step="<?= zenx_e($zenx_qty_step) ?>" style="width:7rem">
          </div>
          <input type="hidden" name="products_id" value="<?= $zenx_pid ?>">
          <button type="submit" class="btn btn-primary btn-lg">Add to Cart</button>
          <?= zenx_call_us_phone() !== '' ? zenx_call_us_phone_link_html('Call ' . zenx_call_us_phone()) : '' ?>
        </div>
        <?php } ?>
        <?php
        $zenx_help_message = zenx_define_page_html(
            zenx_define_page_filename('FILENAME_DEFINE_ZENX_PRODUCT_HELP', 'define_zenx_product_help.php'),
            'Questions about this product? Call us at {phone} — we\'re happy to help.'
        );
        if ($zenx_help_message !== '') {
        ?>
        <div class="small text-muted mt-2"><?= $zenx_help_message ?></div>
        <?php } ?>
      <?php if (!$zenx_is_cfp) { ?></form><?php } ?>
      <?php if ($zenx_tabs_style === 'accordion') echo $zenx_render_tabs(); ?>
    </div>
  </div>

  <?php if ($zenx_tabs_style !== 'accordion') echo $zenx_render_tabs(); ?>

  <?php if ($zenx_accessories) { ?>
  <section class="mt-5" aria-labelledby="zenxAccessoriesHeading">
    <h2 id="zenxAccessoriesHeading" class="h4 fw-bold mb-3">Available Accessories</h2>
    <?= zenx_product_grid($zenx_accessories) ?>
  </section>
  <?php } ?>
  <?php if ($zenx_also_purchased) { ?>
  <section class="mt-5" aria-labelledby="zenxAlsoPurchasedHeading">
    <h2 id="zenxAlsoPurchasedHeading" class="h4 fw-bold mb-3"><?= zenx_e($zenx_also_heading) ?></h2>
    <?= zenx_product_grid($zenx_also_purchased) ?>
  </section>
  <?php } ?>
  <?= zenx_roomvo_html($zenx_p) ?>
  <?= ($zenx_prev_next_position === 'bottom' || $zenx_prev_next_position === 'both') ? $zenx_render_prev_next('bottom') : '' ?>
</div>
