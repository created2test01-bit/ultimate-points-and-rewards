<?php
/**
 * Referral rewards.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Tracks referral links and awards referral points.
 */
class ASP_UPR_Referral_Rewards {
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
		add_action( 'init', array( $this, 'capture_referral' ) );
		add_action( 'user_register', array( $this, 'attach_referral_to_user' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'award_purchase_referral' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
	}

	/**
	 * Register referral query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'asp_upr_ref';
		return $vars;
	}

	/**
	 * Capture referral code into a cookie.
	 *
	 * @return void
	 */
	public function capture_referral() {
		$code = isset( $_GET['asp_upr_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['asp_upr_ref'] ) ) : '';
		if ( ! $code ) {
			return;
		}

		$days = absint( get_option( 'asp_upr_referral_cookie_days', 30 ) );
		wc_setcookie( 'asp_upr_ref', $code, time() + ( max( 1, $days ) * DAY_IN_SECONDS ) );
	}

	/**
	 * Attach referral to a new user and optionally award signup reward.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function attach_referral_to_user( $user_id ) {
		$code = isset( $_COOKIE['asp_upr_ref'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['asp_upr_ref'] ) ) : '';
		if ( ! $code ) {
			return;
		}

		$referrer_id = $this->get_user_id_by_code( $code );
		if ( ! $referrer_id || (int) $referrer_id === (int) $user_id ) {
			return;
		}

		update_user_meta( $user_id, '_asp_upr_referred_by', $referrer_id );
		$this->record_referral( $referrer_id, $user_id, $code, 0, 'signup' );

		if ( 'yes' === get_option( 'asp_upr_referral_signup_enabled', 'no' ) ) {
			$points = (float) get_option( 'asp_upr_referral_signup_points', 0 );
			if ( $points > 0 ) {
				$this->ledger->add_points( $referrer_id, $points, 'referral', array( 'reference_id' => $user_id, 'description' => __( 'Referral signup reward.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
			}
		}
	}

	/**
	 * Award purchase referral points.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function award_purchase_referral( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_asp_upr_referral_points_awarded' ) ) {
			return;
		}

		$user_id     = $order->get_user_id();
		$referrer_id = $user_id ? absint( get_user_meta( $user_id, '_asp_upr_referred_by', true ) ) : 0;
		if ( ! $referrer_id || $referrer_id === $user_id ) {
			return;
		}

		if ( 'yes' !== get_option( 'asp_upr_referral_every_purchase_enabled', 'no' ) && $this->has_prior_completed_order( $user_id, $order_id ) ) {
			return;
		}

		$points = $this->rules->calculate( 'referral_purchase', array( 'amount' => $order->get_total(), 'order_id' => $order_id, 'user_id' => $user_id ) );
		$this->ledger->add_points( $referrer_id, $points, 'referral', array( 'reference_id' => $order_id, 'description' => __( 'Referral purchase reward.', 'asp-upr-ultimate-points-and-rewards-program' ) ) );
		$this->record_referral( $referrer_id, $user_id, $this->get_referral_code( $referrer_id ), $order_id, 'purchase', $points );
		$order->update_meta_data( '_asp_upr_referral_points_awarded', $points );
		$order->save();
	}

	/**
	 * Get or create a user referral code.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public function get_referral_code( $user_id ) {
		$code = get_user_meta( $user_id, '_asp_upr_referral_code', true );
		if ( ! $code ) {
			$code = wp_generate_password( 10, false, false );
			update_user_meta( $user_id, '_asp_upr_referral_code', $code );
		}
		return $code;
	}

	/**
	 * Find a user by referral code.
	 *
	 * @param string $code Referral code.
	 * @return int
	 */
	private function get_user_id_by_code( $code ) {
		$users = get_users( array( 'meta_key' => '_asp_upr_referral_code', 'meta_value' => $code, 'number' => 1, 'fields' => 'ids' ) );
		return $users ? absint( $users[0] ) : 0;
	}

	/**
	 * Check if user already had completed orders.
	 *
	 * @param int $user_id User ID.
	 * @param int $current_order_id Current order ID.
	 * @return bool
	 */
	private function has_prior_completed_order( $user_id, $current_order_id ) {
		$orders = wc_get_orders( array( 'customer_id' => $user_id, 'status' => 'completed', 'exclude' => array( $current_order_id ), 'limit' => 1, 'return' => 'ids' ) );
		return ! empty( $orders );
	}

	/**
	 * Record referral event.
	 *
	 * @param int    $referrer_id Referrer user ID.
	 * @param int    $user_id Referred user ID.
	 * @param string $code Referral code.
	 * @param int    $order_id Order ID.
	 * @param string $status Status.
	 * @param float  $points Points paid.
	 * @return void
	 */
	private function record_referral( $referrer_id, $user_id, $code, $order_id, $status, $points = 0 ) {
		global $wpdb;
		$wpdb->insert(
			ASP_UPR_Schema::referrals_table(),
			array(
				'referrer_user_id' => absint( $referrer_id ),
				'referred_user_id' => absint( $user_id ),
				'referral_code'    => sanitize_text_field( $code ),
				'order_id'         => absint( $order_id ),
				'ip_hash'          => isset( $_SERVER['REMOTE_ADDR'] ) ? hash( 'sha256', sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '',
				'status'           => sanitize_key( $status ),
				'points_paid'      => (float) $points,
				'created_at'       => current_time( 'mysql', true ),
				'updated_at'       => current_time( 'mysql', true ),
			)
		);
	}
}
