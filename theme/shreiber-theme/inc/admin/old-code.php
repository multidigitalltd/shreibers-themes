<?php
/**
 * What is left of the previous site's own code: which snippets the theme already replaces and
 * can be switched off, and which it does not know.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// IDs, in Code Snippets, of the snippets this theme replaces. See docs/snippets.md.
const SHREIBER_REPLACED_SNIPPETS = array( 7, 8, 9, 14, 16, 20, 22, 23, 26, 27, 31, 32, 35, 36, 37 );

/**
 * Snippets that are still active.
 *
 * @return array{replaced: string[], unknown: string[]}
 */
function shreiber_active_snippets(): array {
	global $wpdb;
	$found = array(
		'replaced' => array(),
		'unknown'  => array(),
	);
	$table = $wpdb->prefix . 'snippets';
	// phpcs:disable WordPress.DB -- Another plugin's table, read on one admin screen.
	if ( defined( 'CODE_SNIPPETS_VERSION' ) && $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		foreach ( $wpdb->get_results( "SELECT id, name FROM {$table} WHERE active = 1 ORDER BY id" ) as $row ) {
			$known = in_array( (int) $row->id, SHREIBER_REPLACED_SNIPPETS, true );

			$found[ $known ? 'replaced' : 'unknown' ][] = '' !== $row->name ? $row->name : "#{$row->id}";
		}
	}
	// phpcs:enable
	if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
		foreach ( get_posts(
			array(
				'post_type'   => 'elementor_snippet',
				'numberposts' => 100,
			)
		) as $post ) {
			$found['unknown'][] = 'Elementor: ' . $post->post_title;
		}
	}
	return $found;
}

/**
 * Print the list in the control panel, while there is anything in it.
 */
function shreiber_old_code_card(): void {
	$found = shreiber_active_snippets();
	if ( ! $found['replaced'] && ! $found['unknown'] ) {
		return;
	}
	$titles = array(
		'replaced' => __( 'כבר מוטמעים בתבנית, ואפשר לכבות אותם:', 'shreiber-theme' ),
		'unknown'  => __( 'לא מוטמעים בתבנית, וצריך לבדוק אותם לפני שמכבים:', 'shreiber-theme' ),
	);
	echo '<div class="shr-card shr-tools"><h2>' . esc_html__( 'קודים מהאתר הקודם שעדיין פעילים', 'shreiber-theme' ) . '</h2>';
	foreach ( $titles as $key => $title ) {
		if ( $found[ $key ] ) {
			echo '<p><strong>' . esc_html( $title ) . '</strong></p><ul style="list-style:disc;padding-inline-start:20px"><li>' . implode( '</li><li>', array_map( 'esc_html', $found[ $key ] ) ) . '</li></ul>';
		}
	}
	echo '</div>';
}
add_action( 'shreiber_panel_end', 'shreiber_old_code_card' );
