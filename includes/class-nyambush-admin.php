<?php
/**
 * Admin functionality for the plugin.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_Admin
 *
 * Handles the settings page, AJAX handlers, and admin asset enqueuing.
 */
class Nyambush_Admin {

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
	 * Add settings page under Settings menu.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Nyambush Settings', 'nyambush' ),
			__( 'Nyambush', 'nyambush' ),
			'manage_options',
			'nyambush',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting( 'nyambush_settings', 'nyambush_api_key', array( $this, 'sanitize_api_key' ) );
		register_setting( 'nyambush_settings', 'nyambush_sync_frequency', array( $this, 'sanitize_frequency' ) );

		// Connection section.
		add_settings_section(
			'nyambush_connection',
			__( 'Connection', 'nyambush' ),
			array( $this, 'render_connection_section' ),
			'nyambush'
		);

		add_settings_field(
			'nyambush_api_key',
			__( 'API Key', 'nyambush' ),
			array( $this, 'render_api_key_field' ),
			'nyambush',
			'nyambush_connection'
		);

		add_settings_field(
			'nyambush_domain_id',
			__( 'Domain ID', 'nyambush' ),
			array( $this, 'render_domain_id_field' ),
			'nyambush',
			'nyambush_connection'
		);

		// Sync section.
		add_settings_section(
			'nyambush_sync',
			__( 'Sync Settings', 'nyambush' ),
			array( $this, 'render_sync_section' ),
			'nyambush'
		);

		add_settings_field(
			'nyambush_sync_frequency',
			__( 'Sync Frequency', 'nyambush' ),
			array( $this, 'render_frequency_field' ),
			'nyambush',
			'nyambush_sync'
		);
	}

	/**
	 * Sanitize API key input.
	 *
	 * When a new key is submitted, encrypt and store it, then attempt connection.
	 *
	 * @param string $input Raw input.
	 * @return string Encrypted API key (or existing value on failure).
	 */
	public function sanitize_api_key( $input ) {
		$input = sanitize_text_field( $input );

		if ( empty( $input ) ) {
			update_option( 'nyambush_connected', false );
			update_option( 'nyambush_domain_id', '' );
			return '';
		}

		// Check if it looks like an already-encrypted value (unchanged form submission).
		$existing = get_option( 'nyambush_api_key', '' );
		if ( $input === $existing ) {
			return $existing;
		}

		// Check if encryption is available (require OpenSSL with GCM).
		if ( ! $this->api->is_encryption_available() ) {
			add_settings_error(
				'nyambush_api_key',
				'no_encryption',
				__( 'OpenSSL extension is required to save API keys securely. Please enable it in your PHP configuration.', 'nyambush' )
			);
			return $existing;
		}

		// Validate format: should be a 64-char hex string.
		if ( ! preg_match( '/^[0-9a-f]{64}$/i', $input ) ) {
			add_settings_error(
				'nyambush_api_key',
				'invalid_key',
				__( 'Invalid API key format. Please check your key and try again.', 'nyambush' )
			);
			return $existing;
		}

		// Try to connect with this key.
		$result = $this->api->connect( $input );

		if ( is_wp_error( $result ) ) {
			add_settings_error(
				'nyambush_api_key',
				'connect_failed',
				sprintf(
					/* translators: %s: Error message */
					__( 'Connection failed: %s', 'nyambush' ),
					$result->get_error_message()
				)
			);
			return $existing;
		}

		// Connection successful — save domain_id.
		if ( isset( $result['domain_id'] ) ) {
			update_option( 'nyambush_domain_id', sanitize_text_field( $result['domain_id'] ) );
		}
		update_option( 'nyambush_connected', true );

		add_settings_error(
			'nyambush_api_key',
			'connected',
			__( 'Successfully connected to Nyambush!', 'nyambush' ),
			'success'
		);

		// Encrypt and return directly (bypass sanitize filter to prevent recursion).
		$encrypted = $this->api->encrypt_key( $input );
		return $encrypted;
	}

	/**
	 * Sanitize sync frequency.
	 *
	 * @param string $input Frequency value.
	 * @return string Sanitized frequency.
	 */
	public function sanitize_frequency( $input ) {
		$valid = array( 'hourly', 'twicedaily', 'daily', 'weekly' );
		$input = sanitize_text_field( $input );

		if ( ! in_array( $input, $valid, true ) ) {
			return 'twicedaily';
		}

		// Reschedule cron with new frequency.
		wp_clear_scheduled_hook( 'nyambush_sync_cron' );
		wp_schedule_event( time(), $input, 'nyambush_sync_cron' );

		return $input;
	}

	/**
	 * Render the connection section description.
	 */
	public function render_connection_section() {
		$connected = get_option( 'nyambush_connected', false );
		if ( $connected ) {
			printf(
				'<p><span class="nyambush-status nyambush-status--connected">%s</span> %s</p>',
				esc_html__( 'Connected', 'nyambush' ),
				esc_html__( 'Your site is connected to Nyambush.', 'nyambush' )
			);
		} else {
			printf(
				'<p><span class="nyambush-status nyambush-status--disconnected">%s</span> %s</p>',
				esc_html__( 'Not Connected', 'nyambush' ),
				esc_html__( 'Enter your API key to connect.', 'nyambush' )
			);
		}
	}

	/**
	 * Render the API key field.
	 */
	public function render_api_key_field() {
		$value   = get_option( 'nyambush_api_key', '' );
		$has_key = ! empty( $value );
		printf(
			'<input type="password" id="nyambush_api_key" name="nyambush_api_key" value="%s" class="regular-text" autocomplete="off" />',
			$has_key ? esc_attr( $value ) : ''
		);
		printf(
			'<p class="description">%s</p>',
			sprintf(
				/* translators: 1: Link to Nyambush Dashboard */
				esc_html__( 'Add your domain in the %s, then select "WordPress Plugin" as the verification method. The API key will be displayed on screen.', 'nyambush' ),
				sprintf(
					'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
					esc_url( 'https://nyambush.app/dashboard' ),
					esc_html__( 'Nyambush Dashboard', 'nyambush' )
				)
			)
		);
	}

	/**
	 * Render the domain ID field (readonly).
	 */
	public function render_domain_id_field() {
		$value = get_option( 'nyambush_domain_id', '' );
		printf(
			'<input type="text" id="nyambush_domain_id" value="%s" class="regular-text" readonly="readonly" />',
			esc_attr( $value )
		);
		echo '<p class="description">' . esc_html__( 'Automatically set when connected.', 'nyambush' ) . '</p>';
	}

	/**
	 * Render the sync section description.
	 */
	public function render_sync_section() {
		echo '<p>' . esc_html__( 'Configure how often your site data is synced with Nyambush.', 'nyambush' ) . '</p>';
	}

	/**
	 * Render the frequency dropdown.
	 */
	public function render_frequency_field() {
		$value   = get_option( 'nyambush_sync_frequency', 'twicedaily' );
		$options = array(
			'hourly'     => __( 'Hourly', 'nyambush' ),
			'twicedaily' => __( 'Twice Daily', 'nyambush' ),
			'daily'      => __( 'Daily', 'nyambush' ),
			'weekly'     => __( 'Weekly', 'nyambush' ),
		);

		echo '<select id="nyambush_sync_frequency" name="nyambush_sync_frequency">';
		foreach ( $options as $key => $label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $key ),
				selected( $value, $key, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include NYAMBUSH_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * Enqueue admin CSS and JS.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_nyambush' !== $hook_suffix && 'index.php' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'nyambush-admin',
			NYAMBUSH_PLUGIN_URL . 'admin/css/nyambush-admin.css',
			array(),
			NYAMBUSH_VERSION
		);

		if ( 'settings_page_nyambush' === $hook_suffix ) {
			wp_enqueue_script(
				'nyambush-admin',
				NYAMBUSH_PLUGIN_URL . 'admin/js/nyambush-admin.js',
				array( 'jquery' ),
				NYAMBUSH_VERSION,
				true
			);

			// Localize script for AJAX and i18n.
			wp_localize_script(
				'nyambush-admin',
				'nyambush_ajax',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'nyambush_ajax_nonce' ),
				)
			);

			wp_localize_script(
				'nyambush-admin',
				'nyambush_i18n',
				array(
					'testing'       => __( 'Testing connection...', 'nyambush' ),
					'syncing'       => __( 'Syncing data...', 'nyambush' ),
					'success'       => __( 'Success!', 'nyambush' ),
					'error'         => __( 'Error', 'nyambush' ),
					'connected'     => __( 'Connected', 'nyambush' ),
					'not_connected' => __( 'Not Connected', 'nyambush' ),
					'confirm_sync'  => __( 'Are you sure you want to sync now?', 'nyambush' ),
				)
			);
		}
	}

	/**
	 * Add "Settings" link on the plugins page.
	 *
	 * @param array $links Existing links.
	 * @return array Modified links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=nyambush' ) ),
			esc_html__( 'Settings', 'nyambush' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * AJAX handler: Test connection.
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'nyambush_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nyambush' ) ) );
		}

		$result = $this->api->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler: Manual sync.
	 */
	public function ajax_manual_sync() {
		check_ajax_referer( 'nyambush_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nyambush' ) ) );
		}

		$environment = $this->collector->collect_all();
		$result      = $this->api->sync( $environment );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		// Cache vulnerability status for widget.
		set_transient( 'nyambush_vuln_status', $result, HOUR_IN_SECONDS );
		update_option( 'nyambush_last_sync', current_time( 'mysql' ) );

		wp_send_json_success( $result );
	}
}
