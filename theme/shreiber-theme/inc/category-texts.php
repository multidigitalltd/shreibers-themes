<?php
/**
 * Long text and questions at the bottom of category pages.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_TERM_TEXT = 'shreiber_text';
const SHREIBER_TERM_FAQ  = 'shreiber_faq';

/**
 * Copy the texts and header images of the previous site (inc/data/categories.json) to categories
 * that have none.
 *
 * @return array{done: int, missing: string[]}
 */
function shreiber_import_category_texts(): array {
	$result = array(
		'done'    => 0,
		'missing' => array(),
	);
	foreach ( (array) wp_json_file_decode( SHREIBER_DIR . '/inc/data/categories.json', array( 'associative' => true ) ) as $slug => $data ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$result['missing'][] = $slug;
			continue;
		}
		$changed = false;
		foreach ( array(
			SHREIBER_TERM_TEXT => wp_kses_post( $data['text'] ),
			SHREIBER_TERM_FAQ  => array_map( static fn( $row ) => shreiber_clean_fields( $row, shreiber_faq_fields() ), $data['faq'] ),
			'shreiber_banner'  => attachment_url_to_postid( trailingslashit( wp_get_upload_dir()['baseurl'] ) . ( $data['image'] ?? '' ) ),
		) as $key => $value ) {
			if ( $value && ! get_term_meta( $term->term_id, $key, true ) ) {
				update_term_meta( $term->term_id, $key, $value );
				$changed = true;
			}
		}
		$result['done'] += $changed ? 1 : 0;
	}
	return $result;
}
