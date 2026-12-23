<?php
/**
 * The store pickup email. Its text is edited under WooCommerce > Settings > Emails.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Store pickup email.
 */
class Shreiber_Pickup_Email extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'kt_pickup_store_info';
		$this->customer_email = true;
		$this->title          = __( 'מידע על איסוף מחנות', 'shreiber-theme' );
		$this->description    = __( 'נשלח ללקוח אחרי הזמנה עם איסוף מסניף.', 'shreiber-theme' );
		$this->placeholders   = array(
			'{order_number}'        => '',
			'{customer_first_name}' => '',
			'{pickup_store}'        => '',
		);
		parent::__construct();
	}

	/**
	 * Subject, until it is edited.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'מידע חשוב לגבי איסוף ההזמנה שלך', 'shreiber-theme' );
	}

	/**
	 * Heading, until it is edited.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return $this->get_default_subject();
	}

	/**
	 * Text, until it is edited.
	 */
	public function get_default_message(): string {
		return __( "שלום {customer_first_name},\n\nההזמנה שלך התקבלה ותישלח לסניף {pickup_store}.\n\nזמן האספקה לסניף הוא 1–7 ימים.\n\nיש להמתין להודעה נוספת שתישלח אליך כאשר החבילה ממתינה בסניף ומוכנה לאיסוף.\n\nאין להגיע לסניף לפני קבלת הודעת האיסוף.\n\nמספר הזמנה: #{order_number}", 'shreiber-theme' );
	}

	/**
	 * Add the text to the email's settings.
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields['message'] = array(
			'title'       => __( 'תוכן ההודעה', 'shreiber-theme' ),
			'type'        => 'textarea',
			'description' => __( 'אפשר להשתמש ב-{customer_first_name}, {order_number}, {pickup_store}.', 'shreiber-theme' ),
			'default'     => $this->get_default_message(),
			'css'         => 'width:100%;height:220px',
		);
	}

	/**
	 * Send the email once for an order.
	 *
	 * @param int $order_id Order.
	 */
	public function trigger( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->has_shipping_method( 'wc_pickup_store' ) || 'yes' === $order->get_meta( SHREIBER_PICKUP_SENT ) ) {
			return;
		}
		$store           = $order->get_meta( '_shipping_pickup_stores' );
		$store           = is_scalar( $store ) ? sanitize_text_field( (string) $store ) : '';
		$this->object    = $order;
		$this->recipient = $order->get_billing_email();

		$this->placeholders['{order_number}']        = $order->get_order_number();
		$this->placeholders['{customer_first_name}'] = $order->get_billing_first_name();
		$this->placeholders['{pickup_store}']        = '' === $store ? __( 'שבחרת', 'shreiber-theme' ) : $store;
		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return;
		}

		$this->setup_locale();
		$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();
		if ( $sent ) {
			$order->update_meta_data( SHREIBER_PICKUP_SENT, 'yes' );
			$order->save();
			$order->add_order_note( __( 'נשלח ללקוח מייל מידע על איסוף מחנות.', 'shreiber-theme' ) );
		} else {
			wc_get_logger()->error( "Pickup email was not sent for order {$order_id}.", array( 'source' => 'shreiber' ) );
		}
	}

	/**
	 * The text with the order's details in it.
	 */
	private function message(): string {
		return $this->format_string( $this->get_option( 'message', $this->get_default_message() ) );
	}

	/**
	 * HTML version.
	 *
	 * @return string
	 */
	public function get_content_html() {
		ob_start();
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hooks.
		do_action( 'woocommerce_email_header', $this->get_heading(), $this );
		echo '<div dir="rtl" style="direction:rtl;text-align:right;font-size:16px;line-height:1.8">' . wp_kses_post( wpautop( esc_html( $this->message() ) ) ) . '</div>';
		do_action( 'woocommerce_email_footer', $this );
		// phpcs:enable
		return ob_get_clean();
	}

	/**
	 * Plain text version.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wp_strip_all_tags( $this->message() );
	}
}
