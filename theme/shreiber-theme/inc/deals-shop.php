<?php
/**
 * Deals in the shop: discounted prices, the note on the product page, and the page of a deal.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a deal changes the price of the product itself. Such a discount has no condition
 * that depends on the cart, so it is shown everywhere as a normal sale price.
 *
 * @param array<string, mixed> $deal Deal.
 */
function shreiber_is_price_deal( array $deal ): bool {
	return 'simple' === $deal['type'] && '' === $deal['coupon'] && '1' !== $deal['members'] && 0.0 === (float) $deal['min_cart'] && '1' === $deal['with_coupons'];
}

/**
 * Whether prices may change in this request. The admin and the API that Priority and other
 * systems use must see the stored prices.
 */
function shreiber_prices_open(): bool {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return false;
	}
	$route = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
	return ! preg_match( '~/?wc/v\d|/wc-~', $route );
}

/**
 * Price of a product after a price deal, or null when there is none.
 *
 * @param WC_Product $product Product or variation.
 */
function shreiber_deal_price( WC_Product $product ): ?float {
	static $prices = array();
	if ( ! shreiber_prices_open() || $product->is_type( array( 'variable', 'grouped' ) ) || '' === $product->get_price( 'edit' ) ) {
		return null;
	}
	$price = (float) $product->get_price( 'edit' );
	$key   = $product->get_id() . '|' . $price . '|' . WC_Cache_Helper::get_transient_version( 'product' );
	if ( ! array_key_exists( $key, $prices ) ) {
		$prices[ $key ] = null;
		foreach ( shreiber_live_deals() as $deal ) {
			if ( shreiber_is_price_deal( $deal ) && shreiber_deal_covers( $deal, $product ) ) {
				$agorot = (int) round( $price * 100 );
				$saved  = shreiber_unit_discount( $agorot, $deal['kind'], $deal['value'] );
				if ( $saved ) {
					$prices[ $key ] = ( $agorot - $saved ) / 100;
				}
				break;
			}
		}
	}
	return $prices[ $key ];
}

/**
 * Replace the price and the sale price.
 *
 * @param string     $price   Stored price.
 * @param WC_Product $product Product or variation.
 * @return string
 */
function shreiber_filter_price( $price, $product ) {
	$deal = shreiber_deal_price( $product );
	return null === $deal ? $price : (string) $deal;
}
foreach ( array( 'woocommerce_product_get_', 'woocommerce_product_variation_get_' ) as $shreiber_prefix ) {
	add_filter( $shreiber_prefix . 'price', 'shreiber_filter_price', 20, 2 );
	add_filter( $shreiber_prefix . 'sale_price', 'shreiber_filter_price', 20, 2 );
}

/**
 * The same, in the kept price range of a variable product.
 *
 * @param string     $price     Stored price.
 * @param WC_Product $variation Variation.
 * @return string
 */
function shreiber_filter_range( $price, $variation ) {
	return shreiber_filter_price( $price, $variation );
}
add_filter( 'woocommerce_variation_prices_price', 'shreiber_filter_range', 20, 2 );
add_filter( 'woocommerce_variation_prices_sale_price', 'shreiber_filter_range', 20, 2 );

/**
 * Keep a separate price range for every state of the price deals.
 *
 * @param array $hash Parts of the key.
 * @return array
 */
function shreiber_range_key( $hash ) {
	$hash[] = shreiber_prices_open() ? md5( (string) wp_json_encode( array_filter( shreiber_live_deals(), 'shreiber_is_price_deal' ) ) ) : '';
	return $hash;
}
add_filter( 'woocommerce_get_variation_prices_hash', 'shreiber_range_key' );

/**
 * Deals that cover a product, for display.
 *
 * @param WC_Product $product Product.
 * @return array<int, array<string, mixed>>
 */
function shreiber_product_deals( WC_Product $product ): array {
	return array_values( array_filter( shreiber_live_deals(), static fn( $deal ) => shreiber_deal_covers( $deal, $product, true ) ) );
}

/**
 * Address of the page with all the products of a deal. Empty for a deal on the whole store.
 *
 * @param array<string, mixed> $deal Deal.
 */
function shreiber_deal_url( array $deal ): string {
	return 'all' === $deal['target'] && ! shreiber_deal_has_choice( $deal ) ? '' : add_query_arg( 'deal', $deal['id'], wc_get_page_permalink( 'shop' ) );
}

/**
 * Print the deals of the product under its price.
 */
function shreiber_product_deal_notes(): void {
	global $product;
	foreach ( shreiber_product_deals( $product ) as $deal ) {
		if ( '1' !== $deal['show_note'] ) {
			continue;
		}
		/* translators: %s: the deal in words. */
		$note = '' !== $deal['note'] ? $deal['note'] : sprintf( __( 'מבצע: %s', 'shreiber-theme' ), shreiber_deal_text( $deal ) );
		if ( '' !== $deal['coupon'] ) {
			/* translators: %s: coupon code. */
			$note .= ' ' . sprintf( __( '(עם הקוד %s)', 'shreiber-theme' ), $deal['coupon'] );
		}
		$url = shreiber_is_price_deal( $deal ) ? '' : shreiber_deal_url( $deal );
		echo '<p class="deal-note">' . esc_html( $note );
		if ( '' !== $url ) {
			echo ' <a href="' . esc_url( $url ) . '">' . esc_html( shreiber_deal_has_choice( $deal ) ? __( 'לכל המבחר', 'shreiber-theme' ) : __( 'לכל מוצרי המבצע', 'shreiber-theme' ) ) . '</a>';
		}
		echo '</p>';
	}
}
add_action( 'woocommerce_single_product_summary', 'shreiber_product_deal_notes', 15 );

/**
 * The deal whose page is shown, if any.
 *
 * @return array<string, mixed>|null
 */
function shreiber_current_deal(): ?array {
	$id = isset( $_GET['deal'] ) && is_string( $_GET['deal'] ) ? sanitize_key( $_GET['deal'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
	foreach ( '' === $id ? array() : shreiber_live_deals() as $deal ) {
		if ( $id === $deal['id'] && '' !== shreiber_deal_url( $deal ) ) {
			return $deal;
		}
	}
	return null;
}

/**
 * Show only the products of the deal: those the customer chooses from, when it has a choice.
 *
 * @param WP_Query $query Product query.
 */
function shreiber_deal_listing( $query ): void {
	$deal = is_shop() ? shreiber_current_deal() : null;
	if ( $deal ) {
		$ids = shreiber_deal_product_ids( $deal, shreiber_deal_has_choice( $deal ) );
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}
}
add_action( 'woocommerce_product_query', 'shreiber_deal_listing' );
