<?php
/**
 * WooCommerce Reward Points submenu.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Adds a Reward Points item under the WooCommerce menu.
 */
class ASP_UPR_Rewards_Menu {
	/**
	 * Menu slug.
	 *
	 * @var string
	 */
	const SLUG = 'asp-upr-reward-points';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 60 );
		add_action( 'admin_menu', array( $this, 'move_after_orders' ), PHP_INT_MAX );
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'remove_settings_tab' ), 999 );
	}

	/**
	 * Register the page callback without keeping the default visible submenu row.
	 *
	 * @return void
	 */
	public function register_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ),
			__( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Move Reward Points directly after the Orders submenu.
	 *
	 * @return void
	 */
	public function move_after_orders() {
		global $submenu, $_parent_pages;

		if ( empty( $submenu['woocommerce'] ) || ! is_array( $submenu['woocommerce'] ) ) {
			return;
		}

		remove_submenu_page( 'woocommerce', self::SLUG );
		remove_submenu_page( 'woocommerce', 'wc-settings&tab=asp_upr_reward_points' );
		remove_submenu_page( 'woocommerce', 'woocommerce-points-and-rewards' );

		foreach ( $submenu['woocommerce'] as $index => $item ) {
			if ( $this->is_reward_points_item( $item ) ) {
				unset( $submenu['woocommerce'][ $index ] );
			}
		}

		$reward_item = array(
			__( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ),
			'manage_woocommerce',
			self::SLUG,
			__( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ),
		);

		$ordered = array();
		$inserted = false;

		foreach ( array_values( $submenu['woocommerce'] ) as $item ) {
			$ordered[] = $item;

			if ( $this->is_orders_item( $item ) ) {
				$ordered[] = $reward_item;
				$inserted = true;
			}
		}

		if ( ! $inserted ) {
			$ordered[] = $reward_item;
		}

		$submenu['woocommerce'] = $this->dedupe_reward_points_items( $ordered );
		$_parent_pages[ self::SLUG ] = 'woocommerce';
	}

	/**
	 * Keep only the first Reward Points submenu item.
	 *
	 * @param array $items Submenu items.
	 * @return array
	 */
	private function dedupe_reward_points_items( $items ) {
		$clean = array();
		$seen  = false;

		foreach ( $items as $item ) {
			if ( $this->is_reward_points_item( $item ) ) {
				if ( $seen ) {
					continue;
				}

				$item[0] = __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' );
				$item[1] = 'manage_woocommerce';
				$item[2] = self::SLUG;
				$item[3] = __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' );
				$seen = true;
			}

			$clean[] = $item;
		}

		return $clean;
	}

	/**
	 * Remove the old WooCommerce settings tab if anything registers it.
	 *
	 * @param array $tabs WooCommerce settings tabs.
	 * @return array
	 */
	public function remove_settings_tab( $tabs ) {
		unset( $tabs['asp_upr_reward_points'] );
		return $tabs;
	}

	/**
	 * Check whether a submenu item is any Reward Points variant.
	 *
	 * @param array $item Submenu item.
	 * @return bool
	 */
	private function is_reward_points_item( $item ) {
		$title = isset( $item[0] ) ? wp_strip_all_tags( (string) $item[0] ) : '';
		$slug  = isset( $item[2] ) ? (string) $item[2] : '';
		$normalized_title = strtolower( preg_replace( '/[^a-z0-9]+/i', '', $title ) );
		$normalized_slug  = strtolower( preg_replace( '/[^a-z0-9]+/i', '', $slug ) );

		return self::SLUG === $slug
			|| 'wc-settings&tab=asp_upr_reward_points' === $slug
			|| false !== strpos( $slug, 'tab=asp_upr_reward_points' )
			|| false !== strpos( $slug, 'woocommerce-points-and-rewards' )
			|| false !== strpos( $slug, 'points-and-rewards' )
			|| false !== strpos( $slug, 'points_rewards' )
			|| false !== strpos( $normalized_slug, 'rewardpoints' )
			|| false !== strpos( $normalized_slug, 'pointsrewards' )
			|| false !== strpos( $normalized_title, 'rewardpoints' )
			|| false !== strpos( $normalized_title, 'pointsrewards' );
	}

	/**
	 * Check whether a submenu item is WooCommerce Orders.
	 *
	 * @param array $item Submenu item.
	 * @return bool
	 */
	private function is_orders_item( $item ) {
		$slug = isset( $item[2] ) ? (string) $item[2] : '';

		return false !== strpos( $slug, 'post_type=shop_order' )
			|| false !== strpos( $slug, 'page=wc-orders' )
			|| 'wc-orders' === $slug;
	}

	/**
	 * Render Reward Points settings.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		$settings = new ASP_UPR_Settings_Page();
		$settings->output();
	}
}
