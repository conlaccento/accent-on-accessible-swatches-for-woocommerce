<?php
/**
 * Plugin Name: Accent-On Accessible Swatches for WooCommerce
 * Plugin URI:  https://wordpress.org/plugins/accent-on-accessible-swatches-for-woocommerce/
 * Description: Accessible WooCommerce variation swatches. WCAG 2.2 AA compliant — keyboard navigation, screen reader support, EAA/ADA ready.
 * Version:     1.0.0
 * Author:      Antonio Trifiro
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: accent-on-accessible-swatches-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 9.9
 */

defined( 'ABSPATH' ) || exit;

define( 'IVSW_VERSION', '1.0.0' );
define( 'IVSW_FILE', __FILE__ );
define( 'IVSW_DIR', plugin_dir_path( __FILE__ ) );
define( 'IVSW_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'Accent-On Accessible Swatches requires WooCommerce to be active.', 'accent-on-accessible-swatches-for-woocommerce' ) .
				'</p></div>';
		} );
		return;
	}

	require_once IVSW_DIR . 'includes/Plugin.php';
	\IVSW\Plugin::get_instance()->init();
} );
