<?php
/**
 * Settings page template.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nyambush_connected = get_option( 'nyambush_connected', false );
$nyambush_last_sync = get_option( 'nyambush_last_sync', '' );
$nyambush_summary   = $this->collector->get_summary();
?>
<div class="wrap nyambush-settings">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<div class="nyambush-settings__grid">
		<div class="nyambush-settings__main">
			<form method="post" action="options.php">
				<?php
				settings_fields( 'nyambush_settings' );
				do_settings_sections( 'nyambush' );
				submit_button( __( 'Save Settings', 'nyambush' ) );
				?>
			</form>

			<?php if ( $nyambush_connected ) : ?>
			<div class="nyambush-card">
				<h2><?php esc_html_e( 'Actions', 'nyambush' ); ?></h2>
				<p>
					<button type="button" class="button" id="nyambush-test-connection">
						<?php esc_html_e( 'Test Connection', 'nyambush' ); ?>
					</button>
					<button type="button" class="button button-primary" id="nyambush-manual-sync">
						<?php esc_html_e( 'Sync Now', 'nyambush' ); ?>
					</button>
					<span id="nyambush-action-status"></span>
				</p>
				<?php if ( ! empty( $nyambush_last_sync ) ) : ?>
				<p class="description">
					<?php
					printf(
						/* translators: %s: Last sync time */
						esc_html__( 'Last sync: %s', 'nyambush' ),
						esc_html( $nyambush_last_sync )
					);
					?>
				</p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>

		<div class="nyambush-settings__sidebar">
			<div class="nyambush-card">
				<h2><?php esc_html_e( 'Data Preview', 'nyambush' ); ?></h2>
				<p class="description"><?php esc_html_e( 'This is what will be sent to Nyambush:', 'nyambush' ); ?></p>
				<table class="widefat striped">
					<tbody>
						<tr>
							<td><strong><?php esc_html_e( 'WordPress', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['wp_version'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'PHP', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['php_version'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Plugins', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['plugin_count'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Themes', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['theme_count'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Debug Mode', 'nyambush' ); ?></strong></td>
							<td><?php echo $nyambush_summary['debug_mode'] ? esc_html__( 'On', 'nyambush' ) : esc_html__( 'Off', 'nyambush' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'SSL', 'nyambush' ); ?></strong></td>
							<td><?php echo $nyambush_summary['ssl_enforced'] ? esc_html__( 'Yes', 'nyambush' ) : esc_html__( 'No', 'nyambush' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Admin Users', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['admin_count'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Total Users', 'nyambush' ); ?></strong></td>
							<td><?php echo esc_html( $nyambush_summary['total_users'] ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>

			<div class="nyambush-card">
				<h2><?php esc_html_e( 'About Nyambush', 'nyambush' ); ?></h2>
				<p><?php esc_html_e( 'Nyambush is an Attack Surface Management platform that monitors your WordPress site for vulnerabilities.', 'nyambush' ); ?></p>
				<p>
					<a href="https://nyambush.app" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Visit nyambush.app', 'nyambush' ); ?> &rarr;
					</a>
				</p>
			</div>
		</div>
	</div>
</div>
