<?php
/**
 * Repo Grid block.
 *
 * @package WPGH_Blocks
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpgh_login = wpgh_resolve_login( $attributes );
if ( '' === $wpgh_login ) {
	echo wpgh_notice( __( 'Set a GitHub username for this block, or a default one in Settings → WPGH Blocks.', 'wpgh-blocks' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_source = in_array( $attributes['source'], array( 'pinned', 'stars', 'recent' ), true ) ? $attributes['source'] : 'pinned';
$wpgh_repos  = ( new WPGH_GitHub_Client() )->get_user_repos( $wpgh_login, $wpgh_source, $attributes['count'] );
if ( is_wp_error( $wpgh_repos ) ) {
	echo wpgh_notice( $wpgh_repos ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
if ( ! $wpgh_repos ) {
	echo wpgh_notice( 'pinned' === $wpgh_source ? __( 'This user has no pinned repositories.', 'wpgh-blocks' ) : __( 'No public repositories found.', 'wpgh-blocks' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_show = array(
	'description' => ! empty( $attributes['showDescription'] ),
	'topics'      => ! empty( $attributes['showTopics'] ),
	'language'    => ! empty( $attributes['showLanguage'] ),
	'stars'       => ! empty( $attributes['showStars'] ),
	'forks'       => ! empty( $attributes['showForks'] ),
	'updated'     => ! empty( $attributes['showUpdated'] ),
);
?>
<div <?php echo wpgh_wrapper_attributes( $attributes, array( 'style' => '--wpgh-columns:' . max( 1, min( 4, (int) $attributes['columns'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<ul class="wpgh-repo-grid">
		<?php foreach ( $wpgh_repos as $wpgh_repo ) : ?>
			<?php
			if ( empty( $wpgh_repo['name'] ) ) {
				continue;
			}
			?>
			<li><?php echo wpgh_render_repo_card( $wpgh_repo, $wpgh_show ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></li>
		<?php endforeach; ?>
	</ul>
</div>
