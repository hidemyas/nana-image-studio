<?php
/**
 * Remove the current site configuration while retaining user media.
 *
 * @package Nana_Image_Studio
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'nana_studio_options' );
delete_option( 'nana_studio_key' );
delete_option( 'nana_studio_usage' );
delete_option( 'nana_studio_lock' );
delete_option( 'nana_studio_migrated' );
// Keep media and original file references. Short-lived upload tickets expire automatically.
