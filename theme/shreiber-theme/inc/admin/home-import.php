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
