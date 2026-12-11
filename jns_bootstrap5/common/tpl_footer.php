<?php
/** zenX footer. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (isset($flag_disable_footer) && $flag_disable_footer === true) return;
require_once $template->get_template_dir('jns_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/jns_helpers.php';
?>
<footer class="jns-footer mt-5">
  <div class="container-xl py-5">
    <div class="row g-4">
      <div class="col-12 col-md-4">
        <div class="jns-logo mb-2"><?= jns_tpl_logo_html('footer') ?></div>
        <?php $jns_addr = trim(jns_tpl_setting('JNS_TPL_HEADER_ADDRESS', '')); if ($jns_addr !== '') { ?><address class="mb-2"><?= jns_e($jns_addr) ?></address><?php } ?>
        <?php $jns_hours = trim(jns_tpl_setting('JNS_TPL_HEADER_HOURS', '')); if ($jns_hours !== '') { ?><p class="mb-1"><?= jns_e($jns_hours) ?></p><?php } ?>
        <p><?= jns_phone_link_html() ?><?php $jns_text_phone = trim(jns_tpl_setting('JNS_TPL_HEADER_TEXT_PHONE', '')); if ($jns_text_phone !== '') { ?><br>Text us @ <?= jns_e($jns_text_phone) ?><?php } ?></p>
      </div>
      <div class="col-6 col-md-2">
        <h2 class="h6 text-uppercase">Shop</h2>
        <ul class="list-unstyled jns-footer-links">
          <?php foreach (array_slice(jns_nav_items_visible(), 0, 4) as $jns_fc) { if ((int)$jns_fc[1] <= 0) continue; ?><li><a href="<?= jns_e(jns_category_url($jns_fc[1])) ?>"><?= jns_e($jns_fc[0]) ?></a></li><?php } ?>
          <li><a href="<?= zen_href_link('brands') ?>">Brands</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-3">
        <h2 class="h6 text-uppercase">Customer Service</h2>
        <ul class="list-unstyled jns-footer-links">
          <li><a href="<?= zen_href_link(FILENAME_ACCOUNT, '', 'SSL') ?>">My Account</a></li>
          <li><a href="<?= zen_href_link(FILENAME_SHOPPING_CART) ?>">My Cart</a></li>
          <li><a href="<?= zen_href_link(FILENAME_CONTACT_US) ?>">Contact Us</a></li>
          <li><a href="<?= zen_href_link(FILENAME_SHIPPING) ?>">Shipping &amp; Returns</a></li>
          <li><a href="<?= zen_href_link(FILENAME_PRIVACY) ?>">Privacy</a></li>
          <li><a href="<?= zen_href_link(FILENAME_CONDITIONS) ?>">Conditions</a></li>
        </ul>
      </div>
      <?php if (jns_tpl_enabled('JNS_TPL_NEWSLETTER_ENABLED', true)) { ?><div class="col-12 col-md-3">
        <h2 class="h6 text-uppercase">Get 5% Off</h2>
        <p class="small">Join the <?= jns_e(jns_store_name()) ?> newsletter for specials and new products.</p>
        <!-- JNS own newsletter signup; endpoint respects SEND_EMAILS. -->
        <form class="jns-newsletter-form" method="post" action="/jns-newsletter-signup.php" aria-label="Newsletter signup">
          <div class="d-flex gap-2">
            <label class="visually-hidden" for="jnsNewsletterEmail">Email address</label>
            <input id="jnsNewsletterEmail" class="form-control" type="email" name="email" placeholder="Email address" required>
            <div style="position:absolute;left:-5000px;" aria-hidden="true"><input type="text" name="website" tabindex="-1" value="" autocomplete="off"></div>
            <input type="hidden" name="source" value="footer">
            <button class="btn btn-primary" type="submit">Join</button>
          </div>
          <p class="jns-newsletter-msg small mt-2 mb-0" aria-live="polite"></p>
        </form>
        <script>
        (function () {
          var forms = document.querySelectorAll('.jns-newsletter-form');
          for (var i = 0; i < forms.length; i++) {
            forms[i].addEventListener('submit', function (ev) {
              ev.preventDefault();
              var form = ev.target, msg = form.querySelector('.jns-newsletter-msg'), btn = form.querySelector('button[type="submit"]');
              if (btn) btn.disabled = true;
              if (msg) msg.textContent = 'Signing you up...';
              fetch(form.action, {method: 'POST', body: new FormData(form),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (r) { return r.json(); })
                .then(function (data) { if (msg) msg.textContent = data.message; if (data.ok) { document.cookie = 'jns_newsletter_popup=subscribed; Max-Age=31536000; Path=/; SameSite=Lax' + (window.location.protocol === 'https:' ? '; Secure' : ''); form.reset(); } if (btn) btn.disabled = false; })
                .catch(function () { if (msg) msg.textContent = 'Something went wrong. Please call us at ' + (document.body.dataset.storePhone || 'the store') + '.'; if (btn) btn.disabled = false; });
            });
          }
        })();
        </script>
        <?php $jns_footer_message = jns_define_page_html(
            defined('FILENAME_DEFINE_JNS_FOOTER_MESSAGE') ? FILENAME_DEFINE_JNS_FOOTER_MESSAGE : 'define_jns_footer_message.php',
            'Questions? Call {phone}.'
        ); ?>
        <?php if ($jns_footer_message !== '') { ?><div class="small mt-2 text-white-50"><?= $jns_footer_message ?></div><?php } ?>
      </div><?php } ?>
    </div>
    <?php if (jns_tpl_enabled('JNS_TPL_MAP_ON_FOOTER', false)) echo jns_tpl_map_html(); ?>
    <hr class="border-secondary">
    <?php $jns_service_area = trim(jns_decode_entities(jns_tpl_setting('JNS_TPL_SERVICE_AREA_TEXT', ''))); if ($jns_service_area !== '') { ?><p class="small mb-1"><?= jns_e($jns_service_area) ?> <?= jns_phone_link_html() ?></p><?php } ?>
    <p class="small text-white-50 mb-0">&copy; <?= date('Y') ?> <?= jns_e(jns_store_name()) ?>.</p>
  </div>
</footer>
