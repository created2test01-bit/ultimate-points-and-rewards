<?php
/**
 * Cashback rewards.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles promotional cashback points.
 */
class ASP_UPR_Cashback {
	/**
	 * Ledger.
	 *
	 * @var ASP_UPR_Points_Ledger
	 */
	private $ledger;

	/**
	 * Rules.
	 *
	 * @var ASP_UPR_Rules_Engine
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @param ASP_UPR_Points_Ledger $ledger Ledger.
	 * @param ASP_UPR_Rules_Engine  $rules Rules.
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
		add_action( 'woocommerce_order_status_completed', array( $this, 'award_cashback' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'banner' ), 25 );
		add_shortcode( 'asp_upr_cashback_banner', array( $this, 'shortcode' ) );
	}

	/**
	 * Award cashback.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function award_cashback( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_asp_upr_cashback_awarded' ) || ! $order->get_user_id() ) {
			return;
		}

		$points = $this->rules->calculate( 'cashback', array( 'amount' => $order->get_total(), 'order_id' => $order_id, 'user_id' => $order->get_user_id() ) );
		if ( $points > 0 ) {
			$this->ledger->add_points( $order->get_user_id(), $points, 'cashback', array( 'reference_id' => $order_id, 'description' => __( 'Cashback campaign reward.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			$order->update_meta_data( '_asp_upr_cashback_awarded', $points );
			$order->save();
		}
	}

	/**
	 * Render product banner.
	 *
	 * @return void
	 */
	public function banner() {
		echo wp_kses_post( $this->shortcode() );
	}

	/**
	 * Cashback banner shortcode.
	 *
	 * @return string
	 */
	public function shortcode() {
		$text = apply_filters( 'asp_upr_cashback_banner_text', __( 'Earn bonus cashback points on eligible purchases.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		return '<div class="asp-upr-cashback-banner">' . esc_html( $text ) . '</div>';
	}
}