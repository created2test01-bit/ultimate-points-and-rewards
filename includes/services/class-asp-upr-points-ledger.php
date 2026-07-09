<?php
/**
 * Points ledger service.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Atomic ledger writes and balance reads.
 */
class ASP_UPR_Points_Ledger {
	/**
	 * Add points to a user.
	 *
	 * @param int    $user_id User ID.
	 * @param float  $points Points.
	 * @param string $type Ledger type.
	 * @param array  $args Optional row arguments.
	 * @return int|WP_Error
	 */
	public function add_points( $user_id, $points, $type, $args = array() ) {
		$points = abs( (float) $points );
		return $this->insert_transaction( $user_id, $points, $type, $args );
	}

	/**
	 * Deduct points from a user.
	 *
	 * @param int    $user_id User ID.
	 * @param float  $points Points.
	 * @param string $type Ledger type.
	 * @param array  $args Optional row arguments.
	 * @return int|WP_Error
	 */
	public function deduct_points( $user_id, $points, $type, $args = array() ) {
		$points = - abs( (float) $points );
		return $this->insert_transaction( $user_id, $points, $type, $args );
	}

	/**
	 * Insert a signed transaction.
	 *
	 * @param int    $user_id User ID.
	 * @param float  $points Signed points.
	 * @param string $type Ledger type.
	 * @param array  $args Optional row arguments.
	 * @return int|WP_Error
	 */
	private function insert_transaction( $user_id, $points, $type, $args = array() ) {
		global $wpdb;

		$user_id = absint( $user_id );
		$type    = sanitize_key( $type );
		$status  = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'approved';

		if ( ! $user_id || 0.0 === (float) $points ) {
			return new WP_Error( 'asp_upr_invalid_ledger_transaction', __( 'Invalid points transaction.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		$current = $this->get_balance( $user_id );
		if ( $points < 0 && abs( $points ) > $current ) {
			return new WP_Error( 'asp_upr_insufficient_points', __( 'Insufficient points balance.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		$max_balance = (float) get_option( 'asp_upr_max_points_balance', 0 );
		if ( $points > 0 && $max_balance > 0 && $current >= $max_balance ) {
			return new WP_Error( 'asp_upr_balance_cap_reached', __( 'Maximum points balance reached.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}
		if ( $points > 0 && $max_balance > 0 && ( $current + $points ) > $max_balance ) {
			$points = $max_balance - $current;
		}

		$balance_after = $current + $points;
		$table         = ASP_UPR_Schema::ledger_table();
		$wpdb->query( 'START TRANSACTION' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'       => $user_id,
				'points'        => $points,
				'balance_after' => $balance_after,
				'type'          => $type,
				'reference_id'  => isset( $args['reference_id'] ) ? absint( $args['reference_id'] ) : null,
				'description'   => isset( $args['description'] ) ? wp_kses_post( $args['description'] ) : '',
				'status'        => $status,
				'expires_at'    => ! empty( $args['expires_at'] ) ? sanitize_text_field( $args['expires_at'] ) : null,
				'created_at'    => current_time( 'mysql', true ),
			),
			array( '%d', '%f', '%f', '%s', '%d', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			wc_get_logger()->error( $wpdb->last_error, array( 'source' => 'asp-upr-ledger' ) );
			return new WP_Error( 'asp_upr_ledger_insert_failed', __( 'Could not save points transaction.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		$wpdb->query( 'COMMIT' );
		do_action( 'asp_upr_points_transaction_created', $wpdb->insert_id, $user_id, $points, $type, $args );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get approved balance.
	 *
	 * @param int $user_id User ID.
	 * @return float
	 */
	public function get_balance( $user_id ) {
		global $wpdb;
		$table = ASP_UPR_Schema::ledger_table();
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(points),0) FROM {$table} WHERE user_id = %d AND status = %s", absint( $user_id ), 'approved' ) );
	}

	/**
	 * Get transaction history.
	 *
	 * @param int   $user_id User ID.
	 * @param array $filters Filters.
	 * @return array
	 */
	public function get_history( $user_id, $filters = array() ) {
		global $wpdb;

		$table  = ASP_UPR_Schema::ledger_table();
		$page   = max( 1, isset( $filters['page'] ) ? absint( $filters['page'] ) : 1 );
		$limit  = min( 100, max( 1, isset( $filters['limit'] ) ? absint( $filters['limit'] ) : 20 ) );
		$offset = ( $page - 1 ) * $limit;
		$where  = 'WHERE user_id = %d';
		$args   = array( absint( $user_id ) );

		if ( ! empty( $filters['type'] ) ) {
			$where .= ' AND type = %s';
			$args[] = sanitize_key( $filters['type'] );
		}

		$args[] = $limit;
		$args[] = $offset;

		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} {$where} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", $args ), ARRAY_A );
	}

	/**
	 * Reverse transactions for a reference.
	 *
	 * @param int    $user_id User ID.
	 * @param int    $reference_id Reference ID.
	 * @param string $type Original type.
	 * @return int|WP_Error
	 */
	public function reverse_transaction( $user_id, $reference_id, $type ) {
		global $wpdb;

		$table = ASP_UPR_Schema::ledger_table();
		$total = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(points),0) FROM {$table} WHERE user_id = %d AND reference_id = %d AND type = %s AND status = %s",
				absint( $user_id ),
				absint( $reference_id ),
				sanitize_key( $type ),
				'approved'
			)
		);

		if ( $total > 0 ) {
			return $this->deduct_points( $user_id, $total, 'reversal', array( 'reference_id' => $reference_id, 'description' => __( 'Reversed earned points.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
		}

		if ( $total < 0 ) {
			return $this->add_points( $user_id, abs( $total ), 'reversal', array( 'reference_id' => $reference_id, 'description' => __( 'Reversed redeemed points.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
		}

		return new WP_Error( 'asp_upr_no_transaction_to_reverse', __( 'No transaction found to reverse.', 'asp-upr-ultimate-points-and-rewards-program' ) );
	}
}
