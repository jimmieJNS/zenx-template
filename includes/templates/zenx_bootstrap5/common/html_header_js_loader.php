<?php
/**
 * zenX JS loader — core loader with filemtime cache-busting.
 *
 * Without a version query, browsers keep serving a stale jscript_zenx.js
 * after a template deploy. Appending ?v=<mtime> makes
 * every deploy a fresh URL automatically.
 */
use Zencart\PageLoader\PageLoader;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

// PageLoader::listModulePagesFiles() was added in Zen Cart 2.2; on
// 2.0/2.1 fall back to scanning the page's modules directory the way
// core did before 2.2.
$pageLoader = (class_exists(PageLoader::class) && method_exists(PageLoader::class, 'getInstance'))
    ? PageLoader::getInstance()
    : null;
$zenx_module_pages_files = static function (string $prefix, string $extension) use ($pageLoader, $template, $current_page_base, $page_directory): array {
    if ($pageLoader !== null && method_exists($pageLoader, 'listModulePagesFiles')) {
        return $pageLoader->listModulePagesFiles($prefix, $extension);
    }
    $dir = (isset($page_directory) && $page_directory !== '')
        ? rtrim($page_directory, '/')
        : DIR_WS_MODULES . 'pages/' . $current_page_base;
    $files = $template->get_template_part($dir, '/^' . preg_quote($prefix, '/') . '/', $extension);
    return array_map(static fn ($value) => $dir . '/' . $value, $files);
};

$zenx_asset_url = static function (string $path): string {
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
    echo '<script src="' . $zenx_asset_url($template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript') . '/' . $value) . '"></script>' . "\n";
}

/** Page-specific jscript_*.js files from includes/modules/pages/PAGENAME, alphabetically. */
$directory_array = $zenx_module_pages_files('jscript_', '.js');
foreach ($directory_array as $value) {
    echo '<script src="' . $zenx_asset_url($value) . '"></script>' . "\n";
}

/** Site-wide jscript_*.php files, copied in-full to the browser page. */
$directory_array = $template->get_template_part($template->get_template_dir('^jscript_.*\.php', DIR_WS_TEMPLATE, $current_page_base, 'jscript'), '/^jscript_/', '.php');
foreach ($directory_array as $value) {
    require $template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript') . '/' . $value;
    echo "\n";
}

/** Page-specific jscript_*.php files, copied in-full to the browser page. */
$directory_array = $zenx_module_pages_files('jscript_', '.php');
foreach ($directory_array as $value) {
    require $value;
    echo "\n";
}
