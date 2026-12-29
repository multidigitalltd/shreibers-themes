<?php
/**
 * The main menu (mega menu) and the footer menu, both built from WordPress menus.
 *
 * In the main menu, a second-level item with an image becomes a picture tile, and one
 * without an image goes into the list of links. The image of a top-level item is the
 * pattern on its title card. One set of markup serves desktop and mobile.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_MENU_IMAGE = '_shreiber_image';
const SHREIBER_MENU_TITLE = '_shreiber_panel_title';

/**
 * Items of a menu location, each with its own children in ->children.
 *
 * @param string $location Menu location.
 * @return array<int, object>
 */
function shreiber_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();
	$items     = empty( $locations[ $location ] ) ? array() : wp_get_nav_menu_items( $locations[ $location ] );
	$by_parent = array();
	$images    = array();
	foreach ( $items ? $items : array() as $item ) {
		$by_parent[ (int) $item->menu_item_parent ][] = $item;
		$images[]                                     = absint( get_post_meta( $item->ID, SHREIBER_MENU_IMAGE, true ) );
	}
	// Load all the images in one query instead of two per image.
	_prime_post_caches( array_filter( $images ), false );
	$build = static function ( int $parent_id ) use ( &$build, $by_parent ): array {
		$branch = $by_parent[ $parent_id ] ?? array();
		foreach ( $branch as $item ) {
			$item->children = $build( (int) $item->ID );
		}
		return $branch;
	};
	return $build( 0 );
}

/**
 * Print the link of a menu item, marked when it is the current page.
 *
 * @param object $item       Menu item.
 * @param string $class_name CSS class.
 */
function shreiber_menu_link( object $item, string $class_name ): void {
	$queried = get_queried_object();
	$current = ( $queried instanceof WP_Term && 'taxonomy' === $item->type && (int) $item->object_id === $queried->term_id )
		|| ( $queried instanceof WP_Post && 'post_type' === $item->type && (int) $item->object_id === $queried->ID );
	printf(
		'<a class="%s" href="%s"%s%s>%s</a>',
		esc_attr( $class_name ),
		esc_url( $item->url ),
		$current ? ' aria-current="page"' : '',
		'_blank' === $item->target ? ' target="_blank" rel="noopener"' : '',
		esc_html( $item->title )
	);
}

/**
 * Print the button that opens a submenu.
 *
 * @param object $item       Menu item.
 * @param string $class_name CSS class.
 */
function shreiber_menu_toggle( object $item, string $class_name ): void {
	/* translators: %s: menu item name. */
	$label = sprintf( __( 'תת תפריט: %s', 'shreiber-theme' ), $item->title );
	printf(
		'<button type="button" class="%s" aria-expanded="false" aria-controls="sub-%d" aria-label="%s" data-nav-toggle>',
		esc_attr( $class_name ),
		absint( $item->ID ),
		esc_attr( $label )
	);
	shreiber_icon( 'arrow', 18 );
	echo '</button>';
}

/**
 * Print the list of text links of a panel, with their own submenus.
 *
 * @param array<int, object> $links Second-level items.
 */
function shreiber_menu_links( array $links ): void {
	echo '<ul class="nav-links">';
	foreach ( $links as $link ) {
		echo '<li class="nav-links__item">';
		shreiber_menu_link( $link, 'nav-links__link' );
		if ( $link->children ) {
			shreiber_menu_toggle( $link, 'nav-links__toggle' );
			printf( '<ul class="nav-sub" id="sub-%d">', absint( $link->ID ) );
			foreach ( $link->children as $child ) {
				echo '<li>';
				shreiber_menu_link( $child, 'nav-sub__link' );
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Print the panel of a top-level item: title card, links and picture tiles.
 *
 * @param object $item Top-level item.
 */
function shreiber_menu_panel( object $item ): void {
	$title = (string) get_post_meta( $item->ID, SHREIBER_MENU_TITLE, true );
	$image = absint( get_post_meta( $item->ID, SHREIBER_MENU_IMAGE, true ) );
	$links = array();
	$tiles = array();
	foreach ( $item->children as $child ) {
		$child->image_id = absint( get_post_meta( $child->ID, SHREIBER_MENU_IMAGE, true ) );
		if ( $child->image_id ) {
			$tiles[] = $child;
		} else {
			$links[] = $child;
		}
	}
	?>
	<div class="nav-panel" id="sub-<?php echo absint( $item->ID ); ?>">
		<div class="container nav-panel__inner">
			<a class="nav-card" href="<?php echo esc_url( $item->url ); ?>" tabindex="-1" aria-hidden="true">
				<span class="nav-card__title"><?php echo esc_html( '' !== $title ? $title : $item->title ); ?></span>
				<?php
				if ( $image ) {
					echo wp_get_attachment_image(
						$image,
						'medium',
						false,
						array(
							'class'   => 'nav-card__image',
							'alt'     => '',
							'sizes'   => '200px',
							'loading' => 'lazy',
						)
					);
				}
				?>
			</a>
			<?php
			if ( $links ) {
				shreiber_menu_links( $links );
			}
			if ( $tiles ) :
				?>
				<ul class="nav-tiles">
					<?php foreach ( $tiles as $tile ) : ?>
						<li>
							<a class="nav-tile" href="<?php echo esc_url( $tile->url ); ?>">
								<span class="nav-tile__frame">
									<?php
									echo wp_get_attachment_image(
										$tile->image_id,
										'medium',
										false,
										array(
											'class'   => 'nav-tile__image',
											'alt'     => '',
											'sizes'   => '200px',
											'loading' => 'lazy',
										)
									);
									?>
								</span>
								<span class="nav-tile__title"><?php echo esc_html( $tile->title ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Print the main menu.
 */
function shreiber_primary_menu(): void {
	$items = shreiber_menu_tree( 'primary' );
	if ( ! $items ) {
		return;
	}
	?>
	<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'תפריט ראשי', 'shreiber-theme' ); ?>">
		<ul class="nav-top">
			<?php foreach ( $items as $item ) : ?>
				<li class="nav-top__item">
					<?php
					shreiber_menu_link( $item, 'nav-top__link' );
					if ( $item->children ) {
						shreiber_menu_toggle( $item, 'nav-top__toggle' );
						shreiber_menu_panel( $item );
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}

/**
 * Print the footer menu: each top-level item is a column heading.
 */
function shreiber_footer_menu(): void {
	$items = shreiber_menu_tree( 'footer' );
	if ( ! $items ) {
		return;
	}
	?>
	<nav class="footer-nav" aria-label="<?php esc_attr_e( 'תפריט תחתון', 'shreiber-theme' ); ?>">
		<?php foreach ( $items as $item ) : ?>
			<div class="footer-nav__group">
				<h2 class="footer-nav__title"><?php echo esc_html( $item->title ); ?></h2>
				<ul class="footer-nav__list">
					<?php foreach ( $item->children as $child ) : ?>
						<li><?php shreiber_menu_link( $child, 'footer-nav__link' ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</nav>
	<?php
}
