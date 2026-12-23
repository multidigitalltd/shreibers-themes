<?php
/**
 * Page not found.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container not-found">
	<h1><?php esc_html_e( 'העמוד לא נמצא', 'shreiber-theme' ); ?></h1>
	<p><?php esc_html_e( 'ייתכן שהקישור השתנה או שהמוצר כבר לא נמכר. אפשר לחפש למעלה, או להמשיך מכאן:', 'shreiber-theme' ); ?></p>
	<p class="not-found__links">
		<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'לעמוד הבית', 'shreiber-theme' ); ?></a>
		<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
			<a class="btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'לכל המוצרים', 'shreiber-theme' ); ?></a>
		<?php endif; ?>
	</p>
</div>
<?php
get_footer();
