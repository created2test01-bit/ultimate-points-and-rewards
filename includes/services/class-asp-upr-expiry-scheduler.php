<?php
/**
 * Points expiry scheduler.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Expires old approved point rows.
 */
class ASP_UPR_Expiry_Scheduler {
	/**
	 * Ledger.
	 *
	 * @var ASP_UPR_Points_Ledger
	 */
	private $ledger;

	/**
	 * Constructor.
	 *
	 * @param ASP_UPR_Points_Ledger $ledger Ledger.
	 */
	public function __construct( ASP_UPR_Points_Ledger $ledger ) {
		$this->ledger = $ledger;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'asp_upr_daily_points_expiry', array( $this, 'expire_points' ) );
	}

	/**
	 * Expire due points.
	 *
	 * @return void
	 */
	public function expire_points() {
		global $wpdb;
		$table = ASP_UPR_Schema::ledger_table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id,user_id,points FROM {$table} WHERE points > 0 AND status = %s AND expires_at IS NOT NULL AND expires_at < %s LIMIT 500", 'approved', current_time( 'mysql', true ) ), ARRAY_A );

		foreach ( $rows as $row ) {
			$this->ledger->deduct_points( $row['user_id'], $row['points'], 'expiry', array( 'reference_id' => $row['id'], 'description' => __( 'Expired points.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			$wpdb->update( $table, array( 'status' => 'expired' ), array( 'id' => absint( $row['id'] ) ), array( '%s' ), array( '%d' ) );
		}
	}
}
