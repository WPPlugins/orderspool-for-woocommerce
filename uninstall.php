<?php
/**
 * Uninstall cleanup for PrintFlow for WooCommerce.
 * Removes core plugin options and custom tables when the plugin is explicitly deleted.
 *
 * @package PrintFlow
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Keep shared templates if PrintFlow Pro is still installed/active or user opted to retain data.
if ( defined( 'PRINTFLOW_PRO_VERSION' ) || get_option( 'printflow_keep_data_on_uninstall', false ) ) {
	return;
}

global $wpdb;

delete_option( 'printflow_db_version' );
delete_option( 'printflow_keep_data_on_uninstall' );

$printflow_templates_table = $wpdb->prefix . 'pf_templates';
$printflow_logs_table      = $wpdb->prefix . 'pf_print_logs';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $printflow_logs_table ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $printflow_templates_table ) );
