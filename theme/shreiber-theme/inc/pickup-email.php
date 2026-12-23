<?php
/**
 * Email to a customer who chose store pickup.
 *
 * The email's ID, settings and order marks are those of the previous site, so the wording that
 * was edited there stays, and an old order does not get the email again.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_PICKUP_SENT = '_kt_pickup_store_info_email_sent';

// While the previous snippet is active it sends the email itself.
if ( ! function_exists( 'kt_queue_pickup_store_info_email' ) ) {
	add_filter( 'woocommerce_email_classes', 'shreiber_register_pickup_email' );
	foreach ( array( 'processing', 'on-hold', 'completed' ) as $shreiber_status ) {
		add_action( "woocommerce_order_status_{$shreiber_status}", 'shreiber_queue_pickup_email', 50 );
	}
}

/**
 * Register the email.
 *
 * @param array $emails WooCommerce emails.
 * @return array
 */
function shreiber_register_pickup_email( $emails ) {
	require_once SHREIBER_DIR . '/inc/class-shreiber-pickup-email.php';
	$emails['KT_WC_Email_Pickup_Store_Info'] = new Shreiber_Pickup_Email();
	return $emails;
}

/**
 * Queue the email, so that sending it does not delay the checkout. The same order is queued once.
 *
 * @param int $order_id Order.
 */
function shreiber_queue_pickup_email( $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( $order && $order->has_shipping_method( 'wc_pickup_store' ) && 'yes' !== $order->get_meta( SHREIBER_PICKUP_SENT ) ) {
		as_enqueue_async_action( 'shreiber_send_pickup_email', array( (int) $order_id ), 'shreiber', true );
	}
}

/**
 * Send the email.
 *
 * @param int $order_id Order.
 */
function shreiber_send_pickup_email( $order_id ): void {
	$email = WC()->mailer()->get_emails()['KT_WC_Email_Pickup_Store_Info'] ?? null;
	if ( $email ) {
		$email->trigger( (int) $order_id );
	}
}
add_action( 'shreiber_send_pickup_email', 'shreiber_send_pickup_email' );
