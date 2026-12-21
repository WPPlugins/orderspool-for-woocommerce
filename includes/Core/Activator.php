<?php
/**
 * Plugin activation, database schema installation, and default templates seeding.
 *
 * @package PrintFlow\Core
 */

declare(strict_types=1);

namespace PrintFlow\Core;

use PrintFlow\Models\PrintLog;
use PrintFlow\Models\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Activator {

	public const DB_VERSION_OPTION = 'printflow_db_version';

	/**
	 * Run on plugin activation.
	 */
	public static function activate(): void {
		self::create_tables();
		self::seed_default_templates();
		update_option( self::DB_VERSION_OPTION, PRINTFLOW_DB_VERSION );
	}

	/**
	 * Run database migration if plugin DB version has changed.
	 */
	public static function maybe_upgrade(): void {
		$installed_version = (string) get_option( self::DB_VERSION_OPTION, '' );
		if ( $installed_version !== PRINTFLOW_DB_VERSION ) {
			self::activate();
		}
	}

	/**
	 * Create Free core tables using WordPress dbDelta().
	 */
	private static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$templates_table = Template::table_name();
		$logs_table      = PrintLog::table_name();

		$sql_templates = "CREATE TABLE {$templates_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(120) NOT NULL,
			doc_type VARCHAR(32) NOT NULL DEFAULT 'receipt',
			paper_size VARCHAR(32) NOT NULL DEFAULT '80mm',
			config_json LONGTEXT NOT NULL,
			is_default TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_doc_type_default (doc_type, is_default)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$logs_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT UNSIGNED NOT NULL,
			template_id BIGINT UNSIGNED NOT NULL,
			printed_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			channel VARCHAR(32) NOT NULL DEFAULT 'browser_single',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_order_id (order_id),
			KEY idx_created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_templates );
		dbDelta( $sql_logs );
	}

	/**
	 * Seed 3 standard built-in templates if the templates table is empty.
	 */
	private static function seed_default_templates(): void {
		global $wpdb;

		$table = Template::table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );

		if ( $count > 0 ) {
			return;
		}

		$now      = current_time( 'mysql', true );
		$defaults = array(
			array(
				'name'       => '80mm Thermal Receipt',
				'doc_type'   => 'receipt',
				'paper_size' => '80mm',
				'is_default' => 1,
				'config'     => Template::default_config( '80mm', 'receipt' ),
			),
			array(
				'name'       => '58mm Compact Receipt',
				'doc_type'   => 'kitchen',
				'paper_size' => '58mm',
				'is_default' => 1,
				'config'     => Template::default_config( '58mm', 'kitchen' ),
			),
			array(
				'name'       => '4x6 Thermal Packing Slip',
				'doc_type'   => 'packing_slip',
				'paper_size' => '4x6in',
				'is_default' => 1,
				'config'     => Template::default_config( '4x6in', 'packing_slip' ),
			),
		);

		foreach ( $defaults as $tpl ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$table,
				array(
					'name'        => $tpl['name'],
					'doc_type'    => $tpl['doc_type'],
					'paper_size'  => $tpl['paper_size'],
					'config_json' => wp_json_encode( $tpl['config'] ),
					'is_default'  => $tpl['is_default'],
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
			);
		}
	}
}
