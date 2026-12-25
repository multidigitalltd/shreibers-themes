<?php
/**
 * Editing size charts, attaching them, and importing those kept on single products.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the category list to the chart screen.
 */
function shreiber_chart_boxes(): void {
	add_meta_box( 'shreiber-chart-categories', __( 'להציג במוצרים של', 'shreiber-theme' ), 'shreiber_chart_categories_box', SHREIBER_CHART, 'side' );
}
add_action( 'add_meta_boxes', 'shreiber_chart_boxes' );

/**
 * Print the category list.
 *
 * @param WP_Post $post Chart.
 */
function shreiber_chart_categories_box( WP_Post $post ): void {
	$chosen = array_map( 'absint', (array) get_post_meta( $post->ID, SHREIBER_CHART_CATEGORIES, true ) );
	wp_nonce_field( 'shreiber_chart', 'shreiber_chart_nonce' );
	echo '<p>' . esc_html__( 'הטבלה תופיע בכל המוצרים של הקטגוריות המסומנות ותתי הקטגוריות שלהן. טבלה שנבחרה במוצר עצמו גוברת.', 'shreiber-theme' ) . '</p>';
	echo '<div style="max-height:320px;overflow:auto">';
	foreach ( shreiber_panel_categories() as $category ) {
		echo '<label style="display:block;margin:4px 0"><input type="checkbox" name="shreiber_chart_categories[]" value="' . absint( $category['id'] ) . '"' . checked( in_array( $category['id'], $chosen, true ), true, false ) . '> ' . esc_html( $category['name'] ) . '</label>';
	}
	echo '</div>';
}

/**
 * Save the categories of a chart.
 *
 * @param int $post_id Chart.
 */
function shreiber_save_chart( $post_id ): void {
	if ( ! isset( $_POST['shreiber_chart_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shreiber_chart_nonce'] ), 'shreiber_chart' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$categories = isset( $_POST['shreiber_chart_categories'] ) ? array_values( array_filter( array_map( 'absint', (array) $_POST['shreiber_chart_categories'] ) ) ) : array();
	update_post_meta( $post_id, SHREIBER_CHART_CATEGORIES, $categories );
}
add_action( 'save_post_' . SHREIBER_CHART, 'shreiber_save_chart' );

/**
 * Print the chart choice on the product screen.
 */
function shreiber_product_chart_field(): void {
	$options = array(
		'0'  => __( 'לפי הקטגוריה', 'shreiber-theme' ),
		'-1' => __( 'בלי טבלה', 'shreiber-theme' ),
	);
	foreach ( get_posts(
		array(
			'post_type' => SHREIBER_CHART,
			'nopaging'  => true,
			'orderby'   => 'title',
			'order'     => 'ASC',
		)
	) as $chart ) {
		$options[ (string) $chart->ID ] = $chart->post_title;
	}
	woocommerce_wp_select(
		array(
			'id'      => SHREIBER_CHART_PRODUCT,
			'label'   => __( 'טבלת מידות', 'shreiber-theme' ),
			'options' => $options,
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'shreiber_product_chart_field' );

/**
 * Save the choice. WooCommerce has already checked the nonce of the product screen.
 *
 * @param WC_Product $product Product being saved.
 */
function shreiber_save_product_chart( $product ): void {
	if ( ! isset( $_POST[ SHREIBER_CHART_PRODUCT ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$chart = (int) $_POST[ SHREIBER_CHART_PRODUCT ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( $chart ) {
		$product->update_meta_data( SHREIBER_CHART_PRODUCT, $chart );
	} else {
		$product->delete_meta_data( SHREIBER_CHART_PRODUCT );
	}
}
add_action( 'woocommerce_admin_process_product_object', 'shreiber_save_product_chart' );

/**
 * Turn the size charts typed on single products into library charts. Identical charts become
 * one. The old data stays on the products, so running this again changes nothing.
 *
 * @return array{charts: int, products: int}
 */
function shreiber_import_charts(): array {
	$result = array(
		'charts'   => 0,
		'products' => 0,
	);
	$known  = array();
	foreach ( get_posts(
		array(
			'post_type'   => SHREIBER_CHART,
			'post_status' => 'any',
			'nopaging'    => true,
		)
	) as $chart ) {
		$known[ (string) get_post_meta( $chart->ID, '_shreiber_chart_hash', true ) ] = $chart->ID;
	}
	$products = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => 'yikes_woo_products_tabs', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs once, from the panel.
		)
	);
	foreach ( $products as $product_id ) {
		$other = array_values( array_filter( shreiber_saved_tabs( $product_id ), static fn( $tab ) => ! shreiber_is_chart_title( $tab['title'] ) ) );
		if ( $other ) {
			update_post_meta( $product_id, SHREIBER_TABS, wp_slash( $other ) );
		}
		if ( get_post_meta( $product_id, SHREIBER_CHART_PRODUCT, true ) ) {
			continue;
		}
		foreach ( shreiber_saved_tabs( $product_id ) as $tab ) {
			if ( ! shreiber_is_chart_title( $tab['title'] ) ) {
				continue;
			}
			// Cells are kept apart, so "1 | 23" and "12 | 3" stay different charts.
			$text = preg_replace( '/\s+/u', '', wp_strip_all_tags( str_replace( array( '</td>', '</th>', '</tr>' ), array( '|', '|', '/' ), $tab['content'] ) ) );
			$hash = md5( $text . ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)/', $tab['content'], $images ) ? implode( '', $images[1] ) : '' ) );
			if ( ! isset( $known[ $hash ] ) ) {
				$title    = trim( wp_strip_all_tags( $tab['title'] ) );
				$chart_id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => SHREIBER_CHART,
							'post_status'  => 'publish',
							// Many charts have the same general name, so the first product is added to tell them apart.
							'post_title'   => 'טבלת מידות' === $title ? $title . ': ' . html_entity_decode( get_the_title( $product_id ), ENT_QUOTES ) : $title,
							'post_content' => $tab['content'],
						)
					)
				);
				if ( ! $chart_id || is_wp_error( $chart_id ) ) {
					break;
				}
				update_post_meta( $chart_id, '_shreiber_chart_hash', $hash );
				$known[ $hash ] = $chart_id;
				++$result['charts'];
			}
			update_post_meta( $product_id, SHREIBER_CHART_PRODUCT, $known[ $hash ] );
			++$result['products'];
			break;
		}
	}
	return $result;
}
