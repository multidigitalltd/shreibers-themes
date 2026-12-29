<?php
/**
 * Theme bootstrap.
 *
 * Everything the site needs ships in this theme, with no companion plugin. Logic lives in
 * inc/ and markup in the templates and template-parts/, so the two stay separate.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

define( 'SHREIBER_VERSION', '0.13.0' );
define( 'SHREIBER_DIR', get_template_directory() );
define( 'SHREIBER_URI', get_template_directory_uri() );

require SHREIBER_DIR . '/inc/setup.php';
require SHREIBER_DIR . '/inc/options.php';
require SHREIBER_DIR . '/inc/login.php';
require SHREIBER_DIR . '/inc/assets.php';
require SHREIBER_DIR . '/inc/icons.php';
require SHREIBER_DIR . '/inc/template-tags.php';
require SHREIBER_DIR . '/inc/menus.php';
require SHREIBER_DIR . '/inc/home.php';
require SHREIBER_DIR . '/inc/contact.php';
require SHREIBER_DIR . '/inc/stores.php';
require SHREIBER_DIR . '/inc/reading-time.php';
require SHREIBER_DIR . '/inc/integrations.php';
require SHREIBER_DIR . '/inc/litespeed.php';
require SHREIBER_DIR . '/inc/webp.php';
require SHREIBER_DIR . '/inc/speed.php';

if ( class_exists( 'WooCommerce' ) ) {
	foreach ( array( 'woocommerce', 'category-texts', 'search', 'swatches', 'size-charts', 'catalog', 'product', 'flashy', 'deals', 'deals-engine', 'deals-cart', 'deals-shop', 'deals-api', 'labels', 'checkout', 'checkout-fields', 'checkout-design', 'side-cart', 'pickup', 'pickup-email', 'club-renewal', 'closure' ) as $shreiber_file ) {
		require SHREIBER_DIR . "/inc/{$shreiber_file}.php";
	}
	if ( is_admin() ) {
		require SHREIBER_DIR . '/inc/admin/term-fields.php';
		require SHREIBER_DIR . '/inc/admin/size-charts.php';
		require SHREIBER_DIR . '/inc/admin/deals.php';
		require SHREIBER_DIR . '/inc/admin/deals-import.php';
		require SHREIBER_DIR . '/inc/admin/product-labels.php';
		require SHREIBER_DIR . '/inc/admin/closure-form.php';
	}
}

if ( is_admin() ) {
	require SHREIBER_DIR . '/inc/admin/menu-fields.php';
	require SHREIBER_DIR . '/inc/admin/menu-import.php';
	require SHREIBER_DIR . '/inc/admin/home-import.php';
	require SHREIBER_DIR . '/inc/admin/panel.php';
	require SHREIBER_DIR . '/inc/admin/old-code.php';
	require SHREIBER_DIR . '/inc/admin/elementor-convert.php';
	require SHREIBER_DIR . '/inc/admin/stores.php';
	require SHREIBER_DIR . '/inc/admin/stores-import.php';
	require SHREIBER_DIR . '/inc/admin/move.php';
	require SHREIBER_DIR . '/inc/admin/import-all.php';
	require SHREIBER_DIR . '/inc/admin/support-widget.php';
}
