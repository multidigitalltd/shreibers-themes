<?php
/**
 * "Support and service" box on the WordPress dashboard.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the box.
 */
function shreiber_support_widget(): void {
	wp_add_dashboard_widget( 'shreiber_support', __( 'תמיכה ושירות', 'shreiber-theme' ), 'shreiber_support_widget_content' );
}
add_action( 'wp_dashboard_setup', 'shreiber_support_widget' );

/**
 * Print the box.
 */
function shreiber_support_widget_content(): void {
	$links = array(
		'Facebook'  => 'https://www.facebook.com/multidigitalltd',
		'WhatsApp'  => 'https://www.whatsapp.com/channel/0029VaKs05JInlqRWEMgLn0B',
		'Instagram' => 'https://www.instagram.com/multi_digital_ltd/',
		'YouTube'   => 'https://www.youtube.com/channel/UC1HbeK10vkhrfGvoHnNPrfA',
	);
	?>
	<p>
		<?php esc_html_e( 'האתר שלך מנוהל על ידי', 'shreiber-theme' ); ?>
		<a href="https://m-d.co.il" target="_blank" rel="noopener"><?php esc_html_e( 'מולטי דיגיטל', 'shreiber-theme' ); ?></a>.
	</p>
	<p><a class="button button-primary" href="mailto:service@multidigital.co.il"><?php esc_html_e( 'פנייה לשירות: service@multidigital.co.il', 'shreiber-theme' ); ?></a></p>
	<p>
		<?php esc_html_e( 'טיפים לניהול אתרים:', 'shreiber-theme' ); ?>
		<?php foreach ( $links as $name => $url ) : ?>
			<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>&ensp;
		<?php endforeach; ?>
	</p>
	<?php
}
