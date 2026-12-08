<?php
/**
 * Repo Card block.
 *
 * @package WPGH_Blocks
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpgh_repo_parts = WPGH_GitHub_Client::parse_repo( isset( $attributes['repo'] ) ? $attributes['repo'] : '' );
if ( ! $wpgh_repo_parts ) {
	echo wpgh_notice( __( 'Enter a repository as owner/name.', 'wpgh-blocks' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_repo = ( new WPGH_GitHub_Client() )->get_repo( $wpgh_repo_parts[0], $wpgh_repo_parts[1] );
if ( is_wp_error( $wpgh_repo ) ) {
	echo wpgh_notice( $wpgh_repo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

printf(
	'<div %s>%s</div>',
	wpgh_wrapper_attributes( $attributes ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wpgh_render_repo_card( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		$wpgh_repo,
		array(
			'owner'       => ! empty( $attributes['showOwner'] ),
			'description' => ! empty( $attributes['showDescription'] ),
			'topics'      => ! empty( $attributes['showTopics'] ),
			'language'    => ! empty( $attributes['showLanguage'] ),
			'stars'       => ! empty( $attributes['showStars'] ),
			'forks'       => ! empty( $attributes['showForks'] ),
			'license'     => ! empty( $attributes['showLicense'] ),
			'updated'     => ! empty( $attributes['showUpdated'] ),
		)
	)
);
