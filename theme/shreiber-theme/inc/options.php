<?php
/**
 * Site options with their default values. The control panel (stage 3) edits them.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default option values, taken from the site as it was before this theme.
 *
 * @return array<string, string>
 */
function shreiber_option_defaults(): array {
	return array(
		'topbar_text'       => __( 'משלוח חינם החל מ 399 ₪', 'shreiber-theme' ),
		'phone'             => '077-9971997',
		'club_text'         => __( 'התחברות/הרשמה למועדון', 'shreiber-theme' ),
		'club_url'          => '/simplyclub/',
		'contact_recipient' => '',
	);
}

/**
 * One option value.
 *
 * @param string $key Option key.
 */
function shreiber_option( string $key ): string {
	$saved    = (array) get_option( 'shreiber_options', array() );
	$defaults = shreiber_option_defaults();
	return (string) ( $saved[ $key ] ?? $defaults[ $key ] ?? '' );
}

/**
 * Phone number as a tel: link target, in international form for Israeli numbers.
 */
function shreiber_phone_href(): string {
	$digits = preg_replace( '/[^0-9+]/', '', shreiber_option( 'phone' ) );
	return '' === $digits ? '' : 'tel:' . preg_replace( '/^0/', '+972', $digits );
}
