<?php
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
// -----
// Part of the One-Page Checkout plugin, provided under GPL 2.0 license by lat9 (cindy@vinosdefrutastropicales.com).
// Copyright (C) 2022-2026, Vinos de Frutas Tropicales.  All rights reserved.
//
// Last updated for OPC v2.6.2
//
$define = [];
// zen_config() arrives in Zen Cart 3.0; on 2.2.2 configuration
// values are plain constants, so fall back to the constant.
$zenx_opc_enabled = function_exists('zen_config')
    ? zen_config('CHECKOUT_ONE_ENABLED')
    : (defined('CHECKOUT_ONE_ENABLED') ? CHECKOUT_ONE_ENABLED : '');
if ($zenx_opc_enabled === 'true') {
    $define['MODULE_ORDER_TOTAL_COUPON_REDEEM_INSTRUCTIONS'] = '<p>Please type your coupon code into the discount code box below. Your coupon will be applied to the total and reflected in your order\'s display after you click the button to the right or submit your order. Please note: you may only use one coupon per order.</p>';
}
return $define;
