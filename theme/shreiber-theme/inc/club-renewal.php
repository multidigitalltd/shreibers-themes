<?php
/**
 * Renewing a SimplyClub membership from SimplyClub's box in the cart and at checkout.
 *
 * The visitor's club card is always found on the server, never taken from the request. Nothing
 * is written to SimplyClub: the renewal product is added to the cart, and the club's own plugin
 * renews the membership when the order is paid.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// SimplyClub's number for a search by card, as in version 6.0.6 of its plugin.
const SHREIBER_CLUB_BY_CARD = 17;

// While the previous snippet is active it prints the renewal itself.
if ( ! class_exists( 'SCMRF_Renewal_301', false ) ) {
	add_action( 'simply_before_offer_box', 'shreiber_club_slot', 25 );
	add_action( 'wp_enqueue_scripts', 'shreiber_club_assets' );
	foreach ( array( 'status', 'renew' ) as $shreiber_action ) {
		add_action( "wp_ajax_shreiber_club_{$shreiber_action}", "shreiber_club_ajax_{$shreiber_action}" );
		add_action( "wp_ajax_nopriv_shreiber_club_{$shreiber_action}", "shreiber_club_ajax_{$shreiber_action}" );
	}
}

/**
 * Whether SimplyClub's plugin and a store session are available.
 */
function shreiber_club_ready(): bool {
	return class_exists( 'Simply_Club_Auth' ) && WC()->session;
}

/**
 * Decode a value kept by SimplyClub's plugin: JSON, serialized or base64, one inside another.
 *
 * @param mixed $value Stored value.
 * @return object|array|null
 */
function shreiber_club_decode( $value ) {
	for ( $step = 0; $step < 6; $step++ ) {
		if ( is_object( $value ) || is_array( $value ) ) {
			return $value;
		}
		$value = is_string( $value ) && strlen( $value ) <= MB_IN_BYTES ? trim( $value ) : '';
		if ( '' === $value ) {
			return null;
		}
		if ( is_serialized( $value ) ) {
			$value = @unserialize( $value, array( 'allowed_classes' => array( 'stdClass' ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- The other plugin's format; no classes are allowed.
			continue;
		}
		$json = json_decode( $value );
		if ( JSON_ERROR_NONE === json_last_error() ) {
			$value = $json;
			continue;
		}
		$raw = base64_decode( $value, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The other plugin's format.
		if ( false === $raw || base64_encode( $raw ) !== $value ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Checks that it was base64.
			return null;
		}
		$value = $raw;
	}
	return null;
}

/**
 * One property of a decoded object or array.
 *
 * @param mixed  $data Decoded value.
 * @param string $key  Property.
 * @return mixed
 */
function shreiber_club_get( $data, string $key ) {
	return is_object( $data ) ? ( $data->{$key} ?? null ) : ( is_array( $data ) ? ( $data[ $key ] ?? null ) : null );
}

/**
 * A club card number, or an empty string when it does not look like one.
 *
 * @param mixed $value Value.
 */
function shreiber_club_card( $value ): string {
	$value = is_string( $value ) || is_int( $value ) ? trim( (string) $value ) : '';
	return preg_match( '/^[A-Za-z0-9_-]{1,80}$/D', $value ) ? $value : '';
}

/**
 * The member who is visiting: a signed-in member, or a guest who confirmed a code by SMS.
 *
 * @return array{card: string, id: string}|null The ID ties a request to this member and session.
 */
function shreiber_club_member(): ?array {
	if ( ! shreiber_club_ready() ) {
		return null;
	}
	$user = get_current_user_id();
	$card = $user && 'yes' === get_user_meta( $user, 'sclub_membership', true ) ? shreiber_club_card( get_user_meta( $user, 'sclub_cardnumber', true ) ) : '';
	// A phone number alone proves nothing, so the code must have been confirmed.
	if ( '' === $card && in_array( WC()->session->get( 'sc_otp_status' ), array( 'true', true ), true ) ) {
		$card = shreiber_club_card( shreiber_club_get( shreiber_club_get( shreiber_club_decode( WC()->session->get( 'sc_otp_response' ) ), 'Member' ), 'CardNumber' ) );
	}
	$session = (string) WC()->session->get_customer_id();
	return '' === $card || '' === $session ? null : array(
		'card' => $card,
		'id'   => hash_hmac( 'sha256', "{$user}|{$session}|{$card}", wp_salt( 'nonce' ) ),
	);
}

/**
 * Time of a date received from SimplyClub. A date without an hour ends at midnight.
 *
 * @param mixed $value Date.
 */
function shreiber_club_time( $value ): ?int {
	$value = is_string( $value ) || is_int( $value ) ? trim( (string) $value ) : '';
	if ( preg_match( '~^/Date\((\d{10})(\d{3})?(?:[+-]\d{4})?\)/$~D', $value, $match ) ) {
		return (int) $match[1];
	}
	foreach ( array( '!Y-m-d', '!Y/m/d', '!d/m/Y', '!d-m-Y', '!d.m.Y' ) as $format ) {
		$date = DateTimeImmutable::createFromFormat( $format, $value, wp_timezone() );
		// Compared back, so that 31/02 is not read as a day in March.
		if ( $date && $date->format( substr( $format, 1 ) ) === $value ) {
			return $date->setTime( 23, 59, 59 )->getTimestamp();
		}
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?$/D', $value ) || date_parse( $value )['warning_count'] || date_parse( $value )['error_count'] ) {
		return null;
	}
	$date = new DateTimeImmutable( $value, wp_timezone() );
	return ( '00:00:00' === $date->format( 'H:i:s' ) ? $date->setTime( 23, 59, 59 ) : $date )->getTimestamp();
}

/**
 * State of the membership: active, expired, join (never activated) or unknown.
 *
 * @param array{card: string, id: string} $member Member.
 * @param bool                            $ask    Ask SimplyClub. Otherwise only a saved answer is used.
 * @return array{state: string, expiry: int|null, checked: bool}
 */
function shreiber_club_state( array $member, bool $ask = false ): array {
	$key   = 'shreiber_club_' . $member['id'];
	$saved = get_transient( $key );
	if ( ! $ask ) {
		return is_array( $saved ) ? $saved : array(
			'state'   => 'unknown',
			'expiry'  => null,
			'checked' => false,
		);
	}

	// Only this request is limited, so that a slow answer does not hold the customer.
	$limit = static function ( $args, $url ) {
		if ( str_ends_with( untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/Member/MemberGetDetails' ) ) {
			$args['timeout'] = 8;
		}
		return $args;
	};
	add_filter( 'http_request_args', $limit, 999, 2 );
	try {
		$answer = shreiber_club_decode( ( new Simply_Club_Auth() )->GetMemberDetails( SHREIBER_CLUB_BY_CARD, $member['card'] ) );
	} catch ( Throwable $error ) {
		$answer = null;
	}
	remove_filter( 'http_request_args', $limit, 999 );

	$details = shreiber_club_get( $answer, 'Member' );
	$found   = in_array( shreiber_club_get( $answer, 'ErrorCode' ), array( 0, '0' ), true ) && hash_equals( $member['card'], shreiber_club_card( shreiber_club_get( $details, 'CardNumber' ) ) );
	$expiry  = null;
	$state   = 'unknown';
	if ( $found ) {
		foreach ( array( 'ExpDate', 'ExpirationDate', 'ExpiryDate', 'MembershipExpirationDate' ) as $field ) {
			$expiry ??= shreiber_club_time( shreiber_club_get( $details, $field ) );
		}
		$created = shreiber_club_time( shreiber_club_get( $details, 'CreatedDate' ) );
		if ( null !== $expiry ) {
			// SimplyClub marks a member who never activated with an expiry before the creation.
			$state = null !== $created && $expiry < $created ? 'join' : ( $expiry <= time() ? 'expired' : 'active' );
		}
	}
	$result = array(
		'state'   => $state,
		'expiry'  => $expiry,
		'checked' => true,
	);
	set_transient( $key, $result, $found ? 2 * MINUTE_IN_SECONDS : 30 );
	return $result;
}

/**
 * Whether the cart holds a renewal, a new membership, or none of them.
 */
function shreiber_club_in_cart(): string {
	$products = array(
		'renew' => absint( get_option( 'sc-renew-membership' ) ),
		'join'  => absint( get_option( 'sc-join-membership' ) ),
	);
	$in_cart  = WC()->cart ? wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) : array();
	$found    = array_intersect( array_filter( $products ), $in_cart );
	return (string) array_key_first( $found );
}

/**
 * The renewal product.
 */
function shreiber_club_product(): ?WC_Product {
	$product = wc_get_product( absint( get_option( 'sc-renew-membership' ) ) );
	return $product ? $product : null;
}

/**
 * Whether the renewal can be bought now.
 *
 * @param WC_Product $product Renewal product.
 */
function shreiber_club_buyable( WC_Product $product ): bool {
	return $product->is_type( 'simple' ) && 'publish' === $product->get_status() && '' !== $product->get_sku() && $product->is_purchasable() && $product->is_in_stock();
}

/**
 * The renewal offer.
 *
 * @param array{state: string, expiry: int|null, checked: bool} $club State of the membership.
 */
function shreiber_club_html( array $club ): string {
	$cart    = shreiber_club_in_cart();
	$product = shreiber_club_product();
	// SimplyClub's own box handles a member who has not joined yet.
	if ( ! $product || ( 'join' === $club['state'] && 'renew' !== $cart ) ) {
		return '';
	}
	ob_start();
	get_template_part(
		'template-parts/club-renewal',
		null,
		array(
			'cart'    => $cart,
			'state'   => $club['state'],
			'expiry'  => $club['expiry'],
			'price'   => wc_price( wc_get_price_to_display( $product, array( 'display_context' => 'cart' ) ) ),
			'buyable' => shreiber_club_buyable( $product ),
		)
	);
	return (string) ob_get_clean();
}

/**
 * Print the offer inside SimplyClub's box. When the membership was not checked yet the script
 * asks for it, so the page does not wait.
 */
function shreiber_club_slot(): void {
	$member = is_admin() && ! wp_doing_ajax() ? null : shreiber_club_member();
	if ( ! $member ) {
		return;
	}
	$club = shreiber_club_state( $member );
	shreiber_club_assets( true );
	echo '<div class="club-renewal" data-club="' . esc_attr( wp_create_nonce( 'shreiber_club_' . $member['id'] ) ) . '" data-checked="' . ( $club['checked'] ? '1' : '' ) . '">' . shreiber_club_html( $club ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
}

/**
 * Load the script and style in the cart, at checkout and wherever the box was printed.
 *
 * @param mixed $printed True when the box is on this page.
 */
function shreiber_club_assets( $printed = false ): void {
	if ( ! class_exists( 'Simply_Club_Auth' ) || wp_doing_ajax() || ( true !== $printed && ! is_cart() && ! is_checkout() ) ) {
		return;
	}
	$css = shreiber_asset( 'css', 'club' );
	$js  = shreiber_asset( 'js', 'club' );
	if ( $css && $js && ! wp_script_is( 'shreiber-club' ) ) {
		wp_enqueue_style( 'shreiber-club', $css['url'], array(), $css['ver'] );
		wp_enqueue_script( 'shreiber-club', $js['url'], array(), $js['ver'], true );
		$words = array(
			'url'     => admin_url( 'admin-ajax.php' ),
			'adding'  => __( 'מוסיף את חידוש החברות לסל…', 'shreiber-theme' ),
			'failed'  => __( 'לא התקבלה תשובה. כדאי לבדוק את הסל לפני ניסיון נוסף.', 'shreiber-theme' ),
			'confirm' => __( 'לא נמצא שתוקף החברות הסתיים. להוסיף בכל זאת חידוש בתשלום לסל?', 'shreiber-theme' ),
		);
		wp_add_inline_script( 'shreiber-club', 'window.shreiberClub = ' . wp_json_encode( $words, JSON_HEX_TAG ) . ';', 'before' );
	}
}

/**
 * Check a request of the script: the member, and a token that belongs to them.
 *
 * @return array{card: string, id: string}
 */
function shreiber_club_authorize(): array {
	nocache_headers();
	if ( ! WC()->cart ) {
		wc_load_cart();
	}
	$member = shreiber_club_member();
	if ( ! $member || ! check_ajax_referer( 'shreiber_club_' . $member['id'], 'token', false ) ) {
		wp_send_json_error( array( 'message' => __( 'החיבור למועדון השתנה או פג. יש לרענן את העמוד ולהתחבר שוב.', 'shreiber-theme' ) ), 403 );
	}
	return $member;
}

/**
 * Send the offer with a fresh state.
 */
function shreiber_club_ajax_status(): void {
	wp_send_json_success( array( 'html' => shreiber_club_html( shreiber_club_state( shreiber_club_authorize(), true ) ) ) );
}

/**
 * Add the renewal to the cart. A membership that is not known to have ended is renewed only
 * after the customer confirmed it.
 */
function shreiber_club_ajax_renew(): void {
	$member  = shreiber_club_authorize();
	$product = shreiber_club_product();
	$error   = '';
	$confirm = false;
	$club    = shreiber_club_state( $member );
	if ( ! shreiber_club_in_cart() ) {
		$club = shreiber_club_state( $member, true );
		if ( ! $product || ! shreiber_club_buyable( $product ) ) {
			$error = __( 'חידוש החברות לא זמין כרגע לרכישה. אפשר לפנות לשירות הלקוחות.', 'shreiber-theme' );
		} elseif ( 'join' === $club['state'] ) {
			$error = __( 'לפי נתוני המועדון נדרשת הצטרפות ולא חידוש. אפשר להשתמש בכפתור ההצטרפות או לפנות לשירות הלקוחות.', 'shreiber-theme' );
		} elseif ( 'expired' !== $club['state'] && '1' !== ( $_POST['confirmed'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in shreiber_club_authorize().
			$confirm = true;
		} else {
			$valid = apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 1 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			if ( ! $valid || ! WC()->cart->add_to_cart( $product->get_id() ) ) {
				$error = __( 'לא ניתן היה להוסיף את החידוש לסל. אפשר לפנות לשירות הלקוחות.', 'shreiber-theme' );
			}
		}
	}
	if ( '' !== $error ) {
		wp_send_json_error( array( 'message' => $error ), 400 );
	}
	wp_send_json_success(
		array(
			'html'     => shreiber_club_html( $club ),
			'confirm'  => $confirm,
			'checkout' => wc_get_checkout_url(),
		)
	);
}
