<?php
/**
 * Import of the rules of "Discount Rules for WooCommerce", from its table or its CSV export.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the table of the previous plugin is in the database.
 */
function shreiber_has_old_rules(): bool {
	global $wpdb;
	$table = $wpdb->prefix . 'wdr_rules';
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One check on an admin screen.
}

/**
 * Handle the import form.
 */
function shreiber_handle_deal_import(): void {
	global $wpdb;
	if ( ! current_user_can( SHREIBER_PANEL_CAP ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_import_deals' );
	$rows = array();
	if ( 'site' === ( $_POST['from'] ?? '' ) ) {
		$rows = shreiber_has_old_rules() ? $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}wdr_rules WHERE deleted = 0 ORDER BY priority", ARRAY_A ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
	} elseif ( isset( $_FILES['csv']['tmp_name'] ) && is_uploaded_file( $_FILES['csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- A path made by PHP.
		$rows = shreiber_read_csv( $_FILES['csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- A path made by PHP.
	}
	set_transient( 'shreiber_deal_import', shreiber_import_deals( $rows ), 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber-deals&status=imported' ) );
	exit;
}
add_action( 'admin_post_shreiber_import_deals', 'shreiber_handle_deal_import' );

/**
 * Rows of a CSV file, by the names in its first line. A line that does not fit them is kept
 * without a type, so that the report names it.
 *
 * @param string $path File.
 * @return array<int, array<string, string>>
 */
function shreiber_read_csv( string $path ): array {
	$rows = array();
	$file = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reads an uploaded file line by line.
	$head = $file ? fgetcsv( $file, 0, ',', '"', '\\' ) : false;
	if ( ! $head ) {
		return $rows;
	}
	$head[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $head[0] );
	$head[0] = trim( $head[0], '"' );
	for ( $line = 0; $line < 500; $line++ ) {
		$row = fgetcsv( $file, 0, ',', '"', '\\' );
		if ( false === $row ) {
			break;
		}
		$rows[] = count( $row ) === count( $head ) ? array_combine( $head, $row ) : array(
			'id'    => $row[0],
			'title' => $row[4] ?? '',
		);
	}
	fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	return $rows;
}

/**
 * Decode a field. The plugin sometimes encodes it twice.
 *
 * @param mixed $json Field.
 * @return array<string, mixed>
 */
function shreiber_old_json( $json ): array {
	$data = is_string( $json ) ? json_decode( $json, true ) : null;
	$data = is_string( $data ) ? json_decode( $data, true ) : $data;
	return is_array( $data ) ? $data : array();
}

/**
 * Add old rules as deals. A rule keeps its number in the ID, so it is added only once.
 *
 * @param array<int, array<string, mixed>> $rows Rules.
 * @return array{added: int, notes: string[]}
 */
function shreiber_import_deals( array $rows ): array {
	$deals  = shreiber_deals();
	$known  = array_column( $deals, 'id' );
	$report = array(
		'added' => 0,
		'notes' => $rows ? array() : array( __( 'לא נמצאו כללים לייבוא.', 'shreiber-theme' ) ),
	);
	usort( $rows, static fn( $a, $b ) => (int) ( $a['priority'] ?? 0 ) <=> (int) ( $b['priority'] ?? 0 ) );
	foreach ( $rows as $row ) {
		$id = 'wdr' . absint( $row['id'] ?? 0 );
		if ( in_array( $id, $known, true ) || ! empty( $row['deleted'] ) || empty( $row['id'] ) ) {
			continue;
		}
		list( $deal, $notes ) = shreiber_convert_rule( $row );
		$name                 = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		if ( ! $deal ) {
			/* translators: %s: rule name. */
			$report['notes'][] = sprintf( __( '"%s" לא יובא: הסוג שלו לא נתמך. צריך ליצור אותו ידנית.', 'shreiber-theme' ), $name );
			continue;
		}
		$deals[] = array( 'id' => $id ) + $deal;
		++$report['added'];
		foreach ( $notes as $note ) {
			$report['notes'][] = "\"{$name}\": {$note}";
		}
	}
	update_option( SHREIBER_DEALS, shreiber_clean_deals( $deals ) );
	return $report;
}

/**
 * Convert one old rule.
 *
 * @param array<string, mixed> $row Rule.
 * @return array{0: array<string, mixed>|null, 1: string[]} Deal, and what its owner should check.
 */
function shreiber_convert_rule( array $row ): array {
	$notes = array();
	$badge = shreiber_old_json( $row['advanced_discount_message'] ?? '' );
	$deal  = array(
		'enabled'        => ! empty( $row['enabled'] ),
		'title'          => (string) ( $row['title'] ?? '' ),
		'target'         => 'chosen',
		'categories'     => array(),
		'products'       => array(),
		'not_categories' => array(),
		'not_products'   => array(),
		'show_note'      => empty( $badge['display'] ) ? '' : '1',
		'note'           => empty( $badge['display'] ) ? '' : (string) ( $badge['badge_text'] ?? '' ),
		'color'          => (string) ( $badge['badge_color_picker'] ?? '' ),
	);
	foreach ( array( 'from', 'to' ) as $edge ) {
		// Kept by the plugin as the site's local time.
		$time          = absint( $row[ "date_{$edge}" ] ?? 0 );
		$deal[ $edge ] = $time ? gmdate( 'Y-m-d\TH:i', $time ) : '';
	}
	foreach ( shreiber_old_json( $row['filters'] ?? '' ) as $filter ) {
		$not    = 'not_in_list' === ( $filter['method'] ?? '' ) ? 'not_' : '';
		$values = array_map( 'absint', (array) ( $filter['value'] ?? array() ) );
		switch ( $filter['type'] ?? '' ) {
			case 'all_products':
				$deal['target'] = 'all';
				break;
			case 'product_category':
				$deal[ $not . 'categories' ] = array_merge( $deal[ $not . 'categories' ], $values );
				break;
			case 'products':
				$deal[ $not . 'products' ] = array_merge( $deal[ $not . 'products' ], $values );
				break;
			default:
				$deal['enabled'] = false;
				$notes[]         = __( 'יש בו סינון שלא נתמך, ולכן יובא כבוי. צריך לבחור מוצרים.', 'shreiber-theme' );
		}
	}
	if ( shreiber_old_json( $row['conditions'] ?? '' ) ) {
		$deal['enabled'] = false;
		$notes[]         = __( 'יש בו תנאים נוספים, ולכן יובא כבוי. צריך להגדיר אותם מחדש.', 'shreiber-theme' );
	}

	$parts = array(
		'wdr_set_discount'         => 'set_adjustments',
		'wdr_bulk_discount'        => 'bulk_adjustments',
		'wdr_buy_x_get_x_discount' => 'buy_x_get_x_adjustments',
		'wdr_buy_x_get_y_discount' => 'buy_x_get_y_adjustments',
		'wdr_simple_discount'      => 'product_adjustments',
	);
	$kind  = (string) ( $row['discount_type'] ?? '' );
	$rule  = shreiber_old_json( $row[ $parts[ $kind ] ?? '' ] ?? '' );
	$label = (string) ( $rule['cart_label'] ?? '' );
	if ( '' !== $label ) {
		$deal['title'] = $label;
	}
	$extra = shreiber_convert_discount( $kind, $rule, $deal['title'] );
	if ( ! $extra ) {
		return array( null, $notes );
	}
	if ( isset( $extra['packs'] ) ) {
		$real  = array( $extra['packs'][0]['qty'], $extra['packs'][0]['price'] );
		$named = shreiber_offer_in_name( (string) $row['title'] );
		if ( $named && $named !== $real ) {
			/* translators: 1: offer in the name, 2: real offer. */
			$notes[] = sprintf( __( 'השם אומר %1$s, אבל ההגדרה היא %2$s. יובא לפי ההגדרה.', 'shreiber-theme' ), "{$named[0]} ב-{$named[1]}", "{$real[0]} ב-{$real[1]}" );
		}
		$shown = shreiber_offer_in_name( $deal['note'] );
		if ( $shown && $shown !== $real ) {
			$notes[]      = __( 'הטקסט שהוצג בעמוד המוצר תיאר מבצע אחר, ולכן הוחלף במשפט אוטומטי.', 'shreiber-theme' );
			$deal['note'] = '';
		}
		if ( 1 === $extra['limit'] ) {
			$notes[] = __( 'חל פעם אחת בלבד בהזמנה. אם הוא צריך לחזור, משנים את "כמה פעמים" ל-0.', 'shreiber-theme' );
		}
	}
	if ( 'other' === ( $extra['source'] ?? '' ) ) {
		$deal['enabled'] = false;
		$notes[]         = __( 'המתנה נבחרת ממגוון, ולכן יובא כבוי. כדאי לבדוק את הכמויות ואת המגוון ולהפעיל.', 'shreiber-theme' );
	}
	if ( 'wdr_bulk_discount' === $kind && isset( $extra['packs'] ) ) {
		$notes[] = __( 'היה מוגדר רק לכמויות מסוימות. עכשיו הוא חוזר על עצמו בכל כמות.', 'shreiber-theme' );
	}
	return array( $extra + $deal, $notes );
}

/**
 * The offer written in a name, as "3 ב50": quantity and price.
 *
 * @param string $name Name.
 * @return array{0: int, 1: float}|null
 */
function shreiber_offer_in_name( string $name ): ?array {
	return preg_match( '/(?<![\d×x])(\d{1,2})(?:\s+[^\d×]{2,30}?)?\s*ב\s*-?\s*(\d+)/u', $name, $match ) ? array( (int) $match[1], (float) $match[2] ) : null;
}

/**
 * Convert the discount itself.
 *
 * @param string               $kind Type in the old plugin.
 * @param array<string, mixed> $rule Its settings.
 * @param string               $name Name of the rule.
 * @return array<string, mixed>|null
 */
function shreiber_convert_discount( string $kind, array $rule, string $name ): ?array {
	$ranges = array_values( (array) ( $rule['ranges'] ?? array() ) );
	$scope  = 'variation' === ( $rule['operator'] ?? '' ) ? 'product' : 'mix';
	$kinds  = array(
		'percentage'  => 'percent',
		'flat'        => 'amount',
		'fixed_price' => 'price',
	);
	switch ( $kind ) {
		case 'wdr_set_discount':
			$packs = array();
			foreach ( $ranges as $range ) {
				if ( 'fixed_set_price' !== ( $range['type'] ?? '' ) ) {
					return null;
				}
				$packs[] = array(
					'qty'   => absint( $range['from'] ),
					'price' => (float) $range['value'],
				);
			}
			return $packs ? array(
				'type'  => 'bundle',
				'packs' => $packs,
				'scope' => $scope,
				'limit' => empty( $ranges[0]['recursive'] ) ? 1 : 0,
			) : null;
		case 'wdr_bulk_discount':
			$offer = shreiber_offer_in_name( $name );
			// Exact quantities, such as "4" and "8", were a way to write a pack.
			if ( $offer && $ranges && $ranges[0]['from'] === $ranges[0]['to'] && absint( $ranges[0]['from'] ) === $offer[0] ) {
				return array(
					'type'  => 'bundle',
					'packs' => array(
						array(
							'qty'   => $offer[0],
							'price' => $offer[1],
						),
					),
					'scope' => $scope,
					'limit' => 0,
				);
			}
			$steps = array();
			foreach ( $ranges as $range ) {
				if ( ! isset( $kinds[ $range['type'] ?? '' ] ) ) {
					return null;
				}
				$steps[] = array(
					'qty'   => absint( $range['from'] ),
					'kind'  => $kinds[ $range['type'] ],
					'value' => (float) $range['value'],
				);
			}
			return $steps ? array(
				'type'  => 'tiers',
				'steps' => $steps,
				'scope' => $scope,
			) : null;
		case 'wdr_buy_x_get_x_discount':
			$range = $ranges[0] ?? array();
			if ( ! $range || ! in_array( $range['free_type'] ?? '', array( 'free_product', 'percentage' ), true ) ) {
				return null;
			}
			return array(
				'type'    => 'gift',
				'buy'     => absint( $range['from'] ),
				'get'     => absint( $range['free_qty'] ),
				'percent' => 'free_product' === $range['free_type'] ? 100 : absint( $range['free_value'] ),
				'source'  => 'same',
				'scope'   => 'product',
				'limit'   => empty( $range['recursive'] ) ? 1 : 0,
			);
		case 'wdr_buy_x_get_y_discount':
			$range = $ranges[0] ?? array();
			if ( ! $range || 'free_product' !== ( $range['free_type'] ?? '' ) ) {
				return null;
			}
			return array(
				'type'              => 'gift',
				'buy'               => absint( $range['from'] ),
				'get'               => absint( $range['free_qty'] ),
				'percent'           => 100,
				'source'            => 'other',
				'reward_categories' => array_map( 'absint', (array) ( $range['categories'] ?? array() ) ),
				'reward_products'   => array_map( 'absint', (array) ( $range['products'] ?? array() ) ),
				'scope'             => $scope,
				'limit'             => empty( $range['recursive'] ) ? 1 : 0,
			);
		case 'wdr_simple_discount':
			return isset( $kinds[ $rule['type'] ?? '' ] ) ? array(
				'type'  => 'simple',
				'kind'  => $kinds[ $rule['type'] ],
				'value' => (float) $rule['value'],
			) : null;
		default:
			return null;
	}
}
