<?php
/**
 * zenX override of the Advanced Search form (main_page=search).
 *
 * Stock template_default calls zen_get_categories(..., status '1'), which for
 * EACH of the 5,461 categories runs zen_products_in_category_count() — a
 * recursive whole-subtree count. That is ~16,000 distinct SELECTs, all
 * memoized as mysqli_result objects in Zen Cart's QueryCache for the whole
 * request: 264 MB peak in isolation, so the page fatals at the 128 MB limit
 * (PHP Fatal error: Allowed memory size exhausted in query_factory.php:448)
 * and renders blank. It is only reached when a search has zero results
 * (search_result redirects here) — which is why "Triangulo 37027" (0 matches)
 * went blank while "mapei" (367 matches) worked.
 *
 * This override builds the same category dropdown — same tree order
 * (sort_order, name), same indentation, same hiding of categories whose
 * whole subtree has no active products — from TWO flat queries instead:
 * one for all active categories, one grouped count of active products per
 * category, with the subtree totals rolled up in PHP. ~2 queries, ~2 MB.
 *
 * Everything else in the form is byte-identical to stock template_default.
 *
 * @see includes/templates/template_default/templates/tpl_search_default.php
 */
?>
<div class="centerColumn" id="searchDefault">

<?php echo zen_draw_form('search', zen_href_link(FILENAME_SEARCH_RESULT, '', $request_type, false), 'get', 'onsubmit="return check_form(this);"') . zen_hide_session_id(); ?>
<?php echo zen_draw_hidden_field('main_page', FILENAME_SEARCH_RESULT); ?>

<h1 id="searchDefaultHeading"><?php echo HEADING_TITLE_1; ?></h1>

<?php if ($messageStack->size('search') > 0) echo $messageStack->output('search'); ?>

<fieldset>
<legend><?php echo HEADING_SEARCH_CRITERIA; ?></legend>
<div class="forward"><?php echo '<a href="javascript:popupWindow(\'' . zen_href_link(FILENAME_POPUP_SEARCH_HELP) . '\')">' . TEXT_SEARCH_HELP_LINK . '</a>'; ?></div>
<br class="clearBoth">
    <div class="centeredContent"><?php echo zen_draw_input_field('keyword', $sData['keyword'], 'placeholder="' . KEYWORD_FORMAT_STRING . '" autofocus aria-label="' . KEYWORD_FORMAT_STRING . '"', 'search'); ?>
        &nbsp;&nbsp;&nbsp;<?php echo zen_draw_checkbox_field('search_in_description', '1', $sData['search_in_description'], 'id="search-in-description"'); ?>
        <label class="checkboxLabel" for="search-in-description"><?php echo TEXT_SEARCH_IN_DESCRIPTION; ?></label></div>
<br class="clearBoth">
</fieldset>

<fieldset class="floatingBox back">
    <legend><?php echo ENTRY_CATEGORIES; ?></legend>
    <div class="floatLeft"><?php
// zenX: flat category dropdown (see header note). Stock zen_get_categories()
// with the "only categories with products" flag issues ~16,000 queries and
// exhausts PHP memory on this catalog; this does the same listing in 2.
$jns_search_cats = [['id' => '', 'text' => TEXT_ALL_CATEGORIES]];
$jns_cat_rows = $db->Execute(
    "SELECT c.categories_id, c.parent_id, cd.categories_name, c.sort_order" .
    " FROM " . TABLE_CATEGORIES . " c" .
    " LEFT JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd ON (c.categories_id = cd.categories_id AND cd.language_id = " . (int)$_SESSION['languages_id'] . ")" .
    " WHERE c.categories_status = 1 ORDER BY c.sort_order, cd.categories_name"
);
$jns_cat_kids = [];
$jns_cat_name = [];
foreach ($jns_cat_rows as $jns_cat_row) {
    $jns_cat_kids[(int)$jns_cat_row['parent_id']][] = (int)$jns_cat_row['categories_id'];
    $jns_cat_name[(int)$jns_cat_row['categories_id']] = $jns_cat_row['categories_name'];
}
$jns_cat_direct = [];
$jns_cat_counts = $db->Execute(
    "SELECT p2c.categories_id, COUNT(*) AS n FROM " . TABLE_PRODUCTS . " p" .
    " JOIN " . TABLE_PRODUCTS_TO_CATEGORIES . " p2c ON p2c.products_id = p.products_id" .
    " WHERE p.products_status = 1 GROUP BY p2c.categories_id"
);
foreach ($jns_cat_counts as $jns_cat_count) {
    $jns_cat_direct[(int)$jns_cat_count['categories_id']] = (int)$jns_cat_count['n'];
}
// Roll subtree totals up from the leaves (post-order). A category is listed
// only when its whole subtree holds at least one active product, matching
// stock zen_get_categories() with the status flag.
$jns_cat_total = [];
$jns_cat_stack = [];
foreach (array_keys($jns_cat_name) as $jns_cat_id) $jns_cat_stack[] = [$jns_cat_id, false];
while ($jns_cat_stack) {
    [$jns_cat_id, $jns_cat_done] = array_pop($jns_cat_stack);
    if (!$jns_cat_done) {
        $jns_cat_stack[] = [$jns_cat_id, true];
        foreach ($jns_cat_kids[$jns_cat_id] ?? [] as $jns_cat_kid) $jns_cat_stack[] = [$jns_cat_kid, false];
    } else {
        $jns_cat_sum = $jns_cat_direct[$jns_cat_id] ?? 0;
        foreach ($jns_cat_kids[$jns_cat_id] ?? [] as $jns_cat_kid) $jns_cat_sum += $jns_cat_total[$jns_cat_kid] ?? 0;
        $jns_cat_total[$jns_cat_id] = $jns_cat_sum;
    }
}
$jns_search_cats = [['id' => '', 'text' => TEXT_ALL_CATEGORIES]];
$jns_cat_dfs = function ($jns_cat_parent, $jns_cat_indent) use (&$jns_cat_dfs, $jns_cat_kids, $jns_cat_total, $jns_cat_name, &$jns_search_cats) {
    foreach ($jns_cat_kids[$jns_cat_parent] ?? [] as $jns_cat_kid) {
        if (($jns_cat_total[$jns_cat_kid] ?? 0) <= 0) continue;
        $jns_search_cats[] = ['id' => $jns_cat_kid, 'text' => $jns_cat_indent . ($jns_cat_name[$jns_cat_kid] ?? '')];
        $jns_cat_dfs($jns_cat_kid, $jns_cat_indent . '&nbsp;&nbsp;');
    }
};
$jns_cat_dfs(0, '');
echo zen_draw_pull_down_menu('categories_id', $jns_search_cats, $sData['categories_id'], 'id="searchCategoryId" aria-label="' . PLEASE_SELECT . '"'); ?></div>
<?php echo zen_draw_checkbox_field('inc_subcat', '1', $sData['inc_subcat'], 'id="inc-subcat"'); ?><label class="checkboxLabel" for="inc-subcat"><?php echo ENTRY_INCLUDE_SUBCATEGORIES; ?></label>
<br class="clearBoth">
</fieldset>

<?php if (empty($skip_manufacturers)) { ?>
<fieldset class="floatingBox forward">
    <legend><?php echo ENTRY_MANUFACTURERS; ?></legend>
    <?php echo zen_draw_pull_down_menu('manufacturers_id', zen_get_manufacturers(array(array('id' => '', 'text' => TEXT_ALL_MANUFACTURERS)), PRODUCTS_MANUFACTURERS_STATUS), $sData['manufacturers_id'], 'id="searchMfgId" aria-label="' . PLEASE_SELECT . '"'); ?>
<br class="clearBoth">
</fieldset>
<?php } ?>
<br class="clearBoth">

<fieldset class="floatingBox back">
<legend><?php echo ENTRY_PRICE_RANGE; ?></legend>
<fieldset class="floatLeft">
    <label for="pfrom"><?php echo ENTRY_PRICE_FROM; ?></label>
    <?php echo zen_draw_input_field('pfrom', $sData['pfrom'], 'id="pfrom" inputmode="decimal"'); ?>
</fieldset>
<fieldset class="floatLeft">
    <label for="pto"><?php echo ENTRY_PRICE_TO; ?></label>
    <?php echo zen_draw_input_field('pto', $sData['pto'], 'id="pto" inputmode="decimal"'); ?>
</fieldset>
</fieldset>

<fieldset class="floatingBox forward">
<legend><?php echo ENTRY_DATE_RANGE; ?></legend>
<fieldset class="floatLeft">
    <label for="dfrom"><?php echo ENTRY_DATE_FROM; ?></label>
    <?php echo zen_draw_input_field('dfrom', $sData['dfrom'], 'id="dfrom" placeholder="' . DOB_FORMAT_STRING . '" onfocus="RemoveFormatString(this, \'' . DOB_FORMAT_STRING . '\')"'); ?>
</fieldset>
<fieldset class="floatLeft">
    <label for="dto"><?php echo ENTRY_DATE_TO; ?></label>
    <?php echo zen_draw_input_field('dto', $sData['dto'], 'id="dto" placeholder="' . DOB_FORMAT_STRING . '" onfocus="RemoveFormatString(this, \'' . DOB_FORMAT_STRING . '\')"'); ?>
</fieldset>
</fieldset>
<br class="clearBoth">


<div class="buttonRow forward"><?php echo zen_image_submit(BUTTON_IMAGE_SEARCH, BUTTON_SEARCH_ALT); ?></div>
<div class="buttonRow back"><?php echo zen_back_link() . zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) . '</a>'; ?></div>

</form>
</div>
