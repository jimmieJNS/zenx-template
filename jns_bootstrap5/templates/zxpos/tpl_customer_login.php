
<div class="row">
    <div id="loginPopupInstore" class="col-4 view">
        <div class="mb-3"><a href="#" class="controlButton guestButton" id="guestLogin"><i class="fas fa-user-secret"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_INSTORE; ?></a></div>
        <div><a href="#" class="controlButton newCustomerButton" id="customerNew"><i class="fas fa-user-plus"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_NEW; ?></a></div>
    </div>
    <div id="existing_customer_div" class="col-8 view">
        <?php echo zen_draw_form('existing_customer_form', zen_href_link(FILENAME_LOGIN, 'action=process', 'SSL'), 'post', 'id="existing_customer_form"'); ?>
        <div>
            <span>Customer Lookup</span><br/>
            <span><?php echo zen_draw_pull_down_menu('email_address', zen_bc_customer_lookup(), '', 'id="customer_list" data-placeholder="'. TEXT_MODAL_CUSTOMER_LOOKUP_PLACEHOLDER.'" '); ?></span>
        </div>
        <div style="text-align:center;">
            <a href="#" class="controlButton loginButton mt-3" id="customerLogin"><i class="fas fa-bolt"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_LOGIN; ?></a>
        </div>
        <div id="loginPopupError"></div>
        </form>
    </div>
</div>

<?php require_once($template->get_template_dir('/tpl_customer_create_account.php', DIR_WS_TEMPLATE, $current_page_base, 'templates/zxpos') . '/tpl_customer_create_account.php'); ?>