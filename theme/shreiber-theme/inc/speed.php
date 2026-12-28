<?php
/**
 * Showing the page before the scripts and styles of plugins.
 *
 * On pages where a visitor looks around, the plugins' scripts wait for the first touch, movement
 * or key, and for five seconds at most. The cart, the checkout and the account are left alone.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether plugin files may wait on this page.
 */
function shreiber_can_wait(): bool {
	$can = '1' === shreiber_option( 'fast_scripts' )
		&& 'checkout' !== shreiber_bundle()
		&& ! is_admin_bar_showing()
		&& ! is_customize_preview()
		&& ! is_404()
		&& ! isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
	/**
	 * Filter whether plugin files may wait on this page.
	 *
	 * @param bool $can Whether they may.
	 */
	return (bool) apply_filters( 'shreiber_can_wait', $can );
}

/**
 * Print this theme's styles, and those of plugins that draw inside the product's details, in the
 * page itself: there is then nothing to wait for before the page shows.
 */
function shreiber_styles_in_page(): void {
	$styles = wp_styles();
	foreach ( $styles->queue as $handle ) {
		$src = (string) ( $styles->registered[ $handle ]->src ?? '' );
		if ( ! str_starts_with( $handle, 'shreiber-' ) && ! ( is_product() && preg_match( '#/plugins/(gifta|wc-bump)/#', $src ) ) ) {
			continue;
		}
		$path = str_replace( content_url(), WP_CONTENT_DIR, strtok( $src, '?' ) );
		if ( str_ends_with( $path, '.css' ) && is_readable( $path ) ) {
			wp_style_add_data( $handle, 'path', $path );
		}
	}
}
if ( class_exists( 'WooCommerce' ) ) {
	add_action( 'wp_enqueue_scripts', 'shreiber_styles_in_page', 9999 );
	add_filter( 'styles_inline_size_limit', static fn() => 120000 );
}

/**
 * Pass the finished page through this file.
 */
function shreiber_start_page(): void {
	if ( is_feed() || is_embed() || is_robots() || wp_is_json_request() ) {
		return;
	}
	$wait = shreiber_can_wait();
	ob_start( static fn( $html ) => shreiber_finish_page( $html, $wait ) );
}
add_action( 'template_redirect', 'shreiber_start_page', 0 );

/**
 * Change the finished page.
 *
 * @param string $html Page.
 * @param bool   $wait Whether plugin files may wait.
 */
function shreiber_finish_page( string $html, bool $wait ): string {
	if ( ! str_contains( $html, '</body>' ) ) {
		return $html;
	}
	$html = shreiber_light_images( $html );
	if ( ! $wait ) {
		return $html;
	}
	$attributes = '((?:[^>"\']|"[^"]*"|\'[^\']*\')*+)';
	$changed    = preg_replace_callback( '#<script\b' . $attributes . '>([^<]*+(?:<(?!/script)[^<]*+)*+)</script>#i', 'shreiber_wait_script', $html );
	$changed    = null === $changed ? null : preg_replace_callback( '#<link\b' . $attributes . '>#i', 'shreiber_wait_style', $changed );
	$loader     = SHREIBER_DIR . '/assets/dist/js/later.js';
	if ( null === $changed || ! is_readable( $loader ) ) {
		return $html;
	}
	$loader = '<script id="shreiber-later">' . file_get_contents( $loader ) . '</script>'; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Local file, printed after everything else.
	$end    = strrpos( $changed, '</body>' );
	return substr( $changed, 0, $end ) . $loader . substr( $changed, $end );
}

/**
 * Hold back one script, unless the page needs it at once.
 *
 * @param string[] $tag The whole tag, its attributes and its content.
 */
function shreiber_wait_script( array $tag ): string {
	list( $whole, $attributes, $code ) = $tag;
	$type                              = preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attributes, $found ) ? strtolower( $found[1] ) : '';
	if ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript' ), true ) ) {
		return $whole;
	}
	$id     = preg_match( '#\bid\s*=\s*["\']([^"\']+)#i', $attributes, $found ) ? $found[1] : '';
	$handle = (string) preg_replace( '#-js(-extra|-before|-after|-translations)?$#', '', $id );
	$now    = array( 'wc-no-js' );
	if ( is_product() ) {
		// What choosing a size and a color works with.
		$now = array( 'wc-no-js', 'jquery-core', 'jquery-migrate', 'underscore', 'wp-util', 'wc-add-to-cart-variation', 'wc-jquery-blockui' );
	}
	/**
	 * Filter the scripts that are not held back.
	 *
	 * @param string[] $now Script handles.
	 */
	$now = (array) apply_filters( 'shreiber_scripts_now', $now );
	if ( str_starts_with( $id, 'shreiber-' ) || str_contains( $code, 'classList.add("js")' ) || str_contains( $attributes, 'data-now' ) ) {
		return $whole;
	}
	if ( in_array( $handle, $now, true ) || in_array( $id, $now, true ) ) {
		return preg_match( '#\ssrc\s*=#i', $attributes ) && ! preg_match( '#\s(defer|async)\b#i', $attributes ) ? str_replace( '<script', '<script defer', $whole ) : $whole;
	}
	$attributes = preg_replace( '#\s*\btype\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $attributes );
	return '<script type="text/plain" data-later' . $attributes . '>' . $code . '</script>';
}

/**
 * Load one plugin stylesheet without holding the page.
 *
 * @param string[] $tag The whole tag and its attributes.
 */
function shreiber_wait_style( array $tag ): string {
	list( $whole, $attributes ) = $tag;
	// Pages still drawn by Elementor need its styles from the start.
	if ( ! preg_match( '#\brel\s*=\s*["\']?stylesheet#i', $attributes ) || str_contains( $attributes, 'shreiber-' ) || str_contains( $attributes, 'elementor' ) || str_contains( $attributes, 'onload' ) ) {
		return $whole;
	}
	$media = preg_match( '#\bmedia\s*=\s*["\']([^"\']+)#i', $attributes, $found ) ? $found[1] : 'all';
	if ( 'print' === $media ) {
		return $whole;
	}
	$attributes = preg_replace( '#\s*\bmedia\s*=\s*("[^"]*"|\'[^\']*\')#i', '', rtrim( $attributes, " /\t\n" ) );
	return '<link' . $attributes . ' media="print" onload="this.onload=null;this.media=\'' . esc_attr( $media ) . '\'"><noscript>' . $whole . '</noscript>';
}

/**
 * Hide the boxes that plugins open later, until their own styles arrive.
 */
function shreiber_closed_boxes(): void {
	if ( shreiber_can_wait() ) {
		wp_add_inline_style( 'shreiber-base', '#simply-auth-popup{display:none}' );
	}
}
add_action( 'wp_enqueue_scripts', 'shreiber_closed_boxes', 20 );

/**
 * Fetch the page behind a link when the pointer rests on it or a finger touches it.
 *
 * @param array<string, string>|null $config Settings of WordPress, or null when it is off.
 * @return array<string, string>|null
 */
function shreiber_fetch_ahead( $config ) {
	return is_array( $config ) ? array(
		'mode'      => 'prefetch',
		'eagerness' => 'moderate',
	) : $config;
}
add_filter( 'wp_speculation_rules_configuration', 'shreiber_fetch_ahead' );

/**
 * Pages that are never fetched ahead.
 *
 * @param string[] $paths Paths.
 * @return string[]
 */
function shreiber_not_ahead( $paths ) {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$path = (string) wp_parse_url( wc_get_page_permalink( $page ), PHP_URL_PATH );
			if ( '' !== trim( $path, '/' ) ) {
				$paths[] = trailingslashit( $path ) . '*';
			}
		}
	}
	return $paths;
}
add_filter( 'wp_speculation_rules_href_exclude_paths', 'shreiber_not_ahead' );
