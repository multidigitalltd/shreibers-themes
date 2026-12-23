<?php
/**
 * Small output helpers used by the templates.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the site logo: the one set in the Customizer, or the logo that ships with the theme.
 *
 * @param bool $light Light version, for dark backgrounds.
 */
function shreiber_logo( bool $light = false ): void {
	$custom = $light ? '' : wp_get_attachment_image_url( absint( get_theme_mod( 'custom_logo' ) ), 'full' );
	printf(
		'<a class="logo" href="%s" rel="home"><img src="%s" alt="%s" width="310" height="51"%s></a>',
		esc_url( home_url( '/' ) ),
		esc_url( $custom ? $custom : SHREIBER_URI . '/assets/img/' . ( $light ? 'logo-light.svg' : 'logo.svg' ) ),
		esc_attr( get_bloginfo( 'name' ) ),
		$light ? ' loading="lazy"' : ''
	);
}
