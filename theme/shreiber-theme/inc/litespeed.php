<?php
/**
 * Working with LiteSpeed Cache.
 *
 * Its page cache, Guest Mode and WebP images stay as they are set. The parts that rewrite the page
 * are off: the theme already prints its styles in the page, delays the plugins' scripts and loads
 * images as they are reached. A second round over that drops styles, and holds back the main image.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Switch off the rewriting for this request. The saved settings of the plugin are not changed.
 *
 * That includes removing the versions from the addresses of files: without them a visitor, or
 * Cloudflare, keeps the previous file after an update.
 *
 * Guest Optimization turns all of it on whatever the settings say, and it is decided on "init", at 5.
 */
function shreiber_whole_page(): void {
	if ( is_admin() ) {
		return;
	}
	foreach ( array( 'guest_optm', 'optm-css_min', 'optm-css_comb', 'optm-css_async', 'optm-ucss', 'optm-js_min', 'optm-js_comb', 'optm-js_defer', 'optm-html_lazy', 'optm-qs_rm', 'media-lazy', 'media-vpi' ) as $option ) {
		do_action( 'litespeed_conf_force', $option, false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
	}
}
add_action( 'init', 'shreiber_whole_page', 1 );

/**
 * Ask the plugin to leave this theme's styles as they are.
 *
 * @param string $tag    Link tag.
 * @param string $handle Style name.
 * @return string
 */
function shreiber_style_tag( $tag, $handle ) {
	return str_starts_with( $handle, 'shreiber-' ) ? str_replace( '<link ', '<link data-no-optimize="1" ', $tag ) : $tag;
}
add_filter( 'style_loader_tag', 'shreiber_style_tag', 10, 2 );

/**
 * Run this theme's scripts at once and not after the first touch: the menu, the search and the
 * cart button have to answer that touch.
 *
 * @param array $files Files that are not delayed.
 * @return array
 */
function shreiber_ready_scripts( $files ) {
	$files   = (array) $files;
	$files[] = 'shreiber-theme/assets/dist/js/';
	return $files;
}
add_filter( 'litespeed_optimize_js_excludes', 'shreiber_ready_scripts' );
add_filter( 'litespeed_optm_js_defer_exc', 'shreiber_ready_scripts' );
add_filter( 'litespeed_optm_gm_js_exc', 'shreiber_ready_scripts' );

/**
 * Clear every saved page.
 *
 * The LiteSpeed server keeps serving the pages it saved even after the plugin is switched off, and
 * then nothing clears them. In that case the server is asked directly.
 */
function shreiber_purge_cache(): void {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
	if ( ! defined( 'LSCWP_V' ) && ! headers_sent() ) {
		header( 'X-LiteSpeed-Purge: *' );
	}
}

/**
 * Once after the theme is activated or updated, on whichever page is opened first: bring the
 * saved homepage up to date, and clear the cache so no visitor gets a page with the previous design.
 */
function shreiber_purge_after_update(): void {
	// The command line cannot ask the server to clear its pages.
	if ( SHREIBER_VERSION === get_option( 'shreiber_version' ) || 'cli' === PHP_SAPI ) {
		return;
	}
	if ( (int) get_option( 'shreiber_home_version' ) < SHREIBER_HOME_VERSION ) {
		require_once SHREIBER_DIR . '/inc/admin/home-import.php';
		require_once SHREIBER_DIR . '/inc/admin/panel.php';
		if ( class_exists( 'WooCommerce' ) ) {
			require_once SHREIBER_DIR . '/inc/admin/product-labels.php';
		}
		shreiber_upgrade_home();
	}
	update_option( 'shreiber_version', SHREIBER_VERSION, true );
	// Labels that an earlier version imported with a code, such as new_product, for their text.
	if ( class_exists( 'WooCommerce' ) && array_filter( shreiber_label_rules(), 'shreiber_label_is_code' ) ) {
		require_once SHREIBER_DIR . '/inc/admin/product-labels.php';
		shreiber_import_labels();
	}
	shreiber_purge_cache();
}
add_action( 'wp_loaded', 'shreiber_purge_after_update' );
// The plugin was switched off: its saved pages would stay.
add_action( 'deactivated_plugin', static fn( $plugin ) => str_starts_with( (string) $plugin, 'litespeed-cache/' ) ? delete_option( 'shreiber_version' ) : null );
add_action( 'after_switch_theme', static fn() => delete_option( 'shreiber_version' ) );
