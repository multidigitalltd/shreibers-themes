<?php
/**
 * Labels on product images: chosen by hand, or given by a rule.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_LABELS        = 'shreiber_labels';
const SHREIBER_LABEL_PRODUCT = '_shreiber_labels';

/**
 * Where a label is placed on the product image.
 *
 * @return array<string, mixed>
 */
function shreiber_label_position_field(): array {
	return array(
		'type'    => 'select',
		'label'   => __( 'מיקום על התמונה', 'shreiber-theme' ),
		'options' => array(
			'top-right'    => __( 'למעלה מימין', 'shreiber-theme' ),
			'top-left'     => __( 'למעלה משמאל', 'shreiber-theme' ),
			'bottom-right' => __( 'למטה מימין', 'shreiber-theme' ),
			'bottom-left'  => __( 'למטה משמאל', 'shreiber-theme' ),
		),
	);
}

/**
 * Size of a label's image.
 *
 * @param string $image Key of the image field. The size matters only once it has an image.
 * @return array<string, mixed>
 */
function shreiber_label_size_field( string $image ): array {
	return array(
		'type'    => 'select',
		'label'   => __( 'גודל התמונה', 'shreiber-theme' ),
		'options' => array(
			'medium' => __( 'בינונית', 'shreiber-theme' ),
			'small'  => __( 'קטנה', 'shreiber-theme' ),
			'large'  => __( 'גדולה', 'shreiber-theme' ),
		),
		'when'    => array( $image => true ),
	);
}

/**
 * Fields of a label.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_label_fields(): array {
	return array(
		'title'      => array(
			'type'  => 'text',
			'label' => __( 'הטקסט על התווית', 'shreiber-theme' ),
			'help'  => __( '{percent} יוחלף באחוז ההנחה של המוצר.', 'shreiber-theme' ),
		),
		'color'      => array(
			'type'    => 'color',
			'label'   => __( 'צבע רקע', 'shreiber-theme' ),
			'help'    => __( 'צבע האותיות, שחור או לבן, נבחר לבד כדי שיהיה קריא.', 'shreiber-theme' ),
			'default' => '#92c83e',
		),
		'image'      => array(
			'type'  => 'image',
			'label' => __( 'תמונה כתווית (לא חובה)', 'shreiber-theme' ),
			'help'  => __( 'אפשר עם טקסט או בלי. מומלץ PNG או WebP עם רקע שקוף.', 'shreiber-theme' ),
		),
		'size'       => shreiber_label_size_field( 'image' ),
		'position'   => shreiber_label_position_field(),
		'rule'       => array(
			'type'    => 'select',
			'label'   => __( 'על אילו מוצרים', 'shreiber-theme' ),
			'options' => array(
				'manual' => __( 'מוצרים שאסמן ידנית או כאן', 'shreiber-theme' ),
				'new'    => __( 'אוטומטי: מוצרים חדשים', 'shreiber-theme' ),
				'sale'   => __( 'אוטומטי: מוצרים במחיר מבצע', 'shreiber-theme' ),
				'low'    => __( 'אוטומטי: מלאי נמוך', 'shreiber-theme' ),
				'out'    => __( 'אוטומטי: אזל מהמלאי', 'shreiber-theme' ),
			),
		),
		'days'       => array(
			'type'    => 'number',
			'label'   => __( 'כמה ימים מוצר נחשב חדש', 'shreiber-theme' ),
			'default' => 30,
			'min'     => 1,
			'max'     => 365,
			'when'    => array( 'rule' => array( 'new' ) ),
		),
		'stock'      => array(
			'type'    => 'number',
			'label'   => __( 'כשנשארו עד', 'shreiber-theme' ),
			'default' => 3,
			'min'     => 1,
			'max'     => 100,
			'when'    => array( 'rule' => array( 'low' ) ),
		),
		'categories' => array(
			'type'  => 'categories',
			'label' => __( 'קטגוריות', 'shreiber-theme' ),
			'help'  => __( 'בתווית אוטומטית: ריק = כל האתר.', 'shreiber-theme' ),
		),
		'products'   => array(
			'type'  => 'products',
			'label' => __( 'מוצרים', 'shreiber-theme' ),
			'when'  => array( 'rule' => array( 'manual' ) ),
		),
		'from'       => array(
			'type'  => 'datetime',
			'label' => __( 'להציג מתאריך', 'shreiber-theme' ),
		),
		'to'         => array(
			'type'  => 'datetime',
			'label' => __( 'להציג עד תאריך', 'shreiber-theme' ),
		),
	);
}

/**
 * Clean submitted labels, and give every new one a permanent ID.
 *
 * @param array<int, mixed> $labels Submitted labels, unslashed.
 * @return array<int, array<string, mixed>>
 */
function shreiber_clean_labels( array $labels ): array {
	$clean = array();
	foreach ( array_slice( array_filter( $labels, 'is_array' ), 0, 100 ) as $label ) {
		$id = is_string( $label['id'] ?? null ) ? sanitize_key( $label['id'] ) : '';
		if ( '' === $id || isset( $clean[ $id ] ) ) {
			$id = strtolower( wp_generate_password( 8, false ) );
		}
		$clean[ $id ] = array(
			'id'      => $id,
			'type'    => 'label',
			'enabled' => ! empty( $label['enabled'] ),
		) + shreiber_clean_fields( $label, shreiber_label_fields() );
	}
	return array_values( $clean );
}

/**
 * All saved labels, in order.
 *
 * @return array<int, array<string, mixed>>
 */
function shreiber_label_rules(): array {
	return array_values( array_filter( (array) get_option( SHREIBER_LABELS, array() ), 'is_array' ) );
}

/**
 * Whether a label was imported from the "sticker" field, whose values were codes and not texts.
 *
 * @param array<string, mixed> $label Label.
 */
function shreiber_label_is_code( array $label ): bool {
	return str_starts_with( $label['id'], 'old-' ) && preg_match( '/^[a-z0-9]+(?:[_-][a-z0-9]+)+$/', $label['title'] );
}

/**
 * Whether a label belongs on a product.
 *
 * @param array<string, mixed> $label   Label.
 * @param WC_Product           $product Product.
 */
function shreiber_label_fits( array $label, WC_Product $product ): bool {
	if ( 'manual' === $label['rule'] ) {
		return in_array( $label['id'], (array) $product->get_meta( SHREIBER_LABEL_PRODUCT ), true )
			|| shreiber_in_group( $product, $label['products'], $label['categories'], true );
	}
	if ( $label['categories'] && ! shreiber_in_group( $product, array(), $label['categories'] ) ) {
		return false;
	}
	switch ( $label['rule'] ) {
		case 'new':
			$date = $product->get_date_created();
			return $date && $date->getTimestamp() > time() - $label['days'] * DAY_IN_SECONDS;
		case 'sale':
			return $product->is_in_stock() && $product->is_on_sale();
		case 'low':
			return $product->is_in_stock() && $product->managing_stock() && $product->get_stock_quantity() <= $label['stock'];
		default:
			return ! $product->is_in_stock();
	}
}

/**
 * The highest discount of a product, in whole percents.
 *
 * @param WC_Product $product Product.
 */
function shreiber_sale_percent( WC_Product $product ): int {
	$pairs = array( array( (float) $product->get_regular_price(), (float) $product->get_price() ) );
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices();
		$pairs  = array();
		foreach ( $prices['regular_price'] as $id => $regular ) {
			$pairs[] = array( (float) $regular, (float) $prices['price'][ $id ] );
		}
	}
	$best = 0;
	foreach ( $pairs as list( $regular, $price ) ) {
		$best = $regular > 0 ? max( $best, 100 * ( $regular - $price ) / $regular ) : $best;
	}
	return (int) round( $best );
}

/**
 * Labels to show on a product: of its deals, and then its own.
 *
 * @param WC_Product $product Product.
 * @return array<int, array{name: string, text: string, image: int, size: string, color: string, position: string}>
 */
function shreiber_product_labels( WC_Product $product ): array {
	$labels = array();
	foreach ( shreiber_product_deals( $product ) as $deal ) {
		$image = shreiber_label_image( $deal['label_image'] ?? 0 );
		if ( '' !== $deal['label'] || $image ) {
			$labels[ $deal['label'] . '|' . $image ] = array(
				'name'     => '' !== $deal['label'] ? $deal['label'] : $deal['title'],
				'text'     => $deal['label'],
				'image'    => $image,
				'size'     => $deal['label_size'] ?? 'medium',
				'color'    => $deal['color'],
				'position' => $deal['label_position'] ?? 'top-right',
			);
		}
	}
	foreach ( array_filter( shreiber_label_rules(), 'shreiber_is_live' ) as $label ) {
		if ( ! shreiber_label_fits( $label, $product ) ) {
			continue;
		}
		$text = $label['title'];
		if ( str_contains( $text, '{percent}' ) ) {
			$percent = shreiber_sale_percent( $product );
			if ( ! $percent ) {
				continue;
			}
			$text = str_replace( '{percent}', $percent . '%', $text );
		}
		$image = shreiber_label_image( $label['image'] ?? 0 );
		if ( '' !== $text || $image ) {
			$labels[ $text . '|' . $image ] = array(
				'name'     => '' !== $text ? $text : trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) ),
				'text'     => $text,
				'image'    => $image,
				'size'     => $label['size'] ?? 'medium',
				'color'    => $label['color'],
				'position' => $label['position'],
			);
		}
	}
	return array_values( $labels );
}

/**
 * ID of a label's image, or 0 when it is not set or was deleted from the library.
 *
 * @param int $id Attachment.
 */
function shreiber_label_image( int $id ): int {
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * Black or white, whichever is easier to read on a color.
 *
 * @param string $color Color, as #rrggbb.
 */
function shreiber_text_on( string $color ): string {
	$light = 0.0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
		$part   = hexdec( substr( $color, 1 + 2 * $i, 2 ) ) / 255;
		$light += $weight * ( $part <= 0.04045 ? $part / 12.92 : ( ( $part + 0.055 ) / 1.055 ) ** 2.4 );
	}
	return $light > 0.179 ? '#000' : '#fff';
}

/**
 * Print the labels over the image. The card repeats them as text, because its image link is
 * hidden from screen readers.
 *
 * @param WC_Product $product Product.
 */
function shreiber_print_labels( WC_Product $product ): void {
	$corners = array();
	foreach ( shreiber_product_labels( $product ) as $label ) {
		$html = $label['image'] ? wp_get_attachment_image(
			$label['image'],
			'medium',
			false,
			array(
				'class' => 'label-image label-image--' . $label['size'],
				'alt'   => '' === $label['text'] ? $label['name'] : '',
				'sizes' => '140px',
			)
		) : '';
		if ( '' !== $label['text'] ) {
			$html .= '<span class="label" style="background:' . esc_attr( $label['color'] ) . ';color:' . shreiber_text_on( $label['color'] ) . '">' . esc_html( $label['text'] ) . '</span>';
		}
		$corners[ $label['position'] ][] = $html;
	}
	foreach ( $corners as $position => $labels ) {
		echo '<span class="labels labels--' . esc_attr( $position ) . '">' . implode( '', $labels ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, and WordPress image markup.
	}
}
add_action( 'shreiber_card_labels', 'shreiber_print_labels' );

/**
 * The labels of a card, for screen readers.
 */
function shreiber_card_label_text(): void {
	global $product;
	$labels = array_filter( array_column( shreiber_product_labels( $product ), 'name' ) );
	if ( $labels ) {
		echo '<span class="screen-reader-text">' . esc_html( implode( ', ', $labels ) ) . '</span>';
	}
}
add_action( 'woocommerce_shop_loop_item_title', 'shreiber_card_label_text', 20 );
