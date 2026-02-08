<?php
/**
 * Dashboard widget for vulnerability status.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_Widget
 *
 * Displays vulnerability status on the WordPress admin dashboard.
 */
class Nyambush_Widget {

	/**
	 * API client.
	 *
	 * @var Nyambush_Api
	 */
	private $api;

	/**
	 * Constructor.
	 *
	 * @param Nyambush_Api $api API client instance.
	 */
	public function __construct( $api ) {
		$this->api = $api;
	}

	/**
	 * Register the dashboard widget.
	 */
	public function register_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$connected = get_option( 'nyambush_connected', false );
		if ( ! $connected ) {
			return;
		}

		wp_add_dashboard_widget(
			'nyambush_dashboard_widget',
			__( 'Nyambush Security Status', 'nyambush' ),
			array( $this, 'render_widget' )
		);
	}

	/**
	 * Render the dashboard widget.
	 */
	public function render_widget() {
		$status = $this->get_cached_status();
		include NYAMBUSH_PLUGIN_DIR . 'admin/views/dashboard-widget.php';
	}

	/**
	 * Get cached vulnerability status (1-hour TTL).
	 *
	 * @return array|null Status data or null.
	 */
	private function get_cached_status() {
		$cached = get_transient( 'nyambush_vuln_status' );
		if ( false !== $cached ) {
			return $cached;
		}

		// Fetch fresh data.
		$result = $this->api->get_status();
		if ( is_wp_error( $result ) ) {
			return null;
		}

		set_transient( 'nyambush_vuln_status', $result, HOUR_IN_SECONDS );
		return $result;
	}
}
