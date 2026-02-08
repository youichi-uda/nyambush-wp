<?php
/**
 * The core plugin class.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush
 *
 * Orchestrates all plugin components and registers hooks via the Loader.
 */
class Nyambush {

	/**
	 * Hook loader instance.
	 *
	 * @var Nyambush_Loader
	 */
	protected $loader;

	/**
	 * API client instance.
	 *
	 * @var Nyambush_Api
	 */
	protected $api;

	/**
	 * Collector instance.
	 *
	 * @var Nyambush_Collector
	 */
	protected $collector;

	/**
	 * Admin instance.
	 *
	 * @var Nyambush_Admin
	 */
	protected $admin;

	/**
	 * Widget instance.
	 *
	 * @var Nyambush_Widget
	 */
	protected $widget;

	/**
	 * Cron instance.
	 *
	 * @var Nyambush_Cron
	 */
	protected $cron;

	/**
	 * I18n instance.
	 *
	 * @var Nyambush_I18n
	 */
	protected $i18n;

	/**
	 * Initialize the plugin.
	 */
	public function __construct() {
		$this->loader    = new Nyambush_Loader();
		$this->api       = new Nyambush_Api();
		$this->collector = new Nyambush_Collector();
		$this->admin     = new Nyambush_Admin( $this->api, $this->collector );
		$this->widget    = new Nyambush_Widget( $this->api );
		$this->cron      = new Nyambush_Cron( $this->api, $this->collector );
		$this->i18n      = new Nyambush_I18n();

		$this->define_i18n_hooks();
		$this->define_admin_hooks();
		$this->define_cron_hooks();
	}

	/**
	 * Register i18n hooks.
	 */
	private function define_i18n_hooks() {
		$this->loader->add_action( 'plugins_loaded', $this->i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register admin hooks.
	 */
	private function define_admin_hooks() {
		$this->loader->add_action( 'admin_menu', $this->admin, 'add_settings_page' );
		$this->loader->add_action( 'admin_init', $this->admin, 'register_settings' );
		$this->loader->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_assets' );
		$this->loader->add_filter( 'plugin_action_links_nyambush/nyambush.php', $this->admin, 'add_settings_link' );
		$this->loader->add_action( 'wp_ajax_nyambush_test_connection', $this->admin, 'ajax_test_connection' );
		$this->loader->add_action( 'wp_ajax_nyambush_manual_sync', $this->admin, 'ajax_manual_sync' );

		// Dashboard widget.
		$this->loader->add_action( 'wp_dashboard_setup', $this->widget, 'register_widget' );
	}

	/**
	 * Register cron hooks.
	 */
	private function define_cron_hooks() {
		$this->loader->add_action( 'nyambush_sync_cron', $this->cron, 'run_sync' );
	}

	/**
	 * Run the loader to register all hooks.
	 */
	public function run() {
		$this->loader->run();
	}
}
