<?php
/**
 * Content of the side cart.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hooks, used by the plugins that change names and prices in the cart.
$shreiber_cart = WC()->cart;
if ( $shreiber_cart->is_empty() ) :
	?>
	<p class="drawer__empty"><?php esc_html_e( 'העגלה ריקה.', 'shreiber-theme' ); ?></p>
	<button class="btn drawer__back" type="button" data-drawer-close><?php esc_html_e( 'חזרה לחנות', 'shreiber-theme' ); ?></button>
	<?php
	return;
endif;
?>
<ul class="drawer__items" role="list" data-token="<?php echo esc_attr( wp_create_nonce( 'woocommerce-cart' ) ); ?>">
	<?php
	foreach ( $shreiber_cart->get_cart() as $shreiber_key => $shreiber_item ) :
		$shreiber_product = apply_filters( 'woocommerce_cart_item_product', $shreiber_item['data'], $shreiber_item, $shreiber_key );
		if ( ! $shreiber_product || ! $shreiber_product->exists() || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $shreiber_item, $shreiber_key ) ) {
			continue;
		}
		$shreiber_name = $shreiber_product->get_name();
		$shreiber_max  = $shreiber_product->get_max_purchase_quantity();
		$shreiber_url  = $shreiber_product->is_visible() ? $shreiber_product->get_permalink( $shreiber_item ) : '';
		?>
		<li class="drawer__item" data-key="<?php echo esc_attr( $shreiber_key ); ?>">
			<?php echo $shreiber_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup. ?>
			<div class="drawer__info">
				<?php if ( $shreiber_url ) : ?>
					<a class="drawer__name" href="<?php echo esc_url( $shreiber_url ); ?>"><?php echo esc_html( $shreiber_name ); ?></a>
				<?php else : ?>
					<span class="drawer__name"><?php echo esc_html( $shreiber_name ); ?></span>
				<?php endif; ?>
				<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $shreiber_item ) ); ?>
				<div class="drawer__row">
					<?php if ( $shreiber_product->is_sold_individually() ) : ?>
						<span></span>
					<?php else : ?>
						<?php /* translators: %s: product name. */ ?>
						<span class="stepper" role="group" aria-label="<?php echo esc_attr( sprintf( __( 'כמות של %s', 'shreiber-theme' ), $shreiber_name ) ); ?>">
							<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'פחות', 'shreiber-theme' ); ?>">−</button>
							<span class="stepper__count" data-count><?php echo esc_html( $shreiber_item['quantity'] ); ?></span>
							<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'עוד', 'shreiber-theme' ); ?>"<?php disabled( $shreiber_max > 0 && $shreiber_item['quantity'] >= $shreiber_max ); ?>>+</button>
						</span>
					<?php endif; ?>
					<span class="drawer__price"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $shreiber_cart->get_product_subtotal( $shreiber_product, $shreiber_item['quantity'] ), $shreiber_item, $shreiber_key ) ); ?></span>
				</div>
			</div>
			<?php /* translators: %s: product name. */ ?>
			<button class="drawer__remove" type="button" data-remove aria-label="<?php echo esc_attr( sprintf( __( 'הסרת %s מהעגלה', 'shreiber-theme' ), $shreiber_name ) ); ?>"><?php shreiber_icon( 'close', 18 ); ?></button>
		</li>
	<?php endforeach; ?>
</ul>
<?php
foreach ( shreiber_cart_deals() as $shreiber_result ) :
	$shreiber_message = shreiber_deal_message( $shreiber_result );
	if ( '' !== $shreiber_message ) :
		?>
		<p class="drawer__offer"><?php echo esc_html( $shreiber_message ); ?> <a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'לבחירה', 'shreiber-theme' ); ?></a></p>
		<?php
	endif;
endforeach;
?>
<div class="drawer__foot">
	<?php if ( wc_coupons_enabled() ) : ?>
		<details class="drawer__coupon">
			<summary><?php esc_html_e( 'יש לך קופון?', 'shreiber-theme' ); ?></summary>
			<form data-coupon>
				<label class="screen-reader-text" for="drawer-coupon"><?php esc_html_e( 'קוד קופון', 'shreiber-theme' ); ?></label>
				<input id="drawer-coupon" type="text" name="code" placeholder="<?php esc_attr_e( 'קוד קופון', 'shreiber-theme' ); ?>" autocomplete="off" required>
				<button type="submit"><?php esc_html_e( 'החלה', 'shreiber-theme' ); ?></button>
			</form>
		</details>
	<?php endif; ?>
	<dl class="drawer__totals">
		<div><dt><?php esc_html_e( 'סכום ביניים', 'shreiber-theme' ); ?></dt><dd><?php echo wp_kses_post( $shreiber_cart->get_cart_subtotal() ); ?></dd></div>
		<?php
		foreach ( $shreiber_cart->get_coupons() as $shreiber_code => $shreiber_coupon ) :
			$shreiber_deal = 'shreiber_deal' === $shreiber_coupon->get_discount_type();
			?>
			<div>
				<dt>
					<?php
					/* translators: %s: coupon code. */
					echo esc_html( $shreiber_deal ? $shreiber_coupon->get_code() : sprintf( __( 'קופון: %s', 'shreiber-theme' ), $shreiber_code ) );
					?>
					<?php if ( ! $shreiber_deal ) : ?>
						<button type="button" data-uncoupon="<?php echo esc_attr( $shreiber_code ); ?>"><?php esc_html_e( 'הסרה', 'shreiber-theme' ); ?></button>
					<?php endif; ?>
				</dt>
				<dd>−<?php echo wp_kses_post( wc_price( $shreiber_cart->get_coupon_discount_amount( $shreiber_code, ! $shreiber_cart->display_prices_including_tax() ) ) ); ?></dd>
			</div>
		<?php endforeach; ?>
		<div class="drawer__sum"><dt><?php esc_html_e( 'סך הכל, לפני משלוח', 'shreiber-theme' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $shreiber_cart->get_cart_contents_total() + ( $shreiber_cart->display_prices_including_tax() ? $shreiber_cart->get_cart_contents_tax() : 0 ) ) ); ?></dd></div>
	</dl>
	<a class="btn drawer__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'מעבר לתשלום מאובטח', 'shreiber-theme' ); ?></a>
	<div class="drawer__links">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'לעמוד העגלה', 'shreiber-theme' ); ?></a>
		<button type="button" data-drawer-close><?php esc_html_e( 'חזרה לחנות', 'shreiber-theme' ); ?></button>
	</div>
</div>
