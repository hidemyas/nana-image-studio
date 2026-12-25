<?php
/**
 * Remove the current site configuration while retaining user media.
 *
 * @package WP_Nana
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wp_nana_options' );
delete_option( 'wp_nana_key' );
delete_option( 'wp_nana_usage' );
delete_option( 'wp_nana_lock' );
delete_option( 'wp_nana_migrated' );
// Keep media and original file references. Short-lived upload tickets expire automatically.
