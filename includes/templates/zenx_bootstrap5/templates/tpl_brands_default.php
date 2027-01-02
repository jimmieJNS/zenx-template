<?php
/** zenX brands page: Featured Manufacturers, then Other Brands.
 *  Uses Zen Cart's manufacturers.featured flag (Catalog > Manufacturers).
 *  Display options: Template Settings > Brands. The manufacturer website
 *  link uses manufacturers_info.manufacturers_url (Catalog > Manufacturers
 *  > Edit) through the stock redirect page, like the manufacturer info
 *  sidebox, so clicks are counted. Vanilla Zen Cart's brands page shows
 *  logo + name only; the URL link is a zenX addition. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$zenx_show_featured = zenx_tpl_enabled('ZENX_TPL_BRANDS_FEATURED_SECTION', true);
$zenx_show_other = zenx_tpl_enabled('ZENX_TPL_BRANDS_OTHER_SECTION', true);
$zenx_show_counts = zenx_tpl_enabled('ZENX_TPL_BRANDS_COUNTS', true);
$zenx_show_url = zenx_tpl_enabled('ZENX_TPL_BRANDS_URL', true);
$zenx_url_label = trim(zenx_tpl_setting('ZENX_TPL_BRANDS_URL_LABEL', 'Manufacturer website'));
if ($zenx_url_label === '') $zenx_url_label = 'Manufacturer website';
$zenx_show_logos = zenx_tpl_enabled('ZENX_TPL_BRANDS_LOGOS', true);
$zenx_show_names = zenx_tpl_enabled('ZENX_TPL_BRANDS_NAMES', true);
if (!$zenx_show_logos && !$zenx_show_names) $zenx_show_names = true;
$zenx_show_total = zenx_tpl_enabled('ZENX_TPL_BRANDS_TOTAL', true);
$zenx_show_search = zenx_tpl_enabled('ZENX_TPL_BRANDS_SEARCH', true);
// Brands with no products: the toggle decides; on stores that predate the
// setting, fall back to stock PRODUCTS_MANUFACTURERS_STATUS (0 = show all).
$zenx_show_empty = zenx_tpl_enabled('ZENX_TPL_BRANDS_EMPTY',
    defined('PRODUCTS_MANUFACTURERS_STATUS') && (int)PRODUCTS_MANUFACTURERS_STATUS === 0);
$zenx_brand_columns = max(2, min(6, (int)zenx_tpl_setting('ZENX_TPL_BRANDS_COLUMNS', '4')));
$zenx_brand_sort = zenx_tpl_setting('ZENX_TPL_BRANDS_SORT', 'featured');
if (!in_array($zenx_brand_sort, ['featured', 'name', 'products'], true)) $zenx_brand_sort = 'featured';
$zenx_featured_heading = trim(zenx_tpl_setting('ZENX_TPL_BRANDS_FEATURED_HEADING', 'Featured Manufacturers'));
if ($zenx_featured_heading === '') $zenx_featured_heading = 'Featured Manufacturers';
$zenx_other_heading = trim(zenx_tpl_setting('ZENX_TPL_BRANDS_OTHER_HEADING', 'Other Brands'));
if ($zenx_other_heading === '') $zenx_other_heading = 'Other Brands';
$zenx_hidden_ids = array_values(array_filter(array_map('intval',
    explode(',', zenx_tpl_setting('ZENX_TPL_BRANDS_HIDDEN', '')))));
$zenx_hidden_sql = $zenx_hidden_ids
    ? ' WHERE m.manufacturers_id NOT IN (' . implode(',', $zenx_hidden_ids) . ')' : '';
$zenx_order_sql = $zenx_brand_sort === 'products'
    ? 'n DESC, m.manufacturers_name' : 'm.manufacturers_name';
$zenx_language_id = isset($_SESSION['languages_id']) ? (int)$_SESSION['languages_id'] : 1;
$r = $db->Execute("SELECT m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured,
        COALESCE(mi.manufacturers_url, '') AS manufacturers_url, COUNT(p.products_id) AS n
    FROM " . TABLE_MANUFACTURERS . " m
    LEFT JOIN " . TABLE_PRODUCTS . " p ON p.manufacturers_id = m.manufacturers_id AND p.products_status = 1
    LEFT JOIN " . TABLE_MANUFACTURERS_INFO . " mi
        ON mi.manufacturers_id = m.manufacturers_id AND mi.languages_id = " . $zenx_language_id
    . $zenx_hidden_sql . "
    GROUP BY m.manufacturers_id, m.manufacturers_name, m.manufacturers_image, m.featured, mi.manufacturers_url"
    . ($zenx_show_empty ? '' : ' HAVING n > 0')
    . " ORDER BY m.featured DESC, " . $zenx_order_sql);
$zenx_featured_brands = [];
$zenx_other_brands = [];
while (!$r->EOF) {
    if ((int)$r->fields['featured'] === 1) $zenx_featured_brands[] = $r->fields;
    else $zenx_other_brands[] = $r->fields;
    $r->MoveNext();
}
if (!$zenx_show_featured && !$zenx_show_other) { $zenx_show_featured = $zenx_show_other = true; }
$zenx_brand_sections = [];
if ($zenx_show_featured && $zenx_featured_brands) $zenx_brand_sections[] = [$zenx_featured_heading, $zenx_featured_brands];
if ($zenx_show_other && $zenx_other_brands) $zenx_brand_sections[] = [$zenx_other_heading, $zenx_other_brands];
$zenx_brand_total = count($zenx_featured_brands) + count($zenx_other_brands);
?>
<div class="centerColumn" id="brands">
  <h1>Brands</h1>
  <?php if ($zenx_show_total) { ?>
  <p class="text-muted"><?= $zenx_brand_total ?> brands in the store<?= $zenx_featured_brands ? ' — ' . count($zenx_featured_brands) . ' featured' : '' ?>.</p>
  <?php } ?>
  <?php if ($zenx_show_search && $zenx_brand_total > 12) { ?>
  <div class="mb-4" style="max-width:420px">
    <label class="form-label fw-semibold" for="zenxBrandFilter">Find a brand</label>
    <input type="search" class="form-control" id="zenxBrandFilter" placeholder="Start typing a brand name…" autocomplete="off">
    <p class="small text-muted mt-1 mb-0" id="zenxBrandFilterNone" hidden>No brands match that name.</p>
  </div>
  <?php } ?>
  <?php foreach ($zenx_brand_sections as [$zenx_section_title, $zenx_section_brands]) { ?>
  <section class="zenx-brand-section mb-5" aria-label="<?= zenx_e($zenx_section_title) ?>">
    <h2 class="h3 fw-bold mb-3"><?= zenx_e($zenx_section_title) ?> <span class="text-muted fs-6 fw-semibold">(<?= count($zenx_section_brands) ?>)</span></h2>
    <div class="row row-cols-2 row-cols-md-<?= min(3, $zenx_brand_columns) ?> row-cols-lg-<?= $zenx_brand_columns ?> g-3">
      <?php foreach ($zenx_section_brands as $b) { ?>
      <div class="col zenx-brand-col" data-zenx-brand-name="<?= zenx_e(strtolower($b['manufacturers_name'])) ?>">
        <div class="zenx-tile d-block p-3 h-100">
          <a class="text-decoration-none text-dark d-block"
             href="<?= zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . (int)$b['manufacturers_id']) ?>">
            <?php if ($zenx_show_logos) { ?>
            <?php if (!empty($b['manufacturers_image'])) { ?>
            <span class="zenx-tile-img mb-2"><img src="<?= zenx_e(DIR_WS_IMAGES . $b['manufacturers_image']) ?>" alt="<?= zenx_e($b['manufacturers_name']) ?> logo" loading="lazy" style="object-fit:contain;padding:1rem"></span>
            <?php } else { ?>
            <span class="zenx-tile-img mb-2"><span class="zenx-tile-fallback" aria-hidden="true"><?= zenx_e(mb_substr($b['manufacturers_name'], 0, 1)) ?></span></span>
            <?php } ?>
            <?php } ?>
            <?php if ($zenx_show_names) { ?><span class="fw-semibold d-block"><?= zenx_e($b['manufacturers_name']) ?></span><?php } ?>
            <?php if ($zenx_show_counts) { ?><span class="small text-muted d-block"><?= number_format((int)$b['n']) ?> products</span><?php } ?>
          </a>
          <?php if ($zenx_show_url && trim((string)$b['manufacturers_url']) !== '') { ?>
          <a class="small d-inline-block mt-1" target="_blank" rel="noopener"
             href="<?= zen_href_link(FILENAME_REDIRECT, 'action=manufacturer&manufacturers_id=' . (int)$b['manufacturers_id']) ?>"><?= zenx_e($zenx_url_label) ?> &#8599;</a>
          <?php } ?>
        </div>
      </div>
      <?php } ?>
    </div>
  </section>
  <?php } ?>
  <?php if ($zenx_show_search && $zenx_brand_total > 12) { ?>
  <script>
  (function () {
    var input = document.getElementById('zenxBrandFilter');
    if (!input) return;
    var cols = document.querySelectorAll('.zenx-brand-col');
    var sections = document.querySelectorAll('.zenx-brand-section');
    var none = document.getElementById('zenxBrandFilterNone');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      var shown = 0;
      cols.forEach(function (col) {
        var match = q === '' || col.getAttribute('data-zenx-brand-name').indexOf(q) !== -1;
        col.style.display = match ? '' : 'none';
        if (match) shown++;
      });
      sections.forEach(function (section) {
        var any = false;
        section.querySelectorAll('.zenx-brand-col').forEach(function (col) {
          if (col.style.display !== 'none') any = true;
        });
        section.style.display = any ? '' : 'none';
      });
      if (none) none.hidden = shown !== 0;
    });
  })();
  </script>
  <?php } ?>
</div>
