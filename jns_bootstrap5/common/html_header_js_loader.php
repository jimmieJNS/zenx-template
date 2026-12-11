<?php
/**
 * zenX JS loader — core loader with filemtime cache-busting.
 *
 * Without a version query, browsers keep serving a stale jscript_jns.js
 * after a template deploy (Dec 9 2026: new cart markup + old cached JS
 * left the "You may also need" panel hidden). Appending ?v=<mtime> makes
 * every deploy a fresh URL automatically.
 */
use Zencart\PageLoader\PageLoader;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pageLoader = PageLoader::getInstance();

$jns_asset_url = static function (string $path): string {
    $fs = $path;
    if ($fs === '' || $fs[0] !== '/') {
        $fs = (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . $path;
    }
    $mtime = @filemtime($fs);
    return $path . ($mtime ? '?v=' . $mtime : '');
};

/** Site-wide jscript_*.js files from includes/templates/YOURTEMPLATE/jscript, alphabetically. */
$directory_array = $template->get_template_part($template->get_template_dir('^jscript_.*\.js', DIR_WS_TEMPLATE, $current_page_base, 'jscript'), '/^jscript_/', '.js');
foreach ($directory_array as $value) {
    echo '<script src="' . $jns_asset_url($template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript') . '/' . $value) . '"></script>' . "\n";
}

/** Page-specific jscript_*.js files from includes/modules/pages/PAGENAME, alphabetically. */
$directory_array = $pageLoader->listModulePagesFiles('jscript_', '.js');
foreach ($directory_array as $value) {
    echo '<script src="' . $jns_asset_url($value) . '"></script>' . "\n";
}

/** Site-wide jscript_*.php files, copied in-full to the browser page. */
$directory_array = $template->get_template_part($template->get_template_dir('^jscript_.*\.php', DIR_WS_TEMPLATE, $current_page_base, 'jscript'), '/^jscript_/', '.php');
foreach ($directory_array as $value) {
    require $template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript') . '/' . $value;
    echo "\n";
}

/** Page-specific jscript_*.php files, copied in-full to the browser page. */
$directory_array = $pageLoader->listModulePagesFiles('jscript_', '.php');
foreach ($directory_array as $value) {
    require $value;
    echo "\n";
}
