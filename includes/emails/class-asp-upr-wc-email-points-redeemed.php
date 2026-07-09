<?php
/**
 * Points redeemed email.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer points redeemed email.
 */
class ASP_UPR_WC_Email_Points_Redeemed extends ASP_UPR_WC_Email_Points_Base {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'asp_upr_points_redeemed';
		$this->customer_email = true;
		$this->title          = __( 'Points redeemed', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->description    = __( 'Sent when a customer redeems points.', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->template_html  = 'emails/points-redeemed.php';
		$this->template_plain = 'emails/plain-points-redeemed.php';
		parent::__construct();
	}
}
