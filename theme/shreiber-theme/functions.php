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

define( 'SHREIBER_VERSION', '0.3.0' );
define( 'SHREIBER_DIR', get_template_directory() );
define( 'SHREIBER_URI', get_template_directory_uri() );

require SHREIBER_DIR . '/inc/setup.php';
require SHREIBER_DIR . '/inc/options.php';
require SHREIBER_DIR . '/inc/assets.php';
require SHREIBER_DIR . '/inc/icons.php';
require SHREIBER_DIR . '/inc/template-tags.php';
require SHREIBER_DIR . '/inc/menus.php';
require SHREIBER_DIR . '/inc/home.php';
require SHREIBER_DIR . '/inc/contact.php';
require SHREIBER_DIR . '/inc/integrations.php';

if ( is_admin() ) {
	require SHREIBER_DIR . '/inc/admin/menu-fields.php';
	require SHREIBER_DIR . '/inc/admin/menu-import.php';
	require SHREIBER_DIR . '/inc/admin/home-import.php';
	require SHREIBER_DIR . '/inc/admin/panel.php';
	require SHREIBER_DIR . '/inc/admin/support-widget.php';
}

if ( class_exists( 'WooCommerce' ) ) {
	require SHREIBER_DIR . '/inc/woocommerce.php';
}
