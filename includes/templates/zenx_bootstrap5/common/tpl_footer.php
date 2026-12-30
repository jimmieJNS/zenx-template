<?php
/** zenX footer. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
if (isset($flag_disable_footer) && $flag_disable_footer === true) return;
require_once $template->get_template_dir('zenx_helpers.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/zenx_helpers.php';
?>
<footer class="zenx-footer mt-5">
  <div class="container-xl py-5">
    <div class="row g-4">
      <div class="col-12 col-md-4">
        <div class="zenx-logo mb-2"><?= zenx_tpl_logo_html('footer') ?></div>
        <?php $zenx_addr = trim(zenx_tpl_setting('ZENX_TPL_HEADER_ADDRESS', '')); if ($zenx_addr !== '') { ?><address class="mb-2"><?= zenx_e($zenx_addr) ?></address><?php } ?>
        <?php $zenx_hours = trim(zenx_tpl_setting('ZENX_TPL_HEADER_HOURS', '')); if ($zenx_hours !== '') { ?><p class="mb-1"><?= zenx_e($zenx_hours) ?></p><?php } ?>
        <?php $zenx_footer_phone = zenx_phone_link_html(); $zenx_text_phone = trim(zenx_tpl_setting('ZENX_TPL_HEADER_TEXT_PHONE', '')); if ($zenx_footer_phone !== '' || $zenx_text_phone !== '') { ?><p><?= $zenx_footer_phone ?><?php if ($zenx_text_phone !== '') { ?><?= $zenx_footer_phone !== '' ? '<br>' : '' ?>Text us @ <?= zenx_phone_link_html(null, $zenx_text_phone) ?><?php } ?></p><?php } ?>
      </div>
      <div class="col-6 col-md-2">
        <h2 class="h6 text-uppercase">Shop</h2>
        <ul class="list-unstyled zenx-footer-links">
          <?php foreach (array_slice(zenx_nav_items_visible(), 0, 4) as $zenx_fc) { if ((int)$zenx_fc[1] <= 0) continue; ?><li><a href="<?= zenx_url_e(zenx_category_url($zenx_fc[1])) ?>"><?= zenx_e($zenx_fc[0]) ?></a></li><?php } ?>
          <li><a href="<?= zen_href_link('brands') ?>">Brands</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-3">
        <h2 class="h6 text-uppercase">Customer Service</h2>
        <ul class="list-unstyled zenx-footer-links">
          <li><a href="<?= zen_href_link(FILENAME_ACCOUNT, '', 'SSL') ?>">My Account</a></li>
          <li><a href="<?= zen_href_link(FILENAME_SHOPPING_CART) ?>">My Cart</a></li>
          <li><a href="<?= zen_href_link(FILENAME_CONTACT_US) ?>">Contact Us</a></li>
          <li><a href="<?= zen_href_link(FILENAME_SHIPPING) ?>">Shipping &amp; Returns</a></li>
          <li><a href="<?= zen_href_link(FILENAME_PRIVACY) ?>">Privacy</a></li>
          <li><a href="<?= zen_href_link(FILENAME_CONDITIONS) ?>">Conditions</a></li>
        </ul>
      </div>
      <?php if (zenx_newsletter_footer_enabled()) { ?><div class="col-12 col-md-3">
        <h2 class="h6 text-uppercase">Newsletter</h2>
        <p class="small">Join the <?= zenx_e(zenx_store_name()) ?> newsletter for specials and new products.</p>
        <!-- zenX own newsletter signup; endpoint respects SEND_EMAILS. -->
        <form class="zenx-newsletter-form" method="post" action="/<?= zenx_e(zenx_newsletter_signup_file()) ?>" aria-label="Newsletter signup">
          <div class="d-flex gap-2">
            <label class="visually-hidden" for="zenxNewsletterEmail">Email address</label>
            <input id="zenxNewsletterEmail" class="form-control" type="email" name="email" placeholder="Email address" required>
            <div style="position:absolute;left:-5000px;" aria-hidden="true"><input type="text" name="website" tabindex="-1" value="" autocomplete="off"></div>
            <input type="hidden" name="source" value="footer">
            <button class="btn btn-primary" type="submit">Join</button>
          </div>
          <p class="zenx-newsletter-msg small mt-2 mb-0" aria-live="polite"></p>
        </form>
        <script>
        (function () {
          var forms = document.querySelectorAll('.zenx-newsletter-form');
          for (var i = 0; i < forms.length; i++) {
            forms[i].addEventListener('submit', function (ev) {
              ev.preventDefault();
              var form = ev.target, msg = form.querySelector('.zenx-newsletter-msg'), btn = form.querySelector('button[type="submit"]');
              if (btn) btn.disabled = true;
              if (msg) msg.textContent = 'Signing you up...';
              fetch(form.action, {method: 'POST', body: new FormData(form),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (r) { return r.json(); })
                .then(function (data) { if (msg) msg.textContent = data.message; if (data.ok) { document.cookie = 'zenx_newsletter_popup=subscribed; Max-Age=31536000; Path=/; SameSite=Lax' + (window.location.protocol === 'https:' ? '; Secure' : ''); form.reset(); } if (btn) btn.disabled = false; })
                .catch(function () { if (msg) msg.textContent = 'Something went wrong. Please call us at ' + (document.body.dataset.callUsPhone || 'the store') + '.'; if (btn) btn.disabled = false; });
            });
          }
        })();
        </script>
      </div><?php } ?>
    </div>
      <?php $zenx_footer_message = zenx_define_page_html(
          zenx_define_page_filename('FILENAME_DEFINE_ZENX_FOOTER_MESSAGE', 'define_zenx_footer_message.php'),
          'Questions? Call {phone}.'
      ); ?>
      <?php if ($zenx_footer_message !== '') { ?><div class="small mt-2 text-white-50"><?= $zenx_footer_message ?></div><?php } ?>
    <?php if (zenx_tpl_enabled('ZENX_TPL_MAP_ON_FOOTER', false)) echo zenx_tpl_map_html(); ?>
    <hr class="border-secondary">
    <?php $zenx_service_area = trim(zenx_decode_entities(zenx_tpl_setting('ZENX_TPL_SERVICE_AREA_TEXT', ''))); if ($zenx_service_area !== '') { ?><p class="small mb-1"><?= zenx_e($zenx_service_area) ?> <?= zenx_phone_link_html() ?></p><?php } ?>
    <p class="small text-white-50 mb-0">&copy; <?= date('Y') ?> <?= zenx_e(zenx_store_name()) ?>.</p>
  </div>
</footer>
