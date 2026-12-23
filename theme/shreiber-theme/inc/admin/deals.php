<?php
/**
 * The screen of deals and labels.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the screen under the panel.
 */
function shreiber_deals_menu(): void {
	add_submenu_page( 'shreiber', __( 'מבצעים ותוויות', 'shreiber-theme' ), __( 'מבצעים ותוויות', 'shreiber-theme' ), SHREIBER_PANEL_CAP, 'shreiber-deals', 'shreiber_deals_page', 1 );
}
add_action( 'admin_menu', 'shreiber_deals_menu', 11 );

/**
 * Save the screen.
 */
function shreiber_save_deals(): void {
	if ( ! current_user_can( SHREIBER_PANEL_CAP ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_save_deals' );
	// Every value is cleaned by its field type below.
	$data   = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$status = 'error';
	if ( is_array( $data ) && is_array( $data['deals'] ?? null ) && is_array( $data['labels'] ?? null ) ) {
		update_option( SHREIBER_DEALS, shreiber_clean_deals( $data['deals'] ) );
		update_option( SHREIBER_LABELS, shreiber_clean_labels( $data['labels'] ) );
		update_option( SHREIBER_DEAL_SETTINGS, shreiber_clean_fields( (array) ( $data['settings'] ?? array() ), shreiber_deal_setting_fields() ) );
		$status = 'saved';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber-deals&status=' . $status ) );
	exit;
}
add_action( 'admin_post_shreiber_save_deals', 'shreiber_save_deals' );

/**
 * Load the screen's script and style.
 */
function shreiber_deals_assets(): void {
	if ( ! isset( $_GET['page'] ) || 'shreiber-deals' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which screen is open.
		return;
	}
	$css = shreiber_asset( 'css', 'admin-panel' );
	$js  = shreiber_asset( 'js', 'admin-deals' );
	if ( ! $css || ! $js ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'shreiber-admin-panel', $css['url'], array(), $css['ver'] );
	wp_enqueue_script( 'shreiber-admin-deals', $js['url'], array( 'jquery-ui-sortable', 'wp-api-fetch', 'wp-i18n' ), $js['ver'], true );

	$deals  = shreiber_deals();
	$labels = shreiber_label_rules();
	$names  = array();
	$images = array();
	foreach ( array_merge( $deals, $labels ) as $item ) {
		$image = shreiber_label_image( $item['label_image'] ?? $item['image'] ?? 0 );
		if ( $image ) {
			$images[ $image ] = (string) wp_get_attachment_image_url( $image, 'medium' );
		}
		foreach ( array_merge( $item['products'] ?? array(), $item['not_products'] ?? array(), $item['reward_products'] ?? array() ) as $id ) {
			$product      = isset( $names[ $id ] ) ? null : wc_get_product( $id );
			$names[ $id ] = $names[ $id ] ?? ( $product ? shreiber_pick_name( $product ) : __( 'מוצר שנמחק', 'shreiber-theme' ) );
		}
	}
	$data = array(
		'types'         => shreiber_deal_types(),
		'labelFields'   => shreiber_label_fields(),
		'settingFields' => shreiber_deal_setting_fields(),
		'deals'         => $deals,
		'labels'        => $labels,
		'settings'      => shreiber_clean_fields( (array) get_option( SHREIBER_DEAL_SETTINGS, array() ), shreiber_deal_setting_fields() ),
		'categories'    => shreiber_panel_categories(),
		'media'         => array(
			'images'   => (object) $images,
			'products' => (object) $names,
		),
	);
	wp_add_inline_script( 'shreiber-admin-deals', 'window.shreiberPanel = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'shreiber_deals_assets' );

/**
 * Print the result of the last action.
 */
function shreiber_deals_notice(): void {
	$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	if ( 'saved' === $status ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'השינויים נשמרו.', 'shreiber-theme' ) . '</p></div>';
	} elseif ( 'error' === $status ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'השמירה נכשלה. כדאי לרענן את העמוד ולנסות שוב.', 'shreiber-theme' ) . '</p></div>';
	}
	$report = 'imported' === $status ? get_transient( 'shreiber_deal_import' ) : false;
	if ( is_array( $report ) ) {
		/* translators: %d: number of deals. */
		echo '<div class="notice notice-' . ( $report['notes'] ? 'warning' : 'success' ) . '"><p>' . esc_html( sprintf( __( 'יובאו %d מבצעים.', 'shreiber-theme' ), $report['added'] ) ) . '</p>';
		if ( $report['notes'] ) {
			echo '<ul style="list-style:disc;padding-inline-start:20px"><li>' . implode( '</li><li>', array_map( 'esc_html', $report['notes'] ) ) . '</li></ul>';
		}
		echo '</div>';
	}
	if ( shreiber_deals_paused() ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'התוסף Discount Rules עדיין פעיל, ולכן המבצעים כאן ממתינים: כך לקוח לא יקבל הנחה כפולה. הם יתחילו לפעול מיד כשמכבים את התוסף.', 'shreiber-theme' ) . '</p></div>';
	}
	if ( ! wc_coupons_enabled() ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'הקופונים כבויים ב-WooCommerce (הגדרות ← כללי), ובלעדיהם המבצעים לא חלים בסל.', 'shreiber-theme' ) . '</p></div>';
	}
}

/**
 * Print the screen.
 */
function shreiber_deals_page(): void {
	$action = admin_url( 'admin-post.php' );
	?>
	<div class="wrap shr">
		<h1><?php esc_html_e( 'מבצעים ותוויות', 'shreiber-theme' ); ?></h1>
		<?php shreiber_deals_notice(); ?>
		<form id="shreiber-panel" method="post" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="action" value="shreiber_save_deals">
			<input type="hidden" name="data">
			<?php wp_nonce_field( 'shreiber_save_deals' ); ?>
			<div data-app><noscript><?php esc_html_e( 'כדי להשתמש במסך צריך להפעיל JavaScript בדפדפן.', 'shreiber-theme' ); ?></noscript></div>
			<div class="shr-bar">
				<button class="button button-primary button-hero"><?php esc_html_e( 'שמירת השינויים', 'shreiber-theme' ); ?></button>
				<span class="shr-bar__state" role="status" data-state></span>
			</div>
		</form>
		<form class="shr-card shr-tools" method="post" action="<?php echo esc_url( $action ); ?>" enctype="multipart/form-data">
			<h2><?php esc_html_e( 'ייבוא מ-Discount Rules', 'shreiber-theme' ); ?></h2>
			<p><?php esc_html_e( 'מוסיף את המבצעים מהתוסף הקודם. מבצע שכבר יובא לא נוסף שוב. כדאי לשמור שינויים לפני הייבוא.', 'shreiber-theme' ); ?></p>
			<input type="hidden" name="action" value="shreiber_import_deals">
			<?php wp_nonce_field( 'shreiber_import_deals' ); ?>
			<?php if ( shreiber_has_old_rules() ) : ?>
				<p><button class="button" name="from" value="site"><?php esc_html_e( 'ייבוא ישיר מהאתר', 'shreiber-theme' ); ?></button></p>
			<?php endif; ?>
			<p>
				<label for="shr-csv"><?php esc_html_e( 'או מקובץ ייצוא (CSV):', 'shreiber-theme' ); ?></label>
				<input id="shr-csv" type="file" name="csv" accept=".csv,text/csv">
				<button class="button" name="from" value="file"><?php esc_html_e( 'ייבוא מהקובץ', 'shreiber-theme' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}
