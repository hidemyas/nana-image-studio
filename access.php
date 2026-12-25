<?php
/**
 * Credentials, upgrade and site-wide usage policy.
 *
 * @package Nana_Image_Studio
 */

namespace YusufKaragoz\NanaStudio;

defined( 'ABSPATH' ) || exit;

/**
 * Return the key encryption error shown to administrators.
 */
function error_key() {
	return __( 'Cannot save the key securely. Enable Sodium or set WP_AI_IMG_API_KEY in wp-config.php.', 'nana-image-studio' );
}

/**
 * Derive a site-specific key without storing a second database secret.
 */
function site_secret() {
	return hash_hmac( 'sha256', 'wp-nana:' . get_current_blog_id(), wp_salt( 'secure_auth' ), true );
}

/**
 * Encrypt an administrator-supplied key.
 *
 * @param string $value API key.
 */
function store_key( $value ) {
	if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
		return false;
	}
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$blob  = $nonce . sodium_crypto_secretbox( $value, $nonce, site_secret() );
	return update_option( 'nana_studio_key', bin2hex( $blob ), false );
}

/**
 * Never fall back to a plaintext copy if decryption fails.
 */
function saved_key() {
	$value = get_option( 'nana_studio_key', '' );
	if ( ! is_string( $value ) || ! $value || ! function_exists( 'sodium_crypto_secretbox_open' ) || ! ctype_xdigit( $value ) || strlen( $value ) % 2 || strlen( $value ) < 82 ) {
		return '';
	}
	$blob = hex2bin( $value );
	$n    = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
	$key  = sodium_crypto_secretbox_open( substr( $blob, $n ), substr( $blob, 0, $n ), site_secret() );
	return is_string( $key ) ? $key : '';
}

/**
 * Import once per site, after the legacy plugin is disabled.
 */
function migrate() {
	if ( get_option( 'nana_studio_migrated' ) ) {
		return;
	}
	// Import 1.3.0 separately so its uninstaller cannot delete the new settings.
	foreach ( array( 'options', 'key', 'usage' ) as $suffix ) {
		$previous = get_option( 'wp_nana_' . $suffix );
		if ( false !== $previous ) {
			add_option( 'nana_studio_' . $suffix, $previous, '', false );
		}
	}
	$old = get_option( 'wpai_img_options' );
	if ( is_array( $old ) ) {
		add_option( 'nana_studio_options', array_intersect_key( $old, array_flip( array( 'prompts', 'rate', 'default', 'model' ) ) ), '', false );
	}
	$key = get_option( 'wpai_img_key', '' );
	if ( $key && ! get_option( 'nana_studio_key' ) && ! store_key( $key ) ) {
		add_action(
			'admin_notices',
			static function () {
				if ( current_user_can( 'manage_options' ) ) {
					wp_admin_notice( esc_html( error_key() ), array( 'type' => 'error' ) );
				}
			}
		);
		return;
	}
	if ( $key && hash_equals( $key, saved_key() ) ) {
		delete_option( 'wpai_img_key' );
	}
	add_option( 'nana_studio_migrated', 1, '', false );
}

/**
 * Only approved uploaders can use the site's Gemini quota.
 */
function can_generate() {
	return current_user_can( 'upload_files' ) && ( current_user_can( 'manage_options' ) || array_intersect( wp_get_current_user()->roles, config()['roles'] ) );
}

/**
 * Calculate period rollover using the site timezone.
 */
function usage() {
	$counts = get_option( 'nana_studio_usage', array() );
	$today  = wp_date( 'Y-m-d' );
	$month  = substr( $today, 0, 7 );
	return array(
		'date'    => $today,
		'month'   => $month,
		'daily'   => ( $counts['date'] ?? '' ) === $today ? (int) $counts['daily'] : 0,
		'monthly' => ( $counts['month'] ?? '' ) === $month ? (int) $counts['monthly'] : 0,
	);
}

/**
 * Reserve a request before connecting. No lock is held during network I/O.
 */
function reserve_request() {
	$lock = (int) get_option( 'nana_studio_lock', 0 );
	if ( $lock && $lock < time() - 60 ) {
		delete_option( 'nana_studio_lock' );
	}
	if ( ! add_option( 'nana_studio_lock', time(), '', false ) ) {
		fail( __( 'Usage counter busy. Try again.', 'nana-image-studio' ), 429 );
	}
	try {
		$counts = usage();
		$limits = config();
		$full   = ( $limits['daily'] && $counts['daily'] >= $limits['daily'] ) || ( $limits['monthly'] && $counts['monthly'] >= $limits['monthly'] );
		if ( ! $full ) {
			++$counts['daily'];
			++$counts['monthly'];
			$full = ! update_option( 'nana_studio_usage', $counts, false );
		}
	} finally {
		delete_option( 'nana_studio_lock' );
	}
	if ( $full ) {
		fail( __( 'Site request limit reached or usage could not be recorded.', 'nana-image-studio' ), 429 );
	}
}

/**
 * Strip metadata from a temporary in-memory copy only.
 *
 * @param string $file Verified image path.
 */
function image_input( $file ) {
	$bytes = file_get_contents( $file );
	if ( ! config()['strip'] ) {
		return $bytes;
	}
	$size = wp_getimagesize( $file );
	if ( ! $size || $size[0] * $size[1] > 20000000 || ! function_exists( 'imagecreatefromstring' ) ) {
		fail( __( 'Metadata removal requires GD and an image up to 20 MP.', 'nana-image-studio' ) );
	}
	$image = imagecreatefromstring( $bytes );
	if ( ! $image ) {
		fail( __( 'Could not remove metadata. Nothing was sent.', 'nana-image-studio' ) );
	}
	imagesavealpha( $image, true );
	ob_start();
	$ok = match ( $size['mime'] ) {
		'image/png' => imagepng( $image ),
		'image/jpeg' => imagejpeg( $image, null, 95 ),
		'image/webp' => function_exists( 'imagewebp' ) && imagewebp( $image, null, 95 ),
		default => false,
	};
	$clean = ob_get_clean();
	if ( ! $ok || ! $clean || strlen( $clean ) > 9 * MB_IN_BYTES ) {
		fail( __( 'Metadata removal failed or the cleaned image exceeds 9 MB. Nothing was sent.', 'nana-image-studio' ) );
	}
	return $clean;
}

add_action(
	'admin_init',
	static function () {
		if ( current_user_can( 'manage_options' ) && function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'Nana Image Studio', '<p>' . esc_html__( 'When an authorized user requests AI editing, Nana Image Studio sends the image, instructions and output preferences to Google Gemini. File metadata may be included if stripping is disabled. Cropping is local. The site stores saved images and aggregate request counts. Unsaved previews remain in the browser until closed.', 'nana-image-studio' ) . ' <a href="https://policies.google.com/privacy">' . esc_html__( 'Google Privacy Policy', 'nana-image-studio' ) . '</a></p>' );
		}
	}
);
