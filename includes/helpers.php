<?php
/**
 * Rendering helpers shared by the blocks.
 *
 * @package WPGH_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The block's username, falling back to the site default.
 *
 * @param array $attributes Block attributes.
 * @return string Sanitized login or ''.
 */
function wpgh_resolve_login( $attributes ) {
	$login = isset( $attributes['username'] ) ? WPGH_GitHub_Client::sanitize_login( $attributes['username'] ) : '';
	return '' !== $login ? $login : WPGH_Settings::get_default_username();
}

/**
 * A message shown in place of a block. Only people who can edit posts see it;
 * visitors get nothing rather than an error box.
 *
 * @param string|WP_Error $message Message or error.
 * @return string HTML.
 */
function wpgh_notice( $message ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return '';
	}
	if ( is_wp_error( $message ) ) {
		$message = $message->get_error_message();
	}
	return sprintf(
		'<div %s><p class="wpgh-notice">%s</p></div>',
		get_block_wrapper_attributes(),
		esc_html( $message )
	);
}

/**
 * Formats 1234 as "1.2k", 1200000 as "1.2m".
 *
 * @param int $number Number.
 * @return string
 */
function wpgh_compact_number( $number ) {
	$number = (int) $number;
	if ( $number >= 1000000 ) {
		return rtrim( rtrim( number_format_i18n( $number / 1000000, 1 ), '0' ), '.,' ) . 'm';
	}
	if ( $number >= 1000 ) {
		return rtrim( rtrim( number_format_i18n( $number / 1000, 1 ), '0' ), '.,' ) . 'k';
	}
	return number_format_i18n( $number );
}

/**
 * "3 days ago" from an ISO 8601 timestamp.
 *
 * @param string $iso Timestamp.
 * @return string
 */
function wpgh_time_ago( $iso ) {
	$time = strtotime( $iso );
	/* translators: %s: human-readable time difference, e.g. "3 days". */
	return $time ? sprintf( __( '%s ago', 'wpgh-blocks' ), human_time_diff( $time ) ) : '';
}

/**
 * Small inline SVG icons (16×16, currentColor).
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function wpgh_icon( $name ) {
	$paths = array(
		'star'     => '<path d="M8 1.5l1.95 4.1 4.5.55-3.3 3.1.85 4.45L8 11.5l-4 2.2.85-4.45-3.3-3.1 4.5-.55z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>',
		'fork'     => '<g fill="none" stroke="currentColor" stroke-width="1.3"><circle cx="4" cy="3" r="1.5"/><circle cx="12" cy="3" r="1.5"/><circle cx="8" cy="13" r="1.5"/><path d="M4 4.5v1.5a2 2 0 002 2h4a2 2 0 002-2V4.5M8 8v3.5"/></g>',
		'people'   => '<g fill="none" stroke="currentColor" stroke-width="1.3"><circle cx="6" cy="5" r="2.5"/><path d="M1.5 14c0-2.5 2-4.5 4.5-4.5s4.5 2 4.5 4.5"/><path d="M10.5 2.7a2.5 2.5 0 010 4.6M12 9.8c1.5.6 2.5 2.2 2.5 4.2"/></g>',
		'repo'     => '<g fill="none" stroke="currentColor" stroke-width="1.3"><path d="M3 13.5V3a1.5 1.5 0 011.5-1.5H13v10H4.5A1.5 1.5 0 003 13a1.5 1.5 0 001.5 1.5H13"/></g>',
		'location' => '<g fill="none" stroke="currentColor" stroke-width="1.3"><path d="M8 14.5s-4.5-4.3-4.5-8a4.5 4.5 0 019 0c0 3.7-4.5 8-4.5 8z"/><circle cx="8" cy="6.5" r="1.5"/></g>',
		'link'     => '<g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><path d="M7 9a3 3 0 004.2.3l2-2a3 3 0 00-4.2-4.2l-1 1"/><path d="M9 7a3 3 0 00-4.2-.3l-2 2a3 3 0 004.2 4.2l1-1"/></g>',
		'company'  => '<g fill="none" stroke="currentColor" stroke-width="1.3"><path d="M2 14.5V2.5h7v12M9 6.5h5v8M1 14.5h14M4.5 5h2M4.5 8h2M4.5 11h2M11 9h1M11 11.5h1"/></g>',
		'tag'      => '<g fill="none" stroke="currentColor" stroke-width="1.3"><path d="M1.5 2.5v5l7 7 6-6-7-7h-5a1 1 0 00-1 1z"/><circle cx="5" cy="5" r="1"/></g>',
		'download' => '<g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><path d="M8 2v8M4.5 6.5L8 10l3.5-3.5M2 13.5h12"/></g>',
		'law'      => '<g fill="none" stroke="currentColor" stroke-width="1.3"><path d="M8 1.5v13M3 14.5h10M2 4h12M4 4l-2.5 5a2.5 2.5 0 005 0zM12 4l-2.5 5a2.5 2.5 0 005 0z"/></g>',
		'clock'    => '<g fill="none" stroke="currentColor" stroke-width="1.3"><circle cx="8" cy="8" r="6.5"/><path d="M8 4v4l2.5 1.5"/></g>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="wpgh-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Converts a timeframe attribute set into a [from, to] pair of Y-m-d dates in the site's timezone.
 * GitHub only answers one year per query, so ranges are capped at 365 days ending on the end date.
 *
 * @param array $attributes Block attributes (timeframe, year, startDate, endDate).
 * @return array{0:string,1:string}
 */
function wpgh_timeframe_range( $attributes ) {
	$today     = current_datetime()->setTime( 0, 0 );
	$timeframe = isset( $attributes['timeframe'] ) ? $attributes['timeframe'] : 'last_12_months';

	switch ( $timeframe ) {
		case 'this_month':
			$from = $today->modify( 'first day of this month' );
			$to   = $today;
			break;
		case 'last_3_months':
			$from = $today->modify( '-3 months +1 day' );
			$to   = $today;
			break;
		case 'last_6_months':
			$from = $today->modify( '-6 months +1 day' );
			$to   = $today;
			break;
		case 'this_year':
			$from = $today->setDate( (int) $today->format( 'Y' ), 1, 1 );
			$to   = $today;
			break;
		case 'year':
			$year = ! empty( $attributes['year'] ) ? (int) $attributes['year'] : (int) $today->format( 'Y' );
			$from = $today->setDate( $year, 1, 1 );
			$to   = min( $today, $today->setDate( $year, 12, 31 ) );
			break;
		case 'custom':
			$start = ! empty( $attributes['startDate'] ) ? date_create_immutable( substr( $attributes['startDate'], 0, 10 ), wp_timezone() ) : false;
			$end   = ! empty( $attributes['endDate'] ) ? date_create_immutable( substr( $attributes['endDate'], 0, 10 ), wp_timezone() ) : false;
			$to    = $end ? min( $end, $today ) : $today;
			$from  = $start ? $start : $to->modify( '-1 year +1 day' );
			break;
		case 'last_12_months':
		default:
			$from = $today->modify( '-1 year +1 day' );
			$to   = $today;
	}

	if ( $from > $to ) {
		$from = $to;
	}
	$earliest = $to->modify( '-364 days' );
	if ( $from < $earliest ) {
		$from = $earliest;
	}

	return array( $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) );
}

/**
 * Markup for one repository card (used by the Repo Card and Repo Grid blocks).
 *
 * @param array $repo Repository from WPGH_GitHub_Client::REPO_FIELDS.
 * @param array $show Which parts to show: description, topics, language, stars, forks, license, updated.
 * @return string HTML.
 */
function wpgh_render_repo_card( $repo, $show ) {
	$show = wp_parse_args(
		$show,
		array(
			'owner'       => false,
			'description' => true,
			'topics'      => true,
			'language'    => true,
			'stars'       => true,
			'forks'       => true,
			'license'     => false,
			'updated'     => false,
		)
	);

	$title = $show['owner'] ? $repo['nameWithOwner'] : $repo['name'];

	ob_start();
	?>
	<article class="wpgh-repo">
		<h3 class="wpgh-repo__title">
			<?php echo wpgh_icon( 'repo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a href="<?php echo esc_url( $repo['url'] ); ?>"><?php echo esc_html( $title ); ?></a>
			<?php if ( ! empty( $repo['isArchived'] ) ) : ?>
				<span class="wpgh-repo__badge"><?php esc_html_e( 'Archived', 'wpgh-blocks' ); ?></span>
			<?php endif; ?>
		</h3>

		<?php if ( $show['description'] && ! empty( $repo['description'] ) ) : ?>
			<p class="wpgh-repo__description"><?php echo esc_html( $repo['description'] ); ?></p>
		<?php endif; ?>

		<?php if ( $show['topics'] && ! empty( $repo['repositoryTopics']['nodes'] ) ) : ?>
			<ul class="wpgh-repo__topics">
				<?php foreach ( $repo['repositoryTopics']['nodes'] as $topic ) : ?>
					<li><?php echo esc_html( $topic['topic']['name'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<ul class="wpgh-repo__meta">
			<?php if ( $show['language'] && ! empty( $repo['primaryLanguage'] ) ) : ?>
				<li>
					<span class="wpgh-lang-dot" style="background-color: <?php echo esc_attr( $repo['primaryLanguage']['color'] ? $repo['primaryLanguage']['color'] : '#8b949e' ); ?>"></span>
					<?php echo esc_html( $repo['primaryLanguage']['name'] ); ?>
				</li>
			<?php endif; ?>
			<?php if ( $show['stars'] ) : ?>
				<li title="<?php esc_attr_e( 'Stars', 'wpgh-blocks' ); ?>">
					<?php echo wpgh_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( wpgh_compact_number( $repo['stargazerCount'] ) ); ?>
				</li>
			<?php endif; ?>
			<?php if ( $show['forks'] ) : ?>
				<li title="<?php esc_attr_e( 'Forks', 'wpgh-blocks' ); ?>">
					<?php echo wpgh_icon( 'fork' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( wpgh_compact_number( $repo['forkCount'] ) ); ?>
				</li>
			<?php endif; ?>
			<?php if ( $show['license'] && ! empty( $repo['licenseInfo']['spdxId'] ) && 'NOASSERTION' !== $repo['licenseInfo']['spdxId'] ) : ?>
				<li>
					<?php echo wpgh_icon( 'law' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( $repo['licenseInfo']['spdxId'] ); ?>
				</li>
			<?php endif; ?>
			<?php if ( $show['updated'] && ! empty( $repo['pushedAt'] ) ) : ?>
				<li>
					<?php
					/* translators: %s: relative time, e.g. "3 days ago". */
					echo esc_html( sprintf( __( 'Updated %s', 'wpgh-blocks' ), wpgh_time_ago( $repo['pushedAt'] ) ) );
					?>
				</li>
			<?php endif; ?>
		</ul>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * A CSS length, color or keyword from the Box panel, or '' if it isn't one we expect.
 *
 * @param mixed  $value Raw value.
 * @param string $kind  'length', 'color' or 'style'.
 * @return string
 */
function wpgh_box_value( $value, $kind ) {
	$value = is_string( $value ) || is_numeric( $value ) ? trim( (string) $value ) : '';
	if ( '' === $value ) {
		return '';
	}
	switch ( $kind ) {
		case 'length':
			return preg_match( '/^-?(\d+|\d*\.\d+)(px|em|rem|%|vw|vh|ch)?$/', $value ) ? $value : '';
		case 'color':
			return preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([\d\s.,%\/]+\)|var\(--wp--preset--color--[a-z0-9-]+\)|transparent|currentcolor)$/i', $value ) ? $value : '';
		case 'style':
			return in_array( $value, array( 'solid', 'dashed', 'dotted', 'double', 'none' ), true ) ? $value : '';
	}
	return '';
}

/**
 * Inline CSS for the block's Box settings: margin, padding, border and radius.
 * The editor builds the same rules in src/shared/box.js.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function wpgh_box_style( $attributes ) {
	$box   = isset( $attributes['box'] ) && is_array( $attributes['box'] ) ? $attributes['box'] : array();
	$sides = array( 'top', 'right', 'bottom', 'left' );
	$css   = '';

	foreach ( array( 'margin', 'padding' ) as $prop ) {
		foreach ( $sides as $side ) {
			$value = isset( $box[ $prop ][ $side ] ) ? wpgh_box_value( $box[ $prop ][ $side ], 'length' ) : '';
			if ( '' !== $value ) {
				$css .= "{$prop}-{$side}:{$value};";
			}
		}
	}

	// The border control stores either one border for all sides or one per side.
	$border = isset( $box['border'] ) && is_array( $box['border'] ) ? $box['border'] : array();
	foreach ( $sides as $side ) {
		$edge  = isset( $border[ $side ] ) && is_array( $border[ $side ] ) ? $border[ $side ] : $border;
		$width = isset( $edge['width'] ) ? wpgh_box_value( $edge['width'], 'length' ) : '';
		$color = isset( $edge['color'] ) ? wpgh_box_value( $edge['color'], 'color' ) : '';
		$style = isset( $edge['style'] ) ? wpgh_box_value( $edge['style'], 'style' ) : '';
		if ( '' !== $width ) {
			$css .= "border-{$side}-width:{$width};";
			// A width with no style would draw nothing.
			$style = '' !== $style ? $style : 'solid';
		}
		if ( '' !== $style ) {
			$css .= "border-{$side}-style:{$style};";
		}
		if ( '' !== $color ) {
			$css .= "border-{$side}-color:{$color};";
		}
	}

	$radius = isset( $box['radius'] ) ? wpgh_box_value( $box['radius'], 'length' ) : '';
	if ( '' !== $radius ) {
		$css .= "border-radius:{$radius};";
	}

	return $css;
}

/**
 * get_block_wrapper_attributes() plus the Box settings.
 *
 * @param array $attributes Block attributes.
 * @param array $extra      Extra 'class' and 'style'.
 * @return string
 */
function wpgh_wrapper_attributes( $attributes, $extra = array() ) {
	$style = wpgh_box_style( $attributes ) . ( isset( $extra['style'] ) ? $extra['style'] : '' );
	if ( '' !== $style ) {
		$extra['style'] = $style;
	}
	return get_block_wrapper_attributes( $extra );
}
