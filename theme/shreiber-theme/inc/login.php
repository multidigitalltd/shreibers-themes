<?php
/**
 * A private address for signing in to the admin area, in place of wp-login.php.
 *
 * Works only while the "WPS Hide Login" plugin is off. With no address saved, WordPress signs in
 * as usual. If the address is lost: define( 'SHREIBER_OPEN_LOGIN', true ) in wp-config.php.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_LOGIN = 'shreiber_login_slug';

/**
 * The saved address: the last part of the link, or nothing when wp-login.php is open.
 */
function shreiber_login_slug(): string {
	// Until it is copied, the address set in the plugin.
	return (string) get_option( SHREIBER_LOGIN, get_option( 'whl_page', '' ) );
}

/**
 * Whether the theme is the one that hides wp-login.php.
 */
function shreiber_hides_login(): bool {
	$open = defined( 'SHREIBER_OPEN_LOGIN' ) && SHREIBER_OPEN_LOGIN;
	return ! $open && ! defined( 'WPS_HIDE_LOGIN_VERSION' ) && ! is_multisite() && '' !== shreiber_login_slug();
}

/**
 * Whether this request is for the private address.
 */
function shreiber_is_login_request(): bool {
	static $is = null;
	if ( null === $is ) {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared.
		$path = rawurldecode( (string) wp_parse_url( 'http://x' . $uri, PHP_URL_PATH ) );
		$is   = untrailingslashit( $path ) === (string) wp_parse_url( home_url( '/' . shreiber_login_slug() ), PHP_URL_PATH );
	}
	return $is;
}

/**
 * The private address in full.
 */
function shreiber_login_address(): string {
	return home_url( user_trailingslashit( '/' . shreiber_login_slug() ) );
}

/**
 * Send a visitor who has no business here to the "not found" page.
 */
function shreiber_refuse_login(): void {
	nocache_headers();
	wp_safe_redirect( home_url( '/404/' ) );
	exit;
}

/**
 * Replace wp-login.php in links, only where the reader may know the address.
 *
 * @param string $url Link.
 * @return string
 */
function shreiber_login_link( $url ) {
	if ( ! is_string( $url ) || ! str_contains( $url, 'wp-login.php' ) ) {
		return $url;
	}
	// Passwords of posts, privacy requests of customers and WordPress's recovery work at the old address.
	if ( preg_match( '/[?&]action=(postpass|confirmaction|enter(ed)?_recovery_mode)\b/', $url ) ) {
		return $url;
	}
	if ( ! shreiber_is_login_request() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! is_user_logged_in() ) {
		return $url;
	}
	$parts = explode( '?', $url, 2 );
	return shreiber_login_address() . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/**
 * Links to sign in, for visitors: the account page of the shop, so the private address is not shown.
 *
 * @param string $url      Link.
 * @param string $redirect Where to go afterwards.
 * @param bool   $force    Whether signing in again is required.
 * @return string
 */
function shreiber_visitor_login_link( $url, $redirect = '', $force = false ) {
	if ( ! is_string( $url ) || ! str_contains( $url, 'wp-login.php' ) ) {
		return $url;
	}
	if ( $force && is_admin() ) {
		shreiber_refuse_login();
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
}

/**
 * Show the sign-in screen of WordPress at the private address.
 */
function shreiber_show_login(): void {
	// The screen reads these from the global scope.
	global $error, $interim_login, $action, $user_login;
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Read by cache plugins.
	do_action( 'litespeed_control_set_nocache', 'login' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed's action.
	require_once ABSPATH . 'wp-login.php';
	exit;
}

/**
 * Refuse the admin area to visitors, except the addresses that serve them.
 */
function shreiber_guard_admin(): void {
	global $pagenow;
	if ( ! is_admin() || is_user_logged_in() || wp_doing_ajax() || wp_doing_cron() || 'admin-post.php' === $pagenow || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	shreiber_refuse_login();
}

/**
 * Refuse wp-login.php itself. Runs inside it, so no way of writing the address goes around this.
 */
function shreiber_guard_login(): void {
	if ( shreiber_is_login_request() || wp_is_recovery_mode() ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what to show.
	if ( 'confirmaction' === $action || ( 'postpass' === $action && isset( $_POST['post_password'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress handles the form.
		return;
	}
	if ( is_user_logged_in() ) {
		$query = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by wp_safe_redirect().
		wp_safe_redirect( shreiber_login_address() . ( $query ? '?' . $query : '' ) );
		exit;
	}
	shreiber_refuse_login();
}

if ( shreiber_hides_login() ) {
	if ( shreiber_is_login_request() ) {
		// Plugins ask these whether this is the sign-in screen.
		$GLOBALS['pagenow']     = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- It is that screen.
		$_SERVER['SCRIPT_NAME'] = (string) wp_parse_url( shreiber_login_address(), PHP_URL_PATH );
		add_action( 'wp_loaded', 'shreiber_show_login', PHP_INT_MAX );
	}
	add_action( 'wp_loaded', 'shreiber_guard_admin', 1 );
	add_action( 'login_init', 'shreiber_guard_login', 0 );
	add_filter( 'site_url', 'shreiber_login_link' );
	add_filter( 'network_site_url', 'shreiber_login_link' );
	add_filter( 'wp_redirect', 'shreiber_login_link' );
	add_filter( 'login_url', 'shreiber_visitor_login_link', 10, 3 );
	// Without this, /login and /admin would lead to the sign-in screen.
	remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
}

/**
 * Clean the address, and keep the previous one when the new one cannot be used.
 *
 * @param mixed $value Submitted value.
 */
function shreiber_clean_login_slug( $value ): string {
	$value = trim( is_string( $value ) ? $value : '', " \t\n\r/" );
	$slug  = sanitize_title_with_dashes( $value );
	if ( '' === $value ) {
		return '';
	}
	$taken = array( 'wp-admin', 'wp-login', 'wp-login-php', 'wp-content', 'wp-includes', 'wp-json', 'login', 'admin', 'dashboard', 'feed', '404' );
	if ( ! preg_match( '/^[a-z0-9][a-z0-9_-]{2,60}$/', $slug ) || in_array( $slug, $taken, true ) || get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) ) ) {
		add_settings_error( SHREIBER_LOGIN, 'taken', __( 'כתובת הכניסה לא נשמרה: צריך לפחות 3 אותיות באנגלית או ספרות, וכתובת שלא קיימת באתר.', 'shreiber-theme' ) );
		return shreiber_login_slug();
	}
	return $slug;
}

/**
 * The field in Settings, General. Only administrators reach that screen.
 */
function shreiber_login_setting(): void {
	// Deleting the plugin deletes its address, so keep a copy.
	if ( false === get_option( SHREIBER_LOGIN ) && get_option( 'whl_page' ) ) {
		update_option( SHREIBER_LOGIN, sanitize_title_with_dashes( (string) get_option( 'whl_page' ) ) );
	}
	register_setting(
		'general',
		SHREIBER_LOGIN,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'shreiber_clean_login_slug',
		)
	);
	add_settings_field(
		SHREIBER_LOGIN,
		__( 'כתובת הכניסה לניהול', 'shreiber-theme' ),
		static function () {
			echo '<code dir="ltr">' . esc_html( home_url( '/' ) ) . '</code> <input type="text" class="regular-text" dir="ltr" id="' . esc_attr( SHREIBER_LOGIN ) . '" name="' . esc_attr( SHREIBER_LOGIN ) . '" value="' . esc_attr( shreiber_login_slug() ) . '" aria-describedby="shreiber-login-help">';
			echo '<p class="description" id="shreiber-login-help">' . esc_html__( 'מי שלא מחובר ומנסה להיכנס ל-wp-login.php או ל-wp-admin מגיע לעמוד 404. ריק = הכניסה הרגילה של וורדפרס. כל עוד התוסף WPS Hide Login פעיל, הכתובת שלו קובעת.', 'shreiber-theme' ) . '</p>';
		},
		'general',
		'default',
		array( 'label_for' => SHREIBER_LOGIN )
	);
}
add_action( 'admin_init', 'shreiber_login_setting' );
