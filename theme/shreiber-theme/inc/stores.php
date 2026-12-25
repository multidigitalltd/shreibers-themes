<?php
/**
 * Stores: the chain's branches, pickup points and shops that sell the brand, kept in one place.
 *
 * The content type and the area taxonomy have the names and addresses they had in JetEngine.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_STORE        = 'stores';
const SHREIBER_AREA         = 'area';
const SHREIBER_STORE_META   = '_shreiber_store';
const SHREIBER_STORE_BRANCH = '_shreiber_branch';
const SHREIBER_STORE_PICKUP = '_shreiber_pickup';
const SHREIBER_STORE_SOURCE = '_shreiber_store_source';

/**
 * Details of a store.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_store_fields(): array {
	return array(
		'address'      => array(
			'type'  => 'text',
			'label' => __( 'כתובת', 'shreiber-theme' ),
		),
		'phone'        => array(
			'type'  => 'text',
			'label' => __( 'טלפון', 'shreiber-theme' ),
		),
		'hours'        => array(
			'type'  => 'textarea',
			'label' => __( 'שעות פתיחה', 'shreiber-theme' ),
		),
		'map'          => array(
			'type'  => 'text',
			'label' => __( 'חיפוש במפה', 'shreiber-theme' ),
			'help'  => __( 'ריק = לפי הכתובת והעיר. אפשר גם להדביק קישור ל-Waze או לגוגל מפות.', 'shreiber-theme' ),
		),
		'note'         => array(
			'type'  => 'textarea',
			'label' => __( 'הערה בכרטיס החנות', 'shreiber-theme' ),
		),
		'pickup_label' => array(
			'type'   => 'textarea',
			'pickup' => true,
			'label'  => __( 'הטקסט ברשימת הסניפים בקופה', 'shreiber-theme' ),
			'help'   => __( 'נשמר בהזמנה, ומופיע במייל ובמערכות המשלוחים. ריק = עיר, כתובת, שעות וטלפון.', 'shreiber-theme' ),
		),
		'pickup_time'  => array(
			'type'   => 'text',
			'pickup' => true,
			'label'  => __( 'זמן אספקה לסניף', 'shreiber-theme' ),
			'help'   => __( 'מוצג בקופה אחרי בחירת הסניף, ובהזמנה. למשל: 1–3 ימי עסקים.', 'shreiber-theme' ),
		),
		'cost'         => array(
			'type'   => 'money',
			'pickup' => true,
			'label'  => __( 'תוספת מחיר לאיסוף מהסניף (₪)', 'shreiber-theme' ),
		),
		'email'        => array(
			'type'   => 'text',
			'pickup' => true,
			'label'  => __( 'מייל הסניף, לקבלת עותק של הזמנות איסוף', 'shreiber-theme' ),
			'help'   => __( 'ריק = לא נשלח. אפשר כמה כתובות עם פסיק ביניהן.', 'shreiber-theme' ),
		),
	);
}

/**
 * Register the content type and the taxonomy, unless JetEngine still does.
 */
function shreiber_register_stores(): void {
	if ( ! post_type_exists( SHREIBER_STORE ) ) {
		register_post_type(
			SHREIBER_STORE,
			array(
				'labels'          => array(
					'name'               => __( 'חנויות', 'shreiber-theme' ),
					'singular_name'      => __( 'חנות', 'shreiber-theme' ),
					'menu_name'          => __( 'חנויות ואיסוף', 'shreiber-theme' ),
					'all_items'          => __( 'כל החנויות', 'shreiber-theme' ),
					'add_new'            => __( 'הוספת חנות', 'shreiber-theme' ),
					'add_new_item'       => __( 'הוספת חנות', 'shreiber-theme' ),
					'edit_item'          => __( 'עריכת חנות', 'shreiber-theme' ),
					'view_item'          => __( 'צפייה בחנות', 'shreiber-theme' ),
					'search_items'       => __( 'חיפוש חנויות', 'shreiber-theme' ),
					'not_found'          => __( 'לא נמצאו חנויות.', 'shreiber-theme' ),
					'not_found_in_trash' => __( 'אין חנויות באשפה.', 'shreiber-theme' ),
				),
				'public'          => true,
				'has_archive'     => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-store',
				'menu_position'   => 57,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => array( 'title', 'page-attributes' ),
			)
		);
	}
	if ( ! taxonomy_exists( SHREIBER_AREA ) ) {
		register_taxonomy(
			SHREIBER_AREA,
			SHREIBER_STORE,
			array(
				'labels'            => array(
					'name'          => __( 'ערים', 'shreiber-theme' ),
					'singular_name' => __( 'עיר', 'shreiber-theme' ),
					'add_new_item'  => __( 'הוספת עיר', 'shreiber-theme' ),
					'edit_item'     => __( 'עריכת עיר', 'shreiber-theme' ),
					'search_items'  => __( 'חיפוש ערים', 'shreiber-theme' ),
					'all_items'     => __( 'כל הערים', 'shreiber-theme' ),
					'not_found'     => __( 'לא נמצאו ערים.', 'shreiber-theme' ),
				),
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
			)
		);
	}
	register_taxonomy_for_object_type( SHREIBER_AREA, SHREIBER_STORE );
}
add_action( 'init', 'shreiber_register_stores', 20 );

/**
 * WordPress keeps the list of addresses, so it is built again once after JetEngine or the
 * theme takes over the content type.
 */
function shreiber_store_addresses(): void {
	$owner = class_exists( 'Jet_Engine' ) ? 'jet' : SHREIBER_STORE;
	if ( get_option( 'shreiber_store_owner' ) !== $owner ) {
		update_option( 'shreiber_store_owner', $owner );
		flush_rewrite_rules( false );
	}
}
add_action( 'admin_init', 'shreiber_store_addresses' );

/**
 * Details of one store.
 *
 * @param int $id Store.
 * @return array{address: string, phone: string, hours: string, map: string, note: string, pickup_label: string, pickup_time: string, cost: float, email: string, city: string, title: string}
 */
function shreiber_store( int $id ): array {
	$terms = get_the_terms( $id, SHREIBER_AREA );
	return array(
		'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
		'city'  => is_array( $terms ) ? $terms[0]->name : '',
	) + shreiber_clean_fields( (array) get_post_meta( $id, SHREIBER_STORE_META, true ), shreiber_store_fields() );
}

/**
 * Stores that are marked for a place, in the order set for them.
 *
 * @param string $mark SHREIBER_STORE_BRANCH or SHREIBER_STORE_PICKUP.
 * @return int[]
 */
function shreiber_marked_stores( string $mark ): array {
	return get_posts(
		array(
			'post_type'   => SHREIBER_STORE,
			'fields'      => 'ids',
			'numberposts' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- A handful of branches.
			'orderby'     => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_key'    => $mark, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The key itself is indexed.
			'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
}

/**
 * Print the details of a store: address, phone, hours, note and map.
 *
 * @param array $store Store, from shreiber_store().
 */
function shreiber_store_details( array $store ): void {
	$address = $store['address'];
	if ( '' !== $store['city'] && ! str_contains( $address, $store['city'] ) ) {
		$address = trim( $address . ', ' . $store['city'], ', ' );
	}
	$where = '' !== $store['map'] ? $store['map'] : ( '' !== $store['address'] ? $address : '' );
	if ( '' !== $address ) {
		echo '<p>' . esc_html( $address ) . '</p>';
	}
	if ( '' !== $store['phone'] ) {
		echo '<p><a href="tel:' . esc_attr( preg_replace( '/[^\d+*]/', '', $store['phone'] ) ) . '"><bdi dir="ltr">' . esc_html( $store['phone'] ) . '</bdi></a></p>';
	}
	foreach ( array( 'hours', 'note' ) as $key ) {
		if ( '' !== $store[ $key ] ) {
			echo '<p>' . nl2br( esc_html( $store[ $key ] ) ) . '</p>';
		}
	}
	if ( preg_match( '#^https?://#', $where ) ) {
		echo '<p><a href="' . esc_url( $where ) . '" target="_blank" rel="noopener">' . esc_html__( 'ניווט לחנות', 'shreiber-theme' ) . '<span class="screen-reader-text"> ' . esc_html( $store['title'] ) . ' ' . esc_html__( '(חלון חדש)', 'shreiber-theme' ) . '</span></a></p>';
	} elseif ( '' !== $where ) {
		// Inside a closed box, so no map is loaded until someone opens it.
		/* translators: %s: address. */
		$title = sprintf( __( 'מפה: %s', 'shreiber-theme' ), $where );
		echo '<details><summary>' . esc_html__( 'הצגת מפה', 'shreiber-theme' ) . '</summary><iframe loading="lazy" src="https://maps.google.com/maps?q=' . rawurlencode( $where ) . '&amp;z=14&amp;output=embed" title="' . esc_attr( $title ) . '"></iframe></details>';
	}
}

/**
 * Print cards of stores.
 *
 * @param int[]  $ids     Stores.
 * @param string $heading h2 or h3.
 */
function shreiber_store_cards( array $ids, string $heading = 'h3' ): void {
	$tag = 'h2' === $heading ? 'h2' : 'h3';
	echo '<div class="stores">';
	foreach ( $ids as $id ) {
		$store = shreiber_store( $id );
		echo '<div class="store">';
		printf( '<%1$s>%2$s</%1$s>', $tag, esc_html( $store['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two constants.
		shreiber_store_details( $store );
		echo '</div>';
	}
	echo '</div>';
}

/**
 * [shreiber_stores]: the branches of the chain.
 */
function shreiber_stores_shortcode(): string {
	$ids = shreiber_marked_stores( SHREIBER_STORE_BRANCH );
	if ( ! $ids ) {
		return '';
	}
	ob_start();
	shreiber_store_cards( $ids );
	return (string) ob_get_clean();
}
add_shortcode( 'shreiber_stores', 'shreiber_stores_shortcode' );

/**
 * All the stores are on one page, by city.
 *
 * @param WP_Query $query Query.
 */
function shreiber_stores_query( $query ): void {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( SHREIBER_STORE ) || $query->is_tax( SHREIBER_AREA ) ) ) {
		$query->set( 'posts_per_page', 500 );
		$query->set( 'orderby', 'menu_order title' );
		$query->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'shreiber_stores_query' );

/**
 * Old addresses: pickup branches had pages of their own, and the list of stores had several.
 */
function shreiber_store_redirects(): void {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	$path = '' === $home ? $path : ltrim( substr( $path, strlen( $home ) ), '/' );
	if ( ! preg_match( '#^(?:store(?:/([^/]+))?|stores/page/\d+)$#', $path, $match ) ) {
		return;
	}
	$old  = empty( $match[1] ) ? null : get_page_by_path( $match[1], OBJECT, 'store' );
	$copy = $old ? get_posts(
		array(
			'post_type'   => SHREIBER_STORE,
			'numberposts' => 1,
			'meta_key'    => SHREIBER_STORE_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only for an old address.
			'meta_value'  => $old->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	) : array();
	$url  = $copy ? get_permalink( $copy[0] ) : get_post_type_archive_link( SHREIBER_STORE );
	if ( $url ) {
		wp_safe_redirect( $url, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'shreiber_store_redirects', 5 );
