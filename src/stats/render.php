<?php
/**
 * Streak & Stats block. Figures cover the last 12 months, the longest span
 * GitHub returns in one request.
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

list( $wpgh_from, $wpgh_to ) = wpgh_timeframe_range( array( 'timeframe' => 'last_12_months' ) );

$wpgh_calendar = ( new WPGH_GitHub_Client() )->get_calendar( $wpgh_login, $wpgh_from, $wpgh_to );
if ( is_wp_error( $wpgh_calendar ) ) {
	echo wpgh_notice( $wpgh_calendar ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_days = $wpgh_calendar['days'];
ksort( $wpgh_days );

$wpgh_format_date = static function ( $ymd ) {
	return wp_date( 'M j', strtotime( $ymd . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
};

// Longest streak and best day in one pass.
$wpgh_longest       = 0;
$wpgh_longest_range = '';
$wpgh_run           = 0;
$wpgh_run_start     = '';
$wpgh_best_day      = '';
$wpgh_best_count    = 0;
$wpgh_active        = 0;
foreach ( $wpgh_days as $wpgh_date => $wpgh_count ) {
	if ( $wpgh_count > 0 ) {
		++$wpgh_active;
		if ( 0 === $wpgh_run ) {
			$wpgh_run_start = $wpgh_date;
		}
		++$wpgh_run;
		if ( $wpgh_run > $wpgh_longest ) {
			$wpgh_longest       = $wpgh_run;
			$wpgh_longest_range = $wpgh_format_date( $wpgh_run_start ) . ' – ' . $wpgh_format_date( $wpgh_date );
		}
		if ( $wpgh_count > $wpgh_best_count ) {
			$wpgh_best_count = $wpgh_count;
			$wpgh_best_day   = $wpgh_date;
		}
	} else {
		$wpgh_run = 0;
	}
}

// Current streak counts back from today; a quiet today doesn't break it yet.
$wpgh_current = 0;
$wpgh_dates   = array_reverse( array_keys( $wpgh_days ) );
foreach ( $wpgh_dates as $wpgh_i => $wpgh_date ) {
	if ( $wpgh_days[ $wpgh_date ] > 0 ) {
		++$wpgh_current;
	} elseif ( 0 !== $wpgh_i ) {
		break;
	}
}

$wpgh_num_days = max( 1, count( $wpgh_days ) );

$wpgh_days_label = static function ( $n ) {
	/* translators: %s: number of days. */
	return sprintf( _n( '%s day', '%s days', $n, 'wpgh-blocks' ), number_format_i18n( $n ) );
};

$wpgh_all_stats = array(
	'total'   => array(
		'value' => number_format_i18n( $wpgh_calendar['total'] ),
		'label' => __( 'Contributions', 'wpgh-blocks' ),
		'note'  => __( 'Last 12 months', 'wpgh-blocks' ),
	),
	'current' => array(
		'value' => $wpgh_days_label( $wpgh_current ),
		'label' => __( 'Current streak', 'wpgh-blocks' ),
		'note'  => '',
	),
	'longest' => array(
		'value' => $wpgh_days_label( $wpgh_longest ),
		'label' => __( 'Longest streak', 'wpgh-blocks' ),
		'note'  => $wpgh_longest_range,
	),
	'best'    => array(
		'value' => number_format_i18n( $wpgh_best_count ),
		'label' => __( 'Best day', 'wpgh-blocks' ),
		'note'  => $wpgh_best_day ? $wpgh_format_date( $wpgh_best_day ) : '',
	),
	'average' => array(
		'value' => number_format_i18n( $wpgh_calendar['total'] / $wpgh_num_days, 1 ),
		'label' => __( 'Per day on average', 'wpgh-blocks' ),
		'note'  => '',
	),
	'active'  => array(
		'value' => number_format_i18n( $wpgh_active ),
		'label' => __( 'Active days', 'wpgh-blocks' ),
		/* translators: %s: percentage of days. */
		'note'  => sprintf( __( '%s%% of days', 'wpgh-blocks' ), number_format_i18n( $wpgh_active / $wpgh_num_days * 100 ) ),
	),
);

$wpgh_shown = array_values( array_intersect( (array) $attributes['stats'], array_keys( $wpgh_all_stats ) ) );
$wpgh_count = count( $wpgh_shown );

// One row of up to four when wide; five or six make two rows of three.
// The stylesheet drops to two columns in narrow spaces such as sidebars.
$wpgh_wide_cols = $wpgh_count > 4 ? 3 : max( 1, $wpgh_count );

$wpgh_style = sprintf(
	'--wpgh-tiles:%d;--wpgh-tile-gap:%dpx;--wpgh-tile-pad:%dpx;--wpgh-tile-radius:%dpx;',
	$wpgh_wide_cols,
	max( 0, min( 64, (int) $attributes['tileGap'] ) ),
	max( 0, min( 64, (int) $attributes['tilePadding'] ) ),
	max( 0, min( 40, (int) $attributes['tileRadius'] ) )
);
$wpgh_tile_vars = array(
	'tileBackground' => '--wpgh-tile-bg',
	'tileValueColor' => '--wpgh-tile-value',
	'tileLabelColor' => '--wpgh-tile-label',
);
foreach ( $wpgh_tile_vars as $wpgh_attr => $wpgh_var ) {
	$wpgh_color = isset( $attributes[ $wpgh_attr ] ) ? wpgh_box_value( $attributes[ $wpgh_attr ], 'color' ) : '';
	if ( '' !== $wpgh_color ) {
		$wpgh_style .= "{$wpgh_var}:{$wpgh_color};";
	}
}
$wpgh_border = isset( $attributes['tileBorder'] ) && is_array( $attributes['tileBorder'] ) ? $attributes['tileBorder'] : array();
$wpgh_bw     = isset( $wpgh_border['width'] ) ? wpgh_box_value( $wpgh_border['width'], 'length' ) : '';
$wpgh_bs     = isset( $wpgh_border['style'] ) ? wpgh_box_value( $wpgh_border['style'], 'style' ) : '';
$wpgh_bc     = isset( $wpgh_border['color'] ) ? wpgh_box_value( $wpgh_border['color'], 'color' ) : '';
if ( '' !== $wpgh_bw ) {
	$wpgh_style .= sprintf( '--wpgh-tile-border:%s %s %s;', $wpgh_bw, $wpgh_bs ? $wpgh_bs : 'solid', $wpgh_bc ? $wpgh_bc : 'currentcolor' );
}

$wpgh_align = isset( $attributes['tileAlign'] ) && 'left' === $attributes['tileAlign'] ? 'left' : 'center';
?>
<div <?php echo wpgh_wrapper_attributes( $attributes, array( 'class' => 'is-align-' . $wpgh_align . ( empty( $attributes['showLabels'] ) ? ' has-hidden-labels' : '' ), 'style' => $wpgh_style ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<dl class="wpgh-stats">
		<?php foreach ( $wpgh_shown as $wpgh_key ) : ?>
			<?php $wpgh_stat = $wpgh_all_stats[ $wpgh_key ]; ?>
			<div class="wpgh-stat wpgh-stat--<?php echo esc_attr( $wpgh_key ); ?>">
				<dt class="<?php echo empty( $attributes['showLabels'] ) ? 'wpgh-screen-reader-text' : 'wpgh-stat__label'; ?>"><?php echo esc_html( $wpgh_stat['label'] ); ?></dt>
				<dd class="wpgh-stat__value"><?php echo esc_html( $wpgh_stat['value'] ); ?></dd>
				<?php if ( $wpgh_stat['note'] && ! empty( $attributes['showLabels'] ) ) : ?>
					<dd class="wpgh-stat__note"><?php echo esc_html( $wpgh_stat['note'] ); ?></dd>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</dl>
</div>
