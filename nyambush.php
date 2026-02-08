<?php
/**
 * Nyambush - Attack Surface Management
 *
 * @package     Nyambush
 * @author      Nyambush Team
 * @copyright   2026 Nyambush
 * @license     GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Nyambush
 * Plugin URI:        https://nyambush.app
 * Description:       Connect your WordPress site to Nyambush ASM platform for continuous vulnerability monitoring and security assessment.
 * Version:           1.0.1
 * Requires at least: 4.0
 * Requires PHP:      5.6
 * Author:            Nyambush Team
 * Text Domain:       nyambush
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

// Abort if called directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current plugin version.
 */
define( 'NYAMBUSH_VERSION', '1.0.1' );

/**
 * Plugin directory path.
 */
define( 'NYAMBUSH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'NYAMBUSH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Nyambush API base URL.
 */
define( 'NYAMBUSH_API_BASE', 'https://nyambush.app/api/wordpress' );

// Check PHP version.
if ( version_compare( PHP_VERSION, '5.6', '<' ) ) {
	add_action( 'admin_notices', 'nyambush_php_version_notice' );
	return;
}

/**
 * Display PHP version error notice.
 */
function nyambush_php_version_notice() {
	$message = sprintf(
		/* translators: %s: Required PHP version */
		esc_html__( 'Nyambush requires PHP %s or higher. Please update your PHP version.', 'nyambush' ),
		'5.6'
	);
	printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
}

// Auto-update from GitHub Releases via plugin-update-checker.
require_once NYAMBUSH_PLUGIN_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$nyambush_update_checker = PucFactory::buildUpdateChecker(
	'https://github.com/youichi-uda/nyambush-wp/',
	__FILE__,
	'nyambush'
);
$nyambush_update_checker->getVcsApi()->enableReleaseAssets();

// Include required files.
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-loader.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-i18n.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-api.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-collector.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-admin.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-widget.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush-cron.php';
require_once NYAMBUSH_PLUGIN_DIR . 'includes/class-nyambush.php';

/**
 * Begin plugin execution.
 */
function nyambush_run() {
	$plugin = new Nyambush();
	$plugin->run();
}
nyambush_run();

/**
 * Activation hook.
 */
function nyambush_activate() {
	// Schedule cron job.
	if ( ! wp_next_scheduled( 'nyambush_sync_cron' ) ) {
		$frequency = get_option( 'nyambush_sync_frequency', 'twicedaily' );
		wp_schedule_event( time(), $frequency, 'nyambush_sync_cron' );
	}

	// Set default options.
	add_option( 'nyambush_api_key', '' );
	add_option( 'nyambush_domain_id', '' );
	add_option( 'nyambush_sync_frequency', 'twicedaily' );
	add_option( 'nyambush_connected', false );
}
register_activation_hook( __FILE__, 'nyambush_activate' );

/**
 * Deactivation hook.
 */
function nyambush_deactivate() {
	wp_clear_scheduled_hook( 'nyambush_sync_cron' );
}
register_deactivation_hook( __FILE__, 'nyambush_deactivate' );
