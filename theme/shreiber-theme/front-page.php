<?php
/**
 * Homepage, built from the sections of the control panel.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
$shreiber_title = shreiber_option( 'home_title' );
?>
<h1 class="screen-reader-text"><?php echo esc_html( '' !== $shreiber_title ? $shreiber_title : get_bloginfo( 'name' ) ); ?></h1>
<?php
shreiber_render_home();
get_footer();
