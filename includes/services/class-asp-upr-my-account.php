<?php
/**
 * My Account integration.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Adds points account endpoint and shortcode.
 */
class ASP_UPR_My_Account {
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
		add_action( 'init', array( $this, 'endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ) );
		add_action( 'woocommerce_account_points_endpoint', array( $this, 'render' ) );
		add_shortcode( 'asp_upr_points_history', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Add endpoint.
	 *
	 * @return void
	 */
	public function endpoint() {
		add_rewrite_endpoint( 'points', EP_ROOT | EP_PAGES );
	}

	/**
	 * Add account menu item.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public function menu_items( $items ) {
		$label = get_option( 'asp_upr_points_label', __( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ) );
		$items['points'] = $label;
		return $items;
	}

	/**
	 * Render account endpoint.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$user_id = get_current_user_id();
		wc_get_template(
			'myaccount/points-history.php',
			array(
				'balance' => $this->ledger->get_balance( $user_id ),
				'history' => $this->ledger->get_history( $user_id, array( 'limit' => 50 ) ),
				'rank'    => get_user_meta( $user_id, '_asp_upr_current_rank', true ),
			),
			'',
			ASP_UPR_ABSPATH . 'templates/'
		);
	}

	/**
	 * Shortcode renderer.
	 *
	 * @return string
	 */
	public function shortcode() {
		ob_start();
		$this->render();
		return ob_get_clean();
	}

	/**
	 * Register a dynamic Gutenberg block.
	 *
	 * @return void
	 */
	public function register_block() {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'upr/points-history',
				array(
					'api_version'     => 2,
					'render_callback' => array( $this, 'shortcode' ),
					'title'           => __( 'Points History', 'asp-upr-ultimate-points-and-rewards-program' ),
					'category'        => 'woocommerce',
				)
			);
		}
	}
}
