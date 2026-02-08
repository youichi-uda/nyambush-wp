<?php
/**
 * WordPress environment data collector.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Nyambush_Collector
 *
 * Collects WordPress environment data for security assessment.
 * Only collects non-sensitive configuration data — never passwords,
 * database credentials, or post content.
 */
class Nyambush_Collector {

	/**
	 * Collect all environment data.
	 *
	 * @return array Complete environment data.
	 */
	public function collect_all() {
		return array(
			'wp_version'       => get_bloginfo( 'version' ),
			'php_version'      => PHP_VERSION,
			'plugins'          => $this->collect_plugins(),
			'themes'           => $this->collect_themes(),
			'debug_mode'       => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'ssl_enforced'     => is_ssl(),
			'user_counts'      => $this->collect_user_counts(),
			'file_permissions' => $this->collect_file_permissions(),
		);
	}

	/**
	 * Collect installed plugins information.
	 *
	 * @return array Plugin data.
	 */
	private function collect_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins    = get_plugins();
		$active_plugins = get_option( 'active_plugins', array() );
		$plugins        = array();

		foreach ( $all_plugins as $path => $plugin_data ) {
			$slug = dirname( $path );
			if ( '.' === $slug ) {
				$slug = basename( $path, '.php' );
			}

			$plugins[] = array(
				'name'    => isset( $plugin_data['Name'] ) ? $plugin_data['Name'] : '',
				'slug'    => $slug,
				'version' => isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : '',
				'active'  => in_array( $path, $active_plugins, true ),
			);
		}

		return $plugins;
	}

	/**
	 * Collect installed themes information.
	 *
	 * @return array Theme data.
	 */
	private function collect_themes() {
		$all_themes   = wp_get_themes();
		$active_theme = get_stylesheet();
		$themes       = array();

		foreach ( $all_themes as $slug => $theme ) {
			$themes[] = array(
				'name'    => $theme->get( 'Name' ),
				'slug'    => $slug,
				'version' => $theme->get( 'Version' ),
				'active'  => ( $slug === $active_theme ),
			);
		}

		return $themes;
	}

	/**
	 * Collect user counts by role.
	 *
	 * @return array User counts keyed by role.
	 */
	private function collect_user_counts() {
		$user_data = count_users();
		$counts    = array(
			'total' => isset( $user_data['total_users'] ) ? $user_data['total_users'] : 0,
		);

		if ( isset( $user_data['avail_roles'] ) && is_array( $user_data['avail_roles'] ) ) {
			foreach ( $user_data['avail_roles'] as $role => $count ) {
				$counts[ $role ] = $count;
			}
		}

		return $counts;
	}

	/**
	 * Collect file permissions for critical files.
	 *
	 * @return array File permissions keyed by file name.
	 */
	private function collect_file_permissions() {
		$permissions = array();
		$files       = array(
			'wp-config.php' => ABSPATH . 'wp-config.php',
			'.htaccess'     => ABSPATH . '.htaccess',
		);

		foreach ( $files as $name => $path ) {
			if ( file_exists( $path ) ) {
				$perms = fileperms( $path );
				if ( false !== $perms ) {
					$permissions[ $name ] = substr( sprintf( '%o', $perms ), -4 );
				} else {
					$permissions[ $name ] = 'unknown';
				}
			} else {
				$permissions[ $name ] = 'not_found';
			}
		}

		return $permissions;
	}

	/**
	 * Get a summary of collected data for display in the admin UI.
	 *
	 * @return array Summary data.
	 */
	public function get_summary() {
		$data = $this->collect_all();

		return array(
			'wp_version'   => $data['wp_version'],
			'php_version'  => $data['php_version'],
			'plugin_count' => count( $data['plugins'] ),
			'theme_count'  => count( $data['themes'] ),
			'debug_mode'   => $data['debug_mode'],
			'ssl_enforced' => $data['ssl_enforced'],
			'admin_count'  => isset( $data['user_counts']['administrator'] ) ? $data['user_counts']['administrator'] : 0,
			'total_users'  => isset( $data['user_counts']['total'] ) ? $data['user_counts']['total'] : 0,
		);
	}
}
