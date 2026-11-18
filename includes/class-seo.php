<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Title/meta/canonical/robots/JSON-LD for the two virtual routes. Since
 * there's no real WP_Post backing these pages, WordPress core's own title
 * and meta machinery has nothing to work with — everything here is set
 * explicitly, guarded by current_route() so none of it ever touches a
 * normal post/page.
 *
 * No remove_action('wp_head', 'rel_canonical') needed: core's rel_canonical()
 * only prints on is_singular(), which these virtual routes never satisfy
 * (there's no real queried object) — so there's nothing to conflict with.
 */
class Seo {

	public function init() {
		// 99: after Yoast and Rank Math, which also filter the title (at 15).
		add_filter( 'pre_get_document_title', [ __CLASS__, 'title' ], 99 );
		add_action( 'wp_head', [ __CLASS__, 'meta_tags' ], 1 );
		add_action( 'template_redirect', [ __CLASS__, 'quiet_seo_plugins' ], 0 );
		add_action( 'wp_footer', [ __CLASS__, 'json_ld' ] );
		add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
	}

	/**
	 * Our pages aren't WordPress posts, so an SEO plugin sees them as the blog
	 * home and prints the homepage's description, canonical (pointing every
	 * listing at the homepage!), Open Graph tags and schema next to ours.
	 * On our routes only, switch their head output off; we print all of it
	 * ourselves (meta_tags(), json_ld()).
	 */
	public static function quiet_seo_plugins() {
		if ( ! self::current_route() ) {
			return;
		}
		// Yoast SEO: no presenters = nothing in <head> (title still goes through
		// pre_get_document_title, where ours runs last).
		add_filter( 'wpseo_frontend_presenters', '__return_empty_array', PHP_INT_MAX );
		add_filter( 'wpseo_json_ld_output', '__return_false', PHP_INT_MAX );
		// Rank Math: everything it prints goes through this action.
		remove_all_actions( 'rank_math/head' );
		// All in One SEO.
		add_filter( 'aioseo_disable', '__return_true', PHP_INT_MAX );
	}

	private static function current_route() {
		return get_query_var( Rewrite::QV_ROUTE );
	}

	private static function current_listing() {
		$slug   = get_query_var( Rewrite::QV_LISTING );
		$mls_id = $slug ? Render::mls_id_from_slug( $slug ) : null;
		if ( ! $mls_id ) {
			return null;
		}
		$result = ApiClient::get_listing( $mls_id );
		// is_array() guard (not just the usual null/false checks) — get_listing()
		// can now also return the ApiClient::UNAUTHORIZED sentinel string, and
		// array-accessing a string (['listing']) is an illegal-offset warning,
		// not a clean null. This just means no SEO override for this request,
		// same graceful degradation as the null/false cases already had.
		return is_array( $result ) ? ( $result['listing'] ?? null ) : null;
	}

	/**
	 * Mirrors src/lib/seo-template.ts's interpolateTemplate() exactly,
	 * including its behavior for a placeholder with no matching var: that
	 * regex matches any {word} shape and falls back to "" per-match rather
	 * than only replacing known keys, so an unrecognized/misspelled
	 * placeholder is blanked out instead of showing up literally in a
	 * client's page <title> or meta description.
	 */
	private static function interpolate( $template, array $vars ) {
		return preg_replace_callback(
			'/\{(\w+)\}/',
			function ( $matches ) use ( $vars ) {
				return $vars[ $matches[1] ] ?? '';
			},
			$template
		);
	}

	public static function title( $title ) {
		$route = self::current_route();
		if ( ! $route ) {
			return $title;
		}

		if ( $route === 'terms' ) {
			return __( 'Listing Data Terms', 'seamlessidx' );
		}

		if ( $route === 'area' ) {
			return Render::$current_area ? self::area_heading( Render::$current_area ) : $title;
		}

		if ( $route === 'listing' ) {
			$listing = self::current_listing();
			if ( ! $listing ) {
				return __( 'Listing Not Found', 'seamlessidx' );
			}
			return sprintf(
				'%1$s — %2$s Bed %3$s at %4$s, %5$s, %6$s',
				Render::format_price( $listing['listPrice'] ),
				$listing['beds'],
				$listing['propertyType'],
				$listing['address']['street'],
				$listing['address']['city'],
				$listing['address']['state']
			);
		}

		$brand = ApiClient::get_brand();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
		$city  = isset( $_GET['city'] ) ? sanitize_text_field( wp_unslash( $_GET['city'] ) ) : '';
		// Set by Render::maybe_render_city() on the city route — matches
		// src/app/listings/city/[citySlug]/page.tsx's own vars, which also
		// includes {state} (the hosted site's generic /listings search page
		// doesn't have a state to offer, so it omits it too — same as here).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$template = $brand['metaTitleTemplate'] ?? null;

		if ( $template ) {
			return self::interpolate( $template, [ 'city' => $city, 'state' => $state, 'brand' => $brand['name'] ?? '' ] );
		}

		return $city
			? sprintf( /* translators: %s: city name */ __( 'Homes for Sale in %s', 'seamlessidx' ), $city )
			: __( 'Browse Homes for Sale — MLS Listings Search', 'seamlessidx' );
	}

	public static function meta_tags() {
		$route = self::current_route();
		if ( ! $route ) {
			return;
		}

		$description = '';
		$canonical   = '';

		if ( $route === 'terms' ) {
			$canonical = Rewrite::terms_url();
		} elseif ( $route === 'area' ) {
			$area = Render::$current_area;
			if ( $area ) {
				$description = self::area_summary( $area ) . ' ' . __( 'Live MLS listings with photos, prices and details.', 'seamlessidx' );
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
				$page      = isset( $_GET['sidx_page'] ) ? absint( $_GET['sidx_page'] ) : 1;
				$canonical = Rewrite::area_url( $area['city']['slug'], $area['slug'] );
				if ( $page > 1 ) {
					$canonical = add_query_arg( 'sidx_page', $page, $canonical );
				}
			}
		} elseif ( $route === 'listing' ) {
			$slug      = get_query_var( Rewrite::QV_LISTING );
			$listing   = self::current_listing();
			$canonical = Rewrite::listing_url( $slug );
			if ( $listing ) {
				$description = ! empty( $listing['description'] )
					? mb_substr( wp_strip_all_tags( $listing['description'] ), 0, 155 )
					: sprintf(
						/* translators: 1: beds, 2: baths, 3: property type (lowercase), 4: city, 5: state */
						__( '%1$s bed, %2$s bath %3$s in %4$s, %5$s.', 'seamlessidx' ),
						$listing['beds'],
						$listing['baths'],
						strtolower( $listing['propertyType'] ),
						$listing['address']['city'],
						$listing['address']['state']
					);
			}
		} else {
			$brand     = ApiClient::get_brand();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
			$city      = isset( $_GET['city'] ) ? sanitize_text_field( wp_unslash( $_GET['city'] ) ) : '';
			// A city landing page's canonical must point at ITS OWN URL, not
			// the generic search page — pointing it at search_url() would
			// tell Google not to index the city page at all, defeating the
			// entire reason it exists as a distinct route.
			$city_slug = get_query_var( Rewrite::QV_CITY );
			$canonical = self::list_canonical( $city_slug );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
			$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
			$template  = $brand['metaDescriptionTemplate'] ?? null;
			$description = $template
				? self::interpolate( $template, [ 'city' => $city, 'state' => $state, 'brand' => $brand['name'] ?? '' ] )
				: __( 'Search MLS-powered real estate listings with price, beds/baths filters, and instant results.', 'seamlessidx' );
		}

		if ( $description ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		}
		if ( $canonical ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
		}
		if ( $route !== 'terms' ) {
			self::social_tags( $route, $canonical, $description );
		}
	}

	/**
	 * Open Graph + Twitter card tags, so a listing shared in a text, on
	 * Facebook or in Slack shows its photo, price and address. (Yoast and
	 * Rank Math would otherwise print the homepage's, and quiet_seo_plugins()
	 * switches theirs off on our pages.)
	 */
	private static function social_tags( $route, $url, $description ) {
		$brand = ApiClient::get_brand();
		$site  = is_array( $brand ) ? ( ( $brand['siteTitle'] ?? '' ) ?: ( $brand['name'] ?? '' ) ) : '';
		$site  = $site ?: get_bloginfo( 'name' );
		$image = is_array( $brand ) ? ( $brand['logoUrl'] ?? '' ) : '';
		$type  = 'website';
		if ( $route === 'listing' ) {
			$listing = self::current_listing();
			if ( $listing ) {
				$image = $listing['photos'][0]['url'] ?? $image;
				$type  = 'article';
			}
		}
		$tags = [
			'og:type'             => $type,
			'og:site_name'        => $site,
			'og:title'            => self::title( '' ),
			'og:description'      => $description,
			'og:url'              => $url,
			'og:image'            => $image,
			'twitter:card'        => $image ? 'summary_large_image' : 'summary',
			'twitter:title'       => self::title( '' ),
			'twitter:description' => $description,
			'twitter:image'       => $image,
		];
		foreach ( $tags as $key => $value ) {
			if ( $value === '' || $value === null ) {
				continue;
			}
			$attr = strpos( $key, 'og:' ) === 0 ? 'property' : 'name';
			$val  = in_array( $key, [ 'og:url', 'og:image', 'twitter:image' ], true ) ? esc_url( $value ) : esc_attr( $value );
			printf( '<meta %s="%s" content="%s" />' . "\n", esc_attr( $attr ), esc_attr( $key ), $val ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped just above (esc_url / esc_attr).
		}
	}

	/** Search filters a visitor can set (Render::build_search_args()'s $_GET names). */
	const FILTER_PARAMS = [ 'q', 'city', 'state', 'min_price', 'max_price', 'beds', 'baths', 'type', 'open_house', 'virtual_tour', 'max_payment', 'down', 'rate', 'status', 'min_year_built', 'max_days_on_market', 'pool', 'garage' ];

	/**
	 * Canonical for the search page and city pages. Page 2+ points at itself
	 * (Google advises against pointing every page of results at page 1 — the
	 * listings on later pages would look like duplicates of page 1's URL).
	 * Filtered searches still collapse to the plain search page: endless
	 * filter combinations shouldn't each be indexed.
	 */
	private static function list_canonical( $city_slug ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
		$page     = isset( $_GET['sidx_page'] ) ? absint( $_GET['sidx_page'] ) : 1;
		$page_arg = $page > 1 ? [ 'sidx_page' => $page ] : [];
		if ( self::current_route() === 'city' && $city_slug ) {
			$url = Rewrite::city_url( $city_slug );
			return $page_arg ? add_query_arg( $page_arg, $url ) : $url;
		}
		foreach ( self::FILTER_PARAMS as $param ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
			if ( isset( $_GET[ $param ] ) && $_GET[ $param ] !== '' ) {
				return Rewrite::search_url();
			}
		}
		return Rewrite::search_url( $page_arg );
	}

	/**
	 * An area page's heading/title, matching the hosted /homes/{city}/{area}:
	 * "Homes for Sale in Oakmont Reserve, Orlando, FL" or
	 * "Orlando, FL Homes for Sale Under $300K".
	 */
	public static function area_heading( array $area ) {
		$city  = $area['city']['name'] ?? '';
		$state = $area['city']['state'] ?? '';
		return ( $area['kind'] ?? '' ) === 'community'
			/* translators: 1: community, 2: city, 3: state */
			? sprintf( __( 'Homes for Sale in %1$s, %2$s, %3$s', 'seamlessidx' ), $area['name'] ?? '', $city, $state )
			/* translators: 1: city, 2: state, 3: price range label */
			: sprintf( __( '%1$s, %2$s Homes for Sale %3$s', 'seamlessidx' ), $city, $state, $area['name'] ?? '' );
	}

	/** "5 homes are for sale in Oakmont Reserve right now, from $250,000 to $480,000." */
	public static function area_summary( array $area ) {
		$count = (int) ( $area['count'] ?? 0 );
		$place = ( $area['kind'] ?? '' ) === 'community'
			? ( $area['name'] ?? '' )
			/* translators: 1: city, 2: price range label (lowercase) */
			: sprintf( __( '%1$s (%2$s)', 'seamlessidx' ), $area['city']['name'] ?? '', strtolower( $area['name'] ?? '' ) );
		$min = (int) ( $area['range']['min'] ?? 0 );
		$max = (int) ( $area['range']['max'] ?? 0 );
		if ( $min > 0 && $max > $min ) {
			/* translators: 1: number of homes, 2: place, 3: lowest price, 4: highest price */
			return sprintf( _n( '%1$d home is for sale in %2$s right now, from %3$s to %4$s.', '%1$d homes are for sale in %2$s right now, from %3$s to %4$s.', $count, 'seamlessidx' ), $count, $place, Render::format_price( $min ), Render::format_price( $max ) );
		}
		/* translators: 1: number of homes, 2: place */
		return sprintf( _n( '%1$d home is for sale in %2$s right now.', '%1$d homes are for sale in %2$s right now.', $count, 'seamlessidx' ), $count, $place );
	}

	/** Home › search page › [city] › [listing], as a BreadcrumbList. */
	private static function breadcrumbs( array $extra ) {
		$items = array_merge(
			[
				[ get_bloginfo( 'name' ), home_url( '/' ) ],
				[ __( 'Homes for Sale', 'seamlessidx' ), Rewrite::search_url() ],
			],
			$extra
		);
		$list = [];
		foreach ( $items as $i => $item ) {
			$list[] = [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1] ];
		}
		return [ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list ];
	}

	/** The city page for a listing's city, if the client has one (same list as Browse by area). */
	private static function city_crumb( $city, $state ) {
		$cities = ApiClient::get_cities();
		foreach ( is_array( $cities ) ? ( $cities['cities'] ?? [] ) : [] as $c ) {
			if ( ! empty( $c['slug'] ) && strcasecmp( $c['city'] ?? '', (string) $city ) === 0 && ( empty( $c['state'] ) || strcasecmp( $c['state'], (string) $state ) === 0 ) ) {
				return [ $c['city'] . ', ' . ( $c['state'] ?? '' ), Rewrite::city_url( $c['slug'] ) ];
			}
		}
		return null;
	}

	private static function print_json_ld( array $data ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
	}

	public static function json_ld() {
		// No structured data on an error page (404 city/area/listing, 503).
		if ( http_response_code() !== 200 ) {
			return;
		}
		$route = self::current_route();
		if ( $route === 'search' || $route === 'city' || $route === 'area' ) {
			self::list_json_ld( $route );
			return;
		}
		if ( $route !== 'listing' ) {
			return;
		}
		$listing = self::current_listing();
		if ( ! $listing ) {
			return;
		}

		$slug = get_query_var( Rewrite::QV_LISTING );
		$data = [
			'@context'    => 'https://schema.org',
			'@type'       => 'RealEstateListing',
			'url'         => Rewrite::listing_url( $slug ),
			'name'        => $listing['address']['street'] . ', ' . $listing['address']['city'] . ', ' . $listing['address']['state'],
			'description' => $listing['description'] ?? '',
			'datePosted'  => $listing['listedDate'] ?? '',
			'image'       => array_map( static fn( $p ) => $p['url'], $listing['photos'] ?? [] ),
			'address'     => [
				'@type'           => 'PostalAddress',
				'streetAddress'   => $listing['address']['street'],
				'addressLocality' => $listing['address']['city'],
				'addressRegion'   => $listing['address']['state'],
				'postalCode'      => $listing['address']['zip'],
				'addressCountry'  => 'US',
			],
			'offers'      => [
				'@type'        => 'Offer',
				'price'        => $listing['listPrice'],
				'priceCurrency' => 'USD',
				'availability' => $listing['status'] === 'Active' ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			],
		];

		// Registration wall on: Google's markup for gated content (flexible
		// sampling). Crawlers get the full page while visitors past the limit
		// get the teaser; this says that's by design, not cloaking.
		if ( Render::wall_enabled( ApiClient::get_brand() ) ) {
			$data['isAccessibleForFree'] = false;
			$data['hasPart']             = [
				'@type'               => 'WebPageElement',
				'isAccessibleForFree' => false,
				'cssSelector'         => '.seamlessidx-gated',
			];
		}

		if ( ! empty( $listing['coordinates']['lat'] ) ) {
			$data['geo'] = [
				'@type'     => 'GeoCoordinates',
				'latitude'  => $listing['coordinates']['lat'],
				'longitude' => $listing['coordinates']['lng'],
			];
		}

		self::print_json_ld( $data );

		$crumbs = [];
		$city   = self::city_crumb( $listing['address']['city'] ?? '', $listing['address']['state'] ?? '' );
		if ( $city ) {
			$crumbs[] = $city;
		}
		$crumbs[] = [ $listing['address']['street'] ?? '', Rewrite::listing_url( $slug ) ];
		self::print_json_ld( self::breadcrumbs( $crumbs ) );
	}

	/** Search / city page: breadcrumbs, and the listings on this page as an ItemList. */
	private static function list_json_ld( $route ) {
		$city_slug = get_query_var( Rewrite::QV_CITY );
		$area      = Render::$current_area;
		if ( $route === 'area' && $area ) {
			$crumbs     = [];
			$city_link  = Render::city_page_url( $area['city']['city'] ?? '', $area['city']['state'] ?? '' );
			if ( $city_link ) {
				$crumbs[] = [ ( $area['city']['name'] ?? '' ) . ', ' . ( $area['city']['state'] ?? '' ), $city_link ];
			}
			$crumbs[] = [ $area['name'] ?? '', Rewrite::area_url( $area['city']['slug'], $area['slug'] ) ];
			self::print_json_ld( self::breadcrumbs( $crumbs ) );
		} elseif ( $route === 'city' && $city_slug ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Set by Render::maybe_render_city() from the matched city.
			$city = isset( $_GET['city'] ) ? sanitize_text_field( wp_unslash( $_GET['city'] ) ) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- As above.
			$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
			self::print_json_ld( self::breadcrumbs( [ [ trim( $city . ', ' . $state, ', ' ), Rewrite::city_url( $city_slug ) ] ] ) );
		} else {
			self::print_json_ld( self::breadcrumbs( [] ) );
		}

		$items = [];
		foreach ( Render::$current_results as $i => $listing ) {
			$items[] = [
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'url'      => Rewrite::listing_url( Render::build_listing_slug( $listing ) ),
			];
		}
		if ( $items ) {
			self::print_json_ld( [ '@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items ] );
		}
	}

	public static function robots( $robots ) {
		if ( ! self::current_route() ) {
			return $robots;
		}
		// Explicit, rather than relying on defaults — these routes should
		// always be indexable (a hard registration wall is a CSS overlay on
		// top of real content, never a noindex; see templates/listing-detail.php).
		$robots['noindex']  = false;
		$robots['nofollow'] = false;
		// Except the terms page, same as the hosted site's, and every page
		// while the MLS isn't connected yet: sample homes stay out of search
		// engines (1.10.3).
		if ( self::current_route() === 'terms' || ApiClient::is_sample_data() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
}
