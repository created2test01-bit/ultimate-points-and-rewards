<?php
/**
 * Reward points payment gateway.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pays a full order using points.
 */
class ASP_UPR_WC_Gateway_Reward_Points extends WC_Payment_Gateway {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'reward_points';
		$this->method_title       = __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->method_description = __( 'Allow customers to pay using their points balance.', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->has_fields         = false;
		$this->supports           = array( 'products', 'refunds' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title', __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ) );
		$this->description = $this->get_option( 'description', __( 'Pay for this order with your reward points.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Gateway settings fields.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'      => array( 'title' => __( 'Enable/Disable', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'checkbox', 'label' => __( 'Enable reward points gateway', 'asp-upr-ultimate-points-and-rewards-program' ), 'default' => 'no' ),
			'title'        => array( 'title' => __( 'Title', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'text', 'default' => __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ) ),
			'description'  => array( 'title' => __( 'Description', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'textarea', 'default' => __( 'Pay using your points balance.', 'asp-upr-ultimate-points-and-rewards-program' ) ),
			'order_status' => array( 'title' => __( 'Paid order status', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'select', 'default' => 'processing', 'options' => array( 'processing' => __( 'Processing', 'asp-upr-ultimate-points-and-rewards-program' ), 'completed' => __( 'Completed', 'asp-upr-ultimate-points-and-rewards-program' ) ) ),
		);
	}

	/**
	 * Check if gateway is available.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() || ! is_user_logged_in() || ! WC()->cart ) {
			return false;
		}

		$ledger     = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'ledger' );
		$calculator = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'calculator' );
		if ( ! $ledger || ! $calculator ) {
			return false;
		}

		$required = $calculator->currency_to_points( WC()->cart->total, 'redeem' );
		return $ledger->get_balance( get_current_user_id() ) >= $required;
	}

	/**
	 * Process payment.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order      = wc_get_order( $order_id );
		$ledger     = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'ledger' );
		$calculator = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'calculator' );
		$points     = $calculator->currency_to_points( $order->get_total(), 'redeem' );
		$result     = $ledger->deduct_points( $order->get_user_id(), $points, 'redemption', array( 'reference_id' => $order_id, 'description' => __( 'Full order paid with points.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );

		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			return array( 'result' => 'failure' );
		}

		$order->update_meta_data( '_asp_upr_points_paid', $points );
		$order->payment_complete();
		$order->update_status( $this->get_option( 'order_status', 'processing' ) );
		$order->save();
		WC()->cart->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Refund paid points.
	 *
	 * @param int        $order_id Order ID.
	 * @param float|null $amount Refund amount.
	 * @param string     $reason Reason.
	 * @return bool|\WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}
		$calculator = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'calculator' );
		$ledger     = ASP_UPR_Ultimate_Points_And_Rewards::instance()->service( 'ledger' );
		$points     = $calculator->currency_to_points( null === $amount ? $order->get_total() : $amount, 'redeem' );
		$result     = $ledger->add_points( $order->get_user_id(), $points, 'redemption_refund', array( 'reference_id' => $order_id, 'description' => __( 'Reward gateway refund.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );

		return is_wp_error( $result ) ? $result : true;
	}
}