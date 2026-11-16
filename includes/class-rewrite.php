<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Rewrite rules for the client-chosen search slug. flush_rewrite_rules()
 * rebuilds and persists the ENTIRE site's rule set — it must only ever run
 * from activation, deactivation, or an explicit slug change (see
 * Settings::on_settings_updated()), never on a normal request. register()
 * itself (populating the in-memory rules array on `init`) is cheap and
 * runs every request, same as WordPress's own rewrite rules for posts/pages.
 */
class Rewrite {

	const QV_ROUTE   = 'seamlessidx_route';
	const QV_LISTING = 'seamlessidx_listing_slug';
	const QV_CITY    = 'seamlessidx_city_slug';
	const QV_AREA    = 'seamlessidx_area_slug';

	public function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_filter( 'query_vars', [ __CLASS__, 'add_query_vars' ] );
	}

	public static function register() {
		$slug = preg_quote( Settings::get_slug(), '/' );

		add_rewrite_tag( '%' . self::QV_ROUTE . '%', '([^&]+)' );
		add_rewrite_tag( '%' . self::QV_LISTING . '%', '([^&]+)' );
		add_rewrite_tag( '%' . self::QV_CITY . '%', '([^&]+)' );
		add_rewrite_tag( '%' . self::QV_AREA . '%', '([^&]+)' );

		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?' . self::QV_ROUTE . '=search', 'top' );
		// City rule registered before the single-segment listing rule below —
		// harmless either way (a two-segment path like slug/city/orlando/
		// can never match the listing rule's single [^/]+ capture, since
		// that leaves a literal "/orlando/" unmatched), but keeping the more
		// specific rule first matches WP's own convention.
		// A community or price range within a city (1.8.0; see Render::maybe_render_area()).
		add_rewrite_rule( '^' . $slug . '/city/([^/]+)/([^/]+)/?$', 'index.php?' . self::QV_ROUTE . '=area&' . self::QV_CITY . '=$matches[1]&' . self::QV_AREA . '=$matches[2]', 'top' );
		add_rewrite_rule( '^' . $slug . '/city/([^/]+)/?$', 'index.php?' . self::QV_ROUTE . '=city&' . self::QV_CITY . '=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $slug . '/listing-terms/?$', 'index.php?' . self::QV_ROUTE . '=terms', 'top' );
		// Before the listing catch-all below, which would otherwise read "sitemap.xml" as a listing slug.
		add_rewrite_rule( '^' . $slug . '/sitemap\.xml$', 'index.php?' . self::QV_ROUTE . '=sitemap', 'top' );
		add_rewrite_rule( '^' . $slug . '/([^/]+)/?$', 'index.php?' . self::QV_ROUTE . '=listing&' . self::QV_LISTING . '=$matches[1]', 'top' );
	}

	public static function add_query_vars( $vars ) {
		$vars[] = self::QV_ROUTE;
		$vars[] = self::QV_LISTING;
		$vars[] = self::QV_CITY;
		$vars[] = self::QV_AREA;
		return $vars;
	}

	public static function search_url( $query_args = [] ) {
		$url = home_url( '/' . Settings::get_slug() . '/' );
		return $query_args ? add_query_arg( $query_args, $url ) : $url;
	}

	public static function terms_url() {
		return home_url( '/' . Settings::get_slug() . '/listing-terms/' );
	}

	public static function listing_url( $listing_slug ) {
		return home_url( '/' . Settings::get_slug() . '/' . $listing_slug . '/' );
	}

	public static function area_url( $city_slug, $area_slug ) {
		return home_url( '/' . Settings::get_slug() . '/city/' . $city_slug . '/' . $area_slug . '/' );
	}

	public static function city_url( $city_slug ) {
		return home_url( '/' . Settings::get_slug() . '/city/' . $city_slug . '/' );
	}
}
