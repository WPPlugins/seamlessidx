<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Conditional CSS/JS enqueue — only on our own routes, never site-wide.
 * Injects the client's brand colors/font as CSS custom properties so
 * seamlessidx.css can style against them without per-client stylesheets.
 */
class Assets {

	// Keys must match src/lib/design-tokens.ts's FONT_OPTIONS on the
	// platform side exactly — a manual cross-repo sync point. If a client
	// picks a font key this table doesn't recognize (e.g. the platform
	// added one after this plugin shipped), the system stack fallback below
	// is used rather than breaking.
	const FONT_STACKS = [
		'geist'        => '"Geist", ui-sans-serif, system-ui, sans-serif',
		'inter'        => '"Inter", ui-sans-serif, system-ui, sans-serif',
		'playfair'     => '"Playfair Display", Georgia, serif',
		'merriweather' => '"Merriweather", Georgia, serif',
	];

	// A Mapbox *public* token (pk.*) — safe to ship in client-side JS by
	// design (Mapbox's own security model: scoped/rate-limited/revocable via
	// the Mapbox account dashboard, not a secret). This is the platform's
	// own shared token, not per-client — see includes/class-map-styles.php's
	// docblock for why Mapbox instead of the hosted site's Google Maps key
	// (which is referrer-restricted to *.seamlessidx.com and can't work from
	// an arbitrary client domain).
	const MAPBOX_TOKEN = 'pk.eyJ1IjoiaGl0b3JjbGljayIsImEiOiJjbG11c3BtejIwY3E3MnJvYjR3bHE5bWU5In0.Noal26seh1sIWqI2Pzji7w';

	const MAPBOX_GL_VERSION = '2.15.0';

	public function init() {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'maybe_enqueue' ] );
	}

	public static function maybe_enqueue() {
		if ( ! get_query_var( Rewrite::QV_ROUTE ) ) {
			return;
		}

		// Mapbox GL (large: JS plus a stylesheet that would block rendering in
		// <head>) is NOT enqueued here. seamlessidx.js loads it from these URLs
		// only when a map is about to scroll into view — page speed is a
		// ranking signal, and most listing-page visits never reach the map.
		wp_enqueue_style( 'seamlessidx', SEAMLESSIDX_URL . 'assets/css/seamlessidx.css', [], SEAMLESSIDX_VERSION );
		wp_enqueue_script( 'seamlessidx', SEAMLESSIDX_URL . 'assets/js/seamlessidx.js', [], SEAMLESSIDX_VERSION, true );

		$brand = ApiClient::get_brand();
		wp_add_inline_style( 'seamlessidx', self::brand_css_vars( $brand ) );

		wp_localize_script( 'seamlessidx', 'SeamlessIDXData', [
			'mapboxToken' => self::MAPBOX_TOKEN,
			'mapboxJs'    => 'https://api.mapbox.com/mapbox-gl-js/v' . self::MAPBOX_GL_VERSION . '/mapbox-gl.js',
			'mapboxCss'   => 'https://api.mapbox.com/mapbox-gl-js/v' . self::MAPBOX_GL_VERSION . '/mapbox-gl.css',
			'mapStyle'    => MapStyles::url( $brand['mapStyle'] ?? MapStyles::DEFAULT_KEY ),
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'leadNonce'   => wp_create_nonce( Leads::NONCE_ACTION ),
			'aiNonce'     => wp_create_nonce( AiInsights::NONCE_ACTION ),
			'statusColors' => [
				'Active'                => '#16a34a',
				'Pending'               => '#ca8a04',
				'Sold'                  => '#6b7280',
				'Active Under Contract' => '#ea580c',
			],
		] );
	}

	/**
	 * The main stylesheet + brand colours on an ordinary page (shortcodes);
	 * our own routes get them from maybe_enqueue().
	 */
	public static function enqueue_base_style() {
		if ( wp_style_is( 'seamlessidx', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( 'seamlessidx', SEAMLESSIDX_URL . 'assets/css/seamlessidx.css', [], SEAMLESSIDX_VERSION );
		wp_add_inline_style( 'seamlessidx', self::brand_css_vars( ApiClient::get_brand() ) );
	}

	private static function brand_css_vars( $brand ) {
		$primary   = self::safe_hex( $brand['primaryColor'] ?? null, '#2563eb' );
		$secondary = self::safe_hex( $brand['secondaryColor'] ?? null, $primary );
		$font      = self::FONT_STACKS[ $brand['brandFont'] ?? '' ] ?? self::FONT_STACKS['geist'];

		return sprintf(
			':root{--seamlessidx-primary:%s;--seamlessidx-secondary:%s;--seamlessidx-font:%s;}',
			$primary,
			$secondary,
			$font
		);
	}

	// Brand color comes from the API — treat it as untrusted external input
	// even though the platform side already validates hex format on save;
	// this is what's actually being interpolated into raw CSS output here.
	public static function safe_hex( $value, $fallback ) {
		return ( is_string( $value ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) ? $value : $fallback;
	}
}
