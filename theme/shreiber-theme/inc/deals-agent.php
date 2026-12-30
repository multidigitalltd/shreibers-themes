<?php
/**
 * Deals and labels for the management agents, through the WordPress Abilities API.
 *
 * The shop's agents (the panel's and the WhatsApp one) discover these abilities by themselves.
 * Nothing here runs without a user who may manage the shop, and every value is checked before it
 * is saved: a mistake is refused with its reason, never corrected into something else.
 *
 * A deal or a label is known by its name. Saving a name that exists changes only the given fields.
 * The richer deals (steps, a gift from another range) are built on the deals screen; here they can
 * be switched, dated and given other products.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_AGENT_UNDO  = 'shreiber_agent_undo';
const SHREIBER_AGENT_ITEMS = 40;

/**
 * Whether the current user may manage deals.
 */
function shreiber_agent_allowed(): bool {
	return current_user_can( SHREIBER_PANEL_CAP );
}

/**
 * Fields of a deal, as an agent writes them.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_agent_deal_fields(): array {
	return array(
		'name'           => array(
			'type'      => 'string',
			'title'     => __( 'שם המבצע', 'shreiber-theme' ),
			'minLength' => 2,
			'maxLength' => 80,
		),
		'kind'           => array(
			'type'  => 'string',
			'enum'  => array( 'bundle', 'gift', 'percent', 'amount', 'price', 'cart-percent', 'cart-amount', 'cart-shipping' ),
			'title' => __( 'סוג המבצע', 'shreiber-theme' ),
		),
		'quantity'       => array(
			'type'    => 'integer',
			'minimum' => 2,
			'maximum' => 100,
			'title'   => __( 'כמה פריטים במארז', 'shreiber-theme' ),
		),
		'total_price'    => array(
			'type'    => 'number',
			'minimum' => 1,
			'title'   => __( 'מחיר לכל המארז, ₪', 'shreiber-theme' ),
		),
		'buy'            => array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 100,
			'title'   => __( 'כמה קונים', 'shreiber-theme' ),
		),
		'get'            => array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 100,
			'title'   => __( 'כמה מקבלים עוד', 'shreiber-theme' ),
		),
		'get_percent'    => array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 100,
			'title'   => __( 'אחוז ההנחה על מה שמקבלים (100 = חינם)', 'shreiber-theme' ),
		),
		'value'          => array(
			'type'    => 'number',
			'minimum' => 1,
			'title'   => __( 'ערך ההנחה (אחוז, ₪ הנחה או מחיר)', 'shreiber-theme' ),
		),
		'min_cart_total' => array(
			'type'    => 'number',
			'minimum' => 1,
			'title'   => __( 'בקנייה מעל, ₪', 'shreiber-theme' ),
		),
		'all_products'   => array(
			'type'  => 'boolean',
			'title' => __( 'על כל המוצרים באתר', 'shreiber-theme' ),
		),
	) + shreiber_agent_target_fields() + array(
		'count_by'   => array(
			'type'  => 'string',
			'enum'  => array( 'mix', 'product', 'variation' ),
			'title' => __( 'ספירה: שילוב מוצרים, אותו מוצר או אותה מידה', 'shreiber-theme' ),
		),
		'max_times'  => array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 50,
			'title'   => __( 'כמה פעמים בהזמנה (0 = בלי הגבלה)', 'shreiber-theme' ),
		),
		'skip_sale'  => array(
			'type'  => 'boolean',
			'title' => __( 'לא לכלול מוצרים שכבר במחיר מבצע', 'shreiber-theme' ),
		),
		'coupon'     => array(
			'type'      => 'string',
			'maxLength' => 40,
			'title'     => __( 'רק עם קוד קופון', 'shreiber-theme' ),
		),
		'label_text' => array(
			'type'      => 'string',
			'maxLength' => 30,
			'title'     => __( 'טקסט על תמונת המוצר', 'shreiber-theme' ),
		),
	) + shreiber_agent_shown_fields();
}

/**
 * Fields of a label, as an agent writes them.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_agent_label_fields(): array {
	return array(
		'name'  => array(
			'type'      => 'string',
			'title'     => __( 'הטקסט על התווית', 'shreiber-theme' ),
			'minLength' => 1,
			'maxLength' => 30,
		),
		'rule'  => array(
			'type'  => 'string',
			'enum'  => array( 'manual', 'new', 'sale', 'low', 'out' ),
			'title' => __( 'על אילו מוצרים: נבחרים, חדשים, במבצע, מלאי נמוך או אזל', 'shreiber-theme' ),
		),
		'days'  => array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 365,
			'title'   => __( 'כמה ימים מוצר נחשב חדש', 'shreiber-theme' ),
		),
		'stock' => array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 100,
			'title'   => __( 'כשנשארו עד', 'shreiber-theme' ),
		),
	) + shreiber_agent_target_fields() + shreiber_agent_shown_fields();
}

/**
 * Products and categories. Each is given with its name, so the person who approves sees names,
 * and a number that belongs to another product is refused.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_agent_target_fields(): array {
	$items = array(
		'type'     => 'array',
		'maxItems' => SHREIBER_AGENT_ITEMS,
		'items'    => array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'required'             => array( 'id', 'name' ),
			'properties'           => array(
				'id'   => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'name' => array( 'type' => 'string' ),
			),
		),
	);
	return array(
		'products'   => $items + array( 'title' => __( 'מוצרים', 'shreiber-theme' ) ),
		'categories' => $items + array( 'title' => __( 'קטגוריות', 'shreiber-theme' ) ),
	);
}

/**
 * Dates, color, place and the switch.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_agent_shown_fields(): array {
	$time = array(
		'type'    => 'string',
		'pattern' => '^(\d{4}-\d{2}-\d{2} \d{2}:\d{2})?$',
	);
	return array(
		'starts'         => $time + array( 'title' => __( 'מתחיל (YYYY-MM-DD HH:MM)', 'shreiber-theme' ) ),
		'ends'           => $time + array( 'title' => __( 'מסתיים (YYYY-MM-DD HH:MM)', 'shreiber-theme' ) ),
		'label_color'    => array(
			'type'    => 'string',
			'pattern' => '^#[0-9a-fA-F]{6}$',
			'title'   => __( 'צבע התווית', 'shreiber-theme' ),
		),
		'label_position' => array(
			'type'  => 'string',
			'enum'  => array_keys( shreiber_label_position_field()['options'] ),
			'title' => __( 'מיקום התווית', 'shreiber-theme' ),
		),
		'active'         => array(
			'type'  => 'boolean',
			'title' => __( 'פעיל', 'shreiber-theme' ),
		),
	);
}

/**
 * Register the group of abilities.
 */
function shreiber_agent_category(): void {
	wp_register_ability_category(
		'shop-deals',
		array(
			'label'       => __( 'מבצעים ותוויות', 'shreiber-theme' ),
			'description' => __( 'מבצעים ותוויות מוצר של החנות.', 'shreiber-theme' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'shreiber_agent_category' );

/**
 * Register the abilities.
 */
function shreiber_agent_abilities(): void {
	$deal  = shreiber_agent_deal_fields();
	$label = shreiber_agent_label_fields();
	$one   = static fn( array $fields ) => array(
		'type'                 => 'object',
		'additionalProperties' => false,
		'required'             => array( 'name' ),
		'properties'           => $fields,
	);
	$list  = array(
		'list-deals' => array(
			__( 'רשימת המבצעים והתוויות', 'shreiber-theme' ),
			__( 'כל המבצעים והתוויות: שם, האם פעיל, תיאור, מוצרים ותאריכים.', 'shreiber-theme' ),
			null,
			'shreiber_agent_list',
			true,
		),
		'get-deal'   => array(
			__( 'פרטי מבצע', 'shreiber-theme' ),
			__( 'כל השדות של מבצע אחד לפי שמו.', 'shreiber-theme' ),
			$one( array( 'name' => $deal['name'] ) ),
			'shreiber_agent_get_deal',
			true,
		),
		'check-deal' => array(
			__( 'בדיקת מבצע לפני שמירה', 'shreiber-theme' ),
			__( 'אותם שדות כמו save-deal, בלי לשמור: מה הלקוח יקבל וטעויות. bundle: quantity+total_price (2 ב-160). gift: buy+get+get_percent (1+1: 1,1,100). percent/amount/price: value לפריט. cart-*: min_cart_total ו-value. products/categories: {id,name} מקריאה. להריץ לפני save-deal.', 'shreiber-theme' ),
			$one( $deal ),
			'shreiber_agent_check_deal',
			true,
		),
		'save-deal'  => array(
			__( 'הוספה או עדכון של מבצע', 'shreiber-theme' ),
			__( 'מוסיף מבצע לחנות. אם כבר יש מבצע בשם הזה, משתנים בו רק הפרטים שנשלחו. active=false מכבה אותו.', 'shreiber-theme' ),
			$one( $deal ),
			'shreiber_agent_save_deal',
			false,
		),
		'undo-deal'  => array(
			__( 'החזרת מבצע למצבו הקודם', 'shreiber-theme' ),
			__( 'מחזיר את המבצע למה שהיה לפני השינוי האחרון שנעשה מכאן; מבצע שנוסף מכאן יוסר.', 'shreiber-theme' ),
			$one( array( 'name' => $deal['name'] ) ),
			'shreiber_agent_undo_deal',
			false,
		),
		'get-label'  => array(
			__( 'פרטי תווית', 'shreiber-theme' ),
			__( 'כל השדות של תווית אחת לפי הטקסט שלה. לשמירה ב-save-label: rule=manual עם products/categories (רשימת {id,name} מקריאה), או אוטומטי: new (days), sale, low (stock), out. {percent} בטקסט = אחוז ההנחה.', 'shreiber-theme' ),
			$one( array( 'name' => $label['name'] ) ),
			'shreiber_agent_get_label',
			true,
		),
		'save-label' => array(
			__( 'הוספה או עדכון של תווית', 'shreiber-theme' ),
			__( 'מוסיף תווית על תמונת המוצר. אם כבר יש תווית עם הטקסט הזה, משתנים בה רק הפרטים שנשלחו. active=false מכבה אותה.', 'shreiber-theme' ),
			$one( $label ),
			'shreiber_agent_save_label',
			false,
		),
		'undo-label' => array(
			__( 'החזרת תווית למצבה הקודם', 'shreiber-theme' ),
			__( 'מחזיר את התווית למה שהיתה לפני השינוי האחרון שנעשה מכאן; תווית שנוספה מכאן תוסר.', 'shreiber-theme' ),
			$one( array( 'name' => $label['name'] ) ),
			'shreiber_agent_undo_label',
			false,
		),
	);
	foreach ( $list as $name => list( $title, $description, $input, $run, $read ) ) {
		wp_register_ability(
			'shreiber/' . $name,
			array(
				'label'               => $title,
				'description'         => $description,
				'category'            => 'shop-deals',
				'execute_callback'    => $run,
				'permission_callback' => 'shreiber_agent_allowed',
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array(
					'annotations' => array(
						'readonly'    => $read,
						'destructive' => false,
						'idempotent'  => $read || str_starts_with( $name, 'save-' ),
					),
				),
			) + ( $input ? array( 'input_schema' => $input ) : array() )
		);
	}
}
add_action( 'wp_abilities_api_init', 'shreiber_agent_abilities' );

/**
 * A refusal, with a reason for people.
 *
 * @param string $reason Reason.
 */
function shreiber_agent_refuse( string $reason ): WP_Error {
	return new WP_Error( 'shreiber_deal_refused', $reason );
}

/**
 * Saved deals or labels.
 *
 * @param string $what "deal" or "label".
 * @return array<int, array<string, mixed>>
 */
function shreiber_agent_items( string $what ): array {
	return 'deal' === $what ? shreiber_deals() : shreiber_label_rules();
}

/**
 * Save the whole list of deals or labels.
 *
 * @param string                           $what  "deal" or "label".
 * @param array<int, array<string, mixed>> $items Items.
 */
function shreiber_agent_store( string $what, array $items ): void {
	if ( 'deal' === $what ) {
		update_option( SHREIBER_DEALS, shreiber_clean_deals( $items ) );
	} else {
		update_option( SHREIBER_LABELS, shreiber_clean_labels( $items ) );
	}
}

/**
 * One name to compare: without quotes, extra spaces and letter case.
 *
 * @param string $name Name.
 */
function shreiber_agent_name( string $name ): string {
	$name = html_entity_decode( $name, ENT_QUOTES );
	return mb_strtolower( trim( preg_replace( array( '/[\'"׳״’`]/u', '/[\s\x{00a0}]+/u' ), array( '', ' ' ), $name ) ) );
}

/**
 * Place of an item in its list by name: null when there is none.
 *
 * @param array<int, array<string, mixed>> $items Items.
 * @param string                           $name  Name.
 * @return int|null|WP_Error
 */
function shreiber_agent_find( array $items, string $name ) {
	$found = array_keys( array_filter( $items, static fn( $item ) => shreiber_agent_name( (string) $item['title'] ) === shreiber_agent_name( $name ) ) );
	if ( count( $found ) > 1 ) {
		return shreiber_agent_refuse( __( 'יש כמה פריטים בשם הזה. צריך לערוך אותם במסך "מבצעים ותוויות".', 'shreiber-theme' ) );
	}
	return $found[0] ?? null;
}

/**
 * IDs of the given products or categories, once every one of them exists and is called as written.
 *
 * @param array<int, array{id: int, name: string}> $given Items with ID and name.
 * @param string                                   $type  "products" or "categories".
 * @return int[]|WP_Error
 */
function shreiber_agent_ids( array $given, string $type ) {
	$ids = array();
	foreach ( $given as $item ) {
		$id    = (int) $item['id'];
		$names = array();
		if ( 'categories' === $type ) {
			$term  = get_term( $id, 'product_cat' );
			$names = $term instanceof WP_Term ? array( $term->name ) : array();
		} else {
			$product = wc_get_product( $id );
			$parent  = $product && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
			if ( $product && $parent && 'publish' === $parent->get_status() ) {
				$names = array( $product->get_name(), shreiber_pick_name( $product ) );
			}
		}
		if ( ! $names ) {
			/* translators: 1: ID, 2: name. */
			return shreiber_agent_refuse( sprintf( __( 'מספר %1$d (%2$s) לא קיים באתר או לא מפורסם.', 'shreiber-theme' ), $id, $item['name'] ) );
		}
		if ( ! in_array( shreiber_agent_name( $item['name'] ), array_map( 'shreiber_agent_name', $names ), true ) ) {
			/* translators: 1: ID, 2: real name, 3: given name. */
			return shreiber_agent_refuse( sprintf( __( 'מספר %1$d באתר הוא "%2$s", ולא "%3$s".', 'shreiber-theme' ), $id, end( $names ), $item['name'] ) );
		}
		$ids[] = $id;
	}
	return array_values( array_unique( $ids ) );
}

/**
 * IDs with their names.
 *
 * @param int[]  $ids  IDs.
 * @param string $type "products" or "categories".
 * @return array<int, array{id: int, name: string}>
 */
function shreiber_agent_named( array $ids, string $type ): array {
	$named = array();
	foreach ( $ids as $id ) {
		if ( 'categories' === $type ) {
			$term = get_term( $id, 'product_cat' );
			$name = $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES ) : '';
		} else {
			$product = wc_get_product( $id );
			$name    = $product ? shreiber_pick_name( $product ) : '';
		}
		$named[] = array(
			'id'   => $id,
			'name' => $name,
		);
	}
	return $named;
}

/**
 * Put the fields that deals and labels share into an item.
 *
 * @param array<string, mixed> $item  Item.
 * @param array<string, mixed> $input Agent's input.
 * @param string[]             $names Names of the color and position fields in the item.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_shared( array $item, array $input, array $names ) {
	foreach ( array( 'products', 'categories' ) as $type ) {
		if ( isset( $input[ $type ] ) ) {
			$ids = shreiber_agent_ids( $input[ $type ], $type );
			if ( is_wp_error( $ids ) ) {
				return $ids;
			}
			$item[ $type ] = $ids;
		}
	}
	foreach ( array(
		'starts' => 'from',
		'ends'   => 'to',
	) as $given => $key ) {
		if ( ! isset( $input[ $given ] ) ) {
			continue;
		}
		$date = date_create_immutable_from_format( '!Y-m-d H:i', $input[ $given ], wp_timezone() );
		if ( '' !== $input[ $given ] && ( ! $date || $date->format( 'Y-m-d H:i' ) !== $input[ $given ] ) ) {
			return shreiber_agent_refuse( __( 'התאריך לא תקין. צריך YYYY-MM-DD HH:MM.', 'shreiber-theme' ) );
		}
		$item[ $key ] = $date ? $date->format( 'Y-m-d\TH:i' ) : '';
	}
	foreach ( $names as $given => $key ) {
		if ( isset( $input[ $given ] ) ) {
			$item[ $key ] = $input[ $given ];
		}
	}
	$item['enabled'] = $input['active'] ?? $item['enabled'] ?? true;
	return $item;
}

/**
 * The deal type and values that an agent's "kind" stands for.
 *
 * @param array<string, mixed> $input Agent's input.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_offer( array $input ) {
	$kind  = $input['kind'] ?? '';
	$needs = array(
		'bundle'        => array( 'quantity', 'total_price' ),
		'gift'          => array( 'buy', 'get', 'get_percent' ),
		'cart-percent'  => array( 'min_cart_total', 'value' ),
		'cart-amount'   => array( 'min_cart_total', 'value' ),
		'cart-shipping' => array( 'min_cart_total' ),
	)[ $kind ] ?? array( 'value' );
	$all   = array( 'quantity', 'total_price', 'buy', 'get', 'get_percent', 'value', 'min_cart_total' );
	$given = array_values( array_intersect( $all, array_keys( $input ) ) );
	if ( '' === $kind ) {
		return $given ? shreiber_agent_refuse( __( 'כדי לשנות את תנאי המבצע צריך לשלוח גם kind.', 'shreiber-theme' ) ) : array();
	}
	if ( array_diff( $needs, $given ) || array_diff( $given, $needs ) ) {
		/* translators: 1: kind, 2: fields. */
		return shreiber_agent_refuse( sprintf( __( 'למבצע מסוג %1$s צריך בדיוק את השדות: %2$s.', 'shreiber-theme' ), $kind, implode( ', ', $needs ) ) );
	}
	if ( in_array( $kind, array( 'percent', 'cart-percent' ), true ) && $input['value'] >= 100 ) {
		return shreiber_agent_refuse( __( 'הנחה באחוזים חייבת להיות קטנה מ-100.', 'shreiber-theme' ) );
	}
	if ( 'cart-amount' === $kind && $input['value'] >= $input['min_cart_total'] ) {
		return shreiber_agent_refuse( __( 'ההנחה חייבת להיות קטנה מסכום הקנייה.', 'shreiber-theme' ) );
	}
	if ( 'bundle' === $kind ) {
		return array(
			'type'  => 'bundle',
			'packs' => array(
				array(
					'qty'   => $input['quantity'],
					'price' => $input['total_price'],
				),
			),
		);
	}
	if ( 'gift' === $kind ) {
		return array(
			'type'    => 'gift',
			'buy'     => $input['buy'],
			'get'     => $input['get'],
			'percent' => $input['get_percent'],
			'source'  => 'same',
		);
	}
	if ( str_starts_with( $kind, 'cart-' ) ) {
		return array(
			'type'   => 'cart',
			'min'    => $input['min_cart_total'],
			'reward' => substr( $kind, 5 ),
			'value'  => $input['value'] ?? 0,
		);
	}
	return array(
		'type'  => 'simple',
		'kind'  => $kind,
		'value' => $input['value'],
	);
}

/**
 * The deal that an input asks for, over the saved one when there is.
 *
 * @param array<string, mixed>      $input Agent's input.
 * @param array<string, mixed>|null $saved Saved deal.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_deal( array $input, ?array $saved ) {
	if ( ! $saved && empty( $input['kind'] ) ) {
		return shreiber_agent_refuse( __( 'אין מבצע בשם הזה. למבצע חדש צריך kind.', 'shreiber-theme' ) );
	}
	$offer = shreiber_agent_offer( $input );
	if ( is_wp_error( $offer ) ) {
		return $offer;
	}
	$item = $offer + (array) $saved + array( 'title' => sanitize_text_field( $input['name'] ) );
	$item = shreiber_agent_shared(
		$item,
		$input,
		array(
			'count_by'       => 'scope',
			'max_times'      => 'limit',
			'coupon'         => 'coupon',
			'label_text'     => 'label',
			'label_color'    => 'color',
			'label_position' => 'label_position',
		)
	);
	if ( is_wp_error( $item ) ) {
		return $item;
	}
	if ( isset( $input['skip_sale'] ) ) {
		$item['skip_sale'] = $input['skip_sale'] ? '1' : '';
	}
	if ( isset( $input['all_products'] ) ) {
		$item['target'] = $input['all_products'] ? 'all' : 'chosen';
	} elseif ( ! empty( $input['products'] ) || ! empty( $input['categories'] ) ) {
		$item['target'] = 'chosen';
	}
	if ( 'all' === ( $item['target'] ?? '' ) && ( ! empty( $input['products'] ) || ! empty( $input['categories'] ) ) ) {
		return shreiber_agent_refuse( __( 'אי אפשר גם "כל המוצרים" וגם רשימת מוצרים.', 'shreiber-theme' ) );
	}
	$deal = shreiber_clean_deals( array( $item ) )[0];
	// A deal may always be switched off. One that is on has to work.
	$problems = $deal['enabled'] ? array_merge( shreiber_deal_warnings( $deal, shreiber_deal_product_ids( $deal ) ), shreiber_agent_price_problems( $deal ) ) : array();
	return $problems ? shreiber_agent_refuse( implode( ' ', $problems ) ) : $deal;
}

/**
 * Prices that would give products for free, or change nothing.
 *
 * @param array<string, mixed> $deal Clean deal.
 * @return string[]
 */
function shreiber_agent_price_problems( array $deal ): array {
	if ( 'simple' !== $deal['type'] || 'percent' === $deal['kind'] ) {
		return array();
	}
	$prices = array();
	foreach ( shreiber_deal_product_ids( $deal ) as $id ) {
		$product = wc_get_product( $id );
		$price   = $product ? (float) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'amount' === $deal['kind'] ? 'min' : 'max' ) : $product->get_price() ) : 0;
		if ( $price > 0 ) {
			$prices[] = $price;
		}
	}
	if ( ! $prices ) {
		return array();
	}
	if ( 'amount' === $deal['kind'] && $deal['value'] >= min( $prices ) ) {
		/* translators: %s: price. */
		return array( sprintf( __( 'ההנחה גדולה מהמחיר של אחד המוצרים (%s), והוא יהיה חינם.', 'shreiber-theme' ), shreiber_shekels( min( $prices ) ) ) );
	}
	if ( 'price' === $deal['kind'] && $deal['value'] >= max( $prices ) ) {
		/* translators: %s: price. */
		return array( sprintf( __( 'המחיר לא נמוך מהמחיר הרגיל (%s), ולכן המבצע לא יחול.', 'shreiber-theme' ), shreiber_shekels( max( $prices ) ) ) );
	}
	return array();
}

/**
 * Other deals that are on for some of the same products: only one of them applies to an item.
 *
 * @param array<string, mixed> $deal Clean deal.
 */
function shreiber_agent_overlap( array $deal ): string {
	$ids   = shreiber_deal_product_ids( $deal );
	$names = array();
	foreach ( shreiber_live_deals() as $other ) {
		if ( $other['id'] !== $deal['id'] && 'cart' !== $other['type'] && ( 'all' === $other['target'] || 'all' === $deal['target'] || array_intersect( $ids, shreiber_deal_product_ids( $other ) ) ) ) {
			$names[] = $other['title'];
		}
	}
	/* translators: %s: names of deals. */
	return $names && 'cart' !== $deal['type'] ? sprintf( __( 'חלק מהמוצרים כבר במבצע אחר: %s. כל פריט מקבל מבצע אחד.', 'shreiber-theme' ), implode( ', ', array_slice( $names, 0, 5 ) ) ) : '';
}

/**
 * What customers get, in a sentence.
 *
 * @param array<string, mixed> $deal Clean deal.
 * @return array<string, mixed>
 */
function shreiber_agent_summary( array $deal ): array {
	return array(
		'offer'    => shreiber_deal_text( $deal ),
		'covers'   => 'all' === $deal['target'] ? __( 'כל המוצרים באתר', 'shreiber-theme' ) : count( shreiber_deal_product_ids( $deal ) ),
		'note'     => $deal['enabled'] ? shreiber_agent_overlap( $deal ) : '',
		'live_now' => shreiber_is_live( $deal ) && ! shreiber_deals_paused(),
	);
}

/**
 * All deals and labels.
 *
 * @return array<string, mixed>
 */
function shreiber_agent_list(): array {
	$row = static fn( array $item ) => array(
		'name'     => $item['title'],
		'active'   => (bool) $item['enabled'],
		'live_now' => shreiber_is_live( $item ),
		'starts'   => str_replace( 'T', ' ', $item['from'] ),
		'ends'     => str_replace( 'T', ' ', $item['to'] ),
	);
	return array(
		'deals'  => array_map(
			static fn( array $deal ) => $row( $deal ) + array(
				'offer'  => shreiber_deal_text( $deal ),
				'covers' => 'all' === $deal['target'] ? __( 'כל המוצרים באתר', 'shreiber-theme' ) : count( shreiber_deal_product_ids( $deal ) ),
			),
			shreiber_deals()
		),
		'labels' => array_map( static fn( array $label ) => $row( $label ) + array( 'rule' => $label['rule'] ), shreiber_label_rules() ),
	);
}

/**
 * One deal, in the fields an agent writes. Every field is there, so it can be compared.
 *
 * @param array<string, mixed> $input Name.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_get_deal( array $input ) {
	$items = shreiber_deals();
	$place = shreiber_agent_find( $items, $input['name'] );
	$empty = array_fill_keys( array_keys( shreiber_agent_deal_fields() ), null );
	if ( is_wp_error( $place ) ) {
		return $place;
	}
	if ( null === $place ) {
		return array( 'exists' => false ) + $empty;
	}
	$deal  = $items[ $place ];
	$offer = array( 'kind' => 'other' );
	if ( 'bundle' === $deal['type'] && 1 === count( $deal['packs'] ) ) {
		$offer = array(
			'kind'        => 'bundle',
			'quantity'    => $deal['packs'][0]['qty'],
			'total_price' => $deal['packs'][0]['price'],
		);
	} elseif ( 'gift' === $deal['type'] && 'same' === $deal['source'] ) {
		$offer = array(
			'kind'        => 'gift',
			'buy'         => $deal['buy'],
			'get'         => $deal['get'],
			'get_percent' => $deal['percent'],
		);
	} elseif ( 'cart' === $deal['type'] && 'gift' !== $deal['reward'] ) {
		$offer = array(
			'kind'           => 'cart-' . $deal['reward'],
			'min_cart_total' => $deal['min'],
			'value'          => 'shipping' === $deal['reward'] ? null : $deal['value'],
		);
	} elseif ( 'simple' === $deal['type'] ) {
		$offer = array(
			'kind'  => $deal['kind'],
			'value' => $deal['value'],
		);
	}
	return array( 'exists' => true ) + $offer + array(
		'all_products'   => 'all' === $deal['target'],
		'count_by'       => $deal['scope'] ?? null,
		'max_times'      => $deal['limit'] ?? null,
		'skip_sale'      => (bool) $deal['skip_sale'],
		'coupon'         => $deal['coupon'],
		'label_text'     => $deal['label'],
		'label_color'    => $deal['color'],
		'label_position' => $deal['label_position'],
	) + shreiber_agent_shown( $deal ) + $empty + array( 'summary' => shreiber_deal_text( $deal ) );
}

/**
 * The fields that deals and labels share, for reading.
 *
 * @param array<string, mixed> $item Deal or label.
 * @return array<string, mixed>
 */
function shreiber_agent_shown( array $item ): array {
	return array(
		'name'       => $item['title'],
		'products'   => shreiber_agent_named( $item['products'], 'products' ),
		'categories' => shreiber_agent_named( $item['categories'], 'categories' ),
		'starts'     => str_replace( 'T', ' ', $item['from'] ),
		'ends'       => str_replace( 'T', ' ', $item['to'] ),
		'active'     => (bool) $item['enabled'],
	);
}

/**
 * One label, in the fields an agent writes.
 *
 * @param array<string, mixed> $input Name.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_get_label( array $input ) {
	$items = shreiber_label_rules();
	$place = shreiber_agent_find( $items, $input['name'] );
	if ( is_wp_error( $place ) ) {
		return $place;
	}
	if ( null === $place ) {
		return array( 'exists' => false ) + array_fill_keys( array_keys( shreiber_agent_label_fields() ), null );
	}
	$label = $items[ $place ];
	return array(
		'exists'         => true,
		'rule'           => $label['rule'],
		'days'           => $label['days'],
		'stock'          => $label['stock'],
		'label_color'    => $label['color'],
		'label_position' => $label['position'],
	) + shreiber_agent_shown( $label );
}

/**
 * Check a deal without saving it.
 *
 * @param array<string, mixed> $input Agent's input.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_check_deal( array $input ) {
	$items = shreiber_deals();
	$place = shreiber_agent_find( $items, $input['name'] );
	$deal  = is_wp_error( $place ) ? $place : shreiber_agent_deal( $input, null === $place ? null : $items[ $place ] );
	if ( is_wp_error( $deal ) ) {
		return array(
			'ok'     => false,
			'reason' => $deal->get_error_message(),
		);
	}
	return array(
		'ok'     => true,
		'action' => null === $place ? 'add' : 'update',
	) + shreiber_agent_summary( $deal );
}

/**
 * Add a deal, or change the saved one of the same name.
 *
 * @param array<string, mixed> $input Agent's input.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_save_deal( array $input ) {
	$items = shreiber_deals();
	$place = shreiber_agent_find( $items, $input['name'] );
	$deal  = is_wp_error( $place ) ? $place : shreiber_agent_deal( $input, null === $place ? null : $items[ $place ] );
	if ( is_wp_error( $deal ) ) {
		return $deal;
	}
	shreiber_agent_put( 'deal', $items, $place, $deal );
	return shreiber_agent_summary( $deal );
}

/**
 * Add a label, or change the saved one of the same text.
 *
 * @param array<string, mixed> $input Agent's input.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_save_label( array $input ) {
	$items = shreiber_label_rules();
	$place = shreiber_agent_find( $items, $input['name'] );
	if ( is_wp_error( $place ) ) {
		return $place;
	}
	if ( null === $place && empty( $input['rule'] ) ) {
		return shreiber_agent_refuse( __( 'אין תווית עם הטקסט הזה. לתווית חדשה צריך rule.', 'shreiber-theme' ) );
	}
	$label = shreiber_agent_shared(
		null === $place ? array( 'title' => sanitize_text_field( $input['name'] ) ) : $items[ $place ],
		$input,
		array(
			'rule'           => 'rule',
			'days'           => 'days',
			'stock'          => 'stock',
			'label_color'    => 'color',
			'label_position' => 'position',
		)
	);
	if ( is_wp_error( $label ) ) {
		return $label;
	}
	$label = shreiber_clean_labels( array( $label ) )[0];
	if ( $label['enabled'] && 'manual' === $label['rule'] && ! $label['products'] && ! $label['categories'] ) {
		return shreiber_agent_refuse( __( 'צריך לבחור מוצרים או קטגוריות לתווית.', 'shreiber-theme' ) );
	}
	$ends = shreiber_time( $label['to'] );
	if ( $label['enabled'] && $ends && ( $ends <= time() || $ends <= (int) shreiber_time( $label['from'] ) ) ) {
		return shreiber_agent_refuse( __( 'תאריך הסיום כבר עבר או מוקדם מההתחלה.', 'shreiber-theme' ) );
	}
	shreiber_agent_put( 'label', $items, $place, $label );
	return array(
		'name'     => $label['title'],
		'live_now' => shreiber_is_live( $label ),
	);
}

/**
 * Save an item in its place, and keep what was there for an undo.
 *
 * @param string                           $what  "deal" or "label".
 * @param array<int, array<string, mixed>> $items Saved items.
 * @param int|null                         $place Place, or null for a new one.
 * @param array<string, mixed>             $item  Clean item.
 */
function shreiber_agent_put( string $what, array $items, ?int $place, array $item ): void {
	$undo = (array) get_option( SHREIBER_AGENT_UNDO, array() );
	$key  = $what . '|' . shreiber_agent_name( $item['title'] );
	unset( $undo[ $key ] );
	$undo[ $key ] = array(
		'before' => null === $place ? null : $items[ $place ],
		'after'  => $item,
	);
	update_option( SHREIBER_AGENT_UNDO, array_slice( $undo, -20, null, true ), false );
	if ( null === $place ) {
		$items[] = $item;
	} else {
		$items[ $place ] = $item;
	}
	shreiber_agent_store( $what, $items );
}

/**
 * Put back what was there before the last change, only while that change is still as it was saved.
 *
 * @param string $what "deal" or "label".
 * @param string $name Name.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_undo( string $what, string $name ) {
	$undo  = (array) get_option( SHREIBER_AGENT_UNDO, array() );
	$key   = $what . '|' . shreiber_agent_name( $name );
	$items = shreiber_agent_items( $what );
	$place = shreiber_agent_find( $items, $name );
	if ( is_wp_error( $place ) ) {
		return $place;
	}
	// phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- Same keys and values, in any order.
	if ( ! isset( $undo[ $key ] ) || null === $place || $undo[ $key ]['after'] != $items[ $place ] ) {
		return shreiber_agent_refuse( __( 'אין מה להחזיר: הפריט השתנה מאז, או שלא שונה מכאן.', 'shreiber-theme' ) );
	}
	$before = $undo[ $key ]['before'];
	if ( null === $before ) {
		unset( $items[ $place ] );
	} else {
		$items[ $place ] = $before;
	}
	unset( $undo[ $key ] );
	update_option( SHREIBER_AGENT_UNDO, $undo, false );
	shreiber_agent_store( $what, array_values( $items ) );
	return array( 'restored' => null === $before ? 'removed' : 'previous' );
}

/**
 * Undo the last change of a deal.
 *
 * @param array<string, mixed> $input Name.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_undo_deal( array $input ) {
	return shreiber_agent_undo( 'deal', $input['name'] );
}

/**
 * Undo the last change of a label.
 *
 * @param array<string, mixed> $input Name.
 * @return array<string, mixed>|WP_Error
 */
function shreiber_agent_undo_label( array $input ) {
	return shreiber_agent_undo( 'label', $input['name'] );
}
