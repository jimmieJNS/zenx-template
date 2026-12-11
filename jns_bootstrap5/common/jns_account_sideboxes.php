<?php
/**
 * zenX — My Account sidebar boxes.
 *
 * Renders only the left-column sideboxes the store wants on the customer
 * account page: Store Credit (so customers see their balance) and Ty
 * Package Tracker "Track Orders" (recent orders with tracking links).
 *
 * On/off is controlled in Admin > Tools > Layout Boxes Controller
 * (template jns_bootstrap5): a box renders here only when its
 * layout_box_status is on. This mirrors core column_left.php, but
 * filtered to these two boxes instead of the whole left column, and
 * reuses the core SideboxFinder so plugin sideboxes (Package Tracker)
 * resolve to their installed version automatically.
 *
 * Note: each box still applies its own rules — Store Credit shows for
 * any logged-in customer (MODULE_ORDER_TOTAL_SC_ORDER_BOX_STATUS = 2),
 * Track Orders only when the customer has orders.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
global $db, $template_dir;

$jns_account_sidebox_names = ['store_credit.php', 'track_orders.php'];
$column_box_default = 'tpl_box_default_left.php';

$jns_layout_repo = new \Zencart\DbRepositories\LayoutBoxRepository($db);
$jns_sideboxes = $jns_layout_repo->getActiveForLocation(0, $template_dir, 100);

foreach ($jns_sideboxes as $jns_sidebox) {
    if (!in_array($jns_sidebox['layout_box_name'], $jns_account_sidebox_names, true)) {
        continue;
    }
    $jns_box_file = (new \Zencart\ResourceLoaders\SideboxFinder(new \Zencart\FileSystem\FileSystem()))->sideboxPath($jns_sidebox, $template_dir, true);
    if ($jns_box_file !== false) {
        $box_id = zen_get_box_id($jns_sidebox['layout_box_name']);
        include($jns_box_file . $jns_sidebox['layout_box_name']);
    }
}
$box_id = '';
