<?php
/**
 * Small output helpers used by the templates.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the site logo, or the site name when no logo is set.
 */
function shreiber_logo(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="site-name" href="%s" rel="home">%s</a>',
		esc_url( home_url( '/' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}
