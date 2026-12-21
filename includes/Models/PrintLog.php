<?php
/**
 * Manual print history repository for {prefix}pf_print_logs.
 *
 * @package PrintFlow\Models
 */

declare(strict_types=1);

namespace PrintFlow\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PrintLog {

	/**
	 * Full table name with WordPress prefix.
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'pf_print_logs';
	}

	/**
	 * Record a browser print event.
	 */
	public static function record( int $order_id, int $template_id, string $channel = 'browser_single', ?int $user_id = null ): int {
		global $wpdb;

		$allowed_channels = array( 'browser_single', 'browser_bulk' );
		if ( ! in_array( $channel, $allowed_channels, true ) ) {
			$channel = 'browser_single';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			self::table_name(),
			array(
				'order_id'    => $order_id,
				'template_id' => $template_id,
				'printed_by'  => $user_id ?? get_current_user_id(),
				'channel'     => $channel,
				'created_at'  => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Paginate manual print logs with template name & user display name.
	 *
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
	 */
	public static function paginate( int $page = 1, int $per_page = 20 ): array {
		global $wpdb;

		$page     = max( 1, $page );
		$per_page = max( 1, min( 100, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$logs_table      = self::table_name();
		$templates_table = Template::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $logs_table ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT l.id, l.order_id, l.template_id, l.printed_by, l.channel, l.created_at, t.name AS template_name
				 FROM %i l
				 LEFT JOIN %i t ON t.id = l.template_id
				 ORDER BY l.id DESC
				 LIMIT %d OFFSET %d',
				$logs_table,
				$templates_table,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$items = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$user    = (int) $row['printed_by'] > 0 ? get_userdata( (int) $row['printed_by'] ) : false;
				$items[] = array(
					'id'            => (int) $row['id'],
					'order_id'      => (int) $row['order_id'],
					'template_id'   => (int) $row['template_id'],
					'template_name' => (string) ( $row['template_name'] ?? 'Deleted Template' ),
					'printed_by'    => $user ? $user->display_name : 'System',
					'channel'       => (string) $row['channel'],
					'created_at'    => (string) $row['created_at'],
				);
			}
		}

		return array(
			'items'    => $items,
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}
}
