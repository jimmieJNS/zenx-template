<?php
/** zenX category (nested) page — subcategory tiles. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
$zenx_subs = zenx_subcategories((int)$current_category_id);
?>
<div class="centerColumn" id="indexCategories">
  <h1><?= zenx_e($current_categories_name) ?></h1>
  <?php if (!empty($current_categories_description)) { ?>
  <div class="content mb-4"><?= $current_categories_description ?></div>
  <?php } ?>
  <?php if ($zenx_subs) { ?>
  <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
    <?php foreach ($zenx_subs as $sub) {
        $img = !empty($sub['categories_image']) ? DIR_WS_IMAGES . $sub['categories_image'] : '';
        // Fall back to a representative product image, then manufacturer-style initial tile.
        if (!$img) {
            $r = $db->Execute("SELECT p.products_image FROM " . TABLE_PRODUCTS . " p
                JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p2c.products_id = p.products_id
                WHERE p2c.categories_id = " . (int)$sub['categories_id'] . " AND p.products_status = 1
                  AND p.products_image IS NOT NULL AND p.products_image <> '' LIMIT 1");
            if (!$r->EOF) $img = DIR_WS_IMAGES . $r->fields['products_image'];
        }
    ?>
    <div class="col">
      <a class="zenx-tile d-block text-decoration-none text-dark" href="<?= zenx_url_e(zenx_category_url($sub['categories_id'], zenx_cpath($sub['categories_id']))) ?>">
        <span class="zenx-tile-img">
          <?php if ($img) { ?><img src="<?= zenx_e($img) ?>" alt="" loading="lazy"><?php }
                else { ?><span class="zenx-tile-fallback" aria-hidden="true"><?= zenx_e(mb_substr($sub['categories_name'], 0, 1)) ?></span><?php } ?>
        </span>
        <span class="d-block p-3 fw-semibold"><?= zenx_e($sub['categories_name']) ?></span>
      </a>
    </div>
    <?php } ?>
  </div>
  <?php } else { ?>
  <p class="text-muted">No subcategories here yet.<?php if (zenx_call_us_phone() !== '') { ?> Call us at <?= zenx_call_us_phone_link_html() ?> and we'll help you find it.<?php } ?></p>
  <?php } ?>
</div>
