<?php
/**
 * Database ASP_UPR_Schema.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Manages custom database tables.
 */
final class ASP_UPR_Schema {
	/**
	 * Get ledger table name.
	 *
	 * @return string
	 */
	public static function ledger_table() {
		global $wpdb;
		return $wpdb->prefix . 'asp_upr_points_ledger';
	}

	/**
	 * Get rules table name.
	 *
	 * @return string
	 */
	public static function rules_table() {
		global $wpdb;
		return $wpdb->prefix . 'asp_upr_points_rules';
	}

	/**
	 * Get referrals table name.
	 *
	 * @return string
	 */
	public static function referrals_table() {
		global $wpdb;
		return $wpdb->prefix . 'asp_upr_referrals';
	}

	/**
	 * Ensure custom tables exist.
	 *
	 * @return void
	 */
	public static function maybe_create_tables() {
		global $wpdb;

		$tables = array(
			self::ledger_table(),
			self::rules_table(),
			self::referrals_table(),
		);

		foreach ( $tables as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( $found !== $table ) {
				self::create_tables();
				return;
			}
		}
	}
	/**
	 * Create custom tables.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$ledger  = self::ledger_table();
		$rules   = self::rules_table();
		$refs    = self::referrals_table();

		dbDelta(
			"CREATE TABLE {$ledger} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				points decimal(20,4) NOT NULL DEFAULT 0,
				balance_after decimal(20,4) NOT NULL DEFAULT 0,
				type varchar(40) NOT NULL,
				reference_id bigint(20) unsigned NULL,
				description text NULL,
				status varchar(20) NOT NULL DEFAULT 'approved',
				expires_at datetime NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_status (user_id,status),
				KEY type_ref (type,reference_id),
				KEY expires_at (expires_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$rules} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				rule_type varchar(60) NOT NULL,
				name varchar(191) NOT NULL DEFAULT '',
				conditions longtext NULL,
				points_value decimal(20,4) NOT NULL DEFAULT 0,
				points_type varchar(20) NOT NULL DEFAULT 'fixed',
				priority int(11) NOT NULL DEFAULT 10,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				start_date datetime NULL,
				end_date datetime NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY active_type (is_active,rule_type),
				KEY priority (priority)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$refs} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				referrer_user_id bigint(20) unsigned NOT NULL,
				referred_user_id bigint(20) unsigned NULL,
				referral_code varchar(64) NOT NULL,
				order_id bigint(20) unsigned NULL,
				ip_hash varchar(64) NULL,
				status varchar(20) NOT NULL DEFAULT 'tracked',
				points_paid decimal(20,4) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY code (referral_code),
				KEY referrer (referrer_user_id),
				KEY referred (referred_user_id)
			) {$charset};"
		);
	}
}
