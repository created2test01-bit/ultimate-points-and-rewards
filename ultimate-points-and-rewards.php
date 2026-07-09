<?php
/**
 * Plugin Name: Ultimate Points and Rewards Program
 * Description: A WooCommerce points, rewards, referrals, ranks, expiry, and redemption system.
 * Version: 1.0.0
 * Author: Custom Development
 * Text Domain: asp-upr-ultimate-points-and-rewards-program
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 10.0
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

! defined( 'ASP_UPR_VERSION' ) && define( 'ASP_UPR_VERSION', '1.0.0' );
! defined( 'ASP_UPR_PLUGIN_FILE' ) && define( 'ASP_UPR_PLUGIN_FILE', __FILE__ );
! defined( 'ASP_UPR_ABSPATH' ) && define( 'ASP_UPR_ABSPATH', plugin_dir_path( __FILE__ ) );
! defined( 'ASP_UPR_PLUGIN_URL' ) && define( 'ASP_UPR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
! defined( 'ASP_UPR_PLUGIN_BASENAME' ) && define( 'ASP_UPR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Include main class file.
if ( ! class_exists( 'ASP_UPR_Ultimate_Points_And_Rewards' ) ) {
	include_once ASP_UPR_ABSPATH . 'includes/class-ultimate-points-and-rewards.php';
}

/**
 * Return the main plugin instance.
 *
 * @return ASP_UPR_Ultimate_Points_And_Rewards
 */
function ASP_UPR() {
	return ASP_UPR_Ultimate_Points_And_Rewards::instance();
}

// Initialize the plugin.
ASP_UPR();