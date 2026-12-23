<?php
/**
 * Small output helpers used by the templates.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the site logo: the one set in the control panel, or the logo that ships with the theme.
 *
 * @param bool $light Light version, for dark backgrounds.
 */
function shreiber_logo( bool $light = false ): void {
	$custom = $light ? '' : wp_get_attachment_image_url( absint( shreiber_option( 'logo' ) ), 'full' );
	printf(
		'<a class="logo" href="%s" rel="home"><img src="%s" alt="%s" width="310" height="51"%s></a>',
		esc_url( home_url( '/' ) ),
		esc_url( $custom ? $custom : SHREIBER_URI . '/assets/img/' . ( $light ? 'logo-light.svg' : 'logo.svg' ) ),
		esc_attr( get_bloginfo( 'name' ) ),
		$light ? ' loading="lazy"' : ''
	);
}

/**
 * Print the notice about cookies. It is hidden until the script knows it was not confirmed.
 */
function shreiber_cookie_notice(): void {
	$text = shreiber_option( 'cookies_text' );
	if ( '' === $text ) {
		return;
	}
	$privacy = get_privacy_policy_url();
	?>
	<section class="cookies" aria-label="<?php esc_attr_e( 'הודעה על עוגיות', 'shreiber-theme' ); ?>" data-cookies="<?php echo esc_attr( substr( md5( $text ), 0, 8 ) ); ?>" hidden>
		<p><?php echo esc_html( $text ); ?> <a href="<?php echo esc_url( $privacy ? $privacy : home_url( '/מדיניות-פרטיות/' ) ); ?>"><?php esc_html_e( 'למדיניות הפרטיות', 'shreiber-theme' ); ?></a></p>
		<button type="button"><?php esc_html_e( 'הבנתי', 'shreiber-theme' ); ?></button>
	</section>
	<?php
}

/**
 * Print a post as a card in the magazine.
 *
 * @param WP_Post $post    Post.
 * @param string  $heading Heading tag, h2 or h3.
 */
function shreiber_post_card( WP_Post $post, string $heading = 'h2' ): void {
	$tag = 'h3' === $heading ? 'h3' : 'h2';
	?>
	<li class="post-card">
		<?php echo get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '', 'class' => 'post-card__image', 'sizes' => '(max-width: 767px) 92vw, 400px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- WordPress image markup. ?>
		<div class="post-card__text">
			<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two constants. ?> class="post-card__title"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two constants. ?>>
			<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $post ), 24 ) ); ?></p>
		</div>
	</li>
	<?php
}

/**
 * Complete what pages written by hand often miss: a name for embedded pages, and a scroll area
 * that works with the keyboard around wide tables.
 *
 * @param string $html Content.
 * @return string
 */
function shreiber_finish_content( $html ) {
	if ( ! is_singular( array( 'page', 'post' ) ) || ( class_exists( 'WooCommerce' ) && shreiber_is_wc_flow() ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'iframe' ) ) {
		if ( ! $tags->get_attribute( 'title' ) ) {
			$tags->set_attribute( 'title', get_the_title() );
		}
	}
	$open = '<div class="table-scroll" role="region" tabindex="0" aria-label="' . esc_attr__( 'טבלה', 'shreiber-theme' ) . '">';
	return (string) preg_replace( '#<table\b.*?</table>#s', $open . '$0</div>', $tags->get_updated_html() );
}
add_filter( 'the_content', 'shreiber_finish_content', 99 );
