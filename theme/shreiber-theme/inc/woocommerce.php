<?php
/**
 * WooCommerce integration.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this page runs on WooCommerce's own jQuery scripts and styles.
 *
 * Cart, checkout and account do: the payment, shipping and club plugins depend on them.
 */
function shreiber_is_wc_flow(): bool {
	return is_cart() || is_checkout() || is_account_page();
}

/**
 * Drop WooCommerce's general CSS outside cart, checkout and account.
 *
 * @param array $styles Registered WooCommerce styles.
 * @return array
 */
function shreiber_wc_styles( $styles ) {
	return shreiber_is_wc_flow() ? $styles : array();
}
add_filter( 'woocommerce_enqueue_styles', 'shreiber_wc_styles' );

/**
 * Open the content wrapper on WooCommerce pages.
 */
function shreiber_wc_wrapper_start(): void {
	echo '<div class="container">';
}

/**
 * Close the content wrapper on WooCommerce pages.
 */
function shreiber_wc_wrapper_end(): void {
	echo '</div>';
}
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action( 'woocommerce_before_main_content', 'shreiber_wc_wrapper_start', 10 );
add_action( 'woocommerce_after_main_content', 'shreiber_wc_wrapper_end', 10 );

/**
 * With free shipping, hide the paid methods. Store pickup is hidden too, or stays, by the
 * setting in the control panel.
 *
 * @param array $rates Shipping rates of a package.
 * @return array
 */
function shreiber_free_shipping_only( $rates ) {
	$free = array_filter( $rates, static fn( $rate ) => 'free_shipping' === $rate->method_id );
	if ( ! $free ) {
		return $rates;
	}
	$keep = array_slice( $free, 0, 1, true );
	if ( '1' !== shreiber_option( 'hide_pickup' ) ) {
		$keep += array_filter( $rates, static fn( $rate ) => str_contains( $rate->method_id, 'pickup' ) );
	}
	return $keep;
}
add_filter( 'woocommerce_package_rates', 'shreiber_free_shipping_only', 100 );

/**
 * Rates are kept in the customer's session, so a changed setting must refresh them.
 */
function shreiber_refresh_rates(): void {
	WC_Cache_Helper::get_transient_version( 'shipping', true );
}
add_action( 'update_option_' . SHREIBER_OPTIONS, 'shreiber_refresh_rates' );
add_action( 'add_option_' . SHREIBER_OPTIONS, 'shreiber_refresh_rates' );

/**
 * Print the names of the quantity buttons, for the script that adds them.
 */
function shreiber_quantity_words(): void {
	echo '<span data-words data-less="' . esc_attr__( 'הפחתת הכמות', 'shreiber-theme' ) . '" data-more="' . esc_attr__( 'הגדלת הכמות', 'shreiber-theme' ) . '" hidden></span>';
}
add_action( 'woocommerce_after_cart', 'shreiber_quantity_words' );

/**
 * Open the column of the customer's details at checkout.
 */
function shreiber_checkout_main(): void {
	echo '<div class="checkout-main"><h2 class="screen-reader-text">' . esc_html__( 'פרטי תשלום ומשלוח', 'shreiber-theme' ) . '</h2>';
}
add_action( 'woocommerce_checkout_before_customer_details', 'shreiber_checkout_main', 0 );

/**
 * Open the column of the order at checkout.
 */
function shreiber_checkout_side(): void {
	echo '<div class="checkout-side">';
}
add_action( 'woocommerce_checkout_before_order_review_heading', 'shreiber_checkout_side', 0 );

/**
 * Close a checkout column.
 */
function shreiber_checkout_close(): void {
	echo '</div>';
}
add_action( 'woocommerce_checkout_after_customer_details', 'shreiber_checkout_close', 999 );
add_action( 'woocommerce_checkout_after_order_review', 'shreiber_checkout_close', 999 );

/**
 * The coupon question. Without the hidden label of WooCommerce, which differs from the visible words.
 */
function shreiber_coupon_question(): string {
	return esc_html__( 'יש לך קופון?', 'shreiber-theme' ) . ' <a href="#" role="button" class="showcoupon" aria-controls="woocommerce-checkout-form-coupon" aria-expanded="false">' . esc_html__( 'לחץ כאן כדי להזין את קוד הקופון שלך', 'shreiber-theme' ) . '</a>';
}
add_filter( 'woocommerce_checkout_coupon_message', 'shreiber_coupon_question' );

/**
 * Use the browser's own country list, which is lighter and works with a keyboard and a screen
 * reader. A plugin that needs WooCommerce's list still loads it.
 */
function shreiber_plain_selects(): void {
	if ( shreiber_is_wc_flow() ) {
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
}
add_action( 'wp_enqueue_scripts', 'shreiber_plain_selects', 100 );

/**
 * The patterned background of the cart page, kept in the site's uploads.
 */
function shreiber_cart_background(): void {
	$file = 'uploads/2019/08/4.jpg';
	if ( is_cart() && is_readable( WP_CONTENT_DIR . '/' . $file ) ) {
		wp_add_inline_style( 'shreiber-checkout', '.woocommerce-cart .site-main{background:url("' . esc_url( content_url( $file ) ) . '") center/600px}' );
	}
}
add_action( 'wp_enqueue_scripts', 'shreiber_cart_background', 20 );

/**
 * Always show the real cart, checkout and account on their pages.
 *
 * Elementor keeps a flat copy of what its editor saw in the page's content: an old cart with the
 * details of whoever edited it. Without Elementor that copy would be shown instead of the
 * checkout, so it is never printed.
 *
 * @param string $content Content.
 * @return string
 */
function shreiber_live_wc_pages( $content ) {
	$page = get_post();
	if ( ! $page || is_admin() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	foreach ( array(
		'cart'      => 'woocommerce_cart',
		'checkout'  => 'woocommerce_checkout',
		'myaccount' => 'woocommerce_my_account',
	) as $name => $shortcode ) {
		if ( wc_get_page_id( $name ) === $page->ID ) {
			$ready = has_shortcode( $page->post_content, $shortcode ) || str_contains( $page->post_content, '<!-- wp:woocommerce/' );
			return $ready ? $content : "[{$shortcode}]";
		}
	}
	return $content;
}
// After Elementor (9) and the paragraphs, and before the shortcodes (11).
add_filter( 'the_content', 'shreiber_live_wc_pages', 10 );
