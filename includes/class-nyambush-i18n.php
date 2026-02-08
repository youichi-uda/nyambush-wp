<?php
/**
 * Internationalization functionality.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_I18n
 *
 * Loads the plugin text domain for translation.
 */
class Nyambush_I18n {

	/**
	 * Load the plugin text domain.
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain(
			'nyambush',
			false,
			dirname( dirname( plugin_basename( __FILE__ ) ) ) . '/languages'
		);
	}
}
