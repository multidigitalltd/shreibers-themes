<?php
/**
 * The control panel: header, contact and homepage sections on one screen.
 *
 * The script draws the form from the field definitions in inc/options.php and posts it
 * back as JSON, which is cleaned against the same definitions.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clean the list of homepage sections. Sections of an unknown type are dropped.
 *
 * @param array<int, mixed> $sections Submitted sections, unslashed.
 * @return array<int, array<string, mixed>>
 */
function shreiber_clean_sections( array $sections ): array {
	$types = shreiber_section_types();
	$clean = array();
	foreach ( array_slice( $sections, 0, 40 ) as $section ) {
		$type = is_array( $section ) && is_string( $section['type'] ?? null ) ? $section['type'] : '';
		if ( isset( $types[ $type ] ) ) {
			$clean[] = array(
				'type'    => $type,
				'enabled' => ! empty( $section['enabled'] ),
			) + shreiber_clean_fields( $section, $types[ $type ]['fields'] );
		}
	}
	return $clean;
}

/**
 * Add the panel to the admin menu.
 */
function shreiber_panel_menu(): void {
	add_menu_page( __( 'שרייבר: לוח בקרה', 'shreiber-theme' ), __( 'שרייבר', 'shreiber-theme' ), SHREIBER_PANEL_CAP, 'shreiber', 'shreiber_panel_page', 'dashicons-store', 3 );
	// Named again as the first item, or the menu would open the size charts.
	add_submenu_page( 'shreiber', __( 'שרייבר: לוח בקרה', 'shreiber-theme' ), __( 'לוח בקרה', 'shreiber-theme' ), SHREIBER_PANEL_CAP, 'shreiber', 'shreiber_panel_page', 0 );
}
add_action( 'admin_menu', 'shreiber_panel_menu' );

/**
 * Save the panel.
 */
function shreiber_save_panel(): void {
	if ( ! current_user_can( SHREIBER_PANEL_CAP ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_save_panel' );
	// Every value is cleaned by its field type below.
	$data   = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$status = 'error';
	if ( is_array( $data ) && is_array( $data['header'] ?? null ) && is_array( $data['home'] ?? null ) ) {
		update_option( SHREIBER_OPTIONS, shreiber_clean_fields( $data['header'], shreiber_option_fields() ) );
		update_option( SHREIBER_HOME, shreiber_clean_sections( $data['home'] ), false );
		shreiber_purge_cache();
		$status = 'saved';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber&status=' . $status ) );
	exit;
}
add_action( 'admin_post_shreiber_save_panel', 'shreiber_save_panel' );

/**
 * Preview URL of every saved image and name of every saved product, by ID.
 *
 * @param array<int|string, mixed> $values Saved values.
 * @return array{images: array<int, string>, products: array<int, string>}
 */
function shreiber_panel_media( array $values ): array {
	$media = array(
		'images'   => array(),
		'products' => array(),
	);
	foreach ( shreiber_section_ids( $values ) as $id ) {
		if ( 'attachment' === get_post_type( $id ) ) {
			$media['images'][ $id ] = (string) wp_get_attachment_image_url( $id, 'medium_large' );
		} else {
			$media['products'][ $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
		}
	}
	return $media;
}

/**
 * Product categories as options, children indented under their parents.
 *
 * @return array<int, array{id: int, name: string}>
 */
function shreiber_panel_categories(): array {
	$terms     = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	$by_parent = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$by_parent[ $term->parent ][] = $term;
	}
	$walk = static function ( int $parent_id, int $depth ) use ( &$walk, $by_parent ): array {
		$options = array();
		foreach ( $by_parent[ $parent_id ] ?? array() as $term ) {
			$options[] = array(
				'id'   => $term->term_id,
				'name' => str_repeat( '— ', $depth ) . html_entity_decode( $term->name, ENT_QUOTES ),
			);
			$options   = array_merge( $options, $walk( $term->term_id, $depth + 1 ) );
		}
		return $options;
	};
	return $walk( 0, 0 );
}

/**
 * Load the panel's script and style.
 *
 * @param string $hook Admin page.
 */
function shreiber_panel_assets( string $hook ): void {
	if ( 'toplevel_page_shreiber' !== $hook ) {
		return;
	}
	$css = shreiber_asset( 'css', 'admin-panel' );
	$js  = shreiber_asset( 'js', 'admin-panel' );
	if ( ! $css || ! $js ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'shreiber-admin-panel', $css['url'], array(), $css['ver'] );
	wp_enqueue_script( 'shreiber-admin-panel', $js['url'], array( 'media-editor', 'jquery-ui-sortable', 'wp-api-fetch', 'wp-i18n' ), $js['ver'], true );

	$header = array();
	foreach ( shreiber_option_fields() as $key => $field ) {
		$header[ $key ] = shreiber_option_value( $key );
	}
	$home     = shreiber_home_sections();
	$media_of = $home;
	array_push( $media_of, array( 'image' => absint( $header['logo'] ) ), array( 'image' => absint( $header['catalog_image'] ) ) );
	$data = array(
		'headerFields' => shreiber_header_fields(),
		'shopFields'   => shreiber_shop_fields(),
		'orderFields'  => class_exists( 'WooCommerce' ) ? shreiber_checkout_fields() + shreiber_closure_fields() : array(),
		'types'        => shreiber_section_types(),
		'header'       => $header,
		'home'         => $home,
		'categories'   => shreiber_panel_categories(),
		'origin'       => home_url(),
		'media'        => array_map( static fn( $items ) => (object) $items, shreiber_panel_media( $media_of ) ),
	);
	wp_add_inline_script( 'shreiber-admin-panel', 'window.shreiberPanel = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'shreiber_panel_assets' );

/**
 * Print the result of the last action.
 */
function shreiber_panel_notice(): void {
	$status   = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	$messages = array(
		'saved' => __( 'השינויים נשמרו ומופיעים באתר.', 'shreiber-theme' ),
		'error' => __( 'השמירה נכשלה. כדאי לרענן את העמוד ולנסות שוב.', 'shreiber-theme' ),
	);
	if ( empty( $messages[ $status ] ) ) {
		return;
	}
	echo '<div class="notice notice-' . ( 'error' === $status ? 'error' : 'success' ) . '"><p>' . esc_html( $messages[ $status ] ) . '</p></div>';
}

/**
 * Print the panel.
 */
function shreiber_panel_page(): void {
	?>
	<div class="wrap shr">
		<h1><?php esc_html_e( 'שרייבר: לוח בקרה', 'shreiber-theme' ); ?></h1>
		<?php
		shreiber_panel_notice();
		if ( ! shreiber_home_sections() ) :
			?>
			<p><?php esc_html_e( 'עמוד הבית ריק. מוסיפים אליו אזורים כאן.', 'shreiber-theme' ); ?></p>
		<?php endif; ?>
		<form id="shreiber-panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shreiber_save_panel">
			<input type="hidden" name="data">
			<?php wp_nonce_field( 'shreiber_save_panel' ); ?>
			<div data-app><noscript><?php esc_html_e( 'כדי להשתמש בלוח הבקרה צריך להפעיל JavaScript בדפדפן.', 'shreiber-theme' ); ?></noscript></div>
			<div class="shr-bar">
				<button class="button button-primary button-hero"><?php esc_html_e( 'שמירת השינויים', 'shreiber-theme' ); ?></button>
				<a class="button button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'צפייה באתר (חלון חדש)', 'shreiber-theme' ); ?></a>
				<span class="shr-bar__state" role="status" data-state></span>
			</div>
		</form>
		<?php
		/**
		 * Prints more boxes at the end of the control panel.
		 */
		do_action( 'shreiber_panel_end' );
		?>
	</div>
	<?php
}
