<?php
/**
 * Front-end assets: one small global bundle plus one bundle per page type.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bundle name for the current request.
 */
function shreiber_bundle(): string {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( class_exists( 'WooCommerce' ) ) {
		if ( is_product() ) {
			return 'product';
		}
		if ( is_shop() || is_product_taxonomy() || is_post_type_archive( 'product' ) ) {
			return 'shop';
		}
		if ( is_cart() || is_checkout() || is_account_page() ) {
			return 'checkout';
		}
	}
	return 'page';
}

/**
 * URL and version of a built asset, or null when the bundle does not exist.
 *
 * @param string $type css or js.
 * @param string $name Bundle name.
 * @return array{url: string, ver: string}|null
 */
function shreiber_asset( string $type, string $name ): ?array {
	$file = "/assets/dist/{$type}/{$name}.{$type}";
	$path = SHREIBER_DIR . $file;
	if ( ! is_readable( $path ) ) {
		return null;
	}
	return array(
		'url' => SHREIBER_URI . $file,
		'ver' => SHREIBER_VERSION . '.' . filemtime( $path ),
	);
}

/**
 * Brand font files. They are licensed to the client and already sit in the site's uploads,
 * so they are not kept in this repository.
 *
 * @return array<int, array{family: string, weight: int, url: string, preload: bool}>
 */
function shreiber_fonts(): array {
	$base  = content_url( 'uploads/2025/09/' );
	$fonts = array(
		array(
			'family'  => 'Almoni Tzar',
			'weight'  => 400,
			'url'     => $base . 'almoni-tzar-regular-aaa.woff2',
			'preload' => false,
		),
		array(
			'family'  => 'Almoni Tzar',
			'weight'  => 500,
			'url'     => $base . 'almoni-tzar-medium-aaa.woff2',
			'preload' => true,
		),
		array(
			'family'  => 'Almoni Tzar',
			'weight'  => 600,
			'url'     => $base . 'almoni-tzar-demibold-aaa.woff2',
			'preload' => true,
		),
		array(
			'family'  => 'Almoni Tzar',
			'weight'  => 700,
			'url'     => $base . 'almoni-tzar-bold-aaa.woff2',
			'preload' => false,
		),
		array(
			'family'  => 'Ploni',
			'weight'  => 600,
			'url'     => $base . 'ploni-demibold-aaa.woff2',
			'preload' => true,
		),
	);
	/**
	 * Filter the brand font files.
	 *
	 * @param array $fonts Font definitions.
	 */
	return (array) apply_filters( 'shreiber_fonts', $fonts );
}

/**
 * Preload the fonts used above the fold.
 */
function shreiber_preload_fonts(): void {
	foreach ( shreiber_fonts() as $font ) {
		if ( $font['preload'] ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $font['url'] ) );
		}
	}
}
add_action( 'wp_head', 'shreiber_preload_fonts', 1 );

/**
 * The @font-face rules, small enough to inline. The two "Fallback" families are system fonts
 * stretched to the brand fonts' measures, so the text does not move when the brand fonts arrive.
 */
function shreiber_font_face_css(): string {
	$bold = 'local("Arial Bold"),local("Roboto Bold"),local("Liberation Sans Bold")';
	$css  = '@font-face{font-family:"Almoni Fallback";src:local("Arial"),local("Roboto"),local("Liberation Sans");font-weight:400 500;size-adjust:61%;ascent-override:142%;descent-override:52%;line-gap-override:0%}'
		. '@font-face{font-family:"Almoni Fallback";src:' . $bold . ';font-weight:600 700;size-adjust:63%;ascent-override:138%;descent-override:51%;line-gap-override:0%}'
		. '@font-face{font-family:"Ploni Fallback";src:' . $bold . ';size-adjust:88%;ascent-override:74%;descent-override:25%;line-gap-override:0%}';
	foreach ( shreiber_fonts() as $font ) {
		$css .= sprintf(
			'@font-face{font-family:"%s";src:url("%s") format("woff2");font-weight:%d;font-display:swap}',
			esc_attr( $font['family'] ),
			esc_url_raw( $font['url'] ),
			absint( $font['weight'] )
		);
	}
	return $css;
}

/**
 * Enqueue the global bundle and the bundle of the current page type.
 */
function shreiber_enqueue(): void {
	foreach ( array( 'base', shreiber_bundle() ) as $name ) {
		$deps = 'base' === $name ? array() : array( 'shreiber-base' );
		$css  = shreiber_asset( 'css', $name );
		$js   = shreiber_asset( 'js', $name );
		if ( $css ) {
			wp_enqueue_style( "shreiber-{$name}", $css['url'], $deps, $css['ver'] );
		}
		if ( $js ) {
			$args = array(
				'strategy'  => 'defer',
				'in_footer' => true,
			);
			wp_enqueue_script( "shreiber-{$name}", $js['url'], wp_script_is( 'shreiber-base' ) ? $deps : array(), $js['ver'], $args );
		}
	}
	wp_add_inline_style( 'shreiber-base', shreiber_font_face_css() );
}
add_action( 'wp_enqueue_scripts', 'shreiber_enqueue' );

/**
 * Mark the page as scripted before it paints, so the mobile menu starts closed. Without
 * JavaScript the menu stays open and usable.
 */
function shreiber_js_class(): void {
	wp_print_inline_script_tag( 'document.documentElement.classList.add("js")' );
}
add_action( 'wp_head', 'shreiber_js_class', 0 );

/**
 * Let the page show before jQuery is loaded, on pages where only plugins use it. WordPress keeps
 * the order, and goes back to loading it first when another script on the page cannot wait.
 */
function shreiber_delay_jquery(): void {
	if ( '1' !== shreiber_option( 'fast_scripts' ) || in_array( shreiber_bundle(), array( 'product', 'checkout' ), true ) ) {
		return;
	}
	wp_script_add_data( 'jquery-core', 'strategy', 'defer' );
	wp_script_add_data( 'jquery-migrate', 'strategy', 'defer' );
}
add_action( 'wp_enqueue_scripts', 'shreiber_delay_jquery', 999 );
