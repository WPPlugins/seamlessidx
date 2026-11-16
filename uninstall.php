<?php
/**
 * Fires only on actual uninstall (Delete in the Plugins list), never on
 * deactivate — deactivation must never touch stored settings, only this
 * file does full cleanup: options + every transient this plugin created.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

delete_option( 'seamlessidx_settings' );
delete_option( 'seamlessidx_db_version' );

global $wpdb;
// No bulk prefix-delete API exists in core for transients — a direct query
// against both the value and its paired timeout row is the standard pattern.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_seamlessidx_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_seamlessidx_' ) . '%'
	)
);
