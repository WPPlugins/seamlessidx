<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Tiny PSR-4-ish autoloader for the SeamlessIDX\* namespace — deliberately
 * hand-rolled rather than a Composer vendor/autoload.php. That's a recurring
 * WP.org plugin review friction point and trips some host security
 * scanners, and nothing in this plugin needs a Composer package (wp_remote_get
 * replaces any HTTP client dependency).
 *
 * Maps SeamlessIDX\ApiClient -> includes/class-api-client.php, following
 * WordPress core's own file-naming convention (lowercase, hyphenated,
 * "class-" prefixed) rather than a raw PSR-4 path.
 */
class Autoloader {

	public static function register() {
		spl_autoload_register( [ __CLASS__, 'load' ] );
	}

	public static function load( $class ) {
		if ( strpos( $class, __NAMESPACE__ . '\\' ) !== 0 ) {
			return;
		}

		$relative = substr( $class, strlen( __NAMESPACE__ . '\\' ) );
		if ( strpos( $relative, '\\' ) !== false ) {
			return; // No sub-namespaces in this plugin.
		}

		// PascalCase -> kebab-case: ApiClient -> api-client.
		$kebab = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', $relative ) );
		$path  = SEAMLESSIDX_PATH . 'includes/class-' . $kebab . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
