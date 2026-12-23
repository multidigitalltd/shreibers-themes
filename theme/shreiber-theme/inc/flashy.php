<?php
/**
 * Flashy reviews: the element on the page, and the rating in the product data Google reads.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// Public account number: it is part of the script address on every page.
const SHREIBER_FLASHY_ACCOUNT = 10219;

/**
 * Element that Flashy's own script fills with the reviews.
 *
 * @param array|string $atts Shortcode attributes.
 */
function shreiber_flashy_element( $atts ): string {
	$atts    = shortcode_atts(
		array(
			'element_id'      => '',
			'include_product' => '',
		),
		$atts,
		'flashy_reviews'
	);
	$product = 'yes' === $atts['include_product'] && is_product() ? get_queried_object_id() : 0;
	return '' === $atts['element_id'] ? '' : '<div data-inject-flashy-element="' . esc_attr( $atts['element_id'] ) . '"' . ( $product ? ' data-item-id="' . absint( $product ) . '"' : '' ) . '></div>';
}

/**
 * Register the shortcode, unless the Flashy plugin already has one.
 */
function shreiber_flashy_shortcode(): void {
	if ( ! shortcode_exists( 'flashy_reviews' ) ) {
		add_shortcode( 'flashy_reviews', 'shreiber_flashy_element' );
	}
}
add_action( 'init', 'shreiber_flashy_shortcode', 20 );

/**
 * Saved rating of a product. Never waits for Flashy: when the copy is old, a background task
 * brings a new one and the saved copy is used meanwhile.
 *
 * @param int $product_id Product.
 * @return array{avg?: float, total?: int, reviews?: array}
 */
function shreiber_flashy_rating( int $product_id ): array {
	$saved = get_post_meta( $product_id, '_shreiber_flashy', true );
	$saved = is_array( $saved ) ? $saved : array();
	if ( ( $saved['time'] ?? 0 ) < time() - DAY_IN_SECONDS && ! wp_next_scheduled( 'shreiber_flashy_refresh', array( $product_id ) ) ) {
		wp_schedule_single_event( time(), 'shreiber_flashy_refresh', array( $product_id ) );
	}
	return $saved;
}

/**
 * Bring the rating and latest reviews of a product.
 *
 * @param int $product_id Product.
 */
function shreiber_flashy_refresh( $product_id ): void {
	$product_id = absint( $product_id );
	$saved      = get_post_meta( $product_id, '_shreiber_flashy', true );
	$saved      = is_array( $saved ) ? $saved : array();
	$response   = wp_remote_get(
		add_query_arg(
			array(
				'account_id' => SHREIBER_FLASHY_ACCOUNT,
				'item_id'    => $product_id,
				'limit'      => 5,
				'page'       => 1,
				'sort'       => 'relevance',
				'sort_dir'   => 'desc',
			),
			'https://api.flashy.app/thunder/reviews'
		),
		array( 'timeout' => 10 )
	);
	$body       = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
	if ( ! empty( $body['success'] ) && is_array( $body['data'] ?? null ) ) {
		$data    = $body['data'];
		$reviews = array();
		foreach ( array_slice( (array) ( $data['results'] ?? array() ), 0, 5 ) as $review ) {
			if ( ! empty( $review['stars'] ) && ! empty( $review['name'] ) ) {
				$reviews[] = array(
					'name'  => sanitize_text_field( $review['name'] ),
					'stars' => min( 5, absint( $review['stars'] ) ),
					'date'  => absint( $review['created_at'] ?? 0 ),
					'text'  => sanitize_textarea_field( $review['review'] ?? '' ),
				);
			}
		}
		$saved = array(
			'avg'     => (float) ( $data['product']['average_rating'] ?? $data['stats']['avg'] ?? 0 ),
			'total'   => absint( $data['product']['total_reviews'] ?? $data['total'] ?? 0 ),
			'reviews' => $reviews,
		);
	}
	// After a failure the old rating stays, and the next try is a day later.
	$saved['time'] = time();
	update_post_meta( $product_id, '_shreiber_flashy', $saved );
}
add_action( 'shreiber_flashy_refresh', 'shreiber_flashy_refresh' );

/**
 * Add the rating to WooCommerce's product data.
 *
 * @param array      $markup  Structured data.
 * @param WC_Product $product Product.
 * @return array
 */
function shreiber_flashy_schema( $markup, $product ) {
	$data = shreiber_flashy_rating( $product->get_id() );
	if ( empty( $data['total'] ) || empty( $data['avg'] ) ) {
		return $markup;
	}
	$markup['aggregateRating'] = array(
		'@type'       => 'AggregateRating',
		'ratingValue' => round( $data['avg'], 2 ),
		'reviewCount' => $data['total'],
		'bestRating'  => 5,
		'worstRating' => 1,
	);
	$markup['review']          = array_map(
		static fn( $review ) => array(
			'@type'         => 'Review',
			'author'        => array(
				'@type' => 'Person',
				'name'  => $review['name'],
			),
			'datePublished' => gmdate( 'Y-m-d', $review['date'] ),
			'reviewBody'    => $review['text'],
			'reviewRating'  => array(
				'@type'       => 'Rating',
				'ratingValue' => $review['stars'],
				'bestRating'  => 5,
				'worstRating' => 1,
			),
		),
		$data['reviews']
	);
	if ( ! $markup['review'] ) {
		unset( $markup['review'] );
	}
	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'shreiber_flashy_schema', 10, 2 );
