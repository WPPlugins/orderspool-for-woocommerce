<?php
/**
 * Free Core Admin REST API endpoints (/wp-json/printflow/v1/admin/*).
 *
 * @package PrintFlow\Api
 */

declare(strict_types=1);

namespace PrintFlow\Api;

use PrintFlow\Core\Capabilities;
use PrintFlow\Models\PrintLog;
use PrintFlow\Models\Template;
use PrintFlow\Renderer\OrderDataExtractor;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AdminController {

	public const REST_NAMESPACE = 'printflow/v1';

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/templates',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_templates' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/templates/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_template' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/orders/sample',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_sample_orders' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/orders/meta-keys',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_order_meta_keys' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/logs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_logs' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Permission callback enforcing WooCommerce admin capability.
	 */
	public function check_permission(): bool {
		return Capabilities::can_manage();
	}

	/**
	 * GET /admin/templates
	 */
	public function list_templates(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'templates' => Template::all(),
			),
			200
		);
	}

	/**
	 * PUT /admin/templates/{id}
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_template( WP_REST_Request $request ) {
		$id      = absint( $request->get_param( 'id' ) );
		$params  = $request->get_json_params();
		$updated = Template::update( $id, is_array( $params ) ? $params : array() );

		if ( null === $updated ) {
			return new WP_Error(
				'printflow_not_found',
				__( 'Template not found.', 'orderspool-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		return new WP_REST_Response( array( 'template' => $updated ), 200 );
	}

	/**
	 * GET /admin/orders/sample
	 */
	public function get_sample_orders(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'orders' => OrderDataExtractor::sample_orders( 5 ),
			),
			200
		);
	}

	/**
	 * GET /admin/orders/meta-keys
	 */
	public function get_order_meta_keys(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'meta_keys' => OrderDataExtractor::discover_meta_keys( 20 ),
			),
			200
		);
	}

	/**
	 * GET /admin/logs
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function get_logs( WP_REST_Request $request ): WP_REST_Response {
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = max( 1, min( 100, absint( $request->get_param( 'per_page' ) ?: 20 ) ) );

		return new WP_REST_Response( PrintLog::paginate( $page, $per_page ), 200 );
	}
}
