<?php
/**
 * Homepage section: customer club.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="section container club-box">
	<div class="club-box__intro">
		<h2 class="club-box__title"><?php echo esc_html( $args['title'] ); ?></h2>
		<p><?php echo nl2br( esc_html( $args['text'] ) ); ?></p>
	</div>
	<?php if ( $args['items'] ) : ?>
		<ul class="club-box__list" role="list">
			<?php foreach ( $args['items'] as $shreiber_item ) : ?>
				<li><strong class="club-box__value"><?php echo esc_html( $shreiber_item['value'] ); ?></strong> <?php echo esc_html( $shreiber_item['title'] ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<div class="club-box__action">
		<p><?php echo esc_html( $args['note'] ); ?></p>
		<?php if ( '' !== $args['url'] && '' !== $args['button'] ) : ?>
			<a class="btn" href="<?php echo esc_url( shreiber_url( $args['url'] ) ); ?>"><?php echo esc_html( $args['button'] ); ?></a>
		<?php endif; ?>
	</div>
</section>
