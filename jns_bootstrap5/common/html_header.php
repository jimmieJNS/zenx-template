<?php
/**
 * zenX — html header (based on Zen Cart 2.2.2 template_default, local assets only). i,e, everything that comes before the \</head\> tag
 *
 * @copyright Copyright 2003-2025 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: DrByte 2025 Oct 11 Modified in v2.2.0 $
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zco_notifier->notify('NOTIFY_HTML_HEAD_START', $current_page_base, $template_dir);

// Prevent clickjacking risks by setting X-Frame-Options:SAMEORIGIN
header('X-Frame-Options:SAMEORIGIN');

/**
 * load the module for generating page meta-tags
 */
require(DIR_WS_MODULES . zen_get_module_directory('meta_tags.php'));
/**
 * output main page HEAD tag and related headers/meta-tags, etc
 */
?>
<!DOCTYPE html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php
// -----
// Provide a notification that the <head> tag has been rendered for the current page; some scripts need to be
// inserted just after that tag's rendered.
//
$zco_notifier->notify('NOTIFY_HTML_HEAD_TAG_START', $current_page_base);
?>
<meta charset="<?php echo CHARSET; ?>"/>
<title><?php echo META_TAG_TITLE; ?></title>
<meta name="keywords" content="<?php echo META_TAG_KEYWORDS; ?>"/>
<meta name="description" content="<?php echo META_TAG_DESCRIPTION; ?>"/>
<meta http-equiv="imagetoolbar" content="no"/>
<meta name="author" content="<?php echo STORE_NAME ?>"/>
<meta name="generator" content="shopping cart program by Zen Cart&reg;, https://www.zen-cart.com eCommerce"/>
<?php if (defined('ROBOTS_PAGES_TO_SKIP') && in_array($current_page_base,explode(",",constant('ROBOTS_PAGES_TO_SKIP'))) || $current_page_base=='down_for_maintenance' || $robotsNoIndex === true) { ?>
<meta name="robots" content="noindex, nofollow"/>
<?php } ?>

<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes"/>

<?php
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
echo jns_tpl_favicon_html();
?>

<base href="<?php echo (($request_type == 'SSL') ? HTTPS_SERVER . DIR_WS_HTTPS_CATALOG : HTTP_SERVER . DIR_WS_CATALOG ); ?>"/>
<?php if (isset($canonicalLink) && $canonicalLink != '') { ?>
<link rel="canonical" href="<?php echo $canonicalLink; ?>"/>
<?php } ?>
<?php
/**
 * generate hreflang for multilingual sites (ignored if only 1 language configured)
 */
require DIR_WS_MODULES . zen_get_module_directory('hreflang.php');

$zco_notifier->notify('NOTIFY_HTML_HEAD_CSS_BEGIN', $current_page_base);
/**
 * Load all template-specific stylesheets, via the common CSS loader.
 */
require $template->get_template_dir('html_header_css_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_css_loader.php';

// Template Settings: fonts + CSS variables (safe defaults if plugin absent).
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
$jns_fonts_allowed = ['Inter','Roboto','Open Sans','Lato','Montserrat','Oswald','Playfair Display','Source Sans 3','Work Sans'];
$jns_font_h = jns_tpl_setting('JNS_TPL_FONT_HEADING', 'system');
$jns_font_b = jns_tpl_setting('JNS_TPL_FONT_BODY', 'system');
$jns_font_families = [];
foreach ([$jns_font_h, $jns_font_b] as $f) {
    if (in_array($f, $jns_fonts_allowed, true)) $jns_font_families[$f] = 'family=' . str_replace(' ', '+', $f) . ':wght@400;600;700;800';
}
if ($jns_font_families) {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . implode('&', $jns_font_families) . '&display=swap">' . "\n";
}
$jns_color = function ($key, $default) {
    $v = jns_tpl_setting($key, $default);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $default;
};
$jns_font_css = function ($f) {
    return in_array($f, ['Inter','Roboto','Open Sans','Lato','Montserrat','Oswald','Playfair Display','Source Sans 3','Work Sans'], true)
        ? "'" . $f . "',system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif"
        : "'Segoe UI',system-ui,-apple-system,Roboto,'Helvetica Neue',Arial,sans-serif";
};
$jns_base_px = max(12, min(22, (int)jns_tpl_setting('JNS_TPL_FONT_SIZE_BASE', '16')));
echo '<style id="jns-tpl-settings">:root{'
    . '--jns-primary:' . $jns_color('JNS_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--jns-blue:' . $jns_color('JNS_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--jns-accent:' . $jns_color('JNS_TPL_COLOR_ACCENT', '#e8871e') . ';'
    . '--jns-header-bg:' . $jns_color('JNS_TPL_COLOR_HEADER_BG', '#ffffff') . ';'
    . '--jns-header-text:' . $jns_color('JNS_TPL_COLOR_HEADER_TEXT', '#17365d') . ';'
    . '--jns-mega-menu-bg:' . $jns_color('JNS_TPL_COLOR_MEGA_MENU_BG', '#f7f3ec') . ';'
    . '--jns-mega-menu-text:' . $jns_color('JNS_TPL_COLOR_MEGA_MENU_TEXT', '#17365d') . ';'
    . '--jns-navy:' . $jns_color('JNS_TPL_COLOR_HEADER_TEXT', '#17365d') . ';'
    . '--jns-footer-bg:' . $jns_color('JNS_TPL_COLOR_FOOTER_BG', '#0f2745') . ';'
    . '--jns-navy-dark:' . $jns_color('JNS_TPL_COLOR_FOOTER_BG', '#0f2745') . ';'
    . '--jns-footer-text:' . $jns_color('JNS_TPL_COLOR_FOOTER_TEXT', '#dbe7f3') . ';'
    . '--jns-button-bg:' . $jns_color('JNS_TPL_COLOR_BUTTON_BG', '#1f6fb2') . ';'
    . '--jns-button-text:' . $jns_color('JNS_TPL_COLOR_BUTTON_TEXT', '#ffffff') . ';'
    . '--jns-link:' . $jns_color('JNS_TPL_COLOR_LINK', '#1f6fb2') . ';'
    . '--bs-link-color:' . $jns_color('JNS_TPL_COLOR_LINK', '#1f6fb2') . ';'
    . '--bs-primary:' . $jns_color('JNS_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--jns-sale:' . $jns_color('JNS_TPL_COLOR_SALE_BADGE', '#dc3545') . ';'
    . '--jns-font-heading:' . $jns_font_css($jns_font_h) . ';'
    . '--jns-font-body:' . $jns_font_css($jns_font_b) . ';'
    . '--bs-body-font-family:' . $jns_font_css($jns_font_b) . ';'
    . '}html{font-size:' . $jns_base_px . 'px}</style>' . "\n";

/** Local jQuery core (DIR_WS_TEMPLATE already includes the template dir) **/
?>
<script src="<?= DIR_WS_TEMPLATE ?>jscript/jquery.min.js"></script>

<?php
$zco_notifier->notify('NOTIFY_HTML_HEAD_JS_BEGIN', $current_page_base);

/**
 * Load all template-specific jscript files, via the common jscript loader.
 */
require $template->get_template_dir('html_header_js_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_js_loader.php';

echo jns_tpl_ga4_html($current_page_base);
$zco_notifier->notify('NOTIFY_HTML_HEAD_END', $current_page_base);
?>

</head>
<?php // NOTE: Blank line following is intended: ?>
