<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Admin settings page (API key + search slug) via the WordPress Settings
 * API — gets nonce/CSRF handling for free via settings_fields(), rather
 * than a hand-rolled form. "Deactivate This Site" is deliberately a
 * separate admin-post.php action, not part of this form: it's not a
 * settings mutation, it's an action with its own side effects (purging
 * caches, clearing the stored key).
 */
class Settings {

	const OPTION_KEY = 'seamlessidx_settings';
	const DEFAULT_SLUG = 'property-search';

	public static function get_settings() {
		$defaults = [ 'api_key' => '', 'search_slug' => self::DEFAULT_SLUG ];
		return wp_parse_args( get_option( self::OPTION_KEY, [] ), $defaults );
	}

	public static function get_api_key() {
		return self::get_settings()['api_key'];
	}

	public static function get_slug() {
		$slug = self::get_settings()['search_slug'];
		return $slug ? $slug : self::DEFAULT_SLUG;
	}

	public static function is_connected() {
		return (bool) self::get_api_key();
	}

	public function init() {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'update_option_' . self::OPTION_KEY, [ $this, 'on_settings_updated' ], 10, 2 );
		add_action( 'admin_post_seamlessidx_deactivate_site', [ $this, 'handle_deactivate_site' ] );
		add_action( 'admin_post_seamlessidx_refresh', [ $this, 'handle_refresh' ] );
		add_action( 'admin_post_seamlessidx_connect_start', [ $this, 'handle_connect_start' ] );
		add_action( 'admin_post_seamlessidx_connect_return', [ $this, 'handle_connect_return' ] );
	}

	const CONNECT_URL = 'https://seamlessidx.com/portal/connect-wordpress';

	/** This site's origin (scheme://host[:port]) — what the connection is tied to. */
	private static function site_origin() {
		$parts = wp_parse_url( home_url() );
		$port  = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		return $parts['scheme'] . '://' . $parts['host'] . $port;
	}

	private static function state_key() {
		return 'seamlessidx_connect_state_' . get_current_user_id();
	}

	/**
	 * "Connect to SeamlessIDX": send this admin to their SeamlessIDX portal
	 * to approve connecting this site. A random state, remembered for this
	 * admin, comes back with the approval; the return address carries a
	 * WordPress nonce too.
	 */
	public function handle_connect_start() {
		check_admin_referer( 'seamlessidx_connect_start' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'seamlessidx' ) );
		}
		$state = wp_generate_password( 32, false, false );
		set_transient( self::state_key(), $state, 15 * MINUTE_IN_SECONDS );

		// add_query_arg, not wp_nonce_url: that one returns an HTML-escaped
		// URL (&amp;) meant for printing in a page, which breaks as a redirect target.
		$return = add_query_arg(
			[
				'action'   => 'seamlessidx_connect_return',
				'_wpnonce' => wp_create_nonce( 'seamlessidx_connect_return' ),
			],
			admin_url( 'admin-post.php' )
		);
		$url    = add_query_arg(
			[
				'site'   => rawurlencode( self::site_origin() ),
				'return' => rawurlencode( $return ),
				'state'  => rawurlencode( $state ),
			],
			self::CONNECT_URL
		);

		add_filter( 'allowed_redirect_hosts', [ __CLASS__, 'allow_seamlessidx_host' ] );
		wp_safe_redirect( $url );
		exit;
	}

	public static function allow_seamlessidx_host( $hosts ) {
		$hosts[] = 'seamlessidx.com';
		return $hosts;
	}

	/**
	 * Back from the approval: check the nonce and state, then swap the
	 * one-time code for an API key (server to server) and save it.
	 */
	public function handle_connect_return() {
		check_admin_referer( 'seamlessidx_connect_return' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'seamlessidx' ) );
		}
		$settings_url = admin_url( 'options-general.php?page=seamlessidx' );
		$state        = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code         = isset( $_GET['seamlessidx_code'] ) ? sanitize_text_field( wp_unslash( $_GET['seamlessidx_code'] ) ) : '';
		$expected     = get_transient( self::state_key() );
		delete_transient( self::state_key() );

		if ( ! $expected || ! is_string( $expected ) || ! hash_equals( $expected, $state ) || ! preg_match( '/^[A-Za-z0-9_-]{20,100}$/', $code ) ) {
			wp_safe_redirect( add_query_arg( 'seamlessidx_connect_error', 'state', $settings_url ) );
			exit;
		}

		$result = ApiClient::exchange_connect_code( $code, self::site_origin() );
		if ( is_wp_error( $result ) || ! preg_match( '/^[A-Za-z0-9_-]{16,128}$/', $result['api_key'] ) ) {
			wp_safe_redirect( add_query_arg( 'seamlessidx_connect_error', 'exchange', $settings_url ) );
			exit;
		}

		$settings            = self::get_settings();
		$settings['api_key'] = $result['api_key'];
		update_option( self::OPTION_KEY, $settings );
		update_option( 'seamlessidx_account_name', sanitize_text_field( $result['account'] ) );
		Cache::flush_all();

		wp_safe_redirect( add_query_arg( 'seamlessidx_connected', '1', $settings_url ) );
		exit;
	}

	public function add_settings_page() {
		add_options_page(
			__( 'SeamlessIDX', 'seamlessidx' ),
			__( 'SeamlessIDX', 'seamlessidx' ),
			'manage_options',
			'seamlessidx',
			[ $this, 'render_page' ]
		);
	}

	public function register_settings() {
		register_setting( 'seamlessidx', self::OPTION_KEY, [
			'type'              => 'array',
			'sanitize_callback' => [ $this, 'sanitize' ],
			'default'           => [ 'api_key' => '', 'search_slug' => self::DEFAULT_SLUG ],
		] );

		add_settings_section( 'seamlessidx_main', '', '__return_false', 'seamlessidx' );

		add_settings_field(
			'api_key',
			__( 'API Key', 'seamlessidx' ),
			[ $this, 'render_api_key_field' ],
			'seamlessidx',
			'seamlessidx_main'
		);

		add_settings_field(
			'search_slug',
			__( 'Default Search Page URL', 'seamlessidx' ),
			[ $this, 'render_slug_field' ],
			'seamlessidx',
			'seamlessidx_main'
		);
	}

	public function sanitize( $input ) {
		$current = self::get_settings();
		$out     = $current;

		// A blank submission means "leave the current key as-is" — the
		// rendered field only ever shows a masked placeholder, never the
		// real value, so there's nothing meaningful for the user to edit
		// unless they're deliberately replacing it.
		$submitted_key = isset( $input['api_key'] ) ? trim( (string) $input['api_key'] ) : '';
		if ( $submitted_key !== '' ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]{16,128}$/', $submitted_key ) ) {
				add_settings_error( self::OPTION_KEY, 'invalid_api_key', __( 'That doesn\'t look like a valid SeamlessIDX API key.', 'seamlessidx' ) );
			} else {
				$out['api_key'] = $submitted_key;
			}
		}

		$slug = isset( $input['search_slug'] ) ? sanitize_title( $input['search_slug'] ) : '';
		$out['search_slug'] = $slug ? $slug : self::DEFAULT_SLUG;

		if ( $out['search_slug'] !== $current['search_slug'] && get_page_by_path( $out['search_slug'] ) ) {
			add_settings_error(
				self::OPTION_KEY,
				'slug_collision',
				sprintf(
					/* translators: %s: the URL slug that collides with an existing page */
					__( 'Heads up: an existing WordPress page already uses the URL "%s" — that page will no longer be reachable at that address.', 'seamlessidx' ),
					esc_html( $out['search_slug'] )
				),
				'warning'
			);
		}

		return $out;
	}

	public function render_api_key_field() {
		$has_key   = self::is_connected();
		$masked    = $has_key ? '••••••••••••' . substr( self::get_api_key(), -4 ) : '';
		?>
		<input
			type="password"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_key]"
			value=""
			placeholder="<?php echo $has_key ? esc_attr( $masked . ' — ' . __( 'leave blank to keep', 'seamlessidx' ) ) : esc_attr__( 'Paste your SeamlessIDX API key', 'seamlessidx' ); ?>"
			class="regular-text"
			autocomplete="off"
		/>
		<p class="description">
			<?php esc_html_e( 'Find this in your SeamlessIDX portal under Settings → WordPress Integration.', 'seamlessidx' ); ?>
		</p>
		<?php if ( $has_key ) : ?>
			<p class="description">
				<?php
				/* translators: %s: last four characters of the API key. */
				echo esc_html( sprintf( __( 'Connected — key ending in %s.', 'seamlessidx' ), substr( self::get_api_key(), -4 ) ) );
				?>
			</p>
		<?php endif; ?>
		<?php
	}

	public function render_slug_field() {
		$slug = self::get_slug();
		?>
		<code><?php echo esc_html( home_url( '/' ) ); ?></code>
		<input
			type="text"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[search_slug]"
			value="<?php echo esc_attr( $slug ); ?>"
			class="regular-text"
		/>
		<code>/</code>
		<p class="description">
			<?php esc_html_e( 'This will be the primary search results page. Listing links live under this URL.', 'seamlessidx' ); ?>
		</p>
		<?php
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) return;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SeamlessIDX', 'seamlessidx' ); ?></h1>

			<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
				<div class="notice notice-error">
					<p>
						<strong><?php esc_html_e( 'Action needed:', 'seamlessidx' ); ?></strong>
						<?php
						printf(
							/* translators: %s: link to the Permalinks settings page */
							esc_html__( 'Your site\'s permalink structure is set to "Plain." SeamlessIDX\'s search and listing pages will not work until you switch to a different structure (e.g. "Post name") on the %s page.', 'seamlessidx' ),
							'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Permalinks settings', 'seamlessidx' ) . '</a>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['seamlessidx_connected'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a notice. ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Connected to SeamlessIDX. Your search is ready — open your search page to see it.', 'seamlessidx' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['seamlessidx_connect_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a notice. ?>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'That connection didn\'t go through — it may have taken longer than 10 minutes. Click Connect to SeamlessIDX to try again, or paste your API key below.', 'seamlessidx' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! self::is_connected() ) : ?>
				<div class="card" style="max-width:760px;padding:16px 20px;margin:16px 0">
					<h2 style="margin-top:0"><?php esc_html_e( 'Connect to SeamlessIDX', 'seamlessidx' ); ?></h2>
					<p><?php esc_html_e( 'Sign in to your SeamlessIDX portal and approve this site — no API key to copy.', 'seamlessidx' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="seamlessidx_connect_start" />
						<?php wp_nonce_field( 'seamlessidx_connect_start' ); ?>
						<?php submit_button( __( 'Connect to SeamlessIDX', 'seamlessidx' ), 'primary', 'submit', false ); ?>
					</form>
					<p class="description" style="margin-top:12px"><?php esc_html_e( 'Prefer to paste an API key? Use the field below.', 'seamlessidx' ); ?></p>
				</div>
			<?php else : ?>
				<?php $seamlessidx_account = get_option( 'seamlessidx_account_name', '' ); ?>
				<?php if ( $seamlessidx_account ) : ?>
					<p>
						<?php
						/* translators: %s: the SeamlessIDX account name. */
						echo esc_html( sprintf( __( 'Connected to SeamlessIDX as %s.', 'seamlessidx' ), $seamlessidx_account ) );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['seamlessidx_refreshed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a notice. ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Refreshed. Your site will now show your latest SeamlessIDX settings. If you use a page caching plugin, clear its cache too.', 'seamlessidx' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'seamlessidx' );
				do_settings_sections( 'seamlessidx' );
				submit_button( __( 'Save Your Changes', 'seamlessidx' ) );
				?>
			</form>

			<?php if ( self::is_connected() ) : ?>
				<hr />
				<h2><?php esc_html_e( 'Refresh from SeamlessIDX', 'seamlessidx' ); ?></h2>
				<p><?php esc_html_e( 'Your logo, colors and other settings come from your SeamlessIDX dashboard, and changes can take up to an hour to appear here. Refresh to show them right away.', 'seamlessidx' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="seamlessidx_refresh" />
					<?php wp_nonce_field( 'seamlessidx_refresh' ); ?>
					<?php submit_button( __( 'Refresh Now', 'seamlessidx' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php if ( self::is_connected() ) : ?>
				<hr />
				<h2><?php esc_html_e( 'Add a Search Bar to Any Page', 'seamlessidx' ); ?></h2>
				<p><?php esc_html_e( 'Paste one of these into a page, post or a Shortcode block — usually your home page. Visitors land on your search page. The button uses your Primary Color and the price choices come from your Display Options.', 'seamlessidx' ); ?></p>
				<table class="widefat striped" style="max-width:760px">
					<tbody>
						<tr><td><strong><?php esc_html_e( 'Minimal', 'seamlessidx' ); ?></strong> — <?php esc_html_e( 'just a search box', 'seamlessidx' ); ?></td><td><code>[seamlessidx_search_bar style="minimal"]</code></td></tr>
						<tr><td><strong><?php esc_html_e( 'With Filters', 'seamlessidx' ); ?></strong> — <?php esc_html_e( 'plus price, beds and property type', 'seamlessidx' ); ?></td><td><code>[seamlessidx_search_bar style="filters"]</code></td></tr>
						<tr><td><strong><?php esc_html_e( 'Wide', 'seamlessidx' ); ?></strong> — <?php esc_html_e( 'a full-width banner bar with your city shortcuts', 'seamlessidx' ); ?></td><td><code>[seamlessidx_search_bar style="wide"]</code></td></tr>
						<tr><td><strong><?php esc_html_e( 'Half-Page', 'seamlessidx' ); ?></strong> — <?php esc_html_e( 'a compact stacked card for a side-by-side hero', 'seamlessidx' ); ?></td><td><code>[seamlessidx_search_bar style="half"]</code></td></tr>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'The Half-Page title can be changed: [seamlessidx_search_bar style="half" heading="Search Orlando homes"]', 'seamlessidx' ); ?></p>
			<?php endif; ?>

			<?php if ( self::is_connected() ) : ?>
				<hr />
				<h2><?php esc_html_e( 'Deactivate This Plugin', 'seamlessidx' ); ?></h2>
				<p><?php esc_html_e( 'This unlinks this WordPress installation from your SeamlessIDX account. Your account and listings are not affected — this only stops rendering them here.', 'seamlessidx' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="seamlessidx_deactivate_site" />
					<?php wp_nonce_field( 'seamlessidx_deactivate_site' ); ?>
					<?php submit_button( __( 'Deactivate', 'seamlessidx' ), 'delete', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public function on_settings_updated( $old_value, $new_value ) {
		$old_slug = is_array( $old_value ) ? ( $old_value['search_slug'] ?? '' ) : '';
		$new_slug = is_array( $new_value ) ? ( $new_value['search_slug'] ?? '' ) : '';
		if ( $old_slug !== $new_slug ) {
			Rewrite::register();
			flush_rewrite_rules();
		}
	}

	public function handle_refresh() {
		check_admin_referer( 'seamlessidx_refresh' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'seamlessidx' ) );
		}

		Cache::flush_fresh();

		wp_safe_redirect( add_query_arg( 'seamlessidx_refreshed', '1', admin_url( 'options-general.php?page=seamlessidx' ) ) );
		exit;
	}

	public function handle_deactivate_site() {
		check_admin_referer( 'seamlessidx_deactivate_site' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'seamlessidx' ) );
		}

		// update_option() always runs the sanitize_option_{option} filter, even for
		// direct calls like this one — not just Settings API form submissions. Our own
		// sanitize() treats a blank api_key as "leave it as-is" (correct for the settings
		// form), which would silently undo this intentional clear. Bypass it for this write.
		remove_filter( 'sanitize_option_' . self::OPTION_KEY, [ $this, 'sanitize' ] );
		update_option( self::OPTION_KEY, [ 'api_key' => '', 'search_slug' => self::get_slug() ] );
		add_filter( 'sanitize_option_' . self::OPTION_KEY, [ $this, 'sanitize' ] );
		delete_option( 'seamlessidx_account_name' );

		Cache::flush_all();

		wp_safe_redirect( add_query_arg( 'seamlessidx_deactivated', '1', admin_url( 'options-general.php?page=seamlessidx' ) ) );
		exit;
	}
}
