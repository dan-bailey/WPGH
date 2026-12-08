<?php
/**
 * Renders every block against canned GitHub responses, so rendering can be
 * checked without a token or network access.
 *
 * Usage: npx wp-env run cli wp eval-file wp-content/plugins/wp-github/tests/smoke-render.php
 * (the folder name matches your checkout's directory name).
 *
 * Writes the combined HTML to tests/output/smoke.html for eyeballing.
 *
 * @package WPGH_Blocks
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput

error_reporting( E_ALL ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting
set_error_handler(
	static function ( $severity, $message, $file, $line ) {
		echo "PHP NOTICE: {$message} in {$file}:{$line}\n";
		$GLOBALS['wpgh_smoke_failures'] = ( $GLOBALS['wpgh_smoke_failures'] ?? 0 ) + 1;
		return true;
	}
);

// Fake settings without touching the database.
add_filter(
	'pre_option_wpgh_blocks_settings',
	static function () {
		return array(
			'token'            => 'test-token',
			'default_username' => 'octocat',
			'cache_minutes'    => 60,
		);
	}
);
// Start from an empty cache. Cache keys include the token, so these fake
// responses never mix with real ones.
WPGH_GitHub_Client::clear_cache();

/**
 * Builds a year of fake contribution days.
 */
function wpgh_smoke_calendar( $from, $to ) {
	$weeks = array();
	$day   = new DateTimeImmutable( substr( $from, 0, 10 ) );
	$end   = new DateTimeImmutable( substr( $to, 0, 10 ) );
	$week  = array();
	$i     = 0;
	while ( $day <= $end ) {
		$week[] = array(
			'date'              => $day->format( 'Y-m-d' ),
			'contributionCount' => ( $i * 7 ) % 11 > 6 ? 0 : ( $i * 13 ) % 17,
		);
		if ( '6' === $day->format( 'w' ) ) {
			$weeks[] = array( 'contributionDays' => $week );
			$week    = array();
		}
		$day = $day->modify( '+1 day' );
		++$i;
	}
	if ( $week ) {
		$weeks[] = array( 'contributionDays' => $week );
	}
	return array(
		'totalContributions' => 0,
		'weeks'              => $weeks,
	);
}

$wpgh_repo = array(
	'name'             => 'hello-world',
	'nameWithOwner'    => 'octocat/hello-world',
	'description'      => 'My first repository <script>alert(1)</script>',
	'url'              => 'https://github.com/octocat/hello-world',
	'homepageUrl'      => '',
	'stargazerCount'   => 2345,
	'forkCount'        => 12,
	'isArchived'       => false,
	'pushedAt'         => gmdate( 'c', time() - 3 * DAY_IN_SECONDS ),
	'primaryLanguage'  => array(
		'name'  => 'PHP',
		'color' => '#4F5D95',
	),
	'licenseInfo'      => array( 'spdxId' => 'MIT' ),
	'repositoryTopics' => array( 'nodes' => array( array( 'topic' => array( 'name' => 'wordpress' ) ) ) ),
);

add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) use ( $wpgh_repo ) {
		if ( 0 !== strpos( $url, WPGH_GitHub_Client::API ) ) {
			return $pre;
		}
		$json = static function ( $data ) {
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( $data ),
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
			);
		};

		if ( false !== strpos( $url, '/events/public' ) ) {
			return $json(
				array(
					array(
						'type'       => 'PushEvent',
						'repo'       => array( 'name' => 'octocat/hello-world' ),
						'payload'    => array(
							'ref'  => 'refs/heads/main',
							'size' => 3,
						),
						'created_at' => gmdate( 'c', time() - 3600 ),
					),
					array(
						'type'       => 'PullRequestEvent',
						'repo'       => array( 'name' => 'octocat/hello-world' ),
						'payload'    => array(
							'action'       => 'closed',
							'number'       => 42,
							'pull_request' => array(
								'number'   => 42,
								'title'    => 'Fix <b>things</b>',
								'merged'   => true,
								'html_url' => 'https://github.com/octocat/hello-world/pull/42',
							),
						),
						'created_at' => gmdate( 'c', time() - 7200 ),
					),
					array(
						'type'       => 'WatchEvent',
						'repo'       => array( 'name' => 'WordPress/gutenberg' ),
						'payload'    => array( 'action' => 'started' ),
						'created_at' => gmdate( 'c', time() - DAY_IN_SECONDS ),
					),
					array(
						'type'       => 'CreateEvent',
						'repo'       => array( 'name' => 'octocat/new-thing' ),
						'payload'    => array(
							'ref_type' => 'repository',
							'ref'      => null,
						),
						'created_at' => gmdate( 'c', time() - 2 * DAY_IN_SECONDS ),
					),
					array(
						'type'       => 'GollumEvent',
						'repo'       => array( 'name' => 'octocat/wiki' ),
						'payload'    => array(),
						'created_at' => gmdate( 'c', time() - 3 * DAY_IN_SECONDS ),
					),
				)
			);
		}

		$body  = json_decode( $args['body'], true );
		$query = $body['query'];
		$vars  = $body['variables'];

		if ( false !== strpos( $query, 'contributionsCollection' ) ) {
			return $json( array( 'data' => array( 'user' => array( 'contributionsCollection' => array( 'contributionCalendar' => wpgh_smoke_calendar( $vars['from'], $vars['to'] ) ) ) ) ) );
		}
		if ( false !== strpos( $query, 'latestRelease' ) ) {
			return $json(
				array(
					'data' => array(
						'repository' => array(
							'nameWithOwner' => 'octocat/hello-world',
							'url'           => 'https://github.com/octocat/hello-world',
							'latestRelease' => array(
								'name'            => 'Version 2.0',
								'tagName'         => 'v2.0.0',
								'url'             => 'https://github.com/octocat/hello-world/releases/tag/v2.0.0',
								'publishedAt'     => gmdate( 'c' ),
								'descriptionHTML' => '<h2>What changed</h2><ul><li>Faster</li></ul><script>bad()</script>',
								'releaseAssets'   => array(
									'nodes' => array(
										array(
											'name'          => 'hello.zip',
											'downloadUrl'   => 'https://github.com/x.zip',
											'size'          => 123456,
											'downloadCount' => 5,
										),
									),
								),
							),
						),
					),
				)
			);
		}
		if ( false !== strpos( $query, 'languages(first' ) ) {
			$langs = array(
				array( 'PHP', '#4F5D95', 50000 ),
				array( 'JavaScript', '#f1e05a', 30000 ),
				array( 'CSS', '#563d7c', 8000 ),
				array( 'HTML', '#e34c26', 6000 ),
				array( 'Shell', '#89e051', 1000 ),
			);
			$edges = array_map(
				static function ( $l ) {
					return array(
						'size' => $l[2],
						'node' => array(
							'name'  => $l[0],
							'color' => $l[1],
						),
					);
				},
				$langs
			);
			return $json( array( 'data' => array( 'user' => array( 'repositories' => array( 'nodes' => array( array( 'languages' => array( 'edges' => $edges ) ) ) ) ) ) ) );
		}
		if ( false !== strpos( $query, 'pinnedItems' ) ) {
			return $json( array( 'data' => array( 'user' => array( 'pinnedItems' => array( 'nodes' => array( $wpgh_repo, $wpgh_repo ) ) ) ) ) );
		}
		if ( false !== strpos( $query, 'orderBy: { field: STARGAZERS' ) || false !== strpos( $query, 'orderBy: { field: PUSHED_AT' ) ) {
			return $json( array( 'data' => array( 'user' => array( 'repositories' => array( 'nodes' => array( $wpgh_repo, $wpgh_repo, $wpgh_repo ) ) ) ) ) );
		}
		if ( false !== strpos( $query, 'followers' ) ) {
			return $json(
				array(
					'data' => array(
						'user' => array(
							'login'        => 'octocat',
							'name'         => 'The Octocat',
							'bio'          => 'Loves code',
							'company'      => '@github',
							'location'     => 'San Francisco',
							'websiteUrl'   => 'octocat.example.com',
							'url'          => 'https://github.com/octocat',
							'avatarUrl'    => 'https://avatars.githubusercontent.com/u/583231',
							'createdAt'    => '2011-01-25T18:44:36Z',
							'followers'    => array( 'totalCount' => 12345 ),
							'following'    => array( 'totalCount' => 9 ),
							'repositories' => array( 'totalCount' => 8 ),
						),
					),
				)
			);
		}
		if ( false !== strpos( $query, 'repository(owner' ) ) {
			if ( 'missing' === $vars['name'] ) {
				return $json(
					array(
						'data'   => array( 'repository' => null ),
						'errors' => array(
							array(
								'type'    => 'NOT_FOUND',
								'message' => "Could not resolve to a Repository with the name 'octocat/missing'.",
							),
						),
					)
				);
			}
			return $json( array( 'data' => array( 'repository' => $wpgh_repo ) ) );
		}
		return $json( array( 'errors' => array( array( 'message' => 'Unmocked query' ) ) ) );
	},
	10,
	3
);

wp_set_current_user( 1 );

$wpgh_cases = array(
	'graph default'           => array( 'wpgh/contribution-graph', array() ),
	'graph this month monday' => array(
		'wpgh/contribution-graph',
		array(
			'timeframe'   => 'this_month',
			'weekStart'   => 'monday',
			'colorScheme' => 'ocean',
		),
	),
	'graph year fit theme'    => array(
		'wpgh/contribution-graph',
		array(
			'timeframe'   => 'year',
			'year'        => 2024,
			'fitWidth'    => true,
			'colorScheme' => 'theme',
		),
	),
	'graph custom 2y range'   => array(
		'wpgh/contribution-graph',
		array(
			'timeframe'    => 'custom',
			'startDate'    => '2023-01-01',
			'endDate'      => '2025-06-30',
			'colorScheme'  => 'custom',
			'customColors' => array( '#eeeeee', '#ff0000', 'not-a-color', '#00ff00', '#0000ff' ),
		),
	),
	'stats'                   => array( 'wpgh/stats', array( 'stats' => array( 'total', 'current', 'longest', 'best', 'average', 'active' ) ) ),
	'repo card'               => array( 'wpgh/repo-card', array( 'repo' => 'https://github.com/octocat/hello-world.git' ) ),
	'repo card missing'       => array( 'wpgh/repo-card', array( 'repo' => 'octocat/missing' ) ),
	'repo card bad input'     => array( 'wpgh/repo-card', array( 'repo' => 'nonsense' ) ),
	'profile'                 => array( 'wpgh/profile-card', array( 'layout' => 'vertical' ) ),
	'repo grid pinned'        => array( 'wpgh/repo-grid', array() ),
	'repo grid stars'         => array(
		'wpgh/repo-grid',
		array(
			'source'  => 'stars',
			'columns' => 3,
		),
	),
	'languages bar'           => array(
		'wpgh/language-breakdown',
		array(
			'maxLanguages' => 3,
			'exclude'      => 'html',
		),
	),
	'languages donut'         => array( 'wpgh/language-breakdown', array( 'chart' => 'donut' ) ),
	'release'                 => array( 'wpgh/latest-release', array( 'repo' => 'octocat/hello-world' ) ),
	'activity'                => array( 'wpgh/activity-feed', array() ),
	'box styles applied'      => array(
		'wpgh/repo-card',
		array(
			'repo' => 'octocat/hello-world',
			'box'  => array(
				'border'  => array(
					'top'    => array(
						'width' => '3px',
						'color' => '#ff0000',
						'style' => 'dashed',
					),
					'bottom' => array(
						'width' => '1px',
						'color' => 'red;background:url(x)',
					),
				),
				'radius'  => '8px',
				'padding' => array(
					'top'    => '10px',
					'right'  => '20px',
					'bottom' => '30px',
					'left'   => 'calc(1px);color:red',
				),
				'margin'  => array( 'top' => '-5px' ),
			),
		),
	),
	'stats tiles styled'      => array(
		'wpgh/stats',
		array(
			'tileBackground' => '#112233',
			'tileValueColor' => 'expression(alert(1))',
			'tileBorder'     => array(
				'width' => '2px',
				'color' => '#abcdef',
			),
			'tileGap'        => 999,
			'tileAlign'      => 'left',
		),
	),
	'graph vertical'          => array(
		'wpgh/contribution-graph',
		array(
			'orientation'   => 'vertical',
			'showDayLabels' => true,
		),
	),
);

$wpgh_html = '';
foreach ( $wpgh_cases as $wpgh_label => $wpgh_case ) {
	$wpgh_out = render_block(
		array(
			'blockName'    => $wpgh_case[0],
			'attrs'        => $wpgh_case[1],
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
	$wpgh_text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $wpgh_out ) ) );
	printf( "%-26s %6d bytes  %s\n", $wpgh_label, strlen( $wpgh_out ), mb_substr( $wpgh_text, 0, 90 ) );
	if ( preg_match( '/style="([^"]*)"/', $wpgh_out, $wpgh_m ) && preg_match( '/^(box|stats tiles)/', $wpgh_label ) ) {
		echo '  style: ' . $wpgh_m[1] . "\n";
	}
	if ( preg_match( '/url\(|expression|calc\(|color:red/i', $wpgh_out ) ) {
		echo "  !! unsanitized CSS in output\n";
		$GLOBALS['wpgh_smoke_failures'] = ( $GLOBALS['wpgh_smoke_failures'] ?? 0 ) + 1;
	}
	if ( false !== stripos( $wpgh_out, '<script' ) ) {
		echo "  !! unescaped <script> in output\n";
		$GLOBALS['wpgh_smoke_failures'] = ( $GLOBALS['wpgh_smoke_failures'] ?? 0 ) + 1;
	}
	$wpgh_html .= '<section><h2 style="font:12px monospace;color:#888">' . esc_html( $wpgh_label ) . "</h2>\n" . $wpgh_out . "</section>\n";
}

$wpgh_css = '';
foreach ( glob( WPGH_BLOCKS_DIR . 'build/*/style-index.css' ) as $wpgh_file ) {
	$wpgh_css .= file_get_contents( $wpgh_file );
}
$wpgh_dir = WPGH_BLOCKS_DIR . 'tests/output';
wp_mkdir_p( $wpgh_dir );
file_put_contents(
	$wpgh_dir . '/smoke.html',
	'<!doctype html><meta charset="utf-8"><title>WPGH smoke</title><style>body{font-family:system-ui;max-width:900px;margin:2em auto;padding:0 16px}section{margin-bottom:2.5em}' . $wpgh_css . '</style>' . $wpgh_html
);

echo "\nFailures: " . (int) ( $GLOBALS['wpgh_smoke_failures'] ?? 0 ) . "\n";
