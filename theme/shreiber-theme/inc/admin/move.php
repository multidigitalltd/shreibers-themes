<?php
/**
 * Screen for moving from the previous site: pages to convert, plugins and what is left to do.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * What to do with each plugin of the previous site, by its folder.
 *
 * "off": the theme does the same. "check": can be switched off after what is written. A plugin
 * that is not listed stays, or is not known to the theme.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function shreiber_plugin_plan(): array {
	$pages  = __( 'רק אחרי שכל העמודים הומרו', 'shreiber-theme' );
	$stores = get_option( SHREIBER_STORES_DONE ) ? 'off' : 'check';
	return array(
		'elementor'                                      => array( 'check', $pages ),
		'elementor-pro'                                  => array( 'check', $pages ),
		'jet-engine'                                     => array( $stores, __( 'אחרי ייבוא כל התכנים: חנויות, ערים ושדות', 'shreiber-theme' ) ),
		'wc-pickup-store'                                => array( $stores, __( 'אחרי ייבוא כל התכנים. הסניפים במסך "חנויות ואיסוף", ובחירת הסניף בקופה בתבנית', 'shreiber-theme' ) ),
		'jet-smart-filters'                              => array( 'off', __( 'הסינון בתבנית', 'shreiber-theme' ) ),
		'jet-tabs'                                       => array( 'off', __( 'הלשוניות בתבנית', 'shreiber-theme' ) ),
		'jet-woo-product-gallery'                        => array( 'off', __( 'גלריית המוצר בתבנית', 'shreiber-theme' ) ),
		'ajax-search-for-woocommerce-premium'            => array( 'off', __( 'החיפוש בתבנית', 'shreiber-theme' ) ),
		'ajax-search-for-woocommerce'                    => array( 'off', __( 'החיפוש בתבנית', 'shreiber-theme' ) ),
		'woo-discount-rules'                             => array( 'check', __( 'אחרי ייבוא המבצעים והשוואת מחירים', 'shreiber-theme' ) ),
		'woo-discount-rules-pro'                         => array( 'check', __( 'אחרי ייבוא המבצעים והשוואת מחירים', 'shreiber-theme' ) ),
		'yikes-inc-easy-custom-woocommerce-product-tabs' => array( 'check', __( 'אחרי ייבוא טבלאות המידות', 'shreiber-theme' ) ),
		'side-cart-woocommerce'                          => array( 'off', __( 'עגלת הצד בתבנית', 'shreiber-theme' ) ),
		'woocommerce-side-cart-premium'                  => array( 'off', __( 'עגלת הצד בתבנית', 'shreiber-theme' ) ),
		'woo-variation-swatches'                         => array( 'off', __( 'בחירת מידה וצבע בתבנית', 'shreiber-theme' ) ),
		'catch-infinite-scroll'                          => array( 'off', __( 'טעינת עוד מוצרים בתבנית', 'shreiber-theme' ) ),
		'creame-whatsapp-me'                             => array( 'off', __( 'קישורי הקשר בתבנית', 'shreiber-theme' ) ),
		'code-snippets'                                  => array( 'check', __( 'כשאין קודים פעילים שלא מוכרים לתבנית', 'shreiber-theme' ) ),
		'atr-street-by-city-israel-1.0.1'                => array( 'off', __( 'הצעות לעיר ולרחוב בתבנית', 'shreiber-theme' ) ),
		'atr-street-by-city-israel'                      => array( 'off', __( 'הצעות לעיר ולרחוב בתבנית', 'shreiber-theme' ) ),
		'woo-checkout-field-editor-pro'                  => array( 'check', __( 'אותם שדות, באותם שמות, קיימים בתבנית. לכבות ולבדוק הזמנה עם Priority והמשלוחים', 'shreiber-theme' ) ),
		'wps-hide-login'                                 => array( 'off', __( 'כתובת הכניסה בתבנית: הגדרות, כללי', 'shreiber-theme' ) ),
	);
}

/**
 * Active plugins with the plan for each.
 *
 * @return array<int, array{name: string, plan: string, note: string}>
 */
function shreiber_plugin_report(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$plan = shreiber_plugin_plan();
	$rows = array();
	foreach ( get_plugins() as $file => $plugin ) {
		if ( is_plugin_active( $file ) ) {
			$known  = $plan[ dirname( $file ) ] ?? array( 'keep', '' );
			$rows[] = array(
				'name' => $plugin['Name'],
				'plan' => $known[0],
				'note' => $known[1],
			);
		}
	}
	$order = array( 'off', 'check', 'keep' );
	usort( $rows, static fn( $a, $b ) => array_search( $a['plan'], $order, true ) <=> array_search( $b['plan'], $order, true ) );
	return $rows;
}

/**
 * Where addresses of the development site are left, and how many records in each place.
 *
 * @return array<string, int>
 */
function shreiber_dev_links(): array {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( 'dev.shreibers.com' ) . '%';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Counts for one admin screen, always fresh.
	return array_filter(
		array(
			__( 'תוכן של עמודים, מוצרים ותפריטים', 'shreiber-theme' ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s", $like ) ),
			__( 'שדות של עמודים, מוצרים ותפריטים', 'shreiber-theme' ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s", $like ) ),
			__( 'שדות של קטגוריות', 'shreiber-theme' ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->termmeta} WHERE meta_value LIKE %s", $like ) ),
			__( 'הגדרות', 'shreiber-theme' )           => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_value LIKE %s", $wpdb->esc_like( '_transient' ) . '%', $like ) ),
		)
	);
	// phpcs:enable
}

/**
 * Things to finish before going live.
 *
 * @return array<string, bool> Task, and whether it is done.
 */
function shreiber_move_tasks(): array {
	$snippets = shreiber_active_snippets();
	$tasks    = array(
		__( 'יש תפריט ראשי ותפריט תחתון', 'shreiber-theme' ) => has_nav_menu( 'primary' ) && has_nav_menu( 'footer' ) && shreiber_menus_imported(),
		__( 'עמוד הבית הוגדר', 'shreiber-theme' )          => (bool) shreiber_home_sections(),
		__( 'כל עמודי Elementor הומרו', 'shreiber-theme' ) => ! shreiber_elementor_pages(),
		__( 'החנויות וסניפי האיסוף יובאו', 'shreiber-theme' ) => (bool) get_option( SHREIBER_STORES_DONE ),
		__( 'אין קודים ישנים פעילים', 'shreiber-theme' )   => ! $snippets['replaced'] && ! $snippets['unknown'],
		__( 'אין כתובות של dev.shreibers.com', 'shreiber-theme' ) => ! shreiber_dev_links(),
		__( 'הוגדר עמוד מדיניות פרטיות', 'shreiber-theme' ) => '' !== get_privacy_policy_url(),
		__( 'האתר פתוח לגוגל', 'shreiber-theme' )          => '1' === (string) get_option( 'blog_public' ),
		__( 'שגיאות PHP לא מוצגות למבקרים', 'shreiber-theme' ) => ! ( WP_DEBUG && WP_DEBUG_DISPLAY ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$tasks[ __( 'הוגדר עמוד תקנון לקופה', 'shreiber-theme' ) ] = wc_terms_and_conditions_page_id() > 0;
		$tasks[ __( 'האתר פתוח לקניות', 'shreiber-theme' ) ]       = ! shreiber_is_closed();
	}
	return $tasks;
}

/**
 * Add the screen.
 */
function shreiber_move_menu(): void {
	add_submenu_page( 'shreiber', __( 'מעבר מהאתר הקודם', 'shreiber-theme' ), __( 'מעבר מהאתר הקודם', 'shreiber-theme' ), 'manage_options', 'shreiber-move', 'shreiber_move_page' );
}
add_action( 'admin_menu', 'shreiber_move_menu', 90 );

/**
 * Print a list of pages with a button.
 *
 * @param WP_Post[] $pages  Pages.
 * @param string    $button Name of the button, and what it does.
 * @param string    $label  Text of the button.
 */
function shreiber_move_pages( array $pages, string $button, string $label ): void {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="shreiber_convert">
		<?php wp_nonce_field( 'shreiber_convert' ); ?>
		<ul>
			<?php foreach ( $pages as $page ) : ?>
				<li>
					<label><input type="checkbox" name="pages[]" value="<?php echo absint( $page->ID ); ?>"> <?php echo esc_html( $page->post_title ); ?></label>
					<a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'צפייה', 'shreiber-theme' ); ?><span class="screen-reader-text"> <?php echo esc_html( $page->post_title ); ?> <?php esc_html_e( '(חלון חדש)', 'shreiber-theme' ); ?></span></a>
				</li>
			<?php endforeach; ?>
		</ul>
		<button class="button button-primary" name="<?php echo esc_attr( $button ); ?>" value="1"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/**
 * Print the screen.
 */
function shreiber_move_page(): void {
	$key    = 'shreiber_convert_' . get_current_user_id();
	$lines  = (array) get_transient( $key );
	$pages  = shreiber_elementor_pages();
	$done   = shreiber_converted_pages();
	$dev    = shreiber_dev_links();
	$titles = array(
		'off'   => __( 'אפשר לכבות', 'shreiber-theme' ),
		'check' => __( 'לכבות אחרי בדיקה', 'shreiber-theme' ),
		'keep'  => __( 'נשאר', 'shreiber-theme' ),
	);
	delete_transient( $key );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'מעבר מהאתר הקודם', 'shreiber-theme' ); ?></h1>
		<?php if ( array_filter( $lines ) ) : ?>
			<div class="notice notice-info"><ul><?php foreach ( $lines as $line ) : ?>
				<li><?php echo esc_html( $line ); ?></li>
			<?php endforeach; ?></ul></div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'ייבוא כל התכנים', 'shreiber-theme' ); ?></h2>
		<p><?php esc_html_e( 'תפריטים, עמוד הבית, טקסטים ותמונות של הקטגוריות, טבלאות מידות, תוויות, מבצעים וכל עמודי Elementor, חנויות וסניפי איסוף. מוסיף רק מה שחסר, ולכן אפשר להפעיל שוב. עשוי להימשך כמה דקות.', 'shreiber-theme' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shreiber_import_all">
			<?php wp_nonce_field( 'shreiber_import_all' ); ?>
			<button class="button button-primary button-hero"><?php esc_html_e( 'ייבוא כל התכנים', 'shreiber-theme' ); ?></button>
		</form>

		<h2><?php esc_html_e( 'מה נשאר לפני העלייה לאוויר', 'shreiber-theme' ); ?></h2>
		<ul>
			<?php foreach ( shreiber_move_tasks() as $task => $ok ) : ?>
				<li><?php echo $ok ? '✔ ' : '✖ '; ?><?php echo esc_html( $task ); ?><?php echo $ok ? '' : ' <strong>(' . esc_html__( 'לטיפול', 'shreiber-theme' ) . ')</strong>'; ?></li>
			<?php endforeach; ?>
		</ul>

		<h2><?php esc_html_e( 'עמודים שבנויים ב-Elementor', 'shreiber-theme' ); ?></h2>
		<?php if ( $pages ) : ?>
			<p><?php esc_html_e( 'ההמרה שומרת את הטקסטים, התמונות, הקישורים והטפסים, וכותבת אותם בעורך של וורדפרס. התוכן הקודם נשמר, ואפשר להחזיר אותו.', 'shreiber-theme' ); ?></p>
			<?php shreiber_move_pages( $pages, 'convert', __( 'המרת העמודים שסומנו', 'shreiber-theme' ) ); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'אין עמודים כאלה.', 'shreiber-theme' ); ?></p>
		<?php endif; ?>
		<?php if ( $done ) : ?>
			<h3><?php esc_html_e( 'עמודים שהומרו', 'shreiber-theme' ); ?></h3>
			<?php shreiber_move_pages( $done, 'restore', __( 'החזרת העמודים שסומנו ל-Elementor', 'shreiber-theme' ) ); ?>
		<?php endif; ?>

		<h2><?php esc_html_e( 'תוספים פעילים', 'shreiber-theme' ); ?></h2>
		<p><?php esc_html_e( 'מכבים תוסף אחד בכל פעם, בודקים את האתר, ורק אחרי תקופת בדיקה מוחקים.', 'shreiber-theme' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'תוסף', 'shreiber-theme' ); ?></th><th scope="col"><?php esc_html_e( 'החלטה', 'shreiber-theme' ); ?></th><th scope="col"><?php esc_html_e( 'הערה', 'shreiber-theme' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( shreiber_plugin_report() as $row ) : ?>
					<tr><th scope="row"><?php echo esc_html( $row['name'] ); ?></th><td><?php echo esc_html( $titles[ $row['plan'] ] ); ?></td><td><?php echo esc_html( $row['note'] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $dev ) : ?>
			<h2><?php esc_html_e( 'כתובות של אתר הפיתוח', 'shreiber-theme' ); ?></h2>
			<ul>
				<?php foreach ( $dev as $place => $count ) : ?>
					<li><?php echo esc_html( $place . ': ' . number_format_i18n( $count ) ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><?php esc_html_e( 'מתקנים בפקודה אחת בשרת, אחרי גיבוי. הפקודה כתובה במסמך העלייה לאוויר.', 'shreiber-theme' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
