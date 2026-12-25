<?php
/**
 * The store pickup shipping method. Its ID and settings are those of the "WC Pickup Store" plugin,
 * so its name, messages and place in the checkout stay, and other systems keep recognizing it.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Store pickup.
 */
class Shreiber_Pickup_Method extends WC_Shipping_Method {

	/**
	 * Set up the method.
	 *
	 * @param int $instance_id Not used: the method is not part of shipping zones.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );
		$this->id                 = SHREIBER_PICKUP;
		$this->method_title       = __( 'איסוף מסניף', 'shreiber-theme' );
		$this->method_description = __( 'הסניפים עצמם נקבעים במסך "חנויות ואיסוף", בסימון "להציג בקופה לאיסוף עצמי".', 'shreiber-theme' );
		$this->form_fields        = array(
			'enabled'               => array(
				'title'   => __( 'פעיל', 'shreiber-theme' ),
				'type'    => 'checkbox',
				'label'   => __( 'לאפשר איסוף מסניף', 'shreiber-theme' ),
				'default' => 'yes',
			),
			'title'                 => array(
				'title'   => __( 'שם השיטה בקופה', 'shreiber-theme' ),
				'type'    => 'text',
				'default' => __( 'איסוף עצמי מסניף', 'shreiber-theme' ),
			),
			'select_first_option'   => array(
				'title'   => __( 'השורה הראשונה ברשימת הסניפים', 'shreiber-theme' ),
				'type'    => 'text',
				'default' => __( 'בחרו סניף', 'shreiber-theme' ),
			),
			'checkout_notification' => array(
				'title'   => __( 'הודעה מתחת לרשימה', 'shreiber-theme' ),
				'type'    => 'textarea',
				'default' => '',
			),
			'costs'                 => array(
				'title'       => __( 'מחיר (₪)', 'shreiber-theme' ),
				'type'        => 'price',
				'description' => __( 'לכל הסניפים. תוספת לסניף מסוים קובעים בעמוד החנות.', 'shreiber-theme' ),
				'default'     => '0',
			),
		);
		$this->init_settings();
		$this->enabled    = $this->get_option( 'enabled' );
		$this->title      = $this->get_option( 'title' );
		$this->tax_status = $this->get_option( 'wps_tax_status' ) === 'taxable' ? 'taxable' : 'none';
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Offered only when there is a branch to choose.
	 *
	 * @param array $package Package.
	 * @return bool
	 */
	public function is_available( $package ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.packageFound -- WooCommerce's name.
		return apply_filters( "woocommerce_shipping_{$this->id}_is_available", 'yes' === $this->enabled && shreiber_pickup_options(), $package, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
	}

	/**
	 * Add the rate.
	 *
	 * @param array $package Package. The chosen branch is in it, so a new choice gives a new price.
	 */
	public function calculate_shipping( $package = array() ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.packageFound -- WooCommerce's name.
		$store = shreiber_pickup_options()[ $package['shreiber_store'] ?? '' ] ?? null;
		$this->add_rate(
			array(
				'id'      => $this->id,
				'label'   => $this->title,
				'cost'    => (float) wc_format_decimal( $this->get_option( 'costs' ) ) + ( $store['cost'] ?? 0 ),
				'package' => $package,
			)
		);
	}
}
