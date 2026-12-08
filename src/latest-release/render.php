<?php
/**
 * Latest Release block.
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

$wpgh_data = ( new WPGH_GitHub_Client() )->get_latest_release( $wpgh_repo_parts[0], $wpgh_repo_parts[1] );
if ( is_wp_error( $wpgh_data ) ) {
	echo wpgh_notice( $wpgh_data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_release = $wpgh_data['latestRelease'];
$wpgh_title   = $wpgh_release['name'] ? $wpgh_release['name'] : $wpgh_release['tagName'];
$wpgh_notes   = trim( (string) $wpgh_release['descriptionHTML'] );
$wpgh_assets  = ! empty( $wpgh_release['releaseAssets']['nodes'] ) ? $wpgh_release['releaseAssets']['nodes'] : array();
?>
<div <?php echo wpgh_wrapper_attributes( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wpgh-release">
		<header class="wpgh-release__header">
			<p class="wpgh-release__repo">
				<a href="<?php echo esc_url( $wpgh_data['url'] ); ?>"><?php echo esc_html( $wpgh_data['nameWithOwner'] ); ?></a>
			</p>
			<h3 class="wpgh-release__title">
				<a href="<?php echo esc_url( $wpgh_release['url'] ); ?>"><?php echo esc_html( $wpgh_title ); ?></a>
			</h3>
			<p class="wpgh-release__meta">
				<span class="wpgh-release__tag"><?php echo wpgh_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( $wpgh_release['tagName'] ); ?></span>
				<time datetime="<?php echo esc_attr( $wpgh_release['publishedAt'] ); ?>">
					<?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $wpgh_release['publishedAt'] ) ) ); ?>
				</time>
			</p>
		</header>

		<?php if ( $wpgh_notes && 'none' !== $attributes['showNotes'] ) : ?>
			<?php if ( 'collapsed' === $attributes['showNotes'] ) : ?>
				<details class="wpgh-release__notes">
					<summary><?php esc_html_e( 'Release notes', 'wpgh-blocks' ); ?></summary>
					<div class="wpgh-release__notes-body"><?php echo wp_kses_post( $wpgh_notes ); ?></div>
				</details>
			<?php else : ?>
				<div class="wpgh-release__notes wpgh-release__notes-body"><?php echo wp_kses_post( $wpgh_notes ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( ! empty( $attributes['showAssets'] ) && $wpgh_assets ) : ?>
			<ul class="wpgh-release__assets">
				<?php foreach ( $wpgh_assets as $wpgh_asset ) : ?>
					<li>
						<?php echo wpgh_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<a href="<?php echo esc_url( $wpgh_asset['downloadUrl'] ); ?>"><?php echo esc_html( $wpgh_asset['name'] ); ?></a>
						<span class="wpgh-release__size"><?php echo esc_html( size_format( $wpgh_asset['size'], 1 ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! empty( $attributes['showButton'] ) ) : ?>
			<p class="wpgh-release__action">
				<a class="wp-element-button" href="<?php echo esc_url( $wpgh_release['url'] ); ?>">
					<?php echo esc_html( $attributes['buttonText'] ? $attributes['buttonText'] : __( 'View release', 'wpgh-blocks' ) ); ?>
				</a>
			</p>
		<?php endif; ?>
	</div>
</div>
