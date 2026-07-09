<?php
/**
 * ASP_UPR_Compatibility helpers.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Handles dependency notices.
 */
final class ASP_UPR_Compatibility {
	/**
	 * Show WooCommerce missing notice.
	 *
	 * @return void
	 */
	public static function woocommerce_missing_notice() {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Ultimate Points and Rewards Program requires WooCommerce to be installed and active.', 'asp-upr-ultimate-points-and-rewards-program' ) . '</p></div>';
	}

	/**
	 * Deactivate ASP_UPR_Ultimate_Points_And_Rewards if WooCommerce is unavailable.
	 *
	 * @return void
	 */
	public static function deactivate_without_woocommerce() {
		if ( current_user_can( 'activate_plugins' ) && ! class_exists( 'WooCommerce' ) ) {
			deactivate_plugins( ASP_UPR_PLUGIN_BASENAME );
		}
	}
}
