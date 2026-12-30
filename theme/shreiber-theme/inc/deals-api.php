<?php
/**
 * Requests of the deals screen: product search, and the live check of a deal.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the routes. Only shop managers may call them.
 */
function shreiber_deal_routes(): void {
	$allowed = static fn() => current_user_can( SHREIBER_PANEL_CAP );
	register_rest_route(
		'shreiber/v1',
		'/pick',
		array(
			'methods'             => 'GET',
			'callback'            => 'shreiber_pick_products',
			'permission_callback' => $allowed,
			'args'                => array(
				'q' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		'shreiber/v1',
		'/deal-check',
		array(
			'methods'             => 'POST',
			'callback'            => 'shreiber_check_deal',
			'permission_callback' => $allowed,
		)
	);
}
add_action( 'rest_api_init', 'shreiber_deal_routes' );

/**
 * Name of a product or a variation, for the screen.
 *
 * Many products share a name, so the screen shows the SKU beside it.
 *
 * @param WC_Product $product Product.
 */
function shreiber_pick_title( WC_Product $product ): string {
	$name = shreiber_pick_name( $product );
	$sku  = trim( str_replace( "\u{00a0}", ' ', (string) $product->get_sku() ) );
	/* translators: %s: SKU. */
	return '' === $sku || $sku === $name ? $name : $name . ' · ' . sprintf( __( 'מק"ט %s', 'shreiber-theme' ), $sku );
}

/**
 * Name of a product or a variation, as it is.
 *
 * @param WC_Product $product Product.
 */
function shreiber_pick_name( WC_Product $product ): string {
	$name = $product->get_name();
	if ( $product->is_type( 'variation' ) ) {
		$name = get_the_title( $product->get_parent_id() ) . ' (' . wc_get_formatted_variation( $product, true, false ) . ')';
	}
	return html_entity_decode( $name, ENT_QUOTES );
}

/**
 * Find products by name or SKU. A product with variations is followed by each of them, so a
 * deal can cover one size only.
 *
 * @param WP_REST_Request $request Request.
 * @return array<int, array{id: int, title: string, image: string, part: bool}>
 */
function shreiber_pick_products( WP_REST_Request $request ): array {
	$found = array();
	foreach ( shreiber_search_ids( $request['q'], 20, true ) as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product ) {
			continue;
		}
		$children = $product->is_type( 'variable' ) ? $product->get_children() : array();
		$found[]  = array(
			'id'    => $id,
			'title' => shreiber_pick_title( $product ) . ( $children ? ' – ' . __( 'כל האפשרויות', 'shreiber-theme' ) : '' ),
			'image' => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail' ),
			'part'  => false,
		);
		foreach ( $children as $child ) {
			$variation = wc_get_product( $child );
			if ( $variation ) {
				$found[] = array(
					'id'    => $child,
					'title' => shreiber_pick_title( $variation ),
					'image' => '',
					'part'  => true,
				);
			}
		}
	}
	return $found;
}

/**
 * Describe a deal as it is typed, and warn about mistakes.
 *
 * @param WP_REST_Request $request Request with the deal as JSON.
 * @return array{text: string, warnings: string[]}
 */
function shreiber_check_deal( WP_REST_Request $request ): array {
	$deals = shreiber_clean_deals( array( $request->get_json_params() ) );
	if ( ! $deals ) {
		return array(
			'text'     => '',
			'warnings' => array( __( 'סוג המבצע לא מוכר.', 'shreiber-theme' ) ),
		);
	}
	$deal = $deals[0];
	$ids  = shreiber_deal_product_ids( $deal );
	$text = shreiber_deal_text( $deal ) . ' · ' . ( 'all' === $deal['target']
		? __( 'כל המוצרים באתר', 'shreiber-theme' )
		/* translators: %d: number of products. */
		: sprintf( _n( 'מוצר אחד', '%d מוצרים', count( $ids ), 'shreiber-theme' ), count( $ids ) ) ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
	return array(
		'text'     => $text,
		'warnings' => shreiber_deal_warnings( $deal, $ids ),
	);
}

/**
 * Mistakes that would make a deal do nothing, or something its author did not mean.
 *
 * @param array<string, mixed> $deal Deal.
 * @param int[]                $ids  Products it covers.
 * @return string[]
 */
function shreiber_deal_warnings( array $deal, array $ids ): array {
	$warnings = array();
	if ( 'chosen' === $deal['target'] && ! $ids ) {
		$warnings[] = __( 'לא נבחרו מוצרים, ולכן המבצע לא יחול.', 'shreiber-theme' );
	}
	if ( shreiber_deal_has_choice( $deal ) && ! shreiber_deal_product_ids( $deal, true ) ) {
		$warnings[] = __( 'לא נבחר מגוון שממנו הלקוח בוחר.', 'shreiber-theme' );
	}
	if ( in_array( $deal['type'], array( 'bundle', 'ladder', 'tiers' ), true ) && ! $deal[ 'bundle' === $deal['type'] ? 'packs' : 'steps' ] ) {
		$warnings[] = __( 'חסרה לפחות שורה אחת.', 'shreiber-theme' );
	}
	$ends = shreiber_time( $deal['to'] );
	if ( $ends && ( $ends <= time() || $ends <= (int) shreiber_time( $deal['from'] ) ) ) {
		$warnings[] = __( 'תאריך הסיום כבר עבר או מוקדם מההתחלה.', 'shreiber-theme' );
	}
	if ( 'bundle' === $deal['type'] && $ids ) {
		// The price range is kept by WooCommerce, so even hundreds of products are quick to check.
		global $wpdb;
		$list = implode( ',', array_map( 'absint', $ids ) );
		$high = (float) $wpdb->get_var( "SELECT MAX( max_price ) FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id IN ({$list})" ); // phpcs:ignore WordPress.DB -- IDs are integers; checked live in the admin.
		foreach ( $deal['packs'] as $pack ) {
			if ( $pack['price'] <= 0 ) {
				$warnings[] = __( 'חסר מחיר למארז. מחיר 0 נותן את המוצרים בחינם.', 'shreiber-theme' );
			} elseif ( $pack['price'] >= $high * $pack['qty'] ) {
				/* translators: 1: pack, 2: normal price. */
				$warnings[] = sprintf( __( 'המארז %1$s לא זול מהמחיר הרגיל (%2$s), ולכן לא יחול.', 'shreiber-theme' ), $pack['qty'] . ' ב-' . shreiber_shekels( $pack['price'] ), shreiber_shekels( $high * $pack['qty'] ) );
			}
		}
	}
	return $warnings;
}
