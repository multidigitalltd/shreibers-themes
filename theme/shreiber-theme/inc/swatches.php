<?php
/**
 * Size and color buttons instead of the variation drop-downs.
 *
 * The drop-down stays in the form and WooCommerce's own script keeps working with it; the
 * buttons only set its value. Without JavaScript the drop-down itself is shown.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_COLOR_META = 'shreiber_color';

/**
 * Color of an attribute value: the one set for it, or the color its name is known by.
 *
 * @param WP_Term $term Attribute value.
 */
function shreiber_term_color( WP_Term $term ): string {
	$saved = sanitize_hex_color( (string) get_term_meta( $term->term_id, SHREIBER_COLOR_META, true ) );
	if ( $saved ) {
		return $saved;
	}
	$known = array(
		'שחור'      => '#111111',
		'לבן'       => '#ffffff',
		'קרם'       => '#f5f0e1',
		'כחול'      => '#2563eb',
		'ורוד'      => '#ec4899',
		'צהוב'      => '#facc15',
		'בז'        => '#e8d9b5',
		"בז'"       => '#e8d9b5',
		'אפור'      => '#9ca3af',
		'חום'       => '#92400e',
		'אדום'      => '#e02424',
		'תכלת'      => '#7dd3fc',
		'סגול'      => '#7c3aed',
		'בורדו'     => '#7b1e3a',
		'כתום'      => '#f97316',
		'ירוק'      => '#16a34a',
		'אפור בהיר' => '#d1d5db',
	);
	return $known[ html_entity_decode( $term->name, ENT_QUOTES ) ] ?? '';
}

/**
 * Whether an attribute holds colors.
 *
 * @param string $attribute Attribute name or taxonomy.
 */
function shreiber_is_color( string $attribute ): bool {
	return 'צבע' === wc_attribute_label( $attribute );
}

/**
 * Add the buttons after a variation drop-down.
 *
 * @param string $html Drop-down markup.
 * @param array  $args Drop-down arguments.
 */
function shreiber_variation_buttons( $html, $args ) {
	$product   = $args['product'] ?? null;
	$attribute = $args['attribute'] ?? '';
	// Another swatches plugin has already drawn its own buttons.
	if ( ! $product || empty( $args['options'] ) || str_contains( $html, 'wcse-swatches' ) || str_contains( $html, 'variable-items-wrapper' ) ) {
		return $html;
	}
	$options = array();
	if ( taxonomy_exists( $attribute ) ) {
		foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
			if ( in_array( $term->slug, $args['options'], true ) ) {
				$options[] = array( $term->slug, $term->name, shreiber_is_color( $attribute ) ? shreiber_term_color( $term ) : '' );
			}
		}
	} else {
		foreach ( $args['options'] as $option ) {
			$options[] = array( $option, $option, '' );
		}
	}

	$name    = 'choice_' . sanitize_title( $attribute );
	$buttons = '';
	foreach ( $options as $index => list( $value, $label, $color ) ) {
		$id       = $name . '_' . $index;
		$text     = '' === $color ? esc_html( $label ) : '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		$buttons .= sprintf(
			'<input type="radio" id="%1$s" name="%2$s" value="%3$s" form="no-form"%4$s><label for="%1$s" class="choice%5$s"%6$s>%7$s</label>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			checked( $value, $args['selected'] ?? '', false ),
			'' === $color ? '' : ' choice--color',
			'' === $color ? '' : ' style="--swatch:' . esc_attr( $color ) . '" title="' . esc_attr( $label ) . '"',
			$text
		);
	}
	return $html . '<div class="choices" role="radiogroup" aria-label="' . esc_attr( wc_attribute_label( $attribute, $product ) ) . '" data-choices>' . $buttons . '</div>';
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'shreiber_variation_buttons', 50, 2 );

/**
 * Print the colors a product comes in, on its card.
 *
 * @param WC_Product $product Product.
 */
function shreiber_card_colors( WC_Product $product ): void {
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() || ! $attribute->get_variation() || ! shreiber_is_color( $attribute->get_name() ) ) {
			continue;
		}
		$terms = $attribute->get_terms();
		if ( ! is_array( $terms ) || count( $terms ) < 2 ) {
			return;
		}
		$colors = array_slice( array_filter( array_map( 'shreiber_term_color', $terms ) ), 0, 5 );
		$more   = count( $terms ) - count( $colors );
		echo '<p class="card__colors"><span class="screen-reader-text">' . esc_html( __( 'צבעים:', 'shreiber-theme' ) . ' ' . implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</span>';
		foreach ( $colors as $color ) {
			echo '<i style="--swatch:' . esc_attr( $color ) . '"></i>';
		}
		if ( $more ) {
			/* translators: %d: number of colors. */
			echo '<span aria-hidden="true">' . esc_html( $colors ? '+' . $more : sprintf( __( '%d צבעים', 'shreiber-theme' ), $more ) ) . '</span>';
		}
		echo '</p>';
		return;
	}
}
