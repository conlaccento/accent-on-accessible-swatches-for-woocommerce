<?php
/**
 * Plugin Name: Inclusive Variation Swatches for WooCommerce
 * Plugin URI:  https://wordpress.org/plugins/inclusive-variation-swatches-for-woocommerce/
 * Description: Accessible WooCommerce variation swatches. WCAG 2.2 AA compliant — keyboard navigation, screen reader support, EAA/ADA ready.
 * Version:     0.1.0
 * Author:      Antonio Trifiro
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: inclusive-variation-swatches-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * WC tested up to: 9.9
 */

defined( 'ABSPATH' ) || exit;

define( 'IVSW_VERSION', '0.1.0' );
define( 'IVSW_FILE', __FILE__ );
define( 'IVSW_DIR', plugin_dir_path( __FILE__ ) );
define( 'IVSW_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Load bundled translations (e.g. the shipped it_IT). WP.org language packs in
// wp-content/languages/plugins/ still take precedence when present.
add_action( 'init', function () {
	load_plugin_textdomain(
		'inclusive-variation-swatches-for-woocommerce',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'Inclusive Variation Swatches requires WooCommerce to be active.', 'inclusive-variation-swatches-for-woocommerce' ) .
				'</p></div>';
		} );
		return;
	}

	require_once IVSW_DIR . 'includes/Plugin.php';
	\IVSW\Plugin::get_instance()->init();
} );
