<?php
/**
 * Size charts: one library, attached to categories or to single products.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_CHART            = 'shreiber_size_chart';
const SHREIBER_CHART_CATEGORIES = '_shreiber_chart_categories';
const SHREIBER_CHART_PRODUCT    = '_shreiber_size_chart';
const SHREIBER_TABS             = '_shreiber_tabs';

/**
 * Register the library.
 */
function shreiber_register_charts(): void {
	register_post_type(
		SHREIBER_CHART,
		array(
			'labels'          => array(
				'name'          => __( 'טבלאות מידות', 'shreiber-theme' ),
				'singular_name' => __( 'טבלת מידות', 'shreiber-theme' ),
				'add_new'       => __( 'טבלה חדשה', 'shreiber-theme' ),
				'add_new_item'  => __( 'טבלת מידות חדשה', 'shreiber-theme' ),
				'edit_item'     => __( 'עריכת טבלת מידות', 'shreiber-theme' ),
				'search_items'  => __( 'חיפוש טבלאות', 'shreiber-theme' ),
				'not_found'     => __( 'אין עדיין טבלאות מידות.', 'shreiber-theme' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'shreiber',
			'capability_type' => 'product',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor' ),
		)
	);
}
add_action( 'init', 'shreiber_register_charts' );

/**
 * Charts attached to categories: category ID to chart ID.
 *
 * @return array<int, int>
 */
function shreiber_chart_map(): array {
	$map = get_transient( 'shreiber_chart_map' );
	if ( is_array( $map ) ) {
		return $map;
	}
	$map    = array();
	$charts = get_posts(
		array(
			'post_type' => SHREIBER_CHART,
			'nopaging'  => true,
			'orderby'   => 'date',
			'order'     => 'ASC',
		)
	);
	foreach ( $charts as $chart ) {
		foreach ( (array) get_post_meta( $chart->ID, SHREIBER_CHART_CATEGORIES, true ) as $category ) {
			if ( $category ) {
				$map[ (int) $category ] = $chart->ID;
			}
		}
	}
	set_transient( 'shreiber_chart_map', $map, WEEK_IN_SECONDS );
	return $map;
}

/**
 * Forget the map when a chart changes.
 *
 * @param int $post_id Post.
 */
function shreiber_forget_chart_map( $post_id ): void {
	if ( SHREIBER_CHART === get_post_type( $post_id ) ) {
		delete_transient( 'shreiber_chart_map' );
	}
}
add_action( 'save_post', 'shreiber_forget_chart_map', 99 );
add_action( 'trashed_post', 'shreiber_forget_chart_map' );
add_action( 'untrashed_post', 'shreiber_forget_chart_map' );
add_action( 'before_delete_post', 'shreiber_forget_chart_map' );

/**
 * The chart of a product: its own, or that of its closest category.
 *
 * @param int $product_id Product.
 */
function shreiber_product_chart( int $product_id ): ?WP_Post {
	$own = (int) get_post_meta( $product_id, SHREIBER_CHART_PRODUCT, true );
	if ( -1 === $own ) {
		return null;
	}
	$found = $own;
	$map   = $own ? array() : shreiber_chart_map();
	if ( $map ) {
		$best = -1;
		foreach ( wc_get_product_term_ids( $product_id, 'product_cat' ) as $category ) {
			$line = array_merge( array( $category ), get_ancestors( $category, 'product_cat', 'taxonomy' ) );
			foreach ( $line as $index => $id ) {
				// The deeper the category that holds the chart, the better the match.
				$depth = count( $line ) - $index;
				if ( isset( $map[ $id ] ) && $depth > $best ) {
					$best  = $depth;
					$found = $map[ $id ];
				}
			}
		}
	}
	$chart = $found ? get_post( $found ) : null;
	return $chart && SHREIBER_CHART === $chart->post_type && 'publish' === $chart->post_status ? $chart : null;
}

/**
 * Custom tabs saved on a product by the "Custom Product Tabs" plugin.
 *
 * @param int $product_id Product.
 * @return array<int, array{title: string, content: string}>
 */
function shreiber_saved_tabs( int $product_id ): array {
	$saved = get_post_meta( $product_id, 'yikes_woo_products_tabs', true );
	if ( is_string( $saved ) && is_serialized( $saved ) ) {
		// Saved twice over by the plugin. Only plain values are read, never objects.
		$saved = unserialize( $saved, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- No objects.
	}
	// The copy made by the import, for when the plugin and its data are deleted.
	$saved = is_array( $saved ) ? $saved : get_post_meta( $product_id, SHREIBER_TABS, true );
	$tabs  = array();
	foreach ( is_array( $saved ) ? $saved : array() as $tab ) {
		if ( is_array( $tab ) && '' !== trim( (string) ( $tab['title'] ?? '' ) ) && '' !== trim( (string) ( $tab['content'] ?? '' ) ) ) {
			$tabs[] = array(
				'title'   => (string) $tab['title'],
				'content' => (string) $tab['content'],
			);
		}
	}
	return $tabs;
}

/**
 * Whether a tab title is that of a size chart.
 *
 * @param string $title Tab title.
 */
function shreiber_is_chart_title( string $title ): bool {
	return 1 === preg_match( '/^טבלת מי?דות/u', trim( wp_strip_all_tags( $title ) ) );
}

/**
 * Add the size chart and the saved custom tabs to the product tabs.
 *
 * @param array $tabs Product tabs.
 * @return array
 */
function shreiber_product_tabs( $tabs ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return $tabs;
	}
	$chart = shreiber_product_chart( $product->get_id() );
	// The old plugin is still active: its tabs are already in the list.
	foreach ( $tabs as $key => $tab ) {
		if ( $chart && shreiber_is_chart_title( (string) ( $tab['title'] ?? '' ) ) ) {
			unset( $tabs[ $key ] );
		}
	}
	if ( ! class_exists( 'YIKES_Custom_Product_Tabs' ) ) {
		foreach ( shreiber_saved_tabs( $product->get_id() ) as $index => $saved ) {
			if ( $chart && shreiber_is_chart_title( $saved['title'] ) ) {
				continue;
			}
			$tabs[ 'custom-' . $index ] = array(
				'title'    => wp_strip_all_tags( $saved['title'] ),
				'priority' => 40 + $index,
				'callback' => 'shreiber_tab_content',
				'content'  => $saved['content'],
			);
		}
	}
	if ( $chart ) {
		$tabs['size-chart'] = array(
			'title'    => __( 'טבלת מידות', 'shreiber-theme' ),
			'priority' => 30,
			'callback' => 'shreiber_tab_content',
			'content'  => $chart->post_content,
		);
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'shreiber_product_tabs', 98 );

/**
 * Print a saved tab. Wide tables scroll inside their own box.
 *
 * @param string $key Tab key.
 * @param array  $tab Tab.
 */
function shreiber_tab_content( $key, $tab ): void {
	unset( $key );
	$html = do_shortcode( wpautop( wp_kses_post( $tab['content'] ) ) );
	$html = str_replace( '<table', '<div class="table-scroll" role="region" tabindex="0" aria-label="' . esc_attr( $tab['title'] ) . '"><table', $html );
	echo str_replace( '</table>', '</table></div>', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cleaned above, before shortcodes ran.
}

/**
 * Print a link to the size chart tab, above the add to cart button.
 */
function shreiber_chart_link(): void {
	foreach ( apply_filters( 'woocommerce_product_tabs', array() ) as $key => $tab ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce filter.
		if ( shreiber_is_chart_title( (string) ( $tab['title'] ?? '' ) ) ) {
			echo '<p class="chart-link"><a href="#tab-' . esc_attr( $key ) . '">' . esc_html__( 'טבלת מידות', 'shreiber-theme' ) . '</a></p>';
			return;
		}
	}
}
add_action( 'woocommerce_before_single_variation', 'shreiber_chart_link', 5 );
