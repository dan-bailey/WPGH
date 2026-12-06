<?php
/**
 * Removes plugin settings when the plugin is deleted. Cached responses are
 * transients and expire on their own.
 *
 * @package WPGH_Blocks
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpgh_blocks_settings' );
delete_option( 'wpgh_blocks_cache_gen' );
