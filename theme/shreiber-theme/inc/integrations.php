<?php
/**
 * Small adjustments to third-party plugins.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// The header has its own club button, so SimplyClub's top bar stays off.
add_filter( 'simply_show_top_bar', '__return_false' );

// SimplyClub's box is printed at the top of the checkout form.
add_filter( 'simply_offerbox_checkout_action', static fn() => 'woocommerce_checkout_before_customer_details' );

// A webhook is never switched off after failures: Priority and Storeman depend on them.
add_filter( 'woocommerce_max_webhook_delivery_failures', static fn() => 999999999999 );

/**
 * Add the products of the cart to the data Storeman receives. Empty when the request has no
 * cart, as in the admin or in a background task.
 *
 * @param array $fields Webhook fields.
 * @return array
 */
function shreiber_storeman_cart( $fields ) {
	$products = array();
	foreach ( function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		$product                     = $item['data'];
		$item['name']                = $product->get_name();
		$item['unitPrice']           = $product->get_price();
		$item['sku']                 = $product->get_sku();
		$item['relevent_product_id'] = $item['variation_id'] ? $item['variation_id'] : $item['product_id']; // The spelling Storeman reads.
		$products[]                  = $item;
	}
	$fields['cart_products'] = $products;
	return $fields;
}
add_filter( 'storeman_webhooks_fields', 'shreiber_storeman_cart' );

/**
 * Point a share image that Yoast SEO remembers on a former address of the site at this one.
 * Only when the same file is in the uploads here, so an outside image stays as it is.
 *
 * @param mixed $url Address of the image.
 */
function shreiber_share_image( $url ) {
	if ( ! is_string( $url ) || ! preg_match( '#^https?://([^/]+)/wp-content/uploads/([^?\#]+)#i', $url, $part ) ) {
		return $url;
	}
	$uploads = wp_get_upload_dir();
	if ( strtolower( $part[1] ) === strtolower( (string) wp_parse_url( $uploads['baseurl'], PHP_URL_HOST ) ) || 0 !== validate_file( rawurldecode( $part[2] ) ) || ! is_file( $uploads['basedir'] . '/' . rawurldecode( $part[2] ) ) ) {
		return $url;
	}
	return $uploads['baseurl'] . '/' . $part[2];
}
add_filter( 'wpseo_opengraph_image', 'shreiber_share_image' );
add_filter( 'wpseo_twitter_image', 'shreiber_share_image' );
