<?php
/**
 * Site footer.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="site-footer">
	<div class="container site-footer__inner">
		<?php
		shreiber_logo( true );
		shreiber_footer_menu();
		shreiber_contact_form();
		?>
	</div>
	<div class="credit">
		<a href="https://m-d.co.il/?utm_shreibers" target="_blank" rel="noopener">
			<img src="<?php echo esc_url( SHREIBER_URI . '/assets/img/credit.webp' ); ?>" alt="<?php esc_attr_e( 'ניהול ותחזוקת אתר: מולטי דיגיטל (נפתח בחלון חדש)', 'shreiber-theme' ); ?>" width="120" height="53" loading="lazy">
		</a>
	</div>
</footer>
<aside aria-label="<?php esc_attr_e( 'כפתורים צפים', 'shreiber-theme' ); ?>">
<?php if ( shreiber_has_side_cart_button() ) : ?>
	<a class="float float--cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open-cart>
		<?php shreiber_icon( 'trolley', 27 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'פתיחת העגלה, מוצרים בעגלה:', 'shreiber-theme' ); ?></span>
		<span class="float__count" data-cart-count="<?php echo esc_url( rest_url( 'wc/store/v1/cart' ) ); ?>" data-zero>0</span>
	</a>
<?php endif; ?>
<?php if ( '' !== shreiber_whatsapp_url() ) : ?>
	<a class="float float--whatsapp" href="<?php echo esc_url( shreiber_whatsapp_url() ); ?>" target="_blank" rel="noopener">
		<?php shreiber_icon( 'whatsapp', 42 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'וואטסאפ (נפתח בחלון חדש)', 'shreiber-theme' ); ?></span>
	</a>
<?php endif; ?>
</aside>
<?php shreiber_cookie_notice(); ?>
<?php wp_footer(); ?>
</body>
</html>
