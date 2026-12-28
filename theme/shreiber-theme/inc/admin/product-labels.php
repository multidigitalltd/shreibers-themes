<?php
/**
 * Marking products with labels by hand: on the product screen, and for many products at once.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Labels that are given by hand, by ID.
 *
 * @return array<string, string>
 */
function shreiber_manual_labels(): array {
	return array_column( array_filter( shreiber_label_rules(), static fn( $label ) => 'manual' === $label['rule'] ), 'title', 'id' );
}

/**
 * Add the box to the product screen.
 */
function shreiber_label_box(): void {
	add_meta_box( 'shreiber-labels', __( 'תוויות', 'shreiber-theme' ), 'shreiber_print_label_box', 'product', 'side' );
}
add_action( 'add_meta_boxes_product', 'shreiber_label_box' );

/**
 * Print the box.
 *
 * @param WP_Post $post Product.
 */
function shreiber_print_label_box( WP_Post $post ): void {
	$chosen = (array) get_post_meta( $post->ID, SHREIBER_LABEL_PRODUCT, true );
	echo '<input type="hidden" name="shreiber_labels_shown" value="1">';
	foreach ( shreiber_manual_labels() as $id => $title ) {
		echo '<label style="display:block;margin:6px 0"><input type="checkbox" name="shreiber_labels[]" value="' . esc_attr( $id ) . '"' . checked( in_array( $id, $chosen, true ), true, false ) . '> ' . esc_html( $title ) . '</label>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=shreiber-deals' ) ) . '">' . esc_html__( 'יצירה ועריכה של תוויות', 'shreiber-theme' ) . '</a></p>';
}

/**
 * Save the box. WooCommerce has already checked the nonce of the product screen.
 *
 * @param WC_Product $product Product being saved.
 */
function shreiber_save_label_box( $product ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( isset( $_POST['shreiber_labels_shown'] ) ) {
		$labels = isset( $_POST['shreiber_labels'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['shreiber_labels'] ) ) : array();
		shreiber_set_labels( $product, $labels );
	}
	// phpcs:enable
}
add_action( 'woocommerce_admin_process_product_object', 'shreiber_save_label_box' );

/**
 * Set the labels of a product, without saving it. Labels that no longer exist are dropped.
 *
 * @param WC_Product $product Product.
 * @param string[]   $labels  Label IDs.
 */
function shreiber_set_labels( WC_Product $product, array $labels ): void {
	$labels = array_values( array_intersect( array_unique( $labels ), array_map( 'strval', array_keys( shreiber_manual_labels() ) ) ) );
	if ( $labels ) {
		$product->update_meta_data( SHREIBER_LABEL_PRODUCT, $labels );
	} else {
		$product->delete_meta_data( SHREIBER_LABEL_PRODUCT );
	}
}

/**
 * Offer every label in the bulk actions of the product list.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function shreiber_label_actions( $actions ) {
	foreach ( shreiber_manual_labels() as $id => $title ) {
		/* translators: %s: label. */
		$actions[ "shreiber_label_add_{$id}" ] = sprintf( __( 'הוספת תווית: %s', 'shreiber-theme' ), $title );
		/* translators: %s: label. */
		$actions[ "shreiber_label_cut_{$id}" ] = sprintf( __( 'הסרת תווית: %s', 'shreiber-theme' ), $title );
	}
	return $actions;
}
add_filter( 'bulk_actions-edit-product', 'shreiber_label_actions' );

/**
 * Carry out a bulk action. WordPress has already checked its nonce.
 *
 * @param string $url    Where to return.
 * @param string $action Chosen action.
 * @param int[]  $ids    Chosen products.
 * @return string
 */
function shreiber_run_label_action( $url, $action, $ids ) {
	if ( ! preg_match( '/^shreiber_label_(add|cut)_([a-z0-9_-]+)$/', $action, $match ) ) {
		return $url;
	}
	$done = 0;
	foreach ( $ids as $id ) {
		$product = current_user_can( 'edit_post', $id ) ? wc_get_product( $id ) : null;
		if ( $product ) {
			$labels = array_diff( array_filter( (array) $product->get_meta( SHREIBER_LABEL_PRODUCT ) ), array( $match[2] ) );
			if ( 'add' === $match[1] ) {
				$labels[] = $match[2];
			}
			shreiber_set_labels( $product, $labels );
			$product->save();
			++$done;
		}
	}
	return add_query_arg( 'shreiber_labeled', $done, $url );
}
add_filter( 'handle_bulk_actions-edit-product', 'shreiber_run_label_action', 10, 3 );

/**
 * Tell how many products changed.
 */
function shreiber_label_notice(): void {
	if ( isset( $_GET['shreiber_labeled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		/* translators: %d: number of products. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'התוויות עודכנו ב-%d מוצרים.', 'shreiber-theme' ), absint( $_GET['shreiber_labeled'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
add_action( 'admin_notices', 'shreiber_label_notice' );

/**
 * Name of the product field that holds the text on the previous site's labels. It is written in
 * the Elementor templates of the product card and page, in the heading that shows the label.
 */
function shreiber_label_field(): string {
	global $wpdb;
	foreach ( array( '5d74571', 'a162fc1' ) as $widget ) {
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_elementor_data' AND pm.meta_value LIKE %s AND p.post_status = 'publish' LIMIT 5", '%' . $wpdb->esc_like( '"' . $widget . '"' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
		foreach ( $rows as $json ) {
			$tag = shreiber_label_tag( (array) json_decode( $json, true ), $widget );
			if ( ! preg_match( '/settings="([^"]*)"/', $tag, $match ) ) {
				continue;
			}
			$settings = (array) json_decode( urldecode( $match[1] ), true );
			foreach ( array( 'custom_key', 'meta_field', 'key' ) as $name ) {
				$value = is_string( $settings[ $name ] ?? null ) ? $settings[ $name ] : '';
				// An ACF tag writes "field_id:name".
				$value = (string) substr( strrchr( ':' . $value, ':' ), 1 );
				if ( '' !== $value && $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value <> '' LIMIT 1", $value ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
					return $value;
				}
			}
		}
	}
	// Without the templates: the field where products say "new!", as most of the labels did.
	return (string) $wpdb->get_var( $wpdb->prepare( "SELECT pm.meta_key FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = 'product' AND pm.meta_value = %s AND pm.meta_key NOT LIKE %s GROUP BY pm.meta_key ORDER BY COUNT(*) DESC LIMIT 1", 'חדש!', $wpdb->esc_like( '_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
}

/**
 * The dynamic title of an Elementor widget.
 *
 * @param array<int|string, mixed> $elements Elements of a template.
 * @param string                   $widget   Widget ID.
 */
function shreiber_label_tag( array $elements, string $widget ): string {
	foreach ( array_filter( $elements, 'is_array' ) as $element ) {
		if ( isset( $element['id'] ) && $element['id'] === $widget ) {
			$tag = $element['settings']['__dynamic__']['title'] ?? '';
			return is_string( $tag ) ? $tag : '';
		}
		$tag = shreiber_label_tag( (array) ( $element['elements'] ?? array() ), $widget );
		if ( '' !== $tag ) {
			return $tag;
		}
	}
	return '';
}

/**
 * Turn the texts on the previous site's green labels into labels. Running it again adds the
 * products that were marked since.
 *
 * @return int Number of labels added.
 */
function shreiber_import_labels(): int {
	$field  = shreiber_label_field();
	$groups = array();
	$ids    = '' === $field ? array() : get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'fields'      => 'ids',
			'numberposts' => -1,
			'meta_key'    => $field, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One import.
		)
	);
	foreach ( $ids as $id ) {
		$name = get_post_meta( $id, $field, true );
		$name = is_scalar( $name ) ? sanitize_text_field( (string) $name ) : '';
		if ( '' !== $name ) {
			$groups[ 'old-' . substr( md5( $name ), 0, 8 ) ][ $name ][] = $id;
		}
	}
	$before = shreiber_label_rules();
	$labels = array();
	foreach ( $before as $label ) {
		// An earlier version took the codes of the "sticker" field, such as new_product, for texts.
		if ( str_starts_with( $label['id'], 'old-' ) && preg_match( '/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/', $label['title'] ) ) {
			continue;
		}
		if ( isset( $groups[ $label['id'] ] ) ) {
			$label['products'] = array_merge( (array) $label['products'], ...array_values( $groups[ $label['id'] ] ) );
			unset( $groups[ $label['id'] ] );
		}
		$labels[] = $label;
	}
	foreach ( $groups as $id => $names ) {
		$labels[] = array(
			'id'       => $id,
			'enabled'  => true,
			'title'    => (string) array_key_first( $names ),
			'color'    => '#284835',
			'products' => array_merge( ...array_values( $names ) ),
		);
	}
	$labels = shreiber_clean_labels( $labels );
	if ( $labels !== $before ) {
		update_option( SHREIBER_LABELS, $labels );
	}
	return count( $groups );
}
