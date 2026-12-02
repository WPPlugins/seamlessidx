<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Orchestrates rendering on template_redirect — a fully custom route that
 * bypasses WP_Query/theme templates for content entirely, but still calls
 * get_header()/get_footer() for chrome consistency with the active theme.
 *
 * Rejected alternatives (see plan doc for the full rationale): filtering
 * `the_content` on a real WP Page (fragile — client could edit/delete it,
 * cedes title/meta control to the Page + any active SEO plugin) and a
 * faked WP_Post via `template_include` (more hook coordination for
 * marginal benefit over this simpler approach).
 *
 * Every branch below resolves its HTTP status and fetches its data FIRST,
 * then calls status_header() BEFORE get_header() — found the hard way in
 * E2E testing against a real WordPress install: get_header() already
 * starts sending output (the theme's <head>), and status_header() called
 * any time after that silently fails ("headers already sent"), so a 404
 * was shipping as 200. Resolve-then-output, never interleaved.
 */
class Render {

	/** The listings on the search/city/area page being rendered (Seo::json_ld()'s ItemList). */
	public static $current_results = [];

	/** The area page being rendered (/api/v1/areas/{city}/{area}), for Seo. */
	public static $current_area = null;

	public function init() {
		add_action( 'wp', [ __CLASS__, 'not_the_home_page' ] );
		add_action( 'template_redirect', [ __CLASS__, 'maybe_render' ] );
	}

	/**
	 * Our routes have no post behind them, so WordPress's main query falls
	 * back to "the blog home" — is_home()/is_front_page() are true. Themes
	 * then print the site name as an <h1> (a second one next to the
	 * listing's address), add "home" body classes, and SEO plugins treat the
	 * page as the homepage. Runs on `wp`: after WP::handle_404() (which
	 * checks the query before this), before any theme output.
	 */
	public static function not_the_home_page( $wp ) {
		if ( ! get_query_var( Rewrite::QV_ROUTE ) ) {
			return;
		}
		global $wp_query;
		$wp_query->is_home = false;
		$wp_query->is_404  = false;
	}

	public static function maybe_render() {
		$route = get_query_var( Rewrite::QV_ROUTE );
		if ( ! $route ) {
			return;
		}

		// Sample homes (MLS not connected yet): a header as well as the robots
		// meta (Seo::robots), so an SEO plugin that takes over wp_robots can't
		// drop it. (1.10.3)
		if ( $route !== 'sitemap' && Settings::is_connected() && ApiClient::is_sample_data() ) {
			header( 'X-Robots-Tag: noindex, follow' );
		}

		if ( $route === 'sitemap' ) {
			// XML, not a themed page (404s itself when not connected).
			Sitemap::render();
		} elseif ( ! Settings::is_connected() ) {
			self::output( 200, 'error-unavailable', [ 'reason' => 'not_connected' ] );
		} elseif ( $route === 'search' ) {
			self::maybe_render_search();
		} elseif ( $route === 'city' ) {
			self::maybe_render_city();
		} elseif ( $route === 'area' ) {
			self::maybe_render_area();
		} elseif ( $route === 'listing' ) {
			self::maybe_render_listing();
		} elseif ( $route === 'terms' ) {
			// As a header as well as the robots meta (Seo::robots): an SEO plugin
			// that takes over wp_robots can't drop it.
			header( 'X-Robots-Tag: noindex, follow' );
			self::output( 200, 'listing-terms', [ 'brand' => ApiClient::get_brand() ] );
		}

		exit;
	}

	private static function maybe_render_search( array $extra_vars = [] ) {
		$brand  = ApiClient::get_brand();
		$args   = self::build_search_args();
		$result = ApiClient::search_listings( $args );

		if ( $result === ApiClient::UNAUTHORIZED ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'unauthorized' ], true );
			return;
		}
		if ( $result === null ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'api_unreachable' ], true );
			return;
		}

		self::$current_results = $result['listings'];
		self::output( 200, 'search-results', array_merge( [
			'brand'    => $brand,
			'listings' => $result['listings'],
			'page'     => $result['page'],
			'has_more' => $result['hasMore'],
			'args'     => $args,
		], $extra_vars ) );
	}

	/**
	 * A city landing page is the same search-results render, just with the
	 * city filter forced from the URL slug rather than a visitor-chosen
	 * pill — see templates/search-results.php's $city_context branch for
	 * the heading/SEO override this produces. The slug -> real city name
	 * lookup goes through ApiClient::get_cities() (the same list
	 * templates/partials/browse-by-area.php builds its links from), not a
	 * guess from the slug itself, so it always matches a real city with
	 * real inventory behind it.
	 */
	private static function maybe_render_city() {
		$slug   = get_query_var( Rewrite::QV_CITY );
		$cities = ApiClient::get_cities();

		// Same UNAUTHORIZED/null distinction as maybe_render_search() —
		// previously missing here entirely, so a failed get_cities() fell
		// through to the foreach below (empty array from the ?? []) and came
		// out as a plain 404 "not found", indistinguishable from a real
		// nonexistent city slug.
		if ( $cities === ApiClient::UNAUTHORIZED ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'unauthorized' ], true );
			return;
		}
		if ( $cities === null ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'api_unreachable' ], true );
			return;
		}

		$match = null;
		foreach ( ( $cities['cities'] ?? [] ) as $c ) {
			if ( ( $c['slug'] ?? '' ) === $slug ) {
				$match = $c;
				break;
			}
		}

		if ( ! $match ) {
			self::output( 404, 'error-unavailable', [ 'reason' => 'not_found' ] );
			return;
		}

		// build_search_args() reads $_GET directly — setting city (and state,
		// when known) here forces them into every downstream filter the same
		// as if a visitor had typed them, without needing a second
		// args-building code path. State matters once a client's inventory
		// spans more than one state and two cities happen to share a name.
		$_GET['city'] = $match['city'];
		if ( ! empty( $match['state'] ) ) {
			$_GET['state'] = $match['state'];
		}

		self::maybe_render_search( [ 'city_context' => $match ] );
	}

	/**
	 * An automatic area page (1.8.0): a community ("Oakmont Reserve") or a
	 * price range ("Under $300K") within a city, from /api/v1/areas — the
	 * same pages the hosted site has at /homes/{city}/{area}. They exist only
	 * while the area has enough active listings; otherwise 404.
	 */
	private static function maybe_render_area() {
		$city_slug = get_query_var( Rewrite::QV_CITY );
		$area_slug = get_query_var( Rewrite::QV_AREA );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
		$page = isset( $_GET['sidx_page'] ) ? max( 1, absint( $_GET['sidx_page'] ) ) : 1;
		$data = ApiClient::get_area( $city_slug, $area_slug, $page );

		if ( $data === ApiClient::UNAUTHORIZED ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'unauthorized' ], true );
			return;
		}
		if ( $data === null ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'api_unreachable' ], true );
			return;
		}
		// No such area — or a page number past the last page (an empty,
		// indexable page of nothing).
		if ( ! is_array( $data ) || empty( $data['kind'] ) || empty( $data['city']['slug'] ) || ( $page > 1 && empty( $data['listings'] ) ) ) {
			self::output( 404, 'error-unavailable', [ 'reason' => 'not_found' ] );
			return;
		}

		self::$current_area    = $data;
		self::$current_results = $data['listings'] ?? [];
		self::output( 200, 'search-results', [
			'brand'        => ApiClient::get_brand(),
			'listings'     => $data['listings'] ?? [],
			'page'         => (int) ( $data['page'] ?? 1 ),
			'has_more'     => ! empty( $data['hasMore'] ),
			'args'         => [ 'city' => $data['city']['city'] ?? '' ],
			'area_context' => $data,
		] );
	}

	/** The city's entry in /api/v1/areas (its communities and price bands), or null. */
	public static function areas_for_city( $city, $state ) {
		$areas = ApiClient::get_areas();
		foreach ( is_array( $areas ) ? ( $areas['cities'] ?? [] ) : [] as $c ) {
			if ( strcasecmp( (string) ( $c['city'] ?? '' ), (string) $city ) === 0 && ( empty( $state ) || empty( $c['state'] ) || strcasecmp( $c['state'], (string) $state ) === 0 ) ) {
				return $c;
			}
		}
		return null;
	}

	/** This site's city page for a city (from the same list as Browse by area), or null. */
	public static function city_page_url( $city, $state ) {
		$cities = ApiClient::get_cities();
		foreach ( is_array( $cities ) ? ( $cities['cities'] ?? [] ) : [] as $c ) {
			if ( ! empty( $c['slug'] ) && strcasecmp( (string) ( $c['city'] ?? '' ), (string) $city ) === 0 && ( empty( $state ) || empty( $c['state'] ) || strcasecmp( $c['state'], (string) $state ) === 0 ) ) {
				return Rewrite::city_url( $c['slug'] );
			}
		}
		return null;
	}

	private static function maybe_render_listing() {
		$slug   = get_query_var( Rewrite::QV_LISTING );
		$mls_id = self::mls_id_from_slug( $slug );
		$brand  = ApiClient::get_brand();
		$result = $mls_id ? ApiClient::get_listing( $mls_id ) : false;

		// UNAUTHORIZED MUST also be checked before the empty() check below,
		// same reasoning as the null check just after it — an invalid/revoked
		// key gets its own distinguishing page rather than looking like a
		// generic "temporarily unavailable" page or a false 404.
		if ( $result === ApiClient::UNAUTHORIZED ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'unauthorized' ], true );
			return;
		}
		// null MUST be checked before the empty() check below: null means
		// the platform is merely unreachable right now (a transient 503,
		// not a 404). empty(null['listing']) is ALSO true, same as
		// empty(false['listing']) — checking order matters, or a
		// nonexistent listing and an unreachable API become indistinguishable.
		if ( $result === null ) {
			self::output( 503, 'error-unavailable', [ 'reason' => 'api_unreachable' ], true );
			return;
		}
		// false: the platform definitively says this id doesn't exist (a
		// real 404, e.g. sold and removed). An array with no 'listing' key
		// shouldn't happen given the API's own contract, but is treated the
		// same defensively.
		if ( $result === false || empty( $result['listing'] ) ) {
			// Gone from the feed (sold, expired, withdrawn): old links in
			// alert emails, social posts and search results land on homes in
			// the same area instead of a dead end. 302, not 301: an MLS
			// number can come back (a reactivated listing), and browsers
			// cache 301s for good.
			wp_safe_redirect( self::dead_listing_target( $slug ), 302 );
			exit;
		}

		$listing = $result['listing'];

		// One address per listing. Links from SeamlessIDX itself (hotsheets,
		// alert and follow-up emails, flyers) only know the MLS number, so they
		// use /{slug}/home-{mlsId}/; an old link may carry an outdated address
		// part. Either way: 301 to the listing's full address, keeping any
		// query string (email tracking tags).
		$canonical_slug = self::build_listing_slug( $listing );
		if ( $slug !== $canonical_slug ) {
			$target = Rewrite::listing_url( $canonical_slug );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- only re-appended to a same-site URL, as the query string it already was.
			$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';
			wp_safe_redirect( $query !== '' ? $target . '?' . $query : $target, 301 );
			exit;
		}

		if ( self::is_listing_walled( $brand ) ) {
			self::output( 200, 'registration-wall-teaser', [
				'brand'   => $brand,
				'listing' => $listing,
			] );
			return;
		}

		self::output( 200, 'listing-detail', [
			'brand'      => $brand,
			'listing'    => $listing,
			'nearby'     => $result['nearby'] ?? [],
			'soldComps'  => $result['soldComps'] ?? [],
		] );
	}

	const VIEW_COUNT_COOKIE  = 'sidx_lv';
	const VIEW_COUNT_MAX_AGE = 60 * DAY_IN_SECONDS;
	// Mirrors src/lib/bot-detect.ts's CRAWLER_RE exactly.
	const CRAWLER_RE = '/googlebot|bingbot|slurp|duckduckbot|baiduspider|yandexbot|facebookexternalhit|twitterbot|linkedinbot|applebot|pinterestbot|semrushbot|ahrefsbot|google-inspectiontool/i';

	private static function is_known_crawler() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return (bool) preg_match( self::CRAWLER_RE, $ua );
	}

	/**
	 * Registration wall — mirrors src/app/listings/[...slug]/page.tsx's own
	 * isWalled computation, minus the buyer-session check: this plugin's own
	 * domain has no session for that account system at all (see
	 * save-login-modal.php's docblock), so every anonymous WP visitor is
	 * simply treated as logged-out, the same way the hosted site treats one.
	 * View counting is a plain httpOnly cookie incremented once per listing
	 * view, matching proxy.ts's own VIEW_COUNT_COOKIE name and 60-day expiry
	 * — the counters don't actually share state across domains, this is
	 * just parity of behavior/tuning, not a synced counter.
	 */
	/**
	 * Whether this client uses a registration wall at all. Crawlers always get
	 * the full listing (never the teaser), so when this is on the listing's
	 * structured data must say the content is gated (Seo::json_ld()) —
	 * otherwise Google can treat "full page for Googlebot, teaser for people"
	 * as cloaking.
	 */
	public static function wall_enabled( $brand ) {
		$mode = is_array( $brand ) ? ( $brand['registrationWallMode'] ?? 'off' ) : 'off';
		return $mode === 'hard' || $mode === 'soft';
	}

	private static function is_listing_walled( $brand ) {
		$mode  = $brand['registrationWallMode'] ?? 'off';
		$limit = $brand['registrationWallViewLimit'] ?? 3;

		if ( $mode !== 'hard' && $mode !== 'soft' ) {
			return false;
		}
		if ( self::is_known_crawler() ) {
			return false;
		}
		if ( $mode === 'hard' ) {
			return true;
		}

		// Soft mode — the view always counts, even on the request that trips
		// the wall (matches proxy.ts incrementing unconditionally before the
		// page component ever reads the resulting count).
		$current = isset( $_COOKIE[ self::VIEW_COUNT_COOKIE ] ) ? (int) $_COOKIE[ self::VIEW_COUNT_COOKIE ] : 0;
		$next    = $current + 1;
		setcookie( self::VIEW_COUNT_COOKIE, (string) $next, [
			'expires'  => time() + self::VIEW_COUNT_MAX_AGE,
			'path'     => '/',
			'httponly' => true,
			'samesite' => 'Lax',
			'secure'   => is_ssl(),
		] );

		return $next > $limit;
	}

	private static function output( $status, $template, array $vars, $retry_after = false ) {
		status_header( $status );
		if ( $retry_after ) {
			header( 'Retry-After: 300' ); // signals a transient outage to crawlers, not a permanent removal
		}
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			self::output_in_block_theme( $template, $vars );
			return;
		}
		get_header();
		self::render_template( $template, $vars );
		get_footer();
	}

	/**
	 * Block themes (Twenty Twenty-Three and later, and most new themes) have no
	 * header.php/footer.php: get_header() falls back to WordPress's old
	 * built-in theme-compat header — the site name as an <h1>, none of the
	 * theme's real header, menu or footer. So build the page the way a block
	 * template does: the theme's own "header" and "footer" template parts
	 * around our content.
	 *
	 * The parts are rendered BEFORE wp_head(), so the CSS for the blocks in
	 * them (navigation, site logo…) is enqueued in <head> like on any other
	 * page of the site, instead of arriving late in the footer. Wrapped in
	 * <header>/<footer> the way core's own templates wrap these parts.
	 */
	private static function output_in_block_theme( $template, array $vars ) {
		$part = static function ( $slug ) {
			ob_start();
			block_template_part( $slug );
			return ob_get_clean();
		};
		$header = $part( 'header' );
		$footer = $part( 'footer' );

		// Block themes get their <title> from WordPress's block-template loader
		// (which we bypass), not from title-tag support — without this the page
		// has no <title> at all. wp_get_document_title() runs our
		// pre_get_document_title filter (Seo::title()).
		if ( ! current_theme_supports( 'title-tag' ) ) {
			add_action(
				'wp_head',
				static function () {
					echo '<title>' . esc_html( wp_get_document_title() ) . '</title>' . "\n";
				},
				1
			);
		}

		// Render our content before wp_head() too: the title/meta filters and
		// templates already fetch through the API cache, and this keeps the
		// head/body order of operations the same as the classic path.
		ob_start();
		self::render_template( $template, $vars );
		$content = ob_get_clean();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'seamlessidx-block-theme' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<header class="wp-block-template-part"><?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup from the theme's own template part. ?></header>
	<main class="seamlessidx-block-theme-main">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our templates escape their own output. ?>
	</main>
	<footer class="wp-block-template-part"><?php echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup from the theme's own template part. ?></footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/** The MLS id is always the final hyphen-separated segment — see build_listing_slug(). */
	/**
	 * Where a removed listing's address sends visitors: its city's page while
	 * that city still has listings, otherwise the search page. Listing slugs
	 * are "{street}-{city}-{state}-{zip}-{mlsId}" (build_listing_slug), so
	 * the city is found by looking for "-{city}-{state}-" in the slug, using
	 * the same sanitize_title() that built it; the longest match wins
	 * ("salt-lake-city-ut" over "lake-city-ut"). Short links that only carry
	 * the MLS number (/home-{mlsId}/) go to the search page.
	 */
	public static function dead_listing_target( $slug ) {
		$cities = ApiClient::get_cities();
		$list   = is_array( $cities ) ? ( $cities['cities'] ?? [] ) : [];
		return self::dead_listing_target_from( (string) $slug, $list ) ?? Rewrite::search_url();
	}

	/** The pure part of dead_listing_target(): the city page URL, or null. */
	public static function dead_listing_target_from( $slug, array $cities ) {
		$parts = explode( '-', $slug );
		array_pop( $parts ); // the MLS id
		$haystack = '-' . implode( '-', $parts ) . '-';
		$best     = null;
		$best_len = 0;
		foreach ( $cities as $c ) {
			if ( empty( $c['slug'] ) || empty( $c['city'] ) ) {
				continue;
			}
			$needle = sanitize_title( $c['city'] . ' ' . ( $c['state'] ?? '' ) );
			if ( $needle !== '' && strlen( $needle ) > $best_len && strpos( $haystack, '-' . $needle . '-' ) !== false ) {
				$best     = $c['slug'];
				$best_len = strlen( $needle );
			}
		}
		return $best ? Rewrite::city_url( $best ) : null;
	}

	public static function mls_id_from_slug( $slug ) {
		$parts = explode( '-', (string) $slug );
		return end( $parts );
	}

	/**
	 * Whether this client's plan includes a feature. The server decides (see
	 * /api/v1/brand), so moving a feature between plans needs no plugin update.
	 * Anything the plan doesn't include is simply not shown to buyers.
	 */
	public static function has_feature( $brand, $feature ) {
		return is_array( $brand ) && ! empty( $brand['features'][ $feature ] );
	}

	/**
	 * The MLS number buyers and agents know. mlsId is the feed's record key,
	 * which is only for URLs and API calls; older API responses and demo data
	 * have no mlsNumber, so fall back to it.
	 */
	public static function mls_number( array $listing ) {
		return ! empty( $listing['mlsNumber'] ) ? $listing['mlsNumber'] : ( $listing['mlsId'] ?? '' );
	}

	/** {street-city-state-zip}-{mlsId}, e.g. "114-hidden-oak-dr-longwood-fl-32779-MFR801271527". */
	public static function build_listing_slug( array $listing ) {
		$address = $listing['address'];
		$slug    = sanitize_title( implode( ' ', [ $address['street'], $address['city'], $address['state'], $address['zip'] ] ) );
		return $slug . '-' . $listing['mlsId'];
	}

	/**
	 * Whitelists and sanitizes $_GET into the API's SearchFilters query
	 * params — the WP-side keys here (snake_case) are deliberately distinct
	 * from the API's own camelCase param names; see partials/search-bar.php
	 * for what actually sets each of these.
	 */
	private static function build_search_args() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public, read-only search filters.
		$args = [];

		if ( ! empty( $_GET['q'] ) ) {
			$args['q'] = sanitize_text_field( wp_unslash( $_GET['q'] ) );
		}
		if ( ! empty( $_GET['city'] ) ) {
			$args['city'] = sanitize_text_field( wp_unslash( $_GET['city'] ) );
		}
		if ( ! empty( $_GET['state'] ) ) {
			$args['state'] = sanitize_text_field( wp_unslash( $_GET['state'] ) );
		}
		if ( ! empty( $_GET['min_price'] ) ) {
			$args['minPrice'] = absint( $_GET['min_price'] );
		}
		if ( ! empty( $_GET['max_price'] ) ) {
			$args['maxPrice'] = absint( $_GET['max_price'] );
		}
		if ( ! empty( $_GET['beds'] ) ) {
			$args['minBeds'] = absint( $_GET['beds'] );
		}
		if ( ! empty( $_GET['baths'] ) ) {
			$args['minBaths'] = absint( $_GET['baths'] );
		}
		if ( ! empty( $_GET['status'] ) ) {
			$status = sanitize_text_field( wp_unslash( $_GET['status'] ) );
			// "Closed" (not "Sold") — the raw RESO StandardStatus value the
			// platform's Listing.status column actually stores.
			if ( in_array( $status, [ 'Active', 'Pending', 'Closed' ], true ) ) {
				$args['status'] = $status;
			}
		}
		if ( ! empty( $_GET['type'] ) && is_array( $_GET['type'] ) ) {
			$types = array_values( array_filter( array_map( 'sanitize_text_field', wp_unslash( $_GET['type'] ) ) ) );
			if ( $types ) {
				$args['propertyType'] = implode( ',', $types );
			}
		}
		if ( ! empty( $_GET['min_year_built'] ) ) {
			$args['minYearBuilt'] = absint( $_GET['min_year_built'] );
		}
		if ( ! empty( $_GET['max_days_on_market'] ) ) {
			$args['maxDaysOnMarket'] = absint( $_GET['max_days_on_market'] );
		}
		if ( ! empty( $_GET['pool'] ) ) {
			$args['pool'] = 'true';
		}
		if ( ! empty( $_GET['garage'] ) ) {
			$args['garage'] = 'true';
		}
		if ( ! empty( $_GET['open_house'] ) ) {
			$args['openHouse'] = 'true';
		}
		if ( ! empty( $_GET['virtual_tour'] ) ) {
			$args['virtualTour'] = 'true';
		}
		if ( ! empty( $_GET['max_payment'] ) ) {
			$payment = absint( preg_replace( '/[^\d]/', '', sanitize_text_field( wp_unslash( $_GET['max_payment'] ) ) ) );
			if ( $payment >= 300 && $payment <= 100000 ) {
				$args['maxPayment'] = $payment;
				if ( ! empty( $_GET['down'] ) ) {
					$args['down'] = (float) $_GET['down'];
				}
				if ( ! empty( $_GET['rate'] ) ) {
					$args['rate'] = (float) $_GET['rate'];
				}
			}
		}
		// Namespaced (sidx_page, not `page`) to avoid colliding with WP
		// core's own pagination query var.
		if ( ! empty( $_GET['sidx_page'] ) ) {
			$args['page'] = absint( $_GET['sidx_page'] );
		}

		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return $args;
	}

	public static function format_price( $amount ) {
		return '$' . number_format_i18n( (float) $amount, 0 );
	}

	/**
	 * Abbreviated form for filter dropdown option labels — "$450K", "$1.2M" —
	 * mirrors src/lib/price-options.ts's formatPriceOption() exactly so a
	 * client's price breakpoints read identically on both surfaces.
	 */
	public static function format_price_option( $amount ) {
		$amount = (float) $amount;
		if ( $amount >= 1000000 ) {
			$millions = $amount / 1000000;
			if ( fmod( $millions, 1 ) === 0.0 ) {
				$label = number_format( $millions, 0 );
			} else {
				// Strips at most one trailing zero, matching the JS side's
				// `.toFixed(2).replace(/0$/, "")` (1.50 -> "1.5", 1.25 stays).
				$label = preg_replace( '/0$/', '', number_format( $millions, 2 ) );
			}
			return '$' . $label . 'M';
		}
		return '$' . round( $amount / 1000 ) . 'K';
	}

	/**
	 * Map pin label — mirrors ListingsMapPanel.tsx's own
	 * `formatPrice(listing.listPrice).replace(",000", "K")` exactly,
	 * including its quirk of only collapsing a price that's an even
	 * multiple of $1,000 (e.g. "$549,000" -> "$549K", but "$549,500" stays
	 * "$549,500") — replicated as-is rather than "fixed" for pin-label
	 * parity with the platform's own map.
	 */
	public static function format_price_pin( $amount ) {
		return preg_replace( '/,000/', 'K', self::format_price( $amount ), 1 );
	}

	/** "2.5"/"2" — mirrors src/lib/utils.ts's bathsLabel() exactly. */
	public static function baths_label( $baths, $half ) {
		return $half > 0 ? $baths . '.5' : (string) $baths;
	}

	/** Mirrors ListingCard.tsx's statusColors map. Key is "Closed" (raw RESO StandardStatus), not "Sold" — that's display-label-only, see status_label(). */
	public static function status_color( $status ) {
		$map = [
			'Active'                 => '#22c55e',
			'Pending'                => '#eab308',
			'Closed'                 => '#6b7280',
			'Active Under Contract'  => '#f97316',
		];
		return $map[ $status ] ?? '#9ca3af';
	}

	/** "Closed" -> "Sold" for display; every other status already reads fine to a buyer as-is. */
	public static function status_label( $status ) {
		return 'Closed' === $status ? __( 'Sold', 'seamlessidx' ) : $status;
	}

	/** render_template() for other classes (the hotsheet shortcode). */
	public static function render_template_public( $name, array $vars = [] ) {
		self::render_template( $name, $vars );
	}

	private static function render_template( $name, array $vars = [] ) {
		// Deliberately not extract($vars) — explicit $template_vars keeps
		// every variable a template can use grep-able from its own top,
		// instead of appearing to come from nowhere.
		$template_vars = $vars;
		include SEAMLESSIDX_PATH . 'templates/' . $name . '.php';
	}
}
