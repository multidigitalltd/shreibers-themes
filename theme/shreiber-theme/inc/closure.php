<?php
/**
 * Closing the store on Shabbat and holidays: a message covers the site, and nothing can be bought.
 *
 * The pages behind the message stay as they are, so Google keeps reading them.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_CLOSED = 'shreiber_closed';

/**
 * Text of the message.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_closure_fields(): array {
	$fields = array(
		'closed_title' => array(
			'type'    => 'text',
			'label'   => __( 'כותרת ההודעה כשהאתר סגור', 'shreiber-theme' ),
			'default' => __( 'האתר סגור בשבת ובחג', 'shreiber-theme' ),
		),
		'closed_text'  => array(
			'type'    => 'textarea',
			'label'   => __( 'טקסט ההודעה', 'shreiber-theme' ),
			'default' => __( 'נשמח לראותכם שוב אחרי צאת השבת או החג.', 'shreiber-theme' ),
		),
	);
	/**
	 * Filters the fields of the closing in the control panel.
	 *
	 * @param array $fields Field definitions.
	 */
	return (array) apply_filters( 'shreiber_closure_fields', $fields );
}

/**
 * Whether the store is closed.
 */
function shreiber_is_closed(): bool {
	return '1' === get_option( SHREIBER_CLOSED, '' );
}

/**
 * Whether the store is closed to this visitor. Those who manage it can work as usual.
 */
function shreiber_closed_to_visitor(): bool {
	return shreiber_is_closed() && ! current_user_can( SHREIBER_PANEL_CAP );
}

/**
 * Close or open the store, and clear the page cache so it shows at once.
 *
 * @param bool $closed Whether to close.
 */
function shreiber_set_closed( bool $closed ): void {
	update_option( SHREIBER_CLOSED, $closed ? '1' : '' );
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
}

/**
 * Print the message over the page.
 */
function shreiber_closed_screen(): void {
	if ( ! shreiber_closed_to_visitor() ) {
		return;
	}
	?>
	<div class="closed" role="dialog" aria-modal="true" aria-labelledby="closed-title" tabindex="-1" data-closed>
		<div class="closed__box">
			<img src="<?php echo esc_url( SHREIBER_URI . '/assets/img/logo.svg' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="248" height="41">
			<p class="closed__title" id="closed-title"><?php echo esc_html( shreiber_option( 'closed_title' ) ); ?></p>
			<?php echo wp_kses_post( wpautop( esc_html( shreiber_option( 'closed_text' ) ) ) ); ?>
		</div>
	</div>
	<?php
}
add_action( 'wp_body_open', 'shreiber_closed_screen', 1 );

/**
 * Remind those who manage the store that it is closed.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function shreiber_closed_reminder( $bar ): void {
	if ( shreiber_is_closed() && current_user_can( SHREIBER_PANEL_CAP ) ) {
		$bar->add_node(
			array(
				'id'    => 'shreiber-closed',
				'title' => __( 'האתר סגור ללקוחות', 'shreiber-theme' ),
				'href'  => admin_url( 'admin.php?page=shreiber' ),
			)
		);
	}
}
add_action( 'admin_bar_menu', 'shreiber_closed_reminder', 90 );

/**
 * Refuse to add to the cart.
 *
 * @param bool $valid Whether the product may be added.
 */
function shreiber_closed_cart( $valid ): bool {
	if ( $valid && shreiber_closed_to_visitor() ) {
		wc_add_notice( shreiber_option( 'closed_title' ), 'error' );
		return false;
	}
	return (bool) $valid;
}
add_filter( 'woocommerce_add_to_cart_validation', 'shreiber_closed_cart', 99 );

/**
 * Refuse a new order from a checkout page that was open before the closing.
 *
 * @param array    $data   Checkout fields.
 * @param WP_Error $errors Errors.
 */
function shreiber_closed_checkout( $data, $errors ): void {
	if ( shreiber_closed_to_visitor() ) {
		$errors->add( 'shreiber_closed', shreiber_option( 'closed_title' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'shreiber_closed_checkout', 99, 2 );

/**
 * Refuse to pay for an existing order.
 */
function shreiber_closed_payment(): void {
	if ( shreiber_closed_to_visitor() ) {
		wc_add_notice( shreiber_option( 'closed_title' ), 'error' );
	}
}
add_action( 'woocommerce_before_pay_action', 'shreiber_closed_payment' );

/**
 * Refuse carts and orders through WooCommerce's store API.
 *
 * @param mixed           $response Response so far.
 * @param array           $handler  Route handler.
 * @param WP_REST_Request $request  Request.
 * @return mixed
 */
function shreiber_closed_api( $response, $handler, $request ) {
	$shopping = 'GET' !== $request->get_method() && preg_match( '#^/wc/store(/v1)?/(cart/add-item|checkout|batch)#', $request->get_route() );
	return $shopping && shreiber_closed_to_visitor() ? new WP_Error( 'shreiber_closed', shreiber_option( 'closed_title' ), array( 'status' => 403 ) ) : $response;
}
add_filter( 'rest_request_before_callbacks', 'shreiber_closed_api', 10, 3 );

// Signals from outside, such as Storeman's. The file is delivered with the theme package only.
if ( is_readable( SHREIBER_DIR . '/inc/closure-remote.php' ) ) {
	require SHREIBER_DIR . '/inc/closure-remote.php';
}
