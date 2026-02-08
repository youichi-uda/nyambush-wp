<?php
/**
 * WP-Cron scheduled sync functionality.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_Cron
 *
 * Handles scheduled synchronization of site data with Nyambush.
 */
class Nyambush_Cron {

	/**
	 * API client.
	 *
	 * @var Nyambush_Api
	 */
	private $api;

	/**
	 * Collector.
	 *
	 * @var Nyambush_Collector
	 */
	private $collector;

	/**
	 * Constructor.
	 *
	 * @param Nyambush_Api       $api       API client instance.
	 * @param Nyambush_Collector $collector Collector instance.
	 */
	public function __construct( $api, $collector ) {
		$this->api       = $api;
		$this->collector = $collector;
	}

	/**
	 * Run the sync (cron callback).
	 */
	public function run_sync() {
		$connected = get_option( 'nyambush_connected', false );
		if ( ! $connected ) {
			return;
		}

		$environment = $this->collector->collect_all();
		$result      = $this->api->sync( $environment );

		if ( is_wp_error( $result ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Nyambush cron sync failed: ' . $result->get_error_message() );
			return;
		}

		// Cache the result for the dashboard widget.
		set_transient( 'nyambush_vuln_status', $result, HOUR_IN_SECONDS );
		update_option( 'nyambush_last_sync', current_time( 'mysql' ) );
	}
}
