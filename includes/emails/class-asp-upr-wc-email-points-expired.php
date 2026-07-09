<?php
/**
 * Points expired email.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer points expired email.
 */
class ASP_UPR_WC_Email_Points_Expired extends ASP_UPR_WC_Email_Points_Base {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'asp_upr_points_expired';
		$this->customer_email = true;
		$this->title          = __( 'Points expired', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->description    = __( 'Sent after points expire.', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->template_html  = 'emails/points-expired.php';
		$this->template_plain = 'emails/plain-points-expired.php';
		parent::__construct();
	}
}
