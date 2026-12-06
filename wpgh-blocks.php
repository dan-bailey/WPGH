<?php
/**
 * Plugin Name:       WPGH Blocks
 * Plugin URI:        https://github.com/dan-bailey/WPGH
 * Description:       Gutenberg blocks for showing GitHub activity: contribution graph, streak stats, repo and profile cards, top repositories, language breakdown, latest release, and an activity feed.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Dan Bailey
 * Author URI:        https://danbailey.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpgh-blocks
 *
 * @package WPGH_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPGH_BLOCKS_VERSION', '1.0.0' );
define( 'WPGH_BLOCKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPGH_BLOCKS_URL', plugin_dir_url( __FILE__ ) );

require_once WPGH_BLOCKS_DIR . 'includes/class-wpgh-github-client.php';
require_once WPGH_BLOCKS_DIR . 'includes/class-wpgh-settings.php';
require_once WPGH_BLOCKS_DIR . 'includes/helpers.php';

/**
 * Registers every block found in the build directory.
 */
function wpgh_blocks_register() {
	$blocks = array(
		'contribution-graph',
		'stats',
		'repo-card',
		'profile-card',
		'repo-grid',
		'language-breakdown',
		'latest-release',
		'activity-feed',
	);

	foreach ( $blocks as $block ) {
		register_block_type( WPGH_BLOCKS_DIR . 'build/' . $block );
	}
}
add_action( 'init', 'wpgh_blocks_register' );

/**
 * Adds a "GitHub" category to the block inserter.
 *
 * @param array $categories Existing block categories.
 * @return array
 */
function wpgh_blocks_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'wpgh',
			'title' => __( 'WPGH (GitHub)', 'wpgh-blocks' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'wpgh_blocks_category' );

/**
 * Exposes plugin state the editor needs (whether a token exists, the default user).
 */
function wpgh_blocks_editor_data() {
	wp_add_inline_script(
		'wp-blocks',
		'window.wpghBlocks = ' . wp_json_encode(
			array(
				'hasToken'        => WPGH_Settings::get_token() !== '',
				'defaultUsername' => WPGH_Settings::get_default_username(),
				'settingsUrl'     => admin_url( 'options-general.php?page=wpgh-blocks' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'wpgh_blocks_editor_data' );

/**
 * Creates the settings option up front so it (and the token in it) isn't autoloaded.
 */
function wpgh_blocks_activate() {
	add_option( WPGH_Settings::OPTION, array(), '', false );
}
register_activation_hook( __FILE__, 'wpgh_blocks_activate' );

new WPGH_Settings();
