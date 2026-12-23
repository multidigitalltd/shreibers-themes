<?php
/**
 * Cart, checkout and thank-you page additions.
 *
 * They replace snippets of the previous site. While a snippet is still active its function
 * exists, and the matching part here stays off, so nothing appears twice during the move.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of the checkout and the thank-you page.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_checkout_fields(): array {
	return array(
		'terms_checked' => array(
			'type'    => 'checkbox',
			'label'   => __( 'לסמן מראש את אישור התקנון בקופה', 'shreiber-theme' ),
			'help'    => __( 'מומלץ לבטל: הסכמה שמסומנת מראש חלשה מבחינה משפטית.', 'shreiber-theme' ),
			'default' => '1',
		),
		'show_savings'  => array(
			'type'    => 'checkbox',
			'label'   => __( 'להציג "חסכת בהזמנה זו" בעגלה ובקופה', 'shreiber-theme' ),
			'default' => '1',
		),
		'payment_note'  => array(
			'type'    => 'text',
			'label'   => __( 'הודעה מעל אמצעי התשלום', 'shreiber-theme' ),
			'help'    => __( 'ריק = לא מוצגת.', 'shreiber-theme' ),
			'default' => __( 'לא ניתן לממש קופונים בתשלום עם כרטיס "Gifta"', 'shreiber-theme' ),
		),
		'review_url'    => array(
			'type'    => 'url',
			'label'   => __( 'קישור לכתיבת דירוג בגוגל, בעמוד התודה', 'shreiber-theme' ),
			'help'    => __( 'ריק = הבקשה לא מוצגת.', 'shreiber-theme' ),
			'default' => 'https://search.google.com/local/writereview?placeid=ChIJk3V6Ge9JHRURKcdnxMpjz-A',
		),
		'review_text'   => array(
			'type'    => 'textarea',
			'label'   => __( 'נוסח הבקשה לדירוג', 'shreiber-theme' ),
			'default' => __( "תודה רבה על הרכישה! אנחנו מקווים שנהניתם מהחוויה באתר שלנו.\nנשמח מאוד אם תקדישו רגע ותכתבו לנו משוב בגוגל. זה עוזר לנו להשתפר ולתת שירות טוב יותר.", 'shreiber-theme' ),
		),
	);
}

if ( ! function_exists( 'check_terms_by_default' ) ) {
	add_filter( 'woocommerce_terms_is_checked_default', 'shreiber_terms_checked' );
}
/**
 * Check the terms in advance, when the setting says so.
 *
 * @param bool $checked Whether the customer has checked it.
 */
function shreiber_terms_checked( $checked ): bool {
	return $checked || '1' === shreiber_option( 'terms_checked' );
}

if ( ! function_exists( 'show_sale_price_at_checkout' ) ) {
	add_filter( 'woocommerce_cart_item_subtotal', 'shreiber_line_price', 10, 2 );
}
/**
 * Show the regular price of a line beside its sale price.
 *
 * @param string $subtotal Price of the line.
 * @param array  $item     Cart line.
 * @return string
 */
function shreiber_line_price( $subtotal, $item ) {
	$product = $item['data'];
	$regular = (float) $product->get_regular_price();
	if ( $regular <= (float) $product->get_price() ) {
		return $subtotal;
	}
	$before = wc_get_price_to_display(
		$product,
		array(
			'price' => $regular,
			'qty'   => $item['quantity'],
		)
	);
	return wc_format_sale_price( $before, $subtotal );
}

if ( ! function_exists( 'calculate_custom_discount' ) ) {
	add_action( 'woocommerce_cart_totals_after_order_total', 'shreiber_savings_row', 99 );
	add_action( 'woocommerce_review_order_after_order_total', 'shreiber_savings_row', 99 );
}
/**
 * Everything the customer saves: sale prices, deals and coupons.
 */
function shreiber_cart_savings(): float {
	$cart  = WC()->cart;
	$saved = $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? $cart->get_discount_tax() : 0 );
	foreach ( $cart->get_cart() as $item ) {
		$product = $item['data'];
		$gap     = (float) $product->get_regular_price() - (float) $product->get_price();
		if ( $gap > 0 ) {
			$saved += wc_get_price_to_display(
				$product,
				array(
					'price' => $gap,
					'qty'   => $item['quantity'],
				)
			);
		}
	}
	return round( $saved, 2 );
}

/**
 * Print the savings under the total.
 */
function shreiber_savings_row(): void {
	$saved = '1' === shreiber_option( 'show_savings' ) ? shreiber_cart_savings() : 0;
	if ( $saved > 0 ) {
		$label = __( 'חסכת בהזמנה זו', 'shreiber-theme' );
		echo '<tr class="savings"><th>' . esc_html( $label ) . '</th><td data-title="' . esc_attr( $label ) . '">' . wp_kses_post( wc_price( $saved ) ) . '</td></tr>';
	}
}

if ( ! function_exists( 'add_custom_text_before_payment_section' ) ) {
	add_action( 'woocommerce_review_order_before_payment', 'shreiber_payment_note' );
}
/**
 * Print the note above the payment methods.
 */
function shreiber_payment_note(): void {
	$note = shreiber_option( 'payment_note' );
	if ( '' !== $note ) {
		echo '<p class="payment-note">' . esc_html( $note ) . '</p>';
	}
}

if ( ! function_exists( 'validate_custom_phone_field' ) ) {
	add_action( 'woocommerce_after_checkout_validation', 'shreiber_check_phone', 10, 2 );
}
/**
 * A phone number needs at least 10 digits. The error is attached to the field, so WooCommerce
 * marks it and links to it.
 *
 * @param array    $data   Checkout fields.
 * @param WP_Error $errors Errors.
 */
function shreiber_check_phone( $data, $errors ): void {
	// Kept by WooCommerce when the empty field is required, with its own message.
	if ( $errors->get_error_message( 'billing_phone_required' ) || $errors->get_error_message( 'billing_phone_validation' ) ) {
		return;
	}
	$digits = preg_replace( '/^(?:00)?972/', '0', preg_replace( '/\D/', '', (string) ( $data['billing_phone'] ?? '' ) ) );
	if ( strlen( $digits ) < 10 ) {
		$errors->add( 'billing_phone_validation', __( 'יש למלא מספר טלפון נייד תקין, עם 10 ספרות.', 'shreiber-theme' ), array( 'id' => 'billing_phone' ) );
	}
}

/**
 * Let the link of an unpaid order open its payment page without signing in. Only with the
 * order's own key, and only while the order waits for payment.
 *
 * @param array $allcaps Capabilities of the visitor.
 * @param array $caps    Required capabilities.
 * @param array $args    Requested capability, user and order.
 * @return array
 */
function shreiber_pay_by_link( $allcaps, $caps, $args ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The order key is the secret.
	if ( 'pay_for_order' !== ( $args[0] ?? '' ) || empty( $args[2] ) || empty( $_GET['key'] ) || ! is_string( $_GET['key'] ) ) {
		return $allcaps;
	}
	$order = wc_get_order( absint( $args[2] ) );
	$key   = sanitize_text_field( wp_unslash( $_GET['key'] ) );
	// phpcs:enable
	if ( $order && hash_equals( $order->get_order_key(), $key ) && $order->needs_payment() ) {
		$allcaps['pay_for_order'] = true;
	}
	return $allcaps;
}
add_filter( 'user_has_cap', 'shreiber_pay_by_link', 20, 3 );

/**
 * The waiting screen shown while an order is sent. Opened by checkout.js.
 */
function shreiber_waiting_screen(): void {
	if ( ! is_checkout() || is_order_received_page() ) {
		return;
	}
	?>
	<dialog class="waiting" aria-labelledby="waiting-title" aria-describedby="waiting-text" data-waiting>
		<img class="waiting__logo" src="<?php echo esc_url( SHREIBER_URI . '/assets/img/logo.svg' ); ?>" alt="" width="186" height="31">
		<p class="waiting__title" id="waiting-title" tabindex="-1"><?php esc_html_e( 'רק רגע…', 'shreiber-theme' ); ?></p>
		<p id="waiting-text"><?php esc_html_e( 'ההזמנה נשלחת בצורה מאובטחת. נא להמתין ולא לסגור את העמוד.', 'shreiber-theme' ); ?></p>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'shreiber_waiting_screen' );

if ( ! function_exists( 'custom_google_review_box_middle' ) ) {
	add_action( 'woocommerce_thankyou', 'shreiber_review_request', 5 );
}
/**
 * Ask for a Google review on the thank-you page.
 *
 * @param int $order_id Order.
 */
function shreiber_review_request( $order_id ): void {
	$order = wc_get_order( $order_id );
	$url   = shreiber_option( 'review_url' );
	if ( ! $order || '' === $url || $order->has_status( array( 'failed', 'cancelled' ) ) ) {
		return;
	}
	$name = $order->get_billing_first_name();
	?>
	<section class="review-request">
		<?php if ( '' !== $name ) : ?>
			<?php /* translators: %s: first name. */ ?>
			<p><strong><?php echo esc_html( sprintf( __( 'היי %s,', 'shreiber-theme' ), $name ) ); ?></strong></p>
		<?php endif; ?>
		<?php echo wp_kses_post( wpautop( esc_html( shreiber_option( 'review_text' ) ) ) ); ?>
		<a class="btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'כתיבת דירוג בגוגל', 'shreiber-theme' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(נפתח בחלון חדש)', 'shreiber-theme' ); ?></span></a>
	</section>
	<?php
}

/**
 * Offer the thank-you page among the actions of a paid order.
 *
 * @param array         $actions Order actions.
 * @param WC_Order|null $order   Order.
 * @return array
 */
function shreiber_thankyou_action( $actions, $order = null ) {
	if ( $order && $order->has_status( wc_get_is_paid_statuses() ) ) {
		$actions['shreiber_thankyou'] = __( 'הצגת עמוד התודה', 'shreiber-theme' );
	}
	return $actions;
}
add_filter( 'woocommerce_order_actions', 'shreiber_thankyou_action', 20, 2 );

/**
 * Open the thank-you page of the order, on both kinds of order screens.
 *
 * @param WC_Order $order Order.
 */
function shreiber_open_thankyou( $order ): void {
	$url = $order->get_checkout_order_received_url();
	add_filter( 'redirect_post_location', static fn() => $url, 99 );
	add_filter( 'woocommerce_redirect_order_location', static fn() => $url, 99 );
}
add_action( 'woocommerce_order_action_shreiber_thankyou', 'shreiber_open_thankyou' );
