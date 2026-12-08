<?php
/**
 * Language Breakdown block. Sums language bytes across the user's own public,
 * non-fork repositories (the 100 most recently pushed).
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

$wpgh_languages = ( new WPGH_GitHub_Client() )->get_languages( $wpgh_login );
if ( is_wp_error( $wpgh_languages ) ) {
	echo wpgh_notice( $wpgh_languages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$wpgh_exclude = array_filter( array_map( 'strtolower', array_map( 'trim', explode( ',', (string) $attributes['exclude'] ) ) ) );
foreach ( array_keys( $wpgh_languages ) as $wpgh_name ) {
	if ( in_array( strtolower( $wpgh_name ), $wpgh_exclude, true ) ) {
		unset( $wpgh_languages[ $wpgh_name ] );
	}
}

$wpgh_total = array_sum( wp_list_pluck( $wpgh_languages, 'size' ) );
if ( ! $wpgh_total ) {
	echo wpgh_notice( __( 'No language data found for this user.', 'wpgh-blocks' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

// Top N, then everything else as "Other".
$wpgh_max   = max( 1, min( 12, (int) $attributes['maxLanguages'] ) );
$wpgh_slice = array_slice( $wpgh_languages, 0, $wpgh_max, true );
$wpgh_rest  = $wpgh_total - array_sum( wp_list_pluck( $wpgh_slice, 'size' ) );
if ( $wpgh_rest > 0 ) {
	$wpgh_slice[ __( 'Other', 'wpgh-blocks' ) ] = array(
		'size'  => $wpgh_rest,
		'color' => '#c9cdd2',
	);
}

$wpgh_items = array();
$wpgh_stops = array();
$wpgh_acc   = 0;
foreach ( $wpgh_slice as $wpgh_name => $wpgh_lang ) {
	$wpgh_pct     = $wpgh_lang['size'] / $wpgh_total * 100;
	$wpgh_color   = sanitize_hex_color( $wpgh_lang['color'] ) ? $wpgh_lang['color'] : '#8b949e';
	$wpgh_items[] = array(
		'name'  => $wpgh_name,
		'pct'   => $wpgh_pct,
		'color' => $wpgh_color,
	);
	$wpgh_stops[] = sprintf( '%s %.3f%% %.3f%%', $wpgh_color, $wpgh_acc, $wpgh_acc + $wpgh_pct );
	$wpgh_acc    += $wpgh_pct;
}

$wpgh_format_pct = static function ( $pct ) {
	return number_format_i18n( $pct, $pct < 10 ? 1 : 0 ) . '%';
};

$wpgh_summary = implode(
	', ',
	array_map(
		static function ( $item ) use ( $wpgh_format_pct ) {
			return $item['name'] . ' ' . $wpgh_format_pct( $item['pct'] );
		},
		$wpgh_items
	)
);

$wpgh_chart = 'donut' === $attributes['chart'] ? 'donut' : 'bar';
?>
<div <?php echo wpgh_wrapper_attributes( $attributes, array( 'class' => 'is-chart-' . $wpgh_chart ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wpgh-languages">
		<?php if ( 'donut' === $wpgh_chart ) : ?>
			<div class="wpgh-languages__donut" role="img" aria-label="<?php echo esc_attr( $wpgh_summary ); ?>" style="background: conic-gradient(<?php echo esc_attr( implode( ', ', $wpgh_stops ) ); ?>)"></div>
		<?php else : ?>
			<div class="wpgh-languages__bar" role="img" aria-label="<?php echo esc_attr( $wpgh_summary ); ?>">
				<?php foreach ( $wpgh_items as $wpgh_item ) : ?>
					<span style="<?php echo esc_attr( sprintf( 'flex-grow:%.3f;background-color:%s', $wpgh_item['pct'], $wpgh_item['color'] ) ); ?>" title="<?php echo esc_attr( $wpgh_item['name'] . ' ' . $wpgh_format_pct( $wpgh_item['pct'] ) ); ?>"></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $attributes['showLegend'] ) ) : ?>
			<ul class="wpgh-languages__legend" aria-hidden="true">
				<?php foreach ( $wpgh_items as $wpgh_item ) : ?>
					<li>
						<span class="wpgh-lang-dot" style="background-color: <?php echo esc_attr( $wpgh_item['color'] ); ?>"></span>
						<span class="wpgh-languages__name"><?php echo esc_html( $wpgh_item['name'] ); ?></span>
						<?php if ( ! empty( $attributes['showPercent'] ) ) : ?>
							<span class="wpgh-languages__pct"><?php echo esc_html( $wpgh_format_pct( $wpgh_item['pct'] ) ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
