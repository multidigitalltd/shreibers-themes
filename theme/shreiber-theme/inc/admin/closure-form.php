<?php
/**
 * Closing and opening the store by hand, in the control panel.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the button and the present state.
 */
function shreiber_closure_card(): void {
	$closed = shreiber_is_closed();
	?>
	<form class="shr-card shr-tools" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2><?php esc_html_e( 'סגירת האתר בשבת ובחג', 'shreiber-theme' ); ?></h2>
		<p><strong><?php echo esc_html( $closed ? __( 'האתר סגור עכשיו ללקוחות.', 'shreiber-theme' ) : __( 'האתר פתוח עכשיו.', 'shreiber-theme' ) ); ?></strong></p>
		<?php
		/**
		 * Prints information about automatic closing.
		 */
		do_action( 'shreiber_closure_panel' );
		?>
		<input type="hidden" name="action" value="shreiber_set_closed">
		<?php wp_nonce_field( 'shreiber_set_closed' ); ?>
		<button class="button" name="closed" value="<?php echo $closed ? '' : '1'; ?>"><?php echo esc_html( $closed ? __( 'פתיחת האתר', 'shreiber-theme' ) : __( 'סגירת האתר עכשיו', 'shreiber-theme' ) ); ?></button>
	</form>
	<?php
}
add_action( 'shreiber_panel_end', 'shreiber_closure_card', 5 );

/**
 * Close or open the store from the panel.
 */
function shreiber_handle_closed(): void {
	if ( ! current_user_can( SHREIBER_PANEL_CAP ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_set_closed' );
	shreiber_set_closed( ! empty( $_POST['closed'] ) );
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber&status=saved' ) );
	exit;
}
add_action( 'admin_post_shreiber_set_closed', 'shreiber_handle_closed' );
