<?php
/**
 * Points expiry reminder email.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer points expiry reminder email.
 */
class ASP_UPR_WC_Email_Points_Expiry_Reminder extends ASP_UPR_WC_Email_Points_Base {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'asp_upr_points_expiry_reminder';
		$this->customer_email = true;
		$this->title          = __( 'Points expiry reminder', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->description    = __( 'Sent before points expire.', 'asp-upr-ultimate-points-and-rewards-program' );
		$this->template_html  = 'emails/points-expiry-reminder.php';
		$this->template_plain = 'emails/plain-points-expiry-reminder.php';
		parent::__construct();
	}
}
