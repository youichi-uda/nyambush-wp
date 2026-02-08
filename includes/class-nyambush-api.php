<?php
/**
 * API client for communicating with Nyambush platform.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_Api
 *
 * Handles all HTTPS communication with the Nyambush API.
 */
class Nyambush_Api {

	/**
	 * Get the decrypted API key.
	 *
	 * @return string|false API key or false on failure.
	 */
	public function get_api_key() {
		$encrypted = get_option( 'nyambush_api_key', '' );
		if ( empty( $encrypted ) ) {
			return false;
		}
		return $this->decrypt( $encrypted );
	}

	/**
	 * Save the API key (encrypted).
	 *
	 * @param string $api_key Raw API key.
	 * @return bool True on success.
	 */
	public function save_api_key( $api_key ) {
		$encrypted = $this->encrypt( $api_key );
		return update_option( 'nyambush_api_key', $encrypted );
	}

	/**
	 * Encrypt a raw API key and return the encrypted value.
	 *
	 * Used by sanitize_api_key to return the encrypted value directly
	 * without calling update_option (which would trigger re-sanitization).
	 *
	 * @param string $api_key Raw API key.
	 * @return string Encrypted value.
	 */
	public function encrypt_key( $api_key ) {
		return $this->encrypt( $api_key );
	}

	/**
	 * Connect to Nyambush platform (initial handshake).
	 *
	 * @param string $api_key Raw API key.
	 * @return array|WP_Error Response data or error.
	 */
	public function connect( $api_key ) {
		$response = wp_remote_post(
			NYAMBUSH_API_BASE . '/connect',
			array(
				'timeout'   => 30,
				'sslverify' => true,
				'headers'   => array(
					'Content-Type' => 'application/json',
				),
				'body'      => wp_json_encode(
					array(
						'api_key'    => $api_key,
						'site_url'   => home_url(),
						'wp_version' => get_bloginfo( 'version' ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 200 !== $code ) {
			$error_msg = isset( $data['error'] ) ? $data['error'] : __( 'Connection failed.', 'nyambush' );
			return new WP_Error( 'nyambush_connect_failed', $error_msg );
		}

		return $data;
	}

	/**
	 * Sync environment data with Nyambush platform.
	 *
	 * @param array $environment Collected environment data.
	 * @return array|WP_Error Response data or error.
	 */
	public function sync( $environment ) {
		$api_key   = $this->get_api_key();
		$domain_id = get_option( 'nyambush_domain_id', '' );

		if ( false === $api_key || empty( $domain_id ) ) {
			return new WP_Error( 'nyambush_not_configured', __( 'Plugin is not configured. Please enter your API key.', 'nyambush' ) );
		}

		$response = wp_remote_post(
			NYAMBUSH_API_BASE . '/sync',
			array(
				'timeout'   => 30,
				'sslverify' => true,
				'headers'   => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $api_key,
				),
				'body'      => wp_json_encode(
					array(
						'domain_id'   => $domain_id,
						'environment' => $environment,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 200 !== $code ) {
			$error_msg = isset( $data['error'] ) ? $data['error'] : __( 'Sync failed.', 'nyambush' );
			return new WP_Error( 'nyambush_sync_failed', $error_msg );
		}

		return $data;
	}

	/**
	 * Get vulnerability status from Nyambush platform.
	 *
	 * @return array|WP_Error Response data or error.
	 */
	public function get_status() {
		$api_key   = $this->get_api_key();
		$domain_id = get_option( 'nyambush_domain_id', '' );

		if ( false === $api_key || empty( $domain_id ) ) {
			return new WP_Error( 'nyambush_not_configured', __( 'Plugin is not configured.', 'nyambush' ) );
		}

		$url = add_query_arg( 'domain_id', $domain_id, NYAMBUSH_API_BASE . '/status' );

		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 30,
				'sslverify' => true,
				'headers'   => array(
					'Authorization' => 'Bearer ' . $api_key,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 200 !== $code ) {
			$error_msg = isset( $data['error'] ) ? $data['error'] : __( 'Failed to retrieve status.', 'nyambush' );
			return new WP_Error( 'nyambush_status_failed', $error_msg );
		}

		return $data;
	}

	/**
	 * Test the current connection.
	 *
	 * @return array|WP_Error Status data or error.
	 */
	public function test_connection() {
		return $this->get_status();
	}

	/**
	 * Check if encryption is available.
	 *
	 * @return bool True if OpenSSL with GCM support is available.
	 */
	public function is_encryption_available() {
		return function_exists( 'openssl_encrypt' )
			&& in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
	}

	/**
	 * Encrypt a value using AES-256-GCM (authenticated encryption).
	 *
	 * @param string $value Plain text value.
	 * @return string|false Encrypted value (base64-encoded) or false if unavailable.
	 */
	private function encrypt( $value ) {
		if ( ! $this->is_encryption_available() ) {
			return false;
		}

		$key = $this->get_encryption_key();
		$iv  = openssl_random_pseudo_bytes( 12 ); // GCM uses 12-byte IV.
		$tag = '';

		$encrypted = openssl_encrypt( $value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

		if ( false === $encrypted ) {
			return false;
		}

		// Format: iv (12 bytes) + tag (16 bytes) + ciphertext.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return base64_encode( $iv . $tag . $encrypted );
	}

	/**
	 * Decrypt a value encrypted with AES-256-GCM.
	 * Also supports legacy AES-256-CBC format for backward compatibility.
	 *
	 * @param string $value Encrypted value (base64-encoded).
	 * @return string|false Decrypted value or false on failure.
	 */
	private function decrypt( $value ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$decoded = base64_decode( $value, true );
		if ( false === $decoded ) {
			return false;
		}

		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return false;
		}

		$key = $this->get_encryption_key();

		// Try AES-256-GCM first (iv=12 + tag=16 + ciphertext).
		if ( strlen( $decoded ) > 28 && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) ) {
			$iv        = substr( $decoded, 0, 12 );
			$tag       = substr( $decoded, 12, 16 );
			$encrypted = substr( $decoded, 28 );

			$decrypted = openssl_decrypt( $encrypted, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

			if ( false !== $decrypted ) {
				return $decrypted;
			}
		}

		// Fallback: try legacy AES-256-CBC (iv=16 + ciphertext).
		if ( strlen( $decoded ) > 16 ) {
			$iv        = substr( $decoded, 0, 16 );
			$encrypted = substr( $decoded, 16 );

			$decrypted = openssl_decrypt( $encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );

			return $decrypted;
		}

		return false;
	}

	/**
	 * Get encryption key derived from WordPress auth salt.
	 *
	 * @return string 32-byte key.
	 */
	private function get_encryption_key() {
		$salt = wp_salt( 'auth' );
		return substr( hash( 'sha256', $salt, true ), 0, 32 );
	}
}
