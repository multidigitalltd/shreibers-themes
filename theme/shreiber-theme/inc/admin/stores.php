<?php
/**
 * Editing stores: their details, where they appear, and pickup at the checkout.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the box to the store screen.
 */
function shreiber_store_box(): void {
	add_meta_box( 'shreiber-store', __( 'פרטי החנות', 'shreiber-theme' ), 'shreiber_print_store_box', SHREIBER_STORE, 'normal', 'high' );
}
add_action( 'add_meta_boxes_' . SHREIBER_STORE, 'shreiber_store_box' );

/**
 * Print fields of the box.
 *
 * @param array $store  Saved details.
 * @param bool  $pickup Fields about pickup, or the others.
 */
function shreiber_store_inputs( array $store, bool $pickup ): void {
	echo '<table class="form-table" role="presentation">';
	foreach ( shreiber_store_fields() as $key => $field ) {
		if ( isset( $field['pickup'] ) !== $pickup ) {
			continue;
		}
		$value = 'money' === $field['type'] && ! $store[ $key ] ? '' : (string) $store[ $key ];
		$attrs = ' class="large-text" id="shreiber-store-' . esc_attr( $key ) . '" name="shreiber_store[' . esc_attr( $key ) . ']"' . ( isset( $field['help'] ) ? ' aria-describedby="shreiber-store-' . esc_attr( $key ) . '-help"' : '' );
		echo '<tr><th scope="row"><label for="shreiber-store-' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The attributes are escaped above.
		if ( 'textarea' === $field['type'] ) {
			echo '<textarea rows="3"' . $attrs . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input type="text"' . $attrs . ' value="' . esc_attr( $value ) . '">';
		}
		// phpcs:enable
		if ( isset( $field['help'] ) ) {
			echo '<p class="description" id="shreiber-store-' . esc_attr( $key ) . '-help">' . esc_html( $field['help'] ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

/**
 * Print the box.
 *
 * @param WP_Post $post Store.
 */
function shreiber_print_store_box( WP_Post $post ): void {
	$store = shreiber_store( $post->ID );
	$check = static function ( string $mark, string $label ) use ( $post ): void {
		echo '<p><label><input type="checkbox" name="' . esc_attr( ltrim( $mark, '_' ) ) . '" value="1"' . checked( get_post_meta( $post->ID, $mark, true ), '1', false ) . '> <strong>' . esc_html( $label ) . '</strong></label></p>';
	};
	wp_nonce_field( 'shreiber_store', 'shreiber_store_nonce' );
	$check( SHREIBER_STORE_BRANCH, __( 'סניף של הרשת: להציג בעמוד הסניפים', 'shreiber-theme' ) );
	shreiber_store_inputs( $store, false );
	echo '<hr><div class="shreiber-pickup">';
	$check( SHREIBER_STORE_PICKUP, __( 'להציג בקופה לאיסוף עצמי', 'shreiber-theme' ) );
	echo '<div class="shreiber-pickup__fields">';
	shreiber_store_inputs( $store, true );
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping&section=wc_pickup_store' ) ) . '">' . esc_html__( 'שם שיטת האיסוף, ההודעה בקופה והמחיר לכל הסניפים', 'shreiber-theme' ) . '</a></p>';
	echo '</div></div><style>.shreiber-pickup:not(:has([name="shreiber_pickup"]:checked)) .shreiber-pickup__fields{display:none}</style>';
}

/**
 * Save the box.
 *
 * @param int $id Store.
 */
function shreiber_save_store( $id ): void {
	if ( ! isset( $_POST['shreiber_store_nonce'], $_POST['shreiber_store'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shreiber_store_nonce'] ), 'shreiber_store' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$data = shreiber_clean_fields( (array) wp_unslash( $_POST['shreiber_store'] ), shreiber_store_fields() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned there, by field.
	update_post_meta( $id, SHREIBER_STORE_META, wp_slash( $data ) );
	foreach ( array( SHREIBER_STORE_BRANCH, SHREIBER_STORE_PICKUP ) as $mark ) {
		shreiber_mark_store( (int) $id, $mark, isset( $_POST[ ltrim( $mark, '_' ) ] ) );
	}
	shreiber_purge_cache();
}
add_action( 'save_post_' . SHREIBER_STORE, 'shreiber_save_store' );

/**
 * Mark a store for a place, or remove the mark.
 *
 * @param int    $id   Store.
 * @param string $mark SHREIBER_STORE_BRANCH or SHREIBER_STORE_PICKUP.
 * @param bool   $on   Whether it is marked.
 */
function shreiber_mark_store( int $id, string $mark, bool $on ): void {
	if ( $on ) {
		update_post_meta( $id, $mark, '1' );
	} else {
		delete_post_meta( $id, $mark );
	}
}

/**
 * Columns of the list.
 *
 * @param array $columns Columns.
 * @return array
 */
function shreiber_store_columns( $columns ) {
	$date = array_intersect_key( $columns, array( 'date' => 1 ) );
	return array_diff_key( $columns, $date ) + array(
		'shreiber_address' => __( 'כתובת וטלפון', 'shreiber-theme' ),
		'shreiber_branch'  => __( 'עמוד הסניפים', 'shreiber-theme' ),
		'shreiber_pickup'  => __( 'איסוף בקופה', 'shreiber-theme' ),
	) + $date;
}
add_filter( 'manage_' . SHREIBER_STORE . '_posts_columns', 'shreiber_store_columns' );

/**
 * Print a column.
 *
 * @param string $column Column.
 * @param int    $id     Store.
 */
function shreiber_store_column( $column, $id ): void {
	if ( 'shreiber_address' === $column ) {
		$store = shreiber_store( $id );
		echo esc_html( implode( ' · ', array_filter( array( $store['address'], $store['phone'] ) ) ) );
	} elseif ( in_array( "_{$column}", array( SHREIBER_STORE_BRANCH, SHREIBER_STORE_PICKUP ), true ) ) {
		echo '1' === get_post_meta( $id, "_{$column}", true ) ? '✔<span class="screen-reader-text">' . esc_html__( 'כן', 'shreiber-theme' ) . '</span>' : '—';
	}
}
add_action( 'manage_' . SHREIBER_STORE . '_posts_custom_column', 'shreiber_store_column', 10, 2 );

/**
 * Marks that can be set for many stores at once.
 *
 * @return array<string, array{0: string, 1: string, 2: bool}> Label, mark, and whether to set it.
 */
function shreiber_store_actions(): array {
	return array(
		'shreiber_pickup_on'  => array( __( 'להציג בקופה לאיסוף', 'shreiber-theme' ), SHREIBER_STORE_PICKUP, true ),
		'shreiber_pickup_off' => array( __( 'להסיר מהקופה', 'shreiber-theme' ), SHREIBER_STORE_PICKUP, false ),
		'shreiber_branch_on'  => array( __( 'להציג בעמוד הסניפים', 'shreiber-theme' ), SHREIBER_STORE_BRANCH, true ),
		'shreiber_branch_off' => array( __( 'להסיר מעמוד הסניפים', 'shreiber-theme' ), SHREIBER_STORE_BRANCH, false ),
	);
}
add_filter( 'bulk_actions-edit-' . SHREIBER_STORE, static fn( $actions ) => $actions + array_combine( array_keys( shreiber_store_actions() ), array_column( shreiber_store_actions(), 0 ) ) );

/**
 * Run an action on many stores. WordPress has checked the nonce of the list.
 *
 * @param string $url    Where to go next.
 * @param string $action Action.
 * @param int[]  $ids    Stores.
 * @return string
 */
function shreiber_run_store_action( $url, $action, $ids ) {
	$chosen = shreiber_store_actions()[ $action ] ?? null;
	if ( $chosen ) {
		foreach ( array_map( 'absint', $ids ) as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				shreiber_mark_store( $id, $chosen[1], $chosen[2] );
			}
		}
		shreiber_purge_cache();
	}
	return $url;
}
add_filter( 'handle_bulk_actions-edit-' . SHREIBER_STORE, 'shreiber_run_store_action', 10, 3 );

/**
 * Link to the settings of the pickup method, beside the stores.
 */
function shreiber_store_menu(): void {
	if ( class_exists( 'WooCommerce' ) ) {
		add_submenu_page( 'edit.php?post_type=' . SHREIBER_STORE, __( 'הגדרות איסוף', 'shreiber-theme' ), __( 'הגדרות איסוף', 'shreiber-theme' ), 'manage_woocommerce', 'admin.php?page=wc-settings&tab=shipping&section=wc_pickup_store' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce's.
	}
}
add_action( 'admin_menu', 'shreiber_store_menu', 99 );
