<?php
/**
 * Main Ultimate Points and Rewards class.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class ASP_UPR_Ultimate_Points_And_Rewards {
	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	protected static $instance = null;

	/**
	 * Service registry.
	 *
	 * @var array<string,object>
	 */
	private $services = array();

	/**
	 * Cloning is forbidden.
	 *
	 * @return void
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cloning is forbidden.', 'asp-upr-ultimate-points-and-rewards-program' ), '1.0.0' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @return void
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing instances is forbidden.', 'asp-upr-ultimate-points-and-rewards-program' ), '1.0.0' );
	}

	/**
	 * Return singleton instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->include_files();
		$this->init_hooks();
	}

	/**
	 * Get the plugin URL.
	 *
	 * @return string
	 */
	public function plugin_url() {
		return untrailingslashit( plugin_dir_url( ASP_UPR_PLUGIN_FILE ) );
	}

	/**
	 * Get the plugin path.
	 *
	 * @return string
	 */
	public function plugin_path() {
		return untrailingslashit( ASP_UPR_ABSPATH );
	}

	/**
	 * Get the template path.
	 *
	 * @return string
	 */
	public function template_path() {
		return trailingslashit( dirname( ASP_UPR_PLUGIN_BASENAME ) );
	}

	/**
	 * Check the current request type.
	 *
	 * @param string $type Request type.
	 * @return bool
	 */
	public function is_request( $type ) {
		switch ( $type ) {
			case 'admin':
				return is_admin();
			case 'ajax':
				return defined( 'DOING_AJAX' );
			case 'cron':
				return defined( 'DOING_CRON' );
			case 'frontend':
				return ( ! is_admin() || defined( 'DOING_AJAX' ) ) && ! defined( 'DOING_CRON' );
		}

		return false;
	}

	/**
	 * Include core files.
	 *
	 * @return void
	 */
	private function include_files() {
		include_once ASP_UPR_ABSPATH . 'includes/core/class-asp-upr-autoloader.php';
		ASP_UPR_Autoloader::register();
	}

	/**
	 * Register plugin hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		register_activation_hook( ASP_UPR_PLUGIN_FILE, array( 'ASP_UPR_Activator', 'activate' ) );
		register_deactivation_hook( ASP_UPR_PLUGIN_FILE, array( 'ASP_UPR_Deactivator', 'deactivate' ) );

		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'plugins_loaded' ) );
	}

	/**
	 * Declare WooCommerce feature compatibility.
	 *
	 * @return void
	 */
	public function declare_woocommerce_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ASP_UPR_PLUGIN_FILE, true );
		}
	}

	/**
	 * Load plugin textdomain and initialize services.
	 *
	 * @return void
	 */
	public function plugins_loaded() {
		$this->load_plugin_textdomain();
		$this->init_services();
	}

	/**
	 * Load localization files.
	 *
	 * @return void
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain( 'asp-upr-ultimate-points-and-rewards-program', false, dirname( ASP_UPR_PLUGIN_BASENAME ) . '/languages' );
	}

	/**
	 * Initialize plugin services after plugins_loaded.
	 *
	 * @return void
	 */
	private function init_services() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( ASP_UPR_Compatibility::class, 'woocommerce_missing_notice' ) );
			add_action( 'admin_init', array( ASP_UPR_Compatibility::class, 'deactivate_without_woocommerce' ) );
			return;
		}

		ASP_UPR_Schema::maybe_create_tables();

		$this->services['ledger']     = new ASP_UPR_Points_Ledger();
		$this->services['calculator'] = new ASP_UPR_Points_Calculator();
		$this->services['rules']      = new ASP_UPR_Rules_Engine( $this->services['calculator'] );

		$classes = array(
			new ASP_UPR_Settings_Page(),
			new ASP_UPR_Rewards_Menu(),
			new ASP_UPR_Product_Meta(),
			new ASP_UPR_Reports( $this->services['ledger'] ),
			new ASP_UPR_Purchase_Rewards( $this->services['ledger'], $this->services['rules'] ),
			new ASP_UPR_Referral_Rewards( $this->services['ledger'], $this->services['rules'] ),
			new ASP_UPR_Action_Rewards( $this->services['ledger'] ),
			new ASP_UPR_Cashback( $this->services['ledger'], $this->services['rules'] ),
			new ASP_UPR_Redemption( $this->services['ledger'], $this->services['calculator'] ),
			new ASP_UPR_Expiry_Scheduler( $this->services['ledger'] ),
			new ASP_UPR_Rank_Manager( $this->services['ledger'] ),
			new ASP_UPR_My_Account( $this->services['ledger'] ),
			new ASP_UPR_Gateway_Manager( $this->services['ledger'], $this->services['calculator'] ),
			new ASP_UPR_Email_Manager(),
			new ASP_UPR_Public_Assets(),
		);

		foreach ( $classes as $class ) {
			$class->hooks();
		}
	}

	/**
	 * Retrieve a registered service.
	 *
	 * @param string $key Service key.
	 * @return object|null
	 */
	public function service( $key ) {
		return isset( $this->services[ $key ] ) ? $this->services[ $key ] : null;
	}
}