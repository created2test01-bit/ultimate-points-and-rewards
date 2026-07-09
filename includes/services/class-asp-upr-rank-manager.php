<?php
/**
 * Rank manager.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Calculates and stores loyalty ranks.
 */
class ASP_UPR_Rank_Manager {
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
		add_action( 'asp_upr_points_transaction_created', array( $this, 'maybe_update_rank' ), 10, 2 );
		add_filter( 'asp_upr_calculate_points', array( $this, 'apply_rank_multiplier' ), 20, 4 );
	}

	/**
	 * Update rank after a transaction.
	 *
	 * @param int $transaction_id Transaction ID.
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function maybe_update_rank( $transaction_id, $user_id ) {
		$new = $this->calculate_rank( $user_id );
		$old = get_user_meta( $user_id, '_asp_upr_current_rank', true );
		if ( $new && $new !== $old ) {
			update_user_meta( $user_id, '_asp_upr_current_rank', $new );
			do_action( 'asp_upr_rank_changed', $user_id, $old, $new );
		}
	}

	/**
	 * Apply current rank multiplier.
	 *
	 * @param float       $points Points.
	 * @param string      $rule_type Rule type.
	 * @param array       $context Context.
	 * @param ASP_UPR_Rules_Engine $engine Rules engine.
	 * @return float
	 */
	public function apply_rank_multiplier( $points, $rule_type, $context, $engine ) {
		if ( 'purchase' !== $rule_type || empty( $context['user_id'] ) ) {
			return $points;
		}

		$rank = get_user_meta( absint( $context['user_id'] ), '_asp_upr_current_rank', true );
		foreach ( $this->rank_definitions() as $definition ) {
			if ( $rank === $definition['name'] ) {
				return (float) $points * max( 0, (float) $definition['multiplier'] );
			}
		}
		return $points;
	}

	/**
	 * Calculate rank.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public function calculate_rank( $user_id ) {
		global $wpdb;
		$table = ASP_UPR_Schema::ledger_table();
		$total = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(points),0) FROM {$table} WHERE user_id = %d AND points > 0 AND status = %s", absint( $user_id ), 'approved' ) );
		$current = '';

		foreach ( $this->rank_definitions() as $definition ) {
			if ( $total >= (float) $definition['threshold'] ) {
				$current = sanitize_text_field( $definition['name'] );
			}
		}

		return $current;
	}

	/**
	 * Get configured ranks.
	 *
	 * @return array
	 */
	private function rank_definitions() {
		$definitions = json_decode( get_option( 'asp_upr_rank_definitions', '' ), true );
		if ( ! is_array( $definitions ) ) {
			$definitions = array(
				array( 'name' => 'Bronze', 'threshold' => 0, 'multiplier' => 1 ),
				array( 'name' => 'Silver', 'threshold' => 1000, 'multiplier' => 1.25 ),
				array( 'name' => 'Gold', 'threshold' => 5000, 'multiplier' => 1.5 ),
			);
		}
		usort( $definitions, static function ( $a, $b ) { return (float) $a['threshold'] <=> (float) $b['threshold']; } );
		return $definitions;
	}
}
