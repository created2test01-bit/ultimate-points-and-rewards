<?php
/**
 * Action-based rewards.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Awards signup, review, and payment-gateway bonuses.
 */
class ASP_UPR_Action_Rewards {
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
		add_action( 'user_register', array( $this, 'signup_reward' ) );
		add_action( 'transition_comment_status', array( $this, 'review_reward' ), 10, 3 );
		add_action( 'asp_upr_points_earned_for_order', array( $this, 'gateway_bonus' ), 10, 2 );
	}

	/**
	 * Award signup reward once.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function signup_reward( $user_id ) {
		if ( get_user_meta( $user_id, '_asp_upr_signup_rewarded', true ) || 'yes' !== get_option( 'asp_upr_signup_reward_enabled', 'no' ) ) {
			return;
		}
		$points = (float) get_option( 'asp_upr_signup_reward_points', 0 );
		if ( $points > 0 ) {
			$this->ledger->add_points( $user_id, $points, 'signup', array( 'description' => __( 'Signup reward.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			update_user_meta( $user_id, '_asp_upr_signup_rewarded', 'yes' );
		}
	}

	/**
	 * Award approved verified review reward.
	 *
	 * @param string      $new_status New status.
	 * @param string      $old_status Old status.
	 * @param \WP_Comment $comment Comment.
	 * @return void
	 */
	public function review_reward( $new_status, $old_status, $comment ) {
		if ( 'approved' !== $new_status || 'review' !== get_comment_type( $comment ) || 'yes' !== get_option( 'asp_upr_review_reward_enabled', 'no' ) ) {
			return;
		}

		$user_id = absint( $comment->user_id );
		$post_id = absint( $comment->comment_post_ID );
		if ( ! $user_id || get_comment_meta( $comment->comment_ID, '_asp_upr_review_rewarded', true ) || ! wc_customer_bought_product( $comment->comment_author_email, $user_id, $post_id ) ) {
			return;
		}

		$points = (float) get_option( 'asp_upr_review_reward_points', 0 );
		if ( $points > 0 ) {
			$this->ledger->add_points( $user_id, $points, 'review', array( 'reference_id' => $comment->comment_ID, 'description' => __( 'Approved product review reward.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			update_comment_meta( $comment->comment_ID, '_asp_upr_review_rewarded', 'yes' );
		}
	}

	/**
	 * Award payment gateway bonus.
	 *
	 * @param \WC_Order $order Order.
	 * @param float     $earned_points Base points.
	 * @return void
	 */
	public function gateway_bonus( $order, $earned_points ) {
		$gateway = get_option( 'asp_upr_gateway_bonus_method', '' );
		if ( ! $gateway || $gateway !== $order->get_payment_method() || $order->get_meta( '_asp_upr_gateway_bonus_awarded' ) ) {
			return;
		}

		$type   = get_option( 'asp_upr_gateway_bonus_type', 'fixed' );
		$value  = (float) get_option( 'asp_upr_gateway_bonus_value', 0 );
		$points = 'percentage' === $type ? ( (float) $earned_points * $value / 100 ) : $value;

		if ( $points > 0 ) {
			$this->ledger->add_points( $order->get_user_id(), $points, 'gateway_bonus', array( 'reference_id' => $order->get_id(), 'description' => __( 'Payment gateway bonus.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			$order->update_meta_data( '_asp_upr_gateway_bonus_awarded', $points );
			$order->save();
		}
	}
}
