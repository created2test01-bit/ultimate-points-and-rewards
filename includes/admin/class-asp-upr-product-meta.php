<?php
/**
 * Product point settings.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Adds product-level earn and redeem controls.
 */
class ASP_UPR_Product_Meta {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/**
	 * Render product fields.
	 *
	 * @return void
	 */
	public function fields() {
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'      => '_asp_upr_points_mode',
				'label'   => esc_html__( 'Reward points mode', 'asp-upr-ultimate-points-and-rewards-program' ),
				'options' => array(
					''           => esc_html__( 'Use global rules', 'asp-upr-ultimate-points-and-rewards-program' ),
					'fixed'      => esc_html__( 'Fixed points', 'asp-upr-ultimate-points-and-rewards-program' ),
					'multiplier' => esc_html__( 'Multiplier', 'asp-upr-ultimate-points-and-rewards-program' ),
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => '_asp_upr_points_value',
				'label'             => esc_html__( 'Reward points value', 'asp-upr-ultimate-points-and-rewards-program' ),
				'type'              => 'number',
				'custom_attributes' => array( 'step' => '0.0001' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'    => '_asp_upr_disable_redemption',
				'label' => esc_html__( 'Disable points redemption', 'asp-upr-ultimate-points-and-rewards-program' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save product fields.
	 *
	 * @param \WC_Product $product Product object.
	 * @return void
	 */
	public function save( $product ) {
		$product->update_meta_data( '_asp_upr_points_mode', isset( $_POST['_asp_upr_points_mode'] ) ? wc_clean( wp_unslash( $_POST['_asp_upr_points_mode'] ) ) : '' );
		$product->update_meta_data( '_asp_upr_points_value', isset( $_POST['_asp_upr_points_value'] ) ? wc_format_decimal( wp_unslash( $_POST['_asp_upr_points_value'] ) ) : '' );
		$product->update_meta_data( '_asp_upr_disable_redemption', isset( $_POST['_asp_upr_disable_redemption'] ) ? 'yes' : 'no' );
	}
}
