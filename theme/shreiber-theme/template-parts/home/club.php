<?php
/**
 * Homepage section: customer club.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;
$shreiber_accent = (string) ( $args['accent'] ?? '' );
?>
<section class="section container section--club">
	<div class="club-box">
		<div class="club-box__intro">
			<img class="club-box__mark" src="<?php echo esc_url( SHREIBER_URI . '/assets/img/club-mark.webp' ); ?>" alt="" width="94" height="94" loading="lazy">
			<h2 class="club-box__title"><?php echo wp_kses_post( shreiber_accent( $args['title'], $shreiber_accent ) ); ?></h2>
			<p class="club-box__text"><?php echo nl2br( esc_html( $args['text'] ) ); ?></p>
		</div>
		<div class="club-box__gains">
			<?php if ( $args['items'] ) : ?>
				<ul class="club-box__list" role="list">
					<?php foreach ( $args['items'] as $shreiber_index => $shreiber_item ) : ?>
						<li<?php echo $shreiber_index ? ' data-enter="zoom"' : ''; ?>>
							<strong class="club-box__value" dir="ltr"><?php echo wp_kses_post( shreiber_club_value( $shreiber_item['value'] ) ); ?></strong>
							<?php echo wp_kses_post( shreiber_accent( $shreiber_item['title'], '*' ) ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( '' !== $args['note'] ) : ?>
				<p class="club-box__note"><?php echo wp_kses_post( shreiber_accent( $args['note'], $shreiber_accent ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $args['url'] && '' !== $args['button'] ) : ?>
			<a class="club-box__button bob" data-enter="up" href="<?php echo esc_url( shreiber_url( $args['url'] ) ); ?>">
				<?php
				echo esc_html( $args['button'] );
				shreiber_icon( 'back', 26 );
				?>
			</a>
		<?php endif; ?>
	</div>
</section>
