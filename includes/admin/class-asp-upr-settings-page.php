<?php


defined( 'ABSPATH' ) || exit;

class ASP_UPR_Settings_Page {
	public $id = 'asp_upr_reward_points';
	public $label;

	public function __construct() {
		$this->label = __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' );
	}

	public function hooks() {
		add_action( 'admin_init', array( $this, 'save' ) );
		add_action( 'admin_init', array( $this, 'maybe_handle_reward_points_log_action' ) );
		add_action( 'admin_post_asp_upr_reward_points_log_action', array( $this, 'handle_reward_points_log_action' ) );
		add_action( 'admin_post_asp_upr_save_earning_rule', array( $this, 'save_earning_rule' ) );
		add_action( 'admin_post_asp_upr_earning_rule_action', array( $this, 'handle_earning_rule_action' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function output() {
		if ( ! class_exists( 'WC_Admin_Settings' ) && defined( 'WC_ABSPATH' ) ) {
			require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		}

		$section          = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'settings';
		$settings_section = isset( $_GET['settings_section'] ) ? sanitize_key( wp_unslash( $_GET['settings_section'] ) ) : '';
		$sections         = $this->get_sections();
		?>
		<div class="wrap woocommerce">
			<h1><?php echo esc_html( $this->label ); ?></h1>
			<nav class="nav-tab-wrapper woo-nav-tab-wrapper">
				<?php foreach ( $sections as $section_id => $section_label ) : ?>
					<a class="nav-tab<?php echo esc_attr( $section === $section_id ? ' nav-tab-active' : '' ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=asp-upr-reward-points&section=' . rawurlencode( $section_id ) ) ); ?>"><?php echo esc_html( $section_label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php \WC_Admin_Settings::show_messages(); ?>
			<?php $this->render_log_notice(); ?>
			<?php $this->render_earning_rule_notice(); ?>
			<?php if ( $this->is_log_section( $section ) ) : ?>
				<?php $this->render_log_section( $section ); ?>
			<?php else : ?>
				<?php $this->render_settings_subsections( $settings_section ); ?>
				<?php if ( 'earning_rules' === $settings_section ) : ?>
					<?php $this->render_earning_rules_manager(); ?>
					<?php if ( ! $this->is_earning_rule_editor() ) : ?>
						<form method="post" id="mainform" action="<?php echo esc_url( admin_url( 'admin.php?page=asp-upr-reward-points&section=settings&settings_section=earning_rules' ) ); ?>">
							<?php wp_nonce_field( 'asp_upr_save_settings', 'asp_upr_settings_nonce' ); ?>
							<?php \WC_Admin_Settings::output_fields( $this->get_settings( $settings_section ) ); ?>
							<?php submit_button( __( 'Save changes', 'asp-upr-ultimate-points-and-rewards-program' ), 'primary', 'save' ); ?>
						</form>
					<?php endif; ?>
				<?php else : ?>
					<form method="post" id="mainform" action="<?php echo esc_url( admin_url( 'admin.php?page=asp-upr-reward-points&section=settings' . ( $settings_section ? '&settings_section=' . rawurlencode( $settings_section ) : '' ) ) ); ?>">
						<?php wp_nonce_field( 'asp_upr_save_settings', 'asp_upr_settings_nonce' ); ?>
						<?php \WC_Admin_Settings::output_fields( $this->get_settings( $settings_section ) ); ?>
						<?php submit_button( __( 'Save changes', 'asp-upr-ultimate-points-and-rewards-program' ), 'primary', 'save' ); ?>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	public function enqueue_admin_assets() {
		if ( empty( $_GET['page'] ) || 'asp-upr-reward-points' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 'selectWoo' );
		wp_enqueue_script( 'wc-enhanced-select' );
		if ( wp_style_is( 'select2', 'registered' ) ) {
			wp_enqueue_style( 'select2' );
		} elseif ( defined( 'WC_PLUGIN_FILE' ) ) {
			wp_enqueue_style( 'select2', plugins_url( 'assets/css/select2.css', WC_PLUGIN_FILE ), array(), WC_VERSION );
		}
		wp_add_inline_script( 'wc-enhanced-select', $this->get_admin_select_script() );
	}

	public function save() {
		if ( empty( $_GET['page'] ) || 'asp-upr-reward-points' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || empty( $_POST['save'] ) ) {
			return;
		}

		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'settings';
		if ( $this->is_log_section( $section ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) || empty( $_POST['asp_upr_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asp_upr_settings_nonce'] ) ), 'asp_upr_save_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to save these settings.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		if ( ! class_exists( 'WC_Admin_Settings' ) && defined( 'WC_ABSPATH' ) ) {
			require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		}

		$settings_section = isset( $_GET['settings_section'] ) ? sanitize_key( wp_unslash( $_GET['settings_section'] ) ) : '';
		\WC_Admin_Settings::save_fields( $this->get_settings( $settings_section ) );
		\WC_Admin_Settings::add_message( __( 'Your settings have been saved.', 'asp-upr-ultimate-points-and-rewards-program' ) );
	}

	public function get_sections() {
		return array(
			'reward_points_log' => __( 'Points Log', 'asp-upr-ultimate-points-and-rewards-program' ),
			'transaction_log'   => __( 'Transaction Log', 'asp-upr-ultimate-points-and-rewards-program' ),
			'settings'          => __( 'Settings', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	public function get_settings_sections() {
		return array(
			''              => __( 'General', 'asp-upr-ultimate-points-and-rewards-program' ),
			'earning_rules' => __( 'Earning Rules', 'asp-upr-ultimate-points-and-rewards-program' ),
			'redemption'    => __( 'Redemption', 'asp-upr-ultimate-points-and-rewards-program' ),
			'expiry'        => __( 'Expiry', 'asp-upr-ultimate-points-and-rewards-program' ),
			'emails'        => __( 'Emails', 'asp-upr-ultimate-points-and-rewards-program' ),
			'ranks'         => __( 'Ranks', 'asp-upr-ultimate-points-and-rewards-program' ),
			'reports'       => __( 'Reports', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	public function get_settings( $section = null ) {
		if ( 'earning_rules' === $section ) {
			$settings = $this->earning_settings();
		} elseif ( 'redemption' === $section ) {
			$settings = $this->redemption_settings();
		} elseif ( 'expiry' === $section ) {
			$settings = $this->expiry_settings();
		} elseif ( 'emails' === $section ) {
			$settings = $this->email_settings();
		} elseif ( 'ranks' === $section ) {
			$settings = $this->rank_settings();
		} elseif ( 'reports' === $section ) {
			$settings = $this->report_settings();
		} else {
			$settings = $this->general_settings();
		}

		return apply_filters( 'asp_upr_settings_' . ( $section ? $section : 'general' ), $settings );
	}

	private function general_settings() {
		return array(
			array( 'title' => __( 'Reward Points', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_general_title' ),
			array( 'title' => __( 'Enable points system', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_enabled', 'type' => 'checkbox', 'default' => 'yes' ),
			array( 'title' => __( 'Points label', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_points_label', 'type' => 'text', 'default' => __( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ) ),
			array( 'title' => __( 'Points to currency rate', 'asp-upr-ultimate-points-and-rewards-program' ), 'desc' => __( 'How many points equal one currency unit.', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_points_to_currency_rate', 'type' => 'number', 'default' => '100', 'custom_attributes' => array( 'min' => '0.0001', 'step' => '0.0001' ) ),
			array( 'title' => __( 'Currency to points earn rate', 'asp-upr-ultimate-points-and-rewards-program' ), 'desc' => __( 'How many base points are earned per currency unit before earning rules add bonuses.', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_currency_to_points_rate', 'type' => 'number', 'default' => '10', 'custom_attributes' => array( 'min' => '0', 'step' => '0.0001' ) ),
			array( 'title' => __( 'Award rounding mode', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_earn_rounding_mode', 'type' => 'select', 'default' => 'floor', 'options' => $this->rounding_options() ),
			array( 'title' => __( 'Redeem rounding mode', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_redeem_rounding_mode', 'type' => 'select', 'default' => 'floor', 'options' => $this->rounding_options() ),
			array( 'title' => __( 'Minimum order amount to earn', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_min_order_amount_to_earn', 'type' => 'number', 'default' => '0', 'custom_attributes' => array( 'min' => '0', 'step' => '0.01' ) ),
			array( 'title' => __( 'Guest checkout handling', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_guest_checkout_handling', 'type' => 'select', 'default' => 'disabled', 'options' => array( 'disabled' => __( 'Disable points for guests', 'asp-upr-ultimate-points-and-rewards-program' ), 'prompt' => __( 'Prompt guests to register', 'asp-upr-ultimate-points-and-rewards-program' ) ) ),
			array( 'title' => __( 'Remove all data on uninstall', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_remove_data_on_uninstall', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_general_title' ),
		);
	}

	private function earning_settings() {
		return array(
			array( 'title' => __( 'Purchase Earning Defaults', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_earning_title', 'desc' => __( 'Use the rule manager above for product, category, customer, role, payment, coupon, and amount-specific earning bonuses. These settings control the baseline earning behavior.', 'asp-upr-ultimate-points-and-rewards-program' ) ),
			array( 'title' => __( 'Calculate purchase points on', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_calculate_purchase_on', 'type' => 'select', 'default' => 'total', 'options' => array( 'total' => __( 'Order total after discounts', 'asp-upr-ultimate-points-and-rewards-program' ), 'subtotal' => __( 'Subtotal before discounts', 'asp-upr-ultimate-points-and-rewards-program' ) ) ),
			array( 'title' => __( 'Award on processing status', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_award_on_processing', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'title' => __( 'Signup reward enabled', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_signup_reward_enabled', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'title' => __( 'Signup reward points', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_signup_reward_points', 'type' => 'number', 'default' => '0' ),
			array( 'title' => __( 'Review reward enabled', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_review_reward_enabled', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'title' => __( 'Review reward points', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_review_reward_points', 'type' => 'number', 'default' => '0' ),
			array( 'title' => __( 'Referral signup enabled', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_referral_signup_enabled', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'title' => __( 'Referral signup points', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_referral_signup_points', 'type' => 'number', 'default' => '0' ),
			array( 'title' => __( 'Referral purchase on every order', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_referral_every_purchase_enabled', 'type' => 'checkbox', 'default' => 'no' ),
			array( 'title' => __( 'Referral cookie duration days', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_referral_cookie_days', 'type' => 'number', 'default' => '30' ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_earning_title' ),
		);
	}

	private function redemption_settings() {
		return array(
			array( 'title' => __( 'Redemption', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'redemption_title' ),
			array( 'title' => __( 'Minimum points redeemable', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_min_points_redeemable', 'type' => 'number', 'default' => '1' ),
			array( 'title' => __( 'Maximum order percent redeemable', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_max_redeem_percent', 'type' => 'number', 'default' => '50' ),
			array( 'title' => __( 'Maximum points redeemable per order', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_max_points_redeemable_order', 'type' => 'number', 'default' => '0' ),
			array( 'title' => __( 'Maximum points balance', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_max_points_balance', 'type' => 'number', 'default' => '0' ),
			array( 'type' => 'sectionend', 'id' => 'redemption_title' ),
		);
	}

	private function expiry_settings() {
		return array(
			array( 'title' => __( 'Expiry', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_expiry_title' ),
			array( 'title' => __( 'Points expire after days', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_points_expire_days', 'type' => 'number', 'default' => '365' ),
			array( 'title' => __( 'Reminder days before expiry', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_expiry_reminder_days', 'type' => 'text', 'default' => '30,15,7' ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_expiry_title' ),
		);
	}

	private function email_settings() {
		return array(
			array( 'title' => __( 'Emails', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_emails_title', 'desc' => __( 'Reward emails are managed from WooCommerce > Settings > Emails after the classes are registered.', 'asp-upr-ultimate-points-and-rewards-program' ) ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_emails_title' ),
		);
	}

	private function rank_settings() {
		return array(
			array( 'title' => __( 'Ranks', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_rank_title' ),
			array( 'title' => __( 'Rank qualification basis', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_rank_basis', 'type' => 'select', 'default' => 'points', 'options' => array( 'points' => __( 'Lifetime points earned', 'asp-upr-ultimate-points-and-rewards-program' ), 'spend' => __( 'Lifetime spend', 'asp-upr-ultimate-points-and-rewards-program' ) ) ),
			array( 'title' => __( 'Rank definitions JSON', 'asp-upr-ultimate-points-and-rewards-program' ), 'id' => 'asp_upr_rank_definitions', 'type' => 'textarea', 'default' => '' ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_rank_title' ),
		);
	}

	private function report_settings() {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=asp_upr_export_points_report' ), 'asp_upr_export_points_report' );
		return array(
			array( 'title' => __( 'Reports', 'asp-upr-ultimate-points-and-rewards-program' ), 'type' => 'title', 'id' => 'asp_upr_reports_title', 'desc' => sprintf( '<a class="button" href="%s">%s</a>', esc_url( $url ), esc_html__( 'Export points CSV', 'asp-upr-ultimate-points-and-rewards-program' ) ) ),
			array( 'type' => 'sectionend', 'id' => 'asp_upr_reports_title' ),
		);
	}

	private function rounding_options() {
		return array(
			'ceil'  => __( 'Round up', 'asp-upr-ultimate-points-and-rewards-program' ),
			'floor' => __( 'Round down', 'asp-upr-ultimate-points-and-rewards-program' ),
			'round' => __( 'Round to nearest', 'asp-upr-ultimate-points-and-rewards-program' ),
			'none'  => __( 'No rounding', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	private function render_earning_rules_manager() {
		if ( $this->is_earning_rule_editor() ) {
			$this->render_earning_rule_form( $this->get_editing_earning_rule() );
			$this->render_earning_rules_inline_assets();
			return;
		}

		$rules = $this->get_earning_rules();
		?>
		<div class="asp-upr-rules-manager">
			<div class="asp-upr-rules-header">
				<h2><?php esc_html_e( 'Earning Rule Manager', 'asp-upr-ultimate-points-and-rewards-program' ); ?></h2>
				<a class="button page-title-action" href="<?php echo esc_url( $this->earning_rule_editor_url() ); ?>"><?php esc_html_e( 'Add rule', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a>
			</div>
			<?php $this->render_earning_rules_table( $rules ); ?>
		</div>
		<?php $this->render_earning_rules_inline_assets(); ?>
		<?php
	}

	private function render_earning_rules_table( $rules ) {
		?>
		<table class="widefat striped asp-upr-rules-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Rule', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Type', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Criteria', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Dates', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Priority', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
					<th><?php esc_html_e( 'Status', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rules ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No earning rules created yet.', 'asp-upr-ultimate-points-and-rewards-program' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rules as $rule ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $rule['name'] ); ?></strong>
								<div class="row-actions">
									<span class="edit"><a href="<?php echo esc_url( $this->earning_rule_editor_url( absint( $rule['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a> | </span>
									<span class="duplicate"><a href="<?php echo esc_url( $this->earning_rule_action_url( $rule['id'], 'duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a> | </span>
									<span class="toggle"><a href="<?php echo esc_url( $this->earning_rule_action_url( $rule['id'], $rule['is_active'] ? 'deactivate' : 'activate' ) ); ?>"><?php echo esc_html( $rule['is_active'] ? __( 'Deactivate', 'asp-upr-ultimate-points-and-rewards-program' ) : __( 'Activate', 'asp-upr-ultimate-points-and-rewards-program' ) ); ?></a> | </span>
									<span class="trash"><a class="submitdelete" href="<?php echo esc_url( $this->earning_rule_action_url( $rule['id'], 'delete' ) ); ?>"><?php esc_html_e( 'Delete', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a></span>
								</div>
							</td>
							<td><?php echo esc_html( $this->rule_type_label( $rule['rule_type'] ) ); ?></td>
							<td><?php echo esc_html( $this->format_rule_points( $rule ) ); ?></td>
							<td><?php echo esc_html( $this->summarize_rule_conditions( $rule['conditions'] ) ); ?></td>
							<td><?php echo esc_html( $this->format_rule_dates( $rule ) ); ?></td>
							<td><?php echo esc_html( $rule['priority'] ); ?></td>
							<td><mark class="order-status status-<?php echo esc_attr( $rule['is_active'] ? 'active' : 'inactive' ); ?>"><span><?php echo esc_html( $rule['is_active'] ? __( 'Active', 'asp-upr-ultimate-points-and-rewards-program' ) : __( 'Inactive', 'asp-upr-ultimate-points-and-rewards-program' ) ); ?></span></mark></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	private function render_earning_rule_form( $rule ) {
		$conditions = $this->normalize_rule_conditions( isset( $rule['conditions'] ) ? $rule['conditions'] : '' );
		$rule_id    = isset( $rule['id'] ) ? absint( $rule['id'] ) : 0;
		$rule_type  = isset( $rule['rule_type'] ) ? $rule['rule_type'] : '';
		?>
		<div class="asp-upr-rule-editor">
			<div class="asp-upr-rules-header">
				<h2><?php echo esc_html( $rule_id ? __( 'Edit Earning Rule', 'asp-upr-ultimate-points-and-rewards-program' ) : __( 'Add Earning Rule', 'asp-upr-ultimate-points-and-rewards-program' ) ); ?></h2>
				<a class="button" href="<?php echo esc_url( $this->earning_rules_list_url() ); ?>"><?php esc_html_e( 'Back to earning rules', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a>
			</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="asp-upr-rule-form" id="asp-upr-earning-rule-form">
			<input type="hidden" name="action" value="asp_upr_save_earning_rule" />
			<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule_id ); ?>" />
			<?php wp_nonce_field( 'asp_upr_save_earning_rule', 'asp_upr_earning_rule_nonce' ); ?>
			<div id="asp_upr_earning_rule_data" class="postbox">
				<div class="asp-upr-rule-data-heading">
					<h2 class="hndle"><span><?php esc_html_e( 'Rule data', 'asp-upr-ultimate-points-and-rewards-program' ); ?></span></h2>
					<div class="asp-upr-rule-event-selector">
						<?php $this->render_select( 'rule_type', $this->rule_type_options(), $rule_type, 'asp-upr-rule-type' ); ?>
					</div>
				</div>
				<div class="inside">
					<div class="panel-wrap asp-upr-rule-data-panel-wrap">
						<ul class="asp_upr_rule_data_tabs wc-tabs">
							<li class="general_options active"><a href="#asp_upr_general_rule_data"><?php esc_html_e( 'General', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a></li>
							<li class="criteria_options"><a href="#asp_upr_criteria_rule_data"><?php esc_html_e( 'Criteria', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a></li>
						</ul>
				<div id="asp_upr_general_rule_data" class="panel woocommerce_options_panel">
					<table class="form-table" role="presentation">
						<tr><th scope="row"><?php esc_html_e( 'Rule status', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th><td><label class="asp-upr-toggle"><input type="checkbox" name="is_active" value="1" <?php checked( ! isset( $rule['is_active'] ) || (int) $rule['is_active'], true ); ?> /><span class="asp-upr-toggle-slider"></span><span class="asp-upr-toggle-text" data-on="<?php esc_attr_e( 'On', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" data-off="<?php esc_attr_e( 'Off', 'asp-upr-ultimate-points-and-rewards-program' ); ?>"></span></label></td></tr>
						<tr><th scope="row"><label for="asp-upr-rule-name"><?php esc_html_e( 'Rule name', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="text" class="regular-text" id="asp-upr-rule-name" name="name" value="<?php echo esc_attr( isset( $rule['name'] ) ? $rule['name'] : '' ); ?>" required /></td></tr>
						<tr><th scope="row"><label for="asp-upr-points-type"><?php esc_html_e( 'Points adjustment', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'points_type', $this->points_type_options(), isset( $rule['points_type'] ) ? $rule['points_type'] : 'fixed', 'asp-upr-points-type' ); ?></td></tr>
						<tr><th scope="row"><label for="asp-upr-points-value"><?php esc_html_e( 'Points value', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="number" id="asp-upr-points-value" name="points_value" value="<?php echo esc_attr( isset( $rule['points_value'] ) ? $rule['points_value'] : '0' ); ?>" step="0.0001" /></td></tr>
						<tr><th scope="row"><label for="asp-upr-priority"><?php esc_html_e( 'Priority', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="number" id="asp-upr-priority" name="priority" value="<?php echo esc_attr( isset( $rule['priority'] ) ? $rule['priority'] : '10' ); ?>" step="1" /></td></tr>
						<tr><th scope="row"><label for="asp-upr-start-date"><?php esc_html_e( 'Start date', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="datetime-local" id="asp-upr-start-date" name="start_date" value="<?php echo esc_attr( $this->datetime_for_input( isset( $rule['start_date'] ) ? $rule['start_date'] : '' ) ); ?>" /></td></tr>
						<tr><th scope="row"><label for="asp-upr-end-date"><?php esc_html_e( 'End date', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="datetime-local" id="asp-upr-end-date" name="end_date" value="<?php echo esc_attr( $this->datetime_for_input( isset( $rule['end_date'] ) ? $rule['end_date'] : '' ) ); ?>" /></td></tr>
					</table>
				</div>
				<div id="asp_upr_criteria_rule_data" class="panel woocommerce_options_panel">
					<table class="form-table" role="presentation">
						<tr class="asp-upr-event-field" data-rule-types="purchase"><th scope="row"><label for="asp-upr-product-filter"><?php esc_html_e( 'Products', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'product_filter', $this->filter_options(), $conditions['product_filter'], 'asp-upr-product-filter' ); ?><?php $this->render_product_search( 'products', $conditions['products'], __( 'Search products...', 'asp-upr-ultimate-points-and-rewards-program' ) ); ?></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase"><th scope="row"><label for="asp-upr-cat-filter"><?php esc_html_e( 'Product categories', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'product_cat_filter', $this->filter_options(), $conditions['product_cat_filter'], 'asp-upr-cat-filter' ); ?><?php $this->render_term_multiselect( 'product_categories', $conditions['product_categories'] ); ?></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase referral_purchase"><th scope="row"><label for="asp-upr-user-filter-rule"><?php esc_html_e( 'Customers', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'user_filter', $this->filter_options(), $conditions['user_filter'], 'asp-upr-user-filter-rule' ); ?><?php $this->render_customer_search( 'users', $conditions['users'] ); ?></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase referral_purchase"><th scope="row"><label for="asp-upr-role-filter"><?php esc_html_e( 'User roles', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'user_role_filter', $this->filter_options(), $conditions['user_role_filter'], 'asp-upr-role-filter' ); ?><?php $this->render_role_multiselect( 'user_roles', $conditions['user_roles'] ); ?></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase referral_purchase"><th scope="row"><label for="asp-upr-min-amount"><?php esc_html_e( 'Order amount range', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="number" id="asp-upr-min-amount" name="min_amount" value="<?php echo esc_attr( $conditions['min_amount'] ); ?>" min="0" step="0.01" placeholder="<?php esc_attr_e( 'Min', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" /> <input type="number" name="max_amount" value="<?php echo esc_attr( $conditions['max_amount'] ); ?>" min="0" step="0.01" placeholder="<?php esc_attr_e( 'Max', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" /></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase referral_purchase"><th scope="row"><label for="asp-upr-payment-filter"><?php esc_html_e( 'Payment methods', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'payment_method_filter', $this->filter_options(), $conditions['payment_method_filter'], 'asp-upr-payment-filter' ); ?><?php $this->render_payment_method_multiselect( 'payment_methods', $conditions['payment_methods'] ); ?></td></tr>
						<tr class="asp-upr-event-field" data-rule-types="purchase referral_purchase"><th scope="row"><label for="asp-upr-coupon-filter"><?php esc_html_e( 'Coupons', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><?php $this->render_select( 'coupon_filter', $this->filter_options(), $conditions['coupon_filter'], 'asp-upr-coupon-filter' ); ?><input type="text" class="regular-text" name="coupons" value="<?php echo esc_attr( implode( ',', $conditions['coupons'] ) ); ?>" placeholder="<?php esc_attr_e( 'summer10,vip', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" /></td></tr>
					</table>
				</div>
					</div>
				</div>
			</div>
			<p class="submit">
				<button type="submit" class="button button-primary"><?php echo esc_html( $rule_id ? __( 'Update rule', 'asp-upr-ultimate-points-and-rewards-program' ) : __( 'Create rule', 'asp-upr-ultimate-points-and-rewards-program' ) ); ?></button>
				<a class="button" href="<?php echo esc_url( $this->earning_rules_list_url() ); ?>"><?php esc_html_e( 'Cancel', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a>
			</p>
		</form>
		</div>
		<?php
	}

	public function save_earning_rule() {
		if ( ! current_user_can( 'manage_woocommerce' ) || empty( $_POST['asp_upr_earning_rule_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asp_upr_earning_rule_nonce'] ) ), 'asp_upr_save_earning_rule' ) ) {
			wp_die( esc_html__( 'You do not have permission to save earning rules.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		global $wpdb;

		$rule_id = isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0;
		$data    = array(
			'rule_type'    => $this->sanitize_choice( isset( $_POST['rule_type'] ) ? wp_unslash( $_POST['rule_type'] ) : 'purchase', array_keys( $this->rule_type_options() ), 'purchase' ),
			'name'         => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'conditions'   => wp_json_encode( $this->posted_rule_conditions() ),
			'points_value' => isset( $_POST['points_value'] ) ? wc_format_decimal( wp_unslash( $_POST['points_value'] ), 4 ) : 0,
			'points_type'  => $this->sanitize_choice( isset( $_POST['points_type'] ) ? wp_unslash( $_POST['points_type'] ) : 'fixed', array_keys( $this->points_type_options() ), 'fixed' ),
			'priority'     => isset( $_POST['priority'] ) ? intval( wp_unslash( $_POST['priority'] ) ) : 10,
			'is_active'    => isset( $_POST['is_active'] ) ? 1 : 0,
			'start_date'   => $this->sanitize_datetime( isset( $_POST['start_date'] ) ? wp_unslash( $_POST['start_date'] ) : '' ),
			'end_date'     => $this->sanitize_datetime( isset( $_POST['end_date'] ) ? wp_unslash( $_POST['end_date'] ) : '' ),
			'updated_at'   => current_time( 'mysql', true ),
		);

		if ( '' === $data['name'] ) {
			$data['name'] = __( 'Earning Rule', 'asp-upr-ultimate-points-and-rewards-program' );
		}

		$table = ASP_UPR_Schema::rules_table();
		if ( $rule_id ) {
			$wpdb->update( $table, $data, array( 'id' => $rule_id ) );
			$notice = 'updated';
		} else {
			$data['created_at'] = current_time( 'mysql', true );
			$wpdb->insert( $table, $data );
			$notice = 'created';
		}

		wp_safe_redirect( add_query_arg( 'asp_upr_rule_notice', $notice, admin_url( 'admin.php?page=asp-upr-reward-points&section=settings&settings_section=earning_rules' ) ) );
		exit;
	}

	public function handle_earning_rule_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) || empty( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'asp_upr_earning_rule_action' ) ) {
			wp_die( esc_html__( 'You do not have permission to update earning rules.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}

		global $wpdb;

		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
		$do      = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$table   = ASP_UPR_Schema::rules_table();
		$notice  = 'updated';

		if ( $rule_id && 'delete' === $do ) {
			$wpdb->delete( $table, array( 'id' => $rule_id ) );
			$notice = 'deleted';
		} elseif ( $rule_id && in_array( $do, array( 'activate', 'deactivate' ), true ) ) {
			$wpdb->update( $table, array( 'is_active' => 'activate' === $do ? 1 : 0, 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $rule_id ) );
		} elseif ( $rule_id && 'duplicate' === $do ) {
			$rule = $this->get_earning_rule( $rule_id );
			if ( $rule ) {
				unset( $rule['id'] );
				$rule['name']       = sprintf( /* translators: %s rule name. */ __( '%s copy', 'asp-upr-ultimate-points-and-rewards-program' ), $rule['name'] );
				$rule['created_at'] = current_time( 'mysql', true );
				$rule['updated_at'] = current_time( 'mysql', true );
				$wpdb->insert( $table, $rule );
				$notice = 'duplicated';
			}
		}

		wp_safe_redirect( add_query_arg( 'asp_upr_rule_notice', $notice, admin_url( 'admin.php?page=asp-upr-reward-points&section=settings&settings_section=earning_rules' ) ) );
		exit;
	}

	private function posted_rule_conditions() {
		return array(
			'product_filter'        => $this->sanitize_choice( isset( $_POST['product_filter'] ) ? wp_unslash( $_POST['product_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'products'              => $this->sanitize_absint_array( isset( $_POST['products'] ) ? wp_unslash( $_POST['products'] ) : array() ),
			'product_cat_filter'    => $this->sanitize_choice( isset( $_POST['product_cat_filter'] ) ? wp_unslash( $_POST['product_cat_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'product_categories'    => $this->sanitize_absint_array( isset( $_POST['product_categories'] ) ? wp_unslash( $_POST['product_categories'] ) : array() ),
			'user_filter'           => $this->sanitize_choice( isset( $_POST['user_filter'] ) ? wp_unslash( $_POST['user_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'users'                 => $this->sanitize_absint_array( isset( $_POST['users'] ) ? wp_unslash( $_POST['users'] ) : array() ),
			'user_role_filter'      => $this->sanitize_choice( isset( $_POST['user_role_filter'] ) ? wp_unslash( $_POST['user_role_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'user_roles'            => $this->sanitize_key_array( isset( $_POST['user_roles'] ) ? wp_unslash( $_POST['user_roles'] ) : array() ),
			'min_amount'            => isset( $_POST['min_amount'] ) && '' !== $_POST['min_amount'] ? wc_format_decimal( wp_unslash( $_POST['min_amount'] ), 2 ) : '',
			'max_amount'            => isset( $_POST['max_amount'] ) && '' !== $_POST['max_amount'] ? wc_format_decimal( wp_unslash( $_POST['max_amount'] ), 2 ) : '',
			'payment_method_filter' => $this->sanitize_choice( isset( $_POST['payment_method_filter'] ) ? wp_unslash( $_POST['payment_method_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'payment_methods'       => $this->sanitize_key_array( isset( $_POST['payment_methods'] ) ? wp_unslash( $_POST['payment_methods'] ) : array() ),
			'coupon_filter'         => $this->sanitize_choice( isset( $_POST['coupon_filter'] ) ? wp_unslash( $_POST['coupon_filter'] ) : 'all', array_keys( $this->filter_options() ), 'all' ),
			'coupons'               => $this->sanitize_csv_array( isset( $_POST['coupons'] ) ? wp_unslash( $_POST['coupons'] ) : '' ),
		);
	}

	private function get_earning_rules() {
		global $wpdb;
		$table = ASP_UPR_Schema::rules_table();
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY priority ASC, id DESC", ARRAY_A );
	}

	private function get_earning_rule( $rule_id ) {
		global $wpdb;
		$table = ASP_UPR_Schema::rules_table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $rule_id ), ARRAY_A );
	}

	private function is_earning_rule_editor() {
		$action = isset( $_GET['rule_action'] ) ? sanitize_key( wp_unslash( $_GET['rule_action'] ) ) : '';
		return in_array( $action, array( 'add', 'edit' ), true );
	}

	private function get_editing_earning_rule() {
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
		return $rule_id ? $this->get_earning_rule( $rule_id ) : array();
	}

	private function earning_rules_list_url() {
		return admin_url( 'admin.php?page=asp-upr-reward-points&section=settings&settings_section=earning_rules' );
	}

	private function earning_rule_editor_url( $rule_id = 0 ) {
		$args = array(
			'page'             => 'asp-upr-reward-points',
			'section'          => 'settings',
			'settings_section' => 'earning_rules',
			'rule_action'      => $rule_id ? 'edit' : 'add',
		);

		if ( $rule_id ) {
			$args['rule_id'] = absint( $rule_id );
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	private function earning_rule_action_url( $rule_id, $do ) {
		return wp_nonce_url( add_query_arg( array( 'action' => 'asp_upr_earning_rule_action', 'rule_id' => absint( $rule_id ), 'do' => sanitize_key( $do ) ), admin_url( 'admin-post.php' ) ), 'asp_upr_earning_rule_action' );
	}

	private function normalize_rule_conditions( $conditions ) {
		$defaults = array(
			'product_filter'        => 'all',
			'products'              => array(),
			'product_cat_filter'    => 'all',
			'product_categories'    => array(),
			'user_filter'           => 'all',
			'users'                 => array(),
			'user_role_filter'      => 'all',
			'user_roles'            => array(),
			'min_amount'            => '',
			'max_amount'            => '',
			'payment_method_filter' => 'all',
			'payment_methods'       => array(),
			'coupon_filter'         => 'all',
			'coupons'               => array(),
		);
		$decoded = is_array( $conditions ) ? $conditions : json_decode( (string) $conditions, true );
		return wp_parse_args( is_array( $decoded ) ? $decoded : array(), $defaults );
	}

	private function rule_type_options() {
		return array(
			''                  => __( 'Choose Earning Type', 'asp-upr-ultimate-points-and-rewards-program' ),
			'purchase'          => __( 'Product purchase', 'asp-upr-ultimate-points-and-rewards-program' ),
			'referral_purchase' => __( 'Referral purchase reward', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	private function points_type_options() {
		return array(
			'fixed'      => __( 'Add fixed points', 'asp-upr-ultimate-points-and-rewards-program' ),
			'percentage' => __( 'Add percentage of base points', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	private function filter_options() {
		return array(
			'all'     => __( 'All', 'asp-upr-ultimate-points-and-rewards-program' ),
			'include' => __( 'Include selected', 'asp-upr-ultimate-points-and-rewards-program' ),
			'exclude' => __( 'Exclude selected', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	private function rule_type_label( $type ) {
		$options = $this->rule_type_options();
		return isset( $options[ $type ] ) ? $options[ $type ] : $type;
	}

	private function format_rule_points( $rule ) {
		if ( 'percentage' === $rule['points_type'] ) {
			return sprintf( '+%s%%', wc_format_decimal( $rule['points_value'] ) );
		}
		return sprintf( '+%s', wc_format_decimal( $rule['points_value'] ) );
	}

	private function format_rule_dates( $rule ) {
		$start = ! empty( $rule['start_date'] ) ? $rule['start_date'] : __( 'Any time', 'asp-upr-ultimate-points-and-rewards-program' );
		$end   = ! empty( $rule['end_date'] ) ? $rule['end_date'] : __( 'No end', 'asp-upr-ultimate-points-and-rewards-program' );
		return $start . ' - ' . $end;
	}

	private function summarize_rule_conditions( $raw_conditions ) {
		$conditions = $this->normalize_rule_conditions( $raw_conditions );
		$parts      = array();
		if ( 'all' !== $conditions['product_filter'] ) { $parts[] = __( 'Products', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( 'all' !== $conditions['product_cat_filter'] ) { $parts[] = __( 'Categories', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( 'all' !== $conditions['user_filter'] ) { $parts[] = __( 'Customers', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( 'all' !== $conditions['user_role_filter'] ) { $parts[] = __( 'Roles', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( '' !== $conditions['min_amount'] || '' !== $conditions['max_amount'] ) { $parts[] = __( 'Amount range', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( 'all' !== $conditions['payment_method_filter'] ) { $parts[] = __( 'Payment methods', 'asp-upr-ultimate-points-and-rewards-program' ); }
		if ( 'all' !== $conditions['coupon_filter'] ) { $parts[] = __( 'Coupons', 'asp-upr-ultimate-points-and-rewards-program' ); }
		return empty( $parts ) ? __( 'Storewide', 'asp-upr-ultimate-points-and-rewards-program' ) : implode( ', ', $parts );
	}

	private function render_select( $name, $options, $selected, $id = '' ) {
		printf( '<select name="%1$s"%2$s>', esc_attr( $name ), $id ? ' id="' . esc_attr( $id ) . '"' : '' );
		foreach ( $options as $key => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $selected, $key, false ), esc_html( $label ) );
		}
		echo '</select> ';
	}

	private function render_product_search( $name, $selected, $placeholder ) {
		echo '<select class="wc-product-search" multiple="multiple" style="width:100%;max-width:520px;" name="' . esc_attr( $name ) . '[]" data-placeholder="' . esc_attr( $placeholder ) . '" data-action="woocommerce_json_search_products_and_variations">';
		foreach ( $this->sanitize_absint_array( $selected ) as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				echo '<option value="' . esc_attr( $product_id ) . '" selected="selected">' . esc_html( $product->get_formatted_name() ) . '</option>';
			}
		}
		echo '</select>';
	}

	private function render_customer_search( $name, $selected ) {
		echo '<select class="wc-customer-search" multiple="multiple" style="width:100%;max-width:520px;" name="' . esc_attr( $name ) . '[]" data-placeholder="' . esc_attr__( 'Search customers...', 'asp-upr-ultimate-points-and-rewards-program' ) . '">';
		foreach ( $this->sanitize_absint_array( $selected ) as $user_id ) {
			$user = get_userdata( $user_id );
			if ( $user ) {
				echo '<option value="' . esc_attr( $user_id ) . '" selected="selected">' . esc_html( $user->display_name . ' (#' . $user_id . ' - ' . $user->user_email . ')' ) . '</option>';
			}
		}
		echo '</select>';
	}

	private function render_term_multiselect( $name, $selected ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		echo '<select class="wc-enhanced-select" multiple="multiple" style="width:100%;max-width:520px;" name="' . esc_attr( $name ) . '[]">';
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				printf( '<option value="%1$d"%2$s>%3$s</option>', absint( $term->term_id ), selected( in_array( (string) $term->term_id, array_map( 'strval', (array) $selected ), true ), true, false ), esc_html( $term->name ) );
			}
		}
		echo '</select>';
	}

	private function render_role_multiselect( $name, $selected ) {
		global $wp_roles;
		$roles = is_object( $wp_roles ) ? $wp_roles->roles : array();
		echo '<select class="wc-enhanced-select" multiple="multiple" style="width:100%;max-width:520px;" name="' . esc_attr( $name ) . '[]">';
		foreach ( $roles as $role_key => $role ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $role_key ), selected( in_array( $role_key, (array) $selected, true ), true, false ), esc_html( translate_user_role( $role['name'] ) ) );
		}
		echo '</select>';
	}

	private function render_payment_method_multiselect( $name, $selected ) {
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		echo '<select class="wc-enhanced-select" multiple="multiple" style="width:100%;max-width:520px;" name="' . esc_attr( $name ) . '[]">';
		foreach ( $gateways as $gateway_id => $gateway ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $gateway_id ), selected( in_array( $gateway_id, (array) $selected, true ), true, false ), esc_html( $gateway->get_title() ) );
		}
		echo '</select>';
	}

	private function render_earning_rules_inline_assets() {
		?>
		<style>.asp-upr-rules-manager,.asp-upr-rule-editor{margin:18px 0 28px}.asp-upr-rules-header{align-items:center;display:flex;gap:10px;margin-bottom:12px}.asp-upr-rules-header h2{margin:0 4px 0 0}.asp-upr-rules-table td{vertical-align:top}#asp_upr_earning_rule_data .inside{margin:0;padding:0}#asp_upr_earning_rule_data .asp-upr-rule-data-heading{align-items:center;border-bottom:1px solid #ccd0d4;display:flex;gap:12px;padding:0 12px}#asp_upr_earning_rule_data .asp-upr-rule-data-heading .hndle{border-bottom:0;margin:0;padding:12px 0}.asp-upr-rule-event-selector{align-items:center;display:flex}.asp-upr-rule-event-selector select{min-width:230px}#asp_upr_earning_rule_data .panel-wrap{background:#fff;display:flex;width:100%}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs{background:#fafafa;box-sizing:border-box;line-height:1em;margin:0;padding:0 0 10px;width:20%}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs li{list-style:none;margin:0}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs li.active{border-right:1px solid #fff;position:relative;z-index:2}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs li a{border-bottom:1px solid #eee;border-right:1px solid #eee;box-shadow:none;display:block;line-height:20px!important;outline:none;padding:10px;text-decoration:none}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs li.active a{background:#eee}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs li a:before{font-family:dashicons;font-size:14px;line-height:1;margin-right:5px}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs .general_options a:before{content:"\f513"}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs .criteria_options a:before{content:"\f111"}#asp_upr_earning_rule_data .woocommerce_options_panel{background:#fff;box-sizing:border-box;display:none;padding:12px 16px;width:80%}#asp_upr_earning_rule_data .woocommerce_options_panel.active{display:block}.asp-upr-rule-form .form-table th{width:210px}.asp-upr-rule-form select{max-width:260px}.asp-upr-rule-form .select2-container{margin-top:6px}.asp-upr-rule-form .select2-hidden-accessible,.asp-upr-manual-points-dialog .select2-hidden-accessible{border:0!important;clip:rect(0 0 0 0)!important;-webkit-clip-path:inset(50%)!important;clip-path:inset(50%)!important;height:1px!important;overflow:hidden!important;padding:0!important;position:absolute!important;width:1px!important;white-space:nowrap!important}.asp-upr-rule-form select.enhanced+.select2-container,.asp-upr-manual-points-dialog select.enhanced+.select2-container{max-width:520px;width:100%!important}.asp-upr-toggle{align-items:center;display:inline-flex;gap:10px;min-height:28px}.asp-upr-toggle input{height:1px!important;opacity:0;position:absolute;width:1px!important}.asp-upr-toggle-slider{background:#b4b9be;border-radius:999px;box-shadow:inset 0 0 0 1px rgba(0,0,0,.08);display:inline-block;height:24px;position:relative;transition:background .15s ease;width:46px}.asp-upr-toggle-slider:before{background:#fff;border-radius:50%;box-shadow:0 1px 2px rgba(0,0,0,.25);content:"";height:20px;left:2px;position:absolute;top:2px;transition:transform .15s ease;width:20px}.asp-upr-toggle input:checked+.asp-upr-toggle-slider{background:#2271b1}.asp-upr-toggle input:checked+.asp-upr-toggle-slider:before{transform:translateX(22px)}.asp-upr-toggle-text:after{content:attr(data-off);font-weight:600}.asp-upr-toggle input:checked~.asp-upr-toggle-text:after{content:attr(data-on);color:#2271b1}@media(max-width:782px){#asp_upr_earning_rule_data .panel-wrap,#asp_upr_earning_rule_data .asp-upr-rule-data-heading{display:block}#asp_upr_earning_rule_data .asp_upr_rule_data_tabs,#asp_upr_earning_rule_data .woocommerce_options_panel{width:100%}.asp-upr-rules-header{align-items:flex-start;flex-direction:column}.asp-upr-rule-event-selector{padding-bottom:12px}}</style>
		<?php
	}

	private function get_admin_select_script() {
		$delete_rule   = wp_json_encode( __( 'Delete this earning rule?', 'asp-upr-ultimate-points-and-rewards-program' ) );
		$delete_points = wp_json_encode( __( 'Are you sure you want to delete all point records for the selected user(s)?', 'asp-upr-ultimate-points-and-rewards-program' ) );

		return "jQuery(function($){
			function initEnhancedSelects(scope){
				var root=scope ? $(scope) : $(document.body);
				root.find('select.wc-enhanced-select,select.wc-product-search,select.wc-customer-search').each(function(){
					var select=$(this);
					if(!select.is(':visible')||select.hasClass('enhanced')){
						return;
					}
					select.nextAll('.select2-container').slice(1).remove();
				});
				$(document.body).trigger('wc-enhanced-select-init');
				root.find('select.enhanced').each(function(){
					$(this).nextAll('.select2-container').slice(1).remove();
				});
			}
			function refreshRuleEventFields(){
				var ruleType=$('#asp-upr-rule-type').val()||'purchase';
				$('.asp-upr-event-field').each(function(){
					var row=$(this),types=(row.data('rule-types')||'').toString().split(/\\s+/);
					row.toggle($.inArray(ruleType,types)!==-1);
				});
				initEnhancedSelects('#asp_upr_criteria_rule_data');
			}
			initEnhancedSelects(document.body);
			$('#asp-upr-rule-type').on('change',refreshRuleEventFields);
			$('.asp-upr-rules-table .submitdelete').on('click',function(){return window.confirm({$delete_rule});});
			var box=$('#asp_upr_earning_rule_data');
			box.on('click','.asp_upr_rule_data_tabs a',function(e){
				e.preventDefault();
				var link=$(this),target=$(link.attr('href'));
				link.closest('li').addClass('active').siblings().removeClass('active');
				target.addClass('active').show().siblings('.woocommerce_options_panel').removeClass('active').hide();
				window.setTimeout(function(){ initEnhancedSelects(target); },0);
			});
			box.find('.asp_upr_rule_data_tabs li.active a').trigger('click');
			refreshRuleEventFields();
			var modal=$('#asp-upr-manual-points-modal');
			function toggleUserSearch(){
				var filter=$('#asp-upr-user-filter').val();
				$('.asp-upr-manual-include-row').toggle('include'===filter);
				$('.asp-upr-manual-exclude-row').toggle('exclude'===filter);
			}
			function initCustomerSearch(){
				modal.find('.asp-upr-manual-user-search:visible').each(function(){
					var select=$(this);
					if(select.hasClass('enhanced')&&$.fn.selectWoo){
						try{select.selectWoo('destroy');}catch(e){}
						select.removeClass('enhanced');
						select.next('.select2-container').remove();
					}
				});
				initEnhancedSelects(modal);
			}
			$('#asp-upr-manual-points-open').on('click',function(e){e.preventDefault();modal.show();toggleUserSearch();window.setTimeout(initCustomerSearch,0);});
			$('#asp-upr-user-filter').on('change',function(){toggleUserSearch();window.setTimeout(initCustomerSearch,0);});
			$('#asp-upr-manual-points-close,#asp-upr-manual-points-x,.asp-upr-manual-points-backdrop').on('click',function(e){e.preventDefault();modal.hide();});
			$('#asp-upr-reward-points-log-form').on('submit',function(){
				var a=$('select[name=\"action\"]',this).val()!=='-1' ? $('select[name=\"action\"]',this).val() : $('select[name=\"action2\"]',this).val();
				if('delete_points'===a){return window.confirm({$delete_points});}
			});
		});";
	}

	private function sanitize_choice( $value, $allowed, $default ) {
		$value = sanitize_key( $value );
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	private function sanitize_absint_array( $values ) {
		return array_values( array_filter( array_unique( array_map( 'absint', (array) $values ) ) ) );
	}

	private function sanitize_key_array( $values ) {
		return array_values( array_filter( array_unique( array_map( 'sanitize_key', (array) $values ) ) ) );
	}

	private function sanitize_csv_array( $value ) {
		$values = is_array( $value ) ? $value : explode( ',', (string) $value );
		return array_values( array_filter( array_unique( array_map( 'sanitize_text_field', array_map( 'trim', $values ) ) ), 'strlen' ) );
	}

	private function sanitize_datetime( $value ) {
		$value = sanitize_text_field( $value );
		if ( '' === $value ) {
			return null;
		}
		$timestamp = strtotime( $value );
		return $timestamp ? gmdate( 'Y-m-d H:i:s', $timestamp ) : null;
	}

	private function datetime_for_input( $value ) {
		if ( empty( $value ) || '0000-00-00 00:00:00' === $value ) {
			return '';
		}
		$timestamp = strtotime( $value );
		return $timestamp ? gmdate( 'Y-m-d\TH:i', $timestamp ) : '';
	}

	private function render_earning_rule_notice() {
		if ( empty( $_GET['asp_upr_rule_notice'] ) ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['asp_upr_rule_notice'] ) );
		$labels = array(
			'created'    => __( 'Earning rule created.', 'asp-upr-ultimate-points-and-rewards-program' ),
			'updated'    => __( 'Earning rule updated.', 'asp-upr-ultimate-points-and-rewards-program' ),
			'deleted'    => __( 'Earning rule deleted.', 'asp-upr-ultimate-points-and-rewards-program' ),
			'duplicated' => __( 'Earning rule duplicated.', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
		if ( isset( $labels[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $labels[ $notice ] ) . '</p></div>';
		}
	}

	private function is_log_section( $section ) {
		return in_array( $section, array( 'reward_points_log', 'transaction_log' ), true );
	}

	private function render_log_section( $section ) {
		if ( ! class_exists( '\WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}
		$table = 'transaction_log' === $section ? new ASP_UPR_Transaction_Log_List_Table() : new ASP_UPR_User_Points_List_Table();
		$table->prepare_items();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=asp-upr-reward-points&section=reward_points_log' ) ); ?>" id="asp-upr-reward-points-log-form">
			<input type="hidden" name="page" value="asp-upr-reward-points" />
			<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>" />
			<?php wp_nonce_field( 'asp_upr_reward_points_log_action', 'asp_upr_reward_points_log_nonce' ); ?>
			<?php $table->search_box( __( 'Search', 'asp-upr-ultimate-points-and-rewards-program' ), 'asp-upr-log-search' ); ?>
			<?php $table->display(); ?>
		</form>
		<?php if ( 'reward_points_log' === $section ) { $this->render_manual_points_modal(); } ?>
		<?php
	}

	public function maybe_handle_reward_points_log_action() {
		if ( empty( $_GET['page'] ) || 'asp-upr-reward-points' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		if ( 'reward_points_log' !== $section || empty( $_POST['asp_upr_reward_points_log_nonce'] ) ) {
			return;
		}
		$this->handle_reward_points_log_action();
	}

	public function handle_reward_points_log_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) || empty( $_POST['asp_upr_reward_points_log_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asp_upr_reward_points_log_nonce'] ) ), 'asp_upr_reward_points_log_action' ) ) {
			wp_die( esc_html__( 'You do not have permission to update points.', 'asp-upr-ultimate-points-and-rewards-program' ) );
		}
		$log_action = isset( $_POST['asp_upr_log_action'] ) ? sanitize_key( wp_unslash( $_POST['asp_upr_log_action'] ) ) : '';
		if ( '' === $log_action ) {
			$log_action = isset( $_POST['action'] ) && '-1' !== $_POST['action'] ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
			$log_action = '' === $log_action && isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ? sanitize_key( wp_unslash( $_POST['action2'] ) ) : $log_action;
		}
		$redirect = admin_url( 'admin.php?page=asp-upr-reward-points&section=reward_points_log' );
		if ( 'delete_points' === $log_action ) {
			$count = $this->delete_selected_user_points();
			wp_safe_redirect( add_query_arg( array( 'asp_upr_notice' => 'points_deleted', 'asp_upr_count' => $count ), $redirect ) );
			exit;
		}
		if ( 'manual_points' === $log_action ) {
			$result = $this->handle_manual_points_adjustment();
			wp_safe_redirect( add_query_arg( array( 'asp_upr_notice' => 'manual_points', 'asp_upr_count' => $result['success'], 'asp_upr_failed' => $result['failed'] ), $redirect ) );
			exit;
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	private function delete_selected_user_points() {
		global $wpdb;
		$user_ids = isset( $_POST['user_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['user_ids'] ) ) : array();
		$user_ids = array_values( array_filter( array_unique( $user_ids ) ) );
		if ( empty( $user_ids ) ) {
			return 0;
		}
		$table        = ASP_UPR_Schema::ledger_table();
		$placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE user_id IN ({$placeholders})", $user_ids ) );
	}

	private function handle_manual_points_adjustment() {
		$mode     = isset( $_POST['manual_mode'] ) ? sanitize_key( wp_unslash( $_POST['manual_mode'] ) ) : 'add';
		$filter   = isset( $_POST['user_filter'] ) ? sanitize_key( wp_unslash( $_POST['user_filter'] ) ) : 'all';
		$points   = isset( $_POST['manual_points'] ) ? (float) wc_format_decimal( wp_unslash( $_POST['manual_points'] ) ) : 0;
		$reason   = isset( $_POST['manual_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['manual_reason'] ) ) : '';
		$email    = isset( $_POST['manual_email'] ) ? wp_kses_post( wp_unslash( $_POST['manual_email'] ) ) : '';
		$user_ids = $this->get_manual_points_user_ids( $filter );
		$ledger   = new ASP_UPR_Points_Ledger();
		$success  = 0;
		$failed   = 0;
		if ( $points <= 0 || empty( $user_ids ) ) {
			return array( 'success' => 0, 'failed' => count( $user_ids ) );
		}
		foreach ( $user_ids as $user_id ) {
			$args   = array( 'description' => $reason ? $reason : __( 'Manual points adjustment.', 'asp-upr-ultimate-points-and-rewards-program' ) );
			$result = 'remove' === $mode ? $ledger->deduct_points( $user_id, $points, 'manual_adjustment', $args ) : $ledger->add_points( $user_id, $points, 'manual_adjustment', $args );
			if ( is_wp_error( $result ) ) {
				$failed++;
				continue;
			}
			$success++;
			if ( '' !== trim( wp_strip_all_tags( $email ) ) ) {
				$user = get_userdata( $user_id );
				if ( $user && $user->user_email ) {
					wp_mail( $user->user_email, __( 'Reward points update', 'asp-upr-ultimate-points-and-rewards-program' ), wpautop( $email ), array( 'Content-Type: text/html; charset=UTF-8' ) );
				}
			}
		}
		return array( 'success' => $success, 'failed' => $failed );
	}

	private function get_manual_points_user_ids( $filter ) {
		$include = isset( $_POST['manual_include_users'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['manual_include_users'] ) ) : array();
		$exclude = isset( $_POST['manual_exclude_users'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['manual_exclude_users'] ) ) : array();
		$include = array_values( array_filter( array_unique( $include ) ) );
		$exclude = array_values( array_filter( array_unique( $exclude ) ) );
		if ( 'include' === $filter ) {
			return $include;
		}
		$all = array_map( 'absint', get_users( array( 'fields' => 'ID' ) ) );
		if ( 'exclude' === $filter && ! empty( $exclude ) ) {
			return array_values( array_diff( $all, $exclude ) );
		}
		return $all;
	}

	private function resolve_user_tokens( $raw ) {
		$tokens   = preg_split( '/[\s,]+/', (string) $raw );
		$user_ids = array();
		foreach ( $tokens as $token ) {
			$token = trim( $token );
			if ( '' === $token ) {
				continue;
			}
			if ( is_numeric( $token ) ) {
				$user_ids[] = absint( $token );
				continue;
			}
			$user = is_email( $token ) ? get_user_by( 'email', $token ) : get_user_by( 'login', sanitize_user( $token ) );
			if ( $user ) {
				$user_ids[] = absint( $user->ID );
			}
		}
		return array_values( array_filter( array_unique( $user_ids ) ) );
	}

	private function render_log_notice() {
		if ( empty( $_GET['asp_upr_notice'] ) ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['asp_upr_notice'] ) );
		$count  = isset( $_GET['asp_upr_count'] ) ? absint( $_GET['asp_upr_count'] ) : 0;
		$failed = isset( $_GET['asp_upr_failed'] ) ? absint( $_GET['asp_upr_failed'] ) : 0;
		if ( 'points_deleted' === $notice ) {
			$message = sprintf( _n( 'Deleted points for %d ledger row.', 'Deleted points for %d ledger rows.', $count, 'asp-upr-ultimate-points-and-rewards-program' ), $count );
		} elseif ( 'manual_points' === $notice ) {
			$message = sprintf( __( 'Manual points updated for %1$d user(s). Failed: %2$d.', 'asp-upr-ultimate-points-and-rewards-program' ), $count, $failed );
		} else {
			return;
		}
		?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
		<?php
	}

	private function render_manual_points_modal() {
		?>
		<div id="asp-upr-manual-points-modal" style="display:none;">
			<div class="asp-upr-manual-points-backdrop"></div>
			<div class="asp-upr-manual-points-dialog">
				<button type="button" class="asp-upr-manual-points-x" id="asp-upr-manual-points-x" aria-label="<?php esc_attr_e( 'Close', 'asp-upr-ultimate-points-and-rewards-program' ); ?>">&times;</button>
				<h2><?php esc_html_e( 'Manually Add/Remove Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="asp_upr_reward_points_log_action" />
					<input type="hidden" name="asp_upr_log_action" value="manual_points" />
					<?php wp_nonce_field( 'asp_upr_reward_points_log_action', 'asp_upr_reward_points_log_nonce' ); ?>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="asp-upr-manual-mode"><?php esc_html_e( 'Action', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><select id="asp-upr-manual-mode" name="manual_mode"><option value="add"><?php esc_html_e( 'Add Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option><option value="remove"><?php esc_html_e( 'Remove Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option></select></td></tr>
						<tr><th scope="row"><label for="asp-upr-user-filter"><?php esc_html_e( 'User Filter', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><select id="asp-upr-user-filter" name="user_filter"><option value="all"><?php esc_html_e( 'All users', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option><option value="include"><?php esc_html_e( 'Include users', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option><option value="exclude"><?php esc_html_e( 'Exclude users', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option></select></td></tr>
						<tr class="asp-upr-manual-include-row"><th scope="row"><label for="asp-upr-manual-include-users"><?php esc_html_e( 'Include Users Search', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><select id="asp-upr-manual-include-users" name="manual_include_users[]" class="wc-customer-search asp-upr-manual-user-search" multiple="multiple" data-placeholder="<?php esc_attr_e( 'Search for a customer...', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" data-allow_clear="true" data-minimum_input_length="1" style="width:100%;max-width:520px;"></select></td></tr>
						<tr class="asp-upr-manual-exclude-row"><th scope="row"><label for="asp-upr-manual-exclude-users"><?php esc_html_e( 'Exclude Users Search', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><select id="asp-upr-manual-exclude-users" name="manual_exclude_users[]" class="wc-customer-search asp-upr-manual-user-search" multiple="multiple" data-placeholder="<?php esc_attr_e( 'Search for a customer...', 'asp-upr-ultimate-points-and-rewards-program' ); ?>" data-allow_clear="true" data-minimum_input_length="1" style="width:100%;max-width:520px;"></select></td></tr>
						<tr><th scope="row"><label for="asp-upr-manual-points"><?php esc_html_e( 'Enter the points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><input type="number" id="asp-upr-manual-points" name="manual_points" min="0.0001" step="0.0001" required /></td></tr>
						<tr><th scope="row"><label for="asp-upr-manual-reason"><?php esc_html_e( 'Enter some reason', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label></th><td><textarea id="asp-upr-manual-reason" name="manual_reason" rows="3" class="large-text"></textarea></td></tr>
						<tr><th scope="row"><?php esc_html_e( 'Email', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th><td><?php wp_editor( '', 'asp_upr_manual_email', array( 'textarea_name' => 'manual_email', 'textarea_rows' => 8, 'media_buttons' => false ) ); ?></td></tr>
					</table>
					<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Submit', 'asp-upr-ultimate-points-and-rewards-program' ); ?></button> <button type="button" class="button" id="asp-upr-manual-points-close"><?php esc_html_e( 'Cancel', 'asp-upr-ultimate-points-and-rewards-program' ); ?></button></p>
				</form>
			</div>
		</div>
		<style>.asp-upr-manual-points-backdrop{position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.35)}.asp-upr-manual-points-dialog{position:fixed;top:50px;left:50%;z-index:100001;width:min(760px,calc(100vw - 40px));max-height:calc(100vh - 100px);overflow:auto;transform:translateX(-50%);background:#fff;padding:20px;box-shadow:0 8px 30px rgba(0,0,0,.25)}.asp-upr-manual-points-dialog .select2-container{width:100%!important;max-width:520px}.asp-upr-manual-points-x{position:absolute;top:10px;right:12px;border:0;background:transparent;cursor:pointer;font-size:24px;line-height:1;color:#50575e}.asp-upr-manual-points-x:hover{color:#1d2327}</style>
		<?php
	}

	private function render_settings_subsections( $current_section ) {
		$sections = $this->get_settings_sections();
		?>
		<ul class="subsubsub">
			<?php
			$links = array();
			foreach ( $sections as $section_id => $section_label ) {
				$url     = admin_url( 'admin.php?page=asp-upr-reward-points&section=settings' . ( $section_id ? '&settings_section=' . rawurlencode( $section_id ) : '' ) );
				$links[] = sprintf( '<li><a class="%1$s" href="%2$s">%3$s</a></li>', esc_attr( $current_section === $section_id ? 'current' : '' ), esc_url( $url ), esc_html( $section_label ) );
			}
			echo wp_kses_post( implode( ' | ', $links ) );
			?>
		</ul><br class="clear" />
		<?php
	}
}
