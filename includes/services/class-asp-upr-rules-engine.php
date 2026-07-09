<?php
/**
 * Rules engine.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Evaluates active rules for a context.
 */
class ASP_UPR_Rules_Engine {
	/**
	 * Calculator.
	 *
	 * @var ASP_UPR_Points_Calculator
	 */
	private $calculator;

	/**
	 * Constructor.
	 *
	 * @param ASP_UPR_Points_Calculator $calculator Calculator.
	 */
	public function __construct( ASP_UPR_Points_Calculator $calculator ) {
		$this->calculator = $calculator;
	}

	/**
	 * Calculate points for a rule type.
	 *
	 * @param string $rule_type Rule type.
	 * @param array  $context Context.
	 * @return float
	 */
	public function calculate( $rule_type, $context = array() ) {
		$base  = isset( $context['amount'] ) ? $this->calculator->currency_to_points( (float) $context['amount'], 'earn' ) : 0;
		$total = $base;

		foreach ( $this->get_active_rules( $rule_type ) as $rule ) {
			if ( ! $this->matches_conditions( $rule, $context ) ) {
				continue;
			}

			if ( 'percentage' === $rule['points_type'] ) {
				$total += $base * ( (float) $rule['points_value'] / 100 );
			} else {
				$total += (float) $rule['points_value'];
			}
		}

		return (float) apply_filters( 'asp_upr_calculate_points', $this->calculator->round_value( $total, 'earn' ), $rule_type, $context, $this );
	}

	/**
	 * Get active rules.
	 *
	 * @param string $rule_type Rule type.
	 * @return array
	 */
	public function get_active_rules( $rule_type ) {
		global $wpdb;

		$table = ASP_UPR_Schema::rules_table();
		$now   = current_time( 'mysql', true );

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE rule_type = %s AND is_active = 1 AND (start_date IS NULL OR start_date <= %s) AND (end_date IS NULL OR end_date >= %s) ORDER BY priority ASC, id ASC",
				sanitize_key( $rule_type ),
				$now,
				$now
			),
			ARRAY_A
		);
	}

	/**
	 * Check whether rule conditions match.
	 *
	 * @param array $rule Rule row.
	 * @param array $context Context.
	 * @return bool
	 */
	public function matches_conditions( $rule, $context ) {
		$conditions = ! empty( $rule['conditions'] ) ? json_decode( $rule['conditions'], true ) : array();
		if ( ! is_array( $conditions ) || empty( $conditions ) ) {
			return (bool) apply_filters( 'asp_upr_rule_matches_conditions', true, $rule, $context );
		}

		$matches = $this->matches_structured_conditions( $conditions, $context );
		if ( $matches ) {
			$matches = $this->matches_legacy_conditions( $conditions, $context );
		}

		return (bool) apply_filters( 'asp_upr_rule_matches_conditions', $matches, $rule, $context );
	}

	/**
	 * Evaluate admin-created earning-rule criteria.
	 *
	 * @param array $conditions Conditions.
	 * @param array $context Context.
	 * @return bool
	 */
	private function matches_structured_conditions( $conditions, $context ) {
		$amount = isset( $context['amount'] ) ? (float) $context['amount'] : 0;

		if ( isset( $conditions['min_amount'] ) && '' !== $conditions['min_amount'] && $amount < (float) $conditions['min_amount'] ) {
			return false;
		}

		if ( isset( $conditions['max_amount'] ) && '' !== $conditions['max_amount'] && $amount > (float) $conditions['max_amount'] ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['product_filter'] ) ? $conditions['product_filter'] : 'all', $this->context_array( $context, 'product_ids' ), $this->condition_array( $conditions, 'products' ) ) ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['product_cat_filter'] ) ? $conditions['product_cat_filter'] : 'all', $this->context_array( $context, 'product_cat_ids' ), $this->condition_array( $conditions, 'product_categories' ) ) ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['user_filter'] ) ? $conditions['user_filter'] : 'all', $this->context_array( $context, 'user_id' ), $this->condition_array( $conditions, 'users' ) ) ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['user_role_filter'] ) ? $conditions['user_role_filter'] : 'all', $this->context_array( $context, 'user_roles' ), $this->condition_array( $conditions, 'user_roles' ) ) ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['payment_method_filter'] ) ? $conditions['payment_method_filter'] : 'all', $this->context_array( $context, 'payment_method' ), $this->condition_array( $conditions, 'payment_methods' ) ) ) {
			return false;
		}

		if ( ! $this->matches_filter( isset( $conditions['coupon_filter'] ) ? $conditions['coupon_filter'] : 'all', $this->context_array( $context, 'coupons' ), $this->condition_array( $conditions, 'coupons' ) ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Preserve support for older simple key/value JSON conditions.
	 *
	 * @param array $conditions Conditions.
	 * @param array $context Context.
	 * @return bool
	 */
	private function matches_legacy_conditions( $conditions, $context ) {
		$structured_keys = array( 'min_amount', 'max_amount', 'product_filter', 'products', 'product_cat_filter', 'product_categories', 'user_filter', 'users', 'user_role_filter', 'user_roles', 'payment_method_filter', 'payment_methods', 'coupon_filter', 'coupons' );

		foreach ( $conditions as $key => $expected ) {
			if ( in_array( $key, $structured_keys, true ) ) {
				continue;
			}

			if ( ! array_key_exists( $key, $context ) ) {
				return false;
			}

			$actual = $context[ $key ];
			if ( is_array( $expected ) ) {
				if ( ! $this->array_intersects( (array) $actual, $expected ) ) {
					return false;
				}
			} elseif ( is_array( $actual ) ) {
				if ( ! in_array( (string) $expected, array_map( 'strval', $actual ), true ) ) {
					return false;
				}
			} elseif ( (string) $actual !== (string) $expected ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Match include/exclude/all filters against context values.
	 *
	 * @param string $filter Filter mode.
	 * @param array  $actual Actual values.
	 * @param array  $expected Expected values.
	 * @return bool
	 */
	private function matches_filter( $filter, $actual, $expected ) {
		if ( empty( $expected ) || 'all' === $filter ) {
			return true;
		}

		$intersects = $this->array_intersects( $actual, $expected );

		if ( 'include' === $filter ) {
			return $intersects;
		}

		if ( 'exclude' === $filter ) {
			return ! $intersects;
		}

		return true;
	}

	/**
	 * Return a context value as an array.
	 *
	 * @param array  $context Context.
	 * @param string $key Key.
	 * @return array
	 */
	private function context_array( $context, $key ) {
		if ( ! array_key_exists( $key, $context ) || '' === $context[ $key ] || null === $context[ $key ] ) {
			return array();
		}

		return is_array( $context[ $key ] ) ? array_values( $context[ $key ] ) : array( $context[ $key ] );
	}

	/**
	 * Return a condition value as an array.
	 *
	 * @param array  $conditions Conditions.
	 * @param string $key Key.
	 * @return array
	 */
	private function condition_array( $conditions, $key ) {
		if ( empty( $conditions[ $key ] ) ) {
			return array();
		}

		$value = is_array( $conditions[ $key ] ) ? $conditions[ $key ] : explode( ',', (string) $conditions[ $key ] );
		$value = array_map( 'trim', $value );

		return array_values( array_filter( $value, 'strlen' ) );
	}

	/**
	 * Compare arrays loosely as strings so numeric IDs from DB/forms match integers.
	 *
	 * @param array $actual Actual values.
	 * @param array $expected Expected values.
	 * @return bool
	 */
	private function array_intersects( $actual, $expected ) {
		$actual   = array_map( 'strval', (array) $actual );
		$expected = array_map( 'strval', (array) $expected );

		return ! empty( array_intersect( $actual, $expected ) );
	}
}