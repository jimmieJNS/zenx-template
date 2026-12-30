<?php
/** Homepage newsletter pop-up.
 * Uses the same own signup endpoint/list as the footer form.
 * The welcome coupon code is never shown here - it is emailed only.
 * Settings: Tools > zenX Template Settings > Newsletter.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

function zenx_newsletter_popup_is_subscriber(): bool
{
    $cookie = isset($_COOKIE['zenx_newsletter_popup']) && is_string($_COOKIE['zenx_newsletter_popup']) ? $_COOKIE['zenx_newsletter_popup'] : (isset($_COOKIE['jns_newsletter_popup']) && is_string($_COOKIE['jns_newsletter_popup']) ? $_COOKIE['jns_newsletter_popup'] : '');
    if ($cookie === 'subscribed' || $cookie === 'closed') return true;

    $customerId = (int)($_SESSION['customer_id'] ?? 0);
    if ($customerId <= 0) return false;

    global $db;
    if (empty($db) || !defined('TABLE_CUSTOMERS')) return false;
    $customer = $db->Execute(
        "SELECT customers_email_address, customers_newsletter FROM " . TABLE_CUSTOMERS
        . " WHERE customers_id = " . $customerId . " LIMIT 1"
    );
    if ($customer->EOF) return false;
    if ((string)($customer->fields['customers_newsletter'] ?? '') === '1') return true;

    $email = strtolower(trim((string)($customer->fields['customers_email_address'] ?? '')));
    if ($email === '') return false;
    $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
    $signups_table = $prefix . 'zenx_newsletter_signups';
    // Pre-rename companion table keeps its old name until migrated.
    $legacy_like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $prefix . 'jns_newsletter_signups');
    if ($db->Execute("SHOW TABLES LIKE '" . zen_db_input($legacy_like) . "'")->RecordCount() > 0
        && $db->Execute("SHOW TABLES LIKE '" . zen_db_input(str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $signups_table)) . "'")->EOF) {
        $signups_table = $prefix . 'jns_newsletter_signups';
    }
    $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $signups_table);
    $table = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
    if ($table->EOF) return false;
    $signup = $db->Execute(
        "SELECT id FROM " . $signups_table . " WHERE email = '" . zen_db_input($email)
        . "' AND status = 'subscribed' LIMIT 1"
    );
    return !$signup->EOF;
}

function zenx_newsletter_popup_html(): string
{
    if (!zenx_newsletter_popup_enabled()) return '';
    if (zenx_newsletter_popup_is_subscriber()) return '';

    // Single-popup guard: the zenX Newsletter Signup plugin renders its own
    // popup (NOTIFY_FOOTER_END) when its popup is enabled. Never render a
    // second one on top of it - the plugin popup is the one that shows.
    if (!empty($GLOBALS['zenx_newsletter_popup_rendered'])) return '';
    if (defined('ZENX_NEWSLETTER_ENABLED') && (string)ZENX_NEWSLETTER_ENABLED === '1'
        && defined('ZENX_NEWSLETTER_POPUP_ENABLED') && (string)ZENX_NEWSLETTER_POPUP_ENABLED === '1') {
        return '';
    }
    $GLOBALS['zenx_newsletter_popup_rendered'] = true;

    $delay = max(0, min(120, (int)zenx_tpl_setting('ZENX_TPL_NEWSLETTER_POPUP_DELAY', '8')));
    $closeDays = max(1, min(365, (int)zenx_tpl_setting('ZENX_TPL_NEWSLETTER_POPUP_CLOSE_DAYS', '30')));
    $exitIntent = zenx_tpl_enabled('ZENX_TPL_NEWSLETTER_POPUP_EXIT_INTENT', true) ? '1' : '0';
    $headline = trim(zenx_tpl_setting(
        'ZENX_TPL_NEWSLETTER_POPUP_HEADLINE',
        'Join our mailing list'
    ));
    if ($headline === '') $headline = 'Join our mailing list';
    $text = trim(zenx_tpl_setting(
        'ZENX_TPL_NEWSLETTER_POPUP_TEXT',
        'Get specials and new products by email.'
    ));
    $button = trim(zenx_tpl_setting('ZENX_TPL_NEWSLETTER_POPUP_BUTTON', 'Subscribe'));
    if ($button === '') $button = 'Subscribe';
    $action = rtrim((string)DIR_WS_CATALOG, '/') . '/' . zenx_newsletter_signup_file();

    ob_start();
    ?>
<div class="modal fade zenx-newsletter-popup" id="zenxNewsletterPopup" tabindex="-1"
     aria-labelledby="zenxNewsletterPopupTitle" aria-hidden="true"
     data-zenx-newsletter-delay="<?= $delay ?>"
     data-zenx-newsletter-exit-intent="<?= $exitIntent ?>"
     data-zenx-newsletter-close-days="<?= $closeDays ?>">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 overflow-hidden">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h3 fw-bold" id="zenxNewsletterPopupTitle"><?= zenx_e($headline) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close newsletter signup"></button>
      </div>
      <div class="modal-body pt-2 pb-4">
        <?php if ($text !== '') { ?><p class="mb-3"><?= nl2br(zenx_e($text)) ?></p><?php } ?>
        <form class="zenx-newsletter-popup-form" method="post" action="<?= zenx_e($action) ?>"
              aria-label="Newsletter signup">
          <label class="form-label fw-semibold" for="zenxNewsletterPopupEmail">Email address</label>
          <div class="d-grid d-sm-flex gap-2">
            <input id="zenxNewsletterPopupEmail" class="form-control form-control-lg" type="email"
                   name="email" placeholder="Email address" autocomplete="email" required>
            <div style="position:absolute;left:-5000px;" aria-hidden="true">
              <input type="text" name="website" tabindex="-1" value="" autocomplete="off">
            </div>
            <input type="hidden" name="source" value="homepage-popup">
            <button class="btn btn-primary btn-lg text-nowrap" type="submit"><?= zenx_e($button) ?></button>
          </div>
          <p class="zenx-newsletter-popup-msg small mt-3 mb-0" aria-live="polite"></p>
        </form>
        <div class="text-center mt-3">
          <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">No thanks</button>
        </div>
        <p class="small text-muted text-center mb-0">Specials and new products. Unsubscribe anytime.</p>
      </div>
    </div>
  </div>
</div>
    <?php
    return (string)ob_get_clean();
}
