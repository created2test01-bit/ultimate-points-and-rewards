<?php
/**
 * Base points email.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared WooCommerce email behavior.
 */
abstract class ASP_UPR_WC_Email_Points_Base extends WC_Email {
	/**
	 * Template args.
	 *
	 * @var array
	 */
	protected $template_args = array();

	/**
	 * Trigger email.
	 *
	 * @param int   $user_id User ID.
	 * @param array $args Template arguments.
	 * @return void
	 */
	public function trigger( $user_id, $args = array() ) {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! $this->is_enabled() ) {
			return;
		}

		$this->recipient     = $user->user_email;
		$this->template_args = wp_parse_args(
			$args,
			array(
				'points_balance'  => '',
				'points_expiring' => '',
				'expiry_date'     => '',
				'customer_name'   => $user->display_name,
				'shop_name'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'redeem_url'      => wc_get_account_endpoint_url( 'points' ),
			)
		);

		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}

	/**
	 * Get HTML content.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args, '', ASP_UPR_ABSPATH . 'templates/' );
	}

	/**
	 * Get plain content.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args, '', ASP_UPR_ABSPATH . 'templates/' );
	}
}
