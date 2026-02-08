<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Nyambush
 */

// Abort if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete all plugin options.
delete_option( 'nyambush_api_key' );
delete_option( 'nyambush_domain_id' );
delete_option( 'nyambush_sync_frequency' );
delete_option( 'nyambush_connected' );
delete_option( 'nyambush_last_sync' );

// Clear transients.
delete_transient( 'nyambush_vuln_status' );

// Clear scheduled events.
wp_clear_scheduled_hook( 'nyambush_sync_cron' );
