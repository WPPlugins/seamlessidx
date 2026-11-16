<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Flush only — deactivation must never touch stored settings (that's what
 * "Deactivate This Site" in the settings page, and uninstall.php, are for).
 * WordPress core's own rewrite rules rebuild without ours automatically
 * once the plugin's `init` hook is no longer running.
 */
class Deactivator {

	public static function deactivate() {
		flush_rewrite_rules();
	}
}
