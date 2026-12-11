<?php
/** Customer catalog PDF downloads: manifest, cache, and PDF generation. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

function jns_catalog_setting($key, $default = '') {
    return defined($key) ? (string)constant($key) : (string)$default;
}
function jns_catalog_enabled() {
    $v = jns_catalog_setting('JNS_TPL_CATALOG_DOWNLOADS_ENABLED', '1');
    return $v === '1' || $v === 1 || $v === true;
}
/** Homepage section is separate and OFF by default: the catalog page is
 * linked only from the top Resources dropdown unless this is turned on. */
function jns_catalog_homepage_enabled() {
    $v = jns_catalog_setting('JNS_TPL_CATALOG_HOMEPAGE_ENABLED', '0');
    return $v === '1' || $v === 1 || $v === true;
}
function jns_catalog_page_url() {
    return zen_href_link(defined('FILENAME_CATALOG_DOWNLOADS') ? FILENAME_CATALOG_DOWNLOADS : 'catalog_downloads');
}
function jns_catalog_default_category_ids() {
    return [9, 5748, 1212, 1255, 3422, 3658, 3647, 220];
}
function jns_catalog_category_ids() {
    $raw = jns_catalog_setting('JNS_TPL_CATALOG_CATEGORIES', implode(',', jns_catalog_default_category_ids()));
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
    return $ids ?: jns_catalog_default_category_ids();
}
function jns_catalog_chunk_size() {
    $n = (int)jns_catalog_setting('JNS_TPL_CATALOG_CHUNK_SIZE', '250');
    return in_array($n, [100, 250, 500], true) ? $n : 250;
}
function jns_catalog_options() {
    return [
        'pictures' => jns_catalog_setting('JNS_TPL_CATALOG_SHOW_PICTURES', '1') === '1',
        'prices' => jns_catalog_setting('JNS_TPL_CATALOG_SHOW_PRICES', '1') === '1',
        'model' => jns_catalog_setting('JNS_TPL_CATALOG_SHOW_MODEL', '1') === '1',
    ];
}
function jns_catalog_dir() {
    return DIR_FS_CATALOG . 'catalog-downloads/';
}
function jns_catalog_settings_hash() {
    return substr(md5(json_encode([
        jns_catalog_category_ids(), jns_catalog_chunk_size(), jns_catalog_options(),
        jns_catalog_setting('JNS_TPL_CATALOG_GENERATED', ''),
    ])), 0, 10);
}
function jns_catalog_slug($text) {
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$text)), '-');
    return $slug !== '' ? $slug : 'catalog';
}
function jns_catalog_descendants($cid, $children) {
    $ids = []; $stack = [(int)$cid];
    while ($stack) {
        $id = array_pop($stack);
        if (isset($ids[$id])) continue;
        $ids[$id] = true;
        foreach ($children[$id] ?? [] as $child) $stack[] = (int)$child;
    }
    return array_keys($ids);
}
function jns_catalog_build_manifest() {
    global $db;
    $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
    $children = []; $names = []; $images = []; $status = [];
    $r = $db->Execute("SELECT c.categories_id, c.parent_id, c.categories_image, c.categories_status, cd.categories_name
        FROM " . TABLE_CATEGORIES . " c
        LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd
          ON cd.categories_id = c.categories_id AND cd.language_id = " . $language_id);
    while (!$r->EOF) {
        $id = (int)$r->fields['categories_id'];
        $children[(int)$r->fields['parent_id']][] = $id;
        $names[$id] = trim((string)($r->fields['categories_name'] ?? ''));
        $images[$id] = trim((string)($r->fields['categories_image'] ?? ''));
        $status[$id] = (int)$r->fields['categories_status'];
        $r->MoveNext();
    }
    $chunk = jns_catalog_chunk_size();
    $categories = [];
    foreach (jns_catalog_category_ids() as $cid) {
        if (!isset($names[$cid]) || ($status[$cid] ?? 0) !== 1) continue;
        $ids = jns_catalog_descendants($cid, $children);
        $count = 0;
        if ($ids) {
            $r = $db->Execute("SELECT COUNT(DISTINCT p.products_id) AS n
                FROM " . TABLE_PRODUCTS . " p
                JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c
                  ON p2c.products_id = p.products_id AND p2c.categories_id IN (" . implode(',', array_map('intval', $ids)) . ")
                WHERE p.products_status = 1");
            $count = (int)$r->fields['n'];
        }
        $label = $cid === 220 ? 'Parts' : ($names[$cid] !== '' ? $names[$cid] : 'Category #' . $cid);
        $categories[] = [
            'id' => $cid, 'name' => $label, 'slug' => jns_catalog_slug($label),
            'image' => $images[$cid] ?? '', 'count' => $count,
            'parts' => max(1, (int)ceil($count / $chunk)), 'chunk_size' => $chunk,
        ];
    }
    $generated = jns_catalog_setting('JNS_TPL_CATALOG_GENERATED', '');
    if ($generated === '') $generated = date('Y-m-d');
    $manifest = [
        'generated' => $generated, 'hash' => jns_catalog_settings_hash(),
        'chunk_size' => $chunk, 'categories' => $categories,
    ];
    $dir = jns_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . 'manifest.json', json_encode($manifest, JSON_PRETTY_PRINT), LOCK_EX);
        @chmod($dir . 'manifest.json', 0644);
    }
    return $manifest;
}
function jns_catalog_manifest($force = false) {
    $file = jns_catalog_dir() . 'manifest.json';
    if (!$force && is_file($file)) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data) && ($data['hash'] ?? '') === jns_catalog_settings_hash()
            && !empty($data['categories'])) return $data;
    }
    return jns_catalog_build_manifest();
}
function jns_catalog_clear_cache() {
    $dir = jns_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $removed = 0;
    foreach (glob($dir . '*.pdf') ?: [] as $file) {
        if (@unlink($file)) $removed++;
    }
    @unlink($dir . 'manifest.json');
    return $removed;
}
function jns_catalog_pdf_filename($category, $part) {
    return 'jns-catalog-' . $category['slug'] . '-part-' . (int)$part
        . '-of-' . (int)$category['parts'] . '-' . jns_catalog_settings_hash() . '.pdf';
}
function jns_catalog_download_url($cid, $part) {
    return '/jns-catalog-download.php?category=' . (int)$cid . '&part=' . (int)$part;
}
function jns_catalog_price_label($product) {
    if ((int)($product['map_enabled'] ?? 0) === 1) {
        $map_price = (float)($product['map_price'] ?? 0);
        return $map_price > 0
            ? '$' . round($map_price, 2) . ' For an even lower price, add to cart.'
            : "Priced so low, we're not able to advertise it. Add to cart for price.";
    }
    if ((int)$product['product_is_call'] === 1) return jns_call_for_price_text();
    if ((int)$product['product_is_free'] === 1) return 'Free';
    $price = (float)$product['products_price'];
    $special = $product['specials_new_products_price'];
    if ($special !== null && (float)$special > 0 && (float)$special < $price) {
        return '$' . number_format((float)$special, 2) . ' (was $' . number_format($price, 2) . ')';
    }
    if ($price <= 0) return jns_call_for_price_text();
    $label = '$' . number_format($price, 2);
    if ((int)$product['products_priced_by_attribute'] === 1) $label .= ' + options';
    return $label;
}
function jns_catalog_thumb($product) {
    $image = trim((string)($product['products_image'] ?? ''));
    if ($image === '' || str_contains($image, '..') || !function_exists('imagecreatefromstring')) return '';
    $path = DIR_FS_CATALOG . 'images/' . $image;
    if (!is_file($path)) return '';
    $data = @file_get_contents($path);
    $src = $data === false ? false : @imagecreatefromstring($data);
    if ($src === false) return '';
    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1, 180 / max($w, $h));
    $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $tmp = tempnam(sys_get_temp_dir(), 'jns-cat-');
    $ok = $tmp !== false && imagejpeg($dst, $tmp, 65);
    imagedestroy($src); imagedestroy($dst);
    return $ok ? $tmp : '';
}
/** Generate (or return cached) PDF path for a selected category part. */
function jns_catalog_generate_pdf($cid, $part) {
    global $db;
    $manifest = jns_catalog_manifest();
    $category = null;
    foreach ($manifest['categories'] as $row) {
        if ((int)$row['id'] === (int)$cid) { $category = $row; break; }
    }
    if (!$category) return null;
    $part = max(1, min((int)$part, (int)$category['parts']));
    $dir = jns_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $filename = jns_catalog_pdf_filename($category, $part);
    $path = $dir . $filename;
    if (is_file($path) && filesize($path) > 1000) return [$path, $filename, $category, $part];

    $lock = @fopen($dir . '.generate.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    try {
        if (is_file($path) && filesize($path) > 1000) return [$path, $filename, $category, $part];
        $children = [];
        $r = $db->Execute("SELECT categories_id, parent_id FROM " . TABLE_CATEGORIES);
        while (!$r->EOF) {
            $children[(int)$r->fields['parent_id']][] = (int)$r->fields['categories_id'];
            $r->MoveNext();
        }
        $ids = jns_catalog_descendants((int)$cid, $children);
        $chunk = (int)$category['chunk_size'];
        $offset = ($part - 1) * $chunk;
        $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
        $mapCols = function_exists('jns_map_cols') ? jns_map_cols() : '0 AS map_enabled, NULL AS map_price,';
        $r = $db->Execute("SELECT p.products_id, p.products_model, p.products_image, p.products_price,
                p.product_is_call, p.product_is_free, p.products_priced_by_attribute, " . $mapCols . "
                pd.products_name, m.manufacturers_name, s.specials_new_products_price
            FROM " . TABLE_PRODUCTS . " p
            JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
              ON pd.products_id = p.products_id AND pd.language_id = " . $language_id . "
            JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c
              ON p2c.products_id = p.products_id AND p2c.categories_id IN (" . implode(',', array_map('intval', $ids)) . ")
            LEFT JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id
            LEFT JOIN " . TABLE_SPECIALS . " s ON s.products_id = p.products_id AND s.status = 1
              AND (s.specials_date_added IS NULL OR s.specials_date_added <= NOW())
              AND (s.expires_date IS NULL OR s.expires_date = '0001-01-01' OR s.expires_date > NOW())
            WHERE p.products_status = 1
            GROUP BY p.products_id
            ORDER BY pd.products_name, p.products_model
            LIMIT " . $chunk . " OFFSET " . $offset);
        $products = [];
        while (!$r->EOF) { $products[] = $r->fields; $r->MoveNext(); }

        require_once DIR_FS_CATALOG . (defined('DIR_WS_ADMIN') ? DIR_WS_ADMIN : 'admin/') . 'includes/classes/fpdf/fpdf.php';
        $pdfText = static function ($text) {
            $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', (string)$text);
            return $converted === false ? preg_replace('/[^\x20-\x7E]/', '', (string)$text) : $converted;
        };
        $rangeStart = $category['count'] === 0 ? 0 : $offset + 1;
        $rangeEnd = min((int)$category['count'], $offset + $chunk);
        $generated = date('F j, Y', strtotime($manifest['generated'] ?: date('Y-m-d')));
        $pdf = new class extends FPDF {
            public string $headerTitle = '';
            public string $headerSub = '';
            public function Header(): void {
                $this->SetFont('helvetica', 'B', 14);
                $this->Cell(0, 7, $this->headerTitle, 0, 1, 'L');
                $this->SetFont('helvetica', '', 9);
                $this->SetTextColor(90, 90, 90);
                $this->Cell(0, 5, $this->headerSub, 0, 1, 'L');
                $this->SetTextColor(0, 0, 0);
                $this->Ln(2);
            }
            public function Footer(): void {
                $this->SetY(-12);
                $this->SetFont('helvetica', '', 8);
                $this->SetTextColor(90, 90, 90);
                $this->Cell(0, 5, jns_store_name() . ' - ' . trim(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')) . ' - ' . jns_store_phone() . '    Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
            }
        };
        $pdf->headerTitle = $pdfText(jns_store_name() . ' — ' . $category['name'] . ' Catalog');
        $pdf->headerSub = $pdfText('Part ' . $part . ' of ' . $category['parts']
            . ' (products ' . number_format($rangeStart) . '–' . number_format($rangeEnd)
            . ' of ' . number_format((int)$category['count']) . ') · Prices as of ' . $generated
            . ' · Call ' . jns_store_phone() . ' to confirm price and availability');
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $options = jns_catalog_options();
        if (!$products) {
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 8, 'No products in this catalog section.', 0, 1);
        }
        foreach ($products as $product) {
            if ($pdf->GetY() + 27 > 283) $pdf->AddPage();
            $y = $pdf->GetY();
            $textX = 12;
            if ($options['pictures']) {
                $tmp = jns_catalog_thumb($product);
                if ($tmp !== '') {
                    $pdf->Image($tmp, 12, $y, 24, 24, 'JPG');
                    @unlink($tmp);
                } else {
                    $pdf->Rect(12, $y, 24, 24);
                    $pdf->SetXY(12, $y + 9);
                    $pdf->SetFont('helvetica', 'I', 7);
                    $pdf->SetTextColor(120, 120, 120);
                    $pdf->Cell(24, 4, 'Picture', 0, 0, 'C');
                    $pdf->SetXY(12, $y + 13);
                    $pdf->Cell(24, 4, 'Coming Soon', 0, 0, 'C');
                    $pdf->SetTextColor(0, 0, 0);
                }
                $textX = 40;
            }
            $pdf->SetXY($textX, $y);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->MultiCell(156, 4.5, $pdfText($product['products_name']), 0, 'L');
            $lines = [];
            if ($options['model'] && trim((string)$product['products_model']) !== '') {
                $lines[] = 'Model: ' . $product['products_model'];
            }
            if (!empty($product['manufacturers_name'])) $lines[] = $product['manufacturers_name'];
            if ($options['prices']) $lines[] = jns_catalog_price_label($product);
            $pdf->SetX($textX);
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(156, 4.2, $pdfText(implode(' · ', $lines)), 0, 'L');
            $pdf->SetY(max($pdf->GetY(), $y + 26));
            $pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
            $pdf->Ln(2);
        }
        $tmpPath = $path . '.tmp-' . getmypid();
        $pdf->Output('F', $tmpPath);
        @chmod($tmpPath, 0644);
        rename($tmpPath, $path);
        return [$path, $filename, $category, $part];
    } finally {
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    }
}
