<?php
/**
 * Uninstall cleanup.
 *
 * @package UltimatePointsRewards
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'asp_upr_remove_data_on_uninstall', 'no' ) ) {
	return;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asp_upr_points_ledger" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asp_upr_points_rules" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asp_upr_referrals" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'asp_upr_%'" );
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '_asp_upr_%'" );
