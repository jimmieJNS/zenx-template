<?php

?>
<div id="customerDetails">
    <h3><?php echo $_SESSION['customer_first_name'].' '.$_SESSION['customer_last_name']; ?></h3>
    <h5><?php echo zen_get_email_from_customers_id($_SESSION['customer_id']); ?></h5>
    <address class="back"><?php echo zen_address_label($_SESSION['customer_id'], $_SESSION['customer_default_address_id'], true, ' ', '<br />'); ?></address><span><a href="<?php echo zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'edit=' . $_SESSION['customer_default_address_id'], 'SSL'); ?>"><i class="fas fa-edit"></i></a></span>
    <div class="clearfix"></div>
    <p>Previous orders: <?php echo $customer->getNumberOfOrders(); ?></p>

    <?php
    if ($customer->getNumberOfOrders() > 0) {

        $orders_query = "SELECT o.orders_id, o.date_purchased, o.delivery_name,
                        o.delivery_country, o.billing_name, o.billing_country,
                        ot.text as order_total, ot.value as money_spent, s.orders_status_name
                 FROM   " . TABLE_ORDERS . " o, " . TABLE_ORDERS_TOTAL . "  ot, " . TABLE_ORDERS_STATUS . " s
                 WHERE  o.customers_id = :customersID
                 AND    o.orders_id = ot.orders_id
                 AND    ot.class = 'ot_total'
                 AND    o.orders_status = s.orders_status_id
                 AND   s.language_id = :languagesID
                 ORDER BY orders_id DESC";

        $orders_query = $db->bindVars($orders_query, ':customersID', $_SESSION['customer_id'], 'integer');
        $orders_query = $db->bindVars($orders_query, ':languagesID', $_SESSION['languages_id'], 'integer');
        $orders = $db->Execute($orders_query);

        $ordersArray = array();
        $total_spent = 0;
        while (!$orders->EOF) {
            if (zen_not_null($orders->fields['delivery_name'])) {
                $order_name = $orders->fields['delivery_name'];
                $order_country = $orders->fields['delivery_country'];
            } else {
                $order_name = $orders->fields['billing_name'];
                $order_country = $orders->fields['billing_country'];
            }

            $ordersArray[] = array('orders_id'=>$orders->fields['orders_id'],
                'date_purchased'=>$orders->fields['date_purchased'],
                'order_name'=>$order_name,
                'order_country'=>$order_country,
                'orders_status_name'=>$orders->fields['orders_status_name'],
                'order_total'=>$orders->fields['order_total']
            );

            $total_spent += $orders->fields['money_spent'];

            $orders->MoveNext();
        }

        ?>
        <p>Total spent: <?php echo $currencies->format($total_spent); ?></p>
        <p class="forward"><?php echo '<a class="show-all" href="' . zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL') . '">' . OVERVIEW_SHOW_ALL_ORDERS . '</a>'; ?></p>
        <br class="clearBoth" />
        <h2 id="previous-orders"><?php echo OVERVIEW_PREVIOUS_ORDERS; ?></h2>
        <table id="prevOrders">
            <tr class="tableHeading">
                <th scope="col"><?php echo TABLE_HEADING_DATE; ?></th>
                <th scope="col"><?php echo TABLE_HEADING_ORDER_NUMBER; ?></th>
                <th scope="col"><?php echo TABLE_HEADING_SHIPPED_TO; ?></th>
                <th scope="col"><?php echo TABLE_HEADING_STATUS; ?></th>
                <th scope="col"><?php echo TABLE_HEADING_TOTAL; ?></th>
                <th scope="col"><?php echo TABLE_HEADING_VIEW; ?></th>
            </tr>
            <?php
            $i = 1;
            foreach($ordersArray as $orders) {
                ?>
                <tr>
                    <td class="accountOrderDate"><?php echo zen_date_short($orders['date_purchased']); ?></td>
                    <td class="accountOrderId"><?php echo TEXT_NUMBER_SYMBOL . $orders['orders_id']; ?></td>
                    <td class="accountOrderAddress"><address><?php echo zen_output_string_protected($orders['order_name']) . '<br />' . $orders['order_country']; ?></address></td>
                    <td class="accountOrderStatus"><?php echo $orders['orders_status_name']; ?></td>
                    <td class="accountOrderTotal alignRight"><?php echo $orders['order_total']; ?></td>
                    <td class="accountOrderViewButton alignRight"><?php echo '<a href="' . zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id=' . $orders['orders_id'], 'SSL') . '"> ' . zen_image_button(BUTTON_IMAGE_VIEW_SMALL, BUTTON_VIEW_SMALL_ALT) . '</a>'; ?></td>
                </tr>

                <?php
                if ($i++ == 5) break;
            }
            ?>
        </table>
        <?php
    }
    ?>
</div>
