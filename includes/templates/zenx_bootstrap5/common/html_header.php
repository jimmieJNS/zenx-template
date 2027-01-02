<?php
/**
 * zenX — html header (based on Zen Cart 2.2.3 template_default). i,e, everything that comes before the \</head\> tag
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
header('X-Content-Type-Options: nosniff');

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
<link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
<link rel="dns-prefetch" href="https://code.jquery.com">
<title><?php echo META_TAG_TITLE; ?></title>
<meta name="keywords" content="<?php echo META_TAG_KEYWORDS; ?>"/>
<meta name="description" content="<?php echo META_TAG_DESCRIPTION; ?>"/>
<meta http-equiv="imagetoolbar" content="no"/>
<meta name="author" content="<?php echo function_exists('zen_output_string_protected') ? zen_output_string_protected(STORE_NAME) : htmlspecialchars((string)STORE_NAME, ENT_QUOTES, 'UTF-8') ?>"/>
<meta name="generator" content="shopping cart program by Zen Cart&reg;, https://www.zen-cart.com eCommerce"/>
<?php if (defined('ROBOTS_PAGES_TO_SKIP') && in_array($current_page_base,explode(",",constant('ROBOTS_PAGES_TO_SKIP'))) || $current_page_base=='down_for_maintenance' || $robotsNoIndex === true) { ?>
<meta name="robots" content="noindex, nofollow"/>
<?php } ?>

<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes"/>

<?php
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
echo zenx_tpl_favicon_html();
?>

<base href="<?php echo (($request_type == 'SSL') ? HTTPS_SERVER . DIR_WS_HTTPS_CATALOG : HTTP_SERVER . DIR_WS_CATALOG ); ?>"/>
<?php if (isset($canonicalLink) && $canonicalLink != '') { ?>
<link rel="canonical" href="<?php echo $canonicalLink; ?>"/>
<?php } ?>
<?php
/**
 * generate hreflang for multilingual sites (ignored if only 1 language configured)
 */
// hreflang.php was added in Zen Cart 2.1; skip it on 2.0.
$zenx_hreflang = DIR_WS_MODULES . zen_get_module_directory('hreflang.php');
if (file_exists($zenx_hreflang) || file_exists(DIR_FS_CATALOG . $zenx_hreflang)) {
    require $zenx_hreflang;
} elseif (defined('TABLE_LANGUAGES') && !empty($db) && function_exists('zen_href_link')) {
    // Zen Cart 2.0.x has no hreflang.php: emit the alternates ourselves
    // when more than one language is enabled.
    $zenx_langs = [];
    $zenx_lr = $db->Execute("SELECT code FROM " . TABLE_LANGUAGES . " ORDER BY sort_order");
    while (!$zenx_lr->EOF) { $zenx_langs[] = (string)$zenx_lr->fields['code']; $zenx_lr->MoveNext(); }
    if (count($zenx_langs) > 1) {
        $zenx_params = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['language']) : '';
        foreach ($zenx_langs as $zenx_code) {
            if (!preg_match('/^[A-Za-z]{2}(-[A-Za-z]{2})?$/', $zenx_code)) continue;
            // zen_href_link() already encodes & as &amp;; zenx_url_e()
            // escapes exactly once (htmlspecialchars here double-encoded).
            echo '<link rel="alternate" hreflang="' . htmlspecialchars($zenx_code, ENT_QUOTES, 'UTF-8')
                . '" href="' . zenx_url_e(zen_href_link($current_page_base, $zenx_params . 'language=' . $zenx_code, $request_type, false)) . '"/>' . "\n";
        }
        // x-default points at the store's default language, like core
        // hreflang.php (2.1+) does.
        $zenx_default = defined('DEFAULT_LANGUAGE') ? (string)DEFAULT_LANGUAGE : '';
        if (preg_match('/^[A-Za-z]{2}(-[A-Za-z]{2})?$/', $zenx_default) && in_array($zenx_default, $zenx_langs, true)) {
            echo '<link rel="alternate" hreflang="x-default" href="'
                . zenx_url_e(zen_href_link($current_page_base, $zenx_params . 'language=' . $zenx_default, $request_type, false)) . '"/>' . "\n";
        }
    }
}

$zco_notifier->notify('NOTIFY_HTML_HEAD_CSS_BEGIN', $current_page_base);
/**
 * Load all template-specific stylesheets, via the common CSS loader.
 */
require $template->get_template_dir('html_header_css_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_css_loader.php';

// Template Settings: fonts + CSS variables (safe defaults if plugin absent).
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$zenx_fonts_allowed = ['Inter','Roboto','Open Sans','Lato','Montserrat','Oswald','Playfair Display','Source Sans 3','Work Sans'];
$zenx_font_h = zenx_tpl_setting('ZENX_TPL_FONT_HEADING', 'system');
$zenx_font_b = zenx_tpl_setting('ZENX_TPL_FONT_BODY', 'system');
$zenx_font_families = [];
foreach ([$zenx_font_h, $zenx_font_b] as $f) {
    if (in_array($f, $zenx_fonts_allowed, true)) $zenx_font_families[$f] = 'family=' . str_replace(' ', '+', $f) . ':wght@400;600;700;800';
}
if ($zenx_font_families) {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . implode('&', $zenx_font_families) . '&display=swap">' . "\n";
}
$zenx_color = function ($key, $default) {
    $v = zenx_tpl_setting($key, $default);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $default;
};
$zenx_font_css = function ($f) {
    return in_array($f, ['Inter','Roboto','Open Sans','Lato','Montserrat','Oswald','Playfair Display','Source Sans 3','Work Sans'], true)
        ? "'" . $f . "',system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif"
        : "'Segoe UI',system-ui,-apple-system,Roboto,'Helvetica Neue',Arial,sans-serif";
};
$zenx_base_px = max(12, min(22, (int)zenx_tpl_setting('ZENX_TPL_FONT_SIZE_BASE', '16')));
// Nav contrast guard: a dark text colour on a dark nav background (or light
// on light) is unreadable. If the configured pair fails WCAG 4.5:1, keep
// the background and swap the text to white or navy, whichever reads best;
// black only when neither reaches 4.5:1 (a mid-gray such as #777777).
$zenx_mega_bg = $zenx_color('ZENX_TPL_COLOR_MEGA_MENU_BG', '#f7f3ec');
$zenx_mega_text = $zenx_color('ZENX_TPL_COLOR_MEGA_MENU_TEXT', '#17365d');
$zenx_lum = function ($hex) {
    $c = [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    foreach ($c as &$v) { $v /= 255; $v = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
};
$zenx_ratio = function ($a, $b) use ($zenx_lum) {
    $la = $zenx_lum($a); $lb = $zenx_lum($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
};
$zenx_guard_text = function ($bg, $text) use ($zenx_ratio) {
    if ($zenx_ratio($bg, $text) >= 4.5) return $text;
    $best = $zenx_ratio($bg, '#17365d') > $zenx_ratio($bg, '#ffffff') ? '#17365d' : '#ffffff';
    if ($zenx_ratio($bg, $best) >= 4.5) return $best;
    return $zenx_ratio($bg, '#000000') > $zenx_ratio($bg, $best) ? '#000000' : $best;
};
$zenx_mega_text = $zenx_guard_text($zenx_mega_bg, $zenx_mega_text);
// Banners put white text on the main colour: darken a light one until it reads.
$zenx_banner_blue = $zenx_color('ZENX_TPL_COLOR_PRIMARY', '#1f6fb2');
for ($zenx_i = 0; $zenx_i < 30 && $zenx_ratio($zenx_banner_blue, '#ffffff') < 4.5; $zenx_i++) {
    $zenx_banner_blue = sprintf('#%02x%02x%02x', (int)(hexdec(substr($zenx_banner_blue, 1, 2)) * 0.9),
        (int)(hexdec(substr($zenx_banner_blue, 3, 2)) * 0.9), (int)(hexdec(substr($zenx_banner_blue, 5, 2)) * 0.9));
}
// Same guard for the other configured bg/text pairs (mid-gray bars and
// buttons were falling short of 4.5:1 with some colour choices).
$zenx_header_bg = $zenx_color('ZENX_TPL_COLOR_HEADER_BG', '#ffffff');
$zenx_header_text = $zenx_guard_text($zenx_header_bg, $zenx_color('ZENX_TPL_COLOR_HEADER_TEXT', '#17365d'));
$zenx_footer_bg = $zenx_color('ZENX_TPL_COLOR_FOOTER_BG', '#0f2745');
$zenx_footer_text = $zenx_guard_text($zenx_footer_bg, $zenx_color('ZENX_TPL_COLOR_FOOTER_TEXT', '#dbe7f3'));
$zenx_button_bg = $zenx_color('ZENX_TPL_COLOR_BUTTON_BG', '#1f6fb2');
$zenx_button_text = $zenx_guard_text($zenx_button_bg, $zenx_color('ZENX_TPL_COLOR_BUTTON_TEXT', '#ffffff'));
// --zenx-navy is NOT the header text colour: the style sheet uses it for
// prices and headings on the white page, and as the background behind
// white text in the welcome bar and home page banner. Guard it against
// white, so a dark header (whose text the guard above turns white) can
// never turn prices/headings white-on-white. The header itself uses
// --zenx-header-text. Same for --zenx-navy-dark (footer background reused
// behind white text in the hero, cookie notice and dark header style):
// guard it against white so a light footer cannot blank those out; the
// footer itself uses --zenx-footer-bg.
$zenx_navy = $zenx_guard_text('#ffffff', $zenx_header_text);
$zenx_navy_dark = $zenx_guard_text('#ffffff', $zenx_footer_bg);
// Header link/muted colours, guarded against the header background so the
// phone link, Sign In button and address/hours line stay readable on a
// dark or mid-tone header (defaults unchanged on a white header).
$zenx_header_link = $zenx_guard_text($zenx_header_bg, $zenx_color('ZENX_TPL_COLOR_LINK', '#1f6fb2'));
$zenx_header_muted = $zenx_guard_text($zenx_header_bg, '#6c757d');
// Footer link colour, guarded against the footer background.
$zenx_footer_link = $zenx_guard_text($zenx_footer_bg, '#ffffff');
echo '<style id="zenx-tpl-settings">:root{'
    . '--zenx-primary:' . $zenx_color('ZENX_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--zenx-blue:' . $zenx_color('ZENX_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--zenx-blue-banner:' . $zenx_banner_blue . ';'
    . '--zenx-accent:' . $zenx_color('ZENX_TPL_COLOR_ACCENT', '#e8871e') . ';'
    . '--zenx-header-bg:' . $zenx_header_bg . ';'
    . '--zenx-header-text:' . $zenx_header_text . ';'
    . '--zenx-header-link:' . $zenx_header_link . ';'
    . '--zenx-header-muted:' . $zenx_header_muted . ';'
    . '--zenx-mega-menu-bg:' . $zenx_mega_bg . ';'
    . '--zenx-mega-menu-text:' . $zenx_mega_text . ';'
    . '--zenx-navy:' . $zenx_navy . ';'
    . '--zenx-footer-bg:' . $zenx_footer_bg . ';'
    . '--zenx-navy-dark:' . $zenx_navy_dark . ';'
    . '--zenx-footer-text:' . $zenx_footer_text . ';'
    . '--zenx-footer-link:' . $zenx_footer_link . ';'
    . '--zenx-button-bg:' . $zenx_button_bg . ';'
    . '--zenx-button-text:' . $zenx_button_text . ';'
    . '--zenx-link:' . $zenx_color('ZENX_TPL_COLOR_LINK', '#1f6fb2') . ';'
    . '--bs-link-color:' . $zenx_color('ZENX_TPL_COLOR_LINK', '#1f6fb2') . ';'
    . '--bs-primary:' . $zenx_color('ZENX_TPL_COLOR_PRIMARY', '#1f6fb2') . ';'
    . '--zenx-sale:' . $zenx_color('ZENX_TPL_COLOR_SALE_BADGE', '#dc3545') . ';'
    . '--zenx-font-heading:' . $zenx_font_css($zenx_font_h) . ';'
    . '--zenx-font-body:' . $zenx_font_css($zenx_font_b) . ';'
    . '--bs-body-font-family:' . $zenx_font_css($zenx_font_b) . ';'
    . '}html{font-size:' . $zenx_base_px . 'px}</style>' . "\n";

/** CDN for jQuery core (same as Zen Cart core template_default; the
 *  fallback is core's own copy in template_default/jscript/ — named
 *  explicitly, because get_template_dir() would resolve to this
 *  template's folder, which ships no jQuery of its own) **/
?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script title="jQuery check - template">window.jQuery || document.write('<script src="includes/templates/template_default/jscript/jquery.min.js"><\/script>');</script>

<?php
$zco_notifier->notify('NOTIFY_HTML_HEAD_JS_BEGIN', $current_page_base);

/**
 * Load all template-specific jscript files, via the common jscript loader.
 */
require $template->get_template_dir('html_header_js_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_js_loader.php';

echo zenx_tpl_ga4_html($current_page_base);
$zco_notifier->notify('NOTIFY_HTML_HEAD_END', $current_page_base);
?>

</head>
<?php // NOTE: Blank line following is intended: ?>
