<?php
/**
 * Deals in the cart and the order.
 *
 * Each deal enters the cart as a coupon named after it, split exactly between the lines it
 * applies to. The previous discount plugin did the same, so Priority, OfficeGuy, emails and
 * refunds keep receiving the structure they know.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_DEAL_COUPON = 'shreiber_deal';

/**
 * The deals of the current cart, kept for this request.
 *
 * @param array<string, array>|null $set New results by coupon code.
 * @return array<string, array>
 */
function shreiber_cart_deals( ?array $set = null ): array {
	static $results = array();
	$results        = $set ?? $results;
	return $results;
}

/**
 * Coupon codes customers type for a deal, with the deal.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_deal_coupons(): array {
	$codes = array();
	foreach ( shreiber_live_deals() as $deal ) {
		if ( '' !== $deal['coupon'] ) {
			$codes[ wc_format_coupon_code( $deal['coupon'] ) ] = $deal;
		}
	}
	return $codes;
}

/**
 * Whether the conditions of a deal are met in the cart.
 *
 * @param array<string, mixed> $deal    Deal.
 * @param string[]             $coupons Coupon codes the customer entered.
 * @param int                  $sum     Sum of the cart, in agorot.
 */
function shreiber_deal_allowed( array $deal, array $coupons, int $sum ): bool {
	$own = array_keys( shreiber_deal_coupons() );
	return ( '1' !== $deal['members'] || is_user_logged_in() )
		&& ( '' === $deal['coupon'] || in_array( wc_format_coupon_code( $deal['coupon'] ), $coupons, true ) )
		&& ( '1' === $deal['with_coupons'] || ! array_diff( $coupons, $own ) )
		&& $sum >= (int) round( $deal['min_cart'] * 100 );
}

/**
 * Whether a code in a saved cart was left by the previous discount plugin: it carries the name of
 * a deal, and there is no such coupon in the store.
 *
 * @param string $code Coupon code.
 */
function shreiber_is_old_deal_code( string $code ): bool {
	static $names = null;
	$names        = $names ?? array_map( static fn( $deal ) => wc_format_coupon_code( $deal['title'] ), shreiber_deals() );
	return in_array( $code, $names, true ) && ! wc_get_coupon_id_by_code( $code );
}

/**
 * Work out the deals before the totals are calculated, and place their coupons.
 *
 * @param WC_Cart $cart Cart.
 */
function shreiber_place_deals( $cart ): void {
	$session = WC()->session;
	$before  = $session ? (array) $session->get( 'shreiber_deal_codes', array() ) : array();
	$coupons = array_values( array_filter( array_diff( $cart->applied_coupons, $before ), static fn( $code ) => ! shreiber_is_old_deal_code( (string) $code ) ) );
	$lines   = array();
	$sum     = 0;
	foreach ( $cart->get_cart() as $key => $item ) {
		$product       = $item['data'];
		$lines[ $key ] = array(
			'product' => $product,
			'id'      => $product->get_id(),
			'parent'  => $product->get_parent_id(),
			'price'   => (int) round( (float) $product->get_price() * 100 ),
			'qty'     => (int) $item['quantity'],
		);
		$sum          += $lines[ $key ]['price'] * $lines[ $key ]['qty'];
	}
	$deals = array_filter( shreiber_live_deals(), static fn( $deal ) => ! shreiber_is_price_deal( $deal ) && shreiber_deal_allowed( $deal, $coupons, $sum ) );

	$settings = shreiber_deal_settings();
	$placed   = array();
	$codes    = array();
	foreach ( $lines ? shreiber_calculate_deals( $deals, $lines, $settings['mode'] ) : array() as $result ) {
		$deal  = $result['deal'];
		$typed = '' !== $deal['coupon'];
		$name  = '' !== $deal['title'] ? $deal['title'] : shreiber_deal_text( $deal );
		$code  = wc_format_coupon_code( $typed ? $deal['coupon'] : $name );
		$taken = array_merge( array_map( 'strval', array_keys( $placed ) ), $typed ? array() : $coupons );
		$copy  = 2;
		// Two deals may share a name, or a customer's coupon may carry it.
		while ( in_array( $code, $taken, true ) ) {
			$code = wc_format_coupon_code( "{$name} {$copy}" );
			++$copy;
		}
		$placed[ $code ] = $result + array( 'name' => $name );
		if ( ! $typed && ( $result['total'] || $result['shipping'] ) ) {
			$codes[] = $code;
		}
	}
	shreiber_cart_deals( $placed );
	$cart->applied_coupons = array_merge( $coupons, $codes );
	if ( $session && $before !== $codes ) {
		$session->set( 'shreiber_deal_codes', $codes );
	}
}
add_action( 'woocommerce_before_calculate_totals', 'shreiber_place_deals', 1000 );

/**
 * WooCommerce checks the coupons of a saved cart before it calculates the totals. The coupon of a
 * deal is known only after the calculation, and without this the customer is told it was removed.
 */
function shreiber_deals_before_check(): void {
	if ( WC()->cart && WC()->cart->applied_coupons && ! shreiber_cart_deals() ) {
		WC()->cart->calculate_totals();
	}
}
add_action( 'woocommerce_check_cart_items', 'shreiber_deals_before_check', 0 );

/**
 * Register the coupon type. It is not offered on the coupon screen.
 *
 * @param array $types Coupon types.
 * @return array
 */
function shreiber_deal_coupon_type( $types ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'shop_coupon' !== $screen->post_type ) {
		$types[ SHREIBER_DEAL_COUPON ] = __( 'מבצע', 'shreiber-theme' );
	}
	return $types;
}
add_filter( 'woocommerce_coupon_discount_types', 'shreiber_deal_coupon_type' );

/**
 * Treat the coupon type as one that is valid for the whole cart.
 *
 * @param array $types Cart coupon types.
 * @return array
 */
function shreiber_deal_cart_type( $types ) {
	$types[] = SHREIBER_DEAL_COUPON;
	return $types;
}
add_filter( 'woocommerce_cart_coupon_types', 'shreiber_deal_cart_type' );

/**
 * Supply the coupon of a deal. It exists only while the deal applies, or while its typed code is live.
 *
 * @param mixed  $data Coupon data of another source.
 * @param string $code Coupon code.
 * @return mixed
 */
function shreiber_deal_coupon_data( $data, $code ) {
	if ( ! is_string( $code ) || '' === $code ) {
		return $data;
	}
	$code   = wc_format_coupon_code( $code );
	$result = shreiber_cart_deals()[ $code ] ?? null;
	if ( ! $result && ! isset( shreiber_deal_coupons()[ $code ] ) ) {
		return $data;
	}
	return array(
		'discount_type' => SHREIBER_DEAL_COUPON,
		'amount'        => ( $result['total'] ?? 0 ) / 100,
	);
}
add_filter( 'woocommerce_get_shop_coupon_data', 'shreiber_deal_coupon_data', 10, 2 );

/**
 * Give every line its exact part of the deal.
 *
 * @param array     $discounts Discounts by line, in WooCommerce's precision.
 * @param WC_Coupon $coupon    Coupon.
 * @return array
 */
function shreiber_deal_line_discounts( $discounts, $coupon ) {
	$result = SHREIBER_DEAL_COUPON === $coupon->get_discount_type() ? ( shreiber_cart_deals()[ $coupon->get_code() ] ?? null ) : null;
	foreach ( $result ? $result['discounts'] : array() as $key => $discount ) {
		if ( isset( $discounts[ $key ] ) ) {
			$discounts[ $key ] = wc_add_number_precision( $discount / 100 );
		}
	}
	return $discounts;
}
add_filter( 'woocommerce_coupon_custom_discounts_array', 'shreiber_deal_line_discounts', 10, 2 );

/**
 * When an order is recalculated by hand in the admin, keep the sum the customer received.
 *
 * @param WC_Coupon $coupon Coupon.
 * @return WC_Coupon
 */
function shreiber_deal_recalculate( $coupon ) {
	if ( $coupon && SHREIBER_DEAL_COUPON === $coupon->get_discount_type() ) {
		$coupon->set_discount_type( 'fixed_cart' );
	}
	return $coupon;
}
add_filter( 'woocommerce_order_recalculate_coupons_coupon_object', 'shreiber_deal_recalculate' );

/**
 * Show the deal's name beside its discount.
 *
 * @param string    $label  Label.
 * @param WC_Coupon $coupon Coupon.
 * @return string
 */
function shreiber_deal_coupon_label( $label, $coupon ) {
	$result = shreiber_cart_deals()[ $coupon->get_code() ] ?? null;
	return $result ? esc_html( $result['name'] ) : $label;
}
add_filter( 'woocommerce_cart_totals_coupon_label', 'shreiber_deal_coupon_label', 10, 2 );

/**
 * Show the discount without a "remove" link, which would do nothing. A typed code keeps it.
 *
 * @param string    $html     Discount and link.
 * @param WC_Coupon $coupon   Coupon.
 * @param string    $discount Discount only.
 * @return string
 */
function shreiber_deal_coupon_html( $html, $coupon, $discount ) {
	$result = shreiber_cart_deals()[ $coupon->get_code() ] ?? null;
	if ( ! $result || '' !== $result['deal']['coupon'] ) {
		return $html;
	}
	return $result['shipping'] ? esc_html__( 'משלוח חינם', 'shreiber-theme' ) : $discount;
}
add_filter( 'woocommerce_cart_totals_coupon_html', 'shreiber_deal_coupon_html', 10, 3 );

/**
 * Whether a deal of the cart gives free shipping.
 */
function shreiber_deal_ships_free(): bool {
	return (bool) array_filter( array_column( shreiber_cart_deals(), 'shipping' ) );
}

/**
 * Open the free shipping method of the zone for a deal that gives it.
 *
 * @param bool $available Whether it is open already.
 * @return bool
 */
function shreiber_deal_shipping( $available ) {
	return $available || shreiber_deal_ships_free();
}
add_filter( 'woocommerce_shipping_free_shipping_is_available', 'shreiber_deal_shipping' );

/**
 * Make the kept shipping rates depend on the deal.
 *
 * @param array $packages Shipping packages.
 * @return array
 */
function shreiber_deal_packages( $packages ) {
	foreach ( $packages as $key => $package ) {
		$packages[ $key ]['shreiber_free'] = shreiber_deal_ships_free();
	}
	return $packages;
}
add_filter( 'woocommerce_cart_shipping_packages', 'shreiber_deal_packages' );

/**
 * Products to choose from for a deal: the choice, or the deal's own products.
 *
 * @param array<string, mixed> $deal  Deal.
 * @param int                  $limit Most products.
 * @return WC_Product[]
 */
function shreiber_choice_products( array $deal, int $limit = 12 ): array {
	$choice = shreiber_deal_has_choice( $deal );
	$ids    = shreiber_deal_product_ids( $deal, $choice );
	if ( ! $choice && 'mix' !== ( $deal['scope'] ?? 'mix' ) ) {
		// Only another one of what is already in the cart counts.
		$ids = array_intersect( $ids, wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) );
	}
	if ( ! $ids ) {
		return array();
	}
	return wc_get_products(
		array(
			'include'      => $ids,
			'status'       => 'publish',
			'stock_status' => 'instock',
			'type'         => array( 'simple', 'variable' ),
			'limit'        => $limit,
			'orderby'      => 'menu_order',
			'order'        => 'ASC',
		)
	);
}

/**
 * What a customer can add of a product for a deal, by ID.
 *
 * @param array<string, mixed> $deal    Deal.
 * @param WC_Product           $product Product.
 * @return array<int, string> Product or variation ID, and its name. A simple product has an empty name,
 *                            and the ID 0 means that the choice is made on the product page.
 */
function shreiber_choice_options( array $deal, WC_Product $product ): array {
	$choice  = shreiber_deal_has_choice( $deal );
	$fits    = static fn( $item ) => $item && $item->is_purchasable() && $item->is_in_stock()
		&& ( $choice ? shreiber_in_group( $item, $deal['reward_products'], $deal['reward_categories'] ) : shreiber_deal_covers( $deal, $item ) );
	$options = array();
	if ( ! $product->is_type( 'variable' ) ) {
		return $fits( $product ) ? array( $product->get_id() => '' ) : array();
	}
	foreach ( $product->get_visible_children() as $id ) {
		$variation = wc_get_product( $id );
		if ( ! $fits( $variation ) ) {
			continue;
		}
		if ( in_array( '', $variation->get_variation_attributes(), true ) ) {
			// Open to "any" value, so the customer has to choose it on the product page.
			return array( 0 => '' );
		}
		$options[ $id ] = wc_get_formatted_variation( $variation, true, false );
	}
	return $options;
}

/**
 * What the customer is asked to choose: the size, the color, or an option when there are several.
 *
 * @param WC_Product $product Variable product.
 */
function shreiber_choice_prompt( WC_Product $product ): string {
	$names = array_keys( $product->get_variation_attributes() );
	/* translators: %s: attribute, such as size. */
	return 1 === count( $names ) ? sprintf( __( 'בחרו %s', 'shreiber-theme' ), wc_attribute_label( $names[0], $product ) ) : __( 'בחרו אפשרות', 'shreiber-theme' );
}

/**
 * What the cart is missing for a deal, in words. Empty when there is nothing to say.
 *
 * @param array<string, mixed> $result Result of a deal.
 */
function shreiber_deal_message( array $result ): string {
	$deal = $result['deal'];
	$text = shreiber_deal_text( $deal );
	if ( $result['choose'] ) {
		if ( shreiber_deal_has_choice( $deal ) && ( 'cart' === $deal['type'] || 100 === $deal['percent'] ) ) {
			/* translators: %d: number of gifts. */
			return sprintf( _n( 'מגיעה לכם מתנה! בחרו אותה כאן:', 'מגיעות לכם %d מתנות! בחרו אותן כאן:', $result['choose'], 'shreiber-theme' ), $result['choose'] ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
		}
		/* translators: 1: deal, 2: quantity. */
		return sprintf( _n( '%1$s: הוסיפו עוד פריט אחד במחיר המבצע', '%1$s: הוסיפו עוד %2$d פריטים במחיר המבצע', $result['choose'], 'shreiber-theme' ), $text, $result['choose'] ); // phpcs:ignore WordPress.WP.I18n.MismatchedPlaceholders, WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
	}
	if ( $result['missing'] ) {
		/* translators: 1: deal, 2: quantity. */
		return sprintf( _n( '%1$s: חסר לכם עוד פריט אחד למבצע', '%1$s: חסרים לכם עוד %2$d פריטים למבצע', $result['missing'], 'shreiber-theme' ), $text, $result['missing'] ); // phpcs:ignore WordPress.WP.I18n.MismatchedPlaceholders, WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
	}
	/* translators: 1: deal, 2: amount. */
	return $result['short'] ? sprintf( __( '%1$s. חסרים לכם עוד %2$s', 'shreiber-theme' ), $text, shreiber_shekels( $result['short'] / 100 ) ) : '';
}

/**
 * Print the open deals of the cart, each with the products that complete it.
 *
 * Printed inside the cart form, which WooCommerce refreshes when a quantity changes. The
 * controls belong to another form, printed after it, because forms cannot be nested.
 */
function shreiber_cart_offers(): void {
	foreach ( shreiber_cart_deals() as $result ) {
		$message = shreiber_deal_message( $result );
		if ( '' === $message ) {
			continue;
		}
		get_template_part(
			'template-parts/deal-offer',
			null,
			array(
				'message'  => $message,
				'deal'     => $result['deal'],
				'products' => $result['choose'] || $result['missing'] ? shreiber_choice_products( $result['deal'] ) : array(),
			)
		);
	}
}
add_action( 'woocommerce_before_cart_table', 'shreiber_cart_offers' );

/**
 * Print the form the choice buttons belong to.
 */
function shreiber_choice_form(): void {
	echo '<form id="shreiber-choice" method="post" action="' . esc_url( wc_get_cart_url() ) . '">';
	wp_nonce_field( 'shreiber_choice', 'shreiber_choice_nonce' );
	echo '</form>';
}
add_action( 'woocommerce_after_cart', 'shreiber_choice_form' );

/**
 * Add the product that was chosen in the cart. Its price is set by the deal, never by the request.
 */
function shreiber_add_choice(): void {
	if ( ! isset( $_POST['shreiber_choice'], $_POST['shreiber_choice_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shreiber_choice_nonce'] ), 'shreiber_choice' ) ) {
		return;
	}
	$chosen  = absint( $_POST['shreiber_choice'] );
	$option  = isset( $_POST['choice'][ $chosen ] ) ? absint( $_POST['choice'][ $chosen ] ) : $chosen;
	$product = wc_get_product( $option );
	$asked   = $option ? null : wc_get_product( $chosen );
	if ( $asked && $asked->is_type( 'variable' ) ) {
		/* translators: 1: what to choose, 2: product name. */
		wc_add_notice( sprintf( __( '%1$s לפני ההוספה לסל: %2$s', 'shreiber-theme' ), shreiber_choice_prompt( $asked ), $asked->get_name() ), 'error' );
	}
	if ( $product && 'publish' === $product->get_status() && $product->is_type( array( 'simple', 'variation' ) ) ) {
		$parent = $product->get_parent_id();
		$added  = WC()->cart->add_to_cart( $parent ? $parent : $option, 1, $parent ? $option : 0, $parent ? $product->get_variation_attributes() : array() );
		if ( $added ) {
			/* translators: %s: product name. */
			wc_add_notice( sprintf( __( '%s נוסף לסל.', 'shreiber-theme' ), $product->get_name() ) );
		}
	}
	wp_safe_redirect( wc_get_cart_url() );
	exit;
}
add_action( 'wp_loaded', 'shreiber_add_choice', 20 );

/**
 * Coupon codes that may join a coupon marked "individual use only".
 *
 * @return string[]
 */
function shreiber_stacking_codes(): array {
	return array_filter( array_map( static fn( $code ) => wc_format_coupon_code( trim( $code ) ), explode( ',', shreiber_deal_settings()['stack'] ) ) );
}

/**
 * Let a joining coupon enter after an individual one.
 *
 * @param bool      $apply      Whether the new coupon may enter.
 * @param WC_Coupon $coupon     New coupon.
 * @param WC_Coupon $individual Coupon already in the cart.
 * @return bool
 */
function shreiber_join_individual( $apply, $coupon, $individual ) {
	return $apply || array_intersect( array( $coupon->get_code(), $individual->get_code() ), shreiber_stacking_codes() );
}
add_filter( 'woocommerce_apply_with_individual_use_coupon', 'shreiber_join_individual', 10, 3 );

/**
 * Keep a joining coupon when an individual one enters after it.
 *
 * @param string[]  $keep    Codes to keep.
 * @param WC_Coupon $coupon  New coupon.
 * @param string[]  $applied Codes in the cart.
 * @return string[]
 */
function shreiber_keep_joining( $keep, $coupon, $applied ) {
	$codes = shreiber_stacking_codes();
	return array_unique( array_merge( $keep, in_array( $coupon->get_code(), $codes, true ) ? $applied : array_intersect( $applied, $codes ) ) );
}
add_filter( 'woocommerce_apply_individual_use_coupon', 'shreiber_keep_joining', 10, 3 );
