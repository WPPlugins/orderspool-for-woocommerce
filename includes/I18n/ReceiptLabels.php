<?php
/**
 * Multilingual receipt and packing-slip field labels for PrintFlow Core.
 *
 * @package PrintFlow\I18n
 */

declare(strict_types=1);

namespace PrintFlow\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReceiptLabels {

	/**
	 * Supported receipt locales (plus 'auto' which follows WordPress site locale).
	 *
	 * @return array<string, string>
	 */
	public static function supported_locales(): array {
		return array(
			'auto' => __( 'Follow Site Language (Auto)', 'orderspool-for-woocommerce' ),
			'en'   => 'English (EN)',
			'de'   => 'Deutsch (DE)',
			'fr'   => 'Français (FR)',
			'es'   => 'Español (ES)',
			'it'   => 'Italiano (IT)',
			'nl'   => 'Nederlands (NL)',
			'pt'   => 'Português (PT)',
			'zh'   => '简体中文 (ZH)',
			'ja'   => '日本語 (JA)',
		);
	}

	/**
	 * Built-in dictionary for all supported languages.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function built_in_dictionaries(): array {
		return array(
			'en' => array(
				'order_label'         => 'Order',
				'status_label'        => 'Status',
				'date_label'          => 'Date',
				'shipping_label'      => 'Method',
				'payment_label'       => 'Payment',
				'customer_label'      => 'Customer',
				'email_label'         => 'Email',
				'customer_note_label' => 'NOTE',
				'item_label'          => 'Item',
				'qty_label'           => 'Qty',
				'price_label'         => 'Total',
				'unit_price_label'    => 'Unit',
				'sku_label'           => 'SKU',
				'subtotal_label'      => 'Subtotal',
				'shipping_cost_label' => 'Shipping',
				'tax_label'           => 'Tax',
				'discount_label'      => 'Discount',
				'total_label'         => 'TOTAL',
			),
			'de' => array(
				'order_label'         => 'Bestellung',
				'status_label'        => 'Status',
				'date_label'          => 'Datum',
				'shipping_label'      => 'Lieferart',
				'payment_label'       => 'Zahlung',
				'customer_label'      => 'Kunde',
				'email_label'         => 'E-Mail',
				'customer_note_label' => 'HINWEIS',
				'item_label'          => 'Artikel',
				'qty_label'           => 'Menge',
				'price_label'         => 'Summe',
				'unit_price_label'    => 'Einzelpreis',
				'sku_label'           => 'Art.-Nr.',
				'subtotal_label'      => 'Zwischensumme',
				'shipping_cost_label' => 'Versand',
				'tax_label'           => 'MwSt.',
				'discount_label'      => 'Rabatt',
				'total_label'         => 'GESAMT',
			),
			'fr' => array(
				'order_label'         => 'Commande',
				'status_label'        => 'Statut',
				'date_label'          => 'Date',
				'shipping_label'      => 'Livraison',
				'payment_label'       => 'Paiement',
				'customer_label'      => 'Client',
				'email_label'         => 'E-mail',
				'customer_note_label' => 'NOTE',
				'item_label'          => 'Article',
				'qty_label'           => 'Qté',
				'price_label'         => 'Total',
				'unit_price_label'    => 'Prix unit.',
				'sku_label'           => 'Réf.',
				'subtotal_label'      => 'Sous-total',
				'shipping_cost_label' => 'Expédition',
				'tax_label'           => 'TVA',
				'discount_label'      => 'Remise',
				'total_label'         => 'TOTAL',
			),
			'es' => array(
				'order_label'         => 'Pedido',
				'status_label'        => 'Estado',
				'date_label'          => 'Fecha',
				'shipping_label'      => 'Envío',
				'payment_label'       => 'Pago',
				'customer_label'      => 'Cliente',
				'email_label'         => 'Correo',
				'customer_note_label' => 'NOTA',
				'item_label'          => 'Artículo',
				'qty_label'           => 'Cant.',
				'price_label'         => 'Importe',
				'unit_price_label'    => 'P. unit.',
				'sku_label'           => 'SKU',
				'subtotal_label'      => 'Subtotal',
				'shipping_cost_label' => 'Envío',
				'tax_label'           => 'Impuestos',
				'discount_label'      => 'Descuento',
				'total_label'         => 'TOTAL',
			),
			'it' => array(
				'order_label'         => 'Ordine',
				'status_label'        => 'Stato',
				'date_label'          => 'Data',
				'shipping_label'      => 'Consegna',
				'payment_label'       => 'Pagamento',
				'customer_label'      => 'Cliente',
				'email_label'         => 'Email',
				'customer_note_label' => 'NOTA',
				'item_label'          => 'Articolo',
				'qty_label'           => 'Qtà',
				'price_label'         => 'Totale',
				'unit_price_label'    => 'Prezzo unit.',
				'sku_label'           => 'Cod.',
				'subtotal_label'      => 'Subtotale',
				'shipping_cost_label' => 'Spedizione',
				'tax_label'           => 'IVA',
				'discount_label'      => 'Sconto',
				'total_label'         => 'TOTALE',
			),
			'nl' => array(
				'order_label'         => 'Bestelling',
				'status_label'        => 'Status',
				'date_label'          => 'Datum',
				'shipping_label'      => 'Bezorging',
				'payment_label'       => 'Betaling',
				'customer_label'      => 'Klant',
				'email_label'         => 'E-mail',
				'customer_note_label' => 'OPMERKING',
				'item_label'          => 'Artikel',
				'qty_label'           => 'Aantal',
				'price_label'         => 'Totaal',
				'unit_price_label'    => 'Stuksprijs',
				'sku_label'           => 'SKU',
				'subtotal_label'      => 'Subtotaal',
				'shipping_cost_label' => 'Verzending',
				'tax_label'           => 'BTW',
				'discount_label'      => 'Korting',
				'total_label'         => 'TOTAAL',
			),
			'pt' => array(
				'order_label'         => 'Pedido',
				'status_label'        => 'Estado',
				'date_label'          => 'Data',
				'shipping_label'      => 'Entrega',
				'payment_label'       => 'Pagamento',
				'customer_label'      => 'Cliente',
				'email_label'         => 'E-mail',
				'customer_note_label' => 'NOTA',
				'item_label'          => 'Artigo',
				'qty_label'           => 'Qtd.',
				'price_label'         => 'Total',
				'unit_price_label'    => 'Preço unit.',
				'sku_label'           => 'SKU',
				'subtotal_label'      => 'Subtotal',
				'shipping_cost_label' => 'Envio',
				'tax_label'           => 'Imposto',
				'discount_label'      => 'Desconto',
				'total_label'         => 'TOTAL',
			),
			'zh' => array(
				'order_label'         => '订单号',
				'status_label'        => '状态',
				'date_label'          => '下单时间',
				'shipping_label'      => '配送方式',
				'payment_label'       => '支付方式',
				'customer_label'      => '顾客',
				'email_label'         => '邮箱',
				'customer_note_label' => '备注',
				'item_label'          => '商品',
				'qty_label'           => '数量',
				'price_label'         => '金额',
				'unit_price_label'    => '单价',
				'sku_label'           => 'SKU',
				'subtotal_label'      => '小计',
				'shipping_cost_label' => '运费',
				'tax_label'           => '税费',
				'discount_label'      => '优惠',
				'total_label'         => '合计',
			),
			'ja' => array(
				'order_label'         => '注文番号',
				'status_label'        => 'ステータス',
				'date_label'          => '注文日時',
				'shipping_label'      => '配送方法',
				'payment_label'       => '支払方法',
				'customer_label'      => 'お客様',
				'email_label'         => 'メール',
				'customer_note_label' => 'メモ',
				'item_label'          => '商品',
				'qty_label'           => '数量',
				'price_label'         => '金額',
				'unit_price_label'    => '単価',
				'sku_label'           => 'SKU',
				'subtotal_label'      => '小計',
				'shipping_cost_label' => '送料',
				'tax_label'           => '消費税',
				'discount_label'      => '割引',
				'total_label'         => '合計',
			),
		);
	}

	/**
	 * Normalize a configured locale value ('auto' resolves from WordPress locale).
	 */
	public static function resolve_locale( string $configured = 'auto' ): string {
		$clean = strtolower( str_replace( '-', '_', trim( $configured ) ) );
		if ( '' === $clean || 'auto' === $clean ) {
			$clean = strtolower( str_replace( '-', '_', function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale() ) );
		}

		$dicts = self::built_in_dictionaries();
		if ( isset( $dicts[ $clean ] ) ) {
			return $clean;
		}

		$short = explode( '_', $clean )[0] ?? 'en';
		return isset( $dicts[ $short ] ) ? $short : 'en';
	}

	/**
	 * Retrieve receipt field labels for a configured locale (extensible by PrintFlow Pro).
	 *
	 * @param string               $configured Configured template locale ('auto', 'en', 'de', etc.).
	 * @param array<string, mixed> $template   Optional template context.
	 * @return array<string, string>
	 */
	public static function for_locale( string $configured = 'auto', array $template = array() ): array {
		$resolved = self::resolve_locale( $configured );
		$dicts    = self::built_in_dictionaries();
		$labels   = $dicts[ $resolved ] ?? $dicts['en'];

		/**
		 * Filter printed receipt labels for a given locale and template.
		 * PrintFlow Pro hooks here to apply custom merchant label overrides.
		 *
		 * @param array<string, string> $labels   Label map.
		 * @param string                $resolved Resolved short locale code.
		 * @param array<string, mixed>  $template Hydrated template array.
		 */
		$filtered = apply_filters( 'printflow_receipt_labels', $labels, $resolved, $template );

		return is_array( $filtered ) ? array_merge( $labels, $filtered ) : $labels;
	}
}
