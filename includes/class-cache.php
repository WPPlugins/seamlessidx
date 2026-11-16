<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Two-tier transient cache: a short "fresh" copy and a longer-lived "stale"
 * copy of the same value. WP transients don't support stale-fallback
 * natively — once expired they're simply gone — so ApiClient checks fresh
 * first, and on a failed remote fetch falls back to the stale copy rather
 * than erroring. Critical for SEO: a transient API blip must never produce
 * a blank page or 5xx in front of a crawler if there's any usable cached
 * data at all.
 *
 * Not implemented here (documented as recommended hardening, not a v1
 * blocker given expected WP-hosting-scale traffic): a short-lived lock
 * around the remote fetch to prevent a cache-stampede when many concurrent
 * requests miss the same key at once.
 */
class Cache {

	const PREFIX = 'seamlessidx_';

	public static function get_fresh( $key ) {
		return get_transient( self::PREFIX . $key );
	}

	public static function get_stale( $key ) {
		return get_transient( self::PREFIX . 'stale_' . $key );
	}

	public static function set( $key, $value, $fresh_ttl, $stale_ttl ) {
		set_transient( self::PREFIX . $key, $value, $fresh_ttl );
		set_transient( self::PREFIX . 'stale_' . $key, $value, $stale_ttl );
	}

	/**
	 * Removes AI Insights stored by versions before 1.5.1. On a site with a
	 * persistent object cache they aren't in this table, but nothing reads
	 * them any more and they expire within 7 days.
	 */
	public static function flush_ai_insights() {
		global $wpdb;
		foreach ( [ '_transient_', '_transient_timeout_' ] as $wp_prefix ) {
			foreach ( [ 'ai_insights_', 'stale_ai_insights_' ] as $key_prefix ) {
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
						$wpdb->esc_like( $wp_prefix . self::PREFIX . $key_prefix ) . '%'
					)
				);
			}
		}
	}

	public static function forget( $key ) {
		delete_transient( self::PREFIX . $key );
		delete_transient( self::PREFIX . 'stale_' . $key );
	}

	/**
	 * Makes the next page view fetch everything again. Keeps the stale copies,
	 * so a site still has something to show if the platform is unreachable.
	 * The brand and cities are also deleted by name, because a site with a
	 * persistent object cache doesn't keep transients in this table. Its cached
	 * searches and listings expire on their own within 20 minutes.
	 */
	public static function flush_fresh() {
		global $wpdb;
		foreach ( [ '_transient_', '_transient_timeout_' ] as $wp_prefix ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s",
					$wpdb->esc_like( $wp_prefix . self::PREFIX ) . '%',
					$wpdb->esc_like( $wp_prefix . self::PREFIX . 'stale_' ) . '%'
				)
			);
		}
		delete_transient( self::PREFIX . 'brand' );
		delete_transient( self::PREFIX . 'cities' );
	}

	/** Used on deactivation and by the manual uninstall.php cleanup. */
	public static function flush_all() {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%'
			)
		);
	}
}
