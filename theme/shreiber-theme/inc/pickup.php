<?php
/**
 * Pickup from a branch: choosing it at the checkout, and showing it in the order.
 *
 * Field names, order data and the method's ID are those of the "WC Pickup Store" plugin, because
 * old orders, Priority and Datalogics use them. While that plugin is active this file does nothing.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_PICKUP      = 'wc_pickup_store';
const SHREIBER_PICKUP_NAME = '_shipping_pickup_stores';
const SHREIBER_PICKUP_ID   = '_shipping_pickup_store_id';

if ( ! function_exists( 'wps_store_shipping_method' ) ) {
	add_filter( 'woocommerce_shipping_methods', 'shreiber_pickup_method' );
	add_filter( 'woocommerce_cart_shipping_packages', 'shreiber_pickup_package' );
	add_action( 'woocommerce_checkout_update_order_review', 'shreiber_pickup_review' );
	add_action( 'woocommerce_checkout_process', 'shreiber_pickup_submit' );
	add_action( 'woocommerce_review_order_after_shipping', 'shreiber_pickup_row' );
	add_action( 'woocommerce_after_checkout_validation', 'shreiber_pickup_validate', 10, 2 );
	add_action( 'woocommerce_checkout_create_order', 'shreiber_pickup_save' );
	add_filter( 'woocommerce_get_order_item_totals', 'shreiber_pickup_totals', 10, 2 );
	add_filter( 'woocommerce_order_get_formatted_shipping_address', 'shreiber_pickup_address', 10, 3 );
	add_filter( 'woocommerce_admin_shipping_fields', 'shreiber_pickup_admin_field', 101, 2 );
	add_filter( 'woocommerce_email_headers', 'shreiber_pickup_copy', 10, 3 );
}

/**
 * Register the method.
 *
 * @param array $methods Shipping methods.
 * @return array
 */
function shreiber_pickup_method( $methods ) {
	require_once SHREIBER_DIR . '/inc/class-shreiber-pickup-method.php';
	$methods[ SHREIBER_PICKUP ] = 'Shreiber_Pickup_Method';
	return $methods;
}

/**
 * One setting of the method.
 *
 * @param string $key      Setting.
 * @param string $fallback When it was never saved.
 */
function shreiber_pickup_setting( string $key, string $fallback = '' ): string {
	$value = ( (array) get_option( 'woocommerce_' . SHREIBER_PICKUP . '_settings', array() ) )[ $key ] ?? '';
	return is_string( $value ) && '' !== trim( $value ) ? trim( $value ) : $fallback;
}

/**
 * How a branch is written in the list at the checkout, and in the order.
 *
 * @param array $store Store, from shreiber_store().
 */
function shreiber_pickup_label( array $store ): string {
	if ( '' !== $store['pickup_label'] ) {
		return $store['pickup_label'];
	}
	$place = array_filter( array( $store['city'], $store['address'] ) );
	$parts = array( $place ? implode( ' – ', $place ) : $store['title'], preg_replace( '/\s+/', ' ', $store['hours'] ) );
	if ( '' !== $store['phone'] ) {
		/* translators: %s: phone number. */
		$parts[] = sprintf( __( 'טל: %s', 'shreiber-theme' ), $store['phone'] );
	}
	return implode( ' ', array_filter( $parts ) );
}

/**
 * The branches that can be chosen, by their text at the checkout.
 *
 * @return array<string, array{id: int, time: string, cost: float, email: string}>
 */
function shreiber_pickup_options(): array {
	static $options = null;
	if ( null === $options || is_admin() ) {
		$options = array();
		foreach ( shreiber_marked_stores( SHREIBER_STORE_PICKUP ) as $id ) {
			$store  = shreiber_store( $id );
			$source = absint( get_post_meta( $id, SHREIBER_STORE_SOURCE, true ) );
			// Two branches with the same text would be one in the order, so the first one stays.
			$options += array(
				sanitize_text_field( shreiber_pickup_label( $store ) ) => array(
					'id'    => $source ? $source : $id,
					'time'  => $store['pickup_time'],
					'cost'  => (float) $store['cost'],
					'email' => $store['email'],
				),
			);
		}
	}
	return $options;
}

/**
 * The branch the customer chose: now, earlier in this visit, or in the previous order.
 */
function shreiber_pickup_choice(): string {
	$choice = WC()->session ? WC()->session->get( 'shipping_store' ) : null;
	if ( null === $choice && is_user_logged_in() ) {
		$choice = html_entity_decode( (string) get_user_meta( get_current_user_id(), SHREIBER_PICKUP_NAME, true ), ENT_QUOTES );
	}
	return is_string( $choice ) && isset( shreiber_pickup_options()[ $choice ] ) ? $choice : '';
}

/**
 * Keep the choice for this visit.
 *
 * @param mixed $value Text of the branch, unslashed.
 */
function shreiber_pickup_remember( $value ): void {
	WC()->session->set( 'shipping_store', is_string( $value ) ? sanitize_text_field( $value ) : '' );
}

/**
 * A choice made while the checkout is open.
 *
 * @param string $data The form, as WooCommerce sends it after every change.
 */
function shreiber_pickup_review( $data ): void {
	wp_parse_str( (string) $data, $form );
	if ( isset( $form['shipping_pickup_stores'] ) ) {
		shreiber_pickup_remember( $form['shipping_pickup_stores'] );
	}
}

/**
 * The choice in a submitted order.
 */
function shreiber_pickup_submit(): void {
	if ( isset( $_POST['shipping_pickup_stores'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce has checked the checkout nonce.
		shreiber_pickup_remember( wp_unslash( $_POST['shipping_pickup_stores'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned there.
	}
}

/**
 * Prices are kept for each package, so the chosen branch is part of it.
 *
 * @param array $packages Packages.
 * @return array
 */
function shreiber_pickup_package( $packages ) {
	$choice = shreiber_pickup_choice();
	foreach ( $packages as $key => $package ) {
		$packages[ $key ]['shreiber_store'] = $choice;
	}
	return $packages;
}

/**
 * Whether pickup is the chosen shipping method.
 */
function shreiber_pickup_chosen(): bool {
	return in_array( SHREIBER_PICKUP, (array) WC()->session->get( 'chosen_shipping_methods' ), true );
}

/**
 * The list of branches at the checkout.
 */
function shreiber_pickup_row(): void {
	if ( ! is_checkout() || ! shreiber_pickup_chosen() ) {
		return;
	}
	$options = shreiber_pickup_options();
	$choice  = shreiber_pickup_choice();
	$message = shreiber_pickup_setting( 'checkout_notification' );
	$priced  = (bool) array_filter( array_column( $options, 'cost' ) );
	?>
	<tr class="shipping-pickup-store">
		<td colspan="2">
			<label for="shipping-pickup-store-select"><?php esc_html_e( 'סניף לאיסוף', 'shreiber-theme' ); ?> <abbr class="required" title="<?php esc_attr_e( 'חובה', 'shreiber-theme' ); ?>">*</abbr></label>
			<select id="shipping-pickup-store-select" name="shipping_pickup_stores" required aria-describedby="pickup-info"<?php echo $priced ? ' data-priced' : ''; ?>>
				<option value=""><?php echo esc_html( shreiber_pickup_setting( 'select_first_option', __( 'בחרו סניף', 'shreiber-theme' ) ) ); ?></option>
				<?php foreach ( $options as $label => $store ) : ?>
					<option value="<?php echo esc_attr( $label ); ?>" data-id="<?php echo absint( $store['id'] ); ?>" data-time="<?php echo esc_attr( $store['time'] ); ?>"<?php selected( $label, $choice ); ?>><?php echo esc_html( $store['cost'] ? $label . ' (+' . wp_strip_all_tags( wc_price( $store['cost'] ) ) . ')' : $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<div id="pickup-info" aria-live="polite">
				<?php // A long line is cut inside the closed list, so the chosen branch is written in full. ?>
				<?php $time = $options[ $choice ]['time'] ?? ''; ?>
				<p data-pickup-name<?php echo '' === $choice ? ' hidden' : ''; ?>><?php echo esc_html( $choice ); ?></p>
				<p data-pickup-time<?php echo '' === $time ? ' hidden' : ''; ?>><?php esc_html_e( 'זמן אספקה לסניף:', 'shreiber-theme' ); ?> <span><?php echo esc_html( $time ); ?></span></p>
			</div>
			<?php if ( '' !== $message ) : ?>
				<p class="store-message"><?php echo nl2br( esc_html( $message ) ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * A branch must be chosen, and it must still be offered.
 *
 * @param array    $data   Submitted fields.
 * @param WP_Error $errors Errors.
 */
function shreiber_pickup_validate( $data, $errors ): void {
	if ( in_array( SHREIBER_PICKUP, (array) ( $data['shipping_method'] ?? array() ), true ) && WC()->cart->needs_shipping() && '' === shreiber_pickup_submitted() ) {
		$errors->add( 'shipping', __( 'יש לבחור סניף לאיסוף, או שיטת משלוח אחרת.', 'shreiber-theme' ), array( 'id' => 'shipping-pickup-store-select' ) );
	}
}

/**
 * The branch in the submitted form, if it is one of the branches offered.
 */
function shreiber_pickup_submitted(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce has checked the checkout nonce.
	$value = isset( $_POST['shipping_pickup_stores'] ) && is_string( $_POST['shipping_pickup_stores'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_pickup_stores'] ) ) : '';
	return isset( shreiber_pickup_options()[ $value ] ) ? $value : '';
}

/**
 * Keep the branch in the order, and as the customer's choice for next time.
 *
 * @param WC_Order $order Order being created.
 */
function shreiber_pickup_save( $order ): void {
	$name = shreiber_pickup_submitted();
	if ( '' === $name || ! shreiber_pickup_chosen() ) {
		return;
	}
	$id = shreiber_pickup_options()[ $name ]['id'];
	$order->update_meta_data( SHREIBER_PICKUP_NAME, $name );
	$order->update_meta_data( SHREIBER_PICKUP_ID, $id );
	if ( $order->get_customer_id() ) {
		update_user_meta( $order->get_customer_id(), SHREIBER_PICKUP_NAME, wp_slash( $name ) );
		update_user_meta( $order->get_customer_id(), SHREIBER_PICKUP_ID, $id );
	}
}

/**
 * The branch of an order. Empty when it is not for pickup.
 *
 * @param WC_Order $order Order.
 */
function shreiber_pickup_of( $order ): string {
	$name = $order->has_shipping_method( SHREIBER_PICKUP ) ? $order->get_meta( SHREIBER_PICKUP_NAME ) : '';
	return is_string( $name ) ? html_entity_decode( $name, ENT_QUOTES ) : '';
}

/**
 * Add the branch to the summary of an order: thank-you page, account and emails.
 *
 * @param array    $rows  Rows.
 * @param WC_Order $order Order.
 * @return array
 */
function shreiber_pickup_totals( $rows, $order ) {
	$name = shreiber_pickup_of( $order );
	if ( '' === $name ) {
		return $rows;
	}
	$time = shreiber_pickup_options()[ $name ]['time'] ?? '';
	$row  = array(
		'label' => __( 'סניף לאיסוף:', 'shreiber-theme' ),
		/* translators: %s: time, for example "1-3 days". */
		'value' => esc_html( $name ) . ( '' === $time ? '' : '<br><small>' . esc_html( sprintf( __( 'זמן אספקה לסניף: %s', 'shreiber-theme' ), $time ) ) . '</small>' ),
	);
	$new  = array();
	foreach ( $rows as $key => $value ) {
		$new[ $key ] = $value;
		if ( 'shipping' === $key ) {
			$new[ SHREIBER_PICKUP ] = $row;
		}
	}
	return $new + array( SHREIBER_PICKUP => $row );
}

/**
 * The branch in place of a shipping address.
 *
 * @param string   $address Address.
 * @param array    $raw     Its parts.
 * @param WC_Order $order   Order.
 * @return string
 */
function shreiber_pickup_address( $address, $raw, $order ) {
	$name = shreiber_pickup_of( $order );
	/* translators: %s: branch. */
	return '' === $name ? $address : esc_html( sprintf( __( 'איסוף מסניף: %s', 'shreiber-theme' ), $name ) );
}

/**
 * Let the staff change the branch of an order.
 *
 * @param array         $fields Fields.
 * @param WC_Order|null $order  Order.
 * @return array
 */
function shreiber_pickup_admin_field( $fields, $order = null ) {
	$name = $order instanceof WC_Order ? shreiber_pickup_of( $order ) : '';
	if ( '' === $name ) {
		return $fields;
	}
	$names                   = array_keys( shreiber_pickup_options() );
	$names                   = in_array( $name, $names, true ) ? $names : array_merge( array( $name ), $names );
	$fields['pickup_stores'] = array(
		'label'           => __( 'סניף לאיסוף', 'shreiber-theme' ),
		'type'            => 'select',
		'wrapper_class'   => 'form-field-wide',
		'options'         => array_combine( $names, $names ),
		'value'           => $name,
		'update_callback' => 'shreiber_pickup_admin_save',
	);
	return $fields;
}

/**
 * Save a changed branch. WooCommerce has checked the permission and saves the order.
 *
 * @param string   $field Field.
 * @param string   $value Text of the branch.
 * @param WC_Order $order Order.
 */
function shreiber_pickup_admin_save( $field, $value, $order ): void {
	$before = shreiber_pickup_of( $order );
	$store  = shreiber_pickup_options()[ $value ] ?? null;
	if ( $store && $value !== $before ) {
		$order->update_meta_data( SHREIBER_PICKUP_NAME, $value );
		$order->update_meta_data( SHREIBER_PICKUP_ID, $store['id'] );
		/* translators: 1: branch before, 2: branch after. */
		$order->add_order_note( esc_html( sprintf( __( 'סניף האיסוף שונה: %1$s ← %2$s', 'shreiber-theme' ), $before, $value ) ), 0, true );
	}
}

/**
 * Send the branch a copy of the email about a new order.
 *
 * @param string $headers  Email headers.
 * @param string $email_id Email.
 * @param mixed  $order    Order.
 * @return string
 */
function shreiber_pickup_copy( $headers, $email_id, $order ) {
	if ( 'new_order' !== $email_id || ! $order instanceof WC_Order ) {
		return $headers;
	}
	$emails = array_filter( array_map( 'sanitize_email', explode( ',', shreiber_pickup_options()[ shreiber_pickup_of( $order ) ]['email'] ?? '' ) ) );
	return $emails ? $headers . 'Cc: ' . implode( ', ', $emails ) . "\r\n" : $headers;
}
