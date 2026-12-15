<?php
/** zenX product page. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
require_once $template->get_template_dir('jns_volume_savings.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_volume_savings.php';
require_once $template->get_template_dir('jns_free_shipping.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_free_shipping.php';
require_once $template->get_template_dir('jns_home_polish.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_home_polish.php';

$jns_pid = (int)($_GET['products_id'] ?? 0);
$jns_rows = jns_product_rows([$jns_pid]);
$jns_p = $jns_rows[0] ?? null;
if (!$jns_p) { echo '<p class="alert alert-warning">Product not found. Call us at <?= jns_phone_link_html() ?>.</p>'; return; }
$r = $db->Execute("SELECT products_description, products_url FROM " . TABLE_PRODUCTS_DESCRIPTION . "
    WHERE products_id = $jns_pid AND language_id = " . (int)$_SESSION['languages_id'] . " LIMIT 1");
$jns_desc = $r->EOF ? '' : $r->fields['products_description'];
$jns_master = (int)$jns_p['master_categories_id'];
// Product polish (Dec 10 2026): Prop 65 flag + availability wording.
// Availability follows the same rules as the stock badge: a Stock item with
// quantity on hand is in the store, a Stock item at qty 0 is out of stock,
// and everything else (DropShips flooring / Special Order) ships from the
// vendor. This matches live's "Ships from Vendor / Ships from our store /
// Out of Stock" wording without contradicting the DropShips/In Stock badge.
$jns_prop_65 = 0;
$r = $db->Execute("SHOW COLUMNS FROM " . TABLE_PRODUCTS . " LIKE 'prop_65'");
if (!$r->EOF) {
    $r = $db->Execute("SELECT prop_65 FROM " . TABLE_PRODUCTS . " WHERE products_id = $jns_pid LIMIT 1");
    if (!$r->EOF) $jns_prop_65 = (int)$r->fields['prop_65'];
}
if (strcasecmp(trim((string)($jns_p['Shipping'] ?? '')), 'Stock') === 0) {
    $jns_availability = (float)($jns_p['products_quantity'] ?? 0) > 0
        ? 'In Store — Ships from our store' : 'Out of Stock';
} else {
    $jns_availability = 'Ships from Vendor';
}
// Short description for the buy box: first ~300 chars of plain description
// text. Only shown when the full description is longer, so the buy box never
// duplicates the whole Description tab. Tables/figures/spec blocks are
// stripped first so flooring spec tables don't leak cell text into the box.
$jns_short_desc = '';
$jns_desc_plain = preg_replace('#<(script|style|table|figure|details)[^>]*>.*?</\1>#is', ' ', (string)$jns_desc);
$jns_desc_plain = html_entity_decode(strip_tags((string)$jns_desc_plain), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$jns_desc_plain = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $jns_desc_plain)));
if (mb_strlen($jns_desc_plain) > 340) {
    $jns_short_desc = mb_substr($jns_desc_plain, 0, 300);
    $jns_cut = mb_strrpos($jns_short_desc, ' ');
    if ($jns_cut !== false && $jns_cut > 200) $jns_short_desc = mb_substr($jns_short_desc, 0, $jns_cut);
    $jns_short_desc = rtrim($jns_short_desc, " \t\n\r\0\x0B.,;:") . '…';
}

// Gallery: main + database additional images (zenX Additional Images
// manager, sort order) + filename-based images (_01, _02, ... room scenes)
$jns_images = jns_gallery_images($jns_p['products_image'] ?? '', 20, $jns_pid);
// Product videos: legacy YouTube rows plus uploaded MP4/WebM and Vimeo.
// Every enabled video gets its own gallery slide, in admin sort order.
$jns_videos = [];
$jns_videos_table = jns_resolved_table('products_videos');
if ($jns_videos_table !== '') {
    $jns_video_columns = [];
    $r = $db->Execute("SHOW COLUMNS FROM " . $jns_videos_table);
    while (!$r->EOF) { $jns_video_columns[$r->fields['Field']] = true; $r->MoveNext(); }
    $jns_video_select = "id, youtube_id";
    foreach (['video_type', 'video_url', 'title', 'poster_image', 'sort_order', 'status', 'mime_type'] as $jns_col) {
        $jns_video_select .= isset($jns_video_columns[$jns_col]) ? ", $jns_col" : ", '' AS $jns_col";
    }
    $jns_video_where = isset($jns_video_columns['status']) ? " AND status = 1" : "";
    $jns_video_order = isset($jns_video_columns['sort_order']) ? "sort_order, id" : "id";
    $r = $db->Execute("SELECT $jns_video_select FROM " . $jns_videos_table . " WHERE products_id = $jns_pid$jns_video_where ORDER BY $jns_video_order");
    while (!$r->EOF) {
        $row = $r->fields;
        $type = trim((string)($row['video_type'] ?? '')) ?: 'youtube';
        $title = trim((string)($row['title'] ?? '')) ?: ($jns_p['products_name'] . ' — video');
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
        if ($poster_url === '' && $jns_images) $poster_url = DIR_WS_IMAGES . $jns_images[0];
        $jns_videos[] = [
            'type' => $type,
            'href' => $href,
            'title' => $title,
            'poster' => $poster_url,
            'mime' => trim((string)($row['mime_type'] ?? '')),
        ];
        $r->MoveNext();
    }
}
$jns_slide_count = count($jns_images) + count($jns_videos);
$jns_image_style = jns_tpl_image_style();
$jns_gallery_is_slider = in_array($jns_image_style, ['slider-lightbox', 'slider-zoom-lightbox'], true);
$jns_gallery_is_elevate = in_array($jns_image_style, ['elevate-vertical', 'elevate-horizontal'], true);
$jns_gallery_lightbox = $jns_image_style !== 'zen-default';
$jns_thumb_position = $jns_image_style === 'elevate-vertical' ? 'left'
    : ($jns_image_style === 'elevate-horizontal' ? 'bottom' : jns_tpl_thumb_position());
// Collection Colors: sister colors are color-to-color xsell links within the same
// master category (live convention); other xsell links are Available Accessories.
// Flooring only, with pad/molding/adhesive suppression.
$jns_swatches = [];
$jns_accessories = [];
$jns_xsell_table = jns_resolved_table('products_xsell');
if ($jns_xsell_table !== '') {
    $r = $db->Execute("SELECT xsell_id FROM " . $jns_xsell_table . " WHERE products_id = $jns_pid ORDER BY sort_order, xsell_id LIMIT 60");
    $ids = [];
    while (!$r->EOF) { $ids[] = (int)$r->fields['xsell_id']; $r->MoveNext(); }
    $ids = array_values(array_diff(array_unique($ids), [$jns_pid]));
    if ($ids) {
        $rows = jns_product_rows($ids);
        foreach ($rows as $row) {
            if ((int)$row['master_categories_id'] === $jns_master && jns_swatches_allowed($jns_master, $jns_p['products_name'])) {
                $jns_swatches[] = $row;
            } else {
                $jns_accessories[] = $row;
            }
        }
        if ($jns_swatches) array_unshift($jns_swatches, $jns_p);
        $jns_accessories = array_slice($jns_accessories, 0, 8);
    }
}
// Sister colors fallback: all products in the same collection (master) category.
if (!$jns_swatches && jns_swatches_allowed($jns_master, $jns_p['products_name'])) {
    $r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $jns_master ORDER BY products_id LIMIT 61");
    $ids = [];
    while (!$r->EOF) { $ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if (count($ids) > 1 && count($ids) <= 60) $jns_swatches = jns_product_rows($ids);
}
$jns_min = (float)($jns_p['products_quantity_order_min'] ?? 1);
if ($jns_min <= 0) $jns_min = 1;
// Product calculators (live modes 1/2/6 flooring, 3 thinset, 4 grout,
// 5 patch/leveler). Product Page setting: Auto / Flooring only / None.
$jns_calc_mode = jns_calculator_mode($jns_p);
$jns_calc_coverage = jns_calculator_coverage($jns_p);
$jns_calc_price = function_exists('zen_get_products_actual_price')
    ? (float)zen_get_products_actual_price($jns_pid) : (float)($jns_p['products_price'] ?? 0);
// MAP/CFP: never advertise the real price (incl. calculator data attributes).
$jns_is_map = function_exists('jns_is_map') && jns_is_map($jns_p);
$jns_hide_price = $jns_is_map || jns_is_cfp($jns_p);
$jns_hidden_price_text = $jns_is_map ? jns_map_message_text($jns_p) : jns_call_for_price_text();
$jns_calc_waste = max(0, min(50, (int)jns_tpl_setting('JNS_TPL_CALCULATOR_WASTE', '0')));
$jns_calc_overage = max(0, min(25, (int)jns_tpl_setting('JNS_TPL_COVERAGE_OVERAGE', '10')));
$jns_calc_override = $jns_calc_mode >= 3 && $jns_calc_mode <= 5 ? jns_calculator_override($jns_pid) : null;
$jns_qty_step = $jns_calc_mode === 2 && $jns_calc_coverage > 1
    ? rtrim(rtrim(number_format($jns_calc_coverage, 2, '.', ''), '0'), '.') : 'any';
// Quantity on hand, shown in the buy box below: Stock items show their
// real on-hand number (only when sane — a handful of rows carry absurd
// quantities, e.g. linear feet in the thousands, and those show no number
// rather than a wrong one). Non-Stock items never carry a quantity: their
// qty is always 0 and the Availability wording already says Ships from Vendor.
$jns_is_stock_item = strcasecmp(trim((string)($jns_p['Shipping'] ?? '')), 'Stock') === 0;
$jns_qty_on_hand = (float)($jns_p['products_quantity'] ?? 0);
$jns_show_qty_on_hand = $jns_is_stock_item && $jns_qty_on_hand > 0 && $jns_qty_on_hand <= 10000;
$jns_qty_on_hand_text = $jns_show_qty_on_hand
    ? rtrim(rtrim(number_format($jns_qty_on_hand, 2, '.', ''), '0'), '.') : '';
// Box size, shown in the buy box even when the calculator is off.
$jns_show_box_size = $jns_calc_coverage > 1 && function_exists('jns_is_box_product') && jns_is_box_product($jns_p);

// Product information tabs: Description, Reviews, Product Resources, Specifications.
// Style (Tools > zenX Template Settings > Product Page): bottom (default,
// full-width under the product), accordion (under pricing/Add to Cart),
// or vertical (tabs down the left side).
$jns_tabs_style = strtolower(jns_tpl_setting('JNS_TPL_PRODUCT_TABS_STYLE', 'bottom'));
if (!in_array($jns_tabs_style, ['bottom', 'accordion', 'vertical'], true)) $jns_tabs_style = 'bottom';
// Reviews (approved only)
$jns_reviews = [];
$jns_review_avg = 0;
$r = $db->Execute("SELECT r.reviews_id, r.customers_name, r.reviews_rating, r.date_added, rd.reviews_text
    FROM " . TABLE_REVIEWS . " r
    JOIN " . TABLE_REVIEWS_DESCRIPTION . " rd ON rd.reviews_id = r.reviews_id AND rd.languages_id = " . (int)$_SESSION['languages_id'] . "
    WHERE r.products_id = $jns_pid AND r.status = 1 ORDER BY r.date_added DESC LIMIT 50");
while (!$r->EOF) { $jns_reviews[] = $r->fields; $r->MoveNext(); }
if ($jns_reviews) {
    $jns_review_avg = array_sum(array_column($jns_reviews, 'reviews_rating')) / count($jns_reviews);
}
// PDFs: legacy product_extra_fields file_1..4 plus uploaded documents.
// The same row's extra_field / text_1..4 feed the More Info tab below
// (file_1..4 themselves stay in Product Resources, not duplicated).
$jns_pdfs = [];
$jns_more_info = [];
$jns_pef_table = jns_resolved_table('product_extra_fields');
if ($jns_pef_table !== '') {
    $r = $db->Execute("SELECT extra_field, text_1, text_2, text_3, text_4,
            file_1, file_2, file_3, file_4, file_1_title, file_2_title, file_3_title, file_4_title
        FROM " . $jns_pef_table . " WHERE products_id = $jns_pid LIMIT 1");
    if (!$r->EOF) {
        // extra_field also holds calculator JSON ({"calc":...}) — that is
        // machine data for the calculators, never customer copy.
        $jns_extra = trim((string)($r->fields['extra_field'] ?? ''));
        if ($jns_extra !== '' && !is_array(json_decode($jns_extra, true))) {
            $jns_more_info[] = ['', $jns_extra];
        }
        for ($i = 1; $i <= 4; $i++) {
            $jns_text = trim((string)($r->fields['text_' . $i] ?? ''));
            if ($jns_text !== '') {
                $jns_label = defined('PRODUCT_TEXT_' . $i) ? trim((string)constant('PRODUCT_TEXT_' . $i)) : '';
                $jns_more_info[] = [$jns_label, $jns_text];
            }
        }
        for ($i = 1; $i <= 4; $i++) {
            $file = trim((string)($r->fields['file_' . $i] ?? ''));
            if ($file === '' || !is_file(DIR_FS_CATALOG . 'product_extra_files/' . basename($file))) continue;
            $title = trim(rtrim(trim(strip_tags((string)($r->fields['file_' . $i . '_title'] ?? ''))), ':'));
            if ($title === '') $title = trim(str_replace(['_', '-'], ' ', pathinfo($file, PATHINFO_FILENAME)));
            $jns_pdfs[] = ['title' => $title, 'url' => DIR_WS_CATALOG . 'product_extra_files/' . rawurlencode(basename($file)),
                'meta' => 'PDF', 'sort' => $i];
        }
    }
}
$jns_docs_table = jns_resolved_table('jns_product_documents');
if ($jns_docs_table !== '') {
    $r = $db->Execute("SELECT title, file_path, original_filename, file_size, sort_order
        FROM " . $jns_docs_table . " WHERE products_id = $jns_pid AND status = 1 ORDER BY sort_order, id");
    while (!$r->EOF) {
        $path = ltrim((string)$r->fields['file_path'], '/');
        if (preg_match('#^product_documents/\d+/[A-Za-z0-9._-]+\.pdf$#i', $path) && is_file(DIR_FS_CATALOG . $path)) {
            $jns_pdfs[] = [
                'title' => trim((string)$r->fields['title']) !== '' ? $r->fields['title'] : 'PDF Document',
                'url' => DIR_WS_CATALOG . $path,
                'meta' => 'PDF' . ((int)$r->fields['file_size'] > 0 ? ' · ' . number_format((int)$r->fields['file_size'] / 1048576, 2) . ' MB' : ''),
                'sort' => 100 + (int)$r->fields['sort_order'],
            ];
        }
        $r->MoveNext();
    }
}
usort($jns_pdfs, static fn($a, $b) => $a['sort'] <=> $b['sort']);
// Specifications: structured admin rows plus basic product data.
$jns_specs = [];
if (!empty($jns_p['manufacturers_name'])) $jns_specs[] = ['Brand', $jns_p['manufacturers_name']];
if (!empty($jns_p['products_model'])) $jns_specs[] = ['Model', $jns_p['products_model']];
$jns_spec_cols = ['products_mpn', 'products_weight', 'products_length', 'products_width', 'products_height'];
if (function_exists('jns_has_column') && jns_has_column(TABLE_PRODUCTS, 'products_barcode')) $jns_spec_cols[] = 'products_barcode';
$r = $db->Execute("SELECT " . implode(', ', $jns_spec_cols) . "
    FROM " . TABLE_PRODUCTS . " WHERE products_id = $jns_pid LIMIT 1");
if (!$r->EOF) {
    if (trim((string)$r->fields['products_mpn']) !== '') $jns_specs[] = ['Manufacturer Part Number', $r->fields['products_mpn']];
    if (trim((string)($r->fields['products_barcode'] ?? '')) !== '') $jns_specs[] = ['UPC / Barcode', $r->fields['products_barcode']];
    if ((float)$r->fields['products_weight'] > 0) $jns_specs[] = ['Weight', rtrim(rtrim(number_format((float)$r->fields['products_weight'], 2), '0'), '.') . ' lbs'];
    $jns_dims = [];
    foreach (['products_length' => 'L', 'products_width' => 'W', 'products_height' => 'H'] as $col => $label) {
        if ((float)$r->fields[$col] > 0) $jns_dims[] = rtrim(rtrim(number_format((float)$r->fields[$col], 2), '0'), '.') . '" ' . $label;
    }
    if ($jns_dims) $jns_specs[] = ['Dimensions', implode(' × ', $jns_dims)];
}
$jns_specs_table = jns_resolved_table('jns_product_specifications');
if ($jns_specs_table !== '') {
    $r = $db->Execute("SELECT spec_name, spec_value FROM " . $jns_specs_table . "
        WHERE products_id = $jns_pid ORDER BY sort_order, id");
    while (!$r->EOF) {
        $jns_specs[] = [$r->fields['spec_name'], $r->fields['spec_value']];
        $r->MoveNext();
    }
}
// Tab panels. Description always shows; Reviews always shows so shoppers can
// write one; Product Resources/Specifications only when they have content.
$jns_tabs = [];
$jns_tabs[] = ['id' => 'description', 'label' => 'Description', 'html' =>
    trim(strip_tags($jns_desc)) !== '' ? '<div class="content">' . $jns_desc . '</div>'
        : '<p class="text-muted mb-0">No description yet for this product. Call us at <?= jns_phone_link_html() ?> with any questions.</p>'];
$jns_reviews_html = '';
if ($jns_reviews) {
    $jns_reviews_html .= '<p class="mb-3"><strong>' . number_format($jns_review_avg, 1) . ' out of 5</strong> based on '
        . count($jns_reviews) . ' review' . (count($jns_reviews) === 1 ? '' : 's') . '</p>';
    foreach ($jns_reviews as $review) {
        $rating = max(0, min(5, (int)$review['reviews_rating']));
        $jns_reviews_html .= '<article class="border rounded-4 p-3 mb-3">'
            . '<div class="d-flex flex-wrap justify-content-between gap-2"><strong>' . jns_e($review['customers_name']) . '</strong>'
            . '<span class="text-warning" role="img" aria-label="Rated ' . $rating . ' out of 5">' . str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) . '</span></div>'
            . '<div class="small text-muted mb-2">' . jns_e(date('F j, Y', strtotime((string)$review['date_added']))) . '</div>'
            . '<p class="mb-0">' . nl2br(jns_e($review['reviews_text'])) . '</p></article>';
    }
} else {
    $jns_reviews_html .= '<p>No reviews yet for this product. Be the first to share how it worked for you.</p>';
}
$jns_reviews_html .= '<a class="btn btn-outline-primary rounded-pill" href="'
    . jns_e(zen_href_link('product_reviews_write', 'products_id=' . $jns_pid)) . '">Write a Review</a>';
$jns_tabs[] = ['id' => 'reviews', 'label' => 'Reviews (' . count($jns_reviews) . ')', 'html' => $jns_reviews_html];
if ($jns_more_info) {
    $jns_more_html = '<ul class="list-unstyled mb-0">';
    foreach ($jns_more_info as [$jns_mi_label, $jns_mi_value]) {
        // Admin-entered extra_field may carry simple HTML (live echoed it
        // raw); keep basic formatting tags, strip everything else.
        $jns_mi_html = strpos($jns_mi_value, '<') !== false
            ? strip_tags($jns_mi_value, '<p><br><ul><ol><li><strong><em><b><i><a>')
            : nl2br(jns_e($jns_mi_value));
        $jns_more_html .= '<li class="mb-2">'
            . ($jns_mi_label !== '' ? '<strong>' . jns_e(rtrim($jns_mi_label, ':')) . ':</strong> ' : '')
            . $jns_mi_html . '</li>';
    }
    $jns_more_html .= '</ul>';
    $jns_tabs[] = ['id' => 'more-info', 'label' => 'More Info', 'html' => $jns_more_html];
}
if ($jns_pdfs) {
    $jns_pdfs_html = '<ul class="list-group list-group-flush">';
    foreach ($jns_pdfs as $pdf) {
        $jns_pdfs_html .= '<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0">'
            . '<span><strong>' . jns_e($pdf['title']) . '</strong> <span class="small text-muted">' . jns_e($pdf['meta']) . '</span></span>'
            . '<span class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary rounded-pill" href="' . jns_e($pdf['url']) . '" target="_blank" rel="noopener">View PDF</a>'
            . '<a class="btn btn-sm btn-primary rounded-pill" href="' . jns_e($pdf['url']) . '" download>Download</a></span></li>';
    }
    $jns_pdfs_html .= '</ul>';
    $jns_tabs[] = ['id' => 'pdfs', 'label' => 'Product Resources (' . count($jns_pdfs) . ')', 'html' => $jns_pdfs_html];
}
if ($jns_specs) {
    $jns_specs_html = '<div class="table-responsive"><table class="table table-striped align-middle mb-0"><tbody>';
    foreach ($jns_specs as [$spec_name, $spec_value]) {
        $jns_specs_html .= '<tr><th scope="row" style="width:32%">' . jns_e($spec_name) . '</th><td>' . nl2br(jns_e($spec_value)) . '</td></tr>';
    }
    $jns_specs_html .= '</tbody></table></div>';
    $jns_tabs[] = ['id' => 'specifications', 'label' => 'Specifications', 'html' => $jns_specs_html];
}
// Also Purchased: real co-purchase data from orders_products when it exists
// (staging orders are scrubbed to 0, so this populates after cutover).
// Fallback is same-category related products, honestly labeled
// "You May Also Like" — never dressed up as purchase history. Sister colors
// and accessories already shown above are excluded from the fallback.
$jns_also_purchased = [];
$jns_also_heading = 'Also Purchased';
if ($db->Execute("SHOW TABLES LIKE '" . TABLE_ORDERS_PRODUCTS . "'")->RecordCount() > 0) {
    $r = $db->Execute("SELECT op2.products_id, COUNT(DISTINCT op2.orders_id) AS times_bought
        FROM " . TABLE_ORDERS_PRODUCTS . " op1
        JOIN " . TABLE_ORDERS_PRODUCTS . " op2
          ON op2.orders_id = op1.orders_id AND op2.products_id <> op1.products_id
        WHERE op1.products_id = $jns_pid
        GROUP BY op2.products_id ORDER BY times_bought DESC, op2.products_id LIMIT 4");
    $jns_also_ids = [];
    while (!$r->EOF) { $jns_also_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if ($jns_also_ids) $jns_also_purchased = jns_product_rows($jns_also_ids);
}
if (!$jns_also_purchased && $jns_master > 0) {
    $jns_exclude = array_merge([$jns_pid],
        array_map(static fn($row) => (int)$row['products_id'], $jns_swatches),
        array_map(static fn($row) => (int)$row['products_id'], $jns_accessories));
    $r = $db->Execute("SELECT p.products_id FROM " . TABLE_PRODUCTS . " p
        JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
          ON pd.products_id = p.products_id AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
        WHERE p.products_status = 1 AND p.master_categories_id = $jns_master
          AND p.products_id NOT IN (" . implode(',', array_map('intval', $jns_exclude)) . ")
        ORDER BY p.products_sort_order, pd.products_name, p.products_id LIMIT 4");
    $jns_also_ids = [];
    while (!$r->EOF) { $jns_also_ids[] = (int)$r->fields['products_id']; $r->MoveNext(); }
    if ($jns_also_ids) {
        $jns_also_purchased = jns_product_rows($jns_also_ids);
        $jns_also_heading = 'You May Also Like';
    }
}
// Prev/Next product within the category. Core product_prev_next.php already
// ran in main_template_vars (PRODUCT_INFO_PREVIOUS_NEXT=1) using the listing
// sort order; reuse its $previous/$next_item, with an id-neighbour fallback
// in the master category if core vars are unavailable.
$jns_prev_id = isset($previous) ? (int)$previous : 0;
$jns_next_id = isset($next_item) ? (int)$next_item : 0;
if (($jns_prev_id <= 0 || $jns_next_id <= 0 || $jns_prev_id === $jns_pid || $jns_next_id === $jns_pid) && $jns_master > 0) {
    $r = $db->Execute("SELECT MAX(products_id) AS prev_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $jns_master AND products_id < $jns_pid");
    $jns_prev_id = (!$r->EOF && $r->fields['prev_id'] !== null) ? (int)$r->fields['prev_id'] : 0;
    $r = $db->Execute("SELECT MIN(products_id) AS next_id FROM " . TABLE_PRODUCTS . "
        WHERE products_status = 1 AND master_categories_id = $jns_master AND products_id > $jns_pid");
    $jns_next_id = (!$r->EOF && $r->fields['next_id'] !== null) ? (int)$r->fields['next_id'] : 0;
    if ($jns_prev_id <= 0 || $jns_next_id <= 0) {
        $r = $db->Execute("SELECT MIN(products_id) AS first_id, MAX(products_id) AS last_id, COUNT(*) AS c
            FROM " . TABLE_PRODUCTS . " WHERE products_status = 1 AND master_categories_id = $jns_master");
        if (!$r->EOF && (int)$r->fields['c'] > 1) {
            if ($jns_prev_id <= 0) $jns_prev_id = (int)$r->fields['last_id'];
            if ($jns_next_id <= 0) $jns_next_id = (int)$r->fields['first_id'];
        }
    }
}
$jns_prev_next_rows = [];
if ($jns_prev_id > 0 && $jns_prev_id !== $jns_pid) $jns_prev_next_rows['prev'] = jns_product_rows([$jns_prev_id])[0] ?? null;
if ($jns_next_id > 0 && $jns_next_id !== $jns_pid) $jns_prev_next_rows['next'] = jns_product_rows([$jns_next_id])[0] ?? null;
$jns_prev_next_rows = array_filter($jns_prev_next_rows);
$jns_category_name = '';
if ($jns_master > 0) {
    $r = $db->Execute("SELECT categories_name FROM " . TABLE_CATEGORIES_DESCRIPTION . "
        WHERE categories_id = $jns_master AND language_id = " . (int)$_SESSION['languages_id'] . " LIMIT 1");
    if (!$r->EOF) $jns_category_name = trim((string)$r->fields['categories_name']);
}
$jns_prev_next_position = strtolower(jns_tpl_setting('JNS_TPL_PREV_NEXT_POSITION', 'both'));
if (!in_array($jns_prev_next_position, ['top', 'bottom', 'both'], true)) $jns_prev_next_position = 'both';
$jns_render_prev_next = static function ($jns_position) use ($jns_prev_next_rows, $jns_category_name, $jns_master) {
    if (!$jns_prev_next_rows) return '';
    $jns_position = $jns_position === 'bottom' ? 'bottom' : 'top';
    $jns_classes = $jns_position === 'bottom'
        ? 'jns-prev-next jns-prev-next--bottom d-flex flex-wrap justify-content-between align-items-center gap-2 mt-5 pt-4 border-top'
        : 'jns-prev-next jns-prev-next--top d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom';
    ob_start();
    ?>
  <nav class="<?= $jns_classes ?>" data-jns-prev-next="<?= $jns_position ?>"
       aria-label="More products<?= $jns_category_name !== '' ? ' in ' . jns_e($jns_category_name) : '' ?>">
    <span>
      <?php if (!empty($jns_prev_next_rows['prev'])) { ?>
      <a class="btn btn-outline-primary rounded-pill" rel="prev"
         href="<?= jns_e(jns_product_url($jns_prev_next_rows['prev']['products_id'], jns_cpath($jns_master))) ?>"
         title="<?= jns_e($jns_prev_next_rows['prev']['products_name']) ?>">&larr; Previous Product</a>
      <?php } ?>
    </span>
    <?php if ($jns_category_name !== '' && $jns_master > 0) { ?>
    <a class="btn btn-outline-primary rounded-pill" href="<?= jns_e(jns_category_url($jns_master, jns_cpath($jns_master))) ?>">Back to <?= jns_e($jns_category_name) ?></a>
    <?php } ?>
    <span>
      <?php if (!empty($jns_prev_next_rows['next'])) { ?>
      <a class="btn btn-outline-primary rounded-pill" rel="next"
         href="<?= jns_e(jns_product_url($jns_prev_next_rows['next']['products_id'], jns_cpath($jns_master))) ?>"
         title="<?= jns_e($jns_prev_next_rows['next']['products_name']) ?>">Next Product &rarr;</a>
      <?php } ?>
    </span>
  </nav>
    <?php
    return ob_get_clean();
};
$jns_render_tabs = static function () use ($jns_tabs, $jns_tabs_style, $jns_pid) {
    ob_start();
    if ($jns_tabs_style === 'accordion') { ?>
  <section class="jns-product-tabs jns-product-tabs--accordion mt-4" aria-label="Product information">
    <div class="accordion" id="jnsProductAccordion-<?= $jns_pid ?>">
      <?php foreach ($jns_tabs as $i => $tab) { ?>
      <div class="accordion-item">
        <h2 class="accordion-header" id="jnsAccHead-<?= $jns_pid ?>-<?= $tab['id'] ?>">
          <button class="accordion-button<?= $i === 0 ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse"
                  data-bs-target="#jnsAcc-<?= $jns_pid ?>-<?= $tab['id'] ?>"
                  aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>"
                  aria-controls="jnsAcc-<?= $jns_pid ?>-<?= $tab['id'] ?>"><?= jns_e($tab['label']) ?></button>
        </h2>
        <div id="jnsAcc-<?= $jns_pid ?>-<?= $tab['id'] ?>" class="accordion-collapse collapse<?= $i === 0 ? ' show' : '' ?>"
             aria-labelledby="jnsAccHead-<?= $jns_pid ?>-<?= $tab['id'] ?>" data-bs-parent="#jnsProductAccordion-<?= $jns_pid ?>">
          <div class="accordion-body"><?= $tab['html'] ?></div>
        </div>
      </div>
      <?php } ?>
    </div>
  </section>
    <?php } elseif ($jns_tabs_style === 'vertical') { ?>
  <section class="jns-product-tabs jns-product-tabs--vertical mt-5" aria-label="Product information">
    <div class="row g-3">
      <div class="col-12 col-md-3">
        <div class="nav flex-row flex-md-column nav-pills gap-2" role="tablist" aria-orientation="vertical">
          <?php foreach ($jns_tabs as $i => $tab) { ?>
          <button class="nav-link text-start<?= $i === 0 ? ' active' : '' ?>" id="jnsTabBtn-<?= $jns_pid ?>-<?= $tab['id'] ?>"
                  data-bs-toggle="pill" data-bs-target="#jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>" type="button" role="tab"
                  aria-controls="jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= jns_e($tab['label']) ?></button>
          <?php } ?>
        </div>
      </div>
      <div class="col-12 col-md-9">
        <div class="tab-content border rounded-4 p-3 p-md-4 bg-white">
          <?php foreach ($jns_tabs as $i => $tab) { ?>
          <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>"
               role="tabpanel" aria-labelledby="jnsTabBtn-<?= $jns_pid ?>-<?= $tab['id'] ?>" tabindex="0"><?= $tab['html'] ?></div>
          <?php } ?>
        </div>
      </div>
    </div>
  </section>
    <?php } else { ?>
  <section class="jns-product-tabs jns-product-tabs--bottom mt-5" aria-label="Product information">
    <ul class="nav nav-tabs flex-nowrap overflow-auto" role="tablist">
      <?php foreach ($jns_tabs as $i => $tab) { ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link text-nowrap<?= $i === 0 ? ' active' : '' ?>" id="jnsTabBtn-<?= $jns_pid ?>-<?= $tab['id'] ?>"
                data-bs-toggle="tab" data-bs-target="#jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>" type="button" role="tab"
                aria-controls="jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= jns_e($tab['label']) ?></button>
      </li>
      <?php } ?>
    </ul>
    <div class="tab-content border border-top-0 rounded-bottom-4 p-3 p-md-4 bg-white">
      <?php foreach ($jns_tabs as $i => $tab) { ?>
      <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="jnsTab-<?= $jns_pid ?>-<?= $tab['id'] ?>"
           role="tabpanel" aria-labelledby="jnsTabBtn-<?= $jns_pid ?>-<?= $tab['id'] ?>" tabindex="0"><?= $tab['html'] ?></div>
      <?php } ?>
    </div>
  </section>
    <?php }
    return ob_get_clean();
};
?>
<div class="centerColumn" id="productInfo">
  <?= ($jns_prev_next_position === 'top' || $jns_prev_next_position === 'both') ? $jns_render_prev_next('top') : '' ?>
  <div class="row g-4">
    <div class="col-12 col-lg-6">
      <?php if ($jns_slide_count > 0) { ?>
      <div class="jns-gallery jns-gallery--style-<?= jns_e($jns_image_style) ?> jns-gallery--thumbs-<?= jns_e($jns_thumb_position) ?>" data-jns-gallery data-jns-image-style="<?= jns_e($jns_image_style) ?>" data-jns-thumb-position="<?= jns_e($jns_thumb_position) ?>">
        <div class="<?= $jns_gallery_is_slider ? 'swiper' : 'jns-gallery-static' ?> jns-gallery-main" id="jnsGalleryMain" aria-label="<?= jns_e($jns_p['products_name']) ?> images">
          <div class="<?= $jns_gallery_is_slider ? 'swiper-wrapper' : 'jns-gallery-static-wrapper' ?>">
            <?php foreach ($jns_images as $i => $img) { $full = DIR_WS_IMAGES . $img; ?>
            <div class="<?= $jns_gallery_is_slider ? 'swiper-slide' : 'jns-gallery-static-slide' ?><?= !$jns_gallery_is_slider && $i === 0 ? ' is-active' : '' ?>" data-jns-gallery-index="<?= $i ?>">
              <div class="<?= $jns_gallery_is_slider ? 'swiper-zoom-container ' : '' ?>jns-zoom-wrap">
                <a class="<?= $jns_gallery_lightbox ? 'glightbox jns-lightbox ' : '' ?>jns-gallery-link" href="<?= jns_e($full) ?>"
                   <?php if ($jns_gallery_lightbox) { ?>data-gallery="jns-product-<?= $jns_pid ?>"
                   data-title="<?= jns_e($jns_p['products_name']) ?>"<?php } else { ?>target="_blank" rel="noopener"<?php } ?>
                   aria-label="View larger image <?= $i + 1 ?> of <?= $jns_slide_count ?>: <?= jns_e($jns_p['products_name']) ?>">
                  <img src="<?= jns_e($full) ?>"
                       alt="<?= jns_e($jns_p['products_name']) ?><?= $i > 0 ? ' — additional image ' . ($i + 1) : '' ?>"
                       <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                </a>
              </div>
            </div>
            <?php } ?>
            <?php foreach ($jns_videos as $jns_video_index => $jns_video) { $jns_gallery_index = count($jns_images) + $jns_video_index; ?>
            <div class="<?= $jns_gallery_is_slider ? 'swiper-slide' : 'jns-gallery-static-slide' ?><?= !$jns_gallery_is_slider && $jns_gallery_index === 0 ? ' is-active' : '' ?>" data-jns-gallery-index="<?= $jns_gallery_index ?>">
              <div class="jns-zoom-wrap jns-video-slide">
                <a class="<?= $jns_gallery_lightbox ? 'glightbox jns-lightbox ' : '' ?>jns-gallery-link" href="<?= jns_e($jns_video['href']) ?>"
                   <?php if ($jns_gallery_lightbox) { ?>data-gallery="jns-product-<?= $jns_pid ?>" data-type="video"
                   <?php if ($jns_video['poster'] !== '') { ?>data-poster="<?= jns_e($jns_video['poster']) ?>"<?php } ?>
                   data-title="<?= jns_e($jns_video['title']) ?>"<?php } else { ?>target="_blank" rel="noopener"<?php } ?>
                   aria-label="Watch product video <?= $jns_video_index + 1 ?> of <?= count($jns_videos) ?>: <?= jns_e($jns_video['title']) ?>">
                  <?php if ($jns_video['poster'] !== '') { ?><img src="<?= jns_e($jns_video['poster']) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
                  <?php } else { ?><span class="jns-noimg">Product Video</span><?php } ?>
                  <span class="jns-video-play" aria-hidden="true">&#9654;</span>
                  <span class="jns-video-label" style="max-width:90%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= jns_e($jns_video['title']) ?></span>
                </a>
              </div>
            </div>
            <?php } ?>
          </div>
          <?php if ($jns_slide_count > 1 && $jns_image_style !== 'zen-default') { ?>
          <button type="button" class="<?= $jns_gallery_is_slider ? 'swiper-button-prev' : 'jns-gallery-static-prev' ?> jns-gallery-btn" aria-label="Previous image"></button>
          <button type="button" class="<?= $jns_gallery_is_slider ? 'swiper-button-next' : 'jns-gallery-static-next' ?> jns-gallery-btn" aria-label="Next image"></button>
          <?php if ($jns_gallery_is_slider) { ?><div class="swiper-pagination jns-gallery-pagination"></div><?php } ?>
          <?php } ?>
          <?php if ($jns_image_style === 'slider-zoom-lightbox') { ?>
          <span class="jns-zoom-hint" aria-hidden="true">Hover to zoom &middot; click for full screen</span>
          <?php } elseif ($jns_gallery_is_elevate) { ?>
          <span class="jns-zoom-hint" aria-hidden="true">Hover to magnify &middot; click for full screen</span>
          <?php } elseif ($jns_gallery_lightbox) { ?>
          <span class="jns-zoom-hint" aria-hidden="true">Click for full screen</span>
          <?php } ?>
        </div>
        <?php if ($jns_slide_count > 1) { ?>
        <div class="<?= $jns_gallery_is_slider ? 'swiper' : 'jns-gallery-thumbs-static' ?> jns-gallery-thumbs" id="jnsGalleryThumbs" aria-label="Product image thumbnails">
          <div class="<?= $jns_gallery_is_slider ? 'swiper-wrapper' : 'jns-gallery-thumbs-static-wrapper' ?>">
            <?php foreach ($jns_images as $i => $img) { ?>
            <div class="<?= $jns_gallery_is_slider ? 'swiper-slide' : 'jns-thumb-static' ?> jns-thumb-slide<?= !$jns_gallery_is_slider && $i === 0 ? ' is-active' : '' ?>" data-jns-gallery-index="<?= $i ?>"<?php if (!$jns_gallery_is_slider) { ?> role="button" tabindex="0" aria-label="Show image <?= $i + 1 ?> of <?= $jns_slide_count ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"<?php } ?>>
              <img src="<?= jns_e(DIR_WS_IMAGES . $img) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
              <span class="visually-hidden">Image <?= $i + 1 ?></span>
            </div>
            <?php } ?>
            <?php foreach ($jns_videos as $jns_video_index => $jns_video) { $jns_gallery_index = count($jns_images) + $jns_video_index; ?>
            <div class="<?= $jns_gallery_is_slider ? 'swiper-slide' : 'jns-thumb-static' ?> jns-thumb-slide jns-thumb-video<?= !$jns_gallery_is_slider && $jns_gallery_index === 0 ? ' is-active' : '' ?>" data-jns-gallery-index="<?= $jns_gallery_index ?>" title="<?= jns_e($jns_video['title']) ?>"<?php if (!$jns_gallery_is_slider) { ?> role="button" tabindex="0" aria-label="Show video <?= $jns_video_index + 1 ?>: <?= jns_e($jns_video['title']) ?>" aria-pressed="<?= $jns_gallery_index === 0 ? 'true' : 'false' ?>"<?php } ?>>
              <?php if ($jns_video['poster'] !== '') { ?><img src="<?= jns_e($jns_video['poster']) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async"><?php } ?>
              <span class="jns-video-play jns-video-play--sm" aria-hidden="true">&#9654;</span>
              <span class="visually-hidden">Video <?= $jns_video_index + 1 ?>: <?= jns_e($jns_video['title']) ?></span>
            </div>
            <?php } ?>
          </div>
        </div>
        <?php } ?>
      </div>
      <?php } else { ?>
      <div class="jns-gallery-main jns-gallery-empty"><span class="jns-noimg py-5">Picture Coming Soon</span></div>
      <?php } ?>
    </div>
    <div class="col-12 col-lg-6">
      <?php if (!empty($jns_p['manufacturers_name'])) { ?><div class="jns-brand"><?= jns_e($jns_p['manufacturers_name']) ?></div><?php } ?>
      <h1 class="h2 fw-bold"><?= jns_e($jns_p['products_name']) ?></h1>
      <?php if (!empty($jns_p['products_model'])) { ?><p class="text-muted mb-2">Model: <?= jns_e($jns_p['products_model']) ?></p><?php } ?>
      <p class="mb-2"><?= jns_stock_badge($jns_p) ?>
        <span class="jns-availability small ms-2"><span class="text-muted">Availability:</span> <strong><?= jns_e($jns_availability) ?></strong></span>
        <?php if ($jns_min > 1) { ?><span class="text-muted small ms-2">Minimum order: <?= rtrim(rtrim(number_format($jns_min, 2), '0'), '.') ?></span><?php } ?>
        <?php if ($jns_show_qty_on_hand) { ?><span class="small ms-2"><span class="text-muted">In Store:</span> <strong><?= jns_e($jns_qty_on_hand_text) ?></strong></span><?php } ?>
      </p>
      <?php if ($jns_show_box_size) { ?><p class="small fw-semibold mb-2">Sold by the Box: <?= jns_e(rtrim(rtrim(number_format($jns_calc_coverage, 2), '0'), '.')) ?> sq ft per box</p><?php } ?>
      <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-2">
        <div class="fs-3" id="productPrices"><?= jns_price_html($jns_p) ?></div>
        <?php $jns_stars_full = $jns_reviews ? max(0, min(5, (int)round($jns_review_avg))) : 0; ?>
        <a class="jns-review-summary" href="#jnsTab-<?= $jns_pid ?>-reviews" data-jns-open-tab="reviews" data-jns-pid="<?= $jns_pid ?>"
           aria-label="<?= $jns_reviews ? 'Rated ' . number_format($jns_review_avg, 1) . ' out of 5 from ' . count($jns_reviews) . ' review' . (count($jns_reviews) === 1 ? '' : 's') . ' — read reviews' : 'No reviews yet — write a review' ?>">
          <span class="jns-review-stars" aria-hidden="true"><?= str_repeat('★', $jns_stars_full) . str_repeat('☆', 5 - $jns_stars_full) ?></span>
          <span>(<?= count($jns_reviews) ?> Review<?= count($jns_reviews) === 1 ? '' : 's' ?>)</span>
        </a>
      </div>
      <?= jns_volume_savings_html($jns_pid, $jns_p) ?>
      <?php if (!$jns_hide_price) { ?><?= jns_product_sale_countdown_html($jns_pid) ?><?php } ?>
      <?php if (!defined('JNS_REPORT_PRICE_ENABLED') || JNS_REPORT_PRICE_ENABLED === '1') { ?>
      <div class="jns-beat-price mt-0 mb-3">
        <p class="mb-2"><strong><?= jns_e(defined('JNS_REPORT_PRICE_GUARANTEE_TEXT') && trim(JNS_REPORT_PRICE_GUARANTEE_TEXT) !== '' ? JNS_REPORT_PRICE_GUARANTEE_TEXT : "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)") ?></strong></p>
        <a class="btn btn-outline-primary" href="<?= jns_e(zen_href_link(defined('FILENAME_REPORT_A_PRICE') ? FILENAME_REPORT_A_PRICE : 'report_a_price', 'products_id=' . (int)$jns_pid)) ?>">Report a Price</a>
      </div>
      <?php } ?>
      <?= jns_free_shipping_message_html($jns_p, $jns_calc_mode) ?>
      <?php if ($jns_short_desc !== '' && jns_tpl_enabled('JNS_TPL_SHORT_DESCRIPTION', true)) { ?>
      <p class="jns-short-desc"><?= jns_e($jns_short_desc) ?>
        <a href="#jnsTab-<?= $jns_pid ?>-description" data-jns-open-tab="description" data-jns-pid="<?= $jns_pid ?>">Read more</a></p>
      <?php } ?>
      <?php if ($jns_prop_65 === 1) { ?>
      <div class="jns-prop65 alert alert-warning d-flex align-items-center gap-2 py-2 px-3" role="note">
        <img src="<?= jns_e(DIR_WS_CATALOG . 'images/uploads/warn-prop65.png') ?>" alt="Prop 65 Warning" width="41" height="33" loading="lazy">
        <a href="<?= jns_e(zen_href_link('page', 'id=14')) ?>"><strong>California Residents: Proposition 65 Warning!</strong></a>
      </div>
      <?php } ?>

      <?php if ($jns_swatches) { ?>
      <div class="mb-4">
        <h2 class="h6 fw-bold"><?= jns_e(jns_label('JNS_TPL_LABEL_COLOR_OPTIONS', 'Color Options')) ?>:</h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($jns_swatches as $s) { ?>
          <a class="jns-swatch <?= (int)$s['products_id'] === $jns_pid ? 'active' : '' ?>" href="<?= jns_e(jns_product_url($s['products_id'])) ?>"
             title="<?= jns_e($s['products_name']) ?>" <?= (int)$s['products_id'] === $jns_pid ? 'aria-current="true"' : '' ?>>
            <?php if (!empty($s['products_image'])) { ?><img src="<?= jns_e(DIR_WS_IMAGES . $s['products_image']) ?>" alt="" loading="lazy"><?php }
                  else { ?><span class="jns-noimg" style="width:3.5rem;height:3.5rem;border-radius:.5rem">—</span><?php } ?>
            <span><?= jns_e(mb_strimwidth($s['products_name'], 0, 28, '…')) ?></span>
          </a>
          <?php } ?>
        </div>
      </div>
      <?php } ?>

      <?= zen_draw_form('cart_quantity', zen_href_link(zen_get_info_page($jns_pid), zen_get_all_get_params(['action']) . 'action=add_product', $request_type), 'post', 'enctype="multipart/form-data" id="addToCartForm"') ?>
        <?php
        // Attributes (core module) if this product has them
        if (zen_has_product_attributes_values($jns_pid)) {
            require $template->get_template_dir('tpl_modules_attributes.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_attributes.php';
        }
        ?>
        <?php if ($jns_calc_mode >= 3 && $jns_calc_mode <= 5) { ?>
        <section class="card rounded-4 bg-light border mb-3" aria-labelledby="jnsCalcHeading"
                 data-jns-calculator data-calc-mode="<?= $jns_calc_mode ?>"
                 data-calc-price="<?= jns_e(number_format($jns_hide_price ? 0 : $jns_calc_price, 4, '.', '')) ?>"
                 data-calc-min="<?= jns_e(number_format($jns_min, 2, '.', '')) ?>"
                 data-calc-cfp="<?= $jns_hide_price ? '1' : '0' ?>"
                 data-calc-override="<?= jns_e(json_encode($jns_calc_override)) ?>">
          <div class="card-body">
            <h2 id="jnsCalcHeading" class="h6 fw-bold mb-3"><?= $jns_calc_mode === 3 ? 'How Much Thinset Do I Need?' : ($jns_calc_mode === 4 ? 'How Much Grout Do I Need?' : 'How Much Do I Need?') ?></h2>
            <div class="row g-2">
              <div class="col-12 col-sm-6">
                <label for="jnsCalcArea" class="form-label"><?= $jns_calc_mode === 4 ? 'Area to Grout (Sq Ft)' : 'Area to Cover (Sq Ft)' ?></label>
                <input id="jnsCalcArea" class="form-control" type="number" inputmode="decimal" min="0" step="any" placeholder="e.g. 500" data-jns-calc-area>
              </div>
              <?php if ($jns_calc_mode === 3) { ?>
              <div class="col-12 col-sm-6">
                <label for="jnsCalcTrowel" class="form-label">Trowel Notch Size</label>
                <select id="jnsCalcTrowel" class="form-select" data-jns-calc-trowel></select>
              </div>
              <?php } elseif ($jns_calc_mode === 4) { ?>
              <div class="col-6 col-sm-3"><label for="jnsCalcTileL" class="form-label">Tile Length (in)</label><input id="jnsCalcTileL" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="12" data-jns-calc-tile-l></div>
              <div class="col-6 col-sm-3"><label for="jnsCalcTileW" class="form-label">Tile Width (in)</label><input id="jnsCalcTileW" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="12" data-jns-calc-tile-w></div>
              <div class="col-6 col-sm-3"><label for="jnsCalcTileT" class="form-label">Tile Thick (in)</label><input id="jnsCalcTileT" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="0.375" data-jns-calc-tile-t></div>
              <div class="col-6 col-sm-3"><label for="jnsCalcJoint" class="form-label">Joint Width (in)</label><input id="jnsCalcJoint" class="form-control" type="number" inputmode="decimal" min="0" step="any" value="0.125" data-jns-calc-joint></div>
              <?php } else { ?>
              <div class="col-12 col-sm-6">
                <label for="jnsCalcThick" class="form-label">Pour Thickness (inches)</label>
                <input id="jnsCalcThick" class="form-control" type="number" inputmode="decimal" min="0" step="0.125" placeholder="e.g. 0.25" data-jns-calc-thick>
                <div class="form-text" data-jns-calc-thick-range></div>
              </div>
              <?php } ?>
              <div class="col-12 col-sm-6">
                <label for="jnsCalcOverage" class="form-label">Overage %</label>
                <select id="jnsCalcOverage" class="form-select" data-jns-calc-overage>
                  <?php foreach ([0, 5, 10, 15, 20, 25] as $jns_over) { ?><option value="<?= $jns_over ?>"<?= $jns_calc_overage === $jns_over ? ' selected' : '' ?>><?= $jns_over ?>%</option><?php } ?>
                  <?php if (!in_array($jns_calc_overage, [0, 5, 10, 15, 20, 25], true)) { ?><option value="<?= $jns_calc_overage ?>" selected><?= $jns_calc_overage ?>%</option><?php } ?>
                </select>
              </div>
            </div>
            <div class="bg-white border rounded-3 p-3 mt-3" aria-live="polite">
              <div class="fs-6"><?= $jns_calc_mode === 4 ? 'Units Needed:' : 'Bags Needed:' ?> <strong class="text-primary" data-jns-calc-units>0</strong><?php if ($jns_calc_mode === 4) { ?> <span data-jns-calc-unit-label>bags</span><?php } ?></div>
              <div class="small text-muted" data-jns-calc-detail></div>
              <div class="alert alert-warning py-2 px-3 mt-3 mb-0 d-none" data-jns-calc-note></div>
              <div class="small text-muted mt-2">Estimate only — actual coverage varies with substrate flatness, tile back pattern, trowel angle, and installer technique. When in doubt, round up.</div>
            </div>
          </div>
        </section>
        <?php } elseif ($jns_calc_mode > 0) { ?>
        <section class="card rounded-4 bg-light border mb-3" aria-labelledby="jnsCalcHeading"
                 data-jns-calculator data-calc-mode="<?= $jns_calc_mode ?>"
                 data-calc-coverage="<?= jns_e(number_format($jns_calc_coverage, 2, '.', '')) ?>"
                 data-calc-price="<?= jns_e(number_format($jns_hide_price ? 0 : $jns_calc_price, 4, '.', '')) ?>"
                 data-calc-min="<?= jns_e(number_format($jns_min, 2, '.', '')) ?>"
                 data-calc-cfp="<?= $jns_hide_price ? '1' : '0' ?>">
          <div class="card-body">
            <h2 id="jnsCalcHeading" class="h6 fw-bold mb-3"><?= jns_e(jns_label('JNS_TPL_LABEL_CALCULATOR', 'Quantity Calculator')) ?></h2>
            <div class="row g-2">
              <div class="col-7">
                <label for="jnsCalcArea" class="form-label">Area to Cover (Sq Ft)</label>
                <input id="jnsCalcArea" class="form-control" type="number" inputmode="decimal"
                       min="0" step="any" placeholder="e.g. 500" data-jns-calc-area>
              </div>
              <div class="col-5">
                <label for="jnsCalcWaste" class="form-label">Waste %</label>
                <input id="jnsCalcWaste" class="form-control" type="number" inputmode="decimal"
                       min="0" max="50" step="1" value="<?= $jns_calc_waste ?>" data-jns-calc-waste>
              </div>
            </div>
            <div class="bg-white border rounded-3 p-3 mt-3" aria-live="polite">
              <?php if ($jns_calc_mode === 2) { ?>
              <div class="fw-semibold">Sold by the Box: <?= jns_e(rtrim(rtrim(number_format($jns_calc_coverage, 2), '0'), '.')) ?> sq ft per box</div>
              <div>Price per Sq Ft: <strong class="text-primary"><?= $jns_hide_price ? jns_e($jns_hidden_price_text) : jns_e($currencies->format($jns_calc_price)) ?></strong></div>
              <div>Boxes Needed: <strong class="text-primary" data-jns-calc-boxes>0</strong></div>
              <div>Total Coverage: <strong data-jns-calc-coverage-total>0.00</strong> sq ft</div>
              <div class="small text-muted">Estimated Underlayment: <strong data-jns-calc-underlayment>0</strong> rolls (100 sq ft rolls)</div>
              <?php } else { ?>
              <div>Price per Sq Yd: <strong class="text-primary"><?= $jns_hide_price ? jns_e($jns_hidden_price_text) : jns_e($currencies->format($jns_calc_price * 9)) ?></strong></div>
              <div>Total to Order: <strong class="text-success" data-jns-calc-coverage-total>0.00</strong> sq ft</div>
              <div class="small text-muted">Equivalent to <strong data-jns-calc-yards>0</strong> sq yards</div>
              <?php if ($jns_calc_mode === 1) { ?>
              <div class="small text-muted">Estimated Pad Needed: <strong data-jns-calc-pad>0</strong> rolls (30 yd rolls)</div>
              <?php } } ?>
            </div>
          </div>
        </section>
        <?php } ?>
        <div class="d-flex align-items-end gap-2 flex-wrap" id="cartAdd">
          <div>
            <label for="jnsQty" class="form-label">Quantity<?= in_array($jns_calc_mode, [1, 2, 6], true) ? ' (sq ft)' : '' ?></label>
            <input id="jnsQty" class="form-control" type="number" name="cart_quantity" value="<?= jns_e($products_get_buy_now_qty ?? $jns_min) ?>" min="<?= jns_e(rtrim(rtrim(number_format($jns_min, 2, '.', ''), '0'), '.')) ?>" step="<?= jns_e($jns_qty_step) ?>" style="width:7rem">
          </div>
          <input type="hidden" name="products_id" value="<?= $jns_pid ?>">
          <button type="submit" class="btn btn-primary btn-lg">Add to Cart</button>
          <?= jns_phone_link_html('Call ' . jns_store_phone()) ?>
        </div>
        <?php
        $jns_help_message = jns_define_page_html(
            defined('FILENAME_DEFINE_JNS_PRODUCT_HELP') ? FILENAME_DEFINE_JNS_PRODUCT_HELP : 'define_jns_product_help.php',
            'Questions about this product? Call us — we\'re happy to help.'
        );
        if ($jns_help_message !== '') {
        ?>
        <div class="small text-muted mt-2"><?= $jns_help_message ?></div>
        <?php } ?>
      </form>
      <?php if ($jns_tabs_style === 'accordion') echo $jns_render_tabs(); ?>
    </div>
  </div>

  <?php if ($jns_tabs_style !== 'accordion') echo $jns_render_tabs(); ?>

  <?php if ($jns_accessories) { ?>
  <section class="mt-5" aria-labelledby="jnsAccessoriesHeading">
    <h2 id="jnsAccessoriesHeading" class="h4 fw-bold mb-3">Available Accessories</h2>
    <?= jns_product_grid($jns_accessories) ?>
  </section>
  <?php } ?>
  <?php if ($jns_also_purchased) { ?>
  <section class="mt-5" aria-labelledby="jnsAlsoPurchasedHeading">
    <h2 id="jnsAlsoPurchasedHeading" class="h4 fw-bold mb-3"><?= jns_e($jns_also_heading) ?></h2>
    <?= jns_product_grid($jns_also_purchased) ?>
  </section>
  <?php } ?>
  <?= jns_roomvo_html($jns_p) ?>
  <?= ($jns_prev_next_position === 'bottom' || $jns_prev_next_position === 'both') ? $jns_render_prev_next('bottom') : '' ?>
</div>
