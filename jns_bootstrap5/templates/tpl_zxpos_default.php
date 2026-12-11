<?php
/**
 * // BOF ZX POS
 * Page Template
 *
 * Loaded automatically by index.php?main_page=zxpos.<br />
 * Displays POS page contents
 *
 * @package templateSystem
 * @version $Id: tpl_zxpos_default.php 158 2020-03-26 16:32:39Z ZenExpert $
 */
?>
    <div class="row">
        <div class="col-md-12 posHeaderRow">
            <div class="float-end"><?php echo $_SESSION['POSstaff']; ?> - <a href="#" class="posLogout" id="viewPOSlogout">LogOut</a></div>
            <div id="currentTime" class="float-end">
                <form id="form1" runat="server">
                    <asp:Label ID="cTime" runat="server" ClientIDMode="Static" BackColor="#ffff00" Font-Bold="true"/>
                </form>
            </div>

        </div>
    </div>

    <div class="row">
        <div class="col-lg-12 col-12 barcodeRow">
            <div id="scanbarcodecart" class="row">
                <div id="homeButton" class="col-lg-1 col-md-2 d-none d-md-block text-center"><a href="<?php echo zen_href_link(FILENAME_DEFAULT, '', $request_type); ?>" target="_blank" rel="noopener" class="listButtonsNav" title="Main site — opens in a new tab"><i class="fas fa-home"></i></a></div>
                <!-- BOF Input field for scaning product /-->
                <div id="barcode_qty_input" class="bc_cartQuantity col-lg-2 col-md-5 col-sm-4 col-12"><input type="button" value="-" class="decrease"><input size="4" type="text" name="product_qty"
                                                                            value="1" id="product_qty" placeholder="QTY"
                                                                            data-min="1" data-max="1000"/><input
                            type="button" value="+" class="increase"></div>
                <div id="barcode_input" class="bc_cartProductDisplay col-lg-6 col-md-5 col-sm-8 col-12"><?php echo NAV_BUTTON_BARCODE; ?><input type="text"
                                                                                                           size="36"
                                                                                                           name="barcode_scaner"
                                                                                                           value=""
                                                                                                           autocomplete="off"
                                                                                                           id="product_barcode_scaner"
                                                                                                           onkeypress="useEnterKey()"
                                                                                                           placeholder="Barcode"
                                                                                                           autofocus/>
                    <?php echo NAV_BUTTON_UPLOAD_LIST; ?>

                </div>
                <div id="search_input" class="bc_cartProductDisplay col-lg-6 col-md-12 col-sm-8 col-12"
                     style="display:none"><?php echo NAV_BUTTON_SEARCH; ?><input type="text" size="36" name="product_search"
                                                                        value="" autocomplete="off" id="product_search"
                                                                        onsubmit="doSearch()"
                                                                        placeholder="Search products..."/></div>
                <div id="navButtons" class="col-lg-3 col-md-12 col-sm-12 col-12">
                    <ul class="list-inline">

                        <li id="lockScreen" class="float-end"><?php echo NAV_BUTTON_LOCK_SCREEN; ?></li>
                        <li id="userButton" class="list-inline-item float-end">
                    <?php if(!zen_is_logged_in()) { ?>
                        <?php echo NAV_BUTTON_LOGIN; ?>
                    <?php } else { ?>
                        <?php echo NAV_BUTTON_LOGOFF; ?>
                        <?php
                        if(zx_customer_cart_exists()) echo NAV_BUTTON_CUSTOMER_BASKET;
                        ?>
                        <?php echo NAV_BUTTON_CUSTOMER_DETAILS; ?>
                    <?php } ?>
                        </li>

                        <li id="viewHold" class="float-end"><?php echo NAV_BUTTON_VIEW_HOLD; ?></li>

                        <?php if(ZX_POS_FAVORITE_CATEGORY_ID != 0) { ?>
                        <li class="list-inline-item float-end"><?php echo NAV_BUTTON_CATEGORIES_HOME; ?></li>
                        <?php } ?>
                    </ul>
                </div>

            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <nav id="posBreadcrumb" class="pos-breadcrumb" aria-label="POS navigation"><a href="<?php echo zen_href_link(FILENAME_DEFAULT, '', $request_type); ?>" target="_blank" rel="noopener" title="Main site — opens in a new tab">Main Site</a><span class="pos-crumb-sep"> &rsaquo; </span><span class="pos-crumb-current">All Categories</span></nav>
        </div>
    </div>

    <div class="row">
        <div id="productNav" class="col-lg-6 col-12">
            <div id="productList">

            </div>
        </div>
        <div id="cartNav" class="col-lg-6 col-12">
            <div id="cartContent">
                <?php echo zen_draw_form('cart_quantity', zen_href_link(FILENAME_ZXPOS, '', $request_type), 'post'); ?>

                <table border="0" width="100%" cellspacing="0" cellpadding="0" id="cartContentsDisplay">
                    <tr class="productHeadings">
                        <td width="40%">Product</td>
                        <td width="20%">Price</td>
                        <td width="10%">Qty</td>
                        <td width="12%">Action</td>
                        <td width="10%">Subtotal</td>
                        <td width="8%">Remove</td>
                    </tr>
                    <!-- Loop through all products /-->
                    <?php
                    foreach ($productArray as $product) {
                        ?>
                        <tr class="bc_rows">

                            <td class="bc_cartProductDisplay" width="40%">
                                <a href="<?php echo $product['linkProductsName']; ?>"><span id="cartImage"
                                                                                            class="back"><?php echo $product['productsImage']; ?></span><span
                                            id="cartProdTitle"><?php echo $product['productsName'] . '<span class="alert bold">' . $product['flagStockCheck'] . '</span>'; ?></span></a>
                                <br class="clearBoth"/>

                                <?php
                                echo $product['attributeHiddenField'];
                                if (isset($product['attributes']) && is_array($product['attributes'])) {
                                    echo '<div class="cartAttribsList">';
                                    echo '<ul>';
                                    reset($product['attributes']);
                                    foreach ($product['attributes'] as $option => $value) {
                                        ?>
                                        <li><?php echo $value['products_options_name'] . TEXT_OPTION_DIVIDER . nl2br($value['products_options_values_name']); ?></li>
                                        <?php
                                    }
                                    echo '</ul>';
                                    echo '</div>';
                                }
                                ?>
                            </td>
                            <td class="bc_cartUnitDisplay" width="10%">
                                <?php
                                $flag_custom_price = false;
                                $custom_price = '';
                                if(isset($_SESSION['custom_price'])) {
                                    foreach($_SESSION['custom_price'] as $prod) {
                                        if($prod['products_id'] == (int)$product['id']) {
                                            $flag_custom_price = true;
                                        }
                                    }
                                }
                                echo '<i class="fa fa-'.($flag_custom_price ? 'user-check' : 'edit').'" onclick="custom_price(\'' . $product['id'] . '\')"></i> ' . ($flag_custom_price ? $product['custom_price'] .'<br><span class="normalprice">'.$product['productsPriceEach'] . '</span>' : $product['productsPriceEach']); ?>
                            </td>
                            <td class="bc_cartQuantity" width="10%">
                                <?php
                                /*
                                  if ($product['flagShowFixedQuantity']) {
                                  echo $product['showFixedQuantityAmount'] . '<br /><span class="alert bold">' . $product['flagStockCheck'] . '</span><br /><br />' . $product['showMinUnits'];
                                  } else {
                                  echo $product['quantityField'] . '<br /><span class="alert bold">' . $product['flagStockCheck'] . '</span><br /><br />' . $product['showMinUnits'];
                                  }
                                 */

                                echo zen_draw_input_field('cart_quantity_' . $product['id'], $product['quantity'], 'id="cart_quantity_' . $product['id'] . '" size="4" onkeypress=" if (event.keyCode==13) {bc_quantity_keypress(\'' . $product['id'] . '\');  event.preventDefault();} "');
                                ?>
                            </td>

                            <td class="bc_cartQuantityUpdate" width="12%">
                                <?php
                                echo '<i class="fa fa-refresh" id="update_' . $product['id'] . '" onclick="bc_update_product_cart(\'' . $product['id'] . '\')" ></i>';
                                ?>
                            </td>


                            <td class="bc_cartTotalDisplay" width="20%"><?php echo $product['productsPrice']; ?></td>
                            <td class="bc_cartRemoveItemDisplay" width="8%">
                                <?php
                                if ($product['buttonDelete']) {

                                    echo '<i class="fa fa-remove" id="del_' . $product['id'] . '"  onclick="bc_del_product_cart(\'' . $product['id'] . '\')" ></i>';
                                    ?>
                                    <!--a href="<?php echo zen_href_link(FILENAME_ZXPOS, 'action=remove_product&product_id=' . $product['id']); ?>"><?php echo zen_image($template->get_template_dir(ICON_IMAGE_TRASH, DIR_WS_TEMPLATE, $current_page_base, 'images/icons') . '/' . ICON_IMAGE_TRASH, ICON_TRASH_ALT); ?></a-->
                                    <?php
                                }
                                ?>
                            </td>
                        </tr>
                        <?php
                    } // end foreach ($productArray as $product)
                    ?>
                    <?php
                    if (isset($_SESSION['discount_in_cart']) && $_SESSION['discount_in_cart'] != '$0.00') {
                        echo '<tr>
                <td class="bc_cartProductDisplay" width="40%">
                    <span id="cartImage" class="back"><img width="50" height="40" title=" Admin Discount " alt="Admin Discount" src="images/admin_discount.png">
        </span>
                    <span id="cartProdTitle">Admin Discount<span class="alert bold"></span></span>
                </td>
                <td class="bc_cartUnitDisplay" width="10%">
                    -' . $currencies->format($_SESSION['discount_in_cart']) . '
                </td>
                <td class="bc_cartQuantity" width="10%">
                    &nbsp;
                </td>
                <td class="bc_cartQuantityUpdate" width="12%">
                    &nbsp;
                </td>
                <td class="bc_cartTotalDisplay" width="20%">-' . $currencies->format($_SESSION['discount_in_cart']) . '</td>
                <td class="bc_cartRemoveItemDisplay" width="8%">
                    <i id="del_26" class="fa fa-remove" onclick="setDiscount(\'remove\')"></i>
                </td>';
                    }
                    ?>
                    <!-- Finished loop through all products /-->

                </table>
                </form>
            </div>

            <div class="centerColumn1" id="shoppingCartDefault">
                <div id="barcodeCartDetails">
                    <?php if (!empty($totalsDisplay)) { ?>
                        <div class="cartTotalsDisplay important"><?php echo $totalsDisplay; ?></div>
                        <br class="clearBoth"/>
                    <?php } ?>
                </div>

                <div id="barcodeCartOptions">
                    <ul class="nav nav-tabs btnss">
                        <li><a class="" id="" href="#bcDiscount" data-bs-toggle="tab"
                               aria-expanded="false"><?php echo TEXT_SET_DISCOUNT; ?></a></li>
                        <li><a class="" id="" href="#bcCoupon" data-bs-toggle="tab"
                               aria-expanded="false"><?php echo TEXT_SET_COUPON; ?></a></li>
                        <li><a class="" id="viewClearCart"><?php echo TEXT_CLEAR_CART; ?></a></li>
                    </ul>
                    <div class="tab-content">
                        <div id="bcDiscount" class="tab-pane">
                            <div class="managerDiscount">
                                <div class="discountForm">
                                    <?php echo zen_draw_form('custom_discount_form', zen_href_link(FILENAME_LOGIN, 'action=process', 'SSL'), 'post', 'id="custom_discount_form" onsubmit="return setDiscount()"'); ?>
                                    <div class="row g-2">
                                        <div class="col-auto">
                                            <input type="text" name="discount" value="" id="discount" class="form-control"
                                                   placeholder="<?php echo TEXT_SET_DISCOUNT; ?>"/>
                                        </div>
                                        <div class="col-auto">
                                            <select name="discount_type" id="discount-type" class="form-control">
                                                <option value="F"><?php echo TEXT_SET_DISCOUNT_FIXED; ?></option>
                                                <option value="P"><?php echo TEXT_SET_DISCOUNT_PERCENTAGE; ?></option>
                                            </select>
                                        </div>
                                        <div class="col-3">
                                            <button type="submit"
                                                    class="btn btn-primary"><?php echo TEXT_SET_DISCOUNT_BUTTON; ?></button>
                                        </div>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div id="bcCoupon" class="tab-pane">
                            <div class="managerDiscount">
                                <div class="discountForm">
                                    <?php echo zen_draw_form('coupon_discount_form', zen_href_link(FILENAME_LOGIN, 'action=process', 'SSL'), 'post', 'id="coupon_discount_form" onsubmit="return setCoupon()"'); ?>
                                    <div class="row g-2">
                                        <div class="col-auto">
                                            <input type="text" name="coupon" value="" id="coupon" class="form-control"
                                                   placeholder="<?php echo TEXT_SET_COUPON_CODE; ?>"/>
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit"
                                                    class="btn btn-primary"><?php echo TEXT_SET_COUPON_BUTTON; ?></button>
                                        </div>
                                        <div id="couponMessage" class="col-auto"></div>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="mainButtons" class="row">
                    <div class="col-6">
                        <div class="buttons buttonPayNow">Pay Now</div>
                    </div>
                    <div class="col-6">
                        <div class="buttons buttonPutOnHold">Hold</div>
                    </div>
                </div>
            </div>
            <div class="clearBoth"></div>

            <?php if ($messageStack->size('shopping_cart') > 0) echo $messageStack->output('shopping_cart'); ?>


        </div>
    </div>


    <table border="0" width="100%" cellspacing="0" cellpadding="0" id="barcodecartlogin">
        <tr>
            <td width="100%">



            </td>
        </tr>
    </table>


    </div>

    <!-- Modal -->
    <div class="modal fade" id="empModal" role="dialog">
        <div class="modal-dialog modal-lg">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">User Info</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php
// EOF Barcode Cart ?>