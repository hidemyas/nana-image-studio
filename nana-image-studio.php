<?php
/**
 * Plugin Name: Nana Image Studio
 * Description: Crop photos locally or use Google Gemini to edit product images, remove distractions and upscale photos in the Media Library.
 * Version: 1.3.1
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author: Yusuf Karagöz
 * Author URI: https://yusufkaragoz.tr/
 * License: GPL-2.0-or-later
 * Domain Path: /languages
 * Text Domain: nana-image-studio
 *
 * @package Nana_Image_Studio
 */

namespace YusufKaragoz\NanaStudio;

defined( 'ABSPATH' ) || exit;

// Avoid running the two editors together during an upgrade.
if ( in_array( 'wp-nana/wp-nana.php', get_option( 'active_plugins', array() ), true ) || ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins', array() )['wp-nana/wp-nana.php'] ) ) || defined( 'YusufKaragoz\WP_AI_IMG\MODELS' ) || in_array( 'wp-ai-img/wp-ai-img.php', get_option( 'active_plugins', array() ), true ) || ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins', array() )['wp-ai-img/wp-ai-img.php'] ) ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				wp_admin_notice( esc_html__( 'Deactivate the old WP Nana to complete the upgrade. Do not delete it before migration.', 'nana-image-studio' ), array( 'type' => 'warning' ) );
			}
		}
	);
	return;
}
add_action(
	'init',
	static function () {
		// Prefer community language packs. Include Turkish on private installations too.
		if ( 'tr_TR' === determine_locale() && ! is_readable( WP_LANG_DIR . '/plugins/nana-image-studio-tr_TR.mo' ) ) {
			load_textdomain( 'nana-image-studio', __DIR__ . '/languages/nana-image-studio-tr_TR.mo' );
		}
		if ( is_admin() && current_user_can( 'manage_options' ) ) {
			migrate();
		}
	}
);

const MODELS = array(
	'gemini-nano-banana-3'        => 'Nano Banana 3',
	'gemini-nano-banana-2.1'      => 'Nano Banana 2.1',
	'gemini-3.1-flash-lite-image' => 'Nano Banana 2 Lite',
	'gemini-3.1-flash-image'      => 'Nano Banana 2 · Gemini 3.1 Flash',
	'gemini-3-pro-image'          => 'Nano Banana Pro · Gemini 3 Pro',
);
const TYPES  = array(
	'image/jpeg' => 'jpg',
	'image/png'  => 'png',
	'image/webp' => 'webp',
);

/**
 * List supported target sizes for the configured model.
 *
 * @param string $model Gemini model identifier.
 */
function output_sizes( $model ) {
	return 'gemini-3.1-flash-lite-image' === $model ? array( '1K' ) : array( '1K', '2K', '4K' );
}

require_once __DIR__ . '/access.php';
/**
 * Return a localized request error.
 *
 * @param string $message Localized message.
 * @param int    $status HTTP status.
 */
function fail( $message, $status = 400 ) {
	if ( ! wp_doing_ajax() ) {
		wp_die( esc_html( $message ), 400, array( 'back_link' => true ) );
	}
	wp_send_json_error( $message, $status );
}

/**
 * Read a scalar form value from a verified request.
 *
 * @param string $name Field name.
 */
function field( $name ) {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nana_studio' ) ) {
		return '';
	}
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
}

/**
 * Get saved preferences with localized defaults.
 */
function config() {
	return get_option( 'nana_studio_options', array() ) + array(
		'model'   => array_key_first( MODELS ),
		'default' => 0,
		'rate'    => 0,
		'roles'   => array(),
		'daily'   => 0,
		'monthly' => 0,
		'strip'   => true,
		'prompts' => array(
			array( __( 'Studio', 'nana-image-studio' ), __( 'Preserve product colors, labels and geometry. Use a light gray backdrop, soft studio lighting and a natural contact shadow.', 'nana-image-studio' ) ),
			array( __( 'Modern gallery', 'nana-image-studio' ), __( 'Center the artwork at eye level on a beige gallery wall. Preserve the design and proportions. Use natural side light.', 'nana-image-studio' ) ),
			array( __( 'At home', 'nana-image-studio' ), __( 'Show the product in a warm minimalist living room with oak, cream tones and window light. Keep it in sharp focus.', 'nana-image-studio' ) ),
		),
	);
}

/**
 * Resolve credentials in configuration, local and connector order.
 */
function key_info() {
	if ( defined( 'WP_AI_IMG_API_KEY' ) && WP_AI_IMG_API_KEY ) {
		return array( WP_AI_IMG_API_KEY, 'wp-config.php' );
	}
	$key = saved_key();
	if ( ! $key && get_option( 'nana_studio_key' ) ) {
		return array( '', 'Nana Image Studio' );
	}
	if ( $key ) {
		return array( $key, 'Nana Image Studio' );
	}
	$auth = function_exists( 'wp_get_connector' ) ? ( wp_get_connector( 'google' )['authentication'] ?? array() ) : array();
	if ( ! empty( $auth['constant_name'] ) && defined( $auth['constant_name'] ) ) {
		$key = constant( $auth['constant_name'] );
	}
	if ( ! $key && ! empty( $auth['env_var_name'] ) ) {
		$key = getenv( $auth['env_var_name'] );
	}
	if ( ! $key && ! empty( $auth['setting_name'] ) ) {
		$key = get_option( $auth['setting_name'], '' );
	}
	return array( $key, $key ? 'WordPress · Google' : '' );
}

/**
 * Embed a packaged logo for sites with a separate static frontend.
 *
 * @param bool $compact Use the compact mark.
 */
function logo_url( $compact = false ) {
	$file = $compact ? '/nana-icon.svg' : '/nana.svg';
	return 'data:image/svg+xml;base64,' . base64_encode( file_get_contents( __DIR__ . $file ) );
}

/**
 * Load only the assets needed for this screen.
 *
 * @param bool $settings Load the settings view.
 */
function enqueue_assets( $settings ) {
	$handle = $settings ? 'nana-image-studio-settings' : 'nana-image-studio-studio';
	wp_register_style( $handle, false, array( 'dashicons' ), '1.3.1' );
	wp_enqueue_style( $handle );
	wp_add_inline_style( $handle, file_get_contents( __DIR__ . '/studio.css' ) );
	$src = $settings ? false : plugins_url( 'studio.js', __FILE__ );
	wp_register_script( $handle, $src, $settings ? array() : array( 'wp-element', 'wp-api-fetch', 'wp-i18n' ), '1.3.1', true );
	wp_enqueue_script( $handle );
	if ( $settings ) {
		wp_add_inline_script( $handle, file_get_contents( __DIR__ . '/settings.js' ) );
	} else {
		wp_set_script_translations( $handle, 'nana-image-studio', __DIR__ . '/languages' );
	}
}

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=nana-image-studio' ) ) . '">' . esc_html__( 'Settings', 'nana-image-studio' ) . '</a>' );
		}
		return $links;
	}
);

add_action(
	'admin_menu',
	static function () {
		$page = add_options_page(
			'Nana Image Studio',
			'Nana Image Studio',
			'manage_options',
			'nana-image-studio',
			static function () {
				require_once __DIR__ . '/settings.php';
				settings_page();
			}
		);
		if ( $page ) {
			add_action(
				'load-' . $page,
				static function () {
					enqueue_assets( true );
				}
			);
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( ! current_user_can( 'upload_files' ) || 'nana-image-studio' === ( $GLOBALS['plugin_page'] ?? '' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'media-new.php', 'upload.php', 'post-new.php', 'post.php' ), true )
		&& ! wp_script_is( 'media-views' ) && ! ( $screen && $screen->is_block_editor() ) ) {
			return;
		}
		enqueue_assets( false );
		$config  = config();
		$allowed = can_generate();
		$source  = $allowed ? key_info() : array( '', '' );
		if ( ! $allowed ) {
			$config['prompts'] = array( array( '', '' ) );
			$config['default'] = 0;
		}
		$data = array_intersect_key( $config, array_flip( array( 'prompts', 'default', 'rate', 'model' ) ) ) + array(
			'icon'    => logo_url( true ),
			'logo'    => logo_url(),
			'nonce'   => wp_create_nonce( 'nana_studio' ),
			'strip'   => $config['strip'],
			'models'  => MODELS,
			'sizes'   => output_sizes( $config['model'] ),
			'source'  => $source[0] ? $source[1] : '',
			'allowed' => $allowed,
			'url'     => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=nana-image-studio' ) : '',
		);
		wp_add_inline_script( 'nana-image-studio-studio', 'window.wpAiImg=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	},
	99
);

require_once __DIR__ . '/gemini.php';
require_once __DIR__ . '/media.php';

add_action( 'wp_ajax_nana_studio', __NAMESPACE__ . '\\handle_request' );
add_action( 'admin_post_nana_studio_save', __NAMESPACE__ . '\\handle_request' );

/**
 * Dispatch authenticated settings and media requests.
 */
function handle_request() {
	if ( wp_doing_ajax() ) {
		check_ajax_referer( 'nana_studio', 'nonce' );
		$op = field( 'op' );
	} else {
		check_admin_referer( 'nana_studio', 'nonce' );
		$op = 'settings';
	}
	if ( in_array( $op, array( 'test', 'settings' ), true ) ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			fail( __( 'Access denied.', 'nana-image-studio' ), 403 );
		}
		$model = field( 'model' );
		$key   = field( 'key' );
		if ( ! is_string( $model ) || ! isset( MODELS[ $model ] ) || ( $key && ! preg_match( '/^[a-zA-Z0-9_.-]{10,512}$/D', $key ) ) ) {
			fail( __( 'Invalid key or model.', 'nana-image-studio' ) );
		}
		if ( 'test' === $op ) {
			gemini( $model, $key ? $key : key_info()[0] );
			wp_send_json_success();
		}
		$titles = map_deep( wp_unslash( $_POST['titles'] ?? array() ), 'sanitize_text_field' );
		$texts  = map_deep( wp_unslash( $_POST['texts'] ?? array() ), 'sanitize_textarea_field' );
		if ( ! is_array( $titles ) || ! is_array( $texts ) || count( $titles ) !== count( $texts ) ) {
			fail( __( 'Invalid prompt.', 'nana-image-studio' ) );
		}
		$rows    = array_map( null, $titles, $texts );
		$default = absint( field( 'default' ) );
		if ( ! is_array( $rows ) || array_values( $rows ) !== $rows || count( $rows ) > 50 || ! isset( $rows[ $default ] ) ) {
			fail( __( 'Select a default prompt.', 'nana-image-studio' ) );
		}
		$prompts = array();
		foreach ( array_values( $rows ) as $row ) {
			$name = sanitize_text_field( $row[0] ?? '' );
			$text = sanitize_textarea_field( $row[1] ?? '' );
			if ( ! $name || ! $text || strlen( $text ) > 12000 ) {
				fail( __( 'Enter a name and text for every prompt.', 'nana-image-studio' ) );
			}
			$prompts[] = array( $name, $text );
		}
		$rate    = max( 0, (float) field( 'rate' ) );
		$roles   = array_intersect( array_keys( wp_roles()->roles ), array_map( 'sanitize_key', (array) wp_unslash( $_POST['roles'] ?? array() ) ) );
		$daily   = absint( field( 'daily' ) );
		$monthly = absint( field( 'monthly' ) );
		$strip   = (bool) field( 'strip' );
		if ( $key ) {
			if ( ! store_key( $key ) ) {
				fail( error_key() );
			}
		} elseif ( field( 'clear' ) ) {
			delete_option( 'nana_studio_key' );
		}
		update_option( 'nana_studio_options', compact( 'prompts', 'default', 'model', 'rate', 'daily', 'monthly', 'strip', 'roles' ), false );
		if ( ! wp_doing_ajax() ) {
			wp_safe_redirect( add_query_arg( 'wpai_saved', wp_create_nonce( 'nana_studio_saved' ), admin_url( 'options-general.php?page=nana-image-studio' ) ) );
			exit;
		}
		wp_send_json_success( key_info()[1] );
	}
	media_action( $op );
}
