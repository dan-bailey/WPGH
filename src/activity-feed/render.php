<?php
/**
 * Activity Feed block.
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

$wpgh_events = ( new WPGH_GitHub_Client() )->get_events( $wpgh_login );
if ( is_wp_error( $wpgh_events ) ) {
	echo wpgh_notice( $wpgh_events ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

// GitHub event type => [ filter group, icon ].
$wpgh_types = array(
	'PushEvent'              => array( 'push', 'repo' ),
	'PullRequestEvent'       => array( 'pr', 'fork' ),
	'PullRequestReviewEvent' => array( 'pr', 'fork' ),
	'IssuesEvent'            => array( 'issue', 'clock' ),
	'IssueCommentEvent'      => array( 'issue', 'people' ),
	'ReleaseEvent'           => array( 'release', 'tag' ),
	'CreateEvent'            => array( 'create', 'repo' ),
	'PublicEvent'            => array( 'create', 'repo' ),
	'ForkEvent'              => array( 'fork', 'fork' ),
	'WatchEvent'             => array( 'star', 'star' ),
);

$wpgh_link = static function ( $url, $text ) {
	return sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $text ) );
};

/**
 * One sentence of HTML describing an event, or '' to skip it.
 */
$wpgh_describe = static function ( $event ) use ( $wpgh_link, $wpgh_login ) {
	$repo_name = $event['repo']['name'];
	$repo_url  = 'https://github.com/' . $repo_name;
	// The user's own repos read fine without their name in front, and it saves room.
	$owner = strtok( $repo_name, '/' );
	$repo  = $wpgh_link( $repo_url, 0 === strcasecmp( $owner, $wpgh_login ) ? substr( $repo_name, strlen( $owner ) + 1 ) : $repo_name );
	$payload   = isset( $event['payload'] ) ? $event['payload'] : array();

	switch ( $event['type'] ) {
		case 'PushEvent':
			$branch = isset( $payload['ref'] ) ? preg_replace( '#^refs/heads/#', '', $payload['ref'] ) : '';
			$size   = isset( $payload['size'] ) ? (int) $payload['size'] : 0;
			if ( $size > 0 ) {
				/* translators: 1: number of commits, 2: branch name, 3: repository link. */
				return sprintf( _n( 'Pushed %1$s commit to %2$s in %3$s', 'Pushed %1$s commits to %2$s in %3$s', $size, 'wpgh-blocks' ), number_format_i18n( $size ), '<code>' . esc_html( $branch ) . '</code>', $repo );
			}
			/* translators: 1: branch name, 2: repository link. */
			return sprintf( __( 'Pushed to %1$s in %2$s', 'wpgh-blocks' ), '<code>' . esc_html( $branch ) . '</code>', $repo );

		case 'PullRequestEvent':
			$pr     = isset( $payload['pull_request'] ) ? $payload['pull_request'] : array();
			$number = isset( $payload['number'] ) ? $payload['number'] : ( isset( $pr['number'] ) ? $pr['number'] : '' );
			$url    = ! empty( $pr['html_url'] ) ? $pr['html_url'] : $repo_url . '/pull/' . $number;
			$label  = '#' . $number . ( ! empty( $pr['title'] ) ? ' ' . $pr['title'] : '' );
			$action = isset( $payload['action'] ) ? $payload['action'] : '';
			if ( 'opened' === $action ) {
				/* translators: 1: pull request link, 2: repository link. */
				return sprintf( __( 'Opened pull request %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $label ), $repo );
			}
			if ( 'closed' === $action && ! empty( $pr['merged'] ) ) {
				/* translators: 1: pull request link, 2: repository link. */
				return sprintf( __( 'Merged pull request %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $label ), $repo );
			}
			if ( 'closed' === $action ) {
				/* translators: 1: pull request link, 2: repository link. */
				return sprintf( __( 'Closed pull request %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $label ), $repo );
			}
			return '';

		case 'PullRequestReviewEvent':
			$pr = isset( $payload['pull_request'] ) ? $payload['pull_request'] : array();
			if ( empty( $pr['number'] ) ) {
				return '';
			}
			$url = ! empty( $pr['html_url'] ) ? $pr['html_url'] : $repo_url . '/pull/' . $pr['number'];
			/* translators: 1: pull request link, 2: repository link. */
			return sprintf( __( 'Reviewed pull request %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, '#' . $pr['number'] ), $repo );

		case 'IssuesEvent':
			$issue = isset( $payload['issue'] ) ? $payload['issue'] : array();
			if ( empty( $issue['number'] ) ) {
				return '';
			}
			$label = '#' . $issue['number'] . ( ! empty( $issue['title'] ) ? ' ' . $issue['title'] : '' );
			$url   = ! empty( $issue['html_url'] ) ? $issue['html_url'] : $repo_url . '/issues/' . $issue['number'];
			if ( 'opened' === $payload['action'] ) {
				/* translators: 1: issue link, 2: repository link. */
				return sprintf( __( 'Opened issue %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $label ), $repo );
			}
			if ( 'closed' === $payload['action'] ) {
				/* translators: 1: issue link, 2: repository link. */
				return sprintf( __( 'Closed issue %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $label ), $repo );
			}
			return '';

		case 'IssueCommentEvent':
			$issue = isset( $payload['issue'] ) ? $payload['issue'] : array();
			if ( empty( $issue['number'] ) ) {
				return '';
			}
			$url = ! empty( $payload['comment']['html_url'] ) ? $payload['comment']['html_url'] : $repo_url . '/issues/' . $issue['number'];
			/* translators: 1: issue link, 2: repository link. */
			return sprintf( __( 'Commented on %1$s in %2$s', 'wpgh-blocks' ), $wpgh_link( $url, '#' . $issue['number'] ), $repo );

		case 'ReleaseEvent':
			$release = isset( $payload['release'] ) ? $payload['release'] : array();
			if ( empty( $release['tag_name'] ) ) {
				return '';
			}
			$url = ! empty( $release['html_url'] ) ? $release['html_url'] : $repo_url . '/releases/tag/' . rawurlencode( $release['tag_name'] );
			/* translators: 1: release link, 2: repository link. */
			return sprintf( __( 'Released %1$s of %2$s', 'wpgh-blocks' ), $wpgh_link( $url, $release['tag_name'] ), $repo );

		case 'CreateEvent':
			$ref_type = isset( $payload['ref_type'] ) ? $payload['ref_type'] : '';
			if ( 'repository' === $ref_type ) {
				/* translators: %s: repository link. */
				return sprintf( __( 'Created repository %s', 'wpgh-blocks' ), $repo );
			}
			if ( 'tag' === $ref_type ) {
				/* translators: 1: tag name, 2: repository link. */
				return sprintf( __( 'Created tag %1$s in %2$s', 'wpgh-blocks' ), '<code>' . esc_html( $payload['ref'] ) . '</code>', $repo );
			}
			if ( 'branch' === $ref_type ) {
				/* translators: 1: branch name, 2: repository link. */
				return sprintf( __( 'Created branch %1$s in %2$s', 'wpgh-blocks' ), '<code>' . esc_html( $payload['ref'] ) . '</code>', $repo );
			}
			return '';

		case 'PublicEvent':
			/* translators: %s: repository link. */
			return sprintf( __( 'Made %s public', 'wpgh-blocks' ), $repo );

		case 'ForkEvent':
			/* translators: %s: repository link. */
			return sprintf( __( 'Forked %s', 'wpgh-blocks' ), $repo );

		case 'WatchEvent':
			/* translators: %s: repository link. */
			return sprintf( __( 'Starred %s', 'wpgh-blocks' ), $repo );
	}
	return '';
};

$wpgh_wanted = (array) $attributes['eventTypes'];
$wpgh_limit  = max( 1, min( 30, (int) $attributes['count'] ) );
$wpgh_items  = array();
foreach ( $wpgh_events as $wpgh_event ) {
	if ( count( $wpgh_items ) >= $wpgh_limit ) {
		break;
	}
	if ( empty( $wpgh_event['type'] ) || ! isset( $wpgh_types[ $wpgh_event['type'] ] ) || ! in_array( $wpgh_types[ $wpgh_event['type'] ][0], $wpgh_wanted, true ) ) {
		continue;
	}
	$wpgh_text = $wpgh_describe( $wpgh_event );
	// Several reviews or comments in a row on the same thing read as one line.
	if ( '' === $wpgh_text || ( $wpgh_items && end( $wpgh_items )['html'] === $wpgh_text ) ) {
		continue;
	}
	$wpgh_items[] = array(
		'html' => $wpgh_text,
		'icon' => $wpgh_types[ $wpgh_event['type'] ][1],
		'time' => $wpgh_event['created_at'],
	);
}

if ( ! $wpgh_items ) {
	echo wpgh_notice( __( 'No recent public activity to show.', 'wpgh-blocks' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_allowed = array(
	'a'    => array( 'href' => true ),
	'code' => array(),
);
?>
<div <?php echo wpgh_wrapper_attributes( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<ol class="wpgh-activity">
		<?php foreach ( $wpgh_items as $wpgh_item ) : ?>
			<li class="wpgh-activity__item">
				<?php if ( ! empty( $attributes['showIcons'] ) ) : ?>
					<?php echo wpgh_icon( $wpgh_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
				<div class="wpgh-activity__body">
					<span class="wpgh-activity__text"><?php echo wp_kses( $wpgh_item['html'], $wpgh_allowed ); ?></span>
					<?php if ( ! empty( $attributes['showTime'] ) ) : ?>
						<time class="wpgh-activity__time" datetime="<?php echo esc_attr( $wpgh_item['time'] ); ?>"><?php echo esc_html( wpgh_time_ago( $wpgh_item['time'] ) ); ?></time>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
