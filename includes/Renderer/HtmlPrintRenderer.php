<?php
/**
 * Precision browser HTML+CSS print renderer for 80mm/58mm thermal receipts and 4x6 packing slips.
 * Outputs a clean standalone print document with exact @page dimensions and inline SVG barcodes.
 *
 * @package PrintFlow\Renderer
 */

declare(strict_types=1);

namespace PrintFlow\Renderer;

use PrintFlow\I18n\ReceiptLabels;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HtmlPrintRenderer {

	/**
	 * Render one or more orders into a standalone printable HTML document.
	 *
	 * @param array<int, array<string, mixed>> $orders      Normalized orders from OrderDataExtractor.
	 * @param array<string, mixed>             $template    Hydrated template from Template model.
	 * @param string                           $back_url    Return URL for the screen toolbar.
	 * @param bool                             $auto_print  Whether to invoke window.print() on load.
	 */
	public static function render(
		array $orders,
		array $template,
		string $back_url = '',
		bool $auto_print = true
	): string {
		$cfg           = is_array( $template['config'] ?? null ) ? $template['config'] : array();
		$paper_size    = (string) ( $template['paper_size'] ?? '80mm' );
		$width_mm      = max( 48, min( 210, (int) ( $cfg['paper_width_mm'] ?? 80 ) ) );
		$margin_mm     = max( 0, min( 20, (int) ( $cfg['margin_mm'] ?? 2 ) ) );
		$font_size_px  = max( 9, min( 22, (int) ( $cfg['font_size_px'] ?? 12 ) ) );
		$is_packing    = ( '4x6in' === $paper_size || 'packing_slip' === ( $template['doc_type'] ?? '' ) );
		$content_mm    = max( 40, $width_mm - ( $margin_mm * 2 ) );
		$page_size_css = '4x6in' === $paper_size ? '4in 6in' : sprintf( '%dmm auto', $width_mm );
		$doc_count     = count( $orders );
		$labels        = ReceiptLabels::for_locale( (string) ( $cfg['receipt_locale'] ?? 'auto' ), $template );
		$title         = sprintf(
			'%s (%d %s) - OrderSpool',
			(string) ( $template['name'] ?? 'Print' ),
			$doc_count,
			1 === $doc_count ? 'Order' : 'Orders'
		);

		ob_start();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $title ); ?></title>
	<style>
		@page {
			size: <?php echo esc_html( $page_size_css ); ?>;
			margin: <?php echo esc_html( (string) $margin_mm ); ?>mm;
		}

		* {
			box-sizing: border-box;
		}

		html, body {
			margin: 0;
			padding: 0;
			background: #e5e7eb;
			color: #111111;
			font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}

		.pf-toolbar {
			position: sticky;
			top: 0;
			z-index: 100;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			padding: 12px 20px;
			background: #1d2327;
			color: #ffffff;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
			font-size: 14px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
		}

		.pf-toolbar__meta {
			display: flex;
			align-items: center;
			gap: 12px;
		}

		.pf-toolbar__badge {
			background: #2271b1;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
		}

		.pf-toolbar__actions {
			display: flex;
			align-items: center;
			gap: 10px;
		}

		.pf-btn {
			display: inline-flex;
			align-items: center;
			padding: 7px 14px;
			border-radius: 5px;
			font-size: 13px;
			font-weight: 600;
			text-decoration: none;
			cursor: pointer;
			border: 1px solid transparent;
		}

		.pf-btn--primary {
			background: #2271b1;
			color: #ffffff;
		}

		.pf-btn--primary:hover {
			background: #135e96;
		}

		.pf-btn--ghost {
			background: transparent;
			color: #f0f0f1;
			border-color: #646970;
		}

		.pf-btn--ghost:hover {
			background: rgba(255, 255, 255, 0.1);
		}

		.pf-sheet-list {
			display: flex;
			flex-direction: column;
			align-items: center;
			gap: 20px;
			padding: 24px 12px 48px;
		}

		.pf-doc {
			background: #ffffff;
			width: <?php echo esc_html( (string) $width_mm ); ?>mm;
			<?php if ( $is_packing ) : ?>
			min-height: 152mm;
			<?php endif; ?>
			padding: <?php echo esc_html( (string) $margin_mm ); ?>mm;
			font-size: <?php echo esc_html( (string) $font_size_px ); ?>px;
			line-height: 1.4;
			box-shadow: 0 4px 16px rgba(0, 0, 0, 0.14);
			page-break-after: always;
			break-after: page;
			overflow-wrap: break-word;
		}

		.pf-doc:last-child {
			page-break-after: auto;
			break-after: auto;
		}

		.pf-logo {
			text-align: center;
			margin-bottom: 6px;
		}

		.pf-logo img {
			max-width: 70%;
			max-height: 56px;
			object-fit: contain;
		}

		.pf-banner {
			text-align: center;
			font-weight: 700;
			letter-spacing: 0.08em;
			border: 1.5px solid #000000;
			padding: 3px 6px;
			margin-bottom: 8px;
		}

		.pf-store-name {
			text-align: center;
			font-weight: 700;
			font-size: 1.2em;
		}

		.pf-store-addr {
			text-align: center;
			font-size: 0.9em;
			color: #222222;
		}

		.pf-divider {
			border: none;
			border-top: 1px dashed #000000;
			margin: 7px 0;
		}

		.pf-order-meta > div {
			margin: 1px 0;
		}

		.pf-customer {
			margin-top: 7px;
		}

		.pf-section-label {
			font-size: 0.82em;
			text-transform: uppercase;
			letter-spacing: 0.05em;
			color: #444444;
		}

		.pf-pre {
			white-space: pre-line;
		}

		.pf-note {
			margin-top: 8px;
			padding: 6px 7px;
			border: 1.5px solid #000000;
			font-size: 0.95em;
		}

		.pf-note--highlight {
			background: #000000;
			color: #ffffff;
		}

		.pf-items {
			width: 100%;
			border-collapse: collapse;
		}

		.pf-items th,
		.pf-items td {
			text-align: left;
			vertical-align: top;
			padding: 4px 0;
		}

		.pf-items thead th {
			border-bottom: 1px solid #000000;
			font-size: 0.9em;
		}

		.pf-num {
			text-align: right;
			white-space: nowrap;
			padding-left: 8px;
		}

		.pf-item-name {
			font-weight: 600;
		}

		.pf-item-sku,
		.pf-item-unit-price,
		.pf-item-meta {
			font-size: 0.85em;
			color: #333333;
		}

		.pf-custom-meta {
			margin-top: 6px;
		}

		.pf-custom-meta > div {
			margin: 1px 0;
		}

		.pf-totals > div {
			display: flex;
			justify-content: space-between;
			margin: 2px 0;
		}

		.pf-grand-total {
			font-weight: 700;
			font-size: 1.15em;
			margin-top: 4px;
			padding-top: 4px;
			border-top: 1.5px solid #000000;
		}

		.pf-barcode {
			text-align: center;
			margin-top: 10px;
		}

		.pf-barcode__svg {
			display: inline-block;
			max-width: 92%;
		}

		.pf-barcode__label {
			font-size: 0.85em;
			margin-top: 2px;
			letter-spacing: 0.06em;
		}

		.pf-footer {
			text-align: center;
			margin-top: 10px;
			font-size: 0.88em;
			white-space: pre-line;
		}

		@media print {
			html, body {
				background: #ffffff;
			}
			.pf-toolbar {
				display: none !important;
			}
			.pf-sheet-list {
				display: block;
				padding: 0;
				gap: 0;
			}
			.pf-doc {
				width: <?php echo esc_html( '4x6in' === $paper_size ? '100%' : $content_mm . 'mm' ); ?>;
				min-height: 0;
				padding: 0;
				margin: 0;
				box-shadow: none;
			}
		}
		<?php
		/**
		 * Allow extensions to append scoped CSS rules to the standalone print document stylesheet.
		 *
		 * @param string               $extra_css Additional CSS rules.
		 * @param array<string, mixed> $template  Hydrated template array.
		 */
		$extra_css = (string) apply_filters( 'printflow_print_document_css', '', $template );
		if ( '' !== $extra_css ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin CSS stripped of HTML tags.
			echo "\n" . wp_strip_all_tags( $extra_css ) . "\n";
		}
		?>
	</style>
</head>
<body>
	<div class="pf-toolbar">
		<div class="pf-toolbar__meta">
			<strong>OrderSpool</strong>
			<span><?php echo esc_html( (string) ( $template['name'] ?? 'Receipt' ) ); ?></span>
			<span class="pf-toolbar__badge">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of orders */
						_n( '%d Order', '%d Orders', $doc_count, 'orderspool-for-woocommerce' ),
						$doc_count
					)
				);
				?>
			</span>
			<span><?php echo esc_html( sprintf( '%s (%dmm)', $paper_size, $width_mm ) ); ?></span>
		</div>
		<div class="pf-toolbar__actions">
			<?php if ( '' !== $back_url ) : ?>
				<a class="pf-btn pf-btn--ghost" href="<?php echo esc_url( $back_url ); ?>">
					&larr; <?php esc_html_e( 'Back to Orders', 'orderspool-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
			<button type="button" class="pf-btn pf-btn--primary" onclick="window.print()">
				<?php esc_html_e( 'Print Now', 'orderspool-for-woocommerce' ); ?>
			</button>
		</div>
	</div>

	<main class="pf-sheet-list">
		<?php foreach ( $orders as $order ) : ?>
			<?php
			/**
			 * Allow extensions to render a custom `<article class="pf-doc">` HTML document.
			 * Return a non-empty HTML string to override the default core layout.
			 *
			 * @param string|null           $custom_html Custom document HTML or null.
			 * @param array<string, mixed>  $order       Normalized order payload.
			 * @param array<string, mixed>  $template    Hydrated template array.
			 * @param array<string, string> $labels      Localized receipt labels.
			 */
			$custom_html = apply_filters( 'printflow_render_document_html', null, $order, $template, $labels );
			if ( is_string( $custom_html ) && '' !== $custom_html ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by registered renderer extension.
				echo $custom_html;
			} else {
				self::render_single_document( $order, $cfg, $labels );
			}
			?>
		<?php endforeach; ?>
	</main>

	<?php if ( $auto_print ) : ?>
		<script>
			window.addEventListener('load', function () {
				setTimeout(function () {
					window.print();
				}, 250);
			});
		</script>
	<?php endif; ?>
</body>
</html>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render one receipt / packing slip container.
	 *
	 * @param array<string, mixed>  $order  Normalized order payload.
	 * @param array<string, mixed>  $cfg    Sanitized template config.
	 * @param array<string, string> $labels Localized receipt field labels.
	 */
	private static function render_single_document( array $order, array $cfg, array $labels ): void {
		$order_number = (string) ( $order['order_number'] ?? $order['id'] ?? '' );
		$barcode_type = (string) ( $cfg['barcode_type'] ?? 'qr' );
		?>
		<article class="pf-doc">
			<?php if ( ! empty( $cfg['logo_url'] ) ) : ?>
				<div class="pf-logo">
					<img src="<?php echo esc_url( (string) $cfg['logo_url'] ); ?>" alt="<?php esc_attr_e( 'Store Logo', 'orderspool-for-woocommerce' ); ?>">
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $cfg['header_text'] ) ) : ?>
				<div class="pf-banner"><?php echo esc_html( (string) $cfg['header_text'] ); ?></div>
			<?php endif; ?>

			<?php if ( ! empty( $cfg['show_store_name'] ) && ! empty( $order['store']['name'] ) ) : ?>
				<div class="pf-store-name"><?php echo esc_html( (string) $order['store']['name'] ); ?></div>
			<?php endif; ?>

			<?php if ( ! empty( $cfg['show_store_address'] ) && ! empty( $order['store']['address'] ) ) : ?>
				<div class="pf-store-addr"><?php echo esc_html( (string) $order['store']['address'] ); ?></div>
			<?php endif; ?>

			<hr class="pf-divider">

			<div class="pf-order-meta">
				<?php if ( ! empty( $cfg['show_order_number'] ) ) : ?>
					<div><strong><?php echo esc_html( sprintf( '%s #%s', $labels['order_label'], $order_number ) ); ?></strong></div>
				<?php endif; ?>
				<?php if ( ! empty( $cfg['show_order_status'] ) && ! empty( $order['status'] ) ) : ?>
					<div><?php echo esc_html( sprintf( '%s: %s', $labels['status_label'] ?? 'Status', (string) $order['status'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $cfg['show_order_date'] ) && ! empty( $order['date_created'] ) ) : ?>
					<div><?php echo esc_html( sprintf( '%s: %s', $labels['date_label'], (string) $order['date_created'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $cfg['show_shipping_method'] ) && ! empty( $order['shipping_method'] ) ) : ?>
					<div><?php echo esc_html( sprintf( '%s: %s', $labels['shipping_label'], (string) $order['shipping_method'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $cfg['show_payment_method'] ) && ! empty( $order['payment_method'] ) ) : ?>
					<div><?php echo esc_html( sprintf( '%s: %s', $labels['payment_label'] ?? 'Payment', (string) $order['payment_method'] ) ); ?></div>
				<?php endif; ?>
				<?php foreach ( OrderDataExtractor::resolve_custom_meta_fields( $order, $cfg, 'order_meta' ) as $meta_row ) : ?>
					<div>
						<strong><?php echo esc_html( $meta_row['label'] . ':' ); ?></strong>
						<?php echo esc_html( $meta_row['value'] ); ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php
			/**
			 * Fires right after the order metadata section in HTML print documents.
			 *
			 * @param array<string, mixed>  $order  Normalized order payload.
			 * @param array<string, mixed>  $cfg    Template config.
			 * @param array<string, string> $labels Localized labels.
			 */
			do_action( 'printflow_html_after_order_meta', $order, $cfg, $labels );

			$customer_meta = OrderDataExtractor::resolve_custom_meta_fields( $order, $cfg, 'customer' );
			?>

			<?php if ( ! empty( $cfg['show_customer_details'] ) ) : ?>
				<div class="pf-customer">
					<div class="pf-section-label"><?php echo esc_html( $labels['customer_label'] ); ?></div>
					<?php if ( ! empty( $order['customer']['name'] ) ) : ?>
						<div><strong><?php echo esc_html( (string) $order['customer']['name'] ); ?></strong></div>
					<?php endif; ?>
					<?php if ( ! empty( $order['customer']['company'] ) ) : ?>
						<div><?php echo esc_html( (string) $order['customer']['company'] ); ?></div>
					<?php endif; ?>
					<?php if ( ! empty( $order['customer']['phone'] ) ) : ?>
						<div><?php echo esc_html( (string) $order['customer']['phone'] ); ?></div>
					<?php endif; ?>
					<?php if ( ! empty( $cfg['show_customer_email'] ) && ! empty( $order['customer']['email'] ) ) : ?>
						<div><?php echo esc_html( (string) $order['customer']['email'] ); ?></div>
					<?php endif; ?>
					<?php if ( ! empty( $order['customer']['address'] ) ) : ?>
						<div class="pf-pre"><?php echo esc_html( (string) $order['customer']['address'] ); ?></div>
					<?php endif; ?>
					<?php foreach ( $customer_meta as $meta_row ) : ?>
						<div>
							<strong><?php echo esc_html( $meta_row['label'] . ':' ); ?></strong>
							<?php echo esc_html( $meta_row['value'] ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php elseif ( ! empty( $customer_meta ) ) : ?>
				<div class="pf-custom-meta">
					<?php foreach ( $customer_meta as $meta_row ) : ?>
						<div>
							<strong><?php echo esc_html( $meta_row['label'] . ':' ); ?></strong>
							<?php echo esc_html( $meta_row['value'] ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $cfg['show_customer_note'] ) && ! empty( $order['customer_note'] ) ) : ?>
				<div class="pf-note <?php echo ! empty( $cfg['highlight_note'] ) ? 'pf-note--highlight' : ''; ?>">
					<strong><?php echo esc_html( $labels['customer_note_label'] . ':' ); ?></strong>
					<?php echo esc_html( (string) $order['customer_note'] ); ?>
				</div>
			<?php endif; ?>

			<hr class="pf-divider">

			<table class="pf-items">
				<thead>
					<tr>
						<th><?php echo esc_html( $labels['item_label'] ); ?></th>
						<th class="pf-num"><?php echo esc_html( $labels['qty_label'] ); ?></th>
						<?php if ( ! empty( $cfg['show_prices'] ) ) : ?>
							<th class="pf-num"><?php echo esc_html( $labels['price_label'] ); ?></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( (array) ( $order['items'] ?? array() ) as $item ) : ?>
						<tr>
							<td>
								<div class="pf-item-name"><?php echo esc_html( (string) ( $item['name'] ?? '' ) ); ?></div>
								<?php if ( ! empty( $cfg['show_unit_price'] ) && ! empty( $item['unit_price'] ) ) : ?>
									<div class="pf-item-unit-price"><?php echo esc_html( sprintf( '%s: %s', $labels['unit_price_label'] ?? 'Unit', (string) $item['unit_price'] ) ); ?></div>
								<?php endif; ?>
								<?php if ( ! empty( $cfg['show_sku'] ) && ! empty( $item['sku'] ) ) : ?>
									<div class="pf-item-sku"><?php echo esc_html( sprintf( '%s: %s', $labels['sku_label'], (string) $item['sku'] ) ); ?></div>
								<?php endif; ?>
								<?php if ( ! empty( $cfg['show_item_meta'] ) && ! empty( $item['meta'] ) && is_array( $item['meta'] ) ) : ?>
									<?php foreach ( $item['meta'] as $meta ) : ?>
										<div class="pf-item-meta">
											<?php echo esc_html( sprintf( '%s: %s', (string) ( $meta['label'] ?? '' ), (string) ( $meta['value'] ?? '' ) ) ); ?>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</td>
							<td class="pf-num"><strong><?php echo esc_html( sprintf( 'x%d', (int) ( $item['quantity'] ?? 1 ) ) ); ?></strong></td>
							<?php if ( ! empty( $cfg['show_prices'] ) ) : ?>
								<td class="pf-num"><?php echo esc_html( (string) ( $item['line_total'] ?? '' ) ); ?></td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $cfg['show_totals'] ) && ! empty( $order['totals'] ) ) : ?>
				<hr class="pf-divider">
				<div class="pf-totals">
					<div>
						<span><?php echo esc_html( $labels['subtotal_label'] ); ?></span>
						<span><?php echo esc_html( (string) ( $order['totals']['subtotal'] ?? '' ) ); ?></span>
					</div>
					<div>
						<span><?php echo esc_html( $labels['shipping_cost_label'] ); ?></span>
						<span><?php echo esc_html( (string) ( $order['totals']['shipping'] ?? '' ) ); ?></span>
					</div>
					<div>
						<span><?php echo esc_html( $labels['tax_label'] ); ?></span>
						<span><?php echo esc_html( (string) ( $order['totals']['tax'] ?? '' ) ); ?></span>
					</div>
					<?php if ( ! empty( $cfg['show_discount'] ) && OrderDataExtractor::has_nonzero_discount( (array) $order['totals'] ) ) : ?>
						<div>
							<span><?php echo esc_html( $labels['discount_label'] ?? 'Discount' ); ?></span>
							<span><?php echo esc_html( '-' . ltrim( (string) ( $order['totals']['discount'] ?? '' ), '-' ) ); ?></span>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $order['totals']['fees'] ) && is_array( $order['totals']['fees'] ) ) : ?>
						<?php foreach ( $order['totals']['fees'] as $fee ) : ?>
							<div>
								<span><?php echo esc_html( (string) ( $fee['name'] ?? '' ) ); ?></span>
								<span><?php echo esc_html( (string) ( $fee['total'] ?? '' ) ); ?></span>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
					<div class="pf-grand-total">
						<span><?php echo esc_html( $labels['total_label'] ); ?></span>
						<span><?php echo esc_html( (string) ( $order['totals']['total'] ?? '' ) ); ?></span>
					</div>
				</div>
			<?php endif; ?>

			<?php
			$footer_meta = OrderDataExtractor::resolve_custom_meta_fields( $order, $cfg, 'footer' );
			if ( ! empty( $footer_meta ) ) :
				?>
				<hr class="pf-divider">
				<div class="pf-custom-meta">
					<?php foreach ( $footer_meta as $meta_row ) : ?>
						<div>
							<strong><?php echo esc_html( $meta_row['label'] . ':' ); ?></strong>
							<?php echo esc_html( $meta_row['value'] ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Fires before the barcode and footer text in HTML print documents.
			 *
			 * @param array<string, mixed>  $order  Normalized order payload.
			 * @param array<string, mixed>  $cfg    Template config.
			 * @param array<string, string> $labels Localized labels.
			 */
			do_action( 'printflow_html_before_footer', $order, $cfg, $labels );
			?>

			<?php if ( ! empty( $cfg['show_barcode'] ) && '' !== $order_number ) : ?>
				<div class="pf-barcode">
					<div class="pf-barcode__svg">
						<?php
						$svg = 'code128' === $barcode_type
							? BarcodeSvg::code128( $order_number, 42 )
							: BarcodeSvg::qr( 'ORDER-' . $order_number, 88 );
						echo wp_kses( $svg, self::allowed_svg_tags() );
						?>
					</div>
					<div class="pf-barcode__label"><?php echo esc_html( '#' . $order_number ); ?></div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $cfg['footer_text'] ) ) : ?>
				<div class="pf-footer"><?php echo esc_html( (string) $cfg['footer_text'] ); ?></div>
			<?php endif; ?>
		</article>
		<?php
	}

	/**
	 * Strict wp_kses whitelist for self-generated inline barcode/QR SVGs.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_svg_tags(): array {
		return array(
			'svg'  => array(
				'xmlns'               => true,
				'viewbox'             => true,
				'width'               => true,
				'height'              => true,
				'preserveaspectratio' => true,
				'role'                => true,
				'aria-label'          => true,
				'shape-rendering'     => true,
			),
			'g'    => array(
				'fill' => true,
			),
			'rect' => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'fill'   => true,
			),
		);
	}
}
