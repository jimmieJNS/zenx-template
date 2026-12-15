<?php
/** Homepage newsletter pop-up (Dec 10 2026).
 * Uses the same own signup endpoint/list as the footer form.
 * The welcome coupon code is never shown here - it is emailed only.
 * Settings: Tools > zenX Template Settings > Newsletter.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

function jns_newsletter_popup_is_subscriber(): bool
{
    $cookie = (string)($_COOKIE['jns_newsletter_popup'] ?? '');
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
    $signups_table = (defined('DB_PREFIX') ? DB_PREFIX : '') . 'jns_newsletter_signups';
    $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $signups_table);
    $table = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
    if ($table->EOF) return false;
    $signup = $db->Execute(
        "SELECT id FROM " . $signups_table . " WHERE email = '" . zen_db_input($email)
        . "' AND status = 'subscribed' LIMIT 1"
    );
    return !$signup->EOF;
}

function jns_newsletter_popup_html(): string
{
    if (!jns_tpl_enabled('JNS_TPL_NEWSLETTER_POPUP_ENABLED', true)) return '';
    if (jns_newsletter_popup_is_subscriber()) return '';

    $delay = max(0, min(120, (int)jns_tpl_setting('JNS_TPL_NEWSLETTER_POPUP_DELAY', '8')));
    $closeDays = max(1, min(365, (int)jns_tpl_setting('JNS_TPL_NEWSLETTER_POPUP_CLOSE_DAYS', '30')));
    $exitIntent = jns_tpl_enabled('JNS_TPL_NEWSLETTER_POPUP_EXIT_INTENT', true) ? '1' : '0';
    $headline = trim(jns_tpl_setting(
        'JNS_TPL_NEWSLETTER_POPUP_HEADLINE',
        'Join our list and get 5% off'
    ));
    if ($headline === '') $headline = 'Join our list and get 5% off';
    $text = trim(jns_tpl_setting(
        'JNS_TPL_NEWSLETTER_POPUP_TEXT',
        'Get specials and new products by email. New subscribers get 5% off - your code is sent by email.'
    ));
    $button = trim(jns_tpl_setting('JNS_TPL_NEWSLETTER_POPUP_BUTTON', 'Get My 5% Off'));
    if ($button === '') $button = 'Get My 5% Off';
    $action = rtrim((string)DIR_WS_CATALOG, '/') . '/jns-newsletter-signup.php';

    ob_start();
    ?>
<div class="modal fade jns-newsletter-popup" id="jnsNewsletterPopup" tabindex="-1"
     aria-labelledby="jnsNewsletterPopupTitle" aria-hidden="true"
     data-jns-newsletter-delay="<?= $delay ?>"
     data-jns-newsletter-exit-intent="<?= $exitIntent ?>"
     data-jns-newsletter-close-days="<?= $closeDays ?>">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 overflow-hidden">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h3 fw-bold" id="jnsNewsletterPopupTitle"><?= jns_e($headline) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close newsletter signup"></button>
      </div>
      <div class="modal-body pt-2 pb-4">
        <?php if ($text !== '') { ?><p class="mb-3"><?= nl2br(jns_e($text)) ?></p><?php } ?>
        <form class="jns-newsletter-popup-form" method="post" action="<?= jns_e($action) ?>"
              aria-label="Newsletter signup">
          <label class="form-label fw-semibold" for="jnsNewsletterPopupEmail">Email address</label>
          <div class="d-grid d-sm-flex gap-2">
            <input id="jnsNewsletterPopupEmail" class="form-control form-control-lg" type="email"
                   name="email" placeholder="Email address" autocomplete="email" required>
            <div style="position:absolute;left:-5000px;" aria-hidden="true">
              <input type="text" name="website" tabindex="-1" value="" autocomplete="off">
            </div>
            <input type="hidden" name="source" value="homepage-popup">
            <button class="btn btn-primary btn-lg text-nowrap" type="submit"><?= jns_e($button) ?></button>
          </div>
          <p class="jns-newsletter-popup-msg small mt-3 mb-0" aria-live="polite"></p>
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
