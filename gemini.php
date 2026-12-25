<?php
/**
 * Gemini requests and validation of returned images.
 *
 * @package Nana_Image_Studio
 */

namespace YusufKaragoz\NanaStudio;

defined( 'ABSPATH' ) || exit;

/**
 * No prompt or image is sent by the connection check.
 *
 * @param string     $model Gemini model identifier.
 * @param string     $key Google API key.
 * @param array|null $payload Optional generation body.
 */
function gemini( $model, $key, $payload = null ) {
	if ( ! $key ) {
		fail( __( 'Missing Gemini API key.', 'nana-image-studio' ) );
	}
	$url  = 'https://generativelanguage.googleapis.com/v1beta/';
	$args = array(
		'headers'             => array(
			'x-goog-api-key' => $key,
			'Content-Type'   => 'application/json',
		),
		'redirection'         => 0,
		'timeout'             => 20,
		'limit_response_size' => 20 * MB_IN_BYTES,
	);
	if ( $payload ) {
		$args['headers']['Api-Revision'] = '2026-05-20';
		$args['timeout']                 = 120;
		$args['body']                    = wp_json_encode( $payload );
		$response                        = wp_remote_post( $url . 'interactions', $args );
	} else {
		$response = wp_remote_get( $url . 'models/' . $model, $args );
	}
	$status = wp_remote_retrieve_response_code( $response );
	$json   = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 429 === $status ) {
		fail( __( 'Gemini quota reached. Try later.', 'nana-image-studio' ), 429 );
	}
	if ( 200 !== $status || ! is_array( $json ) || ( ! $payload && empty( $json['name'] ) ) ) {
		fail( __( 'Check connectivity, API key and model access.', 'nana-image-studio' ) . ' (' . $status . ')', 502 );
	}
	return $json;
}

/**
 * Validate and request an edit for the current source.
 *
 * @param string $file Verified image path.
 * @param string $session Session token.
 */
function generate( $file, $session ) {
	check_ajax_referer( 'nana_studio', 'nonce' );
	if ( ! can_generate() ) {
		fail( __( 'AI access denied.', 'nana-image-studio' ), 403 );
	}
	$model  = config()['model'];
	$prompt = sanitize_textarea_field( wp_unslash( $_POST['prompt'] ?? '' ) );
	if ( ! $prompt || strlen( $prompt ) > 16000 || filesize( $file ) > 9 * MB_IN_BYTES ) {
		fail( __( 'Check prompt and image size (9 MB maximum).', 'nana-image-studio' ) );
	}
	$format = array( 'type' => 'image' );
	if ( 'crop' === field( 'tool' ) ) {
		fail( __( 'Reopen the crop tool.', 'nana-image-studio' ) );
	}
	if ( 'up' === field( 'tool' ) ) {
		$target = field( 'target' );
		if ( ! in_array( $target, output_sizes( $model ), true ) ) {
			fail( __( 'Choose a supported size for this model.', 'nana-image-studio' ) );
		}
		$format['image_size'] = 'gemini-3.1-flash-lite-image' === $model ? '1024px' : $target;
	}
	if ( 'bg' === field( 'tool' ) && 'gemini-nano-banana-3' === $model ) {
		$format += array(
			'background' => 'transparent',
			'mime_type'  => 'image/png',
		);
	}
	$limit = 'wpai_limit_' . get_current_user_id();
	$count = (int) get_transient( $limit );
	if ( $count >= 15 ) {
		fail( __( 'Wait one minute.', 'nana-image-studio' ), 429 );
	}
	$key = key_info()[0];
	if ( ! $key ) {
		fail( __( 'Missing Gemini API key.', 'nana-image-studio' ) );
	}
	$input = image_input( $file );
	reserve_request();
	set_transient( $limit, $count + 1, 60 );
	$json   = gemini(
		$model,
		$key,
		array(
			'model'           => $model,
			'store'           => false,
			'input'           => array(
				array(
					'type' => 'text',
					'text' => $prompt,
				),
				array(
					'type'      => 'image',
					'mime_type' => wp_get_image_mime( $file ),
					'data'      => base64_encode( $input ),
				),
			),
			'response_format' => $format,
		)
	);
	$usage  = $json['usage'] ?? array();
	$images = array();
	foreach ( $json['steps'] ?? array() as $step ) {
		if ( 'model_output' !== ( $step['type'] ?? '' ) ) {
			continue;
		}
		foreach ( $step['content'] ?? array() as $part ) {
			if ( 'image' !== ( $part['type'] ?? '' ) || empty( $part['data'] ) ) {
				continue;
			}
			$bytes = base64_decode( $part['data'], true );
			$info  = $bytes ? @getimagesizefromstring( $bytes ) : false;
			if ( ! $info || ! isset( TYPES[ $info['mime'] ] ) || $info[0] * $info[1] > 20000000 ) {
				continue;
			}
			$images[] = array(
				'url'       => 'data:' . $info['mime'] . ';base64,' . $part['data'],
				'signature' => signature( $session, hash( 'sha256', $bytes ) ),
				'size'      => $info[0] . ' × ' . $info[1],
			);
		}
	}
	if ( ! $images ) {
		fail( __( 'No usable image returned. Try another prompt or a smaller output.', 'nana-image-studio' ) );
	}
	wp_send_json_success(
		array(
			'images' => $images,
			'tokens' => $usage['total_tokens'] ?? null,
		)
	);
}
