<?php
/**
 * ASP_UPR class autoloader.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads ASP_UPR prefixed classes.
 */
final class ASP_UPR_Autoloader {
	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Load a class file.
	 *
	 * @param string $class Class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		$classes = array(
			'ASP_UPR_Activator'                  => 'includes/core/class-asp-upr-activator.php',
			'ASP_UPR_Deactivator'                => 'includes/core/class-asp-upr-deactivator.php',
			'ASP_UPR_Compatibility'              => 'includes/core/class-asp-upr-compatibility.php',
			'ASP_UPR_Schema'                     => 'includes/database/class-asp-upr-schema.php',
			'ASP_UPR_Settings_Page'              => 'includes/admin/class-asp-upr-settings-page.php',
			'ASP_UPR_Rewards_Menu'               => 'includes/admin/class-asp-upr-rewards-menu.php',
			'ASP_UPR_Product_Meta'               => 'includes/admin/class-asp-upr-product-meta.php',
			'ASP_UPR_Reports'                    => 'includes/admin/class-asp-upr-reports.php',
			'ASP_UPR_User_Points_List_Table'     => 'includes/admin/list-tables/class-asp-upr-user-points-list-table.php',
			'ASP_UPR_Transaction_Log_List_Table' => 'includes/admin/list-tables/class-asp-upr-transaction-log-list-table.php',
			'ASP_UPR_Points_Ledger'              => 'includes/services/class-asp-upr-points-ledger.php',
			'ASP_UPR_Points_Calculator'          => 'includes/services/class-asp-upr-points-calculator.php',
			'ASP_UPR_Rules_Engine'               => 'includes/services/class-asp-upr-rules-engine.php',
			'ASP_UPR_Purchase_Rewards'           => 'includes/services/class-asp-upr-purchase-rewards.php',
			'ASP_UPR_Referral_Rewards'           => 'includes/services/class-asp-upr-referral-rewards.php',
			'ASP_UPR_Action_Rewards'             => 'includes/services/class-asp-upr-action-rewards.php',
			'ASP_UPR_Cashback'                   => 'includes/services/class-asp-upr-cashback.php',
			'ASP_UPR_Redemption'                 => 'includes/services/class-asp-upr-redemption.php',
			'ASP_UPR_Expiry_Scheduler'           => 'includes/services/class-asp-upr-expiry-scheduler.php',
			'ASP_UPR_Rank_Manager'               => 'includes/services/class-asp-upr-rank-manager.php',
			'ASP_UPR_My_Account'                 => 'includes/services/class-asp-upr-my-account.php',
			'ASP_UPR_Gateway_Manager'            => 'includes/gateways/class-asp-upr-gateway-manager.php',
			'ASP_UPR_Email_Manager'              => 'includes/emails/class-asp-upr-email-manager.php',
			'ASP_UPR_Public_Assets'              => 'includes/frontend/class-asp-upr-public-assets.php',
		);

		if ( isset( $classes[ $class ] ) ) {
			$file = ASP_UPR_ABSPATH . $classes[ $class ];
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	}
}