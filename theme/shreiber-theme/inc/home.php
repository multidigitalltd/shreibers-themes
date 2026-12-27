<?php
/**
 * Homepage sections: choosing what to show and printing it.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print every enabled section, in the order set in the control panel.
 */
function shreiber_render_home(): void {
	$types    = shreiber_section_types();
	$sections = array_filter( shreiber_home_sections(), static fn( $section ) => ! empty( $section['enabled'] ) && isset( $types[ $section['type'] ?? '' ] ) );
	_prime_post_caches( shreiber_section_ids( $sections ) );
	$first = true;
	// The homepage cards show the product only.
	remove_action( 'shreiber_card_labels', 'shreiber_brand_logo', 5 );
	foreach ( $sections as $section ) {
		ob_start();
		get_template_part( 'template-parts/home/' . $section['type'], null, array( 'first' => $first ) + $section );
		$html = ob_get_clean();
		// A section with nothing to show, such as a banner whose time has passed, does not count.
		$first = $first && '' === trim( $html );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the templates.
	}
	add_action( 'shreiber_card_labels', 'shreiber_brand_logo', 5 );
}

/**
 * IDs of all images and products the sections use, to load them in one query.
 *
 * @param array<int|string, mixed> $data Sections or part of one.
 * @return int[]
 */
function shreiber_section_ids( array $data ): array {
	$ids = array();
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$ids = array_merge( $ids, shreiber_section_ids( $value ) );
		} elseif ( is_int( $value ) && $value && in_array( $key, array( 'image', 'image_mobile', 'pattern', 'product' ), true ) ) {
			$ids[] = $value;
		}
	}
	return array_unique( $ids );
}

/**
 * Time of a banner date field, or null when it is empty.
 *
 * @param string $value Date and time in the site's time zone.
 */
function shreiber_time( string $value ): ?int {
	$date = '' === $value ? false : date_create_immutable( $value, wp_timezone() );
	return $date ? $date->getTimestamp() : null;
}

/**
 * Banners that have an image and are inside their dates.
 *
 * @param array<int, array<string, mixed>> $banners Banners.
 * @param int|null                         $now     Time to check, for tests.
 * @return array<int, array<string, mixed>>
 */
function shreiber_active_banners( array $banners, ?int $now = null ): array {
	$now ??= time();
	return array_values(
		array_filter(
			$banners,
			static function ( $banner ) use ( $now ) {
				$from = shreiber_time( $banner['from'] );
				$to   = shreiber_time( $banner['to'] );
				return $banner['image'] && ( null === $from || $from <= $now ) && ( null === $to || $to > $now );
			}
		)
	);
}

/**
 * Purge the cached homepage at every moment a banner starts or ends.
 */
function shreiber_schedule_banner_purges(): void {
	wp_unschedule_hook( 'shreiber_banner_change' );
	foreach ( shreiber_home_sections() as $section ) {
		foreach ( 'hero' === $section['type'] ? $section['items'] : array() as $banner ) {
			foreach ( array( shreiber_time( $banner['from'] ), shreiber_time( $banner['to'] ) ) as $time ) {
				if ( $time && $time > time() ) {
					wp_schedule_single_event( $time + 5, 'shreiber_banner_change', array( $time ) );
				}
			}
		}
	}
}
add_action( 'update_option_' . SHREIBER_HOME, 'shreiber_schedule_banner_purges' );
add_action( 'add_option_' . SHREIBER_HOME, 'shreiber_schedule_banner_purges' );

/**
 * Purge the homepage from LiteSpeed Cache.
 */
function shreiber_purge_home(): void {
	do_action( 'litespeed_purge_url', home_url( '/' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
}
add_action( 'shreiber_banner_change', 'shreiber_purge_home' );

/**
 * Products of a "products" section.
 *
 * @param array<string, mixed> $section Section values.
 * @return WC_Product[]
 */
function shreiber_section_products( array $section ): array {
	$args = array(
		'status'     => 'publish',
		'visibility' => 'catalog',
		'limit'      => $section['count'],
		'orderby'    => 'category' === $section['source'] ? 'menu_order' : 'date',
		'order'      => 'category' === $section['source'] ? 'ASC' : 'DESC',
	);
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$args['stock_status'] = array( 'instock', 'onbackorder' );
	}
	if ( 'category' === $section['source'] && 'random' === ( $section['order'] ?? '' ) ) {
		$args['orderby'] = 'rand';
	}
	if ( 'category' === $section['source'] ) {
		$term = get_term( $section['category'], 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			return array();
		}
		$args['category'] = array( $term->slug );
	} elseif ( 'sale' === $section['source'] ) {
		$args['include'] = wc_get_product_ids_on_sale();
		if ( ! $args['include'] ) {
			return array();
		}
	}
	$products = wc_get_products( $args );
	_prime_post_caches( array_filter( array_map( static fn( $product ) => (int) $product->get_image_id(), $products ) ), false );
	return $products;
}

/**
 * Print a section heading, with a round arrow link when the section has a link.
 *
 * @param string $title Heading.
 * @param string $url   Stored link.
 */
function shreiber_section_heading( string $title, string $url = '' ): void {
	if ( '' === $title ) {
		return;
	}
	echo '<h2 class="section-title">';
	if ( '' !== $url ) {
		printf( '<a class="bob" href="%s">%s <span class="section-title__arrow">', esc_url( shreiber_url( $url ) ), esc_html( $title ) );
		shreiber_icon( 'back', 20 );
		echo '</span></a>';
	} else {
		echo esc_html( $title );
	}
	echo '</h2>';
}

/**
 * Print a decorative image: its meaning is already in the text beside it.
 *
 * @param int    $id         Attachment ID.
 * @param string $class_name CSS class.
 * @param string $sizes      The sizes attribute.
 * @param string $alt        Alternative text, when the image is not decorative.
 * @param bool   $soon       Whether it shows at the top of the page and is loaded at once.
 */
function shreiber_image( int $id, string $class_name, string $sizes, string $alt = '', bool $soon = false ): void {
	if ( $id ) {
		// Most of these are cropped by their frame, so the frame's width says too little about the size they need.
		add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
		echo wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'class'   => $class_name,
				'alt'     => $alt,
				'sizes'   => $sizes,
				'loading' => $soon ? 'eager' : 'lazy',
			)
		);
		remove_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
	}
}

/**
 * Print the previous and next buttons of a carousel. They stay hidden until the script
 * finds that there is something to scroll.
 *
 * @param int $size Size of the arrow in pixels.
 */
function shreiber_carousel_buttons( int $size = 24 ): void {
	foreach ( array(
		'prev' => __( 'הקודם', 'shreiber-theme' ),
		'next' => __( 'הבא', 'shreiber-theme' ),
	) as $direction => $label ) {
		printf( '<button type="button" class="carousel__button carousel__button--%1$s" data-%1$s aria-label="%2$s" hidden>', esc_attr( $direction ), esc_attr( $label ) );
		shreiber_icon( 'back', $size );
		echo '</button>';
	}
}

/**
 * Text with some of its words in the accent color.
 *
 * @param string $text  Text.
 * @param string $words Words to color, separated by commas.
 * @return string Escaped HTML.
 */
function shreiber_accent( string $text, string $words ): string {
	$html  = esc_html( $text );
	$words = array_filter( array_map( 'trim', explode( ',', $words ) ), 'strlen' );
	if ( $words ) {
		$words = array_map( static fn( $word ) => preg_quote( esc_html( $word ), '/' ), $words );
		$html  = (string) preg_replace( '/' . implode( '|', $words ) . '/u', '<span class="accent">$0</span>', $html );
	}
	return $html;
}

/**
 * The number of a club benefit, apart from its sign. The script counts up to the number.
 *
 * @param string $value Such as "3%" or "20 ₪".
 * @return string Escaped HTML.
 */
function shreiber_club_value( string $value ): string {
	if ( ! preg_match( '/^(\D*?)\s*(\d+)\s*(\D*)$/u', $value, $parts ) ) {
		return esc_html( $value );
	}
	$sign = static fn( $text ) => '' === $text ? '' : '<span class="club-box__sign' . ( '%' === $text ? ' club-box__sign--percent' : '' ) . '">' . esc_html( $text ) . '</span>';
	// The sign stands to the right of the number, on whichever side it was typed.
	return '<span class="club-box__number" data-count>' . $parts[2] . '</span>' . $sign( $parts[3] ) . $sign( trim( $parts[1] ) );
}
