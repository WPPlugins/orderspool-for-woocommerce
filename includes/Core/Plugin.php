<?php
/**
 * Main Free Core Plugin bootstrap and extension entry point.
 *
 * @package PrintFlow\Core
 */

declare(strict_types=1);

namespace PrintFlow\Core;

use PrintFlow\Api\AdminController;
use PrintFlow\Hooks\AdminOrderList;
use PrintFlow\I18n\ReceiptLabels;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static ?self $instance = null;
	private bool $initialized      = false;

	private function __construct() {}

	/**
	 * Retrieve singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize PrintFlow Core once WooCommerce is loaded.
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'render_missing_woocommerce_notice' ) );
			return;
		}

		$this->initialized = true;

		Activator::maybe_upgrade();

		( new AdminOrderList() )->register();

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_filter( 'plugin_action_links_' . PRINTFLOW_BASENAME, array( $this, 'add_plugin_action_links' ) );

		/**
		 * Fires after PrintFlow Core has finished initializing.
		 * PrintFlow Pro (and third-party add-ons) hook here to register extensions.
		 *
		 * @param Plugin $plugin Core plugin instance.
		 */
		do_action( 'printflow_loaded', $this );
	}

	/**
	 * Register WooCommerce > PrintFlow submenu page.
	 */
	public function register_admin_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'OrderSpool', 'orderspool-for-woocommerce' ),
			__( 'OrderSpool', 'orderspool-for-woocommerce' ),
			Capabilities::MANAGE_CAP,
			'printflow',
			array( $this, 'render_admin_app' )
		);
	}

	/**
	 * Render root mount container for the React SPA.
	 */
	public function render_admin_app(): void {
		echo '<div class="wrap"><div id="printflow-admin-root"></div></div>';
	}

	/**
	 * Enqueue compiled React admin assets exclusively on the PrintFlow screen.
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'woocommerce_page_printflow' !== $hook_suffix ) {
			return;
		}

		$asset_file = PRINTFLOW_PATH . 'build/index.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array( 'wp-element', 'wp-hooks', 'wp-api-fetch', 'wp-i18n' ),
				'version'      => PRINTFLOW_VERSION,
			);

		wp_enqueue_script(
			'printflow-admin-app',
			PRINTFLOW_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations(
			'printflow-admin-app',
			'orderspool-for-woocommerce',
			PRINTFLOW_PATH . 'languages'
		);

		if ( file_exists( PRINTFLOW_PATH . 'build/index.css' ) ) {
			wp_enqueue_style(
				'printflow-admin-app',
				PRINTFLOW_URL . 'build/index.css',
				array(),
				$asset['version']
			);
		}

		wp_localize_script(
			'printflow-admin-app',
			'printflowAdmin',
			array(
				'version'           => PRINTFLOW_VERSION,
				'restUrl'           => esc_url_raw( rest_url( AdminController::REST_NAMESPACE . '/admin' ) ),
				'nonce'             => wp_create_nonce( 'wp_rest' ),
				'isProActive'       => (bool) apply_filters( 'printflow_is_pro_active', false ),
				'storeName'         => (string) get_bloginfo( 'name' ),
				'printActionUrl'    => esc_url_raw( admin_url( 'admin-post.php' ) ),
				'printNonce'        => wp_create_nonce( AdminOrderList::NONCE_ACTION ),
				'upgradeUrl'        => 'https://wpflow.app/?utm_source=wp-plugin&utm_medium=admin-tab#pricing',
				'resolvedSiteLocale' => ReceiptLabels::resolve_locale( 'auto' ),
				'supportedLocales'   => ReceiptLabels::supported_locales(),
				'receiptLabels'      => ReceiptLabels::built_in_dictionaries(),
			)
		);

		/**
		 * Allow PrintFlow Pro to enqueue its extension bundle right after the core SPA.
		 */
		do_action( 'printflow_enqueue_admin_assets' );
	}

	/**
	 * Register Free Core REST API controllers.
	 */
	public function register_rest_routes(): void {
		( new AdminController() )->register_routes();
	}

	/**
	 * Add quick "Open PrintFlow" link on the WordPress Plugins page.
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public function add_plugin_action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=printflow' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open OrderSpool', 'orderspool-for-woocommerce' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Show notice if WooCommerce is inactive.
	 */
	public function render_missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'OrderSpool for WooCommerce requires WooCommerce to be installed and active.', 'orderspool-for-woocommerce' );
		echo '</p></div>';
	}
}
