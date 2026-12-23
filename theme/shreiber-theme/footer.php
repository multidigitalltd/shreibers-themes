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
<?php shreiber_cookie_notice(); ?>
<?php wp_footer(); ?>
</body>
</html>
