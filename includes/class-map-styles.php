<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Maps a client's Display Options "Map Style" setting (src/lib/map-styles.ts
 * — default/minimal/muted/dark, applied to the hosted site's Google Map) to
 * its closest built-in Mapbox style. The plugin uses Mapbox instead of
 * Google Maps for its own map (see includes/class-assets.php's docblock for
 * why: Google Maps JS API keys are referrer-restricted to specific domains,
 * which a client's own arbitrary WordPress domain can't satisfy with the
 * platform's shared key — Mapbox's public tokens aren't domain-locked the
 * same way). The two map providers render visually differently regardless
 * of style key, so this is a best-effort match, not pixel parity.
 */
class MapStyles {

	private const STYLES = [
		'default'            => 'mapbox://styles/mapbox/streets-v12',
		'minimal'            => 'mapbox://styles/mapbox/light-v11',
		'muted'              => 'mapbox://styles/mapbox/light-v11',
		'dark'               => 'mapbox://styles/mapbox/dark-v11',
		'satellite'          => 'mapbox://styles/mapbox/satellite-v9',
		'satellite-streets'  => 'mapbox://styles/mapbox/satellite-streets-v12',
		'outdoors'           => 'mapbox://styles/mapbox/outdoors-v12',
		'navigation-day'     => 'mapbox://styles/mapbox/navigation-day-v1',
		'navigation-night'   => 'mapbox://styles/mapbox/navigation-night-v1',
	];

	const DEFAULT_KEY = 'default';

	public static function url( $key ) {
		return self::STYLES[ $key ] ?? self::STYLES[ self::DEFAULT_KEY ];
	}
}
