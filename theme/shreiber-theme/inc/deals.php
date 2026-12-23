<?php
/**
 * Deals: their types and fields, which products they cover, and the sentence that describes them.
 *
 * Function shreiber_deal_types() is the single definition. The admin screen is drawn from it and saved
 * deals are cleaned by it. The calculation itself is in inc/deals-engine.php.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_DEALS         = 'shreiber_deals';
const SHREIBER_DEAL_SETTINGS = 'shreiber_deal_settings';

/**
 * How a discount is given.
 *
 * @return array<string, string>
 */
function shreiber_discount_kinds(): array {
	return array(
		'percent' => __( 'הנחה באחוזים', 'shreiber-theme' ),
		'amount'  => __( 'הנחה בשקלים, לכל פריט', 'shreiber-theme' ),
		'price'   => __( 'מחיר קבוע לכל פריט', 'shreiber-theme' ),
	);
}

/**
 * Deal types and the fields of each one.
 *
 * @return array<string, array{label: string, fields: array<string, array<string, mixed>>}>
 */
function shreiber_deal_types(): array {
	$quantity = array(
		'type'    => 'number',
		'label'   => __( 'כמות', 'shreiber-theme' ),
		'default' => 2,
		'min'     => 1,
		'max'     => 100,
	);
	$percent  = array(
		'type'    => 'number',
		'label'   => __( 'אחוז הנחה (100 = חינם)', 'shreiber-theme' ),
		'default' => 100,
		'min'     => 0,
		'max'     => 100,
	);
	$value    = array(
		'type'  => 'money',
		'label' => __( 'ערך (אחוז או ₪)', 'shreiber-theme' ),
	);
	$kind     = array(
		'type'    => 'select',
		'label'   => __( 'סוג ההנחה', 'shreiber-theme' ),
		'options' => shreiber_discount_kinds(),
	);
	$scope    = array(
		'scope' => array(
			'type'    => 'select',
			'more'    => true,
			'label'   => __( 'איך סופרים את הכמות', 'shreiber-theme' ),
			'options' => array(
				'mix'       => __( 'אפשר לשלב בין כל המוצרים במבצע', 'shreiber-theme' ),
				'product'   => __( 'רק מאותו מוצר (אפשר מידות וצבעים שונים)', 'shreiber-theme' ),
				'variation' => __( 'רק מאותו מוצר באותה מידה ובאותו צבע', 'shreiber-theme' ),
			),
		),
	);
	$limit    = array(
		'limit' => array(
			'type'    => 'number',
			'more'    => true,
			'label'   => __( 'כמה פעמים המבצע חוזר בהזמנה', 'shreiber-theme' ),
			'help'    => __( '0 = בלי הגבלה (2 ב-160, 4 ב-320 וכן הלאה).', 'shreiber-theme' ),
			'default' => 0,
			'min'     => 0,
			'max'     => 50,
		),
	);
	$common   = shreiber_deal_common_fields();
	$title    = array( 'title' => $common['title'] );

	return array(
		'bundle' => array(
			'label'  => __( 'כמות במחיר קבוע (2 ב-160)', 'shreiber-theme' ),
			'fields' => $title + array(
				'packs' => array(
					'type'    => 'list',
					'label'   => __( 'מארזים', 'shreiber-theme' ),
					'help'    => __( 'אפשר כמה מארזים באותו מבצע, למשל 2 ב-160 וגם 4 ב-300. הלקוח מקבל תמיד את השילוב הזול ביותר.', 'shreiber-theme' ),
					'add'     => __( 'הוספת מארז', 'shreiber-theme' ),
					'heading' => array( 'qty', __( 'ב-', 'shreiber-theme' ), 'price', '₪' ),
					'rows'    => 1,
					'fields'  => array(
						'qty'   => $quantity,
						'price' => array(
							'type'  => 'money',
							'label' => __( 'מחיר לכל המארז, ₪', 'shreiber-theme' ),
						),
					),
				),
			) + $scope + $limit + $common,
		),
		'gift'   => array(
			'label'  => __( 'קנה וקבל (1+1, מתנה לבחירה, השני ב-50%)', 'shreiber-theme' ),
			'fields' => $title + array(
				'buy'               => array_merge(
					$quantity,
					array(
						'label'   => __( 'קונים', 'shreiber-theme' ),
						'default' => 1,
					)
				),
				'get'               => array_merge(
					$quantity,
					array(
						'label'   => __( 'ומקבלים עוד', 'shreiber-theme' ),
						'default' => 1,
					)
				),
				'percent'           => $percent,
				'source'            => array(
					'type'    => 'select',
					'label'   => __( 'ממה בוחרים את ההטבה', 'shreiber-theme' ),
					'options' => array(
						'same'  => __( 'מאותם מוצרים שבמבצע', 'shreiber-theme' ),
						'other' => __( 'ממגוון אחר שאבחר', 'shreiber-theme' ),
					),
				),
				'reward_categories' => array(
					'type'  => 'categories',
					'label' => __( 'הלקוח בוחר מתוך הקטגוריות', 'shreiber-theme' ),
					'when'  => array( 'source' => array( 'other' ) ),
				),
				'reward_products'   => array(
					'type'  => 'products',
					'label' => __( 'הלקוח בוחר מתוך המוצרים', 'shreiber-theme' ),
					'when'  => array( 'source' => array( 'other' ) ),
				),
			) + $scope + $limit + $common,
		),
		'ladder' => array(
			'label'  => __( 'הנחה עולה לכל פריט (ראשון מלא, שני 50%, שלישי 70%)', 'shreiber-theme' ),
			'fields' => $title + array(
				'steps' => array(
					'type'    => 'list',
					'label'   => __( 'הפריטים לפי הסדר', 'shreiber-theme' ),
					'help'    => __( 'שורה לכל פריט. 0 = מחיר מלא. הפריט היקר ביותר נספר ראשון.', 'shreiber-theme' ),
					'add'     => __( 'הוספת פריט', 'shreiber-theme' ),
					'heading' => array( 'percent', __( '% הנחה', 'shreiber-theme' ) ),
					'rows'    => 2,
					'fields'  => array( 'percent' => array_merge( $percent, array( 'default' => 0 ) ) ),
				),
			) + $scope + $limit + $common,
		),
		'tiers'  => array(
			'label'  => __( 'הנחה לפי כמות (מ-3 פריטים 10%, מ-5 פריטים 15%)', 'shreiber-theme' ),
			'fields' => $title + array(
				'steps' => array(
					'type'    => 'list',
					'label'   => __( 'מדרגות', 'shreiber-theme' ),
					'help'    => __( 'המדרגה הגבוהה ביותר שהלקוח הגיע אליה חלה על כל הפריטים.', 'shreiber-theme' ),
					'add'     => __( 'הוספת מדרגה', 'shreiber-theme' ),
					'heading' => array( __( 'מ-', 'shreiber-theme' ), 'qty', __( 'פריטים:', 'shreiber-theme' ), 'value' ),
					'rows'    => 1,
					'fields'  => array(
						'qty'   => $quantity,
						'kind'  => $kind,
						'value' => $value,
					),
				),
			) + $scope + $common,
		),
		'simple' => array(
			'label'  => __( 'הנחה על מוצרים או קטגוריות', 'shreiber-theme' ),
			'fields' => $title + array(
				'kind'  => $kind,
				'value' => $value,
			) + $common,
		),
		'cart'   => array(
			'label'  => __( 'הטבה מעל סכום קנייה', 'shreiber-theme' ),
			'fields' => $title + array(
				'min'               => array(
					'type'  => 'money',
					'label' => __( 'בקנייה מעל, ₪', 'shreiber-theme' ),
				),
				'reward'            => array(
					'type'    => 'select',
					'label'   => __( 'הטבה', 'shreiber-theme' ),
					'options' => array(
						'percent'  => __( 'הנחה באחוזים', 'shreiber-theme' ),
						'amount'   => __( 'הנחה בשקלים', 'shreiber-theme' ),
						'shipping' => __( 'משלוח חינם', 'shreiber-theme' ),
						'gift'     => __( 'מתנה לבחירה', 'shreiber-theme' ),
					),
				),
				'value'             => array_merge( $value, array( 'when' => array( 'reward' => array( 'percent', 'amount' ) ) ) ),
				'get'               => array_merge(
					$quantity,
					array(
						'label'   => __( 'כמה מתנות', 'shreiber-theme' ),
						'default' => 1,
						'when'    => array( 'reward' => array( 'gift' ) ),
					)
				),
				'reward_categories' => array(
					'type'  => 'categories',
					'label' => __( 'הלקוח בוחר מתנה מתוך הקטגוריות', 'shreiber-theme' ),
					'when'  => array( 'reward' => array( 'gift' ) ),
				),
				'reward_products'   => array(
					'type'  => 'products',
					'label' => __( 'הלקוח בוחר מתנה מתוך המוצרים', 'shreiber-theme' ),
					'when'  => array( 'reward' => array( 'gift' ) ),
				),
			) + $common,
		),
	);
}

/**
 * Fields every deal has: products, conditions and how it is shown.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_deal_common_fields(): array {
	$chosen = array( 'target' => array( 'chosen' ) );
	return array(
		'title'          => array(
			'type'  => 'text',
			'label' => __( 'שם המבצע (מופיע בסל ובהזמנה)', 'shreiber-theme' ),
		),
		'target'         => array(
			'type'    => 'select',
			'label'   => __( 'על אילו מוצרים', 'shreiber-theme' ),
			'options' => array(
				'chosen' => __( 'קטגוריות ומוצרים שאבחר', 'shreiber-theme' ),
				'all'    => __( 'כל המוצרים באתר', 'shreiber-theme' ),
			),
		),
		'categories'     => array(
			'type'  => 'categories',
			'label' => __( 'קטגוריות (כולל תתי-קטגוריות)', 'shreiber-theme' ),
			'when'  => $chosen,
		),
		'products'       => array(
			'type'  => 'products',
			'label' => __( 'מוצרים', 'shreiber-theme' ),
			'when'  => $chosen,
		),
		'not_categories' => array(
			'type'  => 'categories',
			'more'  => true,
			'label' => __( 'חוץ מהקטגוריות', 'shreiber-theme' ),
		),
		'not_products'   => array(
			'type'  => 'products',
			'more'  => true,
			'label' => __( 'חוץ מהמוצרים', 'shreiber-theme' ),
		),
		'skip_sale'      => array(
			'type'  => 'checkbox',
			'more'  => true,
			'label' => __( 'לא לכלול מוצרים שכבר במחיר מבצע', 'shreiber-theme' ),
		),
		'combine'        => array(
			'type'  => 'checkbox',
			'more'  => true,
			'label' => __( 'כפל מבצעים: לכלול גם פריטים שקיבלו מבצע אחר', 'shreiber-theme' ),
		),
		'with_coupons'   => array(
			'type'    => 'checkbox',
			'more'    => true,
			'label'   => __( 'תקף גם יחד עם קופון של הלקוח', 'shreiber-theme' ),
			'default' => '1',
		),
		'members'        => array(
			'type'  => 'checkbox',
			'more'  => true,
			'label' => __( 'רק ללקוחות מחוברים', 'shreiber-theme' ),
		),
		'coupon'         => array(
			'type'  => 'text',
			'more'  => true,
			'label' => __( 'רק עם קוד קופון', 'shreiber-theme' ),
			'help'  => __( 'ריק = המבצע חל לבד. אין צורך ליצור קופון ב-WooCommerce.', 'shreiber-theme' ),
		),
		'min_cart'       => array(
			'type'  => 'money',
			'more'  => true,
			'label' => __( 'רק כשסכום הסל לפחות, ₪', 'shreiber-theme' ),
			'help'  => __( '0 = בלי מינימום.', 'shreiber-theme' ),
		),
		'from'           => array(
			'type'  => 'datetime',
			'label' => __( 'מתחיל', 'shreiber-theme' ),
		),
		'to'             => array(
			'type'  => 'datetime',
			'label' => __( 'מסתיים', 'shreiber-theme' ),
		),
		'label'          => array(
			'type'  => 'text',
			'label' => __( 'טקסט על תמונת המוצר (לא חובה)', 'shreiber-theme' ),
			'help'  => __( 'אפשר טקסט בלבד, תמונה בלבד או שניהם יחד.', 'shreiber-theme' ),
		),
		'color'          => array(
			'type'    => 'color',
			'label'   => __( 'צבע התווית', 'shreiber-theme' ),
			'default' => '#92c83e',
		),
		'label_image'    => array(
			'type'  => 'image',
			'label' => __( 'תמונה כתווית על המוצר (לא חובה)', 'shreiber-theme' ),
			'help'  => __( 'מומלץ PNG או WebP עם רקע שקוף.', 'shreiber-theme' ),
		),
		'label_size'     => shreiber_label_size_field( 'label_image' ),
		'label_position' => shreiber_label_position_field(),
		'show_note'      => array(
			'type'    => 'checkbox',
			'label'   => __( 'להציג את המבצע בעמוד המוצר', 'shreiber-theme' ),
			'default' => '1',
		),
		'note'           => array(
			'type'  => 'text',
			'label' => __( 'נוסח בעמוד המוצר', 'shreiber-theme' ),
			'help'  => __( 'ריק = משפט אוטומטי.', 'shreiber-theme' ),
		),
	);
}

/**
 * General deal settings.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_deal_setting_fields(): array {
	return array(
		'mode'  => array(
			'type'    => 'select',
			'label'   => __( 'כשפריט מתאים לכמה מבצעים', 'shreiber-theme' ),
			'options' => array(
				'order' => __( 'קובע המבצע הגבוה ברשימה', 'shreiber-theme' ),
				'best'  => __( 'קובע המבצע המשתלם ביותר ללקוח', 'shreiber-theme' ),
			),
		),
		'stack' => array(
			'type'    => 'text',
			'label'   => __( 'קופונים שמצטרפים גם לקופון שמוגדר "לשימוש יחיד"', 'shreiber-theme' ),
			'help'    => __( 'קודים מופרדים בפסיק.', 'shreiber-theme' ),
			'default' => 'סקר20',
		),
	);
}

/**
 * Saved general settings.
 *
 * @return array<string, mixed>
 */
function shreiber_deal_settings(): array {
	return shreiber_clean_fields( (array) get_option( SHREIBER_DEAL_SETTINGS, array() ), shreiber_deal_setting_fields() );
}

/**
 * Clean a submitted list of deals, and give every new deal a permanent ID.
 *
 * @param array<int, mixed> $deals Submitted deals, unslashed.
 * @return array<int, array<string, mixed>>
 */
function shreiber_clean_deals( array $deals ): array {
	$types = shreiber_deal_types();
	$clean = array();
	foreach ( array_slice( $deals, 0, 200 ) as $deal ) {
		$type = is_array( $deal ) && is_string( $deal['type'] ?? null ) ? $deal['type'] : '';
		if ( ! isset( $types[ $type ] ) ) {
			continue;
		}
		$id = is_string( $deal['id'] ?? null ) ? sanitize_key( $deal['id'] ) : '';
		if ( '' === $id || isset( $clean[ $id ] ) ) {
			$id = strtolower( wp_generate_password( 8, false ) );
		}
		$clean[ $id ] = array(
			'id'      => $id,
			'type'    => $type,
			'enabled' => ! empty( $deal['enabled'] ),
		) + shreiber_clean_fields( $deal, $types[ $type ]['fields'] );
	}
	return array_values( $clean );
}

/**
 * All saved deals, in order.
 *
 * @return array<int, array<string, mixed>>
 */
function shreiber_deals(): array {
	return array_values( array_filter( (array) get_option( SHREIBER_DEALS, array() ), 'is_array' ) );
}

/**
 * Whether the previous discount plugin still runs. Both together would give every discount twice.
 */
function shreiber_deals_paused(): bool {
	/**
	 * Filter whether the theme's deals wait.
	 *
	 * @param bool $paused Whether Discount Rules is active.
	 */
	return (bool) apply_filters( 'shreiber_deals_paused', defined( 'WDR_VERSION' ) );
}

/**
 * Deals that are on now.
 *
 * @return array<int, array<string, mixed>>
 */
function shreiber_live_deals(): array {
	if ( shreiber_deals_paused() ) {
		return array();
	}
	return array_values( array_filter( shreiber_deals(), 'shreiber_is_live' ) );
}

/**
 * Whether a deal or a label is switched on and inside its dates.
 *
 * @param array<string, mixed> $item Deal or label.
 */
function shreiber_is_live( array $item ): bool {
	$from = shreiber_time( $item['from'] ?? '' );
	$to   = shreiber_time( $item['to'] ?? '' );
	return $item['enabled'] && ( ! $from || $from <= time() ) && ( ! $to || $to > time() );
}

/**
 * Category IDs of a product, with their parents.
 *
 * @param int $product_id Product ID.
 * @return int[]
 */
function shreiber_product_categories_all( int $product_id ): array {
	$ids = wc_get_product_term_ids( $product_id, 'product_cat' );
	foreach ( $ids as $id ) {
		$ids = array_merge( $ids, get_ancestors( $id, 'product_cat', 'taxonomy' ) );
	}
	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/**
 * Whether a product is in a group of products and categories.
 *
 * @param WC_Product $product    Product or variation.
 * @param int[]      $products   Product or variation IDs.
 * @param int[]      $categories Category IDs.
 * @param bool       $any_child  For display: a product also counts when one of its variations does.
 */
function shreiber_in_group( WC_Product $product, array $products, array $categories, bool $any_child = false ): bool {
	$parent = $product->get_parent_id();
	$ids    = array_filter( array( $product->get_id(), $parent ) );
	if ( $products && ( array_intersect( $ids, $products ) || ( $any_child && $product->is_type( 'variable' ) && array_intersect( $product->get_children(), $products ) ) ) ) {
		return true;
	}
	return $categories && array_intersect( shreiber_product_categories_all( $parent ? $parent : $product->get_id() ), $categories );
}

/**
 * Whether a deal covers a product.
 *
 * @param array<string, mixed> $deal      Deal.
 * @param WC_Product           $product   Product or variation.
 * @param bool                 $any_child For display: see shreiber_in_group().
 */
function shreiber_deal_covers( array $deal, WC_Product $product, bool $any_child = false ): bool {
	if ( 'all' !== $deal['target'] && ! shreiber_in_group( $product, $deal['products'], $deal['categories'], $any_child ) ) {
		return false;
	}
	if ( shreiber_in_group( $product, $deal['not_products'], $deal['not_categories'] ) ) {
		return false;
	}
	return '1' !== $deal['skip_sale'] || ! ( 'simple' === $deal['type'] ? shreiber_own_sale( $product ) : $product->is_on_sale() );
}

/**
 * Whether the product's own price is a sale price, before the deals of this theme.
 *
 * @param WC_Product $product Product or variation.
 */
function shreiber_own_sale( WC_Product $product ): bool {
	return '' !== $product->get_sale_price( 'edit' ) && (float) $product->get_price( 'edit' ) < (float) $product->get_regular_price( 'edit' );
}

/**
 * Whether the benefit of a deal is taken from a separate choice of products.
 *
 * @param array<string, mixed> $deal Deal.
 */
function shreiber_deal_has_choice( array $deal ): bool {
	return ( 'gift' === $deal['type'] && 'other' === $deal['source'] ) || ( 'cart' === $deal['type'] && 'gift' === $deal['reward'] );
}

/**
 * IDs of the products of a deal, or of the products its benefit is chosen from.
 *
 * @param array<string, mixed> $deal   Deal.
 * @param bool                 $reward Whether to return the choice instead.
 * @return int[] Product IDs, without variations. Empty also when the deal covers the whole store.
 */
function shreiber_deal_product_ids( array $deal, bool $reward = false ): array {
	if ( ! $reward && 'all' === $deal['target'] ) {
		return array();
	}
	$ids = array();
	foreach ( $reward ? $deal['reward_products'] : $deal['products'] as $id ) {
		$parent = wp_get_post_parent_id( $id );
		$ids[]  = $parent ? $parent : $id;
	}
	$in_terms = static function ( array $terms ): array {
		$all = $terms;
		foreach ( $terms as $term ) {
			$all = array_merge( $all, (array) get_term_children( $term, 'product_cat' ) );
		}
		$found = $all ? get_objects_in_term( array_filter( $all, 'is_int' ), 'product_cat' ) : array();
		return is_array( $found ) ? array_map( 'absint', $found ) : array();
	};
	$ids      = array_merge( $ids, $in_terms( $reward ? $deal['reward_categories'] : $deal['categories'] ) );
	if ( ! $reward ) {
		$ids = array_diff( $ids, $deal['not_products'], $in_terms( $deal['not_categories'] ) );
	}
	return array_values( array_unique( $ids ) );
}

/**
 * An amount in shekels, without needless zeros.
 *
 * @param float $amount Amount.
 */
function shreiber_shekels( float $amount ): string {
	return number_format_i18n( $amount, floor( $amount ) === $amount ? 0 : 2 ) . ' ₪';
}

/**
 * One discount in words: "10% הנחה", "5 ₪ הנחה לפריט", "50 ₪ לפריט".
 *
 * @param string $kind  Kind of discount.
 * @param float  $value Value.
 */
function shreiber_discount_text( string $kind, float $value ): string {
	switch ( $kind ) {
		case 'percent':
			/* translators: %s: percentage. */
			return sprintf( __( '%s%% הנחה', 'shreiber-theme' ), $value );
		case 'amount':
			/* translators: %s: amount. */
			return sprintf( __( '%s הנחה לפריט', 'shreiber-theme' ), shreiber_shekels( $value ) );
		default:
			/* translators: %s: amount. */
			return sprintf( __( '%s לפריט', 'shreiber-theme' ), shreiber_shekels( $value ) );
	}
}

/**
 * The benefit of a deal in one sentence, for customers.
 *
 * @param array<string, mixed> $deal Deal.
 */
function shreiber_deal_text( array $deal ): string {
	switch ( $deal['type'] ) {
		case 'bundle':
			return implode(
				', ',
				array_map(
					/* translators: 1: quantity, 2: price. */
					static fn( $pack ) => sprintf( __( '%1$d ב-%2$s', 'shreiber-theme' ), $pack['qty'], shreiber_shekels( $pack['price'] ) ),
					$deal['packs']
				)
			);
		case 'gift':
			return shreiber_gift_text( $deal );
		case 'ladder':
			$parts = array();
			foreach ( $deal['steps'] as $index => $step ) {
				$full = 0 === $step['percent'] ? __( 'במחיר מלא', 'shreiber-theme' ) : ( 100 === $step['percent'] ? __( 'חינם', 'shreiber-theme' ) : 'ב-' . $step['percent'] . '% ' . __( 'הנחה', 'shreiber-theme' ) );
				/* translators: 1: position of the item, 2: its price in words. */
				$parts[] = sprintf( __( 'פריט %1$d %2$s', 'shreiber-theme' ), $index + 1, $full );
			}
			return implode( ', ', $parts );
		case 'tiers':
			return implode(
				', ',
				array_map(
					/* translators: 1: quantity, 2: discount. */
					static fn( $step ) => sprintf( __( 'מ-%1$d פריטים: %2$s', 'shreiber-theme' ), $step['qty'], shreiber_discount_text( $step['kind'], $step['value'] ) ),
					$deal['steps']
				)
			);
		case 'simple':
			return shreiber_discount_text( $deal['kind'], $deal['value'] );
		default:
			$rewards = array(
				'percent'  => shreiber_discount_text( 'percent', $deal['value'] ),
				/* translators: %s: amount. */
				'amount'   => sprintf( __( '%s הנחה', 'shreiber-theme' ), shreiber_shekels( $deal['value'] ) ),
				'shipping' => __( 'משלוח חינם', 'shreiber-theme' ),
				/* translators: %d: number of gifts. */
				'gift'     => 1 === $deal['get'] ? __( 'מתנה לבחירה', 'shreiber-theme' ) : sprintf( __( '%d מתנות לבחירה', 'shreiber-theme' ), $deal['get'] ),
			);
			/* translators: 1: amount, 2: benefit. */
			return sprintf( __( 'בקנייה מעל %1$s: %2$s', 'shreiber-theme' ), shreiber_shekels( $deal['min'] ), $rewards[ $deal['reward'] ] );
	}
}

/**
 * A "buy and get" deal in words.
 *
 * @param array<string, mixed> $deal Deal.
 */
function shreiber_gift_text( array $deal ): string {
	$free = 100 === $deal['percent'];
	if ( 'same' === $deal['source'] ) {
		if ( $free ) {
			/* translators: 1: bought quantity, 2: free quantity. */
			return sprintf( __( '%1$d+%2$d מתנה', 'shreiber-theme' ), $deal['buy'], $deal['get'] );
		}
		if ( 1 === $deal['buy'] && 1 === $deal['get'] ) {
			/* translators: %d: percentage. */
			return sprintf( __( 'השני ב-%d%% הנחה', 'shreiber-theme' ), $deal['percent'] );
		}
		/* translators: 1: bought quantity, 2: discounted quantity, 3: percentage. */
		return sprintf( __( 'קונים %1$d ומקבלים עוד %2$d ב-%3$d%% הנחה', 'shreiber-theme' ), $deal['buy'], $deal['get'], $deal['percent'] );
	}
	return $free
		/* translators: 1: bought quantity, 2: free quantity. */
		? sprintf( _n( 'קונים %1$d ובוחרים מתנה', 'קונים %1$d ובוחרים %2$d מתנות', $deal['get'], 'shreiber-theme' ), $deal['buy'], $deal['get'] ) // phpcs:ignore WordPress.WP.I18n.MismatchedPlaceholders, WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
		/* translators: 1: bought quantity, 2: discounted quantity, 3: percentage. */
		: sprintf( __( 'קונים %1$d ובוחרים עוד %2$d ב-%3$d%% הנחה', 'shreiber-theme' ), $deal['buy'], $deal['get'], $deal['percent'] );
}

/**
 * Clear cached pages when a deal or a label is saved, starts or ends.
 */
function shreiber_purge_shop(): void {
	WC_Cache_Helper::get_transient_version( 'product', true );
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
}
add_action( 'shreiber_deal_change', 'shreiber_purge_shop' );

/**
 * Plan the clearing for every future start and end.
 */
function shreiber_schedule_deal_purges(): void {
	wp_unschedule_hook( 'shreiber_deal_change' );
	foreach ( array_merge( shreiber_deals(), shreiber_label_rules() ) as $item ) {
		foreach ( array( shreiber_time( $item['from'] ?? '' ), shreiber_time( $item['to'] ?? '' ) ) as $time ) {
			if ( $time && $time > time() ) {
				wp_schedule_single_event( $time + 5, 'shreiber_deal_change', array( $time ) );
			}
		}
	}
	shreiber_purge_shop();
}
foreach ( array( SHREIBER_DEALS, 'shreiber_labels' ) as $shreiber_option_name ) {
	add_action( 'update_option_' . $shreiber_option_name, 'shreiber_schedule_deal_purges' );
	add_action( 'add_option_' . $shreiber_option_name, 'shreiber_schedule_deal_purges' );
}
