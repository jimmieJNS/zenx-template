<?php
/** zenX brands page: Featured Manufacturers, then Other Brands.
 *  Uses Zen Cart's manufacturers.featured flag (Catalog > Manufacturers). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
$r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured, COUNT(p.products_id) AS n
    FROM " . TABLE_MANUFACTURERS . " m
    LEFT JOIN " . TABLE_PRODUCTS . " p ON p.manufacturers_id = m.manufacturers_id AND p.products_status = 1
    WHERE m.manufacturers_id NOT IN (116, 89) -- JNS hidden: Ribadao, W.F. Taylor
    GROUP BY m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured
    HAVING n > 0 ORDER BY m.featured DESC, m.manufacturers_name");
$jns_featured_brands = [];
$jns_other_brands = [];
while (!$r->EOF) {
    if ((int)$r->fields['featured'] === 1) $jns_featured_brands[] = $r->fields;
    else $jns_other_brands[] = $r->fields;
    $r->MoveNext();
}
$jns_show_featured = jns_tpl_enabled('JNS_TPL_BRANDS_FEATURED_SECTION', true);
$jns_show_other = jns_tpl_enabled('JNS_TPL_BRANDS_OTHER_SECTION', true);
$jns_show_counts = jns_tpl_enabled('JNS_TPL_BRANDS_COUNTS', true);
if (!$jns_show_featured && !$jns_show_other) { $jns_show_featured = $jns_show_other = true; }
$jns_brand_sections = [];
if ($jns_show_featured && $jns_featured_brands) $jns_brand_sections[] = ['Featured Manufacturers', $jns_featured_brands];
if ($jns_show_other && $jns_other_brands) $jns_brand_sections[] = ['Other Brands', $jns_other_brands];
$jns_brand_total = count($jns_featured_brands) + count($jns_other_brands);
?>
<div class="centerColumn" id="brands">
  <h1>Brands</h1>
  <p class="text-muted"><?= $jns_brand_total ?> brands in the store<?= $jns_featured_brands ? ' — ' . count($jns_featured_brands) . ' featured' : '' ?>.</p>
  <?php foreach ($jns_brand_sections as [$jns_section_title, $jns_section_brands]) { ?>
  <section class="jns-brand-section mb-5" aria-label="<?= jns_e($jns_section_title) ?>">
    <h2 class="h3 fw-bold mb-3"><?= jns_e($jns_section_title) ?> <span class="text-muted fs-6 fw-semibold">(<?= count($jns_section_brands) ?>)</span></h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
      <?php foreach ($jns_section_brands as $b) { ?>
      <div class="col">
        <a class="jns-tile d-block text-decoration-none text-dark p-3 h-100"
           href="<?= zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . (int)$b['manufacturers_id']) ?>">
          <?php if (!empty($b['manufacturers_image'])) { ?>
          <span class="jns-tile-img mb-2"><img src="<?= jns_e(DIR_WS_IMAGES . $b['manufacturers_image']) ?>" alt="<?= jns_e($b['manufacturers_name']) ?> logo" loading="lazy" style="object-fit:contain;padding:1rem"></span>
          <?php } else { ?>
          <span class="jns-tile-img mb-2"><span class="jns-tile-fallback" aria-hidden="true"><?= jns_e(substr($b['manufacturers_name'], 0, 1)) ?></span></span>
          <?php } ?>
          <span class="fw-semibold d-block"><?= jns_e($b['manufacturers_name']) ?></span>
          <?php if ($jns_show_counts) { ?><span class="small text-muted"><?= number_format((int)$b['n']) ?> products</span><?php } ?>
        </a>
      </div>
      <?php } ?>
    </div>
  </section>
  <?php } ?>
</div>
