<?php
/** Dedicated Download Our Catalog page. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_catalog_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_catalog_downloads.php';
if (zenx_catalog_available()) {
    $zenx_catalog_heading_level = 1;
    require $template->get_template_dir('zenx_catalog_downloads_section.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_catalog_downloads_section.php';
} else {
?>
<div class="centerColumn" id="catalogDownloads">
  <h1 class="h2 fw-bold mb-2">Download Our Catalog</h1>
  <p>Catalog downloads are not available right now.<?php if (zenx_call_us_phone() !== '') { ?> Please call us at <?= zenx_call_us_phone_link_html() ?>.<?php } ?></p>
</div>
<?php } ?>
