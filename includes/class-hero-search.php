<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * [seamlessidx_search_bar] — a hero search bar for any page (usually the home
 * page), in one of four styles: minimal, filters, wide, half.
 *
 * These are the same four styles the SeamlessIDX dashboard offers as an iframe
 * (Settings → Website Embeds → Hero Search Bar), built as native markup
 * instead: no iframe, no white box behind it on a photo hero, no fixed height,
 * and it inherits the theme's own font rather than forcing one.
 *
 * This only *submits to* the search page — Render owns the results. The form
 * uses exactly the query args Render::build_search_args() already reads
 * (q, max_price, beds, type[]), so there is nothing new for the search page
 * to learn.
 *
 * The plugin's normal stylesheet/scripts load only on its own routes (they
 * bundle Mapbox), so this ships its own small stylesheet, enqueued only on
 * pages that actually contain the shortcode.
 */
class HeroSearch {

	const TAG    = 'seamlessidx_search_bar';
	const STYLES = [ 'minimal', 'filters', 'wide', 'half' ];
	const TYPES  = [ 'Single Family', 'Condo', 'Townhouse', 'Multi-Family', 'Land' ];

	// Same fallback the hosted hero widget uses when a client hasn't chosen
	// their own price points (Settings → Display Options).
	const DEFAULT_PRICE_OPTIONS = [ 300000, 400000, 500000, 750000, 1000000 ];

	const MAX_CITY_SHORTCUTS = 5;

	public function init() {
		add_shortcode( self::TAG, [ __CLASS__, 'render' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
	}

	public static function register_assets() {
		self::register_style();

		// Enqueue early when the page's own content has the shortcode, so the
		// stylesheet prints in <head> (no flash of an unstyled bar). Anything
		// the content check can't see — widgets, page builders, template
		// parts — falls back to render()'s own late enqueue, which WordPress
		// prints in the footer.
		$post = get_post();
		if ( $post instanceof \WP_Post && has_shortcode( $post->post_content, self::TAG ) ) {
			wp_enqueue_style( 'seamlessidx-hero' );
		}
	}

	private static function register_style() {
		if ( ! wp_style_is( 'seamlessidx-hero', 'registered' ) ) {
			wp_register_style( 'seamlessidx-hero', SEAMLESSIDX_URL . 'assets/css/seamlessidx-hero.css', [], SEAMLESSIDX_VERSION );
		}
	}

	/**
	 * @param array|string $atts style: minimal|filters|wide|half (default minimal);
	 *   heading: the title of the "half" style (default "Find Your Next Home").
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			[
				'style'   => 'minimal',
				'heading' => '',
			],
			$atts,
			self::TAG
		);

		if ( ! Settings::is_connected() ) {
			// Visitors see nothing rather than a broken bar; a site admin
			// gets told what to do.
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="seamlessidx-hero-notice">' . esc_html__( 'SeamlessIDX: add your API key under Settings → SeamlessIDX to show the search bar.', 'seamlessidx' ) . '</p>';
			}
			return '';
		}

		$style = in_array( $atts['style'], self::STYLES, true ) ? $atts['style'] : 'minimal';

		$heading = trim( sanitize_text_field( $atts['heading'] ) );
		if ( $heading === '' ) {
			$heading = __( 'Find Your Next Home', 'seamlessidx' );
		}

		// Brand is null when the API is unreachable and nothing is cached —
		// the bar still works (it's just a form that submits to our own
		// search page), so fall back to defaults rather than hiding it.
		$brand = ApiClient::get_brand();
		$brand = is_array( $brand ) ? $brand : [];

		self::register_style();
		wp_enqueue_style( 'seamlessidx-hero' );

		ob_start();
		$template_vars = [
			'style'         => $style,
			'action'        => Rewrite::search_url(),
			'heading'       => $heading,
			'primary'       => Assets::safe_hex( isset( $brand['primaryColor'] ) ? $brand['primaryColor'] : null, '#2563eb' ),
			'price_options' => self::price_options( $brand ),
			'types'         => self::TYPES,
			'cities'        => ( 'wide' === $style || 'half' === $style ) ? self::city_shortcuts( $brand ) : [],
		];
		include SEAMLESSIDX_PATH . 'templates/partials/hero-search-bar.php';
		return ob_get_clean();
	}

	/**
	 * The client's own price points (Settings → Display Options), sorted, or
	 * the platform default when none are chosen.
	 *
	 * @return int[]
	 */
	private static function price_options( array $brand ) {
		$options = [];
		if ( ! empty( $brand['priceOptions'] ) && is_array( $brand['priceOptions'] ) ) {
			foreach ( $brand['priceOptions'] as $value ) {
				$value = (int) $value;
				if ( $value > 0 ) {
					$options[ $value ] = $value;
				}
			}
		}
		if ( empty( $options ) ) {
			return self::DEFAULT_PRICE_OPTIONS;
		}
		sort( $options );
		return array_values( $options );
	}

	/**
	 * City shortcuts from the client's Search Map Default. Each links to that
	 * city's own page on this site when their inventory has one, otherwise to a
	 * search for the bare city name. (Searching the full "Orlando, FL" label
	 * would match no listing field, so a label is never used as the query.)
	 *
	 * @return array[] Each: [ 'label' => string, 'url' => string ].
	 */
	private static function city_shortcuts( array $brand ) {
		if ( empty( $brand['mapDefaultLocations'] ) || ! is_array( $brand['mapDefaultLocations'] ) ) {
			return [];
		}

		$known    = [];
		$cities   = ApiClient::get_cities();
		$city_rows = is_array( $cities ) && ! empty( $cities['cities'] ) && is_array( $cities['cities'] ) ? $cities['cities'] : [];
		foreach ( $city_rows as $row ) {
			if ( ! empty( $row['slug'] ) ) {
				$known[ $row['slug'] ] = true;
			}
		}

		$shortcuts = [];
		foreach ( $brand['mapDefaultLocations'] as $location ) {
			$label = is_array( $location ) && isset( $location['label'] ) && is_string( $location['label'] ) ? trim( $location['label'] ) : '';
			$parts = explode( ',', $label );
			$city  = trim( $parts[0] );
			if ( $city === '' ) {
				continue;
			}

			$slug = sanitize_title( $city );
			$url  = isset( $known[ $slug ] ) ? Rewrite::city_url( $slug ) : Rewrite::search_url( [ 'q' => $city ] );

			$shortcuts[] = [
				'label' => mb_substr( $label, 0, 60 ),
				'url'   => $url,
			];
			if ( count( $shortcuts ) >= self::MAX_CITY_SHORTCUTS ) {
				break;
			}
		}
		return $shortcuts;
	}
}
