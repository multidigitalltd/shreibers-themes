<?php
/**
 * Catalog pages: filters, order, header band and texts.
 *
 * Filters are plain links and form fields, handled by WooCommerce's own product query, so every
 * filtered page has an address that can be shared and works without JavaScript.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Products per page: divides into rows of 3 on desktop and 2 on phones.
 */
function shreiber_products_per_page(): int {
	return 18;
}
add_filter( 'loop_shop_per_page', 'shreiber_products_per_page', 20 );

// Choosing two sizes shows products that have either of them.
add_filter( 'woocommerce_layered_nav_default_query_type', static fn() => 'or' );

/**
 * Attributes offered as filters: size and color. Found by label, as the slugs differ.
 *
 * @return array<string, string> Attribute slug and label.
 */
function shreiber_filter_attributes(): array {
	$attributes = array();
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		if ( in_array( $attribute->attribute_label, array( 'מידה', 'צבע' ), true ) ) {
			$attributes[ urldecode( $attribute->attribute_name ) ] = $attribute->attribute_label;
		}
	}
	/**
	 * Filter the attributes offered in the catalog.
	 *
	 * @param array $attributes Attribute slug and label.
	 */
	return (array) apply_filters( 'shreiber_filter_attributes', $attributes );
}

/**
 * Join the checkboxes of a form that was sent without JavaScript into the short address
 * WooCommerce reads: filter_size[]=s&filter_size[]=m becomes filter_size=s,m.
 */
function shreiber_join_filters(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public listing.
	if ( is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$joined = array();
	foreach ( $_GET as $key => $value ) {
		if ( is_array( $value ) && ( 'cats' === $key || str_starts_with( (string) $key, 'filter_' ) ) ) {
			$joined[ $key ] = implode( ',', array_filter( array_map( 'sanitize_text_field', array_filter( wp_unslash( $value ), 'is_string' ) ) ) );
		}
	}
	if ( ! $joined ) {
		return;
	}
	$keep = array_filter( array_merge( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ), $joined ), static fn( $value ) => is_string( $value ) && '' !== $value );
	$path = strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' );
	wp_safe_redirect( home_url( $path ) . '?' . http_build_query( $keep ) );
	exit;
	// phpcs:enable
}
add_action( 'wp_loaded', 'shreiber_join_filters' );

/**
 * Category IDs chosen in the filter.
 *
 * @return int[]
 */
function shreiber_chosen_categories(): array {
	$value = isset( $_GET['cats'] ) && is_string( $_GET['cats'] ) ? sanitize_text_field( wp_unslash( $_GET['cats'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
	return array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $value ) ) ) ) );
}

/**
 * Apply the category filter. Size, color and price are applied by WooCommerce.
 *
 * @param array $tax_query Taxonomy conditions of the product query.
 * @return array
 */
function shreiber_category_filter( $tax_query ) {
	$chosen = is_admin() ? array() : shreiber_chosen_categories();
	if ( $chosen ) {
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => $chosen,
		);
	}
	return $tax_query;
}
add_filter( 'woocommerce_product_query_tax_query', 'shreiber_category_filter' );

/**
 * Whether the visitor has filtered this page.
 */
function shreiber_is_filtered(): bool {
	return is_filtered() || (bool) shreiber_chosen_categories();
}

/**
 * Compare two sizes: numbers by value, then letters from small to large, then the rest.
 *
 * @param string $a Size.
 * @param string $b Size.
 */
function shreiber_compare_sizes( string $a, string $b ): int {
	$rank = static function ( string $size ): array {
		if ( preg_match( '/^\d+/', $size, $match ) && ! preg_match( '/^\d+X/i', $size ) ) {
			return array( 0, (int) $match[0], $size );
		}
		if ( preg_match( '/^(\d*)(X*)(S|M|L)\b/i', $size, $match ) ) {
			$extra = '' === $match[1] ? strlen( $match[2] ) : (int) $match[1];
			$base  = array(
				'S' => -10 - $extra,
				'M' => 0,
				'L' => 10 + $extra,
			);
			return array( 1, $base[ strtoupper( $match[3] ) ], $size );
		}
		return array( 2, 0, $size );
	};
	return $rank( $a ) <=> $rank( $b );
}

/**
 * What can be filtered on this page: terms with the number of products, and the price range.
 *
 * @return array{terms: array<string, array<int, int>>, min: int, max: int}
 */
function shreiber_facets(): array {
	global $wpdb;
	$term = is_product_taxonomy() ? get_queried_object() : null;
	$deal = is_shop() ? shreiber_current_deal() : null;
	$key  = 'shreiber_facets_' . md5( ( $term ? $term->term_id : '' ) . '|' . ( $deal ? $deal['id'] : '' ) . '|' . WC_Cache_Helper::get_transient_version( 'product' ) . WC_Cache_Helper::get_transient_version( 'product_query' ) );
	// Searches are endless, so only category pages are kept.
	$data = is_search() ? false : get_transient( $key );
	if ( is_array( $data ) ) {
		return $data;
	}

	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'tax_query'      => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Cached below.
	);
	if ( $term ) {
		$args['tax_query'][] = array(
			'taxonomy' => $term->taxonomy,
			'field'    => 'term_id',
			'terms'    => $term->term_id,
		);
	}
	if ( $deal ) {
		$found            = shreiber_deal_product_ids( $deal, shreiber_deal_has_choice( $deal ) );
		$args['post__in'] = $found ? $found : array( 0 );
	}
	if ( is_search() ) {
		$found            = shreiber_search_ids( get_search_query( false ) );
		$args['post__in'] = $found ? $found : array( 0 );
	} else {
		$hide   = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array( 'exclude-from-catalog', 'outofstock' ) : array( 'exclude-from-catalog' );
		$hidden = array_filter( array_intersect_key( wc_get_product_visibility_term_ids(), array_flip( $hide ) ) );
		if ( $hidden ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			);
		}
	}
	$ids  = array_map( 'absint', get_posts( $args ) );
	$data = array(
		'terms' => array(),
		'min'   => 0,
		'max'   => 0,
	);
	if ( $ids ) {
		$taxonomies = array( 'product_cat' );
		foreach ( array_keys( shreiber_filter_attributes() ) as $slug ) {
			$taxonomies[] = wc_attribute_taxonomy_name( $slug );
		}
		$id_list  = implode( ',', $ids );
		$tax_list = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- IDs are integers; cached below.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.taxonomy, tt.term_id, COUNT( DISTINCT r.object_id ) AS products
				FROM {$wpdb->term_relationships} r
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id
				WHERE r.object_id IN ({$id_list}) AND tt.taxonomy IN ({$tax_list})
				GROUP BY tt.taxonomy, tt.term_id",
				$taxonomies
			)
		);
		$price = $wpdb->get_row( "SELECT MIN( min_price ) AS low, MAX( max_price ) AS high FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id IN ({$id_list})" );
		// phpcs:enable
		foreach ( $rows as $row ) {
			$data['terms'][ $row->taxonomy ][ (int) $row->term_id ] = (int) $row->products;
		}
		$data['min'] = (int) floor( (float) $price->low );
		$data['max'] = (int) ceil( (float) $price->high );
	}
	if ( ! is_search() ) {
		set_transient( $key, $data, DAY_IN_SECONDS );
	}
	return $data;
}

/**
 * Category choices on this page: the children of the category, or the main categories.
 *
 * @param array<int, int> $counts Products by category in this listing.
 * @return array<int, array{value: string, label: string, color: string, checked: bool}>
 */
function shreiber_category_choices( array $counts ): array {
	$parent_id = is_product_category() ? get_queried_object_id() : 0;
	$chosen    = shreiber_chosen_categories();
	$terms     = get_terms( array( 'taxonomy' => 'product_cat' ) );
	$children  = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$children[ $term->parent ][] = $term;
	}
	$default = (int) get_option( 'default_product_cat' );
	$list    = static function ( int $parent_id, int $depth ) use ( &$list, $children, $counts, $chosen, $default ): array {
		$choices = array();
		foreach ( $children[ $parent_id ] ?? array() as $term ) {
			$below = $list( $term->term_id, $depth + 1 );
			if ( $term->term_id !== $default && ( $below || isset( $counts[ $term->term_id ] ) ) ) {
				$choices[] = array(
					'value'   => (string) $term->term_id,
					'label'   => $term->name,
					'color'   => '',
					'depth'   => $depth,
					'checked' => in_array( $term->term_id, $chosen, true ),
				);
				$choices   = array_merge( $choices, $below );
			}
		}
		return $choices;
	};
	return $list( $parent_id, 0 );
}

/**
 * Filter groups to print.
 *
 * @return array<int, array{name: string, label: string, choices: array}>
 */
function shreiber_filter_groups(): array {
	$facets = shreiber_facets();
	$groups = array(
		array(
			'name'    => 'cats',
			'label'   => __( 'קטגוריות', 'shreiber-theme' ),
			'choices' => shreiber_category_choices( $facets['terms']['product_cat'] ?? array() ),
		),
	);
	$chosen = WC_Query::get_layered_nav_chosen_attributes();
	foreach ( shreiber_filter_attributes() as $slug => $label ) {
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		$counts   = $facets['terms'][ $taxonomy ] ?? array();
		$terms    = $counts ? get_terms(
			array(
				'taxonomy' => $taxonomy,
				'include'  => array_keys( $counts ),
			)
		) : array();
		$choices  = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$choices[] = array(
				'value'   => urldecode( $term->slug ),
				'label'   => $term->name,
				'color'   => shreiber_term_color( $term ),
				'checked' => in_array( $term->slug, $chosen[ $taxonomy ]['terms'] ?? array(), true ),
			);
		}
		if ( 'מידה' === $label ) {
			usort( $choices, static fn( $a, $b ) => shreiber_compare_sizes( $a['label'], $b['label'] ) );
		}
		$groups[] = array(
			'name'    => 'filter_' . $slug,
			'label'   => $label,
			'choices' => $choices,
		);
	}
	// One choice, not chosen, filters nothing.
	return array_filter( $groups, static fn( $group ) => count( $group['choices'] ) > 1 || array_filter( array_column( $group['choices'], 'checked' ) ) );
}

/**
 * Address of this listing without filters or page number.
 */
function shreiber_listing_url(): string {
	if ( is_search() ) {
		return home_url( '/' );
	}
	$link = is_product_taxonomy() ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' );
	$deal = is_shop() ? shreiber_current_deal() : null;
	return is_wp_error( $link ) ? home_url( '/' ) : ( $deal ? shreiber_deal_url( $deal ) : $link );
}

/**
 * Title of the listing.
 */
function shreiber_listing_title(): string {
	$deal = is_shop() && ! is_search() ? shreiber_current_deal() : null;
	if ( $deal ) {
		return '' !== $deal['title'] ? $deal['title'] : shreiber_deal_text( $deal );
	}
	/* translators: %s: search phrase. */
	return is_search() ? sprintf( __( 'תוצאות חיפוש: %s', 'shreiber-theme' ), get_search_query( false ) ) : woocommerce_page_title( false );
}

/**
 * Orders WooCommerce does not have: oldest first, and by name in both directions.
 *
 * @param array  $args    Order arguments.
 * @param string $orderby Requested order.
 * @return array
 */
function shreiber_catalog_order( $args, $orderby ) {
	$orders = array(
		'date-asc'   => array( 'date ID', 'ASC' ),
		'title'      => array( 'title', 'ASC' ),
		'title-desc' => array( 'title', 'DESC' ),
	);
	// WooCommerce splits "title-desc" into the order and its direction before this filter.
	$requested = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : $orderby; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
	if ( isset( $orders[ $requested ] ) ) {
		$args['orderby'] = $orders[ $requested ][0];
		$args['order']   = $orders[ $requested ][1];
	}
	return $args;
}
add_filter( 'woocommerce_get_catalog_ordering_args', 'shreiber_catalog_order', 10, 2 );

/**
 * Print the EverXP banner after the fourth product, when its plugin has one to show.
 *
 * @param int $position Number of the product just printed.
 */
function shreiber_everxp_banner( int $position ): void {
	if ( 4 !== $position || is_paged() || '1' !== shreiber_option( 'everxp' ) || ! shortcode_exists( 'everxp_shortcode' ) ) {
		return;
	}
	$banner = do_shortcode( '[everxp_shortcode lang="en" style="1"]' );
	if ( '' !== trim( $banner ) && false === stripos( $banner, 'no matching' ) ) {
		echo '<li class="products-grid__banner">' . $banner . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup of the EverXP plugin.
	}
}

/**
 * Questions and answers that open and close without a script.
 *
 * @param array<int, array{title: string, text: string}> $items Questions.
 * @param string                                         $title Heading.
 */
function shreiber_faq( array $items, string $title ): void {
	$items = array_filter( $items, static fn( $item ) => '' !== trim( $item['title'] ?? '' ) );
	if ( ! $items ) {
		return;
	}
	echo '<section class="faq">';
	shreiber_brand_heading( $title );
	foreach ( $items as $item ) {
		echo '<details class="faq__item"><summary><span class="faq__sign">';
		shreiber_icon( 'plus', 14 );
		echo '</span>' . esc_html( $item['title'] ) . '</summary><div class="faq__answer">' . wp_kses_post( wpautop( $item['text'] ) ) . '</div></details>';
	}
	echo '</section>';
}

/**
 * Remove WooCommerce's own list markup. The theme prints it, and the hooks stay for plugins.
 */
function shreiber_unhook_loop(): void {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	remove_action( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 );
	remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
	remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
}
add_action( 'init', 'shreiber_unhook_loop' );
