<?php
/**
 * Bringing the stores, the pickup branches and the fields of JetEngine.
 *
 * Nothing of the previous plugins is changed or deleted, and nothing already filled is replaced,
 * so it can run again.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_STORES_DONE = 'shreiber_stores_imported';

/**
 * Fields that JetEngine added to a content type or a taxonomy.
 *
 * @param string $kind post or taxonomy.
 * @param string $name Content type or taxonomy.
 * @return array<string, array{title: string, type: string}> By field name.
 */
function shreiber_jet_fields( string $kind, string $name ): array {
	global $wpdb;
	$post   = 'post' === $kind;
	$groups = array();
	foreach ( (array) get_option( 'jet_engine_meta_boxes', array() ) as $box ) {
		$args = (array) ( $box['args'] ?? array() );
		$type = $args['object_type'] ?? 'post';
		if ( in_array( $type, $post ? array( 'post' ) : array( 'taxonomy', 'tax' ), true ) && in_array( $name, (array) ( $args[ $post ? 'allowed_post_type' : 'allowed_tax' ] ?? array() ), true ) ) {
			$groups[] = (array) ( $box['meta_fields'] ?? array() );
		}
	}
	$table = $wpdb->prefix . ( $post ? 'jet_post_types' : 'jet_taxonomies' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
		$saved    = $wpdb->get_var( $wpdb->prepare( 'SELECT meta_fields FROM %i WHERE slug = %s LIMIT 1', $table, $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
		$groups[] = (array) maybe_unserialize( $saved );
	}
	$fields = array();
	foreach ( array_merge( array(), ...$groups ) as $field ) {
		if ( is_array( $field ) && ! empty( $field['name'] ) && 'field' === ( $field['object_type'] ?? 'field' ) && 'html' !== ( $field['type'] ?? '' ) ) {
			$fields[ $field['name'] ] = array(
				'title' => trim( wp_strip_all_tags( (string) ( $field['title'] ?? $field['name'] ) ) ),
				'type'  => (string) ( $field['type'] ?? 'text' ),
			);
		}
	}
	return $fields;
}

/**
 * A field's value as text. Lists and tables have none.
 *
 * @param mixed $value Value.
 */
function shreiber_jet_text( $value ): string {
	$value = is_scalar( $value ) ? (string) $value : '';
	return trim( sanitize_textarea_field( html_entity_decode( (string) preg_replace( '#<br\s*/?>|</p>#i', "\n", $value ), ENT_QUOTES ) ) );
}

/**
 * The image in a field. JetEngine keeps it as an ID, an address, or both.
 *
 * @param mixed $value Value.
 */
function shreiber_jet_image( $value ): int {
	if ( is_array( $value ) ) {
		$value = $value['id'] ?? $value['url'] ?? '';
	}
	$value = is_scalar( $value ) ? (string) $value : '';
	return ctype_digit( $value ) ? (int) $value : ( str_starts_with( $value, 'http' ) ? attachment_url_to_postid( $value ) : 0 );
}

/**
 * The words of a text that tell one place from another.
 *
 * @param string $text Text.
 * @return string[]
 */
function shreiber_place_words( string $text ): array {
	$text = preg_replace( '/\d{1,2}:\d\d|\(.*?\)|0\d{1,2}-?\d{7}/u', ' ', $text );
	preg_match_all( '/[\p{L}\d"]{2,}/u', mb_strtolower( $text ), $words );
	return array_values( array_unique( array_diff( $words[0], array( 'שעות', 'פעילות', 'יום', 'ימי', 'טל', 'סקול', 'שרייבר', 'school', 'shreiber', 'פינת', 'בימים', 'בין', 'השעות', 'חובה', 'לפני', 'הגעה', 'תאום' ) ) ) );
}

/**
 * Take the text of a pickup branch apart. The previous plugin had everything in the title, such as
 * "City – Street 5 Opening hours: 10:00 – 20:00 Phone: 03-1234567 (note)".
 *
 * @param string $title Title.
 * @return array{city: string, address: string, hours: string, phone: string}
 */
function shreiber_split_branch( string $title ): array {
	$text = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/\([^)]*\)/u', ' ', $title ) ) );
	$city = '';
	if ( preg_match( '/^(.{2,30}?)\s[–-]\s(.+)$/u', $text, $match ) ) {
		$city = trim( $match[1] );
		$text = $match[2];
	}
	$phone = '';
	if ( preg_match( '/(?:טל[^\d]{0,8})?(0\d{1,2})-?(\d{7})/u', $text, $match ) ) {
		$phone = "{$match[1]}-{$match[2]}";
		$text  = str_replace( $match[0], '', $text );
	}
	$hours = '';
	if ( preg_match( '/(?:שעות פעילות|בימים|א[\'’]?\s?-\s?ה).*$/u', $text, $match ) ) {
		$hours = trim( preg_replace( '/^שעות פעילות:?\s*/u', '', $match[0] ), ' .–-' );
		$text  = str_replace( $match[0], '', $text );
	}
	return array(
		'city'    => $city,
		'address' => trim( $text, ' .–-' ),
		'hours'   => $hours,
		'phone'   => $phone,
	);
}

/**
 * Store cards written in pages, by page.
 *
 * @return array<int, array<int, array{title: string, address: string, phone: string, hours: string, note: string, map: string}>>
 */
function shreiber_written_cards(): array {
	global $wpdb;
	$cards = array();
	$pages = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','private') AND post_content LIKE '%\"className\":\"stores\"%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
	foreach ( $pages as $page ) {
		foreach ( shreiber_find_blocks( parse_blocks( $page->post_content ), 'store' ) as $block ) {
			$card  = array_fill_keys( array( 'title', 'address', 'phone', 'hours', 'note', 'map' ), '' );
			$lines = array();
			foreach ( $block['innerBlocks'] as $inner ) {
				if ( preg_match( '#maps\?q=([^&"]+)#', $inner['innerHTML'], $match ) ) {
					$card['map'] = rawurldecode( $match[1] );
					continue;
				}
				$text = shreiber_jet_text( $inner['innerHTML'] );
				if ( 'core/heading' === $inner['blockName'] ) {
					$card['title'] = $text;
				} elseif ( '' !== $text ) {
					$lines[] = $text;
				}
			}
			foreach ( $lines as $line ) {
				if ( preg_match( '/^[\d\s*+-]{4,}$/', $line ) ) {
					$card['phone'] = $line;
				} elseif ( preg_match( '/\d{1,2}:\d\d/', $line ) ) {
					$card['hours'] = trim( $card['hours'] . "\n" . $line );
				} elseif ( '' === $card['address'] && preg_match( '/\d/', $line ) ) {
					$card['address'] = $line;
				} else {
					$card['note'] = trim( $card['note'] . "\n" . $line );
				}
			}
			$cards[ (int) $page->ID ][] = $card;
		}
	}
	return $cards;
}

/**
 * Blocks with a class, at any depth.
 *
 * @param array  $blocks     Parsed blocks.
 * @param string $class_name Class.
 * @return array
 */
function shreiber_find_blocks( array $blocks, string $class_name ): array {
	$found = array();
	foreach ( $blocks as $block ) {
		if ( ( $block['attrs']['className'] ?? '' ) === $class_name ) {
			$found[] = $block;
		} else {
			$found = array_merge( $found, shreiber_find_blocks( $block['innerBlocks'], $class_name ) );
		}
	}
	return $found;
}

/**
 * Replace the written cards of a page with the list of branches, which is edited in one place.
 *
 * @param int $id Page.
 */
function shreiber_replace_cards( int $id ): void {
	$replace = static function ( array $blocks ) use ( &$replace ): array {
		foreach ( $blocks as $index => $block ) {
			if ( ( $block['attrs']['className'] ?? '' ) === 'stores' ) {
				$blocks[ $index ] = parse_blocks( trim( shreiber_block( 'shortcode', '[shreiber_stores]' ) ) )[0];
			} else {
				$blocks[ $index ]['innerBlocks'] = $replace( $block['innerBlocks'] );
			}
		}
		return $blocks;
	};
	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( serialize_blocks( $replace( parse_blocks( get_post_field( 'post_content', $id ) ) ) ) ),
		)
	);
}

/**
 * Give a store its city, adding the city when it is new.
 *
 * @param int    $id   Store.
 * @param string $city City.
 */
function shreiber_set_city( int $id, string $city ): void {
	if ( '' === $city || get_the_terms( $id, SHREIBER_AREA ) ) {
		return;
	}
	$term = get_term_by( 'name', $city, SHREIBER_AREA );
	$term = $term ? $term->term_id : ( ( (array) wp_insert_term( $city, SHREIBER_AREA ) )['term_id'] ?? 0 );
	if ( $term ) {
		wp_set_object_terms( $id, array( (int) $term ), SHREIBER_AREA );
	}
}

/**
 * Fill the stores from their JetEngine fields.
 *
 * @return string[] Lines for the report.
 */
function shreiber_import_jet_stores(): array {
	$fields = shreiber_jet_fields( 'post', SHREIBER_STORE );
	$kinds  = array(
		'phone'   => '/phone|tel|טלפון|נייד/iu',
		'hours'   => '/hour|open|שעות|פתיחה/iu',
		'map'     => '/map|waze|locat|מפה|ניווט|מיקום/iu',
		'email'   => '/mail|מייל/iu',
		'address' => '/address|street|adress|כתובת|רחוב/iu',
		'city'    => '/city|עיר/iu',
	);
	$ids    = get_posts(
		array(
			'post_type'   => SHREIBER_STORE,
			'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'fields'      => 'ids',
			'numberposts' => -1,
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One import.
				array(
					'key'     => SHREIBER_STORE_META,
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		$store = array_fill_keys( array_keys( $kinds ), '' );
		$notes = array();
		foreach ( get_post_meta( $id ) as $name => $values ) {
			$value = maybe_unserialize( $values[0] );
			$text  = shreiber_jet_text( $value );
			// Without JetEngine's own list, every visible field is taken.
			if ( '' === $text || ( $fields ? ! isset( $fields[ $name ] ) : str_starts_with( $name, '_' ) ) || shreiber_is_image_field( $fields[ $name ]['type'] ?? '' ) ) {
				continue;
			}
			$title = $fields[ $name ]['title'] ?? $name;
			$kind  = '';
			foreach ( $kinds as $key => $pattern ) {
				if ( '' === $store[ $key ] && preg_match( $pattern, "{$name} {$title}" ) ) {
					$kind = $key;
					break;
				}
			}
			if ( $kind ) {
				$store[ $kind ] = $text;
			} elseif ( ! in_array( $text, array( 'true', 'false', '0', '1' ), true ) ) {
				$notes[] = $title === $name ? $text : "{$title}: {$text}";
			}
		}
		$store['note'] = implode( "\n", $notes );
		shreiber_set_city( $id, $store['city'] );
		update_post_meta( $id, SHREIBER_STORE_META, wp_slash( shreiber_clean_fields( $store, shreiber_store_fields() ) ) );
	}
	$total = (int) ( wp_count_posts( SHREIBER_STORE )->publish ?? 0 );
	/* translators: 1: number of stores, 2: number filled now. */
	$lines = array( sprintf( __( 'חנויות: %1$d באתר, ל-%2$d נוספו עכשיו פרטים מ-JetEngine.', 'shreiber-theme' ), $total, count( $ids ) ) );
	if ( $ids && $fields ) {
		/* translators: %s: names of fields. */
		$lines[] = sprintf( __( 'שדות החנויות ב-JetEngine: %s.', 'shreiber-theme' ), implode( ', ', array_column( $fields, 'title' ) ) );
	}
	return $lines;
}

/**
 * Whether a JetEngine field holds images.
 *
 * @param string $type Field type.
 */
function shreiber_is_image_field( string $type ): bool {
	return in_array( $type, array( 'media', 'gallery' ), true );
}

/**
 * The best match for a branch: the entry that shares most words with it, two at least.
 *
 * @param string[]                    $words   Words of the branch.
 * @param array<int|string, string[]> $entries Words of the entries.
 * @return array{0: int|string|null, 1: int} Entry and number of words.
 */
function shreiber_best_match( array $words, array $entries ): array {
	$best = array( null, 1 );
	foreach ( $entries as $key => $entry ) {
		$same = count( array_intersect( $words, $entry ) );
		if ( $same > $best[1] ) {
			$best = array( $key, $same );
		}
	}
	return $best;
}

/**
 * Copy the pickup branches of "WC Pickup Store" into the stores, with the details that were
 * written on the page of the branches.
 *
 * @return string[] Lines for the report.
 */
function shreiber_import_branches(): array {
	$order   = static fn( $key, $fallback ) => ( (array) get_option( 'woocommerce_wc_pickup_store_settings', array() ) )[ $key ] ?? $fallback;
	$sources = get_posts(
		array(
			'post_type'   => 'store',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => in_array( $order( 'stores_order_by', '' ), array( 'title', 'date', 'ID', 'rand' ), true ) ? $order( 'stores_order_by', 'title' ) : 'title',
			'order'       => 'ASC' === strtoupper( $order( 'stores_order', 'DESC' ) ) ? 'ASC' : 'DESC',
		)
	);
	$known   = array();
	foreach ( get_posts(
		array(
			'post_type'   => SHREIBER_STORE,
			'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => SHREIBER_STORE_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One import.
		)
	) as $id ) {
		$known[ (int) get_post_meta( $id, SHREIBER_STORE_SOURCE, true ) ] = $id;
	}
	$written = shreiber_written_cards();
	$cards   = array();
	// A branch written in two pages is one branch.
	foreach ( array_merge( array(), ...array_values( $written ) ) as $card ) {
		$phone = preg_replace( '/\D/', '', $card['phone'] );
		$cards[ '' === $phone ? $card['title'] . $card['address'] : "t{$phone}" ] ??= $card;
	}
	$words = array_map( static fn( $card ) => shreiber_place_words( implode( ' ', array( $card['title'], $card['address'], $card['map'] ) ) ), $cards );
	$new   = array();
	foreach ( $sources as $index => $source ) {
		if ( ! isset( $known[ $source->ID ] ) ) {
			$new[ $index ] = $source;
		}
	}
	// Strongest matches first, and each card once: two branches can be in one city.
	$pairs = array();
	$left  = $words;
	$wait  = array_map( static fn( $source ) => shreiber_place_words( html_entity_decode( $source->post_title, ENT_QUOTES ) ), $new );
	while ( $wait ) {
		$matches = array_map( static fn( $entry ) => shreiber_best_match( $entry, $left ), $wait );
		uasort( $matches, static fn( $a, $b ) => $b[1] <=> $a[1] );
		$index = array_key_first( $matches );
		$card  = $matches[ $index ][0];
		if ( null === $card ) {
			break;
		}
		$pairs[ $index ] = $card;
		unset( $left[ $card ], $wait[ $index ] );
	}
	foreach ( $new as $index => $source ) {
		shreiber_add_branch( $source, isset( $pairs[ $index ] ) ? $cards[ $pairs[ $index ] ] : array(), ( $index + 1 ) * 10 );
	}
	/* translators: 1: number of branches, 2: number added now. */
	$lines = $sources ? array( sprintf( __( 'סניפי איסוף: %1$d בתוסף הקודם, %2$d נוספו עכשיו לחנויות.', 'shreiber-theme' ), count( $sources ), count( $new ) ) ) : array();
	if ( $new && $written ) {
		if ( $left ) {
			/* translators: %s: names of branches. */
			$lines[] = sprintf( __( 'סניפים שכתובים בעמוד ולא נמצאו ברשימת האיסוף: %s. העמוד נשאר כמו שהוא.', 'shreiber-theme' ), implode( ', ', array_column( array_intersect_key( $cards, $left ), 'title' ) ) );
		} else {
			array_map( 'shreiber_replace_cards', array_keys( $written ) );
			$lines[] = __( 'עמוד הסניפים מציג עכשיו את הסניפים מהמסך "חנויות ואיסוף".', 'shreiber-theme' );
		}
	}
	return $lines;
}

/**
 * Add one pickup branch.
 *
 * @param WP_Post $source Branch in the previous plugin.
 * @param array   $card   The same branch as written on the page of the branches, or empty.
 * @param int     $place  Place in the list.
 */
function shreiber_add_branch( WP_Post $source, array $card, int $place ): void {
	$title = trim( html_entity_decode( $source->post_title, ENT_QUOTES ) );
	$parts = shreiber_split_branch( $title );
	$meta  = static fn( $key ) => shreiber_jet_text( get_post_meta( $source->ID, $key, true ) );
	$pick  = static fn( ...$values ) => (string) current( array_filter( $values, static fn( $value ) => '' !== (string) $value ) );
	$city  = $pick( $meta( 'city' ), $parts['city'] );
	$name  = $pick( $card['title'] ?? '', implode( ' – ', array_filter( array( $city, $parts['address'] ) ) ), $title );
	$store = array(
		'address'      => $pick( $meta( 'address' ), $card['address'] ?? '', $parts['address'] ),
		'phone'        => $pick( $meta( 'phone' ), $card['phone'] ?? '', $parts['phone'] ),
		'hours'        => $pick( $card['hours'] ?? '', $parts['hours'] ),
		'map'          => $pick( $meta( 'waze' ), $card['map'] ?? '' ),
		'note'         => $pick( $card['note'] ?? '', $meta( 'description' ) ),
		'pickup_label' => $title,
		'cost'         => $meta( 'store_shipping_cost' ),
		'email'        => $meta( 'enable_order_email' ) ? $meta( 'store_order_email' ) : '',
	);
	$id    = wp_insert_post(
		array(
			'post_type'   => SHREIBER_STORE,
			'post_status' => 'publish',
			'post_title'  => wp_slash( $name ),
			'menu_order'  => $place,
			'meta_input'  => array(
				SHREIBER_STORE_META   => wp_slash( shreiber_clean_fields( $store, shreiber_store_fields() ) ),
				SHREIBER_STORE_SOURCE => $source->ID,
			),
		)
	);
	$shut  = (string) get_post_meta( $source->ID, '_exclude_store', true );
	if ( $id ) {
		shreiber_set_city( $id, $city );
		shreiber_mark_store( $id, SHREIBER_STORE_PICKUP, '0' === $shut );
		shreiber_mark_store( $id, SHREIBER_STORE_BRANCH, (bool) $card );
	}
}

/**
 * Fill categories that are not in the theme's own list from their JetEngine fields.
 *
 * @return string[] Lines for the report.
 */
function shreiber_import_jet_categories(): array {
	$fields = shreiber_jet_fields( 'taxonomy', 'product_cat' );
	$listed = (array) wp_json_file_decode( SHREIBER_DIR . '/inc/data/categories.json', array( 'associative' => true ) );
	$done   = 0;
	$terms  = $fields ? get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) : array();
	foreach ( $terms as $term ) {
		// The list was made from what the previous site showed, so it is right about its categories.
		if ( isset( $listed[ $term->slug ] ) || isset( $listed[ rawurldecode( $term->slug ) ] ) ) {
			continue;
		}
		$found = array();
		foreach ( $fields as $name => $field ) {
			$value = maybe_unserialize( get_term_meta( $term->term_id, $name, true ) );
			if ( shreiber_is_image_field( $field['type'] ) ) {
				$found += array_filter( array( 'shreiber_banner' => shreiber_jet_image( $value ) ) );
			} elseif ( 'repeater' === $field['type'] ) {
				$found += array_filter( array( SHREIBER_TERM_FAQ => shreiber_jet_questions( $value ) ) );
			} elseif ( in_array( $field['type'], array( 'wysiwyg', 'textarea' ), true ) && is_string( $value ) && '' !== trim( $value ) ) {
				$found += array( SHREIBER_TERM_TEXT => wp_kses_post( wpautop( $value ) ) );
			}
		}
		$found = array_filter( $found, static fn( $key ) => ! get_term_meta( $term->term_id, $key, true ), ARRAY_FILTER_USE_KEY );
		foreach ( $found as $key => $value ) {
			update_term_meta( $term->term_id, $key, wp_slash( $value ) );
		}
		$done += $found ? 1 : 0;
	}
	/* translators: %d: number of categories. */
	return $done ? array( sprintf( __( 'קטגוריות: ל-%d נוספו טקסט או תמונה מ-JetEngine.', 'shreiber-theme' ), $done ) ) : array();
}

/**
 * Questions and answers in a JetEngine table: the first two texts of every row.
 *
 * @param mixed $value Value.
 * @return array<int, array{title: string, text: string}>
 */
function shreiber_jet_questions( $value ): array {
	$rows = array();
	foreach ( is_array( $value ) ? $value : array() as $row ) {
		$texts = array_values( array_filter( (array) $row, static fn( $text ) => is_string( $text ) && '' !== trim( $text ) && ! ctype_digit( $text ) ) );
		if ( count( $texts ) >= 2 ) {
			$rows[] = array(
				'title' => sanitize_text_field( $texts[0] ),
				'text'  => wp_kses_post( $texts[1] ),
			);
		}
	}
	return $rows;
}

/**
 * Copy the reading time that was written for posts.
 *
 * @return string[] Lines for the report.
 */
function shreiber_import_reading(): array {
	$done = 0;
	foreach ( shreiber_jet_fields( 'post', 'post' ) as $name => $field ) {
		if ( ! preg_match( '/read|time|קריאה|זמן/iu', "{$name} {$field['title']}" ) ) {
			continue;
		}
		$ids = get_posts(
			array(
				'post_type'   => 'post',
				'post_status' => 'any',
				'fields'      => 'ids',
				'numberposts' => -1,
				'meta_key'    => $name, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One import.
			)
		);
		foreach ( $ids as $id ) {
			$time = shreiber_jet_text( get_post_meta( $id, $name, true ) );
			if ( '' !== $time && ! get_post_meta( $id, SHREIBER_READING, true ) ) {
				update_post_meta( $id, SHREIBER_READING, wp_slash( sanitize_text_field( $time ) ) );
				++$done;
			}
		}
	}
	/* translators: %d: number of posts. */
	return $done ? array( sprintf( __( 'זמן קריאה: הועתק ל-%d כתבות.', 'shreiber-theme' ), $done ) ) : array();
}

/**
 * What else JetEngine holds and the theme does not show, so it can be checked before deleting it.
 *
 * @return string[] Lines for the report.
 */
function shreiber_jet_leftovers(): array {
	global $wpdb;
	$lines = array();
	// The codes in "sticker" styled the cards, and the label's text has its own field.
	$known = array( 'sticker', shreiber_label_field() );
	foreach ( shreiber_jet_fields( 'post', 'product' ) as $name => $field ) {
		$count = in_array( $name, $known, true ) ? 0 : (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value NOT IN ('', 'a:0:{}', 'false')", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
		if ( $count ) {
			/* translators: 1: field, 2: field's name in the database, 3: number of products. */
			$lines[] = sprintf( __( 'לבדיקה: השדה "%1$s" (%2$s) מלא ב-%3$d מוצרים, והתבנית לא מציגה אותו. הנתונים נשארים במסד.', 'shreiber-theme' ), $field['title'], $name, $count );
		}
	}
	foreach ( array(
		'jet_post_types' => SHREIBER_STORE,
		'jet_taxonomies' => SHREIBER_AREA,
	) as $table => $ours ) {
		$table = $wpdb->prefix . $table;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
			continue;
		}
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT slug FROM %i WHERE status = 'publish' AND slug <> %s", $table, $ours ) ) as $slug ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One import.
			/* translators: %s: name of a content type. */
			$lines[] = sprintf( __( 'לבדיקה: ב-JetEngine מוגדר גם "%s", והתבנית לא מחליפה אותו.', 'shreiber-theme' ), $slug );
		}
	}
	return $lines;
}

/**
 * Run all of it.
 *
 * @return string[] Lines for the report.
 */
function shreiber_import_stores(): array {
	$lines = array_merge( shreiber_import_jet_stores(), shreiber_import_branches(), shreiber_import_reading() );
	if ( class_exists( 'WooCommerce' ) ) {
		$lines = array_merge( $lines, shreiber_import_jet_categories(), shreiber_jet_leftovers() );
	}
	update_option( SHREIBER_STORES_DONE, '1', false );
	return $lines;
}
