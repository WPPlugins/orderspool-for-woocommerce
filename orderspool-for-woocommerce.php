<?php
/**
 * Plugin Name:       OrderSpool – Thermal Receipts & 4x6 Packing Slips for WooCommerce
 * Plugin URI:        https://wpflow.app
 * Description:       Visual thermal receipt (80mm / 58mm) and 4x6 packing slip designer with one-click & bulk precision browser printing for WooCommerce (HPOS compatible).
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * Author:            OrderSpool
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       orderspool-for-woocommerce
 * Domain Path:       /languages
 *
 * @package PrintFlow
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'PRINTFLOW_VERSION' ) ) {
	return;
}

define( 'PRINTFLOW_VERSION', '1.0.1' );
define( 'PRINTFLOW_DB_VERSION', '1.0.0' );
define( 'PRINTFLOW_FILE', __FILE__ );
define( 'PRINTFLOW_PATH', plugin_dir_path( __FILE__ ) );
define( 'PRINTFLOW_URL', plugin_dir_url( __FILE__ ) );
define( 'PRINTFLOW_BASENAME', plugin_basename( __FILE__ ) );

// PSR-4 autoloader (uses Composer if installed, otherwise zero-dependency fallback).
if ( file_exists( PRINTFLOW_PATH . 'vendor/autoload.php' ) ) {
	require_once PRINTFLOW_PATH . 'vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( string $class ): void {
			$prefix   = 'PrintFlow\\';
			$base_dir = PRINTFLOW_PATH . 'includes/';

			if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
				return;
			}

			$relative_class = substr( $class, strlen( $prefix ) );
			$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

// Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

register_activation_hook( __FILE__, array( \PrintFlow\Core\Activator::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\PrintFlow\Core\Plugin::instance()->init();
	},
	20
);
