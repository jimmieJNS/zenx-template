<?php
/** zenX contact form: labels above full-width inputs, required
 *  marks in the label, reCAPTCHA slot under Message and before submit.
 *  Based on Zen Cart template_default tpl_contact_us_default.php (GPL-2.0). */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn" id="contactUsDefault">
<?php echo zen_draw_form('contact_us', zen_href_link(FILENAME_CONTACT_US, 'action=send', 'SSL')); ?>
<?php // Store address/phone shown once in the Visit Us map section (tpl_main_page.php). ?>
<?php if (isset($_GET['action']) && ($_GET['action'] == 'success')) { ?>
<div class="mainContent success"><?php echo TEXT_SUCCESS; ?></div>
<div class="buttonRow"><?php echo zen_back_link() . zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) . '</a>'; ?></div>
<?php } else { ?>
<?php if (DEFINE_CONTACT_US_STATUS >= '1' and DEFINE_CONTACT_US_STATUS <= '2') { ?>
<div id="contactUsNoticeContent" class="content">
<?php require($define_page); ?>
</div>
<?php } ?>
<?php if ($messageStack->size('contact') > 0) echo $messageStack->output('contact'); ?>
<fieldset id="contactUsForm">
<legend><?php echo HEADING_TITLE; ?></legend>
<div class="alert forward"><?php echo FORM_REQUIRED_INFORMATION; ?></div>
<?php if (CONTACT_US_LIST !== '') { ?>
<div class="mb-3">
<label class="inputLabel form-label" for="send-to"><?php echo SEND_TO_TEXT; ?> <span class="text-danger" aria-hidden="true">*</span></label>
<?php echo zen_draw_pull_down_menu('send_to', $send_to_array, $send_to_default, 'id="send-to" class="form-select" required'); ?>
</div>
<?php } ?>
<div class="mb-3">
<label class="inputLabel form-label" for="contactname"><?php echo ENTRY_NAME; ?> <span class="text-danger" aria-hidden="true">*</span></label>
<?php echo zen_draw_input_field('contactname', $name, 'id="contactname" class="form-control" autocomplete="name" required'); ?>
</div>
<div class="mb-3">
<label class="inputLabel form-label" for="email-address"><?php echo ENTRY_EMAIL; ?> <span class="text-danger" aria-hidden="true">*</span></label>
<?php echo zen_draw_input_field('email', $email_address, 'id="email-address" class="form-control" autocomplete="email" required', 'email'); ?>
</div>
<div class="mb-3">
<label class="inputLabel form-label" for="telephone"><?php echo ENTRY_TELEPHONE_NUMBER; ?></label>
<?php echo zen_draw_input_field('telephone', $telephone, 'id="telephone" class="form-control" autocomplete="tel"', 'tel'); ?>
</div>
<div class="mb-3">
<label class="inputLabel form-label" for="enquiry"><?php echo ENTRY_ENQUIRY; ?> <span class="text-danger" aria-hidden="true">*</span></label>
<?php echo zen_draw_textarea_field('enquiry', '30', '7', $enquiry, 'id="enquiry" class="form-control" required'); ?>
</div>
<?php echo zen_draw_input_field($antiSpamFieldName, '', 'size="40" id="CUAS" style="visibility:hidden; display:none;" autocomplete="off"'); ?>
<div id="zenxRecaptchaSlot" class="zenx-recaptcha-wrap"></div>
</fieldset>
<div class="zenx-contact-actions">
<div class="buttonRow back"><?php echo zen_back_link() . zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) . '</a>'; ?></div>
<div class="buttonRow forward"><?php echo zen_image_submit(BUTTON_IMAGE_SEND, BUTTON_SEND_ALT); ?></div>
</div>
<?php } ?>
</form>
</div>
