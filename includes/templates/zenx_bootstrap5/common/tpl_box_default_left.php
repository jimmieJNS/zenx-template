<?php
/**
 * zenX — Bootstrap 5 sidebox wrapper (left-column box template).
 *
 * Renders one sidebox ($title, $content, $box_id) as a Bootstrap card.
 * Used only by the My Account sidebar (zenx_account_sideboxes.php);
 * zenX renders no sidebox columns anywhere else, so this affects
 * only that sidebar. Mirrors template_default's tpl_box_default_left.php.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
if (!empty($title_link)) {
    $title = '<a href="' . zen_href_link($title_link) . '">' . $title . BOX_HEADING_LINKS . '</a>';
}
?>
<!--// bof: <?php echo $box_id; ?> //-->
<div class="card mb-4 zenx-account-box" id="<?php echo str_replace('_', '-', $box_id); ?>">
  <h2 class="card-header h5 mb-0" id="<?php echo str_replace('_', '-', $box_id) . 'Heading'; ?>"><?php echo $title; ?></h2>
  <div class="card-body">
    <?php echo $content; ?>
  </div>
</div>
<!--// eof: <?php echo $box_id; ?> //-->
