<?php
/**
 * Reward gateway manager.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Registers the reward points payment gateway.
 */
class ASP_UPR_Gateway_Manager {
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
	 * @param ASP_UPR_Points_Ledger     $ledger Ledger.
	 * @param ASP_UPR_Points_Calculator $calculator Calculator.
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
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateway' ) );
		add_action( 'plugins_loaded', array( $this, 'load_gateway' ), 20 );
	}

	/**
	 * Load gateway class.
	 *
	 * @return void
	 */
	public function load_gateway() {
		if ( class_exists( 'WC_Payment_Gateway' ) ) {
			require_once ASP_UPR_ABSPATH . 'includes/gateways/class-asp-upr-wc-gateway-reward-points.php';
		}
	}

	/**
	 * Register gateway class.
	 *
	 * @param array $gateways Gateways.
	 * @return array
	 */
	public function register_gateway( $gateways ) {
		$this->load_gateway();
		$gateways[] = 'ASP_UPR_WC_Gateway_Reward_Points';
		return $gateways;
	}
}
