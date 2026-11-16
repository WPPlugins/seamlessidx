<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Stays fast and non-blocking — rewrite rules + flush only. No remote API
 * call here: a slow or unreachable API must never prevent the plugin from
 * activating.
 */
class Activator {

	public static function activate() {
		Rewrite::register();
		flush_rewrite_rules();
	}
}
