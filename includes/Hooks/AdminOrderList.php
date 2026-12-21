<?php
/**
 * WooCommerce Orders list & Order Edit printing hooks (100% compatible with both HPOS and legacy CPT).
 *
 * @package PrintFlow\Hooks
 */

declare(strict_types=1);

namespace PrintFlow\Hooks;

use PrintFlow\Core\Capabilities;
use PrintFlow\Models\PrintLog;
use PrintFlow\Models\Template;
use PrintFlow\Renderer\HtmlPrintRenderer;
use PrintFlow\Renderer\OrderDataExtractor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AdminOrderList {

	public const PRINT_ACTION = 'printflow_print';
	public const NONCE_ACTION = 'printflow_print';

	/**
	 * Register WooCommerce admin hooks for legacy CPT and HPOS order screens.
	 */
	public function register(): void {
		// Legacy CPT orders table.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_legacy_column' ), 10, 2 );
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'register_bulk_actions' ), 20 );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_actions' ), 10, 3 );

		// HPOS orders table (WooCommerce 8.x+ / 9.x+ / 10.x+).
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_hpos_column' ), 10, 2 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'register_bulk_actions' ), 20 );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_actions' ), 10, 3 );

		// Order detail screen side meta box (both legacy and HPOS).
		add_action( 'add_meta_boxes', array( $this, 'register_order_meta_box' ) );

		// Compact styling for the PrintFlow column on Orders list via proper enqueue API.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_orders_column_styles' ) );

		// Secure print rendering endpoint.
		add_action( 'admin_post_' . self::PRINT_ACTION, array( $this, 'handle_print_request' ) );
	}

	/**
	 * Build a nonce-signed print URL for one or more orders.
	 *
	 * @param array<int, int> $order_ids   Order IDs.
	 * @param int             $template_id Template ID.
	 * @param string          $channel     browser_single or browser_bulk.
	 * @param string          $back_url    Optional return URL.
	 * @param bool            $preview     If true, do not increment printed counters or write logs.
	 */
	public static function build_print_url(
		array $order_ids,
		int $template_id,
		string $channel = 'browser_single',
		string $back_url = '',
		bool $preview = false
	): string {
		$ids = array_values( array_filter( array_map( 'absint', $order_ids ) ) );

		$args = array(
			'action'      => self::PRINT_ACTION,
			'order_ids'   => implode( ',', $ids ),
			'template_id' => $template_id,
			'channel'     => $channel,
			'_wpnonce'    => wp_create_nonce( self::NONCE_ACTION ),
		);

		if ( '' !== $back_url ) {
			$args['back_url'] = $back_url;
		}
		if ( $preview ) {
			$args['preview'] = '1';
		}

		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/**
	 * Insert PrintFlow column into the Orders table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_order_column( array $columns ): array {
		$updated = array();
		$added   = false;

		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$updated['printflow_actions'] = __( 'OrderSpool', 'orderspool-for-woocommerce' );
				$added                        = true;
			}
		}

		if ( ! $added ) {
			$updated['printflow_actions'] = __( 'OrderSpool', 'orderspool-for-woocommerce' );
		}

		return $updated;
	}

	/**
	 * Render column for legacy CPT orders table.
	 */
	public function render_legacy_column( string $column, int $post_id ): void {
		if ( 'printflow_actions' !== $column || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $post_id );
		if ( $order instanceof \WC_Order ) {
			$this->render_order_column_cell( $order );
		}
	}

	/**
	 * Render column for HPOS orders table.
	 *
	 * @param string    $column Column key.
	 * @param \WC_Order $order  Order object passed by HPOS table.
	 */
	public function render_hpos_column( string $column, $order ): void {
		if ( 'printflow_actions' !== $column || ! $order instanceof \WC_Order ) {
			return;
		}
		$this->render_order_column_cell( $order );
	}

	/**
	 * Output quick print buttons and anti-duplicate printed count badge.
	 */
	private function render_order_column_cell( \WC_Order $order ): void {
		$order_id     = $order->get_id();
		$printed      = absint( $order->get_meta( '_pf_printed_count', true ) );
		$last_printed = (string) $order->get_meta( '_pf_last_printed_at', true );

		$receipt_tpl = Template::find_default( 'receipt' );
		$packing_tpl = Template::find_default( 'packing_slip' );

		echo '<div class="pf-order-cell" onclick="event.stopPropagation();">';

		if ( $printed > 0 ) {
			$tooltip = '' !== $last_printed
				? sprintf( 'Last printed: %s UTC', $last_printed )
				: 'Printed';
			printf(
				'<span class="pf-printed-badge" title="%s">%s</span>',
				esc_attr( $tooltip ),
				esc_html( sprintf( 'Printed ×%d', $printed ) )
			);
		} else {
			echo '<span class="pf-unprinted-badge">' . esc_html__( 'Not printed', 'orderspool-for-woocommerce' ) . '</span>';
		}

		echo '<div class="pf-order-btns">';

		if ( null !== $receipt_tpl ) {
			$url = self::build_print_url( array( $order_id ), (int) $receipt_tpl['id'], 'browser_single' );
			printf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="button button-small pf-quick-btn" onclick="event.stopPropagation();">%s</a>',
				esc_url( $url ),
				esc_html__( 'Receipt', 'orderspool-for-woocommerce' )
			);
		}

		if ( null !== $packing_tpl ) {
			$url = self::build_print_url( array( $order_id ), (int) $packing_tpl['id'], 'browser_single' );
			printf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="button button-small pf-quick-btn" onclick="event.stopPropagation();">%s</a>',
				esc_url( $url ),
				esc_html__( '4×6 Slip', 'orderspool-for-woocommerce' )
			);
		}

		echo '</div></div>';
	}

	/**
	 * Register bulk print actions for every configured template.
	 *
	 * @param array<string, string> $actions Existing bulk actions.
	 * @return array<string, string>
	 */
	public function register_bulk_actions( array $actions ): array {
		foreach ( Template::all() as $tpl ) {
			$key             = 'printflow_bulk_tpl_' . (int) $tpl['id'];
			$actions[ $key ] = sprintf(
				/* translators: %s: template name */
				__( 'OrderSpool: %s', 'orderspool-for-woocommerce' ),
				(string) $tpl['name']
			);
		}
		return $actions;
	}

	/**
	 * Handle bulk print redirect to the continuous multi-order print sheet.
	 *
	 * @param string          $redirect_to Default redirect URL.
	 * @param string          $action      Selected bulk action key.
	 * @param array<int, int> $order_ids   Checked order IDs.
	 */
	public function handle_bulk_actions( string $redirect_to, string $action, array $order_ids ): string {
		if ( strncmp( $action, 'printflow_bulk_tpl_', 19 ) !== 0 ) {
			return $redirect_to;
		}

		if ( ! Capabilities::can_manage() || empty( $order_ids ) ) {
			return $redirect_to;
		}

		$template_id = absint( substr( $action, 19 ) );
		if ( $template_id <= 0 ) {
			return $redirect_to;
		}

		return self::build_print_url( $order_ids, $template_id, 'browser_bulk', $redirect_to );
	}

	/**
	 * Register PrintFlow side meta box on both legacy and HPOS order edit screens.
	 */
	public function register_order_meta_box(): void {
		$screens = array( 'shop_order', 'woocommerce_page_wc-orders' );

		foreach ( $screens as $screen ) {
			add_meta_box(
				'printflow-order-actions',
				__( 'OrderSpool', 'orderspool-for-woocommerce' ),
				array( $this, 'render_order_meta_box' ),
				$screen,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render quick print buttons & print count inside the order edit sidebar.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Order or WP_Post.
	 */
	public function render_order_meta_box( $post_or_order ): void {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = $post_or_order instanceof \WC_Order
			? $post_or_order
			: wc_get_order( absint( $post_or_order->ID ?? 0 ) );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$order_id     = $order->get_id();
		$printed      = absint( $order->get_meta( '_pf_printed_count', true ) );
		$last_printed = (string) $order->get_meta( '_pf_last_printed_at', true );
		$templates    = Template::all();

		echo '<div class="pf-metabox">';
		echo '<p style="margin-top:0;">';
		if ( $printed > 0 ) {
			echo '<strong>' . esc_html( sprintf( 'Printed %d %s', $printed, 1 === $printed ? 'time' : 'times' ) ) . '</strong>';
			if ( '' !== $last_printed ) {
				echo '<br><span style="color:#646970;font-size:12px;">' . esc_html( sprintf( 'Last: %s UTC', $last_printed ) ) . '</span>';
			}
		} else {
			echo '<span style="color:#646970;">' . esc_html__( 'Not printed yet.', 'orderspool-for-woocommerce' ) . '</span>';
		}
		echo '</p>';

		echo '<div style="display:flex;flex-direction:column;gap:8px;">';
		foreach ( $templates as $tpl ) {
			$url = self::build_print_url( array( $order_id ), (int) $tpl['id'], 'browser_single' );
			printf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="button" style="text-align:center;">%s</a>',
				esc_url( $url ),
				esc_html( sprintf( 'Print: %s', (string) $tpl['name'] ) )
			);
		}
		echo '</div></div>';
	}

	/**
	 * Enqueue lightweight inline styles for the PrintFlow column on Orders list screens.
	 */
	public function enqueue_orders_column_styles(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		$css = '
			.column-printflow_actions { width: 155px; }
			.pf-order-cell { display: flex; flex-direction: column; gap: 5px; }
			.pf-printed-badge {
				display: inline-block;
				width: fit-content;
				background: #e6f4ea;
				color: #137333;
				font-size: 11px;
				font-weight: 600;
				padding: 1px 7px;
				border-radius: 999px;
			}
			.pf-unprinted-badge {
				font-size: 11px;
				color: #787c82;
			}
			.pf-order-btns { display: flex; flex-wrap: wrap; gap: 4px; }
			.pf-quick-btn { min-height: 24px !important; line-height: 22px !important; padding: 0 7px !important; font-size: 11px !important; }
		';

		wp_register_style( 'printflow-orders-column', false, array(), PRINTFLOW_VERSION );
		wp_enqueue_style( 'printflow-orders-column' );
		wp_add_inline_style( 'printflow-orders-column', $css );
	}

	/**
	 * Handle admin-post.php?action=printflow_print requests and render standalone print HTML.
	 */
	public function handle_print_request(): void {
		if ( ! Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to print WooCommerce orders.', 'orderspool-for-woocommerce' ), 403 );
		}

		check_admin_referer( self::NONCE_ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_ids = sanitize_text_field( wp_unslash( (string) ( $_GET['order_ids'] ?? '' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$template_id = absint( $_GET['template_id'] ?? 0 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$channel = sanitize_key( wp_unslash( (string) ( $_GET['channel'] ?? 'browser_single' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_preview = ! empty( $_GET['preview'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$no_autoprint = ! empty( $_GET['no_autoprint'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_back = esc_url_raw( wp_unslash( (string) ( $_GET['back_url'] ?? '' ) ) );

		$template = $template_id > 0 ? Template::find( $template_id ) : Template::find_default( 'receipt' );
		if ( null === $template ) {
			wp_die( esc_html__( 'Print template not found.', 'orderspool-for-woocommerce' ), 404 );
		}

		$order_ids = array_slice(
			array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ) ) ),
			0,
			100
		);

		$orders_data = array();
		$now_utc     = current_time( 'mysql', true );

		foreach ( $order_ids as $oid ) {
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $oid ) : false;
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}

			$extracted = OrderDataExtractor::extract( $order );
			if ( null === $extracted ) {
				continue;
			}

			if ( ! $is_preview ) {
				$new_count = absint( $order->get_meta( '_pf_printed_count', true ) ) + 1;
				$order->update_meta_data( '_pf_printed_count', $new_count );
				$order->update_meta_data( '_pf_last_printed_at', $now_utc );
				$order->save();

				PrintLog::record( $oid, (int) $template['id'], $channel );
			}

			$orders_data[] = $extracted;
		}

		if ( empty( $orders_data ) && $is_preview ) {
			$samples     = OrderDataExtractor::sample_orders( 1 );
			$orders_data = $samples;
		}

		if ( empty( $orders_data ) ) {
			wp_die( esc_html__( 'No valid WooCommerce orders selected for printing.', 'orderspool-for-woocommerce' ), 400 );
		}

		$default_back = admin_url( 'admin.php?page=wc-orders' );
		$back_url     = '' !== $raw_back ? wp_validate_redirect( $raw_back, $default_back ) : $default_back;

		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo HtmlPrintRenderer::render( $orders_data, $template, $back_url, ! $no_autoprint );
		exit;
	}
}
