<?php
/**
 * Reading time of a post: counted from its text, or written by hand.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_READING = '_shreiber_reading';

/**
 * Text of the reading time.
 *
 * @param int $id Post.
 */
function shreiber_reading_time( int $id ): string {
	$time = trim( (string) get_post_meta( $id, SHREIBER_READING, true ) );
	if ( '' === $time ) {
		$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ) ) );
		$time  = (string) max( 1, (int) round( count( $words ) / 200 ) );
	}
	if ( ! ctype_digit( $time ) ) {
		return $time;
	}
	/* translators: %d: minutes. */
	return 1 === (int) $time ? __( 'דקת קריאה', 'shreiber-theme' ) : sprintf( __( '%d דקות קריאה', 'shreiber-theme' ), $time );
}

/**
 * Add the field to the post screen.
 */
function shreiber_reading_box(): void {
	add_meta_box(
		'shreiber-reading',
		__( 'משך זמן קריאה', 'shreiber-theme' ),
		static function ( WP_Post $post ): void {
			wp_nonce_field( 'shreiber_reading', 'shreiber_reading_nonce' );
			echo '<p><label for="shreiber-reading">' . esc_html__( 'דקות. ריק = חישוב לפי אורך הטקסט.', 'shreiber-theme' ) . '</label></p>';
			echo '<input type="text" class="widefat" id="shreiber-reading" name="shreiber_reading" value="' . esc_attr( get_post_meta( $post->ID, SHREIBER_READING, true ) ) . '">';
		},
		'post',
		'side'
	);
}
add_action( 'add_meta_boxes_post', 'shreiber_reading_box' );

/**
 * Save the field.
 *
 * @param int $id Post.
 */
function shreiber_save_reading( $id ): void {
	if ( ! isset( $_POST['shreiber_reading_nonce'], $_POST['shreiber_reading'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shreiber_reading_nonce'] ), 'shreiber_reading' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$time = sanitize_text_field( wp_unslash( $_POST['shreiber_reading'] ) );
	if ( '' === $time ) {
		delete_post_meta( $id, SHREIBER_READING );
	} else {
		update_post_meta( $id, SHREIBER_READING, wp_slash( $time ) );
	}
}
add_action( 'save_post_post', 'shreiber_save_reading' );
