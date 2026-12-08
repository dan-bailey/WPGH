<?php
/**
 * Profile Card block.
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

$wpgh_user = ( new WPGH_GitHub_Client() )->get_profile( $wpgh_login );
if ( is_wp_error( $wpgh_user ) ) {
	echo wpgh_notice( $wpgh_user ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_layout  = 'vertical' === $attributes['layout'] ? 'vertical' : 'horizontal';
$wpgh_shape   = in_array( $attributes['avatarShape'], array( 'circle', 'rounded', 'square' ), true ) ? $attributes['avatarShape'] : 'circle';
$wpgh_size    = max( 32, min( 240, (int) $attributes['avatarSize'] ) );
$wpgh_name    = $wpgh_user['name'] ? $wpgh_user['name'] : $wpgh_user['login'];
$wpgh_website = $wpgh_user['websiteUrl'];
if ( $wpgh_website && ! preg_match( '#^https?://#i', $wpgh_website ) ) {
	$wpgh_website = 'https://' . $wpgh_website;
}

$wpgh_counts = array(
	array( 'people', $wpgh_user['followers']['totalCount'], _n( 'follower', 'followers', $wpgh_user['followers']['totalCount'], 'wpgh-blocks' ) ),
	array( '', $wpgh_user['following']['totalCount'], __( 'following', 'wpgh-blocks' ) ),
	array( 'repo', $wpgh_user['repositories']['totalCount'], _n( 'repository', 'repositories', $wpgh_user['repositories']['totalCount'], 'wpgh-blocks' ) ),
);
?>
<div <?php echo wpgh_wrapper_attributes( $attributes, array( 'class' => 'is-layout-' . $wpgh_layout ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wpgh-profile">
		<?php if ( ! empty( $attributes['showAvatar'] ) ) : ?>
			<img
				class="wpgh-profile__avatar is-<?php echo esc_attr( $wpgh_shape ); ?>"
				src="<?php echo esc_url( $wpgh_user['avatarUrl'] ); ?>"
				width="<?php echo (int) $wpgh_size; ?>"
				height="<?php echo (int) $wpgh_size; ?>"
				alt=""
				loading="lazy"
			/>
		<?php endif; ?>

		<div class="wpgh-profile__body">
			<h3 class="wpgh-profile__name">
				<a href="<?php echo esc_url( $wpgh_user['url'] ); ?>"><?php echo esc_html( $wpgh_name ); ?></a>
				<?php if ( $wpgh_user['name'] ) : ?>
					<span class="wpgh-profile__login"><?php echo esc_html( $wpgh_user['login'] ); ?></span>
				<?php endif; ?>
			</h3>

			<?php if ( ! empty( $attributes['showBio'] ) && $wpgh_user['bio'] ) : ?>
				<p class="wpgh-profile__bio"><?php echo esc_html( $wpgh_user['bio'] ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $attributes['showDetails'] ) && ( $wpgh_user['company'] || $wpgh_user['location'] || $wpgh_website ) ) : ?>
				<ul class="wpgh-profile__details">
					<?php if ( $wpgh_user['company'] ) : ?>
						<li><?php echo wpgh_icon( 'company' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( $wpgh_user['company'] ); ?></li>
					<?php endif; ?>
					<?php if ( $wpgh_user['location'] ) : ?>
						<li><?php echo wpgh_icon( 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( $wpgh_user['location'] ); ?></li>
					<?php endif; ?>
					<?php if ( $wpgh_website ) : ?>
						<li><?php echo wpgh_icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <a href="<?php echo esc_url( $wpgh_website ); ?>" rel="nofollow noopener"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $wpgh_website ) ) ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! empty( $attributes['showCounts'] ) ) : ?>
				<ul class="wpgh-profile__counts">
					<?php foreach ( $wpgh_counts as $wpgh_count ) : ?>
						<li>
							<?php echo $wpgh_count[0] ? wpgh_icon( $wpgh_count[0] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<strong><?php echo esc_html( wpgh_compact_number( $wpgh_count[1] ) ); ?></strong>
							<?php echo esc_html( $wpgh_count[2] ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! empty( $attributes['showButton'] ) ) : ?>
				<p class="wpgh-profile__action">
					<a class="wp-element-button" href="<?php echo esc_url( $wpgh_user['url'] ); ?>">
						<?php echo esc_html( $attributes['buttonText'] ? $attributes['buttonText'] : __( 'Follow on GitHub', 'wpgh-blocks' ) ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	</div>
</div>
