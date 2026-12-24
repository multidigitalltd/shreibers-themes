<?php
/**
 * The cart that opens at the side of the page, from the header and after adding a product.
 *
 * Pages are cached for everyone, so the page holds only an empty frame. The content is drawn
 * here and fetched when it is needed.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the page has the side cart. The cart and the checkout show the cart itself.
 */
function shreiber_has_side_cart(): bool {
	return ! is_cart() && ! is_checkout() && ! shreiber_old_side_cart();
}

/**
 * Whether a side cart plugin of the previous site is still active. Until it is switched off it
 * stays in charge, so there are never two.
 */
function shreiber_old_side_cart(): bool {
	foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
		if ( in_array( dirname( (string) $file ), array( 'woocommerce-side-cart-premium', 'side-cart-woocommerce' ), true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Print the empty frame.
 */
function shreiber_side_cart_frame(): void {
	if ( ! shreiber_has_side_cart() ) {
		return;
	}
	?>
	<dialog class="drawer" aria-labelledby="drawer-title" data-drawer="<?php echo esc_url( WC_AJAX::get_endpoint( 'shreiber_cart' ) ); ?>" data-failed="<?php esc_attr_e( 'לא התקבלה תשובה. אפשר לנסות שוב, או לעבור לעמוד הסל.', 'shreiber-theme' ); ?>">
		<div class="drawer__head">
			<h2 class="drawer__title" id="drawer-title" tabindex="-1"><?php esc_html_e( 'העגלה שלך', 'shreiber-theme' ); ?></h2>
			<button class="drawer__close" type="button" data-drawer-close aria-label="<?php esc_attr_e( 'סגירת העגלה', 'shreiber-theme' ); ?>"><?php shreiber_icon( 'close', 24 ); ?></button>
		</div>
		<p class="drawer__message" role="status" data-drawer-message></p>
		<div class="drawer__content" data-drawer-content></div>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'shreiber_side_cart_frame' );

/**
 * Stay in this request after a product is added, also when the store is set to open the cart page.
 *
 * WooCommerce adds the product itself, from the fields of the product form, before this
 * request is answered. So every plugin that checks or changes the form keeps working.
 *
 * @param mixed $value Value so far.
 * @return mixed
 */
function shreiber_side_cart_stay( $value ) {
	return shreiber_is_side_cart_request() ? 'no' : $value;
}
add_filter( 'pre_option_woocommerce_cart_redirect_after_add', 'shreiber_side_cart_stay' );
add_filter( 'woocommerce_add_to_cart_redirect', static fn( $url ) => shreiber_is_side_cart_request() ? false : $url, 999 );

/**
 * Whether this request comes from the side cart.
 */
function shreiber_is_side_cart_request(): bool {
	return isset( $_GET['wc-ajax'] ) && 'shreiber_cart' === $_GET['wc-ajax']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Compared only.
}

/**
 * Change the cart as asked. The product that was added is already in the cart.
 *
 * @param string $action What to do.
 */
function shreiber_side_cart_change( string $action ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in shreiber_side_cart_answer().
	$cart = WC()->cart;
	$key  = isset( $_POST['key'] ) ? sanitize_key( $_POST['key'] ) : '';
	$item = $cart->get_cart_item( $key );
	if ( 'coupon' === $action ) {
		$cart->apply_coupon( isset( $_POST['code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['code'] ) ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by WooCommerce's function.
	} elseif ( 'uncoupon' === $action ) {
		$cart->remove_coupon( isset( $_POST['code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['code'] ) ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by WooCommerce's function.
	} elseif ( 'quantity' === $action && $item ) {
		$quantity = isset( $_POST['quantity'] ) ? wc_stock_amount( absint( $_POST['quantity'] ) ) : 0;
		$most     = $item['data']->get_max_purchase_quantity();
		if ( $most > 0 && $quantity > $most ) {
			$quantity = $most;
			/* translators: %s: quantity. */
			wc_add_notice( sprintf( __( 'אפשר להזמין עד %s יחידות ממוצר זה.', 'shreiber-theme' ), $most ), 'error' );
		}
		if ( 0 === $quantity ) {
			$cart->remove_cart_item( $key );
		} elseif ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $quantity ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			$cart->set_quantity( $key, $quantity );
		}
	}
	// phpcs:enable
}

/**
 * Answer the side cart: change the cart when asked, and send it drawn again.
 */
function shreiber_side_cart_answer(): void {
	$action = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : 'show'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked on the next lines.
	$stale  = false;
	if ( in_array( $action, array( 'quantity', 'coupon', 'uncoupon' ), true ) ) {
		if ( check_ajax_referer( 'woocommerce-cart', 'token', false ) ) {
			shreiber_side_cart_change( $action );
		} else {
			$stale = true;
		}
	}
	$cart = WC()->cart;
	$cart->calculate_totals();

	$errors = wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
	$news   = 'show' === $action ? array() : wp_list_pluck( wc_get_notices( 'success' ), 'notice' );
	wc_clear_notices();
	if ( $stale ) {
		$errors[] = __( 'העגלה עודכנה מאז שנפתחה. אפשר לנסות שוב.', 'shreiber-theme' );
	}
	ob_start();
	get_template_part( 'template-parts/side-cart' );
	$html = ob_get_clean();
	// Links such as "view cart" are dropped from the messages, because the cart is open.
	$plain = static fn( $notice ) => trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<a [^>]*class="[^"]*button.*?</a>#s', '', $notice ) ), ENT_QUOTES ) );
	wp_send_json(
		array(
			'html'      => $html,
			'count'     => $cart->get_cart_contents_count(),
			'message'   => implode( ' ', array_map( $plain, $errors ? $errors : $news ) ),
			'failed'    => (bool) $errors,
			// Measurement plugins send their events through these, as after WooCommerce's own button.
			'fragments' => 'add' === $action ? apply_filters( 'woocommerce_add_to_cart_fragments', array() ) : array(), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			'cart_hash' => $cart->get_cart_hash(),
		)
	);
}
add_action( 'wc_ajax_shreiber_cart', 'shreiber_side_cart_answer' );
