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
