<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Bootstrap {
	private static $instance;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
	}


	public function boot() {
		// Pro was loaded after this plugin: Pro runs, this plugin stays out.
		if ( defined( 'DIOPRIX_PRO' ) ) {
			return;
		}
		self::mark_data_version();
		require_once DIOPRIX_PATH . 'src/Rules/class-dioprix-compatibility.php';
		require_once DIOPRIX_PATH . 'src/Rules/class-dioprix-rule-store.php';
		require_once DIOPRIX_PATH . 'src/Rules/class-dioprix-rule-conditions.php';
		require_once DIOPRIX_PATH . 'src/Rules/class-dioprix-rule-validator.php';
		Dioprix_Rule_Store::init();
		require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-review-notice.php';
		Dioprix_Review_Notice::init();

		if ( is_admin() ) {
			require_once DIOPRIX_PATH . 'includes/class-dioprix-admin-shell.php';
			require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-rules-page.php';
			require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-settings-page.php';
			require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-tools-page.php';
			require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-help-page.php';
			Dioprix_Admin_Shell::init();
			Dioprix_Upsell::init();
		}

		/** The core is loaded: add-ons register their filters and actions here. */
		do_action( 'dioprix_loaded' );

		// Without WooCommerce only the notice on the admin side is shown.
		if ( ! class_exists( 'WooCommerce' ) ) return;

		require_once DIOPRIX_PATH . 'src/Engine/class-dioprix-discount-engine.php';
		Dioprix_Discount_Engine::init();
		require_once DIOPRIX_PATH . 'src/Engine/class-dioprix-cart-price-engine.php';
		Dioprix_Cart_Price_Engine::init();
		require_once DIOPRIX_PATH . 'src/Frontend/class-dioprix-offer-blocks.php';
		require_once DIOPRIX_PATH . 'src/Frontend/class-dioprix-pricing-table.php';
		Dioprix_Pricing_Table::init();
		require_once DIOPRIX_PATH . 'src/Frontend/class-dioprix-product-price.php';
		Dioprix_Product_Price::init();
		require_once DIOPRIX_PATH . 'src/Frontend/class-dioprix-promo-badges.php';
		Dioprix_Promo_Badges::init();
		/** The storefront engines are running: add-ons start the engines of their own rule types here. */
		do_action( 'dioprix_engines_loaded' );

		if ( is_admin() ) {
			Dioprix_Rules_Page::init();
			Dioprix_Settings_Page::init();
			Dioprix_Tools_Page::init();
			Dioprix_Help_Page::init();
		}
	}

	/**
	 * Record the data format for Pro. Pro does not take over data newer than it can read.
	 * The number is never lowered, so data written by a newer edition keeps its mark.
	 */
	private static function mark_data_version() {
		if ( (int) get_option( 'dlv_sdr_data_version', 0 ) < DIOPRIX_DATA_VERSION ) {
			update_option( 'dlv_sdr_data_version', DIOPRIX_DATA_VERSION );
		}
	}

	/**
	 * Version of a plugin file for its URL: the plugin version plus the file's modification time,
	 * so browsers load a changed stylesheet or script at once instead of an old cached copy.
	 *
	 * @param string $file Path inside the plugin folder, for example assets/admin/rules.css.
	 */
	public static function asset_version( $file ) {
		$time = @filemtime( DIOPRIX_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file only drops the time part.
		return $time ? DIOPRIX_VERSION . '.' . $time : DIOPRIX_VERSION;
	}

	public function declare_compatibility() {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', DIOPRIX_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', DIOPRIX_FILE, true );
		}
	}
}
