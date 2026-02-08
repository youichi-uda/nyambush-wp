/**
 * Nyambush Admin JavaScript
 *
 * Handles AJAX interactions for the settings page.
 * Compatible with WP 4.0+ (no ES6+ syntax).
 *
 * @package Nyambush
 */

/* global jQuery, nyambush_ajax, nyambush_i18n */

(function ($) {
	'use strict';

	/**
	 * Get a translated string.
	 * Uses nyambush_i18n object injected via wp_localize_script().
	 *
	 * @param {string} key Translation key.
	 * @return {string} Translated string or key if not found.
	 */
	function __( key ) {
		if ( typeof nyambush_i18n !== 'undefined' && nyambush_i18n[ key ] ) {
			return nyambush_i18n[ key ];
		}
		return key;
	}

	/**
	 * Set the action status message.
	 *
	 * @param {string} message Status message.
	 * @param {string} type    Message type: 'loading', 'success', or 'error'.
	 */
	function setStatus( message, type ) {
		var $status = $( '#nyambush-action-status' );
		$status
			.text( message )
			.removeClass( 'nyambush-success nyambush-error' );

		if ( type === 'success' ) {
			$status.addClass( 'nyambush-success' );
		} else if ( type === 'error' ) {
			$status.addClass( 'nyambush-error' );
		}
	}

	$( document ).ready(
		function () {
			// Test connection button.
			$( '#nyambush-test-connection' ).on(
				'click',
				function () {
					var $btn = $( this );
					$btn.prop( 'disabled', true );
					setStatus( __( 'testing' ), 'loading' );

					$.ajax(
						{
							url: nyambush_ajax.ajax_url,
							type: 'POST',
							data: {
								action: 'nyambush_test_connection',
								nonce: nyambush_ajax.nonce
							},
							success: function ( response ) {
								if ( response.success ) {
									setStatus( __( 'connected' ), 'success' );
								} else {
									var msg = response.data && response.data.message
									? response.data.message
									: __( 'not_connected' );
									setStatus( msg, 'error' );
								}
							},
							error: function () {
								setStatus( __( 'error' ), 'error' );
							},
							complete: function () {
								$btn.prop( 'disabled', false );
							}
						}
					);
				}
			);

			// Manual sync button.
			$( '#nyambush-manual-sync' ).on(
				'click',
				function () {
					if ( ! confirm( __( 'confirm_sync' ) ) ) {
							return;
					}

					var $btn = $( this );
					$btn.prop( 'disabled', true );
					setStatus( __( 'syncing' ), 'loading' );

					$.ajax(
						{
							url: nyambush_ajax.ajax_url,
							type: 'POST',
							data: {
								action: 'nyambush_manual_sync',
								nonce: nyambush_ajax.nonce
							},
							success: function ( response ) {
								if ( response.success ) {
									var data = response.data;
									var msg  = __( 'success' );
									if ( data && data.vulnerability_summary ) {
										msg += ' (' + data.vulnerability_summary.total + ' vulnerabilities found)';
									}
									setStatus( msg, 'success' );
								} else {
									var errorMsg = response.data && response.data.message
									? response.data.message
									: __( 'error' );
									setStatus( errorMsg, 'error' );
								}
							},
							error: function () {
								setStatus( __( 'error' ), 'error' );
							},
							complete: function () {
								$btn.prop( 'disabled', false );
							}
						}
					);
				}
			);
		}
	);
})( jQuery );
