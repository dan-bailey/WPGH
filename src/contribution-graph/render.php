<?php
/**
 * Contribution Graph block.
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

list( $wpgh_from, $wpgh_to ) = wpgh_timeframe_range( $attributes );

$wpgh_calendar = ( new WPGH_GitHub_Client() )->get_calendar( $wpgh_login, $wpgh_from, $wpgh_to );
if ( is_wp_error( $wpgh_calendar ) ) {
	echo wpgh_notice( $wpgh_calendar ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

// Colors: five levels, from "none" to "most".
$wpgh_palettes = json_decode( file_get_contents( WPGH_BLOCKS_DIR . 'includes/palettes.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
$wpgh_scheme   = isset( $attributes['colorScheme'] ) ? $attributes['colorScheme'] : 'github';
if ( 'custom' === $wpgh_scheme ) {
	$wpgh_colors = array_map( 'sanitize_hex_color', (array) $attributes['customColors'] );
} elseif ( 'auto' === $wpgh_scheme || 'theme' === $wpgh_scheme ) {
	// Defined in the stylesheet: "auto" needs a media query, and "theme" uses
	// color-mix(), which WordPress strips from inline styles.
	$wpgh_colors = array();
} else {
	$wpgh_colors = isset( $wpgh_palettes[ $wpgh_scheme ] ) ? $wpgh_palettes[ $wpgh_scheme ]['colors'] : $wpgh_palettes['github']['colors'];
}

$wpgh_size   = max( 6, min( 40, (int) $attributes['squareSize'] ) );
$wpgh_gap    = max( 0, min( 12, (int) $attributes['squareGap'] ) );
$wpgh_radius = max( 0, min( 20, (int) $attributes['squareRadius'] ) );

$wpgh_style = sprintf( '--wpgh-size:%dpx;--wpgh-gap:%dpx;--wpgh-radius:%dpx;', $wpgh_size, $wpgh_gap, $wpgh_radius );
foreach ( $wpgh_colors as $wpgh_i => $wpgh_color ) {
	if ( $wpgh_color ) {
		$wpgh_style .= sprintf( '--wpgh-l%d:%s;', $wpgh_i, $wpgh_color );
	}
}

// Lay days out in week columns, padding the first week so rows line up with weekdays.
$wpgh_monday_first = isset( $attributes['weekStart'] ) && 'monday' === $attributes['weekStart'];
$wpgh_start        = new DateTimeImmutable( $wpgh_from );
$wpgh_end          = new DateTimeImmutable( $wpgh_to );
$wpgh_offset       = (int) $wpgh_start->format( $wpgh_monday_first ? 'N' : 'w' ) - ( $wpgh_monday_first ? 1 : 0 );
$wpgh_max          = $wpgh_calendar['days'] ? max( $wpgh_calendar['days'] ) : 0;

$wpgh_cells  = array();
$wpgh_months = array(); // column index => month label.
for ( $wpgh_i = 0; $wpgh_i < $wpgh_offset; $wpgh_i++ ) {
	$wpgh_cells[] = '<span class="wpgh-graph__cell is-empty"></span>';
}

for ( $wpgh_day = $wpgh_start; $wpgh_day <= $wpgh_end; $wpgh_day = $wpgh_day->modify( '+1 day' ) ) {
	$wpgh_key   = $wpgh_day->format( 'Y-m-d' );
	$wpgh_count = isset( $wpgh_calendar['days'][ $wpgh_key ] ) ? $wpgh_calendar['days'][ $wpgh_key ] : 0;
	$wpgh_level = ( $wpgh_count && $wpgh_max ) ? min( 4, (int) ceil( $wpgh_count / $wpgh_max * 4 ) ) : 0;
	$wpgh_col   = intdiv( count( $wpgh_cells ), 7 );

	if ( '01' === $wpgh_day->format( 'd' ) || $wpgh_day == $wpgh_start ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		$wpgh_months[ $wpgh_col ] = wp_date( 'M', $wpgh_day->getTimestamp() + 43200, new DateTimeZone( 'UTC' ) );
	}

	$wpgh_tip = sprintf(
		/* translators: 1: number of contributions, 2: date. */
		_n( '%1$s contribution on %2$s', '%1$s contributions on %2$s', $wpgh_count, 'wpgh-blocks' ),
		number_format_i18n( $wpgh_count ),
		wp_date( get_option( 'date_format' ), $wpgh_day->getTimestamp() + 43200, new DateTimeZone( 'UTC' ) )
	);

	$wpgh_cells[] = sprintf(
		'<span class="wpgh-graph__cell" data-level="%d" title="%s"></span>',
		$wpgh_level,
		esc_attr( $wpgh_tip )
	);
}

$wpgh_columns = (int) ceil( count( $wpgh_cells ) / 7 );

$wpgh_orientation = isset( $attributes['orientation'] ) && in_array( $attributes['orientation'], array( 'horizontal', 'vertical' ), true ) ? $attributes['orientation'] : 'auto';

// "Automatic" turns vertical when the squares would get too small, which
// depends on how many weeks there are; the stylesheet keys off these sizes.
if ( $wpgh_columns > 27 ) {
	$wpgh_weeks = 'l';
} elseif ( $wpgh_columns > 14 ) {
	$wpgh_weeks = 'm';
} else {
	$wpgh_weeks = 's';
}

$wpgh_classes = array(
	'is-scheme-' . sanitize_html_class( $wpgh_scheme ),
	'is-orientation-' . $wpgh_orientation,
	'is-weeks-' . $wpgh_weeks,
);
if ( ! empty( $attributes['fitWidth'] ) ) {
	$wpgh_classes[] = 'is-fit';
}
if ( ! empty( $attributes['showDayLabels'] ) ) {
	$wpgh_classes[] = 'has-day-labels';
}
if ( ! empty( $attributes['showMonthLabels'] ) ) {
	$wpgh_classes[] = 'has-month-labels';
}

$wpgh_summary = sprintf(
	/* translators: 1: number of contributions, 2: GitHub username, 3: start date, 4: end date. */
	_n( '%1$s contribution by %2$s between %3$s and %4$s', '%1$s contributions by %2$s between %3$s and %4$s', $wpgh_calendar['total'], 'wpgh-blocks' ),
	number_format_i18n( $wpgh_calendar['total'] ),
	$wpgh_login,
	wp_date( get_option( 'date_format' ), $wpgh_start->getTimestamp() + 43200, new DateTimeZone( 'UTC' ) ),
	wp_date( get_option( 'date_format' ), $wpgh_end->getTimestamp() + 43200, new DateTimeZone( 'UTC' ) )
);

$wpgh_day_names = $wpgh_monday_first
	? array( __( 'Mon', 'wpgh-blocks' ), '', __( 'Wed', 'wpgh-blocks' ), '', __( 'Fri', 'wpgh-blocks' ), '', '' )
	: array( '', __( 'Mon', 'wpgh-blocks' ), '', __( 'Wed', 'wpgh-blocks' ), '', __( 'Fri', 'wpgh-blocks' ), '' );
?>
<div <?php echo wpgh_wrapper_attributes( $attributes, array( 'class' => implode( ' ', $wpgh_classes ), 'style' => $wpgh_style ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wpgh-graph" style="--wpgh-cols:<?php echo (int) $wpgh_columns; ?>">
		<?php if ( ! empty( $attributes['showTotal'] ) ) : ?>
			<p class="wpgh-graph__total">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of contributions. */
						_n( '%s contribution', '%s contributions', $wpgh_calendar['total'], 'wpgh-blocks' ),
						number_format_i18n( $wpgh_calendar['total'] )
					)
				);
				?>
			</p>
		<?php endif; ?>

		<div class="wpgh-graph__body">
			<?php if ( ! empty( $attributes['showMonthLabels'] ) ) : ?>
				<div class="wpgh-graph__months" aria-hidden="true">
					<?php
					$wpgh_cols = array_keys( $wpgh_months );
					foreach ( $wpgh_cols as $wpgh_n => $wpgh_col ) {
						$wpgh_span = ( isset( $wpgh_cols[ $wpgh_n + 1 ] ) ? $wpgh_cols[ $wpgh_n + 1 ] : $wpgh_columns ) - $wpgh_col;
						// Skip labels squeezed between two others; the last one may run past the edge.
						if ( $wpgh_span < 2 && isset( $wpgh_cols[ $wpgh_n + 1 ] ) ) {
							continue;
						}
						printf(
							'<span style="--wpgh-at:%d;--wpgh-span:%d">%s</span>',
							(int) $wpgh_col + 1,
							(int) $wpgh_span,
							esc_html( $wpgh_months[ $wpgh_col ] )
						);
					}
					?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $attributes['showDayLabels'] ) ) : ?>
				<div class="wpgh-graph__days" aria-hidden="true">
					<?php foreach ( $wpgh_day_names as $wpgh_name ) : ?>
						<span><?php echo esc_html( $wpgh_name ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="wpgh-graph__cells" role="img" aria-label="<?php echo esc_attr( $wpgh_summary ); ?>">
				<?php echo implode( '', $wpgh_cells ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped above. ?>
			</div>
		</div>

		<?php if ( ! empty( $attributes['showLegend'] ) ) : ?>
			<div class="wpgh-graph__legend" aria-hidden="true">
				<span><?php esc_html_e( 'Less', 'wpgh-blocks' ); ?></span>
				<?php for ( $wpgh_i = 0; $wpgh_i <= 4; $wpgh_i++ ) : ?>
					<span class="wpgh-graph__cell" data-level="<?php echo (int) $wpgh_i; ?>"></span>
				<?php endfor; ?>
				<span><?php esc_html_e( 'More', 'wpgh-blocks' ); ?></span>
			</div>
		<?php endif; ?>
	</div>
</div>
