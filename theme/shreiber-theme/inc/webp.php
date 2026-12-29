<?php
/**
 * Lighter copies (WebP) of the images shown on the site.
 *
 * A copy is made in the background after an image was first shown, and is kept beside the original:
 * photo.jpg.webp. The original stays, and is shown until the copy is ready. Emails, feeds and
 * shared links keep the original.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_WEBP_QUEUE = 'shreiber_webp_queue';
// Ending of the mark beside an image that WebP does not make lighter. It must not be ".webp": LiteSpeed
// Cache shows any file with that ending in place of the image.
const SHREIBER_WEBP_NONE = '.webp-none';

/**
 * Whether the copies are on.
 */
function shreiber_webp_on(): bool {
	return '1' === shreiber_option( 'webp' );
}

/**
 * Point the images of a finished page to their light copies.
 *
 * @param string $html Page.
 */
function shreiber_light_images( string $html ): string {
	if ( ! shreiber_webp_on() ) {
		return $html;
	}
	$uploads = wp_get_upload_dir();
	$base    = $uploads['baseurl'];
	$dir     = $uploads['basedir'];
	$known   = array();
	$missing = array();
	$light   = static function ( array $found ) use ( $base, $dir, &$known, &$missing ): string {
		$url = $found[0];
		if ( ! isset( $known[ $url ] ) ) {
			$known[ $url ] = $url;
			$file          = rawurldecode( substr( $url, strlen( $base ) ) );
			$copy          = $dir . $file . '.webp';
			if ( str_contains( $file, '..' ) ) {
				return $url;
			}
			if ( file_exists( $copy ) && ! filesize( $copy ) ) {
				shreiber_webp_mark( $copy );
			} elseif ( file_exists( $copy ) ) {
				$known[ $url ] = $url . '.webp';
			} elseif ( ! file_exists( $dir . $file . SHREIBER_WEBP_NONE ) ) {
				$missing[] = $file;
			}
		}
		return $known[ $url ];
	};
	$address = '#' . preg_quote( $base, '#' ) . '/[^\s"\'<>?]+?\.(?:jpe?g|png)(?=[\s"\'])#i';
	$changed = preg_replace_callback(
		'#<img\b[^>]*>|\sdata-hover="[^"]*"#i',
		static fn( $tag ) => preg_replace_callback( $address, $light, $tag[0] ) ?? $tag[0],
		$html
	);
	if ( $missing ) {
		shreiber_webp_ask( $missing );
	}
	return $changed ?? $html;
}

/**
 * Ask for copies, made shortly by the site's scheduler.
 *
 * @param string[] $files Paths inside the uploads folder.
 */
function shreiber_webp_ask( array $files ): void {
	$queue = (array) get_option( SHREIBER_WEBP_QUEUE, array() );
	$new   = array_diff( $files, $queue );
	if ( $new && count( $queue ) < 3000 ) {
		update_option( SHREIBER_WEBP_QUEUE, array_merge( $queue, array_values( $new ) ), false );
	}
	if ( ! wp_next_scheduled( 'shreiber_webp_make' ) ) {
		wp_schedule_single_event( time(), 'shreiber_webp_make' );
	}
}

/**
 * Make the waiting copies, up to twenty seconds at a time.
 */
function shreiber_webp_make(): void {
	if ( get_transient( 'shreiber_webp_busy' ) ) {
		return;
	}
	set_transient( 'shreiber_webp_busy', 1, 2 * MINUTE_IN_SECONDS );
	$until = microtime( true ) + 20;
	$dir   = wp_get_upload_dir()['basedir'];
	$done  = array();
	foreach ( (array) get_option( SHREIBER_WEBP_QUEUE, array() ) as $file ) {
		if ( microtime( true ) > $until ) {
			break;
		}
		shreiber_webp_copy( $dir . $file );
		$done[] = $file;
	}
	// Other pages may have asked for more meanwhile.
	wp_cache_delete( SHREIBER_WEBP_QUEUE, 'options' );
	$left = array_values( array_diff( (array) get_option( SHREIBER_WEBP_QUEUE, array() ), $done ) );
	update_option( SHREIBER_WEBP_QUEUE, $left, false );
	delete_transient( 'shreiber_webp_busy' );
	if ( $left ) {
		wp_schedule_single_event( time() + 5, 'shreiber_webp_make' );
	} elseif ( $done && ! get_transient( 'shreiber_webp_purged' ) ) {
		// The saved pages still show the originals.
		set_transient( 'shreiber_webp_purged', 1, 12 * HOUR_IN_SECONDS );
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
	}
}
add_action( 'shreiber_webp_make', 'shreiber_webp_make' );

/**
 * Leave a mark that an image has no light copy, in place of an empty or a heavy one.
 *
 * @param string $copy File of the copy.
 */
function shreiber_webp_mark( string $copy ): void {
	if ( file_exists( $copy ) ) {
		wp_delete_file( $copy );
	}
	file_put_contents( substr( $copy, 0, -5 ) . SHREIBER_WEBP_NONE, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- An empty mark beside the image, without asking for FTP details.
}

/**
 * Replace the empty copies that versions before 1.0.0 left as marks, anywhere in the uploads.
 */
function shreiber_webp_tidy(): void {
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( wp_get_upload_dir()['basedir'], FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
	foreach ( $files as $file ) {
		if ( preg_match( '#\.(?:jpe?g|png)\.webp$#i', $file->getFilename() ) && $file->isFile() && ! $file->getSize() ) {
			shreiber_webp_mark( $file->getPathname() );
		}
	}
	shreiber_purge_cache();
}
add_action( 'shreiber_webp_tidy', 'shreiber_webp_tidy' );

/**
 * Make the light copy of one image. A mark is left when there is no gain.
 *
 * @param string $path Image file.
 */
function shreiber_webp_copy( string $path ): void {
	$copy = $path . '.webp';
	if ( ! is_file( $path ) || file_exists( $copy ) || file_exists( $path . SHREIBER_WEBP_NONE ) || ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		return;
	}
	$size  = (int) filesize( $path );
	$saved = null;
	if ( $size < 4 * MB_IN_BYTES ) {
		$editor = wp_get_image_editor( $path );
		if ( ! is_wp_error( $editor ) ) {
			$editor->set_quality( 82 );
			$saved = $editor->save( $copy, 'image/webp' );
		}
	}
	clearstatcache();
	if ( ! is_array( $saved ) || ! is_file( $copy ) || filesize( $copy ) >= $size * 0.95 ) {
		shreiber_webp_mark( $copy );
	}
}

/**
 * Delete the copy together with its image.
 *
 * @param string $path Image file.
 */
function shreiber_webp_delete( $path ) {
	if ( is_string( $path ) && preg_match( '#\.(jpe?g|png)$#i', $path ) ) {
		foreach ( array( '.webp', SHREIBER_WEBP_NONE ) as $end ) {
			if ( is_file( $path . $end ) ) {
				wp_delete_file_from_directory( $path . $end, wp_get_upload_dir()['basedir'] );
			}
		}
	}
	return $path;
}
add_filter( 'wp_delete_file', 'shreiber_webp_delete' );
