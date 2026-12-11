<?php
$products_id = (int)$_POST['id'];
if (isset($_SESSION['custom_price'])) {
    foreach ($_SESSION['custom_price'] as $product) {
        if ($product['products_id'] == $products_id) {
            $products_price = $product['new_custom_price'];
            if(DISPLAY_PRICE_WITH_TAX == 'true') {
                $tax_class_sql = $db->Execute("SELECT products_tax_class_id FROM ".TABLE_PRODUCTS." WHERE products_id = '".$products_id."'");
                $tax_class = $tax_class_sql->fields['products_tax_class_id'];
                $tax = zen_get_tax_rate($tax_class);
                $products_price = zen_add_tax($products_price, $tax);
            }
        }
    }
} ?>
<div class="row justify-content-center">

    <div class="col-12 mb-4"><?php echo TEXT_MODAL_CUSTOM_PRICE_TITLE .' <strong>'. zen_get_products_name($products_id).'</strong>'; ?>:
    </div>

    <div class="table table-responsive">
        <table class="table">
            <tr>
                <th><?php echo TEXT_MODAL_CUSTOM_PRICE_PRICE_HEADING; ?></th>
                <th><?php echo TEXT_MODAL_CUSTOM_PRICE_PRICE_SET_HEADING; ?></th>
                <?php if(!empty($products_price)) { ?>
                    <th><?php echo TEXT_MODAL_CUSTOM_PRICE_PRICE_RESET_HEADING; ?></th>
                <?php } ?>
            </tr>
            <tr>
                <td class="text-center"><?php echo zen_get_products_display_price($products_id); ?></td>
                <td>
                    <input type="text" id="custom_price" class="form-control">
                    <?php echo zen_draw_hidden_field('custom_price_pid', $products_id, 'id="custom_price_pid"'); ?>
                    <div class="mt-3 mb-5 text-center">
                        <a href="#" class="controlButton customPriceButton" id="customPriceButton">
                            <i class="fas fa-cart-arrow-down"></i> <?php echo TEXT_MODAL_BUTTON_SET_PRICE; ?>
                        </a>
                    </div>
                </td>
                <?php if(!empty($products_price)) { ?>
                    <td class="text-center">
                        <?php echo $currencies->format($products_price); ?>
                        <div class="mt-3 mb-5 text-center">
                            <a href="#" class="controlButton btn-red customPriceResetButton" id="customPriceResetButton">
                                <i class="fas fa-remove"></i> <?php echo TEXT_MODAL_BUTTON_RESET_PRICE; ?>
                            </a>
                        </div>
                    </td>
                <?php } ?>
            </tr>
        </table>
    </div>

</div>
