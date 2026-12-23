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
