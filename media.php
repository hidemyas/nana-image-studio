<?php
/**
 * Attachment sessions, local crops and authenticated media changes.
 *
 * @package Nana_Image_Studio
 */

namespace YusufKaragoz\NanaStudio;

defined( 'ABSPATH' ) || exit;

/**
 * Build a user-specific upload transient name.
 *
 * @param int $id Attachment ID.
 */
function ticket( $id ) {
	return 'nana_studio_upload_' . get_current_user_id() . '_' . $id . '_' . md5( wp_get_session_token() );
}

// Only direct uploads in a logged-in browser can open a studio session.
add_action(
	'add_attachment',
	static function ( $id ) {
		$async = 'async-upload.php' === basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
		$rest  = defined( 'REST_REQUEST' ) && REST_REQUEST && preg_match( '#^/wp/v2/media/?$#', $GLOBALS['wp']->query_vars['rest_route'] ?? '' );
		if ( ( $async || $rest ) && wp_get_session_token() && current_user_can( 'upload_files' )
		&& isset( TYPES[ get_post_mime_type( $id ) ] ) && (int) get_post_field( 'post_author', $id ) === get_current_user_id() ) {
			set_transient( ticket( $id ), 'new', 30 * MINUTE_IN_SECONDS );
		}
	}
);

/**
 * Sign an image digest for the current session.
 *
 * @param string $session Session token.
 * @param string $digest Image digest.
 */
function signature( $session, $digest ) {
	return hash_hmac( 'sha256', $session . ':' . $digest, wp_salt( 'auth' ) );
}

/**
 * Produce a signed local crop without storing an attachment.
 *
 * @param string $file Verified image path.
 * @param string $session Session token.
 */
function crop_preview( $file, $session ) {
	$size              = wp_getimagesize( $file );
	[ $x, $y, $w, $h ] = array_map(
		static function ( $key ) {
			return filter_var( field( $key ), FILTER_VALIDATE_INT );
		},
		array( 'x', 'y', 'width', 'height' )
	);
	if ( ! $size || false === $x || false === $y || min( $x, $y ) < 0 || $w < 1 || $h < 1
		|| $x + $w > $size[0] || $y + $h > $size[1] || $size[0] * $size[1] > 20000000 ) {
		fail( __( 'Check the crop area and source dimensions (20 MP maximum).', 'nana-image-studio' ) );
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) || is_wp_error( $editor->crop( $x, $y, $w, $h ) ) ) {
		fail( __( 'WordPress could not crop this image.', 'nana-image-studio' ) );
	}
	$path = get_temp_dir() . wp_generate_uuid4() . '.' . TYPES[ $size['mime'] ];
	try {
		$saved = $editor->save( $path );
		$bytes = is_wp_error( $saved ) ? false : file_get_contents( $saved['path'] );
	} finally {
		if ( is_array( $saved ?? null ) && isset( $saved['path'] ) && $saved['path'] !== $path ) {
			wp_delete_file( $saved['path'] );
		}
		if ( file_exists( $path ) ) {
			wp_delete_file( $path );
		}
	}
	$info = $bytes ? getimagesizefromstring( $bytes ) : false;
	if ( ! $info || ! isset( TYPES[ $info['mime'] ] ) || $info[0] !== $w || $info[1] !== $h ) {
		fail( __( 'Could not create the crop preview.', 'nana-image-studio' ) );
	}
	wp_send_json_success(
		array(
			'images' => array(
				array(
					'url'       => 'data:' . $info['mime'] . ';base64,' . base64_encode( $bytes ),
					'signature' => signature( $session, hash( 'sha256', $bytes ) ),
					'size'      => $w . ' × ' . $h,
					'local'     => true,
				),
			),
		)
	);
}

/**
 * Authorize an attachment operation and process its result.
 *
 * @param string $op Requested operation.
 */
function media_action( $op ) {
	$id = absint( field( 'id' ) );
	// Each library edit has a separate ticket; opening another tab never invalidates an upload.
	if ( ! $id || ! current_user_can( 'upload_files' ) || 'attachment' !== get_post_type( $id )
		|| ! current_user_can( 'edit_post', $id ) || 'trash' === get_post_status( $id )
		|| ! isset( TYPES[ get_post_mime_type( $id ) ] ) ) {
		fail( __( 'You cannot edit this image.', 'nana-image-studio' ), 403 );
	}
	$library = 'library' === $op;
	$name    = ticket( $id );
	if ( ! $library && 'open' !== $op ) {
		$name .= '_' . hash( 'sha256', field( 'session' ) );
	}
	$state = $library ? null : get_transient( $name );
	if ( ! $library && ! $state ) {
		fail( __( 'Session expired.', 'nana-image-studio' ), 403 );
	}
	$file = realpath( (string) get_attached_file( $id ) );
	$base = realpath( wp_get_upload_dir()['basedir'] );
	if ( ! $file || ! is_file( $file ) || ! $base || ! str_starts_with( $file, $base . DIRECTORY_SEPARATOR )
		|| ! is_readable( $file ) || ! isset( TYPES[ wp_get_image_mime( $file ) ] ) ) {
		fail( __( 'Local JPEG, PNG or WebP required.', 'nana-image-studio' ) );
	}
	if ( $library || ( 'open' === $op && 'new' === $state && (int) get_post_field( 'post_author', $id ) === get_current_user_id() ) ) {
		if ( ! $library ) {
			delete_transient( $name );
		}
		$session = wp_generate_password( 40, false );
		$name   .= '_' . hash( 'sha256', $session );
		set_transient( $name, array( $session, hash_file( 'sha256', $file ) ), HOUR_IN_SECONDS );
		wp_send_json_success(
			array(
				'session' => $session,
				'url'     => wp_get_attachment_url( $id ),
				'name'    => basename( $file ),
			)
		);
	}
	if ( ! is_array( $state ) || ! hash_equals( $state[0], field( 'session' ) ) ) {
		fail( __( 'Session expired.', 'nana-image-studio' ), 403 );
	}
	if ( 'close' === $op ) {
		delete_transient( $name );
		wp_send_json_success();
	}
	if ( hash_file( 'sha256', $file ) !== $state[1] ) {
		fail( __( 'Source image changed.', 'nana-image-studio' ), 409 );
	}
	if ( 'crop' === $op ) {
		crop_preview( $file, $state[0] );
	}
	if ( 'generate' === $op ) {
		generate( $file, $state[0] );
	}
	check_ajax_referer( 'nana_studio', 'nonce' );
	$tmp = isset( $_FILES['result']['tmp_name'] ) && is_string( $_FILES['result']['tmp_name'] ) ? sanitize_text_field( $_FILES['result']['tmp_name'] ) : '';
	if ( ! in_array( $op, array( 'copy', 'replace' ), true ) || ! is_string( $tmp ) || ! is_uploaded_file( $tmp )
		|| filesize( $tmp ) > wp_max_upload_size() || ! hash_equals( signature( $state[0], hash_file( 'sha256', $tmp ) ), field( 'signature' ) ) ) {
		fail( __( 'Cannot verify generated image. Check upload limits.', 'nana-image-studio' ), 403 );
	}
	$mime = wp_get_image_mime( $tmp );
	if ( ! isset( TYPES[ $mime ] ) || ! in_array( $mime, get_allowed_mime_types(), true ) ) {
		fail( __( 'Unsupported image format.', 'nana-image-studio' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$upload         = array(
		'tmp_name' => $tmp,
		'error'    => UPLOAD_ERR_OK,
		'size'     => filesize( $tmp ),
		'type'     => $mime,
	);
	$upload['name'] = pathinfo( $file, PATHINFO_FILENAME ) . '-ai-' . wp_rand( 10000, 99999 ) . '.' . TYPES[ $mime ];
	$stored         = wp_handle_upload( $upload, array( 'test_form' => false ), get_post_field( 'post_date', $id ) );
	if ( isset( $stored['error'] ) ) {
		fail( __( 'Upload failed.', 'nana-image-studio' ) );
	}
	$path     = $stored['file'];
	$copy     = 'copy' === $op;
	$old      = wp_get_attachment_metadata( $id );
	$previous = get_post_mime_type( $id );
	if ( $copy ) {
		$target = wp_insert_attachment(
			array(
				'post_title'     => get_the_title( $id ) . ' · AI',
				'post_mime_type' => $mime,
				'post_status'    => 'inherit',
			),
			$path,
			wp_get_post_parent_id( $id ),
			true
		);
		if ( is_wp_error( $target ) ) {
			wp_delete_file( $path );
			fail( __( 'Could not create copy.', 'nana-image-studio' ) );
		}
		update_post_meta( $target, '_wp_attachment_image_alt', get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	} else {
		$target = $id;
		// Versioned file preserves original bytes and avoids stale CDN content.
		if ( is_wp_error(
			wp_update_post(
				array(
					'ID'             => $id,
					'post_mime_type' => $mime,
				),
				true
			)
		) || ! update_attached_file( $id, $path ) ) {
			wp_update_post(
				array(
					'ID'             => $id,
					'post_mime_type' => $previous,
				)
			);
			wp_delete_file( $path );
			fail( __( 'Replacement failed.', 'nana-image-studio' ) );
		}
	}
	// Preserve the selected output size in the full attachment, including 4K.
	$keep_size = static function ( $threshold, $dimensions, $filename, $attachment ) use ( $target ) {
		return (int) $attachment === (int) $target ? false : $threshold;
	};
	add_filter( 'big_image_size_threshold', $keep_size, 99, 4 );
	try {
		$meta = wp_generate_attachment_metadata( $target, $path );
	} finally {
		remove_filter( 'big_image_size_threshold', $keep_size, 99 );
	}
	if ( empty( $meta['file'] ) ) {
		if ( $copy ) {
			wp_delete_attachment( $target, true );
		} else {
			update_attached_file( $id, $file );
			wp_update_post(
				array(
					'ID'             => $id,
					'post_mime_type' => $previous,
				)
			);
			wp_update_attachment_metadata( $id, $old );
			wp_delete_file( $path );
		}
		fail( __( 'Image processing failed.', 'nana-image-studio' ) );
	}
	wp_update_attachment_metadata( $target, $meta );
	if ( ! $copy ) {
		add_post_meta(
			$id,
			'_wpai_original',
			array(
				'metadata' => $old,
				'mime'     => $previous,
			),
			true
		);
		delete_transient( $name );
	}
	wp_send_json_success( wp_prepare_attachment_for_js( $target ) );
}
