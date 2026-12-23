<?php
/**
 * Extra fields on the category screens (text, questions, banner) and on color values.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print one question row.
 *
 * @param array{title?: string, text?: string} $row Question and answer.
 */
function shreiber_faq_row( array $row ): void {
	?>
	<div class="shreiber-faq-row" style="margin-bottom:16px;padding:12px;border:1px solid #c3c4c7;border-radius:4px;background:#fff">
		<p><label><?php esc_html_e( 'שאלה', 'shreiber-theme' ); ?><br><input type="text" class="large-text" name="shreiber_faq_title[]" value="<?php echo esc_attr( $row['title'] ?? '' ); ?>"></label></p>
		<p><label><?php esc_html_e( 'תשובה', 'shreiber-theme' ); ?><br><textarea class="large-text" rows="3" name="shreiber_faq_text[]"><?php echo esc_textarea( $row['text'] ?? '' ); ?></textarea></label></p>
		<button type="button" class="button-link button-link-delete" data-faq-remove><?php esc_html_e( 'הסרת השאלה', 'shreiber-theme' ); ?></button>
	</div>
	<?php
}

/**
 * Print the category fields.
 *
 * @param WP_Term $term Category.
 */
function shreiber_category_fields( WP_Term $term ): void {
	$banner = absint( get_term_meta( $term->term_id, 'shreiber_banner', true ) );
	$rows   = array_filter( (array) get_term_meta( $term->term_id, SHREIBER_TERM_FAQ, true ), 'is_array' );
	wp_nonce_field( 'shreiber_term', 'shreiber_term_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'תמונה בראש העמוד', 'shreiber-theme' ); ?></th>
		<td class="shreiber-menu-image">
			<span data-preview><?php echo $banner ? wp_get_attachment_image( $banner, array( 200, 60 ) ) : ''; ?></span>
			<input type="hidden" name="shreiber_banner" value="<?php echo $banner ? absint( $banner ) : ''; ?>">
			<button type="button" class="button" data-pick><?php esc_html_e( 'בחירת תמונה', 'shreiber-theme' ); ?></button>
			<button type="button" class="button-link" data-clear<?php echo $banner ? '' : ' hidden'; ?>><?php esc_html_e( 'הסרה', 'shreiber-theme' ); ?></button>
			<p class="description"><?php esc_html_e( 'ריק = התמונה הכללית מלוח הבקרה.', 'shreiber-theme' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="shreiber_text"><?php esc_html_e( 'טקסט מתחת למוצרים', 'shreiber-theme' ); ?></label></th>
		<td><?php wp_editor( (string) get_term_meta( $term->term_id, SHREIBER_TERM_TEXT, true ), 'shreiber_text', array( 'textarea_rows' => 10 ) ); ?></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'שאלות ותשובות', 'shreiber-theme' ); ?></th>
		<td data-faq>
			<div data-faq-list><?php array_walk( $rows, 'shreiber_faq_row' ); ?></div>
			<template><?php shreiber_faq_row( array() ); ?></template>
			<button type="button" class="button" data-faq-add><?php esc_html_e( 'הוספת שאלה', 'shreiber-theme' ); ?></button>
		</td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'shreiber_category_fields', 20 );

/**
 * Whether the current request may save the extra fields of a term.
 *
 * @param int $term_id Term.
 */
function shreiber_can_save_term( int $term_id ): bool {
	return isset( $_POST['shreiber_term_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['shreiber_term_nonce'] ), 'shreiber_term' ) && current_user_can( 'edit_term', $term_id );
}

/**
 * Save the category fields.
 *
 * @param int $term_id Category.
 */
function shreiber_save_category( $term_id ): void {
	if ( ! shreiber_can_save_term( $term_id ) || ! isset( $_POST['shreiber_text'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by shreiber_can_save_term().
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked by shreiber_can_save_term().
	$titles = isset( $_POST['shreiber_faq_title'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['shreiber_faq_title'] ) ) : array();
	$texts  = isset( $_POST['shreiber_faq_text'] ) ? array_map( 'wp_kses_post', wp_unslash( (array) $_POST['shreiber_faq_text'] ) ) : array();
	$rows   = array();
	foreach ( $titles as $index => $title ) {
		if ( '' !== $title ) {
			$rows[] = array(
				'title' => $title,
				'text'  => $texts[ $index ] ?? '',
			);
		}
	}
	$values = array(
		'shreiber_banner'  => absint( $_POST['shreiber_banner'] ?? 0 ),
		SHREIBER_TERM_TEXT => wp_kses_post( wp_unslash( $_POST['shreiber_text'] ) ),
		SHREIBER_TERM_FAQ  => $rows,
	);
	// phpcs:enable
	foreach ( $values as $key => $value ) {
		if ( $value ) {
			update_term_meta( $term_id, $key, wp_slash( $value ) );
		} else {
			delete_term_meta( $term_id, $key );
		}
	}
}
add_action( 'edited_product_cat', 'shreiber_save_category' );

/**
 * Print the color field of an attribute value.
 *
 * @param WP_Term $term Attribute value.
 */
function shreiber_color_field( WP_Term $term ): void {
	$saved = sanitize_hex_color( (string) get_term_meta( $term->term_id, SHREIBER_COLOR_META, true ) );
	wp_nonce_field( 'shreiber_term', 'shreiber_term_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><label for="shreiber_color"><?php esc_html_e( 'צבע הכפתור', 'shreiber-theme' ); ?></label></th>
		<td>
			<input type="text" id="shreiber_color" name="shreiber_color" value="<?php echo esc_attr( (string) $saved ); ?>" placeholder="<?php echo esc_attr( shreiber_term_color( $term ) ); ?>" pattern="#[0-9a-fA-F]{6}" dir="ltr" style="width:120px">
			<p class="description"><?php esc_html_e( 'קוד צבע, למשל ‎#284835. ריק = לפי השם, ואם השם לא מוכר יוצג כפתור עם טקסט.', 'shreiber-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Save the color.
 *
 * @param int $term_id Attribute value.
 */
function shreiber_save_color( $term_id ): void {
	if ( ! shreiber_can_save_term( $term_id ) || ! isset( $_POST['shreiber_color'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by shreiber_can_save_term().
		return;
	}
	$color = sanitize_hex_color( sanitize_text_field( wp_unslash( $_POST['shreiber_color'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by shreiber_can_save_term().
	if ( $color ) {
		update_term_meta( $term_id, SHREIBER_COLOR_META, $color );
	} else {
		delete_term_meta( $term_id, SHREIBER_COLOR_META );
	}
}

/**
 * Attach the color field to the color attributes.
 */
function shreiber_color_hooks(): void {
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		if ( 'צבע' === $attribute->attribute_label ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			add_action( "{$taxonomy}_edit_form_fields", 'shreiber_color_field' );
			add_action( "edited_{$taxonomy}", 'shreiber_save_color' );
		}
	}
}
add_action( 'admin_init', 'shreiber_color_hooks' );

/**
 * Load the image picker and the question rows on the category screen.
 */
function shreiber_term_assets(): void {
	$screen = get_current_screen();
	$js     = shreiber_asset( 'js', 'admin-menu' );
	if ( $js && $screen && 'term' === $screen->base && 'product_cat' === $screen->taxonomy ) {
		wp_enqueue_media();
		wp_enqueue_script( 'shreiber-admin-menu', $js['url'], array( 'media-editor' ), $js['ver'], true );
	}
}
add_action( 'admin_enqueue_scripts', 'shreiber_term_assets' );
