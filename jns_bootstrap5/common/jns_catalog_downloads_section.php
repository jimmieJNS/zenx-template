<?php
/** Shared Download Our Catalog category cards. Caller sets
 * $jns_catalog_heading_level to 1 (dedicated page) or 2 (homepage). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once __DIR__ . '/jns_catalog_downloads.php';
if (jns_catalog_enabled()) {
    $jns_catalog = jns_catalog_manifest();
    $jns_catalog_heading = trim(jns_tpl_setting('JNS_TPL_CATALOG_HEADING', 'Download Our Catalog'));
    $jns_catalog_text = trim(jns_tpl_setting('JNS_TPL_CATALOG_TEXT', 'Browse our products offline. Pick a category and download its catalog PDF — pictures, model numbers, and prices as of the date shown. Large categories are split into parts so each file stays a reasonable size.'));
    $jns_catalog_date = !empty($jns_catalog['generated'])
        ? date('F j, Y', strtotime($jns_catalog['generated'])) : '';
    $jns_catalog_h = ((int)($jns_catalog_heading_level ?? 2) === 1) ? 'h1' : 'h2';
    $jns_catalog_card_h = $jns_catalog_h === 'h1' ? 'h2' : 'h3';
?>
<section aria-labelledby="jnsCatalogDownloadsHeading" class="jns-catalog-downloads mb-5" id="jnsCatalogDownloads">
  <<?= $jns_catalog_h ?> id="jnsCatalogDownloadsHeading" class="<?= $jns_catalog_h === 'h1' ? 'h2' : 'h3' ?> fw-bold mb-2"><?= jns_e($jns_catalog_heading !== '' ? $jns_catalog_heading : 'Download Our Catalog') ?></<?= $jns_catalog_h ?>>
  <?php if ($jns_catalog_text !== '') { ?><p class="mb-1"><?= jns_e($jns_catalog_text) ?></p><?php } ?>
  <?php if ($jns_catalog_date !== '') { ?><p class="text-muted small mb-3">Prices as of <?= jns_e($jns_catalog_date) ?>. Call <?= jns_e(jns_store_phone()) ?> to confirm price and availability.</p><?php } ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    <?php foreach ($jns_catalog['categories'] as $cat) { ?>
    <div class="col">
      <article class="jns-catalog-card">
        <?php if (!empty($cat['image'])) { ?>
        <img src="<?= jns_e(DIR_WS_IMAGES . $cat['image']) ?>" alt="" loading="lazy">
        <?php } ?>
        <div class="p-3">
          <<<?= $jns_catalog_card_h ?> class="h5 fw-bold mb-1"><?= jns_e($cat['name']) ?> Catalog</<?= $jns_catalog_card_h ?>>
          <p class="text-muted small mb-3"><?= number_format((int)$cat['count']) ?> products<?= (int)$cat['parts'] > 1 ? ' · ' . (int)$cat['parts'] . ' PDF parts' : '' ?></p>
          <?php if ((int)$cat['parts'] <= 1) { ?>
          <a class="btn btn-primary w-100" href="<?= jns_e(jns_catalog_download_url($cat['id'], 1)) ?>" download>Download PDF</a>
          <?php } else { ?>
          <details class="jns-catalog-parts">
            <summary class="btn btn-primary w-100">Download PDF parts</summary>
            <div class="jns-catalog-part-links">
              <?php for ($part = 1; $part <= (int)$cat['parts']; $part++) {
                  $from = (($part - 1) * (int)$cat['chunk_size']) + 1;
                  $to = min((int)$cat['count'], $part * (int)$cat['chunk_size']); ?>
              <a href="<?= jns_e(jns_catalog_download_url($cat['id'], $part)) ?>" download>Part <?= $part ?> <span>(<?= number_format($from) ?>–<?= number_format($to) ?>)</span></a>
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

