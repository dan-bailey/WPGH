<?php
/**
 * Thin GitHub API client with caching.
 *
 * Every response is cached in a transient for the configured lifetime, and a
 * second "stale" copy is kept for a week so blocks keep rendering if GitHub
 * is down or the rate limit runs out.
 *
 * @package WPGH_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to api.github.com on behalf of the blocks.
 */
class WPGH_GitHub_Client {

	const API          = 'https://api.github.com';
	const GEN_OPTION   = 'wpgh_blocks_cache_gen';
	const STALE_TTL    = WEEK_IN_SECONDS;
	const LOGIN_REGEX  = '/^[A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9])){0,38}$/';
	const REPO_REGEX   = '/^[A-Za-z0-9_.-]{1,100}$/';

	/**
	 * Cleans a GitHub username, returning '' if it can't be valid.
	 *
	 * @param string $login Raw input.
	 * @return string
	 */
	public static function sanitize_login( $login ) {
		$login = ltrim( trim( (string) $login ), '@' );
		return preg_match( self::LOGIN_REGEX, $login ) ? $login : '';
	}

	/**
	 * Splits "owner/name" (or a github.com URL) into its parts.
	 *
	 * @param string $repo Raw input.
	 * @return array|null [ owner, name ] or null if invalid.
	 */
	public static function parse_repo( $repo ) {
		$repo  = preg_replace( '#^(https?://)?(www\.)?github\.com/#i', '', trim( (string) $repo ) );
		$parts = explode( '/', trim( preg_replace( '/\.git$/', '', $repo ), '/' ) );
		if ( count( $parts ) < 2 ) {
			return null;
		}
		$owner = self::sanitize_login( $parts[0] );
		$name  = preg_match( self::REPO_REGEX, $parts[1] ) ? $parts[1] : '';
		return ( $owner && $name ) ? array( $owner, $name ) : null;
	}

	/**
	 * Invalidates every cached response by bumping the cache generation.
	 * Works with or without a persistent object cache; old entries simply expire.
	 */
	public static function clear_cache() {
		update_option( self::GEN_OPTION, (int) get_option( self::GEN_OPTION, 0 ) + 1, false );
	}

	/**
	 * Runs a GraphQL query.
	 *
	 * @param string   $query     GraphQL query.
	 * @param array    $variables Query variables.
	 * @param int|null $ttl       Cache seconds; null for the configured default, 0 to skip caching.
	 * @return array|WP_Error The `data` member of the response.
	 */
	public function graphql( $query, array $variables = array(), $ttl = null ) {
		return $this->cached(
			'gql' . $query . wp_json_encode( $variables ),
			$ttl,
			function () use ( $query, $variables ) {
				$response = $this->request(
					'POST',
					'/graphql',
					wp_json_encode(
						array(
							'query'     => $query,
							'variables' => (object) $variables,
						)
					)
				);
				if ( is_wp_error( $response ) ) {
					return $response;
				}
				if ( ! empty( $response['errors'] ) ) {
					$error = $response['errors'][0];
					$code  = ( isset( $error['type'] ) && 'NOT_FOUND' === $error['type'] ) ? 'wpgh_not_found' : 'wpgh_graphql';
					return new WP_Error( $code, isset( $error['message'] ) ? $error['message'] : __( 'Unknown GitHub error.', 'wpgh-blocks' ) );
				}
				return isset( $response['data'] ) ? $response['data'] : array();
			}
		);
	}

	/**
	 * Runs a GET against the REST API.
	 *
	 * @param string   $path Path beginning with a slash, e.g. /users/octocat/events/public.
	 * @param int|null $ttl  Cache seconds; null for the configured default.
	 * @return array|WP_Error Decoded JSON.
	 */
	public function rest( $path, $ttl = null ) {
		return $this->cached(
			'rest' . $path,
			$ttl,
			function () use ( $path ) {
				return $this->request( 'GET', $path );
			}
		);
	}

	/**
	 * Cache wrapper with a long-lived stale fallback.
	 *
	 * @param string   $key   Unique request key.
	 * @param int|null $ttl   Cache seconds.
	 * @param callable $fetch Produces the fresh value or a WP_Error.
	 * @return mixed
	 */
	private function cached( $key, $ttl, callable $fetch ) {
		$ttl = null === $ttl ? WPGH_Settings::get_cache_ttl() : (int) $ttl;
		if ( 0 === $ttl ) {
			return $fetch();
		}

		$hash      = md5( $key . '|' . (int) get_option( self::GEN_OPTION, 0 ) . '|' . md5( WPGH_Settings::get_token() ) );
		$fresh_key = 'wpgh_' . $hash;
		$stale_key = 'wpgh_s_' . $hash;

		$value = get_transient( $fresh_key );
		if ( false !== $value ) {
			return $value;
		}

		$value = $fetch();
		if ( is_wp_error( $value ) ) {
			// "Not found" is a real answer, not an outage; don't paper over it.
			if ( 'wpgh_not_found' !== $value->get_error_code() ) {
				$stale = get_transient( $stale_key );
				if ( false !== $stale ) {
					return $stale;
				}
			}
			return $value;
		}

		set_transient( $fresh_key, $value, $ttl );
		set_transient( $stale_key, $value, self::STALE_TTL );
		return $value;
	}

	/**
	 * Performs an HTTP request against the API.
	 *
	 * @param string      $method HTTP method.
	 * @param string      $path   API path.
	 * @param string|null $body   Request body.
	 * @return array|WP_Error
	 */
	private function request( $method, $path, $body = null ) {
		$token = WPGH_Settings::get_token();
		if ( '' === $token ) {
			return new WP_Error( 'wpgh_no_token', __( 'No GitHub token is configured. Add one under Settings → WPGH Blocks.', 'wpgh-blocks' ) );
		}

		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => array(
				'Authorization'        => 'Bearer ' . $token,
				'Accept'               => 'application/vnd.github+json',
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'WPGH-Blocks/' . WPGH_BLOCKS_VERSION . '; ' . home_url(),
			),
		);
		if ( null !== $body ) {
			$args['body']                    = $body;
			$args['headers']['Content-Type'] = 'application/json';
		}

		$response = wp_remote_request( self::API . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 404 === $code ) {
			return new WP_Error( 'wpgh_not_found', __( 'Not found on GitHub.', 'wpgh-blocks' ) );
		}
		if ( 401 === $code ) {
			return new WP_Error( 'wpgh_bad_token', __( 'GitHub rejected the token. It may have expired.', 'wpgh-blocks' ) );
		}
		if ( 403 === $code || 429 === $code ) {
			return new WP_Error( 'wpgh_rate_limited', __( 'GitHub rate limit reached. Try again later.', 'wpgh-blocks' ) );
		}
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'wpgh_http', sprintf( __( 'GitHub returned an unexpected response (HTTP %d).', 'wpgh-blocks' ), $code ) );
		}

		return $data;
	}

	/* ---------------------------------------------------------------------
	 * Queries used by the blocks.
	 * ------------------------------------------------------------------ */

	/**
	 * Contribution calendar between two dates (GitHub allows at most one year per query).
	 *
	 * @param string $login User login.
	 * @param string $from  Y-m-d.
	 * @param string $to    Y-m-d.
	 * @return array|WP_Error [ 'total' => int, 'days' => [ 'Y-m-d' => count ] ]
	 */
	public function get_calendar( $login, $from, $to ) {
		$data = $this->graphql(
			'query($login: String!, $from: DateTime!, $to: DateTime!) {
				user(login: $login) {
					contributionsCollection(from: $from, to: $to) {
						contributionCalendar {
							totalContributions
							weeks { contributionDays { date contributionCount } }
						}
					}
				}
			}',
			array(
				'login' => $login,
				'from'  => $from . 'T00:00:00Z',
				'to'    => $to . 'T23:59:59Z',
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['user'] ) ) {
			return new WP_Error( 'wpgh_not_found', __( 'GitHub user not found.', 'wpgh-blocks' ) );
		}

		$calendar = $data['user']['contributionsCollection']['contributionCalendar'];
		$days     = array();
		foreach ( $calendar['weeks'] as $week ) {
			foreach ( $week['contributionDays'] as $day ) {
				if ( $day['date'] >= $from && $day['date'] <= $to ) {
					$days[ $day['date'] ] = (int) $day['contributionCount'];
				}
			}
		}

		return array(
			'total' => array_sum( $days ),
			'days'  => $days,
		);
	}

	/**
	 * Public profile for a user.
	 *
	 * @param string $login User login.
	 * @return array|WP_Error
	 */
	public function get_profile( $login ) {
		$data = $this->graphql(
			'query($login: String!) {
				user(login: $login) {
					login name bio company location websiteUrl url avatarUrl(size: 240) createdAt
					followers { totalCount }
					following { totalCount }
					repositories(privacy: PUBLIC, ownerAffiliations: OWNER) { totalCount }
				}
			}',
			array( 'login' => $login )
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		return empty( $data['user'] ) ? new WP_Error( 'wpgh_not_found', __( 'GitHub user not found.', 'wpgh-blocks' ) ) : $data['user'];
	}

	/**
	 * Fields fetched for every repository shown in a card.
	 */
	const REPO_FIELDS = 'name nameWithOwner description url homepageUrl stargazerCount forkCount isArchived pushedAt
		primaryLanguage { name color }
		licenseInfo { spdxId }
		repositoryTopics(first: 6) { nodes { topic { name } } }';

	/**
	 * A single repository.
	 *
	 * @param string $owner Owner login.
	 * @param string $name  Repository name.
	 * @return array|WP_Error
	 */
	public function get_repo( $owner, $name ) {
		$data = $this->graphql(
			'query($owner: String!, $name: String!) { repository(owner: $owner, name: $name) { ' . self::REPO_FIELDS . ' } }',
			array(
				'owner' => $owner,
				'name'  => $name,
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		return empty( $data['repository'] ) ? new WP_Error( 'wpgh_not_found', __( 'Repository not found.', 'wpgh-blocks' ) ) : $data['repository'];
	}

	/**
	 * A user's repositories: pinned, most starred, or most recently pushed.
	 *
	 * @param string $login  User login.
	 * @param string $source pinned|stars|recent.
	 * @param int    $count  How many.
	 * @return array|WP_Error List of repositories.
	 */
	public function get_user_repos( $login, $source, $count ) {
		$count = min( 30, max( 1, (int) $count ) );

		if ( 'pinned' === $source ) {
			$query = 'query($login: String!, $count: Int!) { user(login: $login) { pinnedItems(first: $count, types: REPOSITORY) { nodes { ... on Repository { ' . self::REPO_FIELDS . ' } } } } }';
			$path  = 'pinnedItems';
		} else {
			$order = 'recent' === $source ? 'PUSHED_AT' : 'STARGAZERS';
			$query = 'query($login: String!, $count: Int!) { user(login: $login) { repositories(first: $count, privacy: PUBLIC, ownerAffiliations: OWNER, isFork: false, orderBy: { field: ' . $order . ', direction: DESC }) { nodes { ' . self::REPO_FIELDS . ' } } } }';
			$path  = 'repositories';
		}

		$data = $this->graphql(
			$query,
			array(
				'login' => $login,
				'count' => $count,
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['user'] ) ) {
			return new WP_Error( 'wpgh_not_found', __( 'GitHub user not found.', 'wpgh-blocks' ) );
		}
		return $data['user'][ $path ]['nodes'];
	}

	/**
	 * Language totals (bytes) across a user's own public, non-fork repositories.
	 *
	 * @param string $login User login.
	 * @return array|WP_Error [ name => [ 'size' => int, 'color' => string ] ], largest first.
	 */
	public function get_languages( $login ) {
		$data = $this->graphql(
			'query($login: String!) {
				user(login: $login) {
					repositories(first: 100, privacy: PUBLIC, ownerAffiliations: OWNER, isFork: false, orderBy: { field: PUSHED_AT, direction: DESC }) {
						nodes { languages(first: 20, orderBy: { field: SIZE, direction: DESC }) { edges { size node { name color } } } }
					}
				}
			}',
			array( 'login' => $login )
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['user'] ) ) {
			return new WP_Error( 'wpgh_not_found', __( 'GitHub user not found.', 'wpgh-blocks' ) );
		}

		$totals = array();
		foreach ( $data['user']['repositories']['nodes'] as $repo ) {
			foreach ( $repo['languages']['edges'] as $edge ) {
				$name = $edge['node']['name'];
				if ( ! isset( $totals[ $name ] ) ) {
					$totals[ $name ] = array(
						'size'  => 0,
						'color' => $edge['node']['color'] ? $edge['node']['color'] : '#8b949e',
					);
				}
				$totals[ $name ]['size'] += (int) $edge['size'];
			}
		}
		uasort(
			$totals,
			static function ( $a, $b ) {
				return $b['size'] <=> $a['size'];
			}
		);
		return $totals;
	}

	/**
	 * Latest published (non-draft, non-prerelease) release of a repository.
	 *
	 * @param string $owner Owner login.
	 * @param string $name  Repository name.
	 * @return array|WP_Error
	 */
	public function get_latest_release( $owner, $name ) {
		$data = $this->graphql(
			'query($owner: String!, $name: String!) {
				repository(owner: $owner, name: $name) {
					nameWithOwner url
					latestRelease {
						name tagName url publishedAt descriptionHTML
						releaseAssets(first: 10) { nodes { name downloadUrl size downloadCount } }
					}
				}
			}',
			array(
				'owner' => $owner,
				'name'  => $name,
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['repository'] ) ) {
			return new WP_Error( 'wpgh_not_found', __( 'Repository not found.', 'wpgh-blocks' ) );
		}
		if ( empty( $data['repository']['latestRelease'] ) ) {
			return new WP_Error( 'wpgh_no_release', __( 'This repository has no published releases.', 'wpgh-blocks' ) );
		}
		return $data['repository'];
	}

	/**
	 * Recent public events for a user (REST only; GraphQL has no events feed).
	 *
	 * @param string $login User login.
	 * @return array|WP_Error
	 */
	public function get_events( $login ) {
		return $this->rest( '/users/' . rawurlencode( $login ) . '/events/public?per_page=100' );
	}
}
