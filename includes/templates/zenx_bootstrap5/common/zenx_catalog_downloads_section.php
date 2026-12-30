<?php
/** Shared Download Our Catalog category cards. Caller sets
 * $zenx_catalog_heading_level to 1 (dedicated page) or 2 (homepage). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once __DIR__ . '/zenx_catalog_downloads.php';
if (zenx_catalog_available()) {
    $zenx_catalog = zenx_catalog_manifest();
    $zenx_catalog_heading = trim(zenx_tpl_setting('ZENX_TPL_CATALOG_HEADING', 'Download Our Catalog'));
    $zenx_catalog_text = trim(zenx_tpl_setting('ZENX_TPL_CATALOG_TEXT', 'Browse our products offline. Pick a category and download its catalog PDF — pictures, model numbers, and prices as of the date shown. Large categories are split into parts so each file stays a reasonable size.'));
    $zenx_catalog_date = !empty($zenx_catalog['generated'])
        ? date('F j, Y', strtotime($zenx_catalog['generated'])) : '';
    $zenx_catalog_h = ((int)($zenx_catalog_heading_level ?? 2) === 1) ? 'h1' : 'h2';
    $zenx_catalog_card_h = $zenx_catalog_h === 'h1' ? 'h2' : 'h3';
?>
<section aria-labelledby="zenxCatalogDownloadsHeading" class="zenx-catalog-downloads mb-5" id="zenxCatalogDownloads">
  <<?= $zenx_catalog_h ?> id="zenxCatalogDownloadsHeading" class="<?= $zenx_catalog_h === 'h1' ? 'h2' : 'h3' ?> fw-bold mb-2"><?= zenx_e($zenx_catalog_heading !== '' ? $zenx_catalog_heading : 'Download Our Catalog') ?></<?= $zenx_catalog_h ?>>
  <?php if ($zenx_catalog_text !== '') { ?><p class="mb-1"><?= zenx_e($zenx_catalog_text) ?></p><?php } ?>
  <?php if ($zenx_catalog_date !== '' || zenx_call_us_phone() !== '') { ?><p class="text-muted small mb-3"><?php if ($zenx_catalog_date !== '') { ?>Prices as of <?= zenx_e($zenx_catalog_date) ?>. <?php } ?><?php if (zenx_call_us_phone() !== '') { ?>Call <?= zenx_call_us_phone_link_html() ?> to confirm price and availability.<?php } ?></p><?php } ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    <?php foreach ($zenx_catalog['categories'] as $cat) { ?>
    <div class="col">
      <article class="zenx-catalog-card">
        <?php if (!empty($cat['image'])) { ?>
        <img src="<?= zenx_e(DIR_WS_IMAGES . $cat['image']) ?>" alt="" loading="lazy">
        <?php } ?>
        <div class="p-3">
          <<<?= $zenx_catalog_card_h ?> class="h5 fw-bold mb-1"><?= zenx_e($cat['name']) ?> Catalog</<?= $zenx_catalog_card_h ?>>
          <p class="text-muted small mb-3"><?= number_format((int)$cat['count']) ?> products<?= (int)$cat['parts'] > 1 ? ' · ' . (int)$cat['parts'] . ' PDF parts' : '' ?></p>
          <?php if ((int)$cat['parts'] <= 1) { ?>
          <a class="btn btn-primary w-100" href="<?= zenx_e(zenx_catalog_download_url($cat['id'], 1)) ?>" download>Download PDF</a>
          <?php } else { ?>
          <details class="zenx-catalog-parts">
            <summary class="btn btn-primary w-100">Download PDF parts</summary>
            <div class="zenx-catalog-part-links">
              <?php for ($part = 1; $part <= (int)$cat['parts']; $part++) {
                  $from = (($part - 1) * (int)$cat['chunk_size']) + 1;
                  $to = min((int)$cat['count'], $part * (int)$cat['chunk_size']); ?>
              <a href="<?= zenx_e(zenx_catalog_download_url($cat['id'], $part)) ?>" download>Part <?= $part ?> <span>(<?= number_format($from) ?>–<?= number_format($to) ?>)</span></a>
              <?php } ?>
            </div>
          </details>
          <?php } ?>
        </div>
      </article>
    </div>
    <?php } ?>
  </div>
</section>
<?php } ?>
