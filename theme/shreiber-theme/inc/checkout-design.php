<?php
/**
 * The look of the checkout page: its title, the promises of the shop, the coupon box and the words.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this is the form of the checkout, and not one of the pages after it.
 */
function shreiber_is_checkout_form(): bool {
	return is_checkout() && ! is_wc_endpoint_url();
}

/**
 * An icon of the checkout page.
 *
 * @param string $name File name.
 */
function shreiber_checkout_icon( string $name ): string {
	return (string) file_get_contents( SHREIBER_DIR . "/assets/img/checkout/{$name}.svg" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
}

/**
 * Print the top of the checkout page.
 */
function shreiber_checkout_head(): void {
	$promises = array(
		'trust'   => __( 'אמינות ואחריות', 'shreiber-theme' ),
		'service' => __( 'שירות ברמה גבוהה', 'shreiber-theme' ),
		'quality' => __( 'מוצרים איכותיים', 'shreiber-theme' ),
		'price'   => __( 'מחירים ללא תחרות', 'shreiber-theme' ),
	);
	echo '<div class="pay-head">';
	woocommerce_breadcrumb();
	echo '<h1 class="pay-head__title">' . shreiber_checkout_icon( 'cart' ) . '<span>' . esc_html__( 'עמוד תשלום', 'shreiber-theme' ) . '</span></h1><ul class="promises" role="list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Local SVG.
	foreach ( $promises as $icon => $text ) {
		echo '<li>' . shreiber_checkout_icon( $icon ) . '<span>' . esc_html( $text ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Local SVG.
	}
	echo '</ul></div>';
}

/**
 * Print the top of the cart page, in the line of the checkout.
 */
function shreiber_cart_head(): void {
	echo '<div class="pay-head pay-head--cart">';
	woocommerce_breadcrumb();
	echo '<h1 class="pay-head__title">' . shreiber_checkout_icon( 'cart' ) . '<span>' . esc_html__( 'סל הקניות', 'shreiber-theme' ) . '</span></h1></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Local SVG.
}

/**
 * The words of the checkout, where they differ from the translation of WooCommerce.
 *
 * @param string $translation Translation.
 * @param string $text        Original.
 * @return string
 */
function shreiber_checkout_words( $translation, $text ) {
	if ( 'Billing &amp; Shipping' === $text || 'Billing details' === $text ) {
		return __( 'פרטי תשלום ומשלוח', 'shreiber-theme' );
	}
	return 'Your order' === $text ? __( 'ההזמנה שלך', 'shreiber-theme' ) : $translation;
}
add_action(
	'wp',
	static function () {
		if ( shreiber_is_checkout_form() ) {
			add_filter( 'gettext_woocommerce', 'shreiber_checkout_words', 10, 2 );
		}
	}
);

/**
 * The words beside the terms, unless the shop has written its own in WooCommerce's settings.
 *
 * @param string $text Text.
 * @return string
 */
function shreiber_terms_words( $text ) {
	/* translators: %s: the terms. */
	$default = sprintf( __( 'I have read and agree to the website %s', 'woocommerce' ), '[terms]' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Compared with WooCommerce's own text.
	return $text === $default ? __( 'קראתי והסכמתי אל [terms]', 'shreiber-theme' ) : $text;
}
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'shreiber_terms_words' );

/**
 * Hints inside the empty fields.
 *
 * @param array  $args Settings of the field.
 * @param string $key  Name of the field.
 * @return array
 */
function shreiber_field_hints( $args, $key ) {
	$hints = array(
		'billing_email'      => __( 'כתובת אימייל', 'shreiber-theme' ),
		'billing_first_name' => __( 'שם פרטי', 'shreiber-theme' ),
		'billing_last_name'  => __( 'שם משפחה', 'shreiber-theme' ),
		'billing_floor'      => __( 'קומה', 'shreiber-theme' ),
		'billing_phone'      => __( 'טלפון', 'shreiber-theme' ),
	);
	if ( isset( $hints[ $key ] ) && '' === (string) $args['placeholder'] ) {
		$args['placeholder'] = $hints[ $key ];
	}
	return $args;
}
add_filter( 'woocommerce_form_field_args', 'shreiber_field_hints', 10, 2 );

/**
 * The coupon box stands inside the order, so WooCommerce's separate form above the page is not needed.
 */
function shreiber_coupon_box(): void {
	if ( ! wc_coupons_enabled() ) {
		return;
	}
	?>
	<div class="coupon-box">
		<p class="coupon-box__ask"><?php esc_html_e( 'יש לך קופון?', 'shreiber-theme' ); ?> <a href="#coupon-box-form" role="button" aria-expanded="false" aria-controls="coupon-box-form"><?php esc_html_e( 'לחץ כאן כדי להזין את קוד הקופון שלך', 'shreiber-theme' ); ?></a></p>
		<div id="coupon-box-form" class="coupon-box__form" hidden>
			<label class="screen-reader-text" for="coupon-box-code"><?php esc_html_e( 'קוד קופון', 'shreiber-theme' ); ?></label>
			<input type="text" id="coupon-box-code" class="input-text" placeholder="<?php esc_attr_e( 'קוד קופון', 'shreiber-theme' ); ?>" autocomplete="off">
			<button type="button" class="button" data-apply><?php esc_html_e( 'החל', 'shreiber-theme' ); ?></button>
			<div class="coupon-box__answer" role="status"></div>
		</div>
	</div>
	<?php
}
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
add_action( 'woocommerce_checkout_order_review', 'shreiber_coupon_box', 15 );
