<?php
/**
 * Admin ASP_UPR_Reports.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Provides CSV export and report helpers.
 */
class ASP_UPR_Reports {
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
		add_action( 'admin_post_asp_upr_export_points_report', array( $this, 'export_csv' ) );
	}

	/**
	 * Export a ledger CSV.
	 *
	 * @return void
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'asp_upr_export_points_report' ) ) {
			wp_die( esc_html__( 'You do not have permission to export this report.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		global $wpdb;
		$table = ASP_UPR_Schema::ledger_table();
		$rows  = $wpdb->get_results( "SELECT created_at,user_id,type,points,balance_after,status,reference_id,description FROM {$table} ORDER BY created_at DESC LIMIT 5000", ARRAY_A );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=asp-upr-points-report.csv' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( 'created_at', 'user_id', 'type', 'points', 'balance_after', 'status', 'reference_id', 'description' ) );
		foreach ( $rows as $row ) {
			fputcsv( $output, $row );
		}
		fclose( $output );
		exit;
	}
}
