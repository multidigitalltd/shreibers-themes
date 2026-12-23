<?php
/**
 * Product page parts.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Arrange the product page. WooCommerce's hooks stay in place for the plugins that use them.
 */
function shreiber_arrange_product(): void {
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );

	add_action( 'woocommerce_before_main_content', 'shreiber_product_breadcrumb', 20 );
	add_action( 'woocommerce_before_single_product_summary', 'shreiber_product_gallery', 20 );
	add_action( 'woocommerce_before_single_product_summary', 'shreiber_product_trust', 30 );
	add_action( 'woocommerce_single_product_summary', 'shreiber_product_categories', 6 );
	add_action( 'woocommerce_single_product_summary', 'shreiber_product_meta', 40 );
	add_action( 'woocommerce_single_product_summary', 'shreiber_product_share', 50 );
	add_action( 'woocommerce_after_single_product_summary', 'shreiber_recent_products', 15 );
	add_action( 'woocommerce_after_single_product_summary', 'shreiber_related_products', 20 );
	add_action( 'woocommerce_after_single_product_summary', 'shreiber_product_faq', 30 );
	add_action( 'woocommerce_after_single_product_summary', 'shreiber_product_reviews', 40 );
}
add_action( 'init', 'shreiber_arrange_product' );

/**
 * Breadcrumbs of the product page. Listings print theirs in the green band.
 */
function shreiber_product_breadcrumb(): void {
	if ( is_product() ) {
		woocommerce_breadcrumb();
	}
}

/**
 * Drop scripts the theme replaces. Variations keep WooCommerce's own script.
 */
function shreiber_product_scripts(): void {
	if ( is_product() ) {
		wp_dequeue_script( 'wc-single-product' );
	}
}
add_action( 'wp_enqueue_scripts', 'shreiber_product_scripts', 100 );

/**
 * Print a heading with the Shreiber mark beside it.
 *
 * @param string $title Heading.
 * @param string $url   Optional "more products" link.
 */
function shreiber_brand_heading( string $title, string $url = '' ): void {
	echo '<div class="brand-heading"><h2>' . esc_html( $title ) . '</h2>';
	if ( '' !== $url ) {
		echo '<a class="brand-heading__more" href="' . esc_url( $url ) . '">' . esc_html__( 'למוצרים נוספים', 'shreiber-theme' );
		shreiber_icon( 'back', 20 );
		echo '</a>';
	}
	echo '</div>';
}

/**
 * Logo of the product's brand, on its image.
 *
 * @param WC_Product $product Product.
 */
function shreiber_brand_logo( WC_Product $product ): void {
	$logo = (string) $product->get_meta( 'brandLogo' );
	if ( '' !== $logo && 'none' !== $logo ) {
		echo '<img class="brand-logo" src="' . esc_url( shreiber_url( shreiber_clean_url( $logo ) ) ) . '" alt="" width="50" height="50" loading="lazy">';
	}
}
add_action( 'shreiber_card_labels', 'shreiber_brand_logo', 5 );

/**
 * Gallery: a strip that scrolls by touch, small images to jump with, and a large view.
 */
function shreiber_product_gallery(): void {
	global $product;
	get_template_part( 'template-parts/product/gallery', null, array( 'product' => $product ) );
}

/**
 * The three promises under the gallery.
 */
function shreiber_product_trust(): void {
	echo '<ul class="trust" role="list">';
	foreach ( array(
		'bag'    => __( 'משלוח מהיר', 'shreiber-theme' ),
		'shield' => __( 'תשלום מאובטח', 'shreiber-theme' ),
		'phone'  => __( 'שירות לקוחות', 'shreiber-theme' ),
	) as $icon => $label ) {
		echo '<li><span class="trust__icon">';
		shreiber_icon( $icon, 16 );
		echo '</span>' . esc_html( $label ) . '</li>';
	}
	echo '</ul>';
}

/**
 * Categories under the title.
 */
function shreiber_product_categories(): void {
	global $product;
	echo '<p class="summary__categories">' . wp_kses_post( wc_get_product_category_list( $product->get_id() ) ) . '</p>';
}

/**
 * SKU, and whatever plugins add beside it.
 */
function shreiber_product_meta(): void {
	global $product;
	echo '<div class="product_meta">';
	do_action( 'woocommerce_product_meta_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
	if ( wc_product_sku_enabled() && ( $product->get_sku() || $product->is_type( 'variable' ) ) ) {
		$sku = $product->get_sku();
		echo '<p class="sku_wrapper">' . esc_html__( 'מק"ט:', 'shreiber-theme' ) . ' <span class="sku">' . esc_html( $sku ? $sku : __( 'לא זמין', 'shreiber-theme' ) ) . '</span></p>';
	}
	do_action( 'woocommerce_product_meta_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
	echo '</div>';
}

/**
 * Share links. Plain links, no scripts of the networks.
 */
function shreiber_product_share(): void {
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES ) );
	$links = array(
		'facebook' => array( __( 'שיתוף בפייסבוק', 'shreiber-theme' ), 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'whatsapp' => array( __( 'שיתוף בוואטסאפ', 'shreiber-theme' ), 'https://wa.me/?text=' . $title . '%20' . $url ),
		'mail'     => array( __( 'שליחה במייל', 'shreiber-theme' ), 'mailto:?subject=' . $title . '&body=' . $url ),
		'telegram' => array( __( 'שיתוף בטלגרם', 'shreiber-theme' ), 'https://t.me/share/url?url=' . $url . '&text=' . $title ),
	);
	echo '<div class="share"><p>' . esc_html__( 'שיתוף המוצר:', 'shreiber-theme' ) . '</p><ul role="list">';
	foreach ( $links as $icon => list( $label, $href ) ) {
		echo '<li><a href="' . esc_url( $href ) . '"' . ( 'mail' === $icon ? '' : ' target="_blank" rel="noopener nofollow"' ) . '>';
		shreiber_icon( $icon, 20 );
		echo '<span class="screen-reader-text">' . esc_html( $label . ( 'mail' === $icon ? '' : ' ' . __( '(חלון חדש)', 'shreiber-theme' ) ) ) . '</span></a></li>';
	}
	echo '</ul></div>';
	do_action( 'woocommerce_share' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
}

/**
 * Print products in a row that scrolls sideways.
 *
 * @param WC_Product[] $products Products.
 */
function shreiber_product_row( array $products ): void {
	echo '<div class="carousel" data-carousel><ul class="products-row products" role="list" data-track>';
	foreach ( $products as $product ) {
		get_template_part( 'template-parts/product-card', null, array( 'product' => $product ) );
	}
	echo '</ul>';
	shreiber_carousel_buttons();
	echo '</div>';
}

/**
 * Products the visitor saw before. The list lives in the browser, so the page can be cached;
 * the script fills this section, and it stays hidden when there is nothing to show.
 */
function shreiber_recent_products(): void {
	echo '<span data-words data-less="' . esc_attr__( 'הפחתת הכמות', 'shreiber-theme' ) . '" data-more="' . esc_attr__( 'הגדלת הכמות', 'shreiber-theme' ) . '" hidden></span>';
	echo '<section class="product-row" data-recent="' . esc_url( rest_url( 'shreiber/v1/cards' ) ) . '" data-product="' . absint( get_the_ID() ) . '" hidden>';
	shreiber_brand_heading( __( 'צפית מקודם', 'shreiber-theme' ), wc_get_page_permalink( 'shop' ) );
	echo '<div data-recent-list></div></section>';
}

/**
 * Upsells chosen for the product, completed with related products.
 */
function shreiber_related_products(): void {
	global $product;
	$ids = $product->get_upsell_ids();
	if ( count( $ids ) < 10 ) {
		$ids = array_merge( $ids, wc_get_related_products( $product->get_id(), 10 - count( $ids ), $ids ) );
	}
	$products = shreiber_visible_products( $ids );
	if ( ! $products ) {
		return;
	}
	echo '<section class="product-row">';
	shreiber_brand_heading( __( 'מוצרים נוספים שיכולים לעניין אותך', 'shreiber-theme' ), wc_get_page_permalink( 'shop' ) );
	shreiber_product_row( $products );
	echo '</section>';
}

/**
 * Published products that customers may see, in the order given.
 *
 * @param int[] $ids Product IDs.
 * @return WC_Product[]
 */
function shreiber_visible_products( array $ids ): array {
	$ids = array_filter( array_unique( array_map( 'absint', $ids ) ) );
	_prime_post_caches( $ids );
	$products = array_filter( array_map( 'wc_get_product', $ids ), static fn( $product ) => $product && $product->is_visible() );
	_prime_post_caches( array_filter( array_map( static fn( $product ) => (int) $product->get_image_id(), $products ) ), false );
	return $products;
}

/**
 * Common questions, edited in the control panel.
 */
function shreiber_product_faq(): void {
	shreiber_faq( (array) shreiber_option_value( 'product_faq' ), __( 'שאלות נפוצות', 'shreiber-theme' ) );
}

/**
 * Flashy reviews.
 */
function shreiber_product_reviews(): void {
	echo do_shortcode( '[flashy_reviews element_id="' . esc_attr( preg_replace( '/\D/', '', shreiber_option( 'flashy_element' ) ) ) . '" include_product="yes"]' );
}

/**
 * Cards of the products seen before.
 *
 * @param WP_REST_Request $request Request.
 */
function shreiber_cards_endpoint( WP_REST_Request $request ): WP_REST_Response {
	$products = shreiber_visible_products( array_slice( explode( ',', (string) $request['ids'] ), 0, 10 ) );
	ob_start();
	if ( $products ) {
		shreiber_product_row( $products );
	}
	return new WP_REST_Response( array( 'html' => ob_get_clean() ) );
}

/**
 * Register the cards route.
 */
function shreiber_cards_route(): void {
	register_rest_route(
		'shreiber/v1',
		'/cards',
		array(
			'methods'             => 'GET',
			'callback'            => 'shreiber_cards_endpoint',
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array(
					'type'     => 'string',
					'required' => true,
					'pattern'  => '^[0-9,]{1,120}$',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'shreiber_cards_route' );
