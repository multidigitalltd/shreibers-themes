<?php
/**
 * One button that brings everything from the previous site.
 *
 * Each part runs in a request of its own, so a large store does not run out of time.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_IMPORT_BATCH = 20;

/**
 * A line of the report, with what was not found.
 *
 * @param string   $text    Line.
 * @param string[] $missing What was not found.
 */
function shreiber_import_line( string $text, array $missing ): string {
	$missing = array_unique( array_filter( $missing ) );
	return $missing ? $text . ' ' . __( 'לא נמצאו באתר:', 'shreiber-theme' ) . ' ' . implode( ', ', $missing ) : $text;
}

/**
 * The parts, in order. Each one returns lines for the report.
 *
 * @return array<string, callable|null> Null for the pages, which take several requests.
 */
function shreiber_import_steps(): array {
	$steps = array(
		'menus' => static fn() => array( shreiber_import_line( __( 'תפריטים: מוכנים.', 'shreiber-theme' ), shreiber_import_menus() ) ),
		'home'  => static fn() => array( shreiber_import_line( __( 'עמוד הבית: מוכן.', 'shreiber-theme' ), shreiber_import_home() ) ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$steps['texts']  = static function () {
			$result = shreiber_import_category_texts();
			/* translators: %d: number of categories. */
			return array( shreiber_import_line( sprintf( __( 'טקסטים ותמונות: נוספו ל-%d קטגוריות.', 'shreiber-theme' ), $result['done'] ), $result['missing'] ) );
		};
		$steps['charts'] = static function () {
			$result = shreiber_import_charts();
			/* translators: 1: number of charts, 2: number of products. */
			return array( sprintf( __( 'טבלאות מידות: נוצרו %1$d ושויכו ל-%2$d מוצרים.', 'shreiber-theme' ), $result['charts'], $result['products'] ) );
		};
		/* translators: %d: number of labels. */
		$steps['labels'] = static fn() => array( sprintf( __( 'תוויות: נוספו %d, והן מוצגות על המוצרים כמו באתר הקודם.', 'shreiber-theme' ), shreiber_import_labels() ) );
		// While Discount Rules is active the deals wait, and no price is counted twice. Without it
		// they would change prices at once, so someone has to import them knowingly.
		if ( shreiber_has_old_rules() && shreiber_deals_paused() ) {
			$steps['deals'] = static function () {
				global $wpdb;
				$report = shreiber_import_deals( (array) $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}wdr_rules WHERE deleted = 0 ORDER BY priority", ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
				/* translators: %d: number of deals. */
				return array_merge( array( sprintf( __( 'מבצעים: נוספו %d. הם יתחילו לפעול כש-Discount Rules יכובה.', 'shreiber-theme' ), $report['added'] ) ), $report['notes'] );
			};
		} elseif ( shreiber_has_old_rules() ) {
			$steps['deals'] = static fn() => array( __( 'מבצעים: לא יובאו, כי Discount Rules כבוי והם היו משנים מחירים מיד. מייבאים במסך "מבצעים ותוויות".', 'shreiber-theme' ) );
		}
	}
	// The page of the branches is read after it was converted.
	$steps['pages']  = null;
	$steps['stores'] = 'shreiber_import_stores';
	return $steps;
}

/**
 * Convert the next pages.
 *
 * @param int $skip Pages at the head of the list that could not be converted.
 * @return array{lines: string[], skip: int, more: bool}
 */
function shreiber_import_pages( int $skip ): array {
	$lines = array();
	$pages = array_slice( shreiber_elementor_pages(), $skip, SHREIBER_IMPORT_BATCH );
	foreach ( $pages as $page ) {
		$result  = shreiber_convert_page( $page->ID );
		$lines[] = shreiber_convert_line( $page->post_title, $result );
		$skip   += $result['done'] ? 0 : 1;
	}
	return array(
		'lines' => $lines,
		'skip'  => $skip,
		'more'  => SHREIBER_IMPORT_BATCH === count( $pages ),
	);
}

/**
 * Run one part and go on to the next.
 */
function shreiber_handle_import_all(): void {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_import_all' );
	$key   = 'shreiber_convert_' . get_current_user_id();
	$steps = shreiber_import_steps();
	$names = array_keys( $steps );
	$step  = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : $names[0];
	$skip  = isset( $_GET['skip'] ) ? absint( $_GET['skip'] ) : 0;
	$lines = $step === $names[0] ? array() : (array) get_transient( $key );
	$index = array_search( $step, $names, true );
	$next  = false !== $index && isset( $names[ $index + 1 ] ) ? array( 'step' => $names[ $index + 1 ] ) : array();
	if ( isset( $steps[ $step ] ) ) {
		$lines = array_merge( $lines, $steps[ $step ]() );
	} elseif ( 'pages' === $step ) {
		$result = shreiber_import_pages( $skip );
		$lines  = array_merge( $lines, $result['lines'] );
		if ( $result['more'] ) {
			$next = array(
				'step' => 'pages',
				'skip' => $result['skip'],
			);
		}
	}
	set_transient( $key, $lines, HOUR_IN_SECONDS );
	if ( $next ) {
		$args = array(
			'action'   => 'shreiber_import_all',
			'_wpnonce' => wp_create_nonce( 'shreiber_import_all' ),
		);
		wp_safe_redirect( add_query_arg( $args + $next, admin_url( 'admin-post.php' ) ) );
		exit;
	}
	shreiber_purge_cache();
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber-move' ) );
	exit;
}
add_action( 'admin_post_shreiber_import_all', 'shreiber_handle_import_all' );

/**
 * After the theme is activated, point to the button until the content is in place.
 */
function shreiber_import_reminder(): void {
	$screen = get_current_screen();
	if ( ! current_user_can( 'manage_options' ) || ! $screen || str_ends_with( $screen->id, 'shreiber-move' ) || ( shreiber_home_sections() && shreiber_menus_imported() ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p><strong><?php esc_html_e( 'תבנית שרייבר: התכנים מהאתר הקודם עוד לא יובאו.', 'shreiber-theme' ); ?></strong>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=shreiber-move' ) ); ?>"><?php esc_html_e( 'למסך הייבוא', 'shreiber-theme' ); ?></a></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'shreiber_import_reminder' );
