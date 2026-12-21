<?php
/**
 * Template model and repository for {prefix}pf_templates.
 *
 * @package PrintFlow\Models
 */

declare(strict_types=1);

namespace PrintFlow\Models;

use PrintFlow\I18n\ReceiptLabels;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Template {

	public const ALLOWED_DOC_TYPES   = array( 'receipt', 'kitchen', 'packing_slip' );
	public const ALLOWED_PAPER_SIZES = array( '80mm', '58mm', '4x6in' );

	/**
	 * Full table name with WordPress prefix.
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'pf_templates';
	}

	/**
	 * Build default JSON config for a given paper size and document type.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_config( string $paper_size = '80mm', string $doc_type = 'receipt' ): array {
		$width_mm = match ( $paper_size ) {
			'58mm'  => 58,
			'4x6in' => 102,
			default => 80,
		};

		$is_packing = ( 'packing_slip' === $doc_type );
		$is_kitchen = ( 'kitchen' === $doc_type );

		return array(
			'paper_width_mm'        => $width_mm,
			'margin_mm'             => $is_packing ? 4 : 2,
			'font_size_px'          => '58mm' === $paper_size ? 11 : ( $is_packing ? 13 : 12 ),
			'receipt_locale'        => 'auto',
			'logo_url'              => '',
			'show_store_name'       => true,
			'show_store_address'    => ! $is_kitchen,
			'show_order_number'     => true,
			'show_order_status'     => true,
			'show_order_date'       => true,
			'show_shipping_method'  => true,
			'show_payment_method'   => ! $is_packing && ! $is_kitchen,
			'show_customer_details' => true,
			'show_customer_email'   => false,
			'show_sku'              => $is_packing || ! $is_kitchen,
			'show_item_meta'        => true,
			'show_prices'           => ! $is_packing && ! $is_kitchen,
			'show_unit_price'       => false,
			'show_totals'           => ! $is_packing && ! $is_kitchen,
			'show_discount'         => true,
			'show_customer_note'    => true,
			'highlight_note'        => true,
			'show_barcode'          => $is_packing || ! $is_kitchen,
			'barcode_type'          => $is_packing ? 'code128' : 'qr',
			'header_text'           => $is_packing ? 'PACKING SLIP' : ( $is_kitchen ? 'KITCHEN TICKET' : '' ),
			'footer_text'           => $is_packing ? 'Please inspect all items upon delivery. Thank you for your order!' : 'Thank you for your business!',
			'custom_meta_fields'    => array(),
		);
	}

	/**
	 * Fetch all templates ordered by ID.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $table ),
			ARRAY_A
		);
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( self::class, 'hydrate' ), $rows );
	}

	/**
	 * Find a single template by ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function find( int $id ): ?array {
		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ),
			ARRAY_A
		);

		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Find the default template for a document type (falling back to the first template).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function find_default( string $doc_type = 'receipt' ): ?array {
		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE doc_type = %s ORDER BY is_default DESC, id ASC LIMIT 1',
				$table,
				$doc_type
			),
			ARRAY_A
		);

		if ( is_array( $row ) ) {
			return self::hydrate( $row );
		}

		$all = self::all();
		return $all[0] ?? null;
	}

	/**
	 * Update an existing template.
	 *
	 * @param int                  $id   Template ID.
	 * @param array<string, mixed> $data Input payload.
	 * @return array<string, mixed>|null
	 */
	public static function update( int $id, array $data ): ?array {
		global $wpdb;

		$existing = self::find( $id );
		if ( null === $existing ) {
			return null;
		}

		$name       = isset( $data['name'] ) ? sanitize_text_field( (string) $data['name'] ) : $existing['name'];
		$doc_type   = isset( $data['doc_type'] ) && in_array( $data['doc_type'], self::ALLOWED_DOC_TYPES, true )
			? (string) $data['doc_type']
			: $existing['doc_type'];
		$paper_size = isset( $data['paper_size'] ) && in_array( $data['paper_size'], self::ALLOWED_PAPER_SIZES, true )
			? (string) $data['paper_size']
			: $existing['paper_size'];

		$raw_existing_row = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( 'SELECT config_json FROM %i WHERE id = %d', self::table_name(), $id )
		);
		$raw_existing = json_decode( (string) $raw_existing_row, true );
		$raw_existing = is_array( $raw_existing ) ? $raw_existing : array();

		$incoming_config = is_array( $data['config'] ?? null ) ? $data['config'] : $existing['config'];
		$merged_config   = self::sanitize_config(
			$incoming_config,
			$paper_size,
			$doc_type
		);

		// Preserve stored non-core extension keys (e.g. from add-ons) when no extension filter is active.
		if ( ! has_filter( 'printflow_sanitize_template_config' ) ) {
			$core_keys       = self::default_config( $paper_size, $doc_type );
			$preserved_extra = array_diff_key( $raw_existing, $core_keys );
			if ( ! empty( $preserved_extra ) ) {
				$merged_config = array_merge( $merged_config, $preserved_extra );
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			self::table_name(),
			array(
				'name'        => '' !== $name ? $name : $existing['name'],
				'doc_type'    => $doc_type,
				'paper_size'  => $paper_size,
				'config_json' => wp_json_encode( $merged_config ),
				'updated_at'  => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		return self::find( $id );
	}

	/**
	 * Sanitize template configuration fields.
	 *
	 * @param array<string, mixed> $raw Raw input config.
	 * @return array<string, mixed>
	 */
	public static function sanitize_config( array $raw, string $paper_size = '80mm', string $doc_type = 'receipt' ): array {
		$defaults = self::default_config( $paper_size, $doc_type );
		$merged   = array_intersect_key( array_merge( $defaults, $raw ), $defaults );

		$bool_keys = array(
			'show_store_name',
			'show_store_address',
			'show_order_number',
			'show_order_status',
			'show_order_date',
			'show_shipping_method',
			'show_payment_method',
			'show_customer_details',
			'show_customer_email',
			'show_sku',
			'show_item_meta',
			'show_prices',
			'show_unit_price',
			'show_totals',
			'show_discount',
			'show_customer_note',
			'highlight_note',
			'show_barcode',
		);

		foreach ( $bool_keys as $key ) {
			$merged[ $key ] = rest_sanitize_boolean( $merged[ $key ] );
		}

		$merged['paper_width_mm'] = max( 48, min( 210, absint( $merged['paper_width_mm'] ) ) );
		$merged['margin_mm']      = max( 0, min( 20, absint( $merged['margin_mm'] ) ) );
		$merged['font_size_px']   = max( 9, min( 22, absint( $merged['font_size_px'] ) ) );
		$allowed_locales          = array_keys( ReceiptLabels::supported_locales() );
		$raw_locale               = strtolower( sanitize_key( (string) ( $merged['receipt_locale'] ?? 'auto' ) ) );
		$merged['receipt_locale'] = in_array( $raw_locale, $allowed_locales, true ) ? $raw_locale : 'auto';
		$merged['logo_url']       = esc_url_raw( (string) $merged['logo_url'] );
		$merged['barcode_type']   = in_array( $merged['barcode_type'], array( 'qr', 'code128' ), true )
			? (string) $merged['barcode_type']
			: 'qr';
		$merged['header_text']        = sanitize_text_field( (string) $merged['header_text'] );
		$merged['footer_text']        = sanitize_textarea_field( (string) $merged['footer_text'] );
		$merged['custom_meta_fields'] = self::sanitize_custom_meta_fields( $merged['custom_meta_fields'] ?? array() );

		/**
		 * Allow extensions to sanitize and persist additional template configuration keys.
		 *
		 * @param array<string, mixed> $merged     Core-sanitized config.
		 * @param array<string, mixed> $raw        Raw incoming config payload.
		 * @param string               $paper_size Paper size slug.
		 * @param string               $doc_type   Document type slug.
		 */
		$filtered = apply_filters( 'printflow_sanitize_template_config', $merged, $raw, $paper_size, $doc_type );

		return is_array( $filtered ) ? $filtered : $merged;
	}

	/**
	 * Sanitize custom Order Meta field mappings configured on a template.
	 *
	 * @param mixed $raw Raw custom_meta_fields input.
	 * @return array<int, array{key: string, label: string, position: string}>
	 */
	private static function sanitize_custom_meta_fields( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$allowed_positions = array( 'order_meta', 'customer', 'footer' );
		$clean             = array();

		foreach ( $raw as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$raw_key = trim( (string) ( $entry['key'] ?? '' ) );
			$key     = trim( (string) preg_replace( '/[^a-zA-Z0-9_\-. ]/', '', $raw_key ) );
			$key     = substr( $key, 0, 100 );
			if ( '' === $key ) {
				continue;
			}

			$raw_label = sanitize_text_field( (string) ( $entry['label'] ?? '' ) );
			$label     = function_exists( 'mb_substr' )
				? mb_substr( $raw_label, 0, 80, 'UTF-8' )
				: substr( $raw_label, 0, 80 );
			$position = (string) ( $entry['position'] ?? 'order_meta' );
			if ( ! in_array( $position, $allowed_positions, true ) ) {
				$position = 'order_meta';
			}

			$clean[] = array(
				'key'      => $key,
				'label'    => $label,
				'position' => $position,
			);

			if ( count( $clean ) >= 20 ) {
				break;
			}
		}

		return $clean;
	}

	/**
	 * Convert a DB row into a clean API-ready array.
	 *
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private static function hydrate( array $row ): array {
		$decoded = json_decode( (string) ( $row['config_json'] ?? '{}' ), true );
		$config  = self::sanitize_config(
			is_array( $decoded ) ? $decoded : array(),
			(string) $row['paper_size'],
			(string) $row['doc_type']
		);

		return array(
			'id'         => (int) $row['id'],
			'name'       => (string) $row['name'],
			'doc_type'   => (string) $row['doc_type'],
			'paper_size' => (string) $row['paper_size'],
			'is_default' => (bool) (int) $row['is_default'],
			'config'     => $config,
			'created_at' => (string) $row['created_at'],
			'updated_at' => (string) $row['updated_at'],
		);
	}
}
