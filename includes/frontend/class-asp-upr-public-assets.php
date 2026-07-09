<?php
/**
 * Public assets.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Enqueues frontend scripts and styles.
 */
class ASP_UPR_Public_Assets {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_style( 'asp-upr-public', ASP_UPR_PLUGIN_URL . 'assets/css/public.css', array(), ASP_UPR_VERSION );
		wp_enqueue_script( 'asp-upr-public', ASP_UPR_PLUGIN_URL . 'assets/js/public.js', array( 'jquery' ), ASP_UPR_VERSION, true );
		wp_localize_script(
			'asp-upr-public',
			'uprPublic',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);
	}
}
