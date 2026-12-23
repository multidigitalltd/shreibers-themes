<?php
/**
 * Homepage section: category tiles.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['items'] ) {
	return;
}
?>
<section class="section container">
	<?php shreiber_section_heading( $args['title'] ); ?>
	<ul class="tiles" role="list">
		<?php foreach ( $args['items'] as $shreiber_tile ) : ?>
			<li>
				<a class="tile" href="<?php echo esc_url( shreiber_url( $shreiber_tile['url'] ) ); ?>">
					<?php
					shreiber_image( $shreiber_tile['pattern'], 'tile__pattern', '(max-width: 767px) 50vw, 421px' );
					shreiber_image( $shreiber_tile['image'], 'tile__image', '(max-width: 767px) 30vw, 260px' );
					?>
					<span class="tile__title"><?php echo esc_html( $shreiber_tile['title'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
