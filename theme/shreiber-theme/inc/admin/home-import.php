<?php
/**
 * One-time import of the homepage that was built in Elementor (inc/data/home.json).
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replace the file names, slugs and links of the data file with IDs from this site.
 *
 * @param array<string, mixed>                $data    Values from the data file.
 * @param array<string, array<string, mixed>> $fields  Field definitions.
 * @param string[]                            $missing Collects what was not found.
 * @return array<string, mixed>
 */
function shreiber_resolve_import( array $data, array $fields, array &$missing ): array {
	foreach ( $fields as $key => $field ) {
		if ( empty( $data[ $key ] ) ) {
			continue;
		}
		$value = $data[ $key ];
		$found = $value;
		if ( 'list' === $field['type'] ) {
			foreach ( $value as $index => $row ) {
				$data[ $key ][ $index ] = shreiber_resolve_import( $row, $field['fields'], $missing );
			}
			continue;
		}
		if ( 'spots' === $field['type'] ) {
			foreach ( $value as $index => $spot ) {
				$product = get_page_by_path( basename( $spot['product'] ), OBJECT, 'product' );
				if ( ! $product ) {
					$missing[] = $spot['product'];
				}
				$data[ $key ][ $index ]['product'] = $product ? $product->ID : 0;
			}
			$data[ $key ] = array_values( array_filter( $data[ $key ], static fn( $spot ) => (bool) $spot['product'] ) );
			continue;
		}
		if ( 'image' === $field['type'] ) {
			$found = attachment_url_to_postid( trailingslashit( wp_get_upload_dir()['baseurl'] ) . $value );
		} elseif ( 'category' === $field['type'] ) {
			$term  = get_term_by( 'slug', $value, 'product_cat' );
			$found = $term ? $term->term_id : 0;
		}
		if ( ! $found ) {
			$missing[] = $value;
		}
		$data[ $key ] = $found;
	}
	return $data;
}

/**
 * Import the homepage sections. Does nothing when sections already exist.
 *
 * @return string[] What was not found on this site.
 */
function shreiber_import_home(): array {
	$missing = array();
	if ( shreiber_home_sections() ) {
		return $missing;
	}
	$sections = array();
	foreach ( (array) wp_json_file_decode( SHREIBER_DIR . '/inc/data/home.json', array( 'associative' => true ) ) as $section ) {
		$fields     = shreiber_section_types()[ $section['type'] ]['fields'];
		$sections[] = array( 'enabled' => true ) + shreiber_resolve_import( $section, $fields, $missing );
	}
	update_option( SHREIBER_HOME, shreiber_clean_sections( $sections ), false );
	return array_unique( $missing );
}

/**
 * Give a homepage that was imported by an earlier version the details that were added since,
 * switch on the labels it imported switched off, and take the WhatsApp number from Joinchat. Fields that were already saved are kept.
 */
function shreiber_upgrade_home(): void {
	update_option( 'shreiber_home_version', SHREIBER_HOME_VERSION, true );
	$saved = shreiber_home_sections();
	if ( $saved ) {
		$missing = array();
		$types   = shreiber_section_types();
		foreach ( (array) wp_json_file_decode( SHREIBER_DIR . '/inc/data/home.json', array( 'associative' => true ) ) as $section ) {
			$section = shreiber_resolve_import( $section, $types[ $section['type'] ]['fields'], $missing );
			foreach ( $saved as $index => $old ) {
				// The title may differ in the unbreakable space that sets where its line breaks.
				if ( $old['type'] === $section['type'] && str_replace( "\u{a0}", ' ', $old['title'] ?? '' ) === str_replace( "\u{a0}", ' ', $section['title'] ?? '' ) ) {
					$saved[ $index ] = shreiber_add_details( array_intersect_key( $section, array( 'title' => 1 ) ) + $old, $section );
				}
			}
		}
		update_option( SHREIBER_HOME, shreiber_clean_sections( $saved ), false );
	}
	$chat = (array) get_option( 'joinchat', array() );
	if ( ! empty( $chat['telephone'] ) && '' === shreiber_option( 'whatsapp' ) ) {
		$text = str_replace( '{SITE}', get_bloginfo( 'name' ), (string) ( $chat['message_send'] ?? '' ) );
		update_option(
			SHREIBER_OPTIONS,
			array(
				'whatsapp'      => sanitize_text_field( $chat['telephone'] ),
				'whatsapp_text' => sanitize_text_field( $text ),
			) + (array) get_option( SHREIBER_OPTIONS, array() )
		);
	}
	$labels = shreiber_label_rules();
	foreach ( $labels as $index => $label ) {
		if ( str_starts_with( (string) $label['id'], 'old-' ) && ! $label['enabled'] ) {
			$labels[ $index ]['enabled'] = true;
			$labels[ $index ]['color']   = '#284835';
		}
	}
	if ( $labels ) {
		update_option( SHREIBER_LABELS, shreiber_clean_labels( $labels ) );
	}
}

/**
 * Add the fields a saved section does not have, also to the rows that are still the imported ones.
 *
 * @param array<string, mixed> $old Saved values.
 * @param array<string, mixed> $data Values of the data file.
 * @return array<string, mixed>
 */
function shreiber_add_details( array $old, array $data ): array {
	foreach ( $data['items'] ?? array() as $index => $row ) {
		$own = $old['items'][ $index ] ?? null;
		if ( is_array( $own ) && ( $own['title'] ?? '' ) === ( $row['title'] ?? '' ) ) {
			$old['items'][ $index ] = shreiber_fill( $own, $row );
		}
	}
	return shreiber_fill( $old, $data );
}

/**
 * Take from the data file what is missing or empty in the saved values.
 *
 * @param array<string, mixed> $old  Saved values.
 * @param array<string, mixed> $data Values of the data file.
 * @return array<string, mixed>
 */
function shreiber_fill( array $old, array $data ): array {
	foreach ( array( 'size', 'slides', 'accent', 'script', 'extra', 'order' ) as $key ) {
		if ( isset( $data[ $key ] ) ) {
			$old[ $key ] = $data[ $key ];
		}
	}
	foreach ( $data['spots'] ?? array() as $index => $spot ) {
		if ( isset( $old['spots'][ $index ] ) && array_intersect_key( $spot, $old['spots'][ $index ] ) == $old['spots'][ $index ] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- The order of the keys and int or float do not matter.
			$old['spots'][ $index ] = $spot;
		}
	}
	return $old + $data;
}
