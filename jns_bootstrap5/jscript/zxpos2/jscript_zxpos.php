<?php
// BOF ZX POS
?>
<script language="javascript" src="includes/general.js" type="text/javascript"></script>
<script src="includes/templates/jns_bootstrap5/jscript/zxpos2/jquery.chosen.min.js" type="text/javascript"></script>
<script src="includes/templates/jns_bootstrap5/jscript/zxpos2/jquery.scannerdetection.compatibility.js" type="text/javascript"></script>
<script src="includes/templates/jns_bootstrap5/jscript/zxpos2/jquery.scannerdetection.js" type="text/javascript"></script>
<script src="includes/templates/jns_bootstrap5/jscript/zxpos2/jquery.heartbeat.js" type="text/javascript"></script>

<?php $jns_fa_kit = defined('JNS_TPL_FONTAWESOME_KIT_ID') ? trim((string)JNS_TPL_FONTAWESOME_KIT_ID) : '';
if (preg_match('/^[A-Za-z0-9]+$/', $jns_fa_kit)) { ?>
<script src="https://kit.fontawesome.com/<?= htmlspecialchars($jns_fa_kit, ENT_QUOTES, 'UTF-8') ?>.js" crossorigin="anonymous"></script>
<?php } ?>

<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css"
      integrity="sha384-Vkoo8x4CGsO3+Hhxv8T/Q5PaXtkKtu6ug5TOeNV6gBiFeWPGFN9MuhOf23Q9Ifjh" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"
        integrity="sha384-Q6E9RHvbIyZFJoft+2mJbHaEWldlvI9IOYy5n3zV9zzTtmI3UksdQRVvoxMfooAo"
        crossorigin="anonymous"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"
        integrity="sha384-wfSDF2E50Y2D1uUdj0O3uMBJnjuUD4Ih7YwaYd1iqfktj0Uod8GCExl3Og8ifwB6"
        crossorigin="anonymous"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

<script language="javascript" type="text/javascript">
    var suggestionAjax = false;
    var timeoutID = false;
    var keywords = '';
    var page = 1;

    $(document).ready(function () {

        // Chosen setup
        var config = {
            '#customer_list': {width: "95%", search_contains: true}
        }
        for (var selector in config) {
            $(selector).chosen(config[selector]);
        }

        // display time
        DisplayCurrentTime();

        //$("#product_barcode_scaner").scannerDetection(); // Initialize with default options
        $("#product_barcode_scaner").scannerDetection({
            onComplete: false, // Callback after detection of a successfull scanning (scanned string in parameter)
            onError: false, // Callback after detection of a unsuccessfull scanning (scanned string in parameter)
            onReceive: false // Callback after receive a char (scanned char in parameter)
        }); // Initialize with an object that contains options

        $("#barcode_qty_input").on('click', '.decrease, .increase', function (e) {
            var $this = $(e.target),
                input = $this.parent().find('#product_qty'),
                v = $this.hasClass('decrease') ? input.val() - 1 : input.val() * 1 + 1,
                min = input.attr('data-min') ? input.attr('data-min') : 1,
                max = input.attr('data-max') ? input.attr('data-max') : false;
            if (v >= min) {
                if (!max == false && v > max) {
                    return false
                } else input.val(v);
            }
            e.preventDefault();
        });
        $("barcode_qty_input").on('change', '#product_qty', function (e) {
            var input = $(e.target),
                min = input.attr('data-min') ? input.attr('data-min') : 1,
                max = input.attr('data-max'),
                v = input.val();
            if (v > max) input.val(max);
            else if (v < min) input.val(min);
        });
        $(".barcodeButton, .searchButton").click(function () {
            $("#barcode_input,#search_input").toggle();
        });
        $(".listButton").click(function () {
            var catid = $(this).data("catid") || 0;
            getCategoriesList('cat', catid);
        });
        // BOF zenX 2026-12-10: POS breadcrumb — category crumbs reload via AJAX.
        $("#posBreadcrumb").on('click', '.pos-crumb-link', function (e) {
            e.preventDefault();
            getCategoriesList('cat', $(this).data('cat'));
        });
        // EOF zenX 2026-12-10 POS breadcrumb
        $(".lockScreen").click(function () {
            doLockScreen();
        });
        $(".uploadList").click(function () {
            doUploadList();
        });
        $('.buttonPutOnHold').on('click', function () {
            startHoldOrder();
        });
        $(".viewHold").click(function () {
            doViewHold();
        });
        $(".customPrice").click(function () {
            doCustomPrice();
        });
        $("#navButtons").on('click', '.customerViewButton', function (e) {
            getCustomerDetails();
        });
        $("#navButtons").on('click', '.customerBasketButton', function (e) {
            restoreCustomerCart();
        });
        $(".customerButton").on('click', function (e) {
            getCustomerList();
        });
        $("#mainButtons").on('click', '.buttonPayNow', function (e) {
            startCheckout();
        });
        $("#productList").on('click', '.product-grid', function (e) {
            if ($(this).data('product')) {
                e.preventDefault();
                var product_id = $(this).data('product');
                if ($(this).data('attribute')) {
                    doModal('attribute', product_id);
                    $("#empModal").on('shown.bs.modal', function () {
                        $("#modal_cart_qty").on("submit", function (e) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            var values = $(this).serialize();
                            addProductAttrToCart(values, 1);
                            $('#empModal').modal('hide');
                        });
                    });
                } else {
                    addProductToCart(product_id, 1);
                }
            } else {
                var type = $(this).attr("data-type");
                var value = $(this).attr("data-value");
                getCategoriesList(type, value);
            }
        });

        $("#productList").on('click', '.navSplitPagesLinks a', function (e) {
            e.preventDefault();
            var pageNum = ($(this).attr("href").match(/page=([0-9]+)/) !== null ? $(this).attr("href").match(/page=([0-9]+)/)[1] : 1);

            var type = $("#productList").attr("data-type");
            if (type == 'search') {
                var keywords = $("#productList").attr("data-search");
                doSearch(keywords, pageNum);
            } else {
                var value = $("#productList").attr("data-category");
                getProducts(value, pageNum);
            }
        });

        $('input#product_search').on('keyup keydown', updateCount);

        function updateCount() {
            if ($(this).val().length >= 3) doSearch();
        }

        $('#viewClearCart').on('click', function () {
            $.confirm({
                title: '<?php echo TEXT_POPUP_WARNING; ?>',
                content: '<?php echo TEXT_POPUP_WARNING_CLEAR_CART; ?>',
                buttons: {
                    confirm: {
                        text: '<?php echo TEXT_POPUP_CLEAR_CART; ?>',
                        btnClass: 'btn-blue',
                        keys: [
                            'enter'
                        ],
                        action: function () {
                            emptyCart();
                        }
                    },
                    cancel: {
                        text: '<?php echo TEXT_POPUP_CANCEL; ?>',
                        btnClass: 'btn-red',
                        keys: [
                            'esc'
                        ]
                    }
                }
            });
        });

        $('#viewPOSlogout').on('click', function (e) {
            e.preventDefault();
            $.confirm({
                title: '<?php echo TEXT_POPUP_WARNING; ?>',
                content: '<?php echo TEXT_POPUP_WARNING_POS_LOGOUT; ?>',
                buttons: {
                    confirm: {
                        text: '<?php echo TEXT_POPUP_POS_LOGOUT; ?>',
                        btnClass: 'btn-blue',
                        keys: [
                            'enter'
                        ],
                        action: function () {
                            posLogout();
                        }
                    },
                    cancel: {
                        text: '<?php echo TEXT_POPUP_CANCEL; ?>',
                        btnClass: 'btn-red',
                        keys: [
                            'esc'
                        ]
                    }
                }
            });
        });

        // $("#empModal").on('click', '#customerNew,#customerBackLogin', function(e) {
        //     $('#addNewCustomer,#loginPopupInstore,#existing_customer_div').toggleClass('view hide');
        //     return false;
        // });

        $("#empModal").on('click', '#customerNew', function (e) {

            $('#addNewCustomer').toggleClass('view');

            return false;
        });


        $("#empModal").on('click', '#checkoutExistingCustomer', function (e) {
            $('#selectExisting').toggleClass('view');
            $('#addNewCustomer').removeClass('view');
            $('#checkoutNewCustomer').removeClass('active');
            $(this).toggleClass('active');
            return false;
        });

        $("#empModal").on('click', '#checkoutNewCustomer', function (e) {
            $('#addNewCustomer').toggleClass('view');
            $('#selectExisting').removeClass('view');
            $('#checkoutExistingCustomer').removeClass('active');
            $(this).toggleClass('active');
            return false;
        });

        $("#empModal").on('click', '#checkoutMainButton', function (e) {
            e.preventDefault();
            $("#checkoutMainButton").hide();
            $(".loadingGif").show();
            var values = $("#mainCheckoutForm").serialize();
            processCheckout(values);
        });

        $("#empModal").on('click', '#screenUnlock', function (e) {
            e.preventDefault();
            var value = $("#screenLockPassword").val();
            doUnlockScreen(value);
        });

        $("#empModal").on('click', '#holdCartButton', function (e) {
            e.preventDefault();
            var value = $("#holdCartComment").val();
            doHoldOrder(value);
        });

        $("#empModal").on('click', '.buttonRestoreHold', function (e) {
            e.preventDefault();
            value = $(this).data('value');
            doRestoreHold(value);
        });

        $("#empModal").on('click', '#processCSV', function (e) {
            e.preventDefault();
            var fd = new FormData();
            var files = $('#file')[0].files[0];
            var identifier = $('#fileIdentifier').val();
            var first_row = $('#first_row').val();
            fd.append('file', files);
            fd.append('identifier', identifier);
            fd.append('first_row', first_row);
            fd.append('securityToken', '<?php echo $_SESSION['securityToken']; ?>');

            // AJAX request
            $.ajax({
                url: 'ajax.php?act=ajaxAjaxCart&method=uploadCsv',
                type: 'post',
                dataType: 'json',
                processData: false,
                contentType: false,
                data: fd,
                success: function (res) {
                    if (res.result_success == true) {
                        $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                        $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                        $('#empModal').modal('hide');
                    } else {
                        alert('file not uploaded');
                    }
                }
            });
        });

        $("#empModal").on('click', '#customPriceButton', function (e) {
            e.preventDefault();
            var value = $("#custom_price").val();
            var pid = $("#custom_price_pid").val();
            doCustomPrice(value, pid);
        });
        $("#empModal").on('click', '#customPriceResetButton', function (e) {
            e.preventDefault();
            var pid = $("#custom_price_pid").val();
            doCustomPriceReset(pid);
        });

        <?php
        // prevent screen unlock with page refresh
        if (isset($_SESSION['zx_lock_screen'])) {
            echo 'doLockScreen()';
        }
        ?>

        $('#empModal').on('hidden.bs.modal', function () {
            $(this).removeData('bs.modal');
        });

        initTooltip();

        resetBarcodeInputs();

        getCategoriesList();

    });

    function DisplayCurrentTime() {
        var dt = new Date();
        var refresh = 1000; //Refresh rate 1000 milli sec means 1 sec
        var cDate = (dt.getMonth() + 1) + "/" + dt.getDate() + "/" + dt.getFullYear();
        document.getElementById('cTime').innerHTML = cDate + " – " + dt.toLocaleTimeString();
        window.setTimeout('DisplayCurrentTime()', refresh);
    }

    function bc_quantity_keypress(product_id) {
        //cart_quantity_2
        var ele = "cart_quantity_" + product_id.toString();

        //if (e.keyCode == "13") {

        if (parseInt($("#" + ele).val()) <= 0) {
            alert("The product quantity must be greater than 0");
            return false;
        } else {
            bc_update_product_cart(product_id.toString());
            return false;
        }
        // }
    }

    function bc_del_product_cart(product_id) {
        delProductCart(product_id);
    }

    function bc_update_product_cart(product_id) {
        //alert(product_id);
        //var qty = $("#cart_quantity_"+product_id.toString()).val();
        var qty = $("input[name='cart_quantity_" + product_id.toString() + "']").val();
        updateProductCart(product_id.toString(), qty);
    }

    function resetBarcodeInputs() {
        $("#product_barcode_scaner").val('');
        $("#product_model").val('');
        $("#product_qty").val('1');
        $("#product_barcode_scaner").focus();

    }

    function useEnterKey(e) {
        var ev = e || window.event;
        var key = ev ? (ev.keyCode || ev.which) : 0;
        if (key == 13) {
            lookupProductByBarcodeManually();
            if (ev && ev.preventDefault) ev.preventDefault();
        }
    }

    function lookupProductByBarcode(product_barcode) {
        if ($.trim(product_barcode) != '') {
            var proQty = $("#product_qty").val();
            $.ajax({
                //url: '<?php echo zen_href_link('ajax.php', '', 'SSL', true, false, true); ?>',
                url: 'ajax.php?act=ajaxZxpos&method=lookupProductBarcode',
                type: "POST",
                dataType: 'json',
                data: 'product_barcode=' + product_barcode + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
                success: function (res) {
                    if (res.result_success == true) {
                        if (typeof res.result_content == 'object') {
                            var datavalues = $.param(res.result_content);
                            addProductAttrToCart(datavalues, proQty);
                        } else {
                            addProductToCart(res.result_content, proQty);
                        }
                    } else {
                        alert(res.result_content);
                        $("#product_model").val('');
                    }

                },
                complete: function (res) {
                    // ajax loading
                    resetBarcodeInputs();
                }
            });
        }
    }

    function lookupProductByModel(product_model) {
        if ($.trim(product_model) != '') {
            var proQty = $("#product_qty").val();
            $.ajax({
                url: 'ajax.php?act=ajaxZxpos&method=lookupProductModel',
                type: "POST",
                dataType: 'json',
                data: 'product_model=' + product_model + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
                success: function (res) {
                    if (res.result_success == true) {
                        addProductToCart(res.result_content, proQty);
                    } else {
                        alert(res.result_content);
                        $("#product_model").val('');
                    }

                },
                complete: function (res) {
                    // ajax loading
                    resetBarcodeInputs();
                }
            });
        }
    }

    function addProductToCart(proId, qty) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=addProductToCart',
            type: "POST",
            dataType: 'json',
            data: 'proId=' + proId + "&qty=" + qty + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                }
            },
            complete: function (res) {

            }
        });
    }

    function addProductAttrToCart(proAttr, qty) {
        $.ajax({
            url: 'ajax.php?act=ajaxZxpos&method=addProductAttrToCart&qty=' + qty + '&securityToken=<?php echo $_SESSION['securityToken'];?>',
            type: "POST",
            dataType: 'json',
            data: proAttr,
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                }
            },
            complete: function (res) {

            },
            error: function (xhr, status, error) {
                var err = eval("(" + xhr.responseText + ")");
                alert(err.Message);
            }
        });
    }

    function updateProductCart(proId, qty) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=updateProductCart',
            type: "POST",
            dataType: 'json',
            data: 'proId=' + proId + "&qty=" + qty + '&securityToken=<?php echo $_SESSION['securityToken'];?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                }
            },
            complete: function (res) {

            }
        });
    }

    function delProductCart(proId) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=delProductCart',
            type: "POST",
            dataType: 'json',
            data: 'proId=' + proId + "&securityToken=<?php echo $_SESSION['securityToken']; ?>",
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                }
            },
            complete: function (res) {

            }
        });
    }

    function lookupProductByBarcodeManually() {
        var product_barcode = $("#product_barcode_scaner").val();
        lookupProductByBarcode(product_barcode);
    }

    function setDiscount(value) {
        if (!value) {
            var value = $("#discount").val();
            var discount_type = $("#discount-type").val();
            var submit = 'discount=' + value + '&discount_type=' + discount_type;
        } else {
            var submit = 'discount=' + value;
        }
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=discount',
            type: "POST",
            dataType: 'json',
            data: submit + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);

                }
            },
            complete: function (res) {
                $("#discount").val('');
            }
        });
        return false;
    }

    function setCoupon(value) {
        if (!value) var value = $("#coupon").val();

        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=coupon',
            type: "POST",
            dataType: 'json',
            data: 'coupon_code=' + value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                } else {
                    $("#couponMessage").html(res.result_content);
                }
            },
            complete: function (res) {
                $("#discount").val('');
            }
        });
        return false;
    }

    function getCategoriesList(type, value) {
        if (!type) var type = 'cat';
        if (!value) var value = 0;
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=getCategories',
            type: "POST",
            dataType: 'json',
            data: 'category_id=' + value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#productList").html(res.result_content);
                    $("#productList").attr('data-category', value);
                    $("#productList").attr('data-type', '');
                    $("#productList").attr('data-search', '');
                    if (res.result_breadcrumb) { $("#posBreadcrumb").html(res.result_breadcrumb); }
                } else {
                    alert(res.result_content);
                    $("#product_model").val('');
                }
            },
            complete: function (res) {
                // ajax loading
                resetBarcodeInputs();
            }
        });

    }

    function getProducts(cat, page) {
        if (!cat) var cat = $("#productList").attr("data-category");
        if (!page) var value = 1;
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=getProducts',
            type: "POST",
            dataType: 'json',
            data: 'category_id=' + cat + '' + '&page=' + page + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#productList").html(res.result_content);
                    $("#productList").attr('data-type', '');
                    $("#productList").attr('data-search', '');
                    if (res.result_breadcrumb) { $("#posBreadcrumb").html(res.result_breadcrumb); }
                } else {
                    alert(res.result_content);
                    $("#product_model").val('');
                }
            },
            complete: function (res) {
                // ajax loading
                resetBarcodeInputs();
            }
        });
    }

    function doSearch(keywords, page) {
        if (!keywords) var keywords = $("#product_search").val();
        if (!page) var page = 1;
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=searchProducts',
            type: "POST",
            dataType: 'json',
            data: 'keyword=' + keywords + '&page=' + page + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#productList").html(res.result_content);
                    $("#productList").attr('data-type', 'search');
                    $("#productList").attr('data-search', keywords);
                    if (res.result_breadcrumb) { $("#posBreadcrumb").html(res.result_breadcrumb); }
                } else {
                    alert(res.result_content);
                    $("#product_model").val('');
                }
            },
            complete: function (res) {
                // ajax loading
                resetBarcodeInputs();
            }
        });
    }

    function emptyCart() {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=emptyCart',
            type: 'post',
            dataType: 'json',
            data: 'securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);

                }
            },
        });
    }

    function posLogout() {
        $.ajax({
            url: 'ajax.php?act=ajaxZxpos&method=posLogout',
            type: 'post',
            dataType: 'json',
            data: 'securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                        window.location.replace("<?php echo zen_href_link(FILENAME_DEFAULT); ?>");
                }
            },
        });
    }

    function doModal(type, id) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=doModal',
            type: 'post',
            dataType: 'json',
            data: 'modalType=' + type + '&id=' + id + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#empModal").removeData('bs.modal');
                    $('.modal-title').html(res.result_content.modalTitle);
                    $('.modal-body').html(res.result_content.modalBody);
                    // Display Modal
                    if (id == 'lock_screen') {
                        $('#empModal').modal({backdrop: 'static', keyboard: false}, 'show');
                        $('.modal-footer').hide();
                        $('button.close').hide();
                    } else {
                        $('.modal-footer').show();
                        $('button.close').show();
                        $('#empModal').modal('show');
                    }
                }
            },
        });
    }

    function getCustomerList() {
        doModal('customer_login', '');
        $("#empModal").on('shown.bs.modal', function (e) {
            var config = {
                '#customer_list': {width: "95%", search_contains: true}
            }
            for (var selector in config) {
                $(selector).chosen(config[selector]);
            }
            $('#customerLogin').click(function () {
                var email_address = $("#customer_list").val();
                doLogin(email_address);
                return false;
            });
            $('#guestLogin').click(function () {
                doLogin('<?php echo ZX_POS_GUEST_LOGIN_EMAIL;?>');
                return false;
            });

        });
    }

    function doLogin(email_address, page) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=doLogin',
            type: 'post',
            dataType: 'json',
            data: 'email_address=' + email_address + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#userButton").html(res.result_content);
                    if (!page) {
                        $('#empModal').modal('hide');
                    } else {
                        $('#selectExisting').removeClass('view');
                        $('#checkoutPopupButtons').html('<div class="col-12 text-center mt-2"><a href="#" class="controlButton checkoutMainButton" id="checkoutMainButton"><i class="fas fa-bolt"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_EXISTING_CHECKOUT; ?></a><span class="loadingGif" style="display: none;"><img src="images/loading-zxpos.gif"></span></div>')
                    }
                    initTooltip();
                } else {
                    $("#loginPopupError").html(res.result_content);
                }
            },
        });
    }

    function getCustomerDetails() {
        doModal('customer_details', '');
    }

    function doCreateAccount(values, page) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=doCreateAccount',
            type: 'post',
            dataType: 'json',
            data: values,
            success: function (res) {
                if (res.result_success == true) {
                    $("#userButton").html(res.result_content);
                    if (!page) {
                        $('#empModal').modal('hide');
                    } else {
                        $('#addNewCustomer').attr('style', 'display:none !important');
                        $('#checkoutPopupButtons').html('<div class="col-12 text-center mt-2"><a href="#" class="controlButton checkoutMainButton" id="checkoutMainButton"><i class="fas fa-bolt"></i> <?php echo TEXT_MODAL_BUTTON_CUSTOMER_EXISTING_CHECKOUT; ?></a><span class="loadingGif" style="display: none;"><img src="images/loading-zxpos.gif"></span></div>')
                    }
                } else {
                    $("#addNewCustomerErrors").html(res.result_content);
                }
            },
        });
    }

    function startCheckout() {
        doModal('start_checkout', '');
        $("#empModal").on('shown.bs.modal', function () {

            $('#checkoutExistingCustomerLogin').click(function () {
                var email_address = $("#customer_list").val();
                doLogin(email_address, 'checkout');
                return false;
            });
            $('#checkoutGuest').click(function () {
                doLogin('<?php echo ZX_POS_GUEST_LOGIN_EMAIL;?>', 'checkout');
                return false;
            });
        });
    }

    function processCheckout(values) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=processCheckout',
            type: 'post',
            dataType: 'json',
            data: values,
            success: function (res) {
                if (res.result_success == true) {
                    $('.modal-title').html('Congrats!');
                    $('.modal-body').html(res.result_content);
                    $("#empModal").on('hide.bs.modal', function () {
                        window.location.replace("<?php echo zen_href_link(FILENAME_LOGOFF); ?>");
                    });
                }
            },
        });
    }

    function doLockScreen() {
        doModal('lock_screen', 'lock_screen');
    }

    function doUnlockScreen(value) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=unlockScreen',
            type: 'post',
            dataType: 'json',
            data: 'token=' + value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $('#empModal').modal('hide');
                } else {
                    $("#screenUnlock").addClass('shake-slow shake-constant');
                    setTimeout(function () {
                        $("#screenUnlock").removeClass('shake-slow shake-constant');
                    }, 1500);
                }
            },
        });
    }

    function startHoldOrder() {
        doModal('hold_order');
    }

    function doHoldOrder(value) {
        var comment = value;
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=holdOrder',
            type: 'post',
            dataType: 'json',
            data: 'comment=' + value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                    $('#empModal').modal('hide');
                } else {
                    alert('Would you mind adding something to cart before we can hold it?')
                }
            },
        });
    }

    function doViewHold() {
        doModal('view_on_hold', '');
    }

    function doRestoreHold(value) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=loadFromHold',
            type: 'post',
            dataType: 'json',
            data: 'restore_id=' + value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                    $('#empModal').modal('hide');
                } else {
                    alert('Whoops. Something went wrong. That\'s all I know...');
                }
            },
        });
    }


    function doUploadList() {
        doModal('upload_list', '');
    }

    function init_new_customer(page) {
        // update_zone(document.create_account);
        // $("#customerNewSubmit").click(function() {
        //     // TODO - add client side validation
        //     var values = $('.needs-validation').serialize();
        //     doCreateAccount(values,page);
        //     return false;
        // });
    }

    function initTooltip() {
        $(function () {
            $('[data-toggle="tooltip"]').tooltip()
        })
    }

    function custom_price(product_id) {
        doModal('custom_price', product_id);
    }

    function doCustomPrice(value, pid) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=customPrice',
            type: 'post',
            dataType: 'json',
            data: 'products_id=' + pid + '&value='+value + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                    $('#empModal').modal('hide');
                } else {
                    alert('There was an error setting the new price. Please try again or refresh the page.')
                }
            },
        });
    }

    function doCustomPriceReset(pid) {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=customPriceReset',
            type: 'post',
            dataType: 'json',
            data: 'products_id=' + pid + '&securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                    $('#empModal').modal('hide');
                } else {
                    alert('There was an error resetting the price. Please try again or refresh the page.')
                }
            },
        });
    }

    function restoreCustomerCart() {
        $.ajax({
             url: 'ajax.php?act=ajaxZxpos&method=restoreCustomerCart',
            type: 'post',
            dataType: 'json',
            data: 'securityToken=<?php echo $_SESSION['securityToken']; ?>',
            success: function (res) {
                if (res.result_success == true) {
                    $("#cartContentsDisplay").html(res.result_content.cartContentsDisplay);
                    $("#barcodeCartDetails").html(res.result_content.cartTotalsDisplay);
                } else {
                    alert('There was an error restoring the cart. Please try again or refresh the page.')
                }
            },
        });
    }

</script>


<script language="javascript" type="text/javascript"><!--
    function popupWindow(url) {
        window.open(url, 'popupWindow', 'toolbar=no,location=no,directories=no,status=no,menubar=no,scrollbars=yes,resizable=yes,copyhistory=no,width=550,height=550,screenX=150,screenY=100,top=100,left=150')
    }

    //--></script>
<script language="javascript" type="text/javascript"><!--
    function session_win() {
        window.open("<?php echo zen_href_link(FILENAME_INFO_SHOPPING_CART); ?>", "info_shopping_cart", "height=460,width=430,toolbar=no,statusbar=no,scrollbars=yes").focus();
    }

    //--></script>
<?php
// EOF ZX POS
?>
