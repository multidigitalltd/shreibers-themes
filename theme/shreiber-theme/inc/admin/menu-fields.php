<?php
/**
 * Image and card title fields on Appearance > Menus.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the fields of one menu item.
 *
 * @param int|string $item_id Menu item ID.
 * @param object     $item    Menu item.
 * @param int        $depth   Item depth.
 */
function shreiber_menu_item_fields( $item_id, $item, $depth ): void {
	$item_id = absint( $item_id );
	$image   = absint( get_post_meta( $item_id, SHREIBER_MENU_IMAGE, true ) );
	$title   = (string) get_post_meta( $item_id, SHREIBER_MENU_TITLE, true );
	$help    = 0 === (int) $depth
		? __( 'הדוגמה שמופיעה בכרטיס הכותרת של התפריט הנפתח.', 'shreiber-theme' )
		: __( 'פריט עם תמונה מוצג כאריח בתפריט הנפתח. בלי תמונה הוא מוצג ברשימת הקישורים.', 'shreiber-theme' );
	?>
	<div class="description description-wide shreiber-menu-image">
		<span><?php esc_html_e( 'תמונה בתפריט הראשי', 'shreiber-theme' ); ?></span><br>
		<span data-preview><?php echo $image ? wp_get_attachment_image( $image, array( 60, 60 ) ) : ''; ?></span>
		<input type="hidden" name="shreiber_menu_image[<?php echo absint( $item_id ); ?>]" value="<?php echo $image ? absint( $image ) : ''; ?>">
		<button type="button" class="button" data-pick><?php esc_html_e( 'בחירת תמונה', 'shreiber-theme' ); ?></button>
		<button type="button" class="button-link" data-clear<?php echo $image ? '' : ' hidden'; ?>><?php esc_html_e( 'הסרה', 'shreiber-theme' ); ?></button>
		<p class="description"><?php echo esc_html( $help ); ?></p>
	</div>
	<?php if ( 0 === (int) $depth ) : ?>
		<p class="description description-wide">
			<label for="shreiber-title-<?php echo absint( $item_id ); ?>"><?php esc_html_e( 'כותרת בכרטיס (ריק = שם הפריט)', 'shreiber-theme' ); ?></label>
			<input type="text" class="widefat" id="shreiber-title-<?php echo absint( $item_id ); ?>" name="shreiber_menu_title[<?php echo absint( $item_id ); ?>]" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<?php
	endif;
}
add_action( 'wp_nav_menu_item_custom_fields', 'shreiber_menu_item_fields', 10, 3 );

/**
 * Save the fields. WordPress has already checked the nonce of the menu screen.
 *
 * @param int $menu_id Menu ID.
 * @param int $item_id Menu item ID.
 */
function shreiber_save_menu_item_fields( $menu_id, $item_id ): void {
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['update-nav-menu-nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['update-nav-menu-nonce'] ), 'update-nav_menu' ) ) {
		return;
	}
	if ( isset( $_POST['shreiber_menu_image'][ $item_id ] ) ) {
		$image = absint( $_POST['shreiber_menu_image'][ $item_id ] );
		if ( $image ) {
			update_post_meta( $item_id, SHREIBER_MENU_IMAGE, $image );
		} else {
			delete_post_meta( $item_id, SHREIBER_MENU_IMAGE );
		}
	}
	if ( isset( $_POST['shreiber_menu_title'][ $item_id ] ) ) {
		$title = sanitize_text_field( wp_unslash( $_POST['shreiber_menu_title'][ $item_id ] ) );
		if ( '' !== $title ) {
			update_post_meta( $item_id, SHREIBER_MENU_TITLE, $title );
		} else {
			delete_post_meta( $item_id, SHREIBER_MENU_TITLE );
		}
	}
}
add_action( 'wp_update_nav_menu_item', 'shreiber_save_menu_item_fields', 10, 2 );

/**
 * Load the media picker on the menu screen only.
 *
 * @param string $hook Admin page.
 */
function shreiber_menu_admin_assets( string $hook ): void {
	if ( 'nav-menus.php' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$js = shreiber_asset( 'js', 'admin-menu' );
	if ( $js ) {
		wp_enqueue_script( 'shreiber-admin-menu', $js['url'], array( 'media-editor' ), $js['ver'], true );
	}
}
add_action( 'admin_enqueue_scripts', 'shreiber_menu_admin_assets' );
