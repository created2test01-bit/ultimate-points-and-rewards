<?php
/**
 * Points earned email.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer points earned email.
 */
class ASP_UPR_WC_Email_Points_Earned extends ASP_UPR_WC_Email_Points_Base {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'asp_upr_points_earned';
		$this->customer_email = true;
		$this->title          = __( 'Points earned', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->description    = __( 'Sent when a customer earns points.', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->template_html  = 'emails/points-earned.php';
		$this->template_plain = 'emails/plain-points-earned.php';
		$this->placeholders   = array( '{shop_name}' => $this->get_blogname() );
		parent::__construct();
	}
}
