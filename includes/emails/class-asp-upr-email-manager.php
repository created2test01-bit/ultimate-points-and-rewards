<?php
/**
 * Email registration.
 *
 * @package UltimatePointsRewards
 */


defined( 'ABSPATH' ) || exit;

/**
 * Registers WooCommerce email classes.
 */
class ASP_UPR_Email_Manager {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'woocommerce_email_classes', array( $this, 'email_classes' ) );
	}

	/**
	 * Add email classes.
	 *
	 * @param array $emails Emails.
	 * @return array
	 */
	public function email_classes( $emails ) {
		require_once ASP_UPR_ABSPATH . 'includes/emails/class-asp-upr-wc-email-points-base.php';
		require_once ASP_UPR_ABSPATH . 'includes/emails/class-asp-upr-wc-email-points-earned.php';
		require_once ASP_UPR_ABSPATH . 'includes/emails/class-asp-upr-wc-email-points-redeemed.php';
		require_once ASP_UPR_ABSPATH . 'includes/emails/class-asp-upr-wc-email-points-expiry-reminder.php';
		require_once ASP_UPR_ABSPATH . 'includes/emails/class-asp-upr-wc-email-points-expired.php';

		$emails['ASP_UPR_WC_Email_Points_Earned']          = new \ASP_UPR_WC_Email_Points_Earned();
		$emails['ASP_UPR_WC_Email_Points_Redeemed']        = new \ASP_UPR_WC_Email_Points_Redeemed();
		$emails['ASP_UPR_WC_Email_Points_Expiry_Reminder'] = new \ASP_UPR_WC_Email_Points_Expiry_Reminder();
		$emails['ASP_UPR_WC_Email_Points_Expired']         = new \ASP_UPR_WC_Email_Points_Expired();

		return $emails;
	}
}
