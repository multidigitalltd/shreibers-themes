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
		__( 'שיחת וואטסאפ', 'shreiber-theme' ) => array( 'https://wa.me/97239612501', 'dashicons-whatsapp', '03-9612501' ),
		__( 'מייל לשירות', 'shreiber-theme' )  => array( 'mailto:service@multidigital.co.il', 'dashicons-email-alt', 'service@multidigital.co.il' ),
	);
	$tips  = array(
		__( 'ערוץ הוואטסאפ', 'shreiber-theme' ) => 'https://www.whatsapp.com/channel/0029VaKs05JInlqRWEMgLn0B',
		'YouTube'                               => 'https://www.youtube.com/channel/UC1HbeK10vkhrfGvoHnNPrfA',
	);
	?>
	<style>
		.shr-help__ways { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin: 14px 0; }
		.shr-help__way { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1px solid #dcdcde; border-radius: 10px; color: #1d2327; text-decoration: none; }
		.shr-help__way:hover, .shr-help__way:focus { border-color: #284835; background: #f3f8ea; color: #1d2327; }
		.shr-help__way .dashicons { flex: none; width: 36px; height: 36px; border-radius: 50%; background: #284835; color: #fff; font-size: 20px; line-height: 36px; text-align: center; }
		.shr-help__way:first-child .dashicons { background: #128c4a; }
		.shr-help__way strong, .shr-help__way bdi { display: block; }
		.shr-help__way bdi { color: #50575e; font-size: 12px; overflow-wrap: anywhere; }
		.shr-help__tips { margin: 0; padding-top: 12px; border-top: 1px solid #f0f0f1; color: #50575e; }
		.shr-help__tips a { margin-inline-start: 10px; }
	</style>
	<div class="shr-help">
		<p>
			<?php esc_html_e( 'האתר מנוהל על ידי', 'shreiber-theme' ); ?>
			<a href="https://m-d.co.il" target="_blank" rel="noopener"><?php esc_html_e( 'מולטי דיגיטל', 'shreiber-theme' ); ?></a>. <?php esc_html_e( 'צריכים עזרה? אנחנו כאן.', 'shreiber-theme' ); ?>
		</p>
		<div class="shr-help__ways">
			<?php foreach ( $links as $name => $way ) : ?>
				<a class="shr-help__way" href="<?php echo esc_url( $way[0] ); ?>" target="_blank" rel="noopener">
					<span class="dashicons <?php echo esc_attr( $way[1] ); ?>" aria-hidden="true"></span>
					<span><strong><?php echo esc_html( $name ); ?></strong><bdi dir="ltr"><?php echo esc_html( $way[2] ); ?></bdi></span>
				</a>
			<?php endforeach; ?>
		</div>
		<p class="shr-help__tips">
			<?php esc_html_e( 'טיפים לניהול האתר:', 'shreiber-theme' ); ?>
			<?php foreach ( $tips as $name => $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</p>
	</div>
	<?php
}
