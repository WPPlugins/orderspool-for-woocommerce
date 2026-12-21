import { __, sprintf } from '@wordpress/i18n';
import type { CustomMetaField, CustomMetaPosition, PrintTemplate, SampleOrder } from '../types';

interface ReceiptPreviewProps {
	template: PrintTemplate;
	order: SampleOrder | null;
}

function humanizeMetaKey( key: string ): string {
	const cleaned = key.replace( /^_+/, '' ).replace( /[_-]+/g, ' ' ).trim();
	if ( ! cleaned ) {
		return key;
	}
	return cleaned.replace( /\b\w/g, ( ch ) => ch.toUpperCase() );
}

function resolvePreviewMetaRows(
	order: SampleOrder,
	fields: CustomMetaField[] | undefined,
	position: CustomMetaPosition
): Array<{ key: string; label: string; value: string; isPlaceholder: boolean }> {
	if ( ! Array.isArray( fields ) || fields.length === 0 ) {
		return [];
	}
	const metaMap = order.order_meta ?? {};
	const rows: Array<{ key: string; label: string; value: string; isPlaceholder: boolean }> = [];

	for ( const field of fields ) {
		const rawKey = ( field.key || '' ).trim();
		if ( ! rawKey || ( field.position || 'order_meta' ) !== position ) {
			continue;
		}
		const trimmed = rawKey.replace( /^_+/, '' );
		const value =
			metaMap[ rawKey ] ||
			( ! rawKey.startsWith( '_' ) ? metaMap[ `_${ rawKey }` ] : '' ) ||
			( rawKey.startsWith( '_' ) && trimmed ? metaMap[ trimmed ] : '' ) ||
			'';

		rows.push( {
			key: rawKey,
			label: ( field.label || '' ).trim() || humanizeMetaKey( rawKey ),
			value: value || `[${ rawKey }]`,
			isPlaceholder: ! value,
		} );
	}

	return rows;
}

function hasNonZeroDiscount( totals: SampleOrder[ 'totals' ] ): boolean {
	if ( typeof totals.discount_raw === 'number' ) {
		return Math.abs( totals.discount_raw ) > 0.0001;
	}
	return Boolean( totals.discount && /[1-9]/.test( totals.discount ) );
}

const CODE128_PATTERNS: string[] = [
	'212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312',
	'132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222',
	'123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
	'311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321',
	'232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
	'231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
	'313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321',
	'331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224',
	'111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
	'122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
	'111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112',
	'421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
	'114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412',
	'211214', '211232', '2331112',
];

function Code128Svg( { value }: { value: string } ) {
	const clean = value.replace( /[^\x20-\x7E]/g, '' ) || '0';
	const codes: number[] = [ 104 ];
	let checksum = 104;
	for ( let i = 0; i < clean.length; i++ ) {
		const v = clean.charCodeAt( i ) - 32;
		codes.push( v );
		checksum += v * ( i + 1 );
	}
	codes.push( checksum % 103, 106 );

	const bars: Array<{ x: number; w: number }> = [];
	let x = 8;
	for ( const code of codes ) {
		const pat = CODE128_PATTERNS[ code ] || '';
		for ( let j = 0; j < pat.length; j++ ) {
			const w = Number( pat[ j ] );
			if ( j % 2 === 0 ) {
				bars.push( { x, w } );
			}
			x += w;
		}
	}

	const totalW = x + 8;
	return (
		<svg
			viewBox={ `0 0 ${ totalW } 40` }
			width="88%"
			height="40"
			preserveAspectRatio="xMidYMid meet"
			shapeRendering="crispEdges"
			aria-label={ `Barcode ${ clean }` }
		>
			<rect width="100%" height="100%" fill="#fff" />
			<g fill="#000">
				{ bars.map( ( b, idx ) => (
					<rect key={ idx } x={ b.x } y={ 0 } width={ b.w } height={ 40 } />
				) ) }
			</g>
		</svg>
	);
}

function QrPreviewSvg( { value }: { value: string } ) {
	// Deterministic crisp 21x21 preview matrix (actual printed document uses full ISO/IEC 18004 QR from PHP).
	const size = 21;
	const cells: Array<{ r: number; c: number }> = [];
	const seed = value.split( '' ).reduce( ( acc, ch ) => acc + ch.charCodeAt( 0 ), 17 );

	const isFinder = ( r: number, c: number ) => {
		const inBox = ( r0: number, c0: number ) => {
			const dr = r - r0;
			const dc = c - c0;
			if ( dr < 0 || dr > 6 || dc < 0 || dc > 6 ) {
				return false;
			}
			return (
				dr === 0 ||
				dr === 6 ||
				dc === 0 ||
				dc === 6 ||
				( dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4 )
			);
		};
		return inBox( 0, 0 ) || inBox( 0, size - 7 ) || inBox( size - 7, 0 );
	};

	for ( let r = 0; r < size; r++ ) {
		for ( let c = 0; c < size; c++ ) {
			const inQuiet =
				( r === 7 && ( c <= 7 || c >= size - 8 ) ) ||
				( c === 7 && ( r <= 7 || r >= size - 8 ) ) ||
				( r === size - 8 && c <= 7 ) ||
				( c === size - 8 && r <= 7 );
			if ( inQuiet ) {
				continue;
			}
			if ( isFinder( r, c ) ) {
				cells.push( { r, c } );
			} else if (
				r > 7 ||
				c > 7
			) {
				if ( ( ( r * 13 + c * 7 + seed ) % 3 ) === 0 ) {
					cells.push( { r, c } );
				}
			}
		}
	}

	return (
		<svg
			viewBox={ `0 0 ${ size + 4 } ${ size + 4 }` }
			width="76"
			height="76"
			shapeRendering="crispEdges"
			aria-label={ `QR ${ value }` }
		>
			<rect width="100%" height="100%" fill="#fff" />
			<g fill="#000">
				{ cells.map( ( cell, idx ) => (
					<rect
						key={ idx }
						x={ cell.c + 2 }
						y={ cell.r + 2 }
						width={ 1 }
						height={ 1 }
					/>
				) ) }
			</g>
		</svg>
	);
}

export function ReceiptPreview( { template, order }: ReceiptPreviewProps ) {
	const cfg = template.config;
	const previewWidthPx = Math.round( cfg.paper_width_mm * 3.78 );
	const isPacking = template.doc_type === 'packing_slip';

	const allDicts = window.printflowAdmin?.receiptLabels ?? {};
	const resolvedLocale =
		! cfg.receipt_locale || cfg.receipt_locale === 'auto'
			? window.printflowAdmin?.resolvedSiteLocale || 'en'
			: cfg.receipt_locale;
	const lbl = allDicts[ resolvedLocale ] ??
		allDicts.en ?? {
			order_label: 'Order',
			status_label: 'Status',
			date_label: 'Date',
			shipping_label: 'Method',
			payment_label: 'Payment',
			customer_label: 'Customer',
			email_label: 'Email',
			customer_note_label: 'NOTE',
			item_label: 'Item',
			qty_label: 'Qty',
			price_label: 'Total',
			unit_price_label: 'Unit',
			sku_label: 'SKU',
			subtotal_label: 'Subtotal',
			shipping_cost_label: 'Shipping',
			tax_label: 'Tax',
			discount_label: 'Discount',
			total_label: 'TOTAL',
		};

	if ( ! order ) {
		return (
			<div className="pf-preview-empty">
				{ __( 'Loading sample order preview…', 'orderspool-for-woocommerce' ) }
			</div>
		);
	}

	const orderMetaRows = resolvePreviewMetaRows( order, cfg.custom_meta_fields, 'order_meta' );
	const customerMetaRows = resolvePreviewMetaRows( order, cfg.custom_meta_fields, 'customer' );
	const footerMetaRows = resolvePreviewMetaRows( order, cfg.custom_meta_fields, 'footer' );

	return (
		<div className="pf-preview-stage">
			<div className="pf-preview-meta">
				<span>
					{ __( 'Paper:', 'orderspool-for-woocommerce' ) }{ ' ' }
					<strong>{ template.paper_size }</strong> ({ cfg.paper_width_mm }mm ·{ ' ' }
					{ resolvedLocale.toUpperCase() })
				</span>
				<span>
					{ sprintf(
						/* translators: %s: Order number. */
						__( 'Preview Order #%s', 'orderspool-for-woocommerce' ),
						order.order_number
					) }
				</span>
			</div>

			<div
				className={ `pf-paper ${ isPacking ? 'pf-paper--packing' : 'pf-paper--thermal' }` }
				style={ {
					width: `${ previewWidthPx }px`,
					padding: `${ Math.max( 8, cfg.margin_mm * 3.78 ) }px`,
					fontSize: `${ cfg.font_size_px }px`,
				} }
			>
				{ cfg.logo_url && (
					<div className="pf-paper__logo">
						<img src={ cfg.logo_url } alt={ __( 'Store logo', 'orderspool-for-woocommerce' ) } />
					</div>
				) }

				{ cfg.header_text && (
					<div className="pf-paper__banner">{ cfg.header_text }</div>
				) }

				{ cfg.show_store_name && (
					<div className="pf-paper__store-name">{ order.store.name }</div>
				) }

				{ cfg.show_store_address && order.store.address && (
					<div className="pf-paper__store-addr">{ order.store.address }</div>
				) }

				<hr className="pf-paper__divider" />

				<div className="pf-paper__order-meta">
					{ cfg.show_order_number && (
						<div>
							<strong>
								{ lbl.order_label } #{ order.order_number }
							</strong>
						</div>
					) }
					{ cfg.show_order_status && order.status && (
						<div>
							{ lbl.status_label || 'Status' }: { order.status }
						</div>
					) }
					{ cfg.show_order_date && (
						<div>
							{ lbl.date_label }: { order.date_created }
						</div>
					) }
					{ cfg.show_shipping_method && (
						<div>
							{ lbl.shipping_label }: { order.shipping_method }
						</div>
					) }
					{ cfg.show_payment_method && order.payment_method && (
						<div>
							{ lbl.payment_label || 'Payment' }: { order.payment_method }
						</div>
					) }
					{ orderMetaRows.map( ( row, idx ) => (
						<div key={ `${ row.key }-${ idx }` }>
							<strong>{ row.label }:</strong>{ ' ' }
							<span className={ row.isPlaceholder ? 'pf-meta-placeholder' : undefined }>
								{ row.value }
							</span>
						</div>
					) ) }
				</div>

				{ cfg.show_customer_details ? (
					<div className="pf-paper__customer">
						<div className="pf-paper__section-title">{ lbl.customer_label }</div>
						<div>
							<strong>{ order.customer.name }</strong>
						</div>
						{ order.customer.company && <div>{ order.customer.company }</div> }
						{ order.customer.phone && <div>{ order.customer.phone }</div> }
						{ cfg.show_customer_email && order.customer.email && (
							<div>{ order.customer.email }</div>
						) }
						{ order.customer.address && (
							<div className="pf-paper__pre">{ order.customer.address }</div>
						) }
						{ customerMetaRows.map( ( row, idx ) => (
							<div key={ `${ row.key }-${ idx }` }>
								<strong>{ row.label }:</strong>{ ' ' }
								<span className={ row.isPlaceholder ? 'pf-meta-placeholder' : undefined }>
									{ row.value }
								</span>
							</div>
						) ) }
					</div>
				) : (
					customerMetaRows.length > 0 && (
						<div className="pf-paper__custom-meta">
							{ customerMetaRows.map( ( row, idx ) => (
								<div key={ `${ row.key }-${ idx }` }>
									<strong>{ row.label }:</strong>{ ' ' }
									<span className={ row.isPlaceholder ? 'pf-meta-placeholder' : undefined }>
										{ row.value }
									</span>
								</div>
							) ) }
						</div>
					)
				) }

				{ cfg.show_customer_note && order.customer_note && (
					<div
						className={ `pf-paper__note ${
							cfg.highlight_note ? 'pf-paper__note--highlight' : ''
						}` }
					>
						<strong>{ lbl.customer_note_label }:</strong> { order.customer_note }
					</div>
				) }

				<hr className="pf-paper__divider" />

				<table className="pf-paper__items">
					<thead>
						<tr>
							<th>{ lbl.item_label }</th>
							<th className="pf-num">{ lbl.qty_label }</th>
							{ cfg.show_prices && <th className="pf-num">{ lbl.price_label }</th> }
						</tr>
					</thead>
					<tbody>
						{ order.items.map( ( item, idx ) => (
							<tr key={ idx }>
								<td>
									<div className="pf-item-name">{ item.name }</div>
									{ cfg.show_unit_price && item.unit_price && (
										<div className="pf-item-unit-price">
											{ lbl.unit_price_label || 'Unit' }: { item.unit_price }
										</div>
									) }
									{ cfg.show_sku && item.sku && (
										<div className="pf-item-sku">
											{ lbl.sku_label }: { item.sku }
										</div>
									) }
									{ cfg.show_item_meta &&
										item.meta.map( ( m, mIdx ) => (
											<div key={ mIdx } className="pf-item-meta">
												{ m.label }: { m.value }
											</div>
										) ) }
								</td>
								<td className="pf-num">
									<strong>x{ item.quantity }</strong>
								</td>
								{ cfg.show_prices && (
									<td className="pf-num">{ item.line_total }</td>
								) }
							</tr>
						) ) }
					</tbody>
				</table>

				{ cfg.show_totals && (
					<>
						<hr className="pf-paper__divider" />
						<div className="pf-paper__totals">
							<div>
								<span>{ lbl.subtotal_label }</span>
								<span>{ order.totals.subtotal }</span>
							</div>
							<div>
								<span>{ lbl.shipping_cost_label }</span>
								<span>{ order.totals.shipping }</span>
							</div>
							<div>
								<span>{ lbl.tax_label }</span>
								<span>{ order.totals.tax }</span>
							</div>
							{ cfg.show_discount && hasNonZeroDiscount( order.totals ) && (
								<div>
									<span>{ lbl.discount_label || 'Discount' }</span>
									<span>-{ order.totals.discount.replace( /^-/, '' ) }</span>
								</div>
							) }
							{ Array.isArray( order.totals.fees ) &&
								order.totals.fees.map( ( fee, fIdx ) => (
									<div key={ fIdx }>
										<span>{ fee.name }</span>
										<span>{ fee.total }</span>
									</div>
								) ) }
							<div className="pf-paper__grand-total">
								<span>{ lbl.total_label }</span>
								<span>{ order.totals.total }</span>
							</div>
						</div>
					</>
				) }

				{ footerMetaRows.length > 0 && (
					<>
						<hr className="pf-paper__divider" />
						<div className="pf-paper__custom-meta">
							{ footerMetaRows.map( ( row, idx ) => (
								<div key={ `${ row.key }-${ idx }` }>
									<strong>{ row.label }:</strong>{ ' ' }
									<span className={ row.isPlaceholder ? 'pf-meta-placeholder' : undefined }>
										{ row.value }
									</span>
								</div>
							) ) }
						</div>
					</>
				) }

				{ cfg.show_barcode && (
					<div className="pf-paper__barcode">
						{ cfg.barcode_type === 'code128' ? (
							<Code128Svg value={ order.order_number } />
						) : (
							<QrPreviewSvg value={ `ORDER-${ order.order_number }` } />
						) }
						<div className="pf-barcode-label">#{ order.order_number }</div>
					</div>
				) }

				{ cfg.footer_text && (
					<div className="pf-paper__footer">{ cfg.footer_text }</div>
				) }
			</div>
		</div>
	);
}
