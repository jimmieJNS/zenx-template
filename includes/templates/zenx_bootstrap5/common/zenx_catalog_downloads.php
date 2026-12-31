<?php
/** Customer catalog PDF downloads: manifest, cache, and PDF generation. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once __DIR__ . '/zenx_helpers.php';

function zenx_catalog_setting($key, $default = '') {
    if (defined($key)) return (string)constant($key);
    // Legacy dual-read for pre-rename companion-plugin settings.
    if (strpos($key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr($key, 5);
        if (defined($legacy)) return (string)constant($legacy);
    }
    return (string)$default;
}
function zenx_catalog_setting_defined($key) {
    if (defined($key)) return true;
    return strpos($key, 'ZENX_') === 0 && defined('JNS_' . substr($key, 5));
}
function zenx_catalog_enabled() {
    $v = zenx_catalog_setting('ZENX_TPL_CATALOG_DOWNLOADS_ENABLED', '0');
    return $v === '1' || $v === 1 || $v === true;
}

/** The catalog page module exists (catalog tree or an installed plugin). */
function zenx_catalog_page_exists() {
    if (!defined('DIR_FS_CATALOG')) return false;
    if (is_file(DIR_FS_CATALOG . 'includes/modules/pages/catalog_downloads/header_php.php')) return true;
    $glob = glob(DIR_FS_CATALOG . 'zc_plugins/*/v*/catalog/includes/modules/pages/catalog_downloads/header_php.php');
    return !empty($glob);
}
/** The PDF download endpoint exists at the catalog root. */
function zenx_catalog_endpoint_file() {
    if (defined('DIR_FS_CATALOG') && !is_file(DIR_FS_CATALOG . 'zenx-catalog-download.php')
        && is_file(DIR_FS_CATALOG . 'jns-catalog-download.php')) {
        return 'jns-catalog-download.php'; // pre-rename companion endpoint
    }
    return 'zenx-catalog-download.php';
}
function zenx_catalog_endpoint_exists() {
    return defined('DIR_FS_CATALOG')
        && is_file(DIR_FS_CATALOG . zenx_catalog_endpoint_file());
}
/**
 * Catalog downloads render only when explicitly enabled in settings AND
 * both the catalog page and the download endpoint are present, so a stock
 * store never links to a missing page or PDF endpoint.
 */
function zenx_catalog_available() {
    return zenx_catalog_setting_defined('ZENX_TPL_CATALOG_DOWNLOADS_ENABLED') && zenx_catalog_enabled()
        && zenx_catalog_page_exists() && zenx_catalog_endpoint_exists();
}
/** Homepage section is separate and OFF by default: the catalog page is
 * linked only from the top Resources dropdown unless this is turned on. */
function zenx_catalog_homepage_enabled() {
    $v = zenx_catalog_setting('ZENX_TPL_CATALOG_HOMEPAGE_ENABLED', '0');
    return $v === '1' || $v === 1 || $v === true;
}
function zenx_catalog_page_url() {
    return zen_href_link(defined('FILENAME_CATALOG_DOWNLOADS') ? FILENAME_CATALOG_DOWNLOADS : 'catalog_downloads');
}
function zenx_catalog_default_category_ids() {
    // No store-specific defaults: with no categories configured, the
    // manifest falls back to the store's own top-level categories.
    return [];
}
function zenx_catalog_category_ids() {
    $raw = zenx_catalog_setting('ZENX_TPL_CATALOG_CATEGORIES', implode(',', zenx_catalog_default_category_ids()));
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
    return $ids;
}
function zenx_catalog_chunk_size() {
    $n = (int)zenx_catalog_setting('ZENX_TPL_CATALOG_CHUNK_SIZE', '250');
    return in_array($n, [100, 250, 500], true) ? $n : 250;
}
function zenx_catalog_options() {
    return [
        'pictures' => zenx_catalog_setting('ZENX_TPL_CATALOG_SHOW_PICTURES', '1') === '1',
        'prices' => zenx_catalog_setting('ZENX_TPL_CATALOG_SHOW_PRICES', '1') === '1',
        'model' => zenx_catalog_setting('ZENX_TPL_CATALOG_SHOW_MODEL', '1') === '1',
    ];
}
function zenx_catalog_dir() {
    return DIR_FS_CATALOG . 'catalog-downloads/';
}
function zenx_catalog_settings_hash() {
    return substr(md5(json_encode([
        zenx_catalog_category_ids(), zenx_catalog_chunk_size(), zenx_catalog_options(),
        zenx_catalog_setting('ZENX_TPL_CATALOG_GENERATED', ''),
    ])), 0, 10);
}
function zenx_catalog_slug($text) {
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$text)), '-');
    return $slug !== '' ? $slug : 'catalog';
}
function zenx_catalog_descendants($cid, $children) {
    $ids = []; $stack = [(int)$cid];
    while ($stack) {
        $id = array_pop($stack);
        if (isset($ids[$id])) continue;
        $ids[$id] = true;
        foreach ($children[$id] ?? [] as $child) $stack[] = (int)$child;
    }
    return array_keys($ids);
}
function zenx_catalog_build_manifest() {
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
    $chunk = zenx_catalog_chunk_size();
    $categories = [];
    $configured_ids = zenx_catalog_category_ids();
    if (!$configured_ids) {
        foreach ($children[0] ?? [] as $top_id) {
            if (($status[$top_id] ?? 0) === 1) $configured_ids[] = (int)$top_id;
        }
    }
    foreach ($configured_ids as $cid) {
        if (!isset($names[$cid]) || ($status[$cid] ?? 0) !== 1) continue;
        $ids = zenx_catalog_descendants($cid, $children);
        $count = 0;
        if ($ids) {
            $r = $db->Execute("SELECT COUNT(DISTINCT p.products_id) AS n
                FROM " . TABLE_PRODUCTS . " p
                JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c
                  ON p2c.products_id = p.products_id AND p2c.categories_id IN (" . implode(',', array_map('intval', $ids)) . ")
                WHERE p.products_status = 1");
            $count = (int)$r->fields['n'];
        }
        $label = $names[$cid] !== '' ? $names[$cid] : 'Category #' . $cid;
        $categories[] = [
            'id' => $cid, 'name' => $label, 'slug' => zenx_catalog_slug($label),
            'image' => $images[$cid] ?? '', 'count' => $count,
            'parts' => max(1, (int)ceil($count / $chunk)), 'chunk_size' => $chunk,
        ];
    }
    $generated = zenx_catalog_setting('ZENX_TPL_CATALOG_GENERATED', '');
    if ($generated === '') $generated = date('Y-m-d');
    $manifest = [
        'generated' => $generated, 'hash' => zenx_catalog_settings_hash(),
        'chunk_size' => $chunk, 'categories' => $categories,
    ];
    $dir = zenx_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . 'manifest.json', json_encode($manifest, JSON_PRETTY_PRINT), LOCK_EX);
        @chmod($dir . 'manifest.json', 0644);
    }
    return $manifest;
}
function zenx_catalog_manifest($force = false) {
    $file = zenx_catalog_dir() . 'manifest.json';
    if (!$force && is_file($file)) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data) && ($data['hash'] ?? '') === zenx_catalog_settings_hash()
            && !empty($data['categories'])) return $data;
    }
    return zenx_catalog_build_manifest();
}
function zenx_catalog_clear_cache() {
    $dir = zenx_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $removed = 0;
    foreach (glob($dir . '*.pdf') ?: [] as $file) {
        if (@unlink($file)) $removed++;
    }
    @unlink($dir . 'manifest.json');
    return $removed;
}
function zenx_catalog_pdf_filename($category, $part) {
    return 'zenx-catalog-' . $category['slug'] . '-part-' . (int)$part
        . '-of-' . (int)$category['parts'] . '-' . zenx_catalog_settings_hash() . '.pdf';
}
function zenx_catalog_download_url($cid, $part) {
    return '/' . zenx_catalog_endpoint_file() . '?category=' . (int)$cid . '&part=' . (int)$part;
}
function zenx_catalog_price_label($product) {
    if ((int)($product['map_enabled'] ?? 0) === 1) {
        $map_price = (float)($product['map_price'] ?? 0);
        return $map_price > 0
            ? zenx_money_store_currency($map_price) . ' For an even lower price, add to cart.'
            : "Priced so low, we're not able to advertise it. Add to cart for price.";
    }
    if ((int)$product['product_is_call'] === 1) return zenx_call_for_price_text();
    if ((int)$product['product_is_free'] === 1) return 'Free';
    $price = (float)$product['products_price'];
    if ($price <= 0 && function_exists('zenx_has_priced_attributes')
        && zenx_has_priced_attributes((int)($product['products_id'] ?? 0))
        && function_exists('zen_get_products_base_price')) {
        // Priced by attributes: base price is 0, options carry the price.
        $base = (float)zen_get_products_base_price((int)$product['products_id']);
        if ($base > 0) return zenx_label('ZENX_TPL_LABEL_STARTING_AT','Starting at') . ' ' . zenx_money_store_currency($base);
    }
    $special = $product['specials_new_products_price'];
    if ($special !== null && (float)$special > 0 && (float)$special < $price) {
        return zenx_money_store_currency($special) . ' (was ' . zenx_money_store_currency($price) . ')';
    }
    if ($price <= 0) return zenx_call_for_price_text();
    $label = zenx_money_store_currency($price);
    if ((int)$product['products_priced_by_attribute'] === 1) $label .= ' + options';
    return $label;
}
function zenx_catalog_thumb($product) {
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
    $tmp = tempnam(sys_get_temp_dir(), 'zenx-cat-');
    $ok = $tmp !== false && imagejpeg($dst, $tmp, 65);
    imagedestroy($src); imagedestroy($dst);
    return $ok ? $tmp : '';
}
/** Generate (or return cached) PDF path for a selected category part. */
function zenx_catalog_generate_pdf($cid, $part) {
    global $db;
    $manifest = zenx_catalog_manifest();
    $category = null;
    foreach ($manifest['categories'] as $row) {
        if ((int)$row['id'] === (int)$cid) { $category = $row; break; }
    }
    if (!$category) return null;
    $part = max(1, min((int)$part, (int)$category['parts']));
    $dir = zenx_catalog_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $filename = zenx_catalog_pdf_filename($category, $part);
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
        $ids = zenx_catalog_descendants((int)$cid, $children);
        $chunk = (int)$category['chunk_size'];
        $offset = ($part - 1) * $chunk;
        $language_id = max(1, (int)($_SESSION['languages_id'] ?? 1));
        $mapCols = function_exists('zenx_map_cols') ? zenx_map_cols() : '0 AS map_enabled, NULL AS map_price,';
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
                $this->Cell(0, 5, zenx_store_name() . ' - ' . trim(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', '')) . ' - ' . zenx_store_phone() . '    Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
            }
        };
        $pdf->headerTitle = $pdfText(zenx_store_name() . ' — ' . $category['name'] . ' Catalog');
        $pdf->headerSub = $pdfText('Part ' . $part . ' of ' . $category['parts']
            . ' (products ' . number_format($rangeStart) . '–' . number_format($rangeEnd)
            . ' of ' . number_format((int)$category['count']) . ') · Prices as of ' . $generated
            . (zenx_call_us_phone() !== '' ? ' · Call ' . zenx_call_us_phone() . ' to confirm price and availability' : ''));
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $options = zenx_catalog_options();
        if (!$products) {
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 8, 'No products in this catalog section.', 0, 1);
        }
        foreach ($products as $product) {
            if ($pdf->GetY() + 27 > 283) $pdf->AddPage();
            $y = $pdf->GetY();
            $textX = 12;
            if ($options['pictures']) {
                $tmp = zenx_catalog_thumb($product);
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
            if ($options['prices']) $lines[] = zenx_catalog_price_label($product);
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
