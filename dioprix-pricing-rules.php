<?php
/**
 * Plugin Name: Dioprix – Pricing & Discount Rules for WooCommerce
 * Plugin URI: https://ciertosoft.com/dioprix-discount-rules-woocommerce/
 * Description: Flexible pricing and discount rules for WooCommerce: product, category, quantity and cart discounts.
 * Version: 1.0.0
 * Author: CiertoSoft
 * Author URI: https://ciertosoft.com/
 * Text Domain: dioprix-pricing-rules
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.5
 * WC tested up to: 10.3
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

/*
 * Only one edition runs in a request:
 * - Dioprix Pro is a separate, complete plugin (dioprix-pricing-rules-pro/). WordPress loads plugins in alphabetical
 *   order, so Pro loads before this plugin and defines DIOPRIX_ENGINE and DIOPRIX_PRO. Pro switches this plugin off by
 *   itself and keeps its files and data. While Pro runs, this plugin stays out (checked here and again on
 *   plugins_loaded, in case Pro is loaded after this plugin).
 * - A second copy of this plugin that loaded first has already defined DIOPRIX_ENGINE.
 * - An earlier single-plugin build (0.75 and older) defines DLV_SDR_VERSION: this plugin stays out and says so.
 * This plugin never switches Pro off. Its classes and constants (Dioprix_*, DIOPRIX_*) do not exist in Pro.
 */
if ( defined( 'DIOPRIX_ENGINE' ) || defined( 'DIOPRIX_PRO' ) ) {
	// The plugin stays out, but it is still compatible: keep WooCommerce from listing it as incompatible.
	add_action(
		'before_woocommerce_init',
		static function () {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
			}
		}
	);
	return;
}
if ( defined( 'DLV_SDR_VERSION' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p><strong>Dioprix:</strong> ' . esc_html__( 'An earlier version of the plugin is active, so this plugin is not running. Deactivate one of them; your rules and settings are kept.', 'dioprix-pricing-rules' ) . '</p></div>';
		}
	);
	return;
}

if ( ! defined( 'DIOPRIX_ENGINE' ) ) {
	define( 'DIOPRIX_ENGINE', 'free' );
}
if ( ! defined( 'DIOPRIX_VERSION' ) ) {
	define( 'DIOPRIX_VERSION', '1.0.0' );
}
/** Format of the stored rules and settings, shared with Pro (option dlv_sdr_data_version). */
if ( ! defined( 'DIOPRIX_DATA_VERSION' ) ) {
	define( 'DIOPRIX_DATA_VERSION', 1 );
}
if ( ! defined( 'DIOPRIX_FILE' ) ) {
	define( 'DIOPRIX_FILE', __FILE__ );
}
if ( ! defined( 'DIOPRIX_PATH' ) ) {
	define( 'DIOPRIX_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'DIOPRIX_URL' ) ) {
	define( 'DIOPRIX_URL', plugin_dir_url( __FILE__ ) );
}

/*
 * Review request banner (WordPress.org). Off until the plugin is approved on WordPress.org: then switch to true and
 * check that the slug in Dioprix_Review_Notice::REVIEW_URL is still dioprix-pricing-rules.
 * Can be switched on for a test in wp-config.php: define( 'DIOPRIX_REVIEW_NOTICE', true );
 */
if ( ! defined( 'DIOPRIX_REVIEW_NOTICE' ) ) {
	define( 'DIOPRIX_REVIEW_NOTICE', false );
}

require_once DIOPRIX_PATH . 'includes/class-dioprix-kses.php';
require_once DIOPRIX_PATH . 'includes/class-dioprix-pro.php';
require_once DIOPRIX_PATH . 'includes/class-dioprix-extensions.php';
require_once DIOPRIX_PATH . 'includes/class-dioprix-bootstrap.php';

Dioprix_Bootstrap::instance();

register_activation_hook(
	__FILE__,
	static function () {
		require_once DIOPRIX_PATH . 'src/Admin/class-dioprix-review-notice.php';
		Dioprix_Review_Notice::activate();
	}
);
