<?php
/**
 * Product search by name and SKU: the live results under the search box, and the results page.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * The forms of a search word to look for. Hebrew writes some letters differently at the end of
 * a word, so "גרביון" and "גרביונים" share no text unless the final letter is opened.
 *
 * @param string $word One word.
 * @return string[]
 */
function shreiber_search_forms( string $word ): array {
	$final = array(
		'ך' => 'כ',
		'ם' => 'מ',
		'ן' => 'נ',
		'ף' => 'פ',
		'ץ' => 'צ',
	);
	$forms = array( $word );
	// A plural also finds the singular.
	if ( mb_strlen( $word ) > 4 && preg_match( '/^(.+)(ים|ות)$/u', $word, $match ) ) {
		$forms[] = $match[1];
		$last    = mb_substr( $match[1], -1 );
		if ( in_array( $last, $final, true ) ) {
			$forms[] = mb_substr( $match[1], 0, -1 ) . array_search( $last, $final, true );
		}
	}
	$last = mb_substr( $word, -1 );
	if ( mb_strlen( $word ) > 2 && isset( $final[ $last ] ) ) {
		$forms[] = mb_substr( $word, 0, -1 ) . $final[ $last ];
	}
	return $forms;
}

/**
 * IDs of the products that match a phrase, best first: by SKU, by the start of the name, then by name.
 * Every word must appear in the name.
 *
 * @param string $phrase Search phrase.
 * @param int    $limit  Most results to return.
 * @param bool   $admin  For the admin: any part of a SKU or a barcode, and products that customers do not find.
 * @return int[]
 */
function shreiber_search_ids( string $phrase, int $limit = 500, bool $admin = false ): array {
	global $wpdb;
	$phrase = trim( mb_substr( preg_replace( '/\s+/u', ' ', $phrase ), 0, $admin ? 150 : 80 ) );
	if ( mb_strlen( $phrase ) < 2 ) {
		return array();
	}

	// Quotes are typed in many ways or left out ("פיג'מה", "פיגמה"), so they are ignored on both sides.
	$title = 'p.post_title';
	foreach ( array( '&quot;', '"', "'", '׳', '״', '’' ) as $quote ) {
		$title = $wpdb->prepare( "REPLACE( {$title}, %s, '' )", $quote ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Built here from fixed text.
	}
	// Some SKUs hold spaces that cannot be typed.
	$code  = $wpdb->prepare( "REPLACE( CONCAT_WS( ' ', l.sku, l.global_unique_id ), %s, ' ' )", "\u{00a0}" );
	$names = array();
	$codes = array();
	foreach ( array_slice( explode( ' ', $phrase ), 0, $admin ? 12 : 6 ) as $word ) {
		$likes   = array();
		$codes[] = $code . $wpdb->prepare( ' LIKE %s', '%' . $wpdb->esc_like( $word ) . '%' );
		foreach ( shreiber_search_forms( preg_replace( '/[\'"׳״’`]/u', '', $word ) ) as $form ) {
			$likes[] = $title . $wpdb->prepare( ' LIKE %s', '%' . $wpdb->esc_like( $form ) . '%' );
		}
		$names[] = '(' . implode( ' OR ', $likes ) . ')';
	}
	$name   = implode( ' AND ', $names );
	$codes  = $admin ? implode( ' AND ', $codes ) : $wpdb->prepare( 'l.sku LIKE %s', $wpdb->esc_like( $phrase ) . '%' );
	$own    = str_replace( 'l.', 's.', $codes );
	$start  = $wpdb->esc_like( $phrase ) . '%';
	$hidden = array_filter( array_intersect_key( wc_get_product_visibility_term_ids(), array_flip( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array( 'exclude-from-search', 'outofstock' ) : array( 'exclude-from-search' ) ) ) );
	$not_in = $hidden && ! $admin ? 'AND NOT EXISTS ( SELECT 1 FROM ' . $wpdb->term_relationships . ' r WHERE r.object_id = p.ID AND r.term_taxonomy_id IN (' . implode( ',', array_map( 'absint', $hidden ) ) . ') )' : '';

	// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery -- Every part is prepared above; pages are cached by LiteSpeed.
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID,
					( ( {$own} ) OR m.ID IS NOT NULL ) AS by_sku,
					s.stock_status <> 'outofstock' AS in_stock,
					p.post_title LIKE %s AS by_start
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}wc_product_meta_lookup s ON s.product_id = p.ID
				LEFT JOIN (
					SELECT DISTINCT v.post_parent AS ID
					FROM {$wpdb->prefix}wc_product_meta_lookup l
					INNER JOIN {$wpdb->posts} v ON v.ID = l.product_id AND v.post_type = 'product_variation'
					WHERE {$codes}
				) m ON m.ID = p.ID
				WHERE p.post_type = 'product' AND p.post_status = 'publish'
					AND ( ( {$name} ) OR ( {$own} ) OR m.ID IS NOT NULL ) {$not_in}
				ORDER BY by_sku DESC, in_stock DESC, by_start DESC, p.post_date DESC, p.ID DESC
				LIMIT %d",
				$start,
				$limit
			)
		)
	);
	// phpcs:enable
}

/**
 * Use the same search on the results page.
 *
 * @param WP_Query $query Main query.
 */
function shreiber_search_query( $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || 'product' !== $query->get( 'post_type' ) ) {
		return;
	}
	$ids = shreiber_search_ids( (string) $query->get( 's' ) );
	$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	$query->set( 'shreiber_search', true );
	if ( empty( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
		$query->set( 'orderby', 'post__in' );
	}
}
add_action( 'pre_get_posts', 'shreiber_search_query', 20 );

/**
 * WordPress's own text search is not needed once the products were found.
 *
 * @param string   $where Search part of the query.
 * @param WP_Query $query Query.
 */
function shreiber_search_where( $where, $query ) {
	return $query->get( 'shreiber_search' ) ? '' : $where;
}
add_filter( 'posts_search', 'shreiber_search_where', 10, 2 );

/**
 * Live results for the search box.
 *
 * @param WP_REST_Request $request Request.
 */
function shreiber_search_endpoint( WP_REST_Request $request ): WP_REST_Response {
	$phrase = (string) $request['q'];
	$ids    = shreiber_search_ids( $phrase, 7 );
	_prime_post_caches( $ids );
	$items = array();
	foreach ( array_filter( array_map( 'wc_get_product', array_slice( $ids, 0, 6 ) ) ) as $product ) {
		$items[] = array(
			'title' => html_entity_decode( $product->get_name(), ENT_QUOTES ),
			'url'   => $product->get_permalink(),
			'image' => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail' ),
			'price' => $product->get_price_html(),
		);
	}
	$terms = mb_strlen( trim( $phrase ) ) < 2 ? array() : get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'name__like' => trim( $phrase ),
			'number'     => 3,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	$found = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$found[] = array(
			'title' => html_entity_decode( $term->name, ENT_QUOTES ),
			'url'   => get_term_link( $term ),
		);
	}
	$response = new WP_REST_Response(
		array(
			'categories' => $found,
			'products'   => $items,
			'more'       => count( $ids ) > 6,
		)
	);
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}

/**
 * Register the live search route.
 */
function shreiber_search_route(): void {
	register_rest_route(
		'shreiber/v1',
		'/search',
		array(
			'methods'             => 'GET',
			'callback'            => 'shreiber_search_endpoint',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array(
					'type'              => 'string',
					'required'          => true,
					'maxLength'         => 80,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'shreiber_search_route' );
