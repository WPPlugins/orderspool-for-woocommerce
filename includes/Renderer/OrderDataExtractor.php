<?php
/**
 * HPOS-safe WooCommerce order data extractor shared by Free and Pro plugins.
 *
 * @package PrintFlow\Renderer
 */

declare(strict_types=1);

namespace PrintFlow\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class OrderDataExtractor {

	/**
	 * Extract normalized printable data from a WC_Order or order ID.
	 *
	 * @param int|\WC_Order $order_or_id Order ID or instance.
	 * @return array<string, mixed>|null
	 */
	public static function extract( $order_or_id ): ?array {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return null;
		}

		$order = $order_or_id instanceof \WC_Order ? $order_or_id : wc_get_order( absint( $order_or_id ) );
		if ( ! $order instanceof \WC_Order ) {
			return null;
		}

		$currency = $order->get_currency();
		$items    = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();
			$sku     = $product ? (string) $product->get_sku() : '';
			$qty     = max( 1, (int) $item->get_quantity() );
			$total   = (float) $item->get_total();
			$unit    = $qty > 0 ? $total / $qty : $total;

			$meta_list = array();
			foreach ( $item->get_formatted_meta_data( '_', true ) as $meta ) {
				$meta_list[] = array(
					'label' => wp_strip_all_tags( (string) $meta->display_key ),
					'value' => wp_strip_all_tags( (string) $meta->display_value ),
				);
			}

			$items[] = array(
				'name'       => (string) $item->get_name(),
				'sku'        => $sku,
				'quantity'   => $qty,
				'unit_price' => self::format_price( $unit, $currency ),
				'line_total' => self::format_price( $total, $currency ),
				'meta'       => $meta_list,
			);
		}

		$date_created   = $order->get_date_created();
		$shipping_name  = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		$billing_name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$shipping_phone = method_exists( $order, 'get_shipping_phone' ) ? (string) $order->get_shipping_phone() : '';
		$billing_phone  = (string) $order->get_billing_phone();
		$company        = (string) ( $order->get_shipping_company() ?: $order->get_billing_company() );

		$address_parts = array_filter(
			array(
				$order->get_shipping_address_1() ?: $order->get_billing_address_1(),
				$order->get_shipping_address_2() ?: $order->get_billing_address_2(),
				trim(
					implode(
						', ',
						array_filter(
							array(
								$order->get_shipping_city() ?: $order->get_billing_city(),
								$order->get_shipping_state() ?: $order->get_billing_state(),
								$order->get_shipping_postcode() ?: $order->get_billing_postcode(),
							)
						)
					)
				),
			)
		);

		$store_address_parts = array_filter(
			array(
				(string) get_option( 'woocommerce_store_address', '' ),
				(string) get_option( 'woocommerce_store_city', '' ),
				(string) get_option( 'woocommerce_store_postcode', '' ),
			)
		);

		$fees = array();
		foreach ( $order->get_fees() as $fee ) {
			if ( ! $fee instanceof \WC_Order_Item_Fee ) {
				continue;
			}
			$fee_total = (float) $fee->get_total();
			$fees[]    = array(
				'name'  => (string) $fee->get_name(),
				'total' => self::format_price( $fee_total, $currency ),
			);
		}

		$discount_raw = (float) $order->get_discount_total();

		$data = array(
			'id'              => $order->get_id(),
			'order_number'    => (string) $order->get_order_number(),
			'status'          => (string) wc_get_order_status_name( $order->get_status() ),
			'date_created'    => $date_created ? $date_created->date_i18n( 'Y-m-d H:i' ) : '',
			'payment_method'  => (string) $order->get_payment_method_title(),
			'shipping_method' => (string) ( $order->get_shipping_method() ?: 'Standard / Pickup' ),
			'store'           => array(
				'name'    => (string) get_bloginfo( 'name' ),
				'address' => implode( ', ', $store_address_parts ),
			),
			'customer'        => array(
				'name'    => '' !== $shipping_name ? $shipping_name : $billing_name,
				'company' => $company,
				'phone'   => '' !== $billing_phone ? $billing_phone : $shipping_phone,
				'email'   => (string) $order->get_billing_email(),
				'address' => implode( "\n", $address_parts ),
			),
			'customer_note'   => (string) $order->get_customer_note(),
			'order_meta'      => self::extract_order_meta( $order ),
			'items'           => $items,
			'totals'          => array(
				'subtotal'     => self::format_price( (float) $order->get_subtotal(), $currency ),
				'shipping'     => self::format_price( (float) $order->get_shipping_total(), $currency ),
				'tax'          => self::format_price( (float) $order->get_total_tax(), $currency ),
				'discount'     => self::format_price( $discount_raw, $currency ),
				'discount_raw' => $discount_raw,
				'fees'         => $fees,
				'total'        => self::format_price( (float) $order->get_total(), $currency ),
			),
			'printed_count'   => absint( $order->get_meta( '_pf_printed_count', true ) ),
			'last_printed_at' => (string) $order->get_meta( '_pf_last_printed_at', true ),
		);

		/**
		 * Filter normalized order payload before it is passed to HTML or thermal renderers.
		 * Third-party plugins can inject custom fields or computed order_meta values here.
		 *
		 * @param array<string, mixed> $data  Normalized order data.
		 * @param \WC_Order            $order WooCommerce order instance.
		 */
		$filtered = apply_filters( 'printflow_order_data', $data, $order );

		return is_array( $filtered ) ? $filtered : $data;
	}

	/**
	 * Discover safe, non-empty order meta keys from recent WooCommerce orders for admin autocomplete.
	 *
	 * @param int $order_limit Number of recent orders to inspect.
	 * @return array<int, array{key: string, sample_value: string}>
	 */
	public static function discover_meta_keys( int $order_limit = 20 ): array {
		$found = array();

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders(
				array(
					'limit'   => max( 1, min( 50, $order_limit ) ),
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => 'shop_order',
				)
			);

			foreach ( $orders as $order ) {
				if ( ! $order instanceof \WC_Order ) {
					continue;
				}
				foreach ( self::extract_order_meta( $order ) as $key => $val ) {
					if ( ! isset( $found[ $key ] ) && '' !== $val ) {
						$found[ $key ] = $val;
					}
				}
			}
		}

		ksort( $found );

		$list = array();
		foreach ( $found as $key => $sample_value ) {
			$list[] = array(
				'key'          => (string) $key,
				'sample_value' => (string) $sample_value,
			);
		}

		return $list;
	}

	/**
	 * Resolve configured custom order meta fields for a specific template position.
	 *
	 * @param array<string, mixed> $order    Normalized order payload.
	 * @param array<string, mixed> $cfg      Sanitized template config.
	 * @param string               $position Optional position filter ('order_meta', 'customer', 'footer').
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	public static function resolve_custom_meta_fields( array $order, array $cfg, string $position = '' ): array {
		$fields   = is_array( $cfg['custom_meta_fields'] ?? null ) ? $cfg['custom_meta_fields'] : array();
		$meta_map = is_array( $order['order_meta'] ?? null ) ? $order['order_meta'] : array();
		$resolved = array();

		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$key = trim( (string) ( $field['key'] ?? '' ) );
			if ( '' === $key ) {
				continue;
			}
			$field_pos = (string) ( $field['position'] ?? 'order_meta' );
			if ( '' !== $position && $field_pos !== $position ) {
				continue;
			}

			$value = '';
			if ( isset( $meta_map[ $key ] ) && '' !== trim( (string) $meta_map[ $key ] ) ) {
				$value = trim( (string) $meta_map[ $key ] );
			} elseif ( '_' !== substr( $key, 0, 1 ) && isset( $meta_map[ '_' . $key ] ) && '' !== trim( (string) $meta_map[ '_' . $key ] ) ) {
				$value = trim( (string) $meta_map[ '_' . $key ] );
			} elseif ( '_' === substr( $key, 0, 1 ) ) {
				$trimmed_key = ltrim( $key, '_' );
				if ( '' !== $trimmed_key && isset( $meta_map[ $trimmed_key ] ) && '' !== trim( (string) $meta_map[ $trimmed_key ] ) ) {
					$value = trim( (string) $meta_map[ $trimmed_key ] );
				}
			}

			if ( '' === $value ) {
				continue;
			}

			$label      = trim( (string) ( $field['label'] ?? '' ) );
			$resolved[] = array(
				'key'   => $key,
				'label' => '' !== $label ? $label : self::humanize_meta_key( $key ),
				'value' => $value,
			);
		}

		/**
		 * Filter resolved custom order meta entries for a receipt section.
		 *
		 * @param array<int, array{key: string, label: string, value: string}> $resolved Resolved rows.
		 * @param array<string, mixed>                                         $order    Normalized order payload.
		 * @param array<string, mixed>                                         $cfg      Template config.
		 * @param string                                                       $position Section position.
		 */
		$filtered = apply_filters( 'printflow_resolved_order_meta', $resolved, $order, $cfg, $position );

		return is_array( $filtered ) ? $filtered : $resolved;
	}

	/**
	 * Check whether an order totals array contains a non-zero discount.
	 *
	 * @param array<string, mixed> $totals Normalized totals payload.
	 */
	public static function has_nonzero_discount( array $totals ): bool {
		if ( isset( $totals['discount_raw'] ) ) {
			return abs( (float) $totals['discount_raw'] ) > 0.0001;
		}
		$formatted = trim( (string) ( $totals['discount'] ?? '' ) );
		return '' !== $formatted && 1 === preg_match( '/[1-9]/', $formatted );
	}

	/**
	 * Convert a raw meta key like `_delivery_time_slot` into a readable fallback label (`Delivery Time Slot`).
	 */
	public static function humanize_meta_key( string $key ): string {
		$clean = trim( preg_replace( '/[_-]+/', ' ', ltrim( $key, '_' ) ) ?? $key );
		return '' !== $clean ? ucwords( $clean ) : $key;
	}

	/**
	 * Extract safe, printable order-level meta key/value pairs (HPOS-safe).
	 * Supports both public meta keys (`delivery_time`) and third-party prefixed keys (`_billing_vat`, `_table_number`),
	 * while excluding sensitive payment/security metadata and internal WordPress/WooCommerce noise keys.
	 *
	 * @param \WC_Order $order WooCommerce order instance.
	 * @return array<string, string>
	 */
	private static function extract_order_meta( \WC_Order $order ): array {
		$meta_map = array();

		foreach ( $order->get_meta_data() as $meta ) {
			$data = $meta->get_data();
			$key  = isset( $data['key'] ) ? (string) $data['key'] : '';
			if ( '' === $key || self::is_excluded_meta_key( $key ) ) {
				continue;
			}

			$formatted = self::stringify_meta_value( $data['value'] ?? null );
			if ( '' === $formatted ) {
				continue;
			}

			if ( isset( $meta_map[ $key ] ) ) {
				if ( false === strpos( $meta_map[ $key ], $formatted ) ) {
					$meta_map[ $key ] .= ', ' . $formatted;
				}
			} else {
				$meta_map[ $key ] = $formatted;
			}
		}

		return $meta_map;
	}

	/**
	 * Determine whether an order meta key should be excluded as internal noise or sensitive payment data.
	 */
	private static function is_excluded_meta_key( string $key ): bool {
		$lower = strtolower( $key );

		$exact_excluded = array(
			'_order_key',
			'_cart_hash',
			'_customer_user',
			'_customer_ip_address',
			'_customer_user_agent',
			'_created_via',
			'_order_version',
			'_prices_include_tax',
			'_recorded_sales',
			'_recorded_coupon_usage_counts',
			'_new_order_email_sent',
			'_order_stock_reduced',
			'_download_permissions_granted',
			'_edit_lock',
			'_edit_last',
			'_wp_trash_meta_status',
			'_wp_trash_meta_time',
			'_transaction_id',
			'_payment_method',
			'_payment_method_title',
			'_order_currency',
			'_order_total',
			'_order_tax',
			'_order_shipping',
			'_order_shipping_tax',
			'_cart_discount',
			'_cart_discount_tax',
			'_billing_address_index',
			'_shipping_address_index',
			'_billing_first_name',
			'_billing_last_name',
			'_billing_company',
			'_billing_address_1',
			'_billing_address_2',
			'_billing_city',
			'_billing_state',
			'_billing_postcode',
			'_billing_country',
			'_billing_email',
			'_billing_phone',
			'_shipping_first_name',
			'_shipping_last_name',
			'_shipping_company',
			'_shipping_address_1',
			'_shipping_address_2',
			'_shipping_city',
			'_shipping_state',
			'_shipping_postcode',
			'_shipping_country',
			'_shipping_phone',
			'_date_completed',
			'_date_paid',
			'_completed_date',
			'_paid_date',
			'is_vat_exempt',
		);

		if ( in_array( $lower, $exact_excluded, true ) ) {
			return true;
		}

		$excluded_prefixes = array(
			'_pf_',
			'_wc_order_attribution_',
			'_stripe_',
			'_paypal_',
			'_ppcp_',
			'_wcpay_',
			'_square_',
			'_braintree_',
			'_klarna_',
			'_mollie_',
			'_adyen_',
			'_woocommerce_persistent_cart',
		);

		foreach ( $excluded_prefixes as $prefix ) {
			if ( 0 === strpos( $lower, $prefix ) ) {
				return true;
			}
		}

		$sensitive_fragments = array( 'secret', 'password', 'token', 'nonce', 'api_key', 'client_secret', 'payment_intent' );
		foreach ( $sensitive_fragments as $fragment ) {
			if ( false !== strpos( $lower, $fragment ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Convert scalar or simple array order meta values into a clean single-line string safe for receipts.
	 *
	 * @param mixed $value Raw meta value.
	 */
	private static function stringify_meta_value( $value ): string {
		if ( null === $value || is_bool( $value ) || is_object( $value ) ) {
			return '';
		}

		if ( is_scalar( $value ) ) {
			$text = trim( html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $text || strlen( $text ) > 500 ) {
				return '';
			}
			// Skip serialized PHP blobs or raw JSON payloads.
			if ( function_exists( 'is_serialized' ) && is_serialized( $text ) ) {
				return '';
			}
			if ( ( '{' === $text[0] || '[' === $text[0] ) && null !== json_decode( $text, true ) ) {
				return '';
			}
			return $text;
		}

		if ( is_array( $value ) ) {
			$parts = array();
			foreach ( $value as $v ) {
				if ( is_scalar( $v ) && ! is_bool( $v ) ) {
					$item = trim( html_entity_decode( wp_strip_all_tags( (string) $v ), ENT_QUOTES, 'UTF-8' ) );
					if ( '' !== $item ) {
						$parts[] = $item;
					}
				}
			}
			$joined = implode( ', ', $parts );
			return strlen( $joined ) <= 500 ? $joined : '';
		}

		return '';
	}

	/**
	 * Fetch up to $limit recent orders for live preview (with fallback sample if store is empty).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function sample_orders( int $limit = 5 ): array {
		$results = array();

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders(
				array(
					'limit'   => max( 1, min( 10, $limit ) ),
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => 'shop_order',
				)
			);

			foreach ( $orders as $order ) {
				$extracted = self::extract( $order );
				if ( null !== $extracted ) {
					$results[] = $extracted;
				}
			}
		}

		if ( empty( $results ) ) {
			$results[] = self::fallback_sample();
		}

		return $results;
	}

	/**
	 * Plain-text formatted currency string safe for both HTML and thermal text renderers.
	 */
	private static function format_price( float $amount, string $currency ): string {
		if ( function_exists( 'wc_price' ) ) {
			return html_entity_decode(
				wp_strip_all_tags( wc_price( $amount, array( 'currency' => $currency ) ) ),
				ENT_QUOTES,
				'UTF-8'
			);
		}
		return number_format( $amount, 2 );
	}

	/**
	 * Built-in fallback sample order when the store has no orders yet.
	 *
	 * @return array<string, mixed>
	 */
	private static function fallback_sample(): array {
		return array(
			'id'              => 1024,
			'order_number'    => '1024',
			'status'          => 'Processing',
			'date_created'    => gmdate( 'Y-m-d H:i' ),
			'payment_method'  => 'Credit Card (Stripe)',
			'shipping_method' => 'Local Delivery',
			'store'           => array(
				'name'    => (string) ( get_bloginfo( 'name' ) ?: 'OrderSpool Demo Store' ),
				'address' => '742 Evergreen Terrace, Austin, 78701',
			),
			'customer'        => array(
				'name'    => 'Emily Carter',
				'company' => 'Carter Bakery Co.',
				'phone'   => '+1 512-555-0142',
				'email'   => 'emily@example.com',
				'address' => "120 Congress Ave, Suite 400\nAustin, TX, 78701",
			),
			'customer_note'   => 'NO NUTS PLEASE! Ring side doorbell on arrival.',
			'order_meta'      => array(
				'delivery_time_slot' => '18:00 - 19:00',
				'table_number'       => 'Table 12',
				'_billing_vat'       => 'US-TAX-90421',
			),
			'items'           => array(
				array(
					'name'       => 'Artisan Sourdough Loaf (Large)',
					'sku'        => 'BAK-001',
					'quantity'   => 2,
					'unit_price' => '$9.50',
					'line_total' => '$19.00',
					'meta'       => array(
						array(
							'label' => 'Sliced',
							'value' => 'Yes (Thick)',
						),
					),
				),
				array(
					'name'       => 'Iced Oat Milk Matcha Latte',
					'sku'        => 'DRK-104',
					'quantity'   => 1,
					'unit_price' => '$6.25',
					'line_total' => '$6.25',
					'meta'       => array(),
				),
			),
			'totals'          => array(
				'subtotal'     => '$25.25',
				'shipping'     => '$4.00',
				'tax'          => '$2.08',
				'discount'     => '$2.00',
				'discount_raw' => 2.0,
				'fees'         => array(),
				'total'        => '$29.33',
			),
			'printed_count'   => 0,
			'last_printed_at' => '',
		);
	}
}
