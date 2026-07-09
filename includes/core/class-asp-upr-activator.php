<?php
/**
 * Activation routines.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin activation.
 */
final class ASP_UPR_Activator {
	/**
	 * Activate plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		ASP_UPR_Schema::create_tables();

		if ( ! wp_next_scheduled( 'asp_upr_daily_points_expiry' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'asp_upr_daily_points_expiry' );
		}

		update_option( 'asp_upr_version', ASP_UPR_VERSION );
	}
}