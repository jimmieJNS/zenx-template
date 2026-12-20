<?php
/** zenX brands page: Featured Manufacturers, then Other Brands.
 *  Uses Zen Cart's manufacturers.featured flag (Catalog > Manufacturers). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured, COUNT(p.products_id) AS n
    FROM " . TABLE_MANUFACTURERS . " m
    LEFT JOIN " . TABLE_PRODUCTS . " p ON p.manufacturers_id = m.manufacturers_id AND p.products_status = 1
    GROUP BY m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured
    HAVING n > 0 ORDER BY m.featured DESC, m.manufacturers_name");
$zenx_featured_brands = [];
$zenx_other_brands = [];
while (!$r->EOF) {
    if ((int)$r->fields['featured'] === 1) $zenx_featured_brands[] = $r->fields;
    else $zenx_other_brands[] = $r->fields;
    $r->MoveNext();
}
$zenx_show_featured = zenx_tpl_enabled('ZENX_TPL_BRANDS_FEATURED_SECTION', true);
$zenx_show_other = zenx_tpl_enabled('ZENX_TPL_BRANDS_OTHER_SECTION', true);
$zenx_show_counts = zenx_tpl_enabled('ZENX_TPL_BRANDS_COUNTS', true);
if (!$zenx_show_featured && !$zenx_show_other) { $zenx_show_featured = $zenx_show_other = true; }
$zenx_brand_sections = [];
if ($zenx_show_featured && $zenx_featured_brands) $zenx_brand_sections[] = ['Featured Manufacturers', $zenx_featured_brands];
if ($zenx_show_other && $zenx_other_brands) $zenx_brand_sections[] = ['Other Brands', $zenx_other_brands];
$zenx_brand_total = count($zenx_featured_brands) + count($zenx_other_brands);
?>
<div class="centerColumn" id="brands">
  <h1>Brands</h1>
  <p class="text-muted"><?= $zenx_brand_total ?> brands in the store<?= $zenx_featured_brands ? ' — ' . count($zenx_featured_brands) . ' featured' : '' ?>.</p>
  <?php foreach ($zenx_brand_sections as [$zenx_section_title, $zenx_section_brands]) { ?>
  <section class="zenx-brand-section mb-5" aria-label="<?= zenx_e($zenx_section_title) ?>">
    <h2 class="h3 fw-bold mb-3"><?= zenx_e($zenx_section_title) ?> <span class="text-muted fs-6 fw-semibold">(<?= count($zenx_section_brands) ?>)</span></h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
      <?php foreach ($zenx_section_brands as $b) { ?>
      <div class="col">
        <a class="zenx-tile d-block text-decoration-none text-dark p-3 h-100"
           href="<?= zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . (int)$b['manufacturers_id']) ?>">
          <?php if (!empty($b['manufacturers_image'])) { ?>
          <span class="zenx-tile-img mb-2"><img src="<?= zenx_e(DIR_WS_IMAGES . $b['manufacturers_image']) ?>" alt="<?= zenx_e($b['manufacturers_name']) ?> logo" loading="lazy" style="object-fit:contain;padding:1rem"></span>
          <?php } else { ?>
          <span class="zenx-tile-img mb-2"><span class="zenx-tile-fallback" aria-hidden="true"><?= zenx_e(substr($b['manufacturers_name'], 0, 1)) ?></span></span>
          <?php } ?>
          <span class="fw-semibold d-block"><?= zenx_e($b['manufacturers_name']) ?></span>
          <?php if ($zenx_show_counts) { ?><span class="small text-muted"><?= number_format((int)$b['n']) ?> products</span><?php } ?>
        </a>
      </div>
      <?php } ?>
    </div>
  </section>
  <?php } ?>
</div>
