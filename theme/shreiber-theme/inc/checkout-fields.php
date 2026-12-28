<?php
/**
 * Fields of the checkout: the same fields, order and names as in the previous site.
 *
 * Priority, the delivery company and the printed labels read the extra fields by these names.
 * While the Checkout Field Editor plugin is active it stays in charge, and this file is off.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'THWCFD_VERSION' ) && ! class_exists( 'THWCFD' ) ) {
	add_filter( 'woocommerce_default_address_fields', 'shreiber_address_fields' );
	add_filter( 'woocommerce_billing_fields', 'shreiber_billing_fields', 20 );
	add_filter( 'woocommerce_shipping_fields', 'shreiber_shipping_fields', 20 );
	add_filter( 'woocommerce_checkout_fields', 'shreiber_order_fields', 20 );
	add_action( 'woocommerce_checkout_create_order', 'shreiber_save_fields', 10, 2 );
	add_action( 'woocommerce_checkout_update_customer', 'shreiber_save_customer', 10, 2 );
	add_action( 'woocommerce_admin_order_data_after_billing_address', 'shreiber_show_fields' );
	add_action( 'woocommerce_order_details_after_customer_address', 'shreiber_show_customer_fields', 10, 2 );
	add_filter( 'woocommerce_email_order_meta_fields', 'shreiber_email_fields', 10, 3 );
}

/**
 * Fields WooCommerce does not know, and their labels. The keys are the names kept on the order.
 *
 * @return array<string, string>
 */
function shreiber_extra_fields(): array {
	return array(
		'apartment_number'           => __( 'מספר דירה', 'shreiber-theme' ),
		'billing_floor'              => __( 'קומה', 'shreiber-theme' ),
		'order_information_customer' => __( 'הערות למשלוח', 'shreiber-theme' ),
	);
}

/**
 * Change address fields that WooCommerce's script also redraws when the country changes.
 *
 * @param array $fields Address fields.
 * @return array
 */
function shreiber_address_fields( $fields ) {
	unset( $fields['company'], $fields['postcode'] );
	$changes = array(
		'first_name' => array(
			'label'    => __( 'שם פרטי', 'shreiber-theme' ),
			'priority' => 30,
		),
		'last_name'  => array(
			'label'    => __( 'שם משפחה', 'shreiber-theme' ),
			'priority' => 40,
		),
		'country'    => array(
			'label'    => __( 'מדינה / אזור', 'shreiber-theme' ),
			'priority' => 60,
		),
		'city'       => array(
			'label'    => __( 'עיר', 'shreiber-theme' ),
			'priority' => 70,
		),
		'address_1'  => array(
			'label'       => __( 'כתובת רחוב', 'shreiber-theme' ),
			'placeholder' => __( 'שם רחוב', 'shreiber-theme' ),
			'priority'    => 80,
		),
		'address_2'  => array(
			'label'       => __( 'מספר בניין', 'shreiber-theme' ),
			'label_class' => array(),
			'placeholder' => __( 'מספר בניין', 'shreiber-theme' ),
			'required'    => true,
			'priority'    => 90,
			'class'       => array( 'form-row-wide', 'address-field' ),
		),
		'state'      => array(
			'label'    => __( 'מדינה / ארץ', 'shreiber-theme' ),
			'priority' => 120,
		),
		'phone'      => array(
			'label'    => __( 'טלפון', 'shreiber-theme' ),
			'required' => true,
			'priority' => 140,
		),
	);
	foreach ( $changes as $key => $change ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ] = array_merge( $fields[ $key ], $change );
		}
	}
	return $fields;
}

/**
 * Email first, then the name; apartment and floor after the building.
 *
 * @param array $fields Billing fields.
 * @return array
 */
function shreiber_billing_fields( $fields ) {
	$labels = shreiber_extra_fields();
	foreach ( array(
		'billing_email' => array( 20, __( 'כתובת אימייל', 'shreiber-theme' ) ),
		'billing_phone' => array( 140, __( 'טלפון', 'shreiber-theme' ) ),
	) as $key => list( $priority, $label ) ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ]['label']    = $label;
			$fields[ $key ]['priority'] = $priority;
			$fields[ $key ]['class']    = array( 'form-row-wide' );
			$fields[ $key ]['required'] = true;
		}
	}
	$fields['apartment_number'] = array(
		'label'    => $labels['apartment_number'],
		'required' => true,
		'class'    => array( 'form-row-last' ),
		'priority' => 100,
	);
	$fields['billing_floor']    = array(
		'label'    => $labels['billing_floor'],
		'required' => true,
		'class'    => array( 'form-row-first' ),
		'priority' => 110,
	);
	return $fields;
}

/**
 * The phone is kept once, with the billing address.
 *
 * @param array $fields Shipping fields.
 * @return array
 */
function shreiber_shipping_fields( $fields ) {
	unset( $fields['shipping_phone'] );
	return $fields;
}

/**
 * Two separate notes: for the warehouse and for the courier.
 *
 * @param array $fields Checkout fields by group.
 * @return array
 */
function shreiber_order_fields( $fields ) {
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label']       = __( 'הערות למלקט', 'shreiber-theme' );
		$fields['order']['order_comments']['placeholder'] = __( 'הערות אלו יופיעו למלקט - במידה ויש לכם הערות מיוחדות למוצרים שהזמנתם אנא ציינו פה', 'shreiber-theme' );
	}
	$fields['order']['order_information_customer'] = array(
		'type'        => 'textarea',
		'label'       => shreiber_extra_fields()['order_information_customer'],
		'placeholder' => __( 'הערות מיוחדות בנוגע למשלוח יש להזין כאן - התוכן יופיע לשליח על גבי החבילה', 'shreiber-theme' ),
		'class'       => array( 'notes' ),
		'priority'    => 20,
	);
	return $fields;
}

/**
 * Keep the extra fields on the order.
 *
 * @param WC_Order $order Order.
 * @param array    $data  Checkout fields, cleaned by WooCommerce.
 */
function shreiber_save_fields( $order, $data ): void {
	foreach ( shreiber_extra_fields() as $key => $label ) {
		if ( '' !== (string) ( $data[ $key ] ?? '' ) ) {
			$order->update_meta_data( $key, sanitize_textarea_field( $data[ $key ] ) );
		}
	}
}

/**
 * Remember the apartment for the customer's next order. WooCommerce remembers the floor itself.
 *
 * @param WC_Customer $customer Customer.
 * @param array       $data     Checkout fields.
 */
function shreiber_save_customer( $customer, $data ): void {
	if ( ! empty( $data['apartment_number'] ) ) {
		$customer->update_meta_data( 'apartment_number', sanitize_text_field( $data['apartment_number'] ) );
	}
}

/**
 * Extra fields that were filled in an order.
 *
 * @param WC_Order $order Order.
 * @return array<string, string> Values by label.
 */
function shreiber_order_extras( $order ): array {
	$found = array();
	foreach ( shreiber_extra_fields() as $key => $label ) {
		$value = $order->get_meta( $key );
		if ( is_scalar( $value ) && '' !== (string) $value ) {
			$found[ $label ] = (string) $value;
		}
	}
	return $found;
}

/**
 * Show the fields on the order's screen in the admin.
 *
 * @param WC_Order $order Order.
 */
function shreiber_show_fields( $order ): void {
	foreach ( shreiber_order_extras( $order ) as $label => $value ) {
		echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
	}
}

/**
 * Show the fields to the customer, under the billing address.
 *
 * @param string   $type  Address type.
 * @param WC_Order $order Order.
 */
function shreiber_show_customer_fields( $type, $order ): void {
	if ( 'billing' === $type ) {
		shreiber_show_fields( $order );
	}
}

/**
 * Add the fields to the order's emails.
 *
 * @param array    $fields        Email fields.
 * @param bool     $sent_to_admin Whether the email is to the store.
 * @param WC_Order $order         Order.
 * @return array
 */
function shreiber_email_fields( $fields, $sent_to_admin, $order ) {
	foreach ( shreiber_order_extras( $order ) as $label => $value ) {
		$fields[] = array(
			'label' => $label,
			'value' => $value,
		);
	}
	return $fields;
}
