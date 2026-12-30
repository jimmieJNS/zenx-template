<?php
/**
 * zenX CSS loader — core loader with filemtime cache-busting.
 *
 * Without a version query, browsers keep serving a stale style_zenx.css /
 * jscript_zenx.js after a template deploy. Appending
 * ?v=<mtime> makes every deploy a fresh URL automatically.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zenx_asset_url = static function (string $path): string {
    $fs = $path;
    if ($fs === '' || $fs[0] !== '/') {
        $fs = (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . $path;
    }
    $mtime = @filemtime($fs);
    return $path . ($mtime ? '?v=' . $mtime : '');
};

/** Load all template-specific stylesheets, named like "style*.css", alphabetically. */
$directory_array = $template->get_template_part($template->get_template_dir('^style.*\.css', DIR_WS_TEMPLATE, $current_page_base, 'css'), '/^style/', '.css');
foreach ($directory_array as $value) {
    echo '<link rel="stylesheet" href="' . $zenx_asset_url($template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'css') . '/' . $value) . '">' . "\n";
}

/** Per-page/per-language/per-product/per-manufacturer/per-category sheets. */
$manufacturers_id = isset($_GET['manufacturers_id']) && is_scalar($_GET['manufacturers_id']) ? (int)$_GET['manufacturers_id'] : '';
$tmp_products_id = isset($_GET['products_id']) && is_scalar($_GET['products_id']) ? (int)$_GET['products_id'] : 0;
$tmp_pagename = ($this_is_home_page) ? 'index_home' : $current_page_base;
if ($current_page_base === 'page' && isset($ezpage_id)) {
    $tmp_pagename = $current_page_base . (int)$ezpage_id;
}
$sheets_array = [
    '/' . $_SESSION['language'] . '_stylesheet',
    '/' . $tmp_pagename,
    '/' . $_SESSION['language'] . '_' . $tmp_pagename,
    '/c_' . $cPath,
    '/' . $_SESSION['language'] . '_c_' . $cPath,
    '/m_' . $manufacturers_id,
    '/' . $_SESSION['language'] . '_m_' . (int)$manufacturers_id,
    '/p_' . $tmp_products_id,
    '/' . $_SESSION['language'] . '_p_' . $tmp_products_id,
];
foreach ($sheets_array as $value) {
    $perpagefile = $template->get_template_dir('^' . $value . '.css', DIR_WS_TEMPLATE, $current_page_base, 'css') . $value . '.css';
    if (file_exists($perpagefile)) {
        echo '<link rel="stylesheet" href="' . $zenx_asset_url($perpagefile) . '">' . "\n";
    }
}

/** Custom category handling for a parent and all its children. */
$tmp_cats = explode('_', $cPath);
$value = '';
foreach ($tmp_cats as $val) {
    $value .= $val;
    $ppfile = 'c_' . $value . '_children.css';
    $perpagefile = $template->get_template_dir('^' . $ppfile, DIR_WS_TEMPLATE, $current_page_base, 'css') . '/' . $ppfile;
    if (file_exists($perpagefile)) {
        echo '<link rel="stylesheet" href="' . $zenx_asset_url($perpagefile) . '">' . "\n";
    }
    $ppfile = $_SESSION['language'] . '_c_' . $value . '_children.css';
    $perpagefile = $template->get_template_dir('^' . $ppfile, DIR_WS_TEMPLATE, $current_page_base, 'css') . '/' . $ppfile;
    if (file_exists($perpagefile)) {
        echo '<link rel="stylesheet" href="' . $zenx_asset_url($perpagefile) . '">' . "\n";
    }
    $value .= '_';
}

/** Printer-friendly stylesheets — named like "print*.css", alphabetically. */
$directory_array = $template->get_template_part($template->get_template_dir('^print.*\.css', DIR_WS_TEMPLATE, $current_page_base, 'css'), '/^print/', '.css');
foreach ($directory_array as $value) {
    echo '<link rel="stylesheet" media="print" href="' . $zenx_asset_url($template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'css') . '/' . $value) . '">' . "\n";
}

/** Dynamic template-specific stylesheets, named like "style*.php", alphabetically. */
$directory_array = $template->get_template_part($template->get_template_dir('^style.*\.php', DIR_WS_TEMPLATE, $current_page_base, 'css'), '/^style/', '.php');
foreach ($directory_array as $value) {
    require $template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'css') . '/' . $value;
}

$user_styles = $template->get_template_dir('^site_specific_styles.php', DIR_WS_TEMPLATE, $current_page_base, 'css') . '/site_specific_styles.php';
if (file_exists($user_styles)) {
    require $user_styles;
}
