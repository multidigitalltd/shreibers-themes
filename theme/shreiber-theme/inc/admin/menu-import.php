<?php
/**
 * One-time import of the menus that were built by hand in Elementor (inc/data/menus.json).
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Describe a URL as a menu item: a linked category, page or product when it exists, else a plain link.
 *
 * @param string $url Site path or full URL.
 * @return array<string, mixed>
 */
function shreiber_import_target( string $url ): array {
	$custom = array(
		'menu-item-type' => 'custom',
		'menu-item-url'  => '' === $url ? '#' : ( str_starts_with( $url, '/' ) ? home_url( $url ) : $url ),
	);
	if ( ! str_starts_with( $url, '/' ) ) {
		return $custom;
	}
	$path = trim( $url, '/' );
	$slug = basename( $path );
	if ( str_starts_with( $path, 'product-category/' ) ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		return $term ? array(
			'menu-item-type'      => 'taxonomy',
			'menu-item-object'    => 'product_cat',
			'menu-item-object-id' => $term->term_id,
		) : $custom;
	}
	$type = str_starts_with( $path, 'product/' ) ? 'product' : 'page';
	$post = get_page_by_path( 'product' === $type ? $slug : $path, OBJECT, $type );
	return $post && 'publish' === $post->post_status ? array(
		'menu-item-type'      => 'post_type',
		'menu-item-object'    => $type,
		'menu-item-object-id' => $post->ID,
	) : $custom;
}

/**
 * Add items to a menu, with their children.
 *
 * @param int                              $menu_id   Menu ID.
 * @param array<int, array<string, mixed>> $items     Items from the data file.
 * @param int                              $parent_id Parent menu item ID.
 * @param string[]                         $missing   Collects images and links that were not found.
 */
function shreiber_import_items( int $menu_id, array $items, int $parent_id, array &$missing ): void {
	foreach ( $items as $item ) {
		$target = shreiber_import_target( $item['url'] );
		if ( 'custom' === $target['menu-item-type'] && str_starts_with( $item['url'], '/product' ) ) {
			$missing[] = $item['title'] . ': ' . $item['url'];
		}
		$item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			$target + array(
				'menu-item-title'     => wp_slash( $item['title'] ),
				'menu-item-parent-id' => $parent_id,
				'menu-item-status'    => 'publish',
			)
		);
		if ( is_wp_error( $item_id ) ) {
			$missing[] = $item['title'];
			continue;
		}
		if ( ! empty( $item['image'] ) ) {
			$image = attachment_url_to_postid( trailingslashit( wp_get_upload_dir()['baseurl'] ) . $item['image'] );
			if ( $image ) {
				update_post_meta( $item_id, SHREIBER_MENU_IMAGE, $image );
			} else {
				$missing[] = $item['title'] . ': ' . $item['image'];
			}
		}
		if ( ! empty( $item['panel_title'] ) ) {
			update_post_meta( $item_id, SHREIBER_MENU_TITLE, sanitize_text_field( $item['panel_title'] ) );
		}
		shreiber_import_items( $menu_id, $item['children'] ?? array(), $item_id, $missing );
	}
}

/**
 * Names of the imported menus, by location.
 *
 * @return array<string, string>
 */
function shreiber_import_names(): array {
	return array(
		'primary' => __( 'שרייבר: תפריט ראשי', 'shreiber-theme' ),
		'footer'  => __( 'שרייבר: תפריט תחתון', 'shreiber-theme' ),
	);
}

/**
 * Whether both menus were imported.
 */
function shreiber_menus_imported(): bool {
	return ! array_filter( shreiber_import_names(), static fn( $name ) => ! wp_get_nav_menu_object( $name ) );
}

/**
 * Create the menus and assign them. Runs once for each menu: afterwards the choice of the
 * site's managers is left alone.
 *
 * When the theme is changed WordPress assigns some menu of the previous theme by itself, so a
 * location that has a menu does not mean that the import was done. That menu is kept in the list.
 *
 * @return string[] Images and links that were not found.
 */
function shreiber_import_menus(): array {
	$data      = wp_json_file_decode( SHREIBER_DIR . '/inc/data/menus.json', array( 'associative' => true ) );
	$locations = get_nav_menu_locations();
	$missing   = array();
	foreach ( shreiber_import_names() as $location => $name ) {
		$ready = wp_get_nav_menu_object( $name );
		if ( $ready && ! wp_get_nav_menu_object( $locations[ $location ] ?? 0 ) ) {
			$locations[ $location ] = $ready->term_id;
		}
		if ( $ready || empty( $data[ $location ] ) ) {
			continue;
		}
		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			$missing[] = $menu_id->get_error_message();
			continue;
		}
		shreiber_import_items( $menu_id, $data[ $location ], 0, $missing );
		$locations[ $location ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	return $missing;
}

/**
 * Handle the import button.
 */
function shreiber_handle_menu_import(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_import_menus' );
	set_transient( 'shreiber_import_missing', shreiber_import_menus(), 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'nav-menus.php?shreiber-imported=1' ) );
	exit;
}
add_action( 'admin_post_shreiber_import_menus', 'shreiber_handle_menu_import' );

/**
 * Offer the import on the menu screen while a location is empty, and report its result.
 */
function shreiber_menu_import_notice(): void {
	if ( 'nav-menus' !== get_current_screen()->id || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	if ( isset( $_GET['shreiber-imported'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$missing = (array) get_transient( 'shreiber_import_missing' );
		$missing = array_filter( $missing );
		echo '<div class="notice notice-' . ( $missing ? 'warning' : 'success' ) . '"><p>' . esc_html__( 'התפריטים יובאו.', 'shreiber-theme' ) . '</p>';
		if ( $missing ) {
			echo '<p>' . esc_html__( 'לא נמצאו באתר:', 'shreiber-theme' ) . '</p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $missing ) ) . '</li></ul>';
		}
		echo '</div>';
		return;
	}
	if ( shreiber_menus_imported() ) {
		return;
	}
	?>
	<div class="notice notice-info">
		<p><?php esc_html_e( 'אפשר לייבא את התפריט הראשי והתחתון מהאתר הקודם, עם כל הקישורים והתמונות.', 'shreiber-theme' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shreiber_import_menus">
			<?php wp_nonce_field( 'shreiber_import_menus' ); ?>
			<p><button class="button button-primary"><?php esc_html_e( 'ייבוא התפריטים', 'shreiber-theme' ); ?></button></p>
		</form>
	</div>
	<?php
}
add_action( 'admin_notices', 'shreiber_menu_import_notice' );
