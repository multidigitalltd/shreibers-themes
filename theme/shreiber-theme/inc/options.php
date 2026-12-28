<?php
/**
 * Site settings: the fields of the control panel, their defaults, cleaning and reading.
 *
 * Functions shreiber_header_fields(), shreiber_shop_fields() and shreiber_section_types() are the
 * single definition of every field. The control panel is drawn from them, and saved values are cleaned by them.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_OPTIONS = 'shreiber_options';
const SHREIBER_HOME    = 'shreiber_home';

// Raised when an imported homepage needs new details from inc/data/home.json.
const SHREIBER_HOME_VERSION = 3;

// Shop managers may use the theme's screens too, not only administrators.
const SHREIBER_PANEL_CAP = 'manage_woocommerce';

/**
 * Header and contact fields. Defaults come from the site as it was before this theme.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_header_fields(): array {
	return array(
		'topbar_text'       => array(
			'type'    => 'text',
			'label'   => __( 'פס הודעה עליון', 'shreiber-theme' ),
			'help'    => __( 'ריק = הפס לא מוצג.', 'shreiber-theme' ),
			'default' => __( 'משלוח חינם החל מ 399 ₪', 'shreiber-theme' ),
		),
		'topbar_url'        => array(
			'type'  => 'url',
			'label' => __( 'קישור לפס ההודעה', 'shreiber-theme' ),
		),
		'logo'              => array(
			'type'  => 'image',
			'label' => __( 'לוגו', 'shreiber-theme' ),
			'help'  => __( 'ריק = הלוגו הקיים של שרייבר.', 'shreiber-theme' ),
		),
		'phone'             => array(
			'type'    => 'text',
			'label'   => __( 'טלפון', 'shreiber-theme' ),
			'default' => '077-9971997',
		),
		'whatsapp'          => array(
			'type'  => 'text',
			'label' => __( 'מספר לכפתור הוואטסאפ', 'shreiber-theme' ),
			'help'  => __( 'ריק = הכפתור לא מוצג. כל עוד התוסף Joinchat פעיל, מוצג הכפתור שלו.', 'shreiber-theme' ),
		),
		'whatsapp_text'     => array(
			'type'  => 'text',
			'label' => __( 'הודעה מוכנה בוואטסאפ', 'shreiber-theme' ),
			'help'  => __( 'הטקסט שהלקוח שולח. {URL} יוחלף בכתובת העמוד.', 'shreiber-theme' ),
		),
		'club_text'         => array(
			'type'    => 'text',
			'label'   => __( 'כפתור המועדון', 'shreiber-theme' ),
			'default' => __( 'התחברות/הרשמה למועדון', 'shreiber-theme' ),
		),
		'club_url'          => array(
			'type'    => 'url',
			'label'   => __( 'קישור כפתור המועדון', 'shreiber-theme' ),
			'help'    => __( 'בשימוש רק כשחלון ההתחברות של SimplyClub לא פעיל.', 'shreiber-theme' ),
			'default' => '/simplyclub/',
		),
		'contact_recipient' => array(
			'type'  => 'email',
			'label' => __( 'מייל לקבלת פניות מטופס יצירת הקשר', 'shreiber-theme' ),
			'help'  => __( 'ריק = מייל המנהל של האתר.', 'shreiber-theme' ),
		),
		'home_title'        => array(
			'type'  => 'text',
			'label' => __( 'כותרת ראשית של עמוד הבית, לגוגל ולקוראי מסך', 'shreiber-theme' ),
			'help'  => __( 'לא מוצגת על המסך. ריק = שם האתר.', 'shreiber-theme' ),
		),
		'fast_scripts'      => array(
			'type'    => 'checkbox',
			'label'   => __( 'העמוד מוצג לפני הסקריפטים של התוספים', 'shreiber-theme' ),
			'help'    => __( 'הם נטענים בתנועה, בנגיעה או בגלילה הראשונה, ולכל המאוחר אחרי 5 שניות. לא חל על הסל, התשלום והחשבון. אם תוסף מפסיק לעבוד, אפשר לבטל.', 'shreiber-theme' ),
			'default' => '1',
		),
		'webp'              => array(
			'type'    => 'checkbox',
			'label'   => __( 'תמונות קלות (WebP)', 'shreiber-theme' ),
			'help'    => __( 'לכל תמונה שמוצגת באתר נוצר ברקע עותק קל, לצד המקור. המקור לא משתנה.', 'shreiber-theme' ),
			'default' => '1',
		),
		'cookies_text'      => array(
			'type'    => 'text',
			'label'   => __( 'הודעת עוגיות', 'shreiber-theme' ),
			'help'    => __( 'ריק = לא מוצגת. ההודעה מופיעה שוב לכולם כשהנוסח משתנה.', 'shreiber-theme' ),
			'default' => __( 'האתר משתמש בעוגיות לצורך תפעול, מדידה והתאמת תוכן.', 'shreiber-theme' ),
		),
	);
}

/**
 * Shop settings: catalog, product page and delivery.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_shop_fields(): array {
	return array(
		'catalog_image'  => array(
			'type'  => 'image',
			'label' => __( 'תמונה בראש עמודי הקטגוריות', 'shreiber-theme' ),
			'help'  => __( 'מוצגת בצד שמאל של הפס הירוק. לקטגוריה עם תמונה משלה תוצג התמונה שלה.', 'shreiber-theme' ),
		),
		'everxp'         => array(
			'type'    => 'checkbox',
			'label'   => __( 'באנר EverXP אחרי המוצר הרביעי בקטגוריה', 'shreiber-theme' ),
			'default' => '1',
		),
		'hide_pickup'    => array(
			'type'    => 'checkbox',
			'label'   => __( 'להסתיר איסוף מסניף כשיש משלוח חינם', 'shreiber-theme' ),
			'help'    => __( 'בלי הסימון, הלקוח יכול לבחור בין משלוח חינם לאיסוף מסניף.', 'shreiber-theme' ),
			'default' => '1',
		),
		'flashy_element' => array(
			'type'    => 'text',
			'label'   => __( 'מספר אלמנט הביקורות של Flashy בעמוד מוצר', 'shreiber-theme' ),
			'help'    => __( 'ריק = הביקורות לא מוצגות.', 'shreiber-theme' ),
			'default' => '663',
		),
		'product_faq'    => array(
			'type'    => 'list',
			'label'   => __( 'שאלות נפוצות בעמוד מוצר', 'shreiber-theme' ),
			'add'     => __( 'הוספת שאלה', 'shreiber-theme' ),
			'fields'  => shreiber_faq_fields(),
			'default' => (array) wp_json_file_decode( SHREIBER_DIR . '/inc/data/faq.json', array( 'associative' => true ) ),
		),
	);
}

/**
 * Fields of one question and answer.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_faq_fields(): array {
	return array(
		'title' => array(
			'type'  => 'text',
			'label' => __( 'שאלה', 'shreiber-theme' ),
		),
		'text'  => array(
			'type'  => 'html',
			'label' => __( 'תשובה', 'shreiber-theme' ),
		),
	);
}

/**
 * Every field kept in the main option.
 *
 * @return array<string, array<string, mixed>>
 */
function shreiber_option_fields(): array {
	return shreiber_header_fields() + shreiber_shop_fields() + ( class_exists( 'WooCommerce' ) ? shreiber_checkout_fields() + shreiber_closure_fields() : array() );
}

/**
 * Homepage section types and their fields.
 *
 * @return array<string, array{label: string, fields: array<string, array<string, mixed>>}>
 */
function shreiber_section_types(): array {
	$title = array(
		'type'  => 'text',
		'label' => __( 'כותרת', 'shreiber-theme' ),
	);
	$url   = array(
		'type'  => 'url',
		'label' => __( 'קישור', 'shreiber-theme' ),
	);
	$image = array(
		'type'  => 'image',
		'label' => __( 'תמונה', 'shreiber-theme' ),
	);
	$alt   = array(
		'type'  => 'text',
		'label' => __( 'תיאור התמונה', 'shreiber-theme' ),
		'help'  => __( 'הטקסט שכתוב על התמונה, או מה רואים בה. חשוב לנגישות ולגוגל.', 'shreiber-theme' ),
	);

	return array(
		'hero'     => array(
			'label'  => __( 'באנר ראשי', 'shreiber-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'באנרים', 'shreiber-theme' ),
					'add'    => __( 'הוספת באנר', 'shreiber-theme' ),
					'fields' => array(
						'image'        => array_merge(
							$image,
							array(
								'label' => __( 'תמונה למחשב', 'shreiber-theme' ),
								'help'  => __( 'מומלץ 1920×765 פיקסלים.', 'shreiber-theme' ),
							)
						),
						'image_mobile' => array_merge(
							$image,
							array(
								'label' => __( 'תמונה לנייד', 'shreiber-theme' ),
								'help'  => __( 'לא חובה. מומלץ 800×800 פיקסלים.', 'shreiber-theme' ),
							)
						),
						'alt'          => $alt,
						'url'          => $url,
						'from'         => array(
							'type'  => 'datetime',
							'label' => __( 'להציג מתאריך', 'shreiber-theme' ),
						),
						'to'           => array(
							'type'  => 'datetime',
							'label' => __( 'להציג עד תאריך', 'shreiber-theme' ),
						),
					),
				),
			),
		),
		'tiles'    => array(
			'label'  => __( 'אריחי קטגוריות', 'shreiber-theme' ),
			'fields' => array(
				'title' => $title,
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'אריחים', 'shreiber-theme' ),
					'add'    => __( 'הוספת אריח', 'shreiber-theme' ),
					'fields' => array(
						'title'   => $title,
						'url'     => $url,
						'image'   => array_merge( $image, array( 'label' => __( 'תמונת מוצר (רקע שקוף)', 'shreiber-theme' ) ) ),
						'pattern' => array_merge( $image, array( 'label' => __( 'דוגמת רקע', 'shreiber-theme' ) ) ),
						'size'    => array(
							'type'    => 'number',
							'label'   => __( 'רוחב תמונת המוצר (באחוזים מהאריח)', 'shreiber-theme' ),
							'default' => 45,
							'min'     => 10,
							'max'     => 100,
						),
					),
				),
			),
		),
		'products' => array(
			'label'  => __( 'מוצרים', 'shreiber-theme' ),
			'fields' => array(
				'title'    => $title,
				'url'      => array_merge( $url, array( 'label' => __( 'קישור לכל המוצרים', 'shreiber-theme' ) ) ),
				'source'   => array(
					'type'    => 'select',
					'label'   => __( 'אילו מוצרים להציג', 'shreiber-theme' ),
					'options' => array(
						'category' => __( 'מקטגוריה', 'shreiber-theme' ),
						'sale'     => __( 'מוצרים במחיר מבצע', 'shreiber-theme' ),
						'new'      => __( 'המוצרים החדשים ביותר', 'shreiber-theme' ),
					),
				),
				'category' => array(
					'type'  => 'category',
					'label' => __( 'קטגוריה', 'shreiber-theme' ),
					'when'  => array( 'source' => array( 'category' ) ),
				),
				'order'    => array(
					'type'    => 'select',
					'label'   => __( 'סדר המוצרים', 'shreiber-theme' ),
					'options' => array(
						'menu'   => __( 'לפי הסדר בחנות', 'shreiber-theme' ),
						'random' => __( 'אקראי, מתחלף מדי פעם', 'shreiber-theme' ),
					),
					'when'    => array( 'source' => array( 'category' ) ),
				),
				'count'    => array(
					'type'    => 'number',
					'label'   => __( 'כמה מוצרים', 'shreiber-theme' ),
					'default' => 10,
					'min'     => 1,
					'max'     => 20,
				),
				'layout'   => array(
					'type'    => 'select',
					'label'   => __( 'תצוגה', 'shreiber-theme' ),
					'options' => array(
						'row'  => __( 'שורה אחת עם גלילה', 'shreiber-theme' ),
						'grid' => __( 'כמה שורות', 'shreiber-theme' ),
					),
				),
			),
		),
		'feature'  => array(
			'label'  => __( 'תמונה וטקסט', 'shreiber-theme' ),
			'fields' => array(
				'title'   => $title,
				'text'    => array(
					'type'  => 'textarea',
					'label' => __( 'טקסט', 'shreiber-theme' ),
				),
				'url'     => $url,
				'image'   => array_merge( $image, array( 'label' => __( 'תמונה גדולה', 'shreiber-theme' ) ) ),
				'product' => array_merge( $image, array( 'label' => __( 'תמונת מוצר (רקע שקוף)', 'shreiber-theme' ) ) ),
				'slides'  => array(
					'type'   => 'list',
					'label'  => __( 'תמונות מוצר נוספות', 'shreiber-theme' ),
					'add'    => __( 'הוספת תמונת מוצר', 'shreiber-theme' ),
					'help'   => __( 'עם תמונה נוספת אחת לפחות מופיעים חצים למעבר בין התמונות.', 'shreiber-theme' ),
					'fields' => array(
						'image' => $image,
						'title' => array_merge( $title, array( 'label' => __( 'שם המוצר', 'shreiber-theme' ) ) ),
						'url'   => $url,
					),
				),
				'pattern' => array_merge( $image, array( 'label' => __( 'דוגמת רקע', 'shreiber-theme' ) ) ),
			),
		),
		'lookbook' => array(
			'label'  => __( 'תמונות עם נקודות מוצר', 'shreiber-theme' ),
			'fields' => array(
				'title' => $title,
				'url'   => $url,
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'תמונות', 'shreiber-theme' ),
					'add'    => __( 'הוספת תמונה', 'shreiber-theme' ),
					'fields' => array(
						'image' => $image,
						'alt'   => $alt,
						'spots' => array(
							'type'  => 'spots',
							'label' => __( 'נקודות מוצר', 'shreiber-theme' ),
							'help'  => __( 'לחיצה על התמונה מוסיפה נקודה. אפשר לגרור נקודה למקום אחר.', 'shreiber-theme' ),
							'image' => 'image',
						),
					),
				),
			),
		),
		'club'     => array(
			'label'  => __( 'מועדון לקוחות', 'shreiber-theme' ),
			'fields' => array(
				'title'  => $title,
				'accent' => array(
					'type'    => 'text',
					'label'   => __( 'מילים בצבע ירוק', 'shreiber-theme' ),
					'help'    => __( 'מילים מהכותרת ומהשורה שמתחת להטבות, עם פסיק ביניהן.', 'shreiber-theme' ),
					'default' => 'בלעדיות, בלעדיים',
				),
				'text'   => array(
					'type'  => 'textarea',
					'label' => __( 'טקסט', 'shreiber-theme' ),
				),
				'items'  => array(
					'type'   => 'list',
					'label'  => __( 'הטבות', 'shreiber-theme' ),
					'add'    => __( 'הוספת הטבה', 'shreiber-theme' ),
					'fields' => array(
						'value' => array(
							'type'  => 'text',
							'label' => __( 'מספר (לדוגמה 3%)', 'shreiber-theme' ),
						),
						'title' => array_merge( $title, array( 'label' => __( 'תיאור', 'shreiber-theme' ) ) ),
					),
				),
				'note'   => array(
					'type'  => 'text',
					'label' => __( 'שורה מתחת להטבות', 'shreiber-theme' ),
				),
				'button' => array(
					'type'  => 'text',
					'label' => __( 'טקסט הכפתור', 'shreiber-theme' ),
				),
				'url'    => $url,
			),
		),
		'mosaic'   => array(
			'label'  => __( 'יתרונות ותמונות', 'shreiber-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'משבצות', 'shreiber-theme' ),
					'add'    => __( 'הוספת משבצת', 'shreiber-theme' ),
					'help'   => __( 'משבצת עם תמונה מציגה אותה. משבצת בלי תמונה מציגה את הכותרת על רקע ירוק.', 'shreiber-theme' ),
					'fields' => array(
						'title'  => $title,
						'script' => array(
							'type'  => 'text',
							'label' => __( 'כיתוב רקע בכתב יד (באנגלית)', 'shreiber-theme' ),
						),
						'image'  => $image,
						'extra'  => array(
							'type'    => 'select',
							'label'   => __( 'קישוט', 'shreiber-theme' ),
							'options' => array(
								'none'        => __( 'בלי', 'shreiber-theme' ),
								'heart'       => __( 'לב', 'shreiber-theme' ),
								'ring-top'    => __( 'עיגול בפינה העליונה', 'shreiber-theme' ),
								'ring-bottom' => __( 'עיגול בפינה התחתונה', 'shreiber-theme' ),
								'frame'       => __( 'מסגרת ירוקה', 'shreiber-theme' ),
							),
						),
						'url'    => $url,
					),
				),
			),
		),
	);
}

/**
 * One option as saved, or its default.
 *
 * @param string $key Option key.
 * @return mixed
 */
function shreiber_option_value( string $key ) {
	static $fields = null;
	$saved         = (array) get_option( SHREIBER_OPTIONS, array() );
	if ( isset( $saved[ $key ] ) ) {
		return $saved[ $key ];
	}
	$fields ??= shreiber_option_fields();
	return $fields[ $key ]['default'] ?? '';
}

/**
 * One text option.
 *
 * @param string $key Option key.
 */
function shreiber_option( string $key ): string {
	return (string) shreiber_option_value( $key );
}

/**
 * Saved homepage sections, in order.
 *
 * @return array<int, array<string, mixed>>
 */
function shreiber_home_sections(): array {
	return array_values( array_filter( (array) get_option( SHREIBER_HOME, array() ), 'is_array' ) );
}

/**
 * Clean submitted values against their field definitions. Unknown keys are dropped.
 *
 * @param array<string, mixed>                $data   Submitted values, unslashed.
 * @param array<string, array<string, mixed>> $fields Field definitions.
 * @return array<string, mixed>
 */
function shreiber_clean_fields( array $data, array $fields ): array {
	$clean = array();
	foreach ( $fields as $key => $field ) {
		$clean[ $key ] = shreiber_clean_value( $data[ $key ] ?? $field['default'] ?? '', $field );
	}
	return $clean;
}

/**
 * Clean one value by its field type.
 *
 * @param mixed                $value Submitted value.
 * @param array<string, mixed> $field Field definition.
 * @return mixed
 */
function shreiber_clean_value( $value, array $field ) {
	if ( in_array( $field['type'], array( 'list', 'spots' ), true ) ) {
		$rows  = array_slice( array_filter( (array) $value, 'is_array' ), 0, 40 );
		$clean = array();
		foreach ( $rows as $row ) {
			if ( 'list' === $field['type'] ) {
				$clean[] = shreiber_clean_fields( $row, $field['fields'] );
				continue;
			}
			$spot = array( 'product' => absint( $row['product'] ?? 0 ) );
			// mx and my: the place in the frame on a phone, for an image that is cropped there.
			foreach ( array( 'x', 'y', 'mx', 'my' ) as $axis ) {
				if ( isset( $row[ $axis ] ) || 'x' === $axis || 'y' === $axis ) {
					$spot[ $axis ] = round( min( 100, max( 0, (float) ( $row[ $axis ] ?? 0 ) ) ), 1 );
				}
			}
			$clean[] = $spot;
		}
		return $clean;
	}

	if ( in_array( $field['type'], array( 'products', 'categories' ), true ) ) {
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', array_filter( (array) $value, 'is_scalar' ) ) ) ) ), 0, 2000 );
	}

	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	switch ( $field['type'] ) {
		case 'image':
		case 'category':
			return absint( $value );
		case 'number':
			return min( $field['max'], max( $field['min'], absint( $value ) ) );
		case 'select':
			return isset( $field['options'][ $value ] ) ? $value : array_key_first( $field['options'] );
		case 'email':
			return sanitize_email( $value );
		case 'url':
			return shreiber_clean_url( $value );
		case 'money':
			return round( min( 1000000, max( 0, (float) str_replace( ',', '.', $value ) ) ), 2 );
		case 'color':
			$color = sanitize_hex_color( $value );
			return $color && 7 === strlen( $color ) ? strtolower( $color ) : $field['default'];
		case 'datetime':
			return preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $value ) && false !== date_create( $value ) ? $value : '';
		case 'checkbox':
			return in_array( $value, array( '1', 'true' ), true ) ? '1' : '';
		case 'html':
			return wp_kses_post( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

/**
 * Clean a link. Links to this site are stored without the domain, so they stay right on
 * staging and live, and a link copied from the development site cannot reach customers.
 *
 * @param string $url Submitted link.
 */
function shreiber_clean_url( string $url ): string {
	// Text that is not a link, such as a search that was never picked from the list.
	if ( ! preg_match( '~^(/|#|https?://|tel:|mailto:)~i', $url ) ) {
		return '';
	}
	$url   = esc_url_raw( $url, array( 'http', 'https', 'tel', 'mailto' ) );
	$parts = wp_parse_url( $url );
	$own   = array( wp_parse_url( home_url(), PHP_URL_HOST ), 'shop.shreibers.com', 'dev.shreibers.com' );
	if ( ! $parts || ! isset( $parts['host'] ) || ! in_array( strtolower( $parts['host'] ), $own, true ) ) {
		return $url;
	}
	return ( $parts['path'] ?? '/' )
		. ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' )
		. ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
}

/**
 * Full address of a stored link.
 *
 * @param string $url Stored link.
 */
function shreiber_url( string $url ): string {
	return str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? home_url( $url ) : $url;
}

/**
 * Phone number as a tel: link target, in international form for Israeli numbers.
 */
function shreiber_phone_href(): string {
	$digits = preg_replace( '/[^0-9+]/', '', shreiber_option( 'phone' ) );
	return '' === $digits ? '' : 'tel:' . preg_replace( '/^0/', '+972', $digits );
}

/**
 * Link of the WhatsApp button, or nothing when it is not set or the Joinchat plugin shows its own.
 */
function shreiber_whatsapp_url(): string {
	$digits = preg_replace( '/^0/', '972', preg_replace( '/\D/', '', shreiber_option( 'whatsapp' ) ) );
	if ( '' === $digits || defined( 'JOINCHAT_VERSION' ) ) {
		return '';
	}
	$text = str_replace( '{URL}', home_url( strtok( add_query_arg( array() ), '?' ) ), shreiber_option( 'whatsapp_text' ) );
	return 'https://wa.me/' . $digits . ( '' === $text ? '' : '?text=' . rawurlencode( $text ) );
}
