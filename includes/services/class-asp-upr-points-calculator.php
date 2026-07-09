<?php
/**
 * Points conversion and rounding.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Calculates and rounds point values.
 */
class ASP_UPR_Points_Calculator {
	/**
	 * Convert currency to points.
	 *
	 * @param float  $amount Currency amount.
	 * @param string $context Calculation context.
	 * @return float
	 */
	public function currency_to_points( $amount, $context = 'earn' ) {
		$rate = (float) get_option( 'asp_upr_currency_to_points_rate', 10 );
		return $this->round_value( (float) $amount * $rate, $context );
	}

	/**
	 * Convert points to currency.
	 *
	 * @param float  $points Points amount.
	 * @param string $context Calculation context.
	 * @return float
	 */
	public function points_to_currency( $points, $context = 'redeem' ) {
		$rate = max( 0.0001, (float) get_option( 'asp_upr_points_to_currency_rate', 100 ) );
		return (float) $points / $rate;
	}

	/**
	 * Apply configured rounding.
	 *
	 * @param float  $value Value.
	 * @param string $context Context.
	 * @return float
	 */
	public function round_value( $value, $context = 'earn' ) {
		$option = 'redeem' === $context ? 'asp_upr_redeem_rounding_mode' : 'asp_upr_earn_rounding_mode';
		$mode   = get_option( $option, 'floor' );

		switch ( $mode ) {
			case 'ceil':
				$result = ceil( $value );
				break;
			case 'round':
				$result = round( $value );
				break;
			case 'none':
				$result = (float) $value;
				break;
			case 'floor':
			default:
				$result = floor( $value );
				break;
		}

		return (float) apply_filters( 'asp_upr_round_value', $result, $value, $context, $mode );
	}
}
