<?php
/**
 * Closing what visitors and robots have no need for: the list of users, guessing passwords, old
 * ways in, and showing the shop inside another site.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// Code is not edited from the admin area, so a stolen password cannot plant code there.
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's own constant.

/** Failures allowed for one name from one address, and for how long they are remembered. */
const SHREIBER_LOGIN_TRIES = 10;
const SHREIBER_LOGIN_WAIT  = 15 * MINUTE_IN_SECONDS;

/**
 * Security headers of the pages.
 *
 * @param array<string, string> $headers Headers.
 * @return array<string, string>
 */
function shreiber_security_headers( $headers ) {
	return array_merge(
		array(
			'X-Content-Type-Options' => 'nosniff',
			'X-Frame-Options'        => 'SAMEORIGIN',
			'Referrer-Policy'        => 'strict-origin-when-cross-origin',
		),
		is_array( $headers ) ? $headers : array()
	);
}
add_filter( 'wp_headers', 'shreiber_security_headers' );

/**
 * Refuse the list of users to whoever is not signed in: it shows the names used to sign in.
 *
 * @param mixed           $answer  Answer so far.
 * @param WP_REST_Server  $server  Server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function shreiber_hide_users( $answer, $server, $request ) {
	if ( null === $answer && ! is_user_logged_in() && preg_match( '#^/wp/v2/users(/|$)#i', $request->get_route() ) ) {
		return new WP_Error( 'rest_user_cannot_view', __( 'אין הרשאה.', 'shreiber-theme' ), array( 'status' => 401 ) );
	}
	return $answer;
}
add_filter( 'rest_pre_dispatch', 'shreiber_hide_users', 10, 3 );

/**
 * Pages of authors show the same names in their address, and the shop does not use them.
 */
function shreiber_hide_authors(): void {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'shreiber_hide_authors', -1 );
add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' );

/**
 * Leave the author's address out of the card of an embedded post.
 *
 * @param array $data Card.
 * @return array
 */
function shreiber_embed_without_author( $data ) {
	unset( $data['author_url'] );
	return $data;
}
add_filter( 'oembed_response_data', 'shreiber_embed_without_author', 20 );

// The old remote protocol: no signing in through it, and no pingbacks.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', static fn( $methods ) => array_diff_key( (array) $methods, array_flip( array( 'pingback.ping', 'pingback.extensions.getPingbacks', 'system.multicall' ) ) ) );
add_filter(
	'wp_headers',
	static function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	},
	20
);

/**
 * Where the failures of this visitor with this name are counted.
 *
 * @param string $name User name or email.
 */
function shreiber_login_key( string $name ): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'shreiber_try_' . substr( wp_hash( $ip . '|' . strtolower( trim( $name ) ) ), 0, 24 );
}

/**
 * After too many failures refuse even the right password for a while. In every other failure say
 * the same thing, so nobody learns which names exist.
 *
 * @param mixed  $user User, error or nothing yet.
 * @param string $name User name or email.
 * @return mixed
 */
function shreiber_check_login( $user, $name ) {
	if ( '' === (string) $name ) {
		return $user;
	}
	if ( (int) get_transient( shreiber_login_key( $name ) ) >= SHREIBER_LOGIN_TRIES ) {
		return new WP_Error( 'shreiber_wait', __( 'היו יותר מדי ניסיונות כניסה. אפשר לנסות שוב בעוד רבע שעה, או לאפס את הסיסמה.', 'shreiber-theme' ) );
	}
	if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
		return new WP_Error( 'incorrect_password', __( 'שם המשתמש, כתובת המייל או הסיסמה לא נכונים.', 'shreiber-theme' ) );
	}
	return $user;
}
add_filter( 'authenticate', 'shreiber_check_login', 99, 2 );

/**
 * Count a failure. The wait starts from the last one that was counted.
 *
 * @param string        $name  User name or email.
 * @param WP_Error|null $error Reason.
 */
function shreiber_count_failure( $name, $error = null ): void {
	if ( '' === (string) $name || ( is_wp_error( $error ) && 'shreiber_wait' === $error->get_error_code() ) ) {
		return;
	}
	$key = shreiber_login_key( (string) $name );
	set_transient( $key, (int) get_transient( $key ) + 1, SHREIBER_LOGIN_WAIT );
}
add_action( 'wp_login_failed', 'shreiber_count_failure', 10, 2 );

// Signing in, or choosing a new password, starts the count again.
add_action( 'wp_login', static fn( $name ) => delete_transient( shreiber_login_key( (string) $name ) ) );
add_action(
	'after_password_reset',
	static function ( $user ) {
		delete_transient( shreiber_login_key( $user->user_login ) );
		delete_transient( shreiber_login_key( $user->user_email ) );
	}
);
