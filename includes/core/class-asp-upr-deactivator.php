<?php
/**
 * Deactivation routines.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Clears scheduled events.
 */
final class ASP_UPR_Deactivator {
	/**
	 * Deactivate ASP_UPR_Ultimate_Points_And_Rewards.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'asp_upr_daily_points_expiry' );
		flush_rewrite_rules();
	}
}
