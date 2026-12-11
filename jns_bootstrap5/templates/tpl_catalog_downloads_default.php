<?php
/** Dedicated Download Our Catalog page. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_catalog_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_catalog_downloads.php';
if (jns_catalog_enabled()) {
    $jns_catalog_heading_level = 1;
    require $template->get_template_dir('jns_catalog_downloads_section.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_catalog_downloads_section.php';
} else {
?>
<div class="centerColumn" id="catalogDownloads">
  <h1 class="h2 fw-bold mb-2">Download Our Catalog</h1>
  <p>Catalog downloads are not available right now. Please call us at <?= jns_phone_link_html() ?>.</p>
</div>
<?php } ?>
