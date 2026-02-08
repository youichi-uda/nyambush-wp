<?php
/**
 * Dashboard widget template.
 *
 * @package Nyambush
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( null === $status ) : ?>
	<p><?php esc_html_e( 'Unable to retrieve security status. Please check your connection.', 'nyambush' ); ?></p>
	<p>
		<a href="<?php echo esc_url( admin_url( 'options-general.php?page=nyambush' ) ); ?>">
			<?php esc_html_e( 'Go to Settings', 'nyambush' ); ?>
		</a>
	</p>
<?php else : ?>
	<?php
	$nyambush_risk_score   = isset( $status['risk_score'] ) ? $status['risk_score'] : null;
	$nyambush_summary      = isset( $status['findings_summary'] ) ? $status['findings_summary'] : array();
	$nyambush_last_scan    = isset( $status['last_scan'] ) ? $status['last_scan'] : null;
	$nyambush_last_sync    = isset( $status['last_sync'] ) ? $status['last_sync'] : null;
	$nyambush_report_url   = isset( $status['report_url'] ) ? $status['report_url'] : null;
	$nyambush_vuln_plugins = isset( $status['vulnerable_plugins'] ) ? $status['vulnerable_plugins'] : array();

	$nyambush_critical = isset( $nyambush_summary['critical'] ) ? (int) $nyambush_summary['critical'] : 0;
	$nyambush_high     = isset( $nyambush_summary['high'] ) ? (int) $nyambush_summary['high'] : 0;
	$nyambush_medium   = isset( $nyambush_summary['medium'] ) ? (int) $nyambush_summary['medium'] : 0;
	$nyambush_low      = isset( $nyambush_summary['low'] ) ? (int) $nyambush_summary['low'] : 0;
	$nyambush_info     = isset( $nyambush_summary['info'] ) ? (int) $nyambush_summary['info'] : 0;

	// Determine risk level class.
	if ( null !== $nyambush_risk_score ) {
		if ( $nyambush_risk_score >= 80 ) {
			$nyambush_risk_class = 'nyambush-risk--critical';
			$nyambush_risk_label = __( 'Critical', 'nyambush' );
		} elseif ( $nyambush_risk_score >= 60 ) {
			$nyambush_risk_class = 'nyambush-risk--high';
			$nyambush_risk_label = __( 'High', 'nyambush' );
		} elseif ( $nyambush_risk_score >= 40 ) {
			$nyambush_risk_class = 'nyambush-risk--medium';
			$nyambush_risk_label = __( 'Medium', 'nyambush' );
		} else {
			$nyambush_risk_class = 'nyambush-risk--low';
			$nyambush_risk_label = __( 'Low', 'nyambush' );
		}
	}
	?>

	<?php if ( null !== $nyambush_risk_score ) : ?>
	<div class="nyambush-widget__risk <?php echo esc_attr( $nyambush_risk_class ); ?>">
		<span class="nyambush-widget__risk-score"><?php echo esc_html( $nyambush_risk_score ); ?></span>
		<span class="nyambush-widget__risk-label"><?php echo esc_html( $nyambush_risk_label ); ?></span>
	</div>
	<?php endif; ?>

	<div class="nyambush-widget__findings">
		<?php if ( $nyambush_critical > 0 ) : ?>
		<span class="nyambush-badge nyambush-badge--critical">
			<?php
			printf(
				/* translators: %d: Number of critical findings */
				esc_html__( '%d Critical', 'nyambush' ),
				(int) $nyambush_critical
			);
			?>
		</span>
		<?php endif; ?>
		<?php if ( $nyambush_high > 0 ) : ?>
		<span class="nyambush-badge nyambush-badge--high">
			<?php
			printf(
				/* translators: %d: Number of high findings */
				esc_html__( '%d High', 'nyambush' ),
				(int) $nyambush_high
			);
			?>
		</span>
		<?php endif; ?>
		<?php if ( $nyambush_medium > 0 ) : ?>
		<span class="nyambush-badge nyambush-badge--medium">
			<?php
			printf(
				/* translators: %d: Number of medium findings */
				esc_html__( '%d Medium', 'nyambush' ),
				(int) $nyambush_medium
			);
			?>
		</span>
		<?php endif; ?>
		<?php if ( $nyambush_low > 0 ) : ?>
		<span class="nyambush-badge nyambush-badge--low">
			<?php
			printf(
				/* translators: %d: Number of low findings */
				esc_html__( '%d Low', 'nyambush' ),
				(int) $nyambush_low
			);
			?>
		</span>
		<?php endif; ?>
		<?php if ( 0 === $nyambush_critical && 0 === $nyambush_high && 0 === $nyambush_medium && 0 === $nyambush_low ) : ?>
		<span class="nyambush-badge nyambush-badge--safe">
			<?php esc_html_e( 'No issues found', 'nyambush' ); ?>
		</span>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $nyambush_vuln_plugins ) ) : ?>
	<div class="nyambush-widget__plugins">
		<h4><?php esc_html_e( 'Vulnerable Plugins', 'nyambush' ); ?></h4>
		<ul>
			<?php foreach ( $nyambush_vuln_plugins as $nyambush_plugin_name ) : ?>
			<li><?php echo esc_html( $nyambush_plugin_name ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php endif; ?>

	<div class="nyambush-widget__meta">
		<?php if ( $nyambush_last_scan ) : ?>
		<p class="description">
			<?php
			printf(
				/* translators: %s: Last scan time */
				esc_html__( 'Last scan: %s', 'nyambush' ),
				esc_html( $nyambush_last_scan )
			);
			?>
		</p>
		<?php endif; ?>
		<?php if ( $nyambush_last_sync ) : ?>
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

	<?php if ( $nyambush_report_url ) : ?>
	<p>
		<a href="<?php echo esc_url( $nyambush_report_url ); ?>" target="_blank" rel="noopener noreferrer" class="button">
			<?php esc_html_e( 'View Full Report', 'nyambush' ); ?> &rarr;
		</a>
	</p>
	<?php endif; ?>
<?php endif; ?>
