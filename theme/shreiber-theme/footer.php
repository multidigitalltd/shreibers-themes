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
	<div class="container">
		<?php
		wp_nav_menu(
			array(
				'theme_location'       => 'footer',
				'container'            => 'nav',
				'container_aria_label' => __( 'תפריט תחתון', 'shreiber-theme' ),
				'menu_class'           => 'footer-menu',
				'fallback_cb'          => false,
			)
		);
		?>
		<a href="https://m-d.co.il/" rel="noopener"><?php esc_html_e( 'ניהול ותחזוקת אתר: מולטי דיגיטל', 'shreiber-theme' ); ?></a>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
