<script>
    function update_zone(theForm) {

        // if there is no zone_id field to update, or if it is hidden from display, then exit performing no updates
        if (!theForm || !theForm.elements["zone_id"]) return;
        if (theForm.zone_id.type == "hidden") return;

        // set initial values
        var SelectedCountry = theForm.zone_country_id.options[theForm.zone_country_id.selectedIndex].value;
        var SelectedZone = theForm.elements["zone_id"].value;

        // reset the array of pulldown options so it can be repopulated
        var NumState = theForm.zone_id.options.length;
        while(NumState > 0) {
            NumState = NumState - 1;
            theForm.zone_id.options[NumState] = null;
        }
        // build dynamic list of countries/zones for pulldown
        <?php echo zen_js_zone_list('SelectedCountry', 'theForm', 'zone_id'); ?>

        // if we had a value before reset, set it again
        if (SelectedZone != "") theForm.elements["zone_id"].value = SelectedZone;

    }

    function hideStateField(theForm) {
        theForm.state.disabled = true;
        theForm.state.className = 'hiddenField';
        theForm.state.setAttribute('className', 'hiddenField');
        document.getElementById("stateLabel").className = 'hiddenField';
        document.getElementById("stateLabel").setAttribute('className', 'hiddenField');
        if (document.getElementById("stText")) {
            document.getElementById("stText").className = 'hiddenField';
            document.getElementById("stText").setAttribute('className', 'hiddenField');
        }
        document.getElementById("stBreak").className = 'hiddenField';
        document.getElementById("stBreak").setAttribute('className', 'hiddenField');
    }

    function showStateField(theForm) {
        theForm.state.disabled = false;
        theForm.state.className = 'inputLabel visibleField form-control';
        theForm.state.setAttribute('className', 'visibleField');
        document.getElementById("stateLabel").className = 'inputLabel visibleField';
        document.getElementById("stateLabel").setAttribute('className', 'inputLabel visibleField');
        document.getElementById("stText").className = 'alert visibleField';
        document.getElementById("stText").setAttribute('className', 'alert visibleField');
        document.getElementById("stBreak").className = 'clearBoth visibleField';
        document.getElementById("stBreak").setAttribute('className', 'clearBoth visibleField');
    }

    update_zone(document.create_account);
    $(document).ready(function(){
        $("#customerNewSubmit").click(function() {
            var page = '';
// TODO - add client side validation
            var values = $('.needs-validation').serialize();
            doCreateAccount(values,page);
            return false;
        });

    });
</script>

<div class="row">
    <div class="col-12" id="addNewCustomer">
        <div id="addNewCustomerErrors"></div>
        <form name="create_account" class="needs-validation" novalidate >
            <?php
            if (ACCOUNT_COMPANY == 'true') {
                ?>
                <div class="form-group">
                    <label for="company"><?php echo CATEGORY_COMPANY; ?></label>
                    <?php echo zen_draw_input_field('company', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_company', '40') . ' id="company" class="form-control" placeholder="' . ENTRY_COMPANY_TEXT . '"'. (ACCOUNT_COMPANY == 'true' && (int)ENTRY_COMPANY_MIN_LENGTH != 0 ? ' required' : '')); ?>
                </div>
                <?php
            }
            ?>
            <div class="row g-2">
                <div class="form-group col-md-6">
                    <label for="firstname"><?php echo ENTRY_FIRST_NAME; ?></label>
                    <?php echo zen_draw_input_field('firstname', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_firstname', '40') . ' id="firstname" class="form-control"  placeholder="' . ENTRY_FIRST_NAME_TEXT . '"' . ((int)ENTRY_FIRST_NAME_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_FIRST_NAME_MIN_LENGTH.',}" required' : '')); ?>
                </div>
                <div class="form-group col-md-6">
                    <label for="lastname"><?php echo ENTRY_LAST_NAME; ?></label>
                    <?php echo zen_draw_input_field('lastname', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_lastname', '40') . ' id="lastname" class="form-control" placeholder="' . ENTRY_LAST_NAME_TEXT . '"'. ((int)ENTRY_LAST_NAME_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_LAST_NAME_MIN_LENGTH.',}" required' : '')); ?>
                </div>
            </div>
            <div class="form-group">
                <label for="street_address"><?php echo ENTRY_STREET_ADDRESS; ?></label>
                <?php echo zen_draw_input_field('street_address', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_street_address', '40') . ' id="street-address" class="form-control" placeholder="' . ENTRY_STREET_ADDRESS_TEXT . '"'. ((int)ENTRY_STREET_ADDRESS_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_STREET_ADDRESS_MIN_LENGTH.',}" required' : '')); ?>
            </div>
            <div class="form-group">
                <label for="suburb"><?php echo ENTRY_SUBURB; ?></label>
                <?php echo zen_draw_input_field('suburb', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_suburb', '40') . ' id="suburb" class="form-control" placeholder="' . ENTRY_SUBURB_TEXT . '"'); ?>
            </div>
            <div class="row g-2">
                <div class="form-group col-md-6">
                    <label for="city"><?php echo ENTRY_CITY; ?></label>
                    <?php echo zen_draw_input_field('city', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_city', '40') . ' id="city" class="form-control" placeholder="' . ENTRY_CITY_TEXT . '"'. ((int)ENTRY_CITY_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_CITY_MIN_LENGTH.',}" required' : '')); ?>
                </div>
                <div class="form-group col-md-6">
                    <label for="postcode"><?php echo ENTRY_POST_CODE; ?></label>
                    <?php echo zen_draw_input_field('postcode', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_postcode', '40') . ' id="postcode" class="form-control" placeholder="' . ENTRY_POST_CODE_TEXT . '"' . ((int)ENTRY_POSTCODE_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_POSTCODE_MIN_LENGTH.',}" required' : '')); ?>
                </div>
            </div>
            <div class="row g-2">
                <div class="form-group col-md-6">
                    <label for="inputState"><?php echo ENTRY_COUNTRY; ?></label>
                    <?php
                    $selected_country = SHOW_CREATE_ACCOUNT_DEFAULT_COUNTRY;
                    $flag_show_pulldown_states = (ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN == 'true') ? true : false;
                    echo zen_get_country_list('zone_country_id', $selected_country, 'id="country" class="form-control" ' . ($flag_show_pulldown_states == true ? 'onchange="update_zone(this.form);"' : '')) . (zen_not_null(ENTRY_COUNTRY_TEXT) ? '<span class="alert">' . ENTRY_COUNTRY_TEXT . '</span>': ''); ?>
                </div>
                <div class="form-group col-md-6">
                    <?php
                    if (ACCOUNT_STATE == 'true') {



                        $state_field_label = ($flag_show_pulldown_states) ? '' : ENTRY_STATE;
                        if ($flag_show_pulldown_states == true) {
                            ?>
                            <label class="inputLabel" for="stateZone" id="zoneLabel"><?php echo ENTRY_STATE; ?></label>
                            <?php
                            echo zen_draw_pull_down_menu('zone_id', zen_prepare_country_zones_pull_down($selected_country), $zone_id ?? '', 'id="stateZone" class="form-control" required');
                            if (zen_not_null(ENTRY_STATE_TEXT)) echo '&nbsp;<span class="alert">' . ENTRY_STATE_TEXT . '</span>';
                        }
                        ?>

                        <?php if ($flag_show_pulldown_states == true) { ?>
                            <br class="clearBoth" id="stBreak" />
                        <?php } ?>
                        <label class="inputLabel" for="state" id="stateLabel"><?php echo $state_field_label; ?></label>
                        <?php
                        echo zen_draw_input_field('state', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_state', '40') . ' id="state" class="form-control" placeholder="' . ENTRY_STATE_TEXT . '"');
//                        if ($flag_show_pulldown_states == false) {
//                            echo zen_draw_hidden_field('zone_id', $zone_name, ' ');
//                        }
                        ?>
                        <br class="clearBoth" />
                        <?php
                    }
                    ?>
                </div>
            </div>
            <div class="row g-2">
                <div class="form-group col-md-6">
                    <label for="email_address"><?php echo ENTRY_EMAIL_ADDRESS; ?></label>
                    <?php echo zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="email-address" class="form-control" placeholder="' . ENTRY_EMAIL_ADDRESS_TEXT . '"' . ((int)ENTRY_EMAIL_ADDRESS_MIN_LENGTH > 0 ? ' required' : ''), 'email'); ?>
                </div>
                <div class="form-group col-md-6">
                    <label for="telephone"><?php echo TABLE_HEADING_PHONE_FAX_DETAILS; ?></label>
                    <?php echo zen_draw_input_field('telephone', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_telephone', '40') . ' id="telephone" class="form-control" placeholder="' . ENTRY_TELEPHONE_NUMBER_TEXT . '"' . ((int)ENTRY_TELEPHONE_MIN_LENGTH > 0 ? ' pattern=".{'.ENTRY_TELEPHONE_MIN_LENGTH.',}" required' : ''), 'tel'); ?>
                </div>
            </div>
            <?php
            if (ACCOUNT_DOB == 'true') {
                ?>
                <div class="row g-2">
                    <label class="inputLabel" for="dob"><?php echo ENTRY_DATE_OF_BIRTH; ?></label>
                    <?php echo zen_draw_input_field('dob','', 'id="dob" class="form-control" placeholder="' . ENTRY_DATE_OF_BIRTH_TEXT . '"' . (ACCOUNT_DOB == 'true' && (int)ENTRY_DOB_MIN_LENGTH != 0 ? ' required' : '')); ?>
                </div>
                <?php
            }
            ?>
            <div class="float-end mt-3"><a href="#" class="controlButton loginButton" id="customerNewSubmit"><i class="fas fa-user-plus"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_NEW; ?></a></div>
            <div class="float-start mt-3"><a href="#" class="controlButton newCustomerButton" id="customerBackLogin"><i class="fas fa-user-tie"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_BACK_LOGIN; ?></a></div>
        </form>
    </div>
</div>
