<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Listings, city pages and area pages (communities, price ranges) in search
 * engines' sitemaps.
 *
 * Our own sitemap lives at /{slug}/sitemap.xml and works whatever SEO plugin
 * the site runs. It's announced three ways, so search engines find it
 * either way:
 *  - WordPress core's sitemap (wp-sitemap.xml), via SitemapProvider;
 *  - Yoast's and Rank Math's sitemap indexes. Both plugins switch core's
 *    sitemap off, so before 1.7.2 listings simply dropped out on those sites;
 *  - a Sitemap: line in robots.txt (covers All in One SEO, SEOPress and
 *    anything else).
 */
class Sitemap {

	const CACHE_KEY = 'sitemap_urls_v3';
	const CACHE_TTL = 3 * HOUR_IN_SECONDS;

	// Hard safety cap on the walk below — 200 pages * 50/page = 10,000
	// listings, well under the 50,000-URL limit for one sitemap file. A
	// client with more than that is far beyond what this walk-and-cache
	// approach should be doing without a dedicated "give me everything" API
	// endpoint; worth revisiting if it's ever hit.
	const MAX_WALK_PAGES = 200;

	public function init() {
		// wp_sitemaps_init (not the generic `init`) — the sitemaps subsystem
		// bootstraps lazily; wp_sitemaps_add_provider() doesn't exist yet on
		// plain `init`. Confirmed the hard way: registering on `init` threw
		// "Call to undefined function wp_sitemaps_add_provider()" against a
		// real WordPress install.
		add_action( 'wp_sitemaps_init', [ __CLASS__, 'register_provider' ] );
		add_filter( 'robots_txt', [ __CLASS__, 'robots_txt' ], 20, 2 );
		// WordPress would 301 /homes/sitemap.xml to /homes/sitemap.xml/ (trailing
		// slash), which then reads as a listing slug.
		add_filter( 'redirect_canonical', [ __CLASS__, 'no_trailing_slash' ] );
		add_filter( 'wpseo_sitemap_index', [ __CLASS__, 'index_entry' ] );
		add_filter( 'rank_math/sitemap/index', [ __CLASS__, 'index_entry' ], 11 );
	}

	/**
	 * Advertise nothing while the site shows sample homes (MLS not connected
	 * yet); every page is noindex then too (Seo::robots). (1.10.3)
	 */
	private static function has_listings() {
		return Settings::is_connected() && ! ApiClient::is_sample_data();
	}

	public static function register_provider( $sitemaps ) {
		if ( ! self::has_listings() ) {
			return;
		}
		$sitemaps->registry->add_provider( 'seamlessidx', new SitemapProvider() );
	}

	public static function no_trailing_slash( $redirect ) {
		return get_query_var( Rewrite::QV_ROUTE ) === 'sitemap' ? false : $redirect;
	}

	public static function url() {
		return home_url( '/' . Settings::get_slug() . '/sitemap.xml' );
	}

	public static function robots_txt( $output, $is_public ) {
		if ( ! $is_public || ! self::has_listings() ) {
			return $output;
		}
		return rtrim( $output ) . "\nSitemap: " . esc_url_raw( self::url() ) . "\n";
	}

	/** Our sitemap as one <sitemap> entry in Yoast's / Rank Math's sitemap index. */
	public static function index_entry( $xml ) {
		if ( ! self::has_listings() ) {
			return $xml;
		}
		$lastmod = '';
		foreach ( self::all_urls() as $entry ) {
			if ( $entry['lastmod'] && $entry['lastmod'] > $lastmod ) {
				$lastmod = $entry['lastmod'];
			}
		}
		return $xml . "<sitemap>\n\t<loc>" . esc_url( self::url() ) . "</loc>\n"
			. ( $lastmod ? "\t<lastmod>" . esc_html( $lastmod ) . "</lastmod>\n" : '' )
			. "</sitemap>\n";
	}

	/** Serves /{slug}/sitemap.xml (Render routes it here). */
	public static function render() {
		if ( ! Settings::is_connected() ) {
			status_header( 404 );
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( self::all_urls() as $entry ) {
			echo "\t<url><loc>" . esc_url( $entry['loc'] ) . '</loc>';
			// Omit lastmod entirely when unknown rather than an empty element.
			if ( $entry['lastmod'] ) {
				echo '<lastmod>' . esc_html( $entry['lastmod'] ) . '</lastmod>';
			}
			echo "</url>\n";
		}
		echo '</urlset>' . "\n";
	}

	/**
	 * The search page, city pages and every listing URL, cached for
	 * CACHE_TTL (sitemaps don't need to-the-minute freshness). A listing's
	 * lastmod is when the MLS last changed it (price, status, photos), not
	 * when it was listed, so a change is a signal to re-crawl.
	 *
	 * @return array<int, array{loc: string, lastmod: string}>
	 */
	public static function all_urls() {
		// Sample homes: an empty urlset (not cached, so real listings show up
		// as soon as the MLS connects).
		if ( ApiClient::is_sample_data() ) {
			return [];
		}
		$cached = Cache::get_fresh( self::CACHE_KEY );
		if ( $cached !== false ) {
			return $cached;
		}

		$urls = [ [ 'loc' => Rewrite::search_url(), 'lastmod' => '' ] ];

		// is_array() guards — the ApiClient calls can also return the
		// ApiClient::UNAUTHORIZED sentinel string.
		$cities = ApiClient::get_cities();
		foreach ( is_array( $cities ) ? ( $cities['cities'] ?? [] ) : [] as $c ) {
			if ( ! empty( $c['slug'] ) ) {
				$urls[] = [ 'loc' => Rewrite::city_url( $c['slug'] ), 'lastmod' => '' ];
			}
		}

		// Community and price-range pages (1.8.0) — only those that exist now.
		$areas = ApiClient::get_areas();
		foreach ( is_array( $areas ) ? ( $areas['cities'] ?? [] ) : [] as $c ) {
			if ( empty( $c['slug'] ) ) {
				continue;
			}
			foreach ( array_merge( $c['communities'] ?? [], $c['priceBands'] ?? [] ) as $a ) {
				if ( ! empty( $a['slug'] ) ) {
					$urls[] = [ 'loc' => Rewrite::area_url( $c['slug'], $a['slug'] ), 'lastmod' => '' ];
				}
			}
		}

		$page = 1;
		do {
			$result = ApiClient::search_listings( [ 'page' => $page, 'pageSize' => 50 ] );
			if ( ! is_array( $result ) || empty( $result['listings'] ) ) {
				break;
			}
			foreach ( $result['listings'] as $listing ) {
				$urls[] = [
					'loc'     => Rewrite::listing_url( Render::build_listing_slug( $listing ) ),
					'lastmod' => self::w3c_date( $listing['lastUpdated'] ?? ( $listing['listedDate'] ?? '' ) ),
				];
			}
			$has_more = ! empty( $result['hasMore'] );
			$page++;
		} while ( $has_more && $page <= self::MAX_WALK_PAGES );

		// Same TTL for fresh and stale: a slightly old sitemap on an API blip is fine.
		Cache::set( self::CACHE_KEY, $urls, self::CACHE_TTL, self::CACHE_TTL );
		return $urls;
	}

	private static function w3c_date( $raw ) {
		$ts = $raw ? strtotime( $raw ) : false;
		return $ts ? gmdate( 'c', $ts ) : '';
	}
}
