<?php
/**
 * LEGACY COMPATIBILITY SHIM — pre-rename helpers filename.
 *
 * Companion plugins installed before the v1.0.1 rename look for the
 * template helpers at common/jns_helpers.php. The helpers now live in
 * zenx_helpers.php (with jns_* function aliases in
 * zenx_legacy_aliases.php); this shim simply loads them so those
 * plugins keep working. New code should require zenx_helpers.php.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
require_once __DIR__ . '/zenx_helpers.php';
