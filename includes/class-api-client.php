<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * wp_remote_get wrapper for /api/v1/* — the only place this plugin talks to
 * the SeamlessIDX platform. Every call goes through Cache::get_fresh() /
 * a stale fallback on failure (see class-cache.php's docblock).
 */
class ApiClient {

	const API_BASE = 'https://seamlessidx.com/api/v1';

	const TTL_BRAND_FRESH  = HOUR_IN_SECONDS;
	const TTL_BRAND_STALE  = 48 * HOUR_IN_SECONDS;
	const TTL_SEARCH_FRESH = 5 * MINUTE_IN_SECONDS;
	const TTL_SEARCH_STALE = 30 * MINUTE_IN_SECONDS;
	const TTL_DETAIL_FRESH = 20 * MINUTE_IN_SECONDS;
	const TTL_DETAIL_STALE = 2 * HOUR_IN_SECONDS;
	const TTL_CITIES_FRESH = 6 * HOUR_IN_SECONDS;
	const TTL_CITIES_STALE = 24 * HOUR_IN_SECONDS;
	const TTL_AREAS_FRESH  = HOUR_IN_SECONDS;
	const TTL_AREAS_STALE  = 24 * HOUR_IN_SECONDS;
	// Nearby places, schools and flood zones barely change; a week of stale
	// fallback keeps the section up through any platform hiccup.
	const TTL_NEIGHBORHOOD_FRESH = 12 * HOUR_IN_SECONDS;
	const TTL_NEIGHBORHOOD_STALE = 7 * DAY_IN_SECONDS;

	// A dedicated sentinel (not `false` directly) so `request()`'s own
	// return type stays unambiguous internally — see get_listing()'s
	// docblock for why the public API distinguishes "not found" from
	// "unreachable" at all.
	private const NOT_FOUND = '__seamlessidx_not_found__';

	// Public (unlike NOT_FOUND, which is fully absorbed into `false` before
	// leaving this class) — Render needs to tell a genuinely invalid/revoked
	// API key apart from a merely-unreachable platform, so it can point the
	// site owner at Settings instead of a dead-end "try again shortly"
	// message that looks identical to a real outage. Only ever returned when
	// there's no stale cache left to fall back on either — see
	// cached_get_uncached().
	const UNAUTHORIZED = '__seamlessidx_unauthorized__';

	/**
	 * @return array|null Brand settings, or null if unavailable (no cache
	 *   at all) — for any reason, including an invalid/revoked key. Unlike
	 *   search/listing/city below, this is consumed in many places beyond
	 *   Render (SEO tags, enqueued assets, etc.) that only ever expected
	 *   array-or-null, so UNAUTHORIZED is deliberately absorbed into null
	 *   here rather than exposed — Render's own get_cities()/search_listings()/
	 *   get_listing() calls are what actually decide whether to show the
	 *   "unauthorized" page, not this one.
	 */
	public static function get_brand() {
		$result = self::cached_get( 'brand', '/brand', self::TTL_BRAND_FRESH, self::TTL_BRAND_STALE );
		return $result === self::UNAUTHORIZED ? null : $result;
	}

	/**
	 * True while the client's MLS isn't connected yet (every free trial), so
	 * search and listing pages show sample homes. Those pages stay out of
	 * search engines (Seo::robots, Render, Sitemap). Clears itself, within
	 * the brand cache's hour, once the MLS connects. (1.10.3)
	 */
	public static function is_sample_data() {
		$brand = self::get_brand();
		return is_array( $brand ) && ! empty( $brand['sampleData'] );
	}

	/**
	 * @param array $args Whitelisted/sanitized query args — see
	 *   templates/search-results.php, which builds this from $_GET.
	 * @return array|string|null {listings, page, pageSize, hasMore};
	 *   self::UNAUTHORIZED if the key is invalid/revoked and there's no
	 *   cached result to fall back on; null if merely unreachable.
	 */
	public static function search_listings( array $args ) {
		$key  = 'search_' . md5( wp_json_encode( $args ) );
		$path = '/listings?' . http_build_query( $args );
		return self::cached_get( $key, $path, self::TTL_SEARCH_FRESH, self::TTL_SEARCH_STALE );
	}

	/**
	 * @return array|string|false|null {listing, nearby} on success;
	 *   self::UNAUTHORIZED if the key is invalid/revoked and there's no
	 *   cached result to fall back on; false if the platform definitively
	 *   says this listing doesn't exist (a real 404 — e.g. sold and
	 *   removed); null if merely unreachable right now. Render::render_listing()
	 *   treats these very differently (a real 404 page vs. a transient "try
	 *   again shortly" page vs. an "unauthorized" page) — found the 404 case
	 *   the hard way in E2E testing, where a nonexistent MLS id was
	 *   incorrectly rendering as "temporarily unavailable" instead of 404.
	 */
	public static function get_listing( $mls_id ) {
		$key  = 'listing_' . sanitize_key( $mls_id );
		$path = '/listings/' . rawurlencode( $mls_id );
		return self::cached_get( $key, $path, self::TTL_DETAIL_FRESH, self::TTL_DETAIL_STALE );
	}

	/**
	 * @return array|string|null {cities: [{city,state,slug,count}, ...]};
	 *   self::UNAUTHORIZED if the key is invalid/revoked and there's no
	 *   cached result to fall back on; null if merely unreachable.
	 */
	public static function get_cities() {
		return self::cached_get( 'cities', '/cities', self::TTL_CITIES_FRESH, self::TTL_CITIES_STALE );
	}

	/**
	 * The client's automatic area pages: each city's communities and price
	 * bands (/api/v1/areas, 1.8.0). false when the platform doesn't have the
	 * endpoint yet (older server) — treated as "no area pages".
	 */
	public static function get_areas() {
		return self::cached_get( 'areas', '/areas', self::TTL_AREAS_FRESH, self::TTL_AREAS_STALE );
	}

	/**
	 * A listing's Neighborhood section (/api/v1/listings/{id}/neighborhood,
	 * 1.10.0): nearby places, nearest public schools (null when the plan
	 * doesn't include schools), FEMA flood zone. false = not found / an older
	 * platform without the endpoint; null = unreachable — either way the
	 * section is left out.
	 */
	public static function get_neighborhood( $mls_id ) {
		$key = 'nbhd_' . sanitize_key( $mls_id );
		return self::cached_get( $key, '/listings/' . rawurlencode( $mls_id ) . '/neighborhood', self::TTL_NEIGHBORHOOD_FRESH, self::TTL_NEIGHBORHOOD_STALE );
	}

	/** One of the client's hotsheets with its homes (/api/v1/hotsheets/{id}, 1.9.0); false = not theirs / gone. */
	public static function get_hotsheet( $id ) {
		$key = 'hotsheet_' . md5( (string) $id );
		return self::cached_get( $key, '/hotsheets/' . rawurlencode( (string) $id ), self::TTL_SEARCH_FRESH, self::TTL_SEARCH_STALE );
	}

	/** One area page's data (/api/v1/areas/{city}/{area}); false = no such area. */
	public static function get_area( $city_slug, $area_slug, $page = 1 ) {
		$page = max( 1, (int) $page );
		$key  = 'area_' . md5( $city_slug . '|' . $area_slug . '|' . $page );
		$path = '/areas/' . rawurlencode( $city_slug ) . '/' . rawurlencode( $area_slug ) . '?page=' . $page;
		return self::cached_get( $key, $path, self::TTL_SEARCH_FRESH, self::TTL_SEARCH_STALE );
	}

	/**
	 * Asked for only when a buyer clicks "Show AI insights" (see
	 * class-ai-insights.php). Never cached here: MLS Grid's AI Use Addendum
	 * requires that AI access can be cut off at any time, so a turned-off
	 * account must stop getting insights on the very next click.
	 *
	 * The longer timeout allows for generating a listing's first insights.
	 *
	 * @return array|null {insights: string} on success, null on anything else.
	 */
	public static function get_ai_insights( $mls_id ) {
		$response = self::request( '/listings/' . rawurlencode( $mls_id ) . '/ai-insights', 30 );
		return is_array( $response ) && ! empty( $response['insights'] ) ? $response : null;
	}

	/**
	 * Ask AI about a home. Never cached. The caller keeps the conversation.
	 *
	 * @return string|null The answer, or null on anything else.
	 */
	public static function ask_ai( $mls_id, array $turns ) {
		$api_key = Settings::get_api_key();
		if ( ! $api_key ) {
			return null;
		}

		$response = wp_remote_post(
			self::API_BASE . '/listings/' . rawurlencode( $mls_id ) . '/ask',
			[
				'timeout' => 30,
				'headers' => [
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [ 'messages' => $turns ] ),
			]
		);
		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $body ) && ! empty( $body['answer'] ) && is_string( $body['answer'] ) ? $body['answer'] : null;
	}

	// Per-request only (not persisted) — Seo (hooked to wp_head, which fires
	// during Render's own get_header() call, before Render has fetched
	// anything) and Render both end up asking for the same brand/listing
	// within one request. This avoids two transient lookups for the exact
	// same key in the exact same request; it's not a substitute for the
	// real transient cache above, which is what actually saves the remote call.
	private static $request_cache = [];

	private static function cached_get( $cache_key, $path, $fresh_ttl, $stale_ttl ) {
		if ( array_key_exists( $cache_key, self::$request_cache ) ) {
			return self::$request_cache[ $cache_key ];
		}

		$result = self::cached_get_uncached( $cache_key, $path, $fresh_ttl, $stale_ttl );
		self::$request_cache[ $cache_key ] = $result;
		return $result;
	}

	private static function cached_get_uncached( $cache_key, $path, $fresh_ttl, $stale_ttl ) {
		// Cache::get_fresh() itself returns false for "no such transient" —
		// can't reuse that sentinel for our own "definitively 404" value, so
		// a real 404 is never written into the fresh/stale transient cache
		// at all (nothing useful to cache; the next request just asks
		// again, which is fine, 404s are cheap).
		$fresh = Cache::get_fresh( $cache_key );
		if ( $fresh !== false ) {
			return $fresh;
		}

		$response = self::request( $path );
		if ( $response === self::NOT_FOUND ) {
			return false;
		}
		if ( $response !== null && $response !== self::UNAUTHORIZED ) {
			Cache::set( $cache_key, $response, $fresh_ttl, $stale_ttl );
			return $response;
		}

		// Same resilience for an invalid/revoked key as any other failure —
		// still prefer stale data over an error page if there's any to fall
		// back on. Only once that's exhausted does the specific reason
		// (unauthorized vs. merely unreachable) actually surface to Render.
		$stale = Cache::get_stale( $cache_key );
		if ( $stale !== false ) {
			return $stale;
		}
		return $response === self::UNAUTHORIZED ? self::UNAUTHORIZED : null;
	}

	private static function request( $path, $timeout = 8 ) {
		$api_key = Settings::get_api_key();
		if ( ! $api_key ) {
			return null;
		}

		$response = wp_remote_get(
			self::API_BASE . $path,
			[
				'timeout' => $timeout,
				'headers' => [
					'Authorization'            => 'Bearer ' . $api_key,
					// Where this site's listings live. SeamlessIDX saves it as the
					// client's Search Results Page URL if they haven't set one,
					// which takes their hosted subdomain out of search engines so
					// it doesn't compete with these pages (1.7.2).
					'X-SeamlessIDX-Search-Url' => Rewrite::search_url(),
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code === 404 ) {
			return self::NOT_FOUND;
		}
		if ( $code === 401 ) {
			return self::UNAUTHORIZED;
		}
		if ( $code !== 200 ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $body ) ? $body : null;
	}

	/**
	 * Submits a lead server-to-server via /api/v1/leads — the WordPress
	 * side of the "Ask a Question"/"Schedule a Tour" forms. Never called
	 * from the browser directly: the API key must never reach client-side
	 * JS (see includes/class-leads.php's admin-ajax handler, which is the
	 * only caller). No caching — this is a write, not a lookup.
	 *
	 * @return bool True on success.
	 */
	public static function submit_lead( array $payload ) {
		$api_key = Settings::get_api_key();
		if ( ! $api_key ) {
			return false;
		}

		$response = wp_remote_post(
			self::API_BASE . '/leads',
			[
				'timeout' => 8,
				'headers' => [
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( $payload ),
			]
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		return $code >= 200 && $code < 300;
	}

	/**
	 * "Connect to SeamlessIDX": swaps the one-time code from the client's
	 * approval in their SeamlessIDX portal for an API key, server to server,
	 * so the key never passes through a browser. The code works once, for 10
	 * minutes, and only for this site.
	 *
	 * @return array|\WP_Error [ 'api_key' => string, 'account' => string ] on success.
	 */
	public static function exchange_connect_code( $code, $site ) {
		$response = wp_remote_post(
			self::API_BASE . '/connect',
			[
				'timeout' => 15,
				'headers' => [ 'Content-Type' => 'application/json' ],
				'body'    => wp_json_encode( [ 'code' => $code, 'site' => $site ] ),
			]
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		$status = wp_remote_retrieve_response_code( $response );
		if ( $status < 200 || $status >= 300 || ! is_array( $body ) || empty( $body['api_key'] ) ) {
			return new \WP_Error( 'seamlessidx_connect_failed', 'exchange' );
		}
		return [
			'api_key' => (string) $body['api_key'],
			'account' => isset( $body['account'] ) ? (string) $body['account'] : '',
		];
	}

	/**
	 * Submits a saved-search alert server-to-server via
	 * /api/v1/saved-searches — the WordPress side of the "Save Search"
	 * modal. Same never-touches-the-browser reasoning as submit_lead().
	 *
	 * @return bool True on success.
	 */
	public static function submit_saved_search( array $payload ) {
		$api_key = Settings::get_api_key();
		if ( ! $api_key ) {
			return false;
		}

		$response = wp_remote_post(
			self::API_BASE . '/saved-searches',
			[
				'timeout' => 8,
				'headers' => [
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( $payload ),
			]
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		return $code >= 200 && $code < 300;
	}
}
