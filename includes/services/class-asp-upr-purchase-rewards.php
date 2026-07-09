<?php
/**
 * Purchase reward handling.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Awards and reverses order points.
 */
class ASP_UPR_Purchase_Rewards {
	/**
	 * Ledger.
	 *
	 * @var ASP_UPR_Points_Ledger
	 */
	private $ledger;

	/**
	 * Rules engine.
	 *
	 * @var ASP_UPR_Rules_Engine
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @param ASP_UPR_Points_Ledger $ledger Ledger.
	 * @param ASP_UPR_Rules_Engine  $rules Rules engine.
	 */
	public function __construct( ASP_UPR_Points_Ledger $ledger, ASP_UPR_Rules_Engine $rules ) {
		$this->ledger = $ledger;
		$this->rules  = $rules;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'woocommerce_order_status_completed', array( $this, 'award_for_order' ) );
		if ( 'yes' === get_option( 'asp_upr_award_on_processing', 'no' ) ) {
			add_action( 'woocommerce_order_status_processing', array( $this, 'award_for_order' ) );
		}
		add_action( 'woocommerce_order_status_refunded', array( $this, 'reverse_for_order' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'reverse_for_order' ) );
	}

	/**
	 * Award points when an order reaches the configured status.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function award_for_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_asp_upr_purchase_points_awarded' ) ) {
			return;
		}

		$user_id = $order->get_user_id();
		if ( ! $user_id || 'yes' !== get_option( 'asp_upr_enabled', 'yes' ) ) {
			return;
		}

		$amount = 'subtotal' === get_option( 'asp_upr_calculate_purchase_on', 'total' ) ? $order->get_subtotal() : $order->get_total();
		if ( $amount < (float) get_option( 'asp_upr_min_order_amount_to_earn', 0 ) ) {
			return;
		}

		$points = $this->rules->calculate( 'purchase', $this->get_order_rule_context( $order, $amount ) );
		if ( $points <= 0 ) {
			return;
		}

		$days       = absint( get_option( 'asp_upr_points_expire_days', 365 ) );
		$expires_at = $days ? gmdate( 'Y-m-d H:i:s', time() + ( $days * DAY_IN_SECONDS ) ) : null;

		$result = $this->ledger->add_points(
			$user_id,
			$points,
			'purchase',
			array(
				'reference_id' => $order_id,
				'description'  => sprintf( /* translators: %d order id. */ __( 'Purchase reward for order #%d.', 'asp-upr-ultimate-points-and-rewards-program' ), $order_id ),
				'expires_at'   => $expires_at,
			)
		);

		if ( ! is_wp_error( $result ) ) {
			$order->update_meta_data( '_asp_upr_purchase_points_awarded', $points );
			$order->save();
			do_action( 'asp_upr_points_earned_for_order', $order, $points );
		}
	}

	/**
	 * Build rich context for earning-rule criteria.
	 *
	 * @param WC_Order $order Order.
	 * @param float    $amount Amount used for earning calculation.
	 * @return array
	 */
	private function get_order_rule_context( $order, $amount ) {
		$product_ids     = array();
		$product_cat_ids = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$product_id = $item->get_product_id();
			if ( $product_id ) {
				$product_ids[] = $product_id;
				$product_cat_ids = array_merge( $product_cat_ids, wc_get_product_cat_ids( $product_id ) );
			}

			$variation_id = $item->get_variation_id();
			if ( $variation_id ) {
				$product_ids[] = $variation_id;
			}
		}

		$user       = $order->get_user();
		$user_roles = $user ? (array) $user->roles : array();

		return array(
			'amount'          => $amount,
			'user_id'         => $order->get_user_id(),
			'user_roles'      => array_values( array_unique( $user_roles ) ),
			'payment_method'  => $order->get_payment_method(),
			'coupons'         => $order->get_coupon_codes(),
			'order_id'        => $order->get_id(),
			'product_ids'     => array_values( array_unique( array_filter( array_map( 'absint', $product_ids ) ) ) ),
			'product_cat_ids' => array_values( array_unique( array_filter( array_map( 'absint', $product_cat_ids ) ) ) ),
		);
	}

	/**
	 * Reverse purchase points for refunded or cancelled orders.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function reverse_for_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_asp_upr_purchase_points_reversed' ) ) {
			return;
		}

		$user_id = $order->get_user_id();
		if ( $user_id ) {
			$this->ledger->reverse_transaction( $user_id, $order_id, 'purchase' );
			$order->update_meta_data( '_asp_upr_purchase_points_reversed', 'yes' );
			$order->save();
		}
	}
}