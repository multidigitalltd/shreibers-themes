<?php
/**
 * Turning pages that were built with Elementor into ordinary WordPress pages.
 *
 * The text, images, links and forms are kept and written as blocks, so the page can be edited
 * in WordPress and Elementor can be removed. Before a page is changed its content is kept, and
 * one press brings it back.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_ELEMENTOR_BACKUP = '_shreiber_before_convert';

/**
 * Pages and posts that Elementor still builds. The homepage is left out: the theme draws it.
 *
 * @return WP_Post[]
 */
function shreiber_elementor_pages(): array {
	$home = (int) get_option( 'page_on_front' );
	return get_posts(
		array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => array( 'publish', 'private', 'draft' ),
			'numberposts' => 100,
			'exclude'     => $home ? array( $home ) : array(),
			'orderby'     => 'title',
			'order'       => 'ASC',
			'meta_key'    => '_elementor_edit_mode', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One admin screen.
			'meta_value'  => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One admin screen.
		)
	);
}

/**
 * Pages that were converted and can be brought back.
 *
 * @return WP_Post[]
 */
function shreiber_converted_pages(): array {
	return get_posts(
		array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => 'any',
			'numberposts' => 100,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'meta_key'    => SHREIBER_ELEMENTOR_BACKUP, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One admin screen.
		)
	);
}

/**
 * One block as WordPress writes it.
 *
 * @param string $name  Block name.
 * @param string $html  Content.
 * @param array  $attrs Attributes.
 */
function shreiber_block( string $name, string $html, array $attrs = array() ): string {
	return get_comment_delimited_block_content( $name, $attrs, "\n{$html}\n" ) . "\n\n";
}

/**
 * Inline HTML without styles, classes and other leftovers of the builder.
 *
 * @param string $html HTML.
 */
function shreiber_plain_inline( string $html ): string {
	$link = array(
		'href'   => true,
		'target' => true,
		'rel'    => true,
	);
	$html = wp_kses(
		$html,
		array(
			'a'      => $link,
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
			'sup'    => array(),
			'sub'    => array(),
		)
	);
	return trim( str_replace( '&nbsp;', ' ', $html ) );
}

/**
 * A heading block. The page's own title is the only first-level heading.
 *
 * @param string $text  Heading.
 * @param int    $level Level.
 */
function shreiber_heading_block( string $text, int $level = 2 ): string {
	$text  = shreiber_plain_inline( str_replace( array( '<br>', '<br />' ), ' ', $text ) );
	$level = min( 4, max( 2, $level ) );
	return '' === $text ? '' : shreiber_block( 'heading', "<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>", 2 === $level ? array() : array( 'level' => $level ) );
}

/**
 * A paragraph block.
 *
 * @param string $text Text.
 */
function shreiber_paragraph_block( string $text ): string {
	$text = shreiber_plain_inline( $text );
	return '' === trim( wp_strip_all_tags( $text ) ) ? '' : shreiber_block( 'paragraph', "<p>{$text}</p>" );
}

/**
 * A list block.
 *
 * @param string[] $items   Items, as inline HTML.
 * @param bool     $ordered Whether it is numbered.
 */
function shreiber_list_block( array $items, bool $ordered = false ): string {
	$items = array_filter( array_map( 'shreiber_plain_inline', $items ) );
	if ( ! $items ) {
		return '';
	}
	$tag  = $ordered ? 'ol' : 'ul';
	$rows = implode( '', array_map( static fn( $item ) => trim( shreiber_block( 'list-item', "<li>{$item}</li>" ) ) . "\n", $items ) );
	return shreiber_block( 'list', "<{$tag} class=\"wp-block-list\">{$rows}</{$tag}>", $ordered ? array( 'ordered' => true ) : array() );
}

/**
 * Rich text as blocks. Parts that are not simple text, such as tables, are kept as HTML.
 *
 * @param string $html HTML of a text widget.
 */
function shreiber_text_blocks( string $html ): string {
	$html = trim( wpautop( $html ) );
	if ( '' === $html ) {
		return '';
	}
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's own names.
	$page  = new DOMDocument();
	$quiet = libxml_use_internal_errors( true );
	$page->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $quiet );
	$root   = $page->getElementsByTagName( 'div' )->item( 0 );
	$inner  = static fn( $node ) => implode( '', array_map( array( $page, 'saveHTML' ), iterator_to_array( $node->childNodes ) ) );
	$blocks = '';
	foreach ( $root ? iterator_to_array( $root->childNodes ) : array() as $node ) {
		$tag    = strtolower( $node->nodeName );
		$nested = $node instanceof DOMElement && ( $node->getElementsByTagName( 'img' )->length || $node->getElementsByTagName( 'iframe' )->length );
		if ( XML_TEXT_NODE === $node->nodeType ) {
			$blocks .= shreiber_paragraph_block( esc_html( $node->textContent ) );
		} elseif ( ! $node instanceof DOMElement ) {
			continue;
		} elseif ( 'p' === $tag && ! $nested ) {
			$blocks .= shreiber_paragraph_block( $inner( $node ) );
		} elseif ( preg_match( '/^h([1-6])$/', $tag, $level ) && ! $nested ) {
			$blocks .= shreiber_heading_block( $inner( $node ), (int) $level[1] );
		} elseif ( in_array( $tag, array( 'ul', 'ol' ), true ) && ! $nested && ! $node->getElementsByTagName( 'ul' )->length && ! $node->getElementsByTagName( 'ol' )->length ) {
			$blocks .= shreiber_list_block( array_map( $inner, array_filter( iterator_to_array( $node->childNodes ), static fn( $item ) => 'li' === $item->nodeName ) ), 'ol' === $tag );
		} else {
			$blocks .= shreiber_block( 'html', trim( wp_kses_post( $page->saveHTML( $node ) ) ) );
		}
	}
	// phpcs:enable
	return $blocks;
}

/**
 * Address of an Elementor link control.
 *
 * @param mixed $link Control value.
 */
function shreiber_control_url( $link ): string {
	return is_array( $link ) && is_string( $link['url'] ?? null ) && ! str_starts_with( $link['url'], '#elementor-action' ) ? esc_url( str_replace( '//dev.shreibers.com', '//shop.shreibers.com', $link['url'] ) ) : '';
}

/**
 * One Elementor widget as blocks.
 *
 * @param array    $widget  Widget data.
 * @param string[] $unknown Kinds of widgets that were not converted; added to.
 */
function shreiber_widget_blocks( array $widget, array &$unknown ): string {
	$type = (string) ( $widget['widgetType'] ?? '' );
	$set  = (array) ( $widget['settings'] ?? array() );
	$text = static fn( $key ) => is_string( $set[ $key ] ?? null ) ? $set[ $key ] : '';
	$url  = shreiber_control_url( $set['link'] ?? null );
	$link = static fn( $words ) => '' !== $url && '' !== trim( $words ) ? '<a href="' . $url . '">' . $words . '</a>' : $words;

	switch ( $type ) {
		case 'heading':
			$size = $text( 'header_size' );
			return preg_match( '/^h([1-6])$/', $size, $level ) || '' === $size ? shreiber_heading_block( $link( $text( 'title' ) ), (int) ( $level[1] ?? 2 ) ) : shreiber_paragraph_block( $link( $text( 'title' ) ) );
		case 'text-editor':
			return shreiber_text_blocks( $text( 'editor' ) );
		case 'image':
			$id  = absint( $set['image']['id'] ?? 0 );
			$src = $id ? wp_get_attachment_image_url( $id, 'large' ) : esc_url( $set['image']['url'] ?? '' );
			if ( ! $src ) {
				return '';
			}
			$alt = esc_attr( $id ? get_post_meta( $id, '_wp_attachment_image_alt', true ) : '' );
			$img = '<img src="' . esc_url( $src ) . '" alt="' . $alt . '"' . ( $id ? ' class="wp-image-' . $id . '"' : '' ) . '/>';
			return shreiber_block(
				'image',
				'<figure class="wp-block-image size-large">' . $link( $img ) . '</figure>',
				array_filter(
					array(
						'id'       => $id,
						'sizeSlug' => 'large',
					)
				)
			);
		case 'icon-list':
			$rows = array();
			foreach ( (array) ( $set['icon_list'] ?? array() ) as $item ) {
				$href   = shreiber_control_url( $item['link'] ?? null );
				$row    = (string) ( $item['text'] ?? '' );
				$rows[] = '' !== $href ? '<a href="' . $href . '">' . $row . '</a>' : $row;
			}
			return shreiber_list_block( $rows );
		case 'icon-box':
		case 'image-box':
			$title = $text( 'title_text' );
			$level = preg_match( '/^h([1-6])$/', '' === $text( 'title_size' ) ? 'h3' : $text( 'title_size' ), $size ) ? max( 3, (int) $size[1] ) : 0;
			return ( $level ? shreiber_heading_block( $link( $title ), $level ) : shreiber_paragraph_block( $link( $title ) ) ) . shreiber_paragraph_block( $text( 'description_text' ) );
		case 'flip-box':
			// Both sides, one under the other: a side seen only by hovering is hidden on a phone.
			$html = '';
			foreach ( array( 'a', 'b' ) as $side ) {
				$title = $text( "title_text_{$side}" );
				$words = $text( "description_text_{$side}" );
				$html .= '' === trim( $title ) ? '' : shreiber_heading_block( $title, 3 );
				$html .= '' === trim( $words ) ? '' : shreiber_paragraph_block( $words );
			}
			$words = esc_html( wp_strip_all_tags( $text( 'button_text' ) ) );
			return $html . ( '' === $words || '' === $url ? '' : shreiber_paragraph_block( $link( $words ) ) );
		case 'google_maps':
			$address = $text( 'address' );
			if ( '' === $address ) {
				return '';
			}
			$words = rawurlencode( $address );
			/* translators: %s: address. */
			$title = sprintf( __( 'מפה: %s', 'shreiber-theme' ), $address );
			// Inside a closed box, so no map is loaded until someone opens it.
			return shreiber_block( 'html', '<details><summary>' . esc_html__( 'הצגת מפה', 'shreiber-theme' ) . '</summary><iframe loading="lazy" src="https://maps.google.com/maps?q=' . $words . '&amp;z=14&amp;output=embed" title="' . esc_attr( $title ) . '"></iframe></details>' );
		case 'button':
			$words = esc_html( wp_strip_all_tags( $text( 'text' ) ) );
			return '' === $words || '' === $url ? '' : shreiber_block( 'buttons', '<div class="wp-block-buttons">' . trim( shreiber_block( 'button', '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . $url . '">' . $words . '</a></div>' ) ) . '</div>' );
		case 'html':
			return '' === trim( $text( 'html' ) ) ? '' : shreiber_block( 'html', trim( $text( 'html' ) ) );
		case 'shortcode':
			return '' === trim( $text( 'shortcode' ) ) ? '' : shreiber_block( 'shortcode', trim( $text( 'shortcode' ) ) );
		case 'form':
			// The form for cancelling an order is the one that asks for its number.
			$labels = implode( ' ', array_map( static fn( $field ) => ( $field['field_label'] ?? '' ) . ' ' . ( $field['placeholder'] ?? '' ), (array) ( $set['form_fields'] ?? array() ) ) );
			return shreiber_block( 'shortcode', '[shreiber_form type="' . ( str_contains( $labels, 'הזמנה' ) ? 'cancel' : 'contact' ) . '"]' );
		case 'loop-grid':
		case 'woocommerce-products':
		case 'jet-listing-grid':
			$unknown[] = $type;
			return shreiber_block( 'shortcode', '[products limit="24" columns="4" paginate="true" on_sale="true"]' );
		case 'divider':
		case 'spacer':
		case 'icon':
		case 'woocommerce-breadcrumb':
		case 'theme-page-title':
			return '';
		default:
			$unknown[] = '' === $type ? 'global' : $type;
			return '';
	}
}

/**
 * Whether an element holds a widget of a kind, at any depth.
 *
 * @param array  $element Element data.
 * @param string $type    Widget kind.
 */
function shreiber_holds_widget( array $element, string $type ): bool {
	if ( ( $element['widgetType'] ?? '' ) === $type ) {
		return true;
	}
	foreach ( (array) ( $element['elements'] ?? array() ) as $child ) {
		if ( shreiber_holds_widget( $child, $type ) ) {
			return true;
		}
	}
	return false;
}

/**
 * A list of Elementor elements as blocks, in the order they appear.
 *
 * @param array    $elements Elements.
 * @param string[] $unknown  Kinds of widgets that were not converted; added to.
 * @param bool     $top      Whether these are the rows of the page, one under the other.
 */
function shreiber_elements_blocks( array $elements, array &$unknown, bool $top = false ): string {
	$group  = static fn( $class_name, $html ) => shreiber_block( 'group', '<div class="wp-block-group ' . $class_name . '">' . trim( $html ) . '</div>', array( 'className' => $class_name ) );
	$maps   = array_filter( $elements, static fn( $element ) => 'widget' !== ( $element['elType'] ?? '' ) && shreiber_holds_widget( $element, 'google_maps' ) );
	$stores = count( $maps ) > 1;
	$html   = '';
	$boxes  = array();
	foreach ( $elements as $element ) {
		if ( 'widget' === ( $element['elType'] ?? '' ) ) {
			$html .= shreiber_widget_blocks( $element, $unknown );
			continue;
		}
		$inside = shreiber_elements_blocks( (array) ( $element['elements'] ?? array() ), $unknown );
		// Boxes that each hold a map are the stores: every one becomes a card. A box that already
		// holds cards is left as it is.
		$boxes[] = $inside;
		$html   .= $stores && '' !== $inside && ! str_contains( $inside, '"store"' ) ? $group( 'store', $inside ) : $inside;
	}
	$filled = array_filter( $boxes );
	// Two or three boxes that stood side by side, and nothing else, stay side by side.
	// The map of a store is not a column: it closes the card of the store.
	if ( ! $stores && count( $boxes ) === count( $elements ) && in_array( count( $filled ), array( 2, 3 ), true ) && ! preg_match( '/<!-- wp:(columns|group)/', $html ) && ! str_contains( $html, '<details' ) && ! $top ) {
		$columns = array_map( static fn( $box ) => trim( shreiber_block( 'column', '<div class="wp-block-column">' . trim( $box ) . '</div>' ) ), $filled );
		return shreiber_block( 'columns', '<div class="wp-block-columns">' . implode( "\n", $columns ) . '</div>' );
	}
	return $stores && str_contains( $html, '"store"' ) && ! str_contains( $html, '"stores"' ) ? $group( 'stores', $html ) : $html;
}

/**
 * New content of a page.
 *
 * @param WP_Post $post Page.
 * @return array{content: string, unknown: string[]}|null Null when the builder's data cannot be read.
 */
function shreiber_converted_content( WP_Post $post ): ?array {
	$unknown = array();
	if ( class_exists( 'WooCommerce' ) ) {
		$own = array(
			'cart'      => 'woocommerce_cart',
			'checkout'  => 'woocommerce_checkout',
			'myaccount' => 'woocommerce_my_account',
		);
		foreach ( $own as $page => $shortcode ) {
			if ( wc_get_page_id( $page ) === $post->ID ) {
				return array(
					'content' => shreiber_block( 'shortcode', "[{$shortcode}]" ),
					'unknown' => array(),
				);
			}
		}
	}
	$data = get_post_meta( $post->ID, '_elementor_data', true );
	$data = is_string( $data ) ? json_decode( $data, true ) : $data;
	if ( ! is_array( $data ) ) {
		return null;
	}
	$content = shreiber_elements_blocks( $data, $unknown, true );
	// The theme prints the title above the content, so a first heading that repeats it is dropped.
	$title = preg_quote( trim( $post->post_title ), '#' );
	if ( '' !== $title ) {
		$content = preg_replace( '#<!-- wp:heading[^>]*-->\s*<h\d[^>]*>\s*' . $title . '\s*</h\d>\s*<!-- /wp:heading -->\s*#u', '', $content, 1 );
	}
	return array(
		'content' => trim( (string) $content ),
		'unknown' => array_values( array_unique( $unknown ) ),
	);
}

/**
 * Convert one page.
 *
 * @param int $id Page.
 * @return array{done: bool, unknown: string[]}
 */
function shreiber_convert_page( int $id ): array {
	$post   = get_post( $id );
	$result = $post && 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) ? shreiber_converted_content( $post ) : null;
	if ( ! $result || '' === $result['content'] ) {
		return array(
			'done'    => false,
			'unknown' => $result['unknown'] ?? array(),
		);
	}
	$backup = array(
		'content'  => $post->post_content,
		'template' => (string) get_post_meta( $id, '_wp_page_template', true ),
	);
	update_post_meta( $id, SHREIBER_ELEMENTOR_BACKUP, wp_slash( $backup ) );
	delete_post_meta( $id, '_elementor_edit_mode' );
	delete_post_meta( $id, '_wp_page_template' );
	$saved = wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( $result['content'] ),
		)
	);
	return array(
		'done'    => (bool) $saved,
		'unknown' => $result['unknown'],
	);
}

/**
 * Bring a page back to Elementor. Elementor's own data was never changed.
 *
 * @param int $id Page.
 */
function shreiber_restore_page( int $id ): bool {
	$backup = get_post_meta( $id, SHREIBER_ELEMENTOR_BACKUP, true );
	if ( ! is_array( $backup ) ) {
		return false;
	}
	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( $backup['content'] ),
		)
	);
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	if ( '' !== $backup['template'] ) {
		update_post_meta( $id, '_wp_page_template', $backup['template'] );
	}
	delete_post_meta( $id, SHREIBER_ELEMENTOR_BACKUP );
	return true;
}

/**
 * What happened to a page, for the report.
 *
 * @param string $name   Page.
 * @param array  $result Answer of shreiber_convert_page().
 */
function shreiber_convert_line( string $name, array $result ): string {
	/* translators: %s: page. */
	$line = sprintf( $result['done'] ? __( '%s: הומר.', 'shreiber-theme' ) : __( '%s: לא הומר, כי לא נמצא בו תוכן מוכר.', 'shreiber-theme' ), $name );
	if ( $result['unknown'] ) {
		/* translators: %s: kinds of Elementor widgets. */
		$line .= ' ' . sprintf( __( 'רכיבים שצריך לבדוק ידנית: %s', 'shreiber-theme' ), implode( ', ', $result['unknown'] ) );
	}
	return $line;
}

/**
 * Convert or restore the chosen pages.
 *
 * Pages may hold scripts, such as the club's form, so only someone who may write them can do it.
 */
function shreiber_handle_convert(): void {
	if ( ! current_user_can( 'edit_others_pages' ) || ! current_user_can( 'unfiltered_html' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'shreiber-theme' ), 403 );
	}
	check_admin_referer( 'shreiber_convert' );
	$ids   = isset( $_POST['pages'] ) ? array_slice( array_map( 'absint', (array) $_POST['pages'] ), 0, 200 ) : array();
	$lines = array();
	foreach ( $ids as $id ) {
		$name = get_the_title( $id );
		if ( isset( $_POST['restore'] ) ) {
			/* translators: %s: page. */
			$lines[] = sprintf( shreiber_restore_page( $id ) ? __( '%s: הוחזר ל-Elementor.', 'shreiber-theme' ) : __( '%s: לא הוחזר.', 'shreiber-theme' ), $name );
			continue;
		}
		$result  = shreiber_convert_page( $id );
		$lines[] = shreiber_convert_line( $name, $result );
	}
	set_transient( 'shreiber_convert_' . get_current_user_id(), $lines, 5 * MINUTE_IN_SECONDS );
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
	wp_safe_redirect( admin_url( 'admin.php?page=shreiber-move' ) );
	exit;
}
add_action( 'admin_post_shreiber_convert', 'shreiber_handle_convert' );
