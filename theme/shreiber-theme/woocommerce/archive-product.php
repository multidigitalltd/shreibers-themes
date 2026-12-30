<?php
/**
 * Product listings: shop, categories, attributes and product search.
 *
 * @package Shreiber
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

$shreiber_term   = is_product_taxonomy() ? get_queried_object() : null;
$shreiber_groups = shreiber_filter_groups();
$shreiber_facets = shreiber_facets();
$shreiber_action = shreiber_listing_url();
$shreiber_total  = (int) $GLOBALS['wp_query']->found_posts;
$shreiber_page   = max( 1, (int) get_query_var( 'paged' ) );
$shreiber_banner = absint( $shreiber_term ? get_term_meta( $shreiber_term->term_id, 'shreiber_banner', true ) : 0 );
$shreiber_banner = $shreiber_banner ? $shreiber_banner : absint( shreiber_option( 'catalog_image' ) );
$shreiber_order  = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public listing.
$shreiber_low  = isset( $_GET['min_price'] ) && is_scalar( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : '';
$shreiber_high = isset( $_GET['max_price'] ) && is_scalar( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : '';
// phpcs:enable

get_header( 'shop' );
?>
<div class="band">
	<div class="container band__inner">
		<div>
			<?php woocommerce_breadcrumb(); ?>
			<h1 class="band__title"><?php echo esc_html( shreiber_listing_title() ); ?></h1>
		</div>
		<?php shreiber_image( $shreiber_banner, 'band__image', '(max-width: 767px) 50vw, (max-width: 1024px) 40vw, 30vw' ); ?>
	</div>
</div>
<?php
do_action( 'woocommerce_before_main_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
do_action( 'woocommerce_shop_loop_header' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

?>
<div data-listing data-shown="<?php echo esc_attr( str_replace( '#', '%', sprintf( /* translators: %s: number of products. */ __( 'מוצגים # מתוך %s מוצרים', 'shreiber-theme' ), number_format_i18n( $shreiber_total ) ) ) ); ?>">
	<div class="listing-bar">
		<?php shreiber_brand_heading( shreiber_listing_title() ); ?>
		<label class="listing__order">
			<span class="screen-reader-text"><?php esc_html_e( 'מיין לפי', 'shreiber-theme' ); ?></span>
			<select name="orderby" form="filters">
				<option value=""><?php esc_html_e( 'מיין לפי', 'shreiber-theme' ); ?></option>
				<?php
				foreach ( array(
					'price'      => __( 'מהזול ליקר', 'shreiber-theme' ),
					'price-desc' => __( 'מהיקר לזול', 'shreiber-theme' ),
					'date'       => __( 'מהחדש לישן', 'shreiber-theme' ),
					'date-asc'   => __( 'מהישן לחדש', 'shreiber-theme' ),
					'title'      => __( "מא'-ת'", 'shreiber-theme' ),
					'title-desc' => __( "מת'-א'", 'shreiber-theme' ),
				) as $shreiber_key => $shreiber_label ) {
					echo '<option value="' . esc_attr( $shreiber_key ) . '"' . selected( $shreiber_order, $shreiber_key, false ) . '>' . esc_html( $shreiber_label ) . '</option>';
				}
				?>
			</select>
		</label>
	</div>
<?php
// Only on the first page, so that the text belongs to one address.
$shreiber_intro = $shreiber_term ? $shreiber_term->description : '';
if ( is_shop() && ! is_search() && ! shreiber_current_deal() ) {
	$shreiber_intro = (string) get_queried_object()?->description;
}
if ( 1 === $shreiber_page && '' !== trim( $shreiber_intro ) ) {
	echo '<div class="listing-intro">' . wp_kses_post( wc_format_content( $shreiber_intro ) ) . '</div>';
}
?>
<div class="listing">
	<div class="filters">
		<?php if ( $shreiber_groups || $shreiber_facets['max'] > $shreiber_facets['min'] ) : ?>
			<button class="filters__toggle" type="button" aria-expanded="false" aria-controls="filters" data-filters-toggle>
				<?php shreiber_icon( 'filter', 22 ); ?>
				<?php esc_html_e( 'מסנני חיפוש', 'shreiber-theme' ); ?>
			</button>
		<?php endif; ?>
		<form id="filters" class="filters__form" action="<?php echo esc_url( $shreiber_action ); ?>" data-filters>
			<?php if ( is_search() ) : ?>
				<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>">
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>
			<?php if ( is_shop() && shreiber_current_deal() ) : ?>
				<input type="hidden" name="deal" value="<?php echo esc_attr( shreiber_current_deal()['id'] ); ?>">
			<?php endif; ?>
			<?php foreach ( $shreiber_groups as $shreiber_group ) : ?>
				<fieldset class="filters__group">
					<legend><?php echo esc_html( $shreiber_group['label'] ); ?></legend>
					<div class="filters__choices">
						<?php foreach ( $shreiber_group['choices'] as $shreiber_choice ) : ?>
							<label class="check"<?php echo empty( $shreiber_choice['depth'] ) ? '' : ' style="--depth:' . absint( $shreiber_choice['depth'] ) . '"'; ?>>
								<input type="checkbox" name="<?php echo esc_attr( $shreiber_group['name'] ); ?>[]" value="<?php echo esc_attr( $shreiber_choice['value'] ); ?>"<?php checked( $shreiber_choice['checked'] ); ?>>
								<?php if ( '' !== $shreiber_choice['color'] ) : ?>
									<i class="check__color" style="--swatch:<?php echo esc_attr( $shreiber_choice['color'] ); ?>"></i>
								<?php endif; ?>
								<?php echo esc_html( $shreiber_choice['label'] ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<?php if ( $shreiber_facets['max'] > $shreiber_facets['min'] ) : ?>
				<fieldset class="filters__group">
					<legend><?php esc_html_e( 'סינון מחיר', 'shreiber-theme' ); ?></legend>
					<div class="filters__price">
						<label><?php esc_html_e( 'מ־', 'shreiber-theme' ); ?>
							<input type="number" inputmode="numeric" name="min_price" min="0" max="<?php echo absint( $shreiber_facets['max'] ); ?>" value="<?php echo esc_attr( (string) $shreiber_low ); ?>" placeholder="<?php echo absint( $shreiber_facets['min'] ); ?>">
						</label>
						<label><?php esc_html_e( 'עד', 'shreiber-theme' ); ?>
							<input type="number" inputmode="numeric" name="max_price" min="0" value="<?php echo esc_attr( (string) $shreiber_high ); ?>" placeholder="<?php echo absint( $shreiber_facets['max'] ); ?>">
						</label>
						<span aria-hidden="true">₪</span>
					</div>
				</fieldset>
			<?php endif; ?>
			<button class="btn filters__submit" type="submit"><?php esc_html_e( 'הצגת התוצאות', 'shreiber-theme' ); ?></button>
		</form>
	</div>
	<div class="listing__main">
		<div class="screen-reader-text" role="status" data-status>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of products. */
						_n( 'מוצר אחד', '%s מוצרים', $shreiber_total, 'shreiber-theme' ), // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Hebrew writes one in words.
						number_format_i18n( $shreiber_total )
					)
				);
				?>
			</p>
		</div>
		<p class="listing__clear" data-clear>
			<?php if ( shreiber_is_filtered() ) : ?>
				<a href="<?php echo esc_url( is_search() ? get_search_link() . '&post_type=product' : $shreiber_action ); ?>"><?php esc_html_e( 'ניקוי הסינון', 'shreiber-theme' ); ?></a>
			<?php endif; ?>
		</p>
		<?php do_action( 'woocommerce_before_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
		<div data-results>
			<?php if ( have_posts() ) : ?>
				<?php if ( $shreiber_page > 1 ) : ?>
					<p class="listing__start"><a href="<?php echo esc_url( get_pagenum_link( 1 ) ); ?>"><?php esc_html_e( 'לתחילת הרשימה', 'shreiber-theme' ); ?></a></p>
				<?php endif; ?>
				<ul class="products-grid products" role="list" data-grid>
					<?php
					$shreiber_position = 0;
					update_post_thumbnail_cache( $GLOBALS['wp_query'] );
					while ( have_posts() ) {
						the_post();
						do_action( 'woocommerce_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
						$shreiber_item = wc_get_product( get_the_ID() );
						if ( $shreiber_item && $shreiber_item->is_visible() ) {
							++$shreiber_position;
							get_template_part(
								'template-parts/product-card',
								null,
								array(
									'product' => $shreiber_item,
									'eager'   => $shreiber_position < 4,
								)
							);
							shreiber_everxp_banner( $shreiber_position );
						}
					}
					?>
				</ul>
				<div class="listing__more" data-more>
					<?php
					$shreiber_next = get_next_posts_link( __( 'עוד מוצרים', 'shreiber-theme' ) );
					if ( $shreiber_next ) {
						echo str_replace( '<a ', '<a class="btn" data-more-link ', $shreiber_next ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress link markup.
					}
					the_posts_pagination(
						array(
							'mid_size'           => 2,
							'prev_text'          => __( 'הקודם', 'shreiber-theme' ),
							'next_text'          => __( 'הבא', 'shreiber-theme' ),
							'screen_reader_text' => __( 'עמודי המוצרים', 'shreiber-theme' ),
						)
					);
					?>
				</div>
			<?php else : ?>
				<p class="listing__empty">
					<?php echo esc_html( shreiber_is_filtered() ? __( 'אין מוצרים שמתאימים לסינון. אפשר להסיר חלק מהבחירות.', 'shreiber-theme' ) : __( 'לא נמצאו מוצרים.', 'shreiber-theme' ) ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php do_action( 'woocommerce_after_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
	</div>
</div>
</div>
<?php
if ( $shreiber_term && 1 === $shreiber_page ) {
	$shreiber_text = (string) get_term_meta( $shreiber_term->term_id, SHREIBER_TERM_TEXT, true );
	if ( '' !== $shreiber_text ) {
		echo '<div class="listing-text entry">' . wp_kses_post( wpautop( $shreiber_text ) ) . '</div>';
	}
	shreiber_faq( (array) get_term_meta( $shreiber_term->term_id, SHREIBER_TERM_FAQ, true ), __( 'שאלות ותשובות', 'shreiber-theme' ) );
}
do_action( 'woocommerce_after_main_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
do_action( 'woocommerce_sidebar' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
get_footer( 'shop' );
