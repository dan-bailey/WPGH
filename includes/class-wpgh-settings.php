<?php
/**
 * Settings page: GitHub token, default username, cache lifetime.
 *
 * @package WPGH_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders Settings → WPGH Blocks.
 */
class WPGH_Settings {

	const OPTION = 'wpgh_blocks_settings';

	/**
	 * Hooks the settings page into wp-admin.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_post_wpgh_clear_cache', array( $this, 'handle_clear_cache' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPGH_BLOCKS_DIR . 'wpgh-blocks.php' ), array( $this, 'action_links' ) );
	}

	/**
	 * Returns all stored settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$defaults = array(
			'token'            => '',
			'default_username' => '',
			'cache_minutes'    => 60,
		);
		return wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults );
	}

	/**
	 * The GitHub token. A WPGH_GITHUB_TOKEN constant in wp-config.php wins over the stored option.
	 *
	 * @return string
	 */
	public static function get_token() {
		if ( defined( 'WPGH_GITHUB_TOKEN' ) && WPGH_GITHUB_TOKEN ) {
			return (string) WPGH_GITHUB_TOKEN;
		}
		return (string) self::all()['token'];
	}

	/**
	 * Username blocks fall back to when they don't set one.
	 *
	 * @return string
	 */
	public static function get_default_username() {
		return (string) self::all()['default_username'];
	}

	/**
	 * Cache lifetime in seconds.
	 *
	 * @return int
	 */
	public static function get_cache_ttl() {
		return max( 5, (int) self::all()['cache_minutes'] ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Adds the page under Settings.
	 */
	public function add_page() {
		add_options_page(
			__( 'WPGH Blocks', 'wpgh-blocks' ),
			__( 'WPGH Blocks', 'wpgh-blocks' ),
			'manage_options',
			'wpgh-blocks',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=wpgh-blocks' ) ),
				esc_html__( 'Settings', 'wpgh-blocks' )
			)
		);
		return $links;
	}

	/**
	 * Registers the option and its fields.
	 */
	public function register() {
		register_setting(
			'wpgh_blocks',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section( 'wpgh_main', '', '__return_false', 'wpgh-blocks' );

		add_settings_field( 'token', __( 'GitHub token', 'wpgh-blocks' ), array( $this, 'field_token' ), 'wpgh-blocks', 'wpgh_main', array( 'label_for' => 'wpgh-token' ) );
		add_settings_field( 'default_username', __( 'Default GitHub username', 'wpgh-blocks' ), array( $this, 'field_username' ), 'wpgh-blocks', 'wpgh_main', array( 'label_for' => 'wpgh-username' ) );
		add_settings_field( 'cache_minutes', __( 'Cache duration', 'wpgh-blocks' ), array( $this, 'field_cache' ), 'wpgh-blocks', 'wpgh_main', array( 'label_for' => 'wpgh-cache' ) );
	}

	/**
	 * Sanitizes submitted settings. An empty token field keeps the existing token.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$current = self::all();
		$input   = (array) $input;

		$token = isset( $input['token'] ) ? trim( sanitize_text_field( $input['token'] ) ) : '';
		if ( ! empty( $input['remove_token'] ) ) {
			$token = '';
		} elseif ( '' === $token ) {
			$token = $current['token'];
		}

		$username = isset( $input['default_username'] ) ? WPGH_GitHub_Client::sanitize_login( $input['default_username'] ) : '';

		$cache = isset( $input['cache_minutes'] ) ? absint( $input['cache_minutes'] ) : 60;

		if ( $token !== $current['token'] || $username !== $current['default_username'] ) {
			WPGH_GitHub_Client::clear_cache();
		}

		return array(
			'token'            => $token,
			'default_username' => $username,
			'cache_minutes'    => min( 1440, max( 5, $cache ) ),
		);
	}

	/**
	 * Token field. The saved token is never printed back into the page.
	 */
	public function field_token() {
		$from_constant = defined( 'WPGH_GITHUB_TOKEN' ) && WPGH_GITHUB_TOKEN;
		$has_token     = '' !== self::all()['token'];

		if ( $from_constant ) {
			echo '<p><strong>' . esc_html__( 'Using the WPGH_GITHUB_TOKEN constant from wp-config.php.', 'wpgh-blocks' ) . '</strong></p>';
			return;
		}

		printf(
			'<input type="password" id="wpgh-token" name="%1$s[token]" value="" class="regular-text" autocomplete="off" placeholder="%2$s" />',
			esc_attr( self::OPTION ),
			esc_attr( $has_token ? __( 'Token saved — leave blank to keep it', 'wpgh-blocks' ) : 'github_pat_…' )
		);

		if ( $has_token ) {
			printf(
				'<p><label><input type="checkbox" name="%s[remove_token]" value="1" /> %s</label></p>',
				esc_attr( self::OPTION ),
				esc_html__( 'Remove saved token', 'wpgh-blocks' )
			);
		}

		echo '<p class="description">';
		printf(
			/* translators: %s: link to GitHub token settings. */
			esc_html__( 'Create a fine-grained personal access token at %s. It needs no permissions to read public data. GitHub requires a token for contribution data.', 'wpgh-blocks' ),
			'<a href="https://github.com/settings/personal-access-tokens/new" target="_blank" rel="noopener noreferrer">github.com/settings/personal-access-tokens</a>'
		);
		echo '<br />' . esc_html__( 'For extra security you can instead add define( \'WPGH_GITHUB_TOKEN\', \'…\' ); to wp-config.php.', 'wpgh-blocks' );
		echo '</p>';
	}

	/**
	 * Default username field.
	 */
	public function field_username() {
		printf(
			'<input type="text" id="wpgh-username" name="%1$s[default_username]" value="%2$s" class="regular-text" placeholder="octocat" /><p class="description">%3$s</p>',
			esc_attr( self::OPTION ),
			esc_attr( self::get_default_username() ),
			esc_html__( 'Used by any block that doesn\'t set its own username.', 'wpgh-blocks' )
		);
	}

	/**
	 * Cache duration field.
	 */
	public function field_cache() {
		printf(
			'<input type="number" id="wpgh-cache" name="%1$s[cache_minutes]" value="%2$d" min="5" max="1440" step="5" class="small-text" /> %3$s<p class="description">%4$s</p>',
			esc_attr( self::OPTION ),
			(int) self::all()['cache_minutes'],
			esc_html__( 'minutes', 'wpgh-blocks' ),
			esc_html__( 'How long GitHub responses are cached. If GitHub is unreachable, the last good copy is shown for up to a week.', 'wpgh-blocks' )
		);
	}

	/**
	 * Renders the settings page, including a connection check.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'WPGH Blocks', 'wpgh-blocks' ); ?></h1>
			<?php $this->render_status(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'wpgh_blocks' );
				do_settings_sections( 'wpgh-blocks' );
				submit_button();
				?>
			</form>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="wpgh_clear_cache" />
				<?php wp_nonce_field( 'wpgh_clear_cache' ); ?>
				<?php submit_button( __( 'Clear cached GitHub data', 'wpgh-blocks' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Shows whether the token works and how much rate limit is left.
	 */
	private function render_status() {
		if ( isset( $_GET['wpgh-cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Cache cleared.', 'wpgh-blocks' ) . '</p></div>';
		}

		if ( '' === self::get_token() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Add a GitHub token to start using the blocks.', 'wpgh-blocks' ) . '</p></div>';
			return;
		}

		$result = ( new WPGH_GitHub_Client() )->graphql( 'query { viewer { login } rateLimit { remaining limit } }', array(), 0 );
		if ( is_wp_error( $result ) ) {
			printf(
				'<div class="notice notice-error inline"><p>%s %s</p></div>',
				esc_html__( 'GitHub connection failed:', 'wpgh-blocks' ),
				esc_html( $result->get_error_message() )
			);
			return;
		}

		printf(
			'<div class="notice notice-success inline"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: GitHub login, 2: remaining requests, 3: request limit. */
					__( 'Connected to GitHub as %1$s. API budget: %2$d of %3$d remaining this hour.', 'wpgh-blocks' ),
					$result['viewer']['login'],
					$result['rateLimit']['remaining'],
					$result['rateLimit']['limit']
				)
			)
		);
	}

	/**
	 * Handles the "Clear cached GitHub data" button.
	 */
	public function handle_clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpgh-blocks' ) );
		}
		check_admin_referer( 'wpgh_clear_cache' );
		WPGH_GitHub_Client::clear_cache();
		wp_safe_redirect( admin_url( 'options-general.php?page=wpgh-blocks&wpgh-cleared=1' ) );
		exit;
	}
}
