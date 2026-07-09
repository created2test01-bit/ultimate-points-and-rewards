<?php
/**
 * Cart and checkout redemption.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Supports partial redemption as a negative fee.
 */
class ASP_UPR_Redemption {
	/**
	 * Ledger.
	 *
	 * @var ASP_UPR_Points_Ledger
	 */
	private $ledger;

	/**
	 * Calculator.
	 *
	 * @var ASP_UPR_Points_Calculator
	 */
	private $calculator;

	/**
	 * Constructor.
	 *
	 * @param ASP_UPR_Points_Ledger      $ledger Ledger.
	 * @param ASP_UPR_Points_Calculator  $calculator Calculator.
	 */
	public function __construct( ASP_UPR_Points_Ledger $ledger, ASP_UPR_Points_Calculator $calculator ) {
		$this->ledger     = $ledger;
		$this->calculator = $calculator;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'woocommerce_before_cart_totals', array( $this, 'render_cart_box' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_fee' ) );
		add_action( 'wp_ajax_asp_upr_set_redemption', array( $this, 'ajax_set_redemption' ) );
		add_action( 'wp_ajax_nopriv_asp_upr_set_redemption', array( $this, 'ajax_set_redemption' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'persist_order_meta' ), 20, 2 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'deduct_after_order' ), 20 );
		add_action( 'woocommerce_order_status_failed', array( $this, 'reverse_for_order' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'reverse_for_order' ) );
	}

	/**
	 * Render cart redemption box.
	 *
	 * @return void
	 */
	public function render_cart_box() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$balance = $this->ledger->get_balance( get_current_user_id() );
		wc_get_template(
			'cart-redemption.php',
			array(
				'balance' => $balance,
				'nonce'   => wp_create_nonce( 'asp_upr_set_redemption' ),
			),
			'',
			ASP_UPR_ABSPATH . 'templates/'
		);
	}

	/**
	 * Apply negative fee.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function apply_fee( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		$points = WC()->session ? (float) WC()->session->get( 'asp_upr_redeem_points', 0 ) : 0;
		if ( $points <= 0 || ! is_user_logged_in() ) {
			return;
		}

		$points   = $this->validate_points_for_cart( get_current_user_id(), $points, $cart );
		$discount = min( $this->calculator->points_to_currency( $points, 'redeem' ), (float) $cart->get_subtotal() );

		if ( $discount > 0 ) {
			$cart->add_fee( __( 'Points redemption', 'asp-upr-ultimate-points-and-rewards-program' ), -$discount, false );
		}
	}

	/**
	 * Set redemption via AJAX.
	 *
	 * @return void
	 */
	public function ajax_set_redemption() {
		check_ajax_referer( 'asp_upr_set_redemption', 'nonce' );

		if ( ! is_user_logged_in() || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to redeem points.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
		}

		$points = isset( $_POST['points'] ) ? wc_format_decimal( wp_unslash( $_POST['points'] ) ) : 0;
		$points = $this->validate_points_for_cart( get_current_user_id(), $points, WC()->cart );
		WC()->session->set( 'asp_upr_redeem_points', $points );

		wp_send_json_success(
			array(
				'points'   => $points,
				'discount' => wc_price( $this->calculator->points_to_currency( $points, 'redeem' ) ),
			)
		);
	}

	/**
	 * Persist order redemption meta.
	 *
	 * @param \WC_Order $order Order.
	 * @param array     $data Checkout data.
	 * @return void
	 */
	public function persist_order_meta( $order, $data ) {
		$points = WC()->session ? (float) WC()->session->get( 'asp_upr_redeem_points', 0 ) : 0;
		if ( $points > 0 ) {
			$order->update_meta_data( '_asp_upr_points_redeemed', $points );
			$order->update_meta_data( '_asp_upr_points_discount_amount', $this->calculator->points_to_currency( $points, 'redeem' ) );
		}
	}

	/**
	 * Deduct points after successful order placement.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function deduct_after_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_asp_upr_points_redemption_deducted' ) ) {
			return;
		}

		$points  = (float) $order->get_meta( '_asp_upr_points_redeemed' );
		$user_id = $order->get_user_id();
		if ( $points > 0 && $user_id ) {
			$result = $this->ledger->deduct_points( $user_id, $points, 'redemption', array( 'reference_id' => $order_id, 'description' => __( 'Checkout points redemption.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			if ( is_wp_error( $result ) ) {
				throw new \Exception( esc_html( $result->get_error_message() ) );
			}
			$order->update_meta_data( '_asp_upr_points_redemption_deducted', 'yes' );
			$order->save();
			WC()->session->set( 'asp_upr_redeem_points', 0 );
		}
	}

	/**
	 * Reverse redemption points.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function reverse_for_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->get_meta( '_asp_upr_points_redemption_deducted' ) || $order->get_meta( '_asp_upr_points_redemption_reversed' ) ) {
			return;
		}
		$this->ledger->reverse_transaction( $order->get_user_id(), $order_id, 'redemption' );
		$order->update_meta_data( '_asp_upr_points_redemption_reversed', 'yes' );
		$order->save();
	}

	/**
	 * Validate points against balance and caps.
	 *
	 * @param int      $user_id User ID.
	 * @param float    $points Points requested.
	 * @param \WC_Cart $cart Cart.
	 * @return float
	 */
	private function validate_points_for_cart( $user_id, $points, $cart ) {
		$balance = $this->ledger->get_balance( $user_id );
		$points  = min( (float) $points, $balance );
		$min     = (float) get_option( 'asp_upr_min_points_redeemable', 1 );
		$max_abs = (float) get_option( 'asp_upr_max_points_redeemable_order', 0 );
		$max_pct = (float) get_option( 'asp_upr_max_redeem_percent', 50 );
		$subtotal = (float) $cart->get_subtotal();
		$max_by_percent = $this->calculator->currency_to_points( $subtotal * ( $max_pct / 100 ), 'redeem' );

		if ( $max_abs > 0 ) {
			$points = min( $points, $max_abs );
		}

		$points = min( $points, $max_by_percent );
		return $points >= $min ? $points : 0;
	}
}
