<?php
/**
 * Page not found.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1><?php esc_html_e( 'העמוד לא נמצא', 'shreiber-theme' ); ?></h1>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'חזרה לעמוד הבית', 'shreiber-theme' ); ?></a></p>
</div>
<?php
get_footer();
