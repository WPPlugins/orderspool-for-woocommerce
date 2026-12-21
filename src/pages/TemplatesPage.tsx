import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { fetchOrderMetaKeys, fetchSampleOrders, fetchTemplates, updateTemplate } from '../api/client';
import { ReceiptPreview } from '../components/ReceiptPreview';
import type {
	CustomMetaField,
	CustomMetaPosition,
	DiscoveredMetaKey,
	PrintTemplate,
	SampleOrder,
	TemplateConfig,
} from '../types';

function humanizeMetaKey( key: string ): string {
	const cleaned = key.replace( /^_+/, '' ).replace( /[_-]+/g, ' ' ).trim();
	if ( ! cleaned ) {
		return key;
	}
	return cleaned.replace( /\b\w/g, ( ch ) => ch.toUpperCase() );
}

export function TemplatesPage() {
	const [ templates, setTemplates ] = useState<PrintTemplate[]>( [] );
	const [ selectedId, setSelectedId ] = useState<number | null>( null );
	const [ orders, setOrders ] = useState<SampleOrder[]>( [] );
	const [ discoveredMetaKeys, setDiscoveredMetaKeys ] = useState<DiscoveredMetaKey[]>( [] );
	const [ sampleIdx, setSampleIdx ] = useState( 0 );
	const [ loading, setLoading ] = useState( true );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState<string | null>( null );

	const supportedLocales = window.printflowAdmin?.supportedLocales ?? {
		auto: __( 'Follow Site Language (Auto)', 'orderspool-for-woocommerce' ),
		en: 'English (EN)',
	};

	useEffect( () => {
		let cancelled = false;
		Promise.all( [
			fetchTemplates(),
			fetchSampleOrders(),
			fetchOrderMetaKeys().catch( () => [] as DiscoveredMetaKey[] ),
		] )
			.then( ( [ tplList, sampleList, metaKeys ] ) => {
				if ( cancelled ) {
					return;
				}
				setTemplates( tplList );
				setSelectedId( tplList[ 0 ]?.id ?? null );
				setOrders( sampleList );
				setDiscoveredMetaKeys( metaKeys );
			} )
			.catch( ( err ) => {
				if ( ! cancelled ) {
					setNotice(
						sprintf(
							/* translators: %s: Error message. */
							__( 'Error loading data: %s', 'orderspool-for-woocommerce' ),
							err?.message || __( 'Unknown error', 'orderspool-for-woocommerce' )
						)
					);
				}
			} )
			.finally( () => {
				if ( ! cancelled ) {
					setLoading( false );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [] );

	const activeTemplate = templates.find( ( t ) => t.id === selectedId ) ?? null;
	const activeOrder = orders[ sampleIdx ] ?? orders[ 0 ] ?? null;

	const updateField = <K extends keyof TemplateConfig>(
		key: K,
		value: TemplateConfig[ K ]
	) => {
		if ( ! activeTemplate ) {
			return;
		}
		setTemplates( ( prev ) =>
			prev.map( ( tpl ) =>
				tpl.id === activeTemplate.id
					? { ...tpl, config: { ...tpl.config, [ key ]: value } }
					: tpl
			)
		);
	};

	const customMetaFields: CustomMetaField[] = Array.isArray( activeTemplate?.config.custom_meta_fields )
		? activeTemplate.config.custom_meta_fields
		: [];

	const addMetaField = ( presetKey = '', presetLabel = '' ) => {
		if ( customMetaFields.length >= 20 ) {
			return;
		}
		updateField( 'custom_meta_fields', [
			...customMetaFields,
			{
				key: presetKey,
				label: presetLabel,
				position: 'order_meta',
			},
		] );
	};

	const updateMetaField = (
		index: number,
		patch: Partial<CustomMetaField>
	) => {
		updateField(
			'custom_meta_fields',
			customMetaFields.map( ( item, idx ) => ( idx === index ? { ...item, ...patch } : item ) )
		);
	};

	const removeMetaField = ( index: number ) => {
		updateField(
			'custom_meta_fields',
			customMetaFields.filter( ( _, idx ) => idx !== index )
		);
	};

	const availableSuggestions: DiscoveredMetaKey[] = ( () => {
		const map = new Map<string, string>();
		for ( const item of discoveredMetaKeys ) {
			if ( item.key && ! map.has( item.key ) ) {
				map.set( item.key, item.sample_value );
			}
		}
		if ( activeOrder?.order_meta ) {
			for ( const [ k, v ] of Object.entries( activeOrder.order_meta ) ) {
				if ( k && ! map.has( k ) ) {
					map.set( k, v );
				}
			}
		}
		return Array.from( map.entries() ).map( ( [ key, sample_value ] ) => ( {
			key,
			sample_value,
		} ) );
	} )();

	const configuredKeys = new Set( customMetaFields.map( ( f ) => f.key.trim() ) );
	const quickAddSuggestions = availableSuggestions.filter(
		( item ) => ! configuredKeys.has( item.key )
	);

	const handleSave = async () => {
		if ( ! activeTemplate ) {
			return;
		}
		setSaving( true );
		setNotice( null );
		try {
			const updated = await updateTemplate( activeTemplate.id, {
				name: activeTemplate.name,
				doc_type: activeTemplate.doc_type,
				paper_size: activeTemplate.paper_size,
				config: activeTemplate.config,
			} );
			setTemplates( ( prev ) =>
				prev.map( ( t ) => ( t.id === updated.id ? updated : t ) )
			);
			setNotice( __( 'Template saved.', 'orderspool-for-woocommerce' ) );
		} catch ( err: unknown ) {
			const msg = err instanceof Error ? err.message : __( 'Save failed', 'orderspool-for-woocommerce' );
			setNotice(
				sprintf(
					/* translators: %s: Error message. */
					__( 'Error: %s', 'orderspool-for-woocommerce' ),
					msg
				)
			);
		} finally {
			setSaving( false );
		}
	};

	if ( loading ) {
		return <div className="pf-card">{ __( 'Loading templates…', 'orderspool-for-woocommerce' ) }</div>;
	}

	if ( ! activeTemplate ) {
		return (
			<div className="pf-card">
				{ __( 'No templates found. Please reactivate the plugin.', 'orderspool-for-woocommerce' ) }
			</div>
		);
	}

	const cfg = activeTemplate.config;

	return (
		<div className="pf-editor-layout">
			<div className="pf-editor-controls pf-card">
				<div className="pf-toolbar">
					<div className="pf-template-pills">
						{ templates.map( ( tpl ) => (
							<button
								key={ tpl.id }
								type="button"
								className={ `pf-pill ${
									tpl.id === activeTemplate.id ? 'pf-pill--active' : ''
								}` }
								onClick={ () => {
									setSelectedId( tpl.id );
									setNotice( null );
								} }
							>
								{ tpl.name }
							</button>
						) ) }
					</div>
				</div>

				<div className="pf-section">
					<h3>{ __( 'Paper, Typography & Language', 'orderspool-for-woocommerce' ) }</h3>
					<div className="pf-grid-3">
						<label>
							<span>{ __( 'Width (mm)', 'orderspool-for-woocommerce' ) }</span>
							<input
								type="number"
								min={ 48 }
								max={ 210 }
								value={ cfg.paper_width_mm }
								onChange={ ( e ) =>
									updateField( 'paper_width_mm', Number( e.target.value ) || 80 )
								}
							/>
						</label>
						<label>
							<span>{ __( 'Margin (mm)', 'orderspool-for-woocommerce' ) }</span>
							<input
								type="number"
								min={ 0 }
								max={ 20 }
								value={ cfg.margin_mm }
								onChange={ ( e ) =>
									updateField( 'margin_mm', Number( e.target.value ) || 0 )
								}
							/>
						</label>
						<label>
							<span>{ __( 'Font Size (px)', 'orderspool-for-woocommerce' ) }</span>
							<input
								type="number"
								min={ 9 }
								max={ 22 }
								value={ cfg.font_size_px }
								onChange={ ( e ) =>
									updateField( 'font_size_px', Number( e.target.value ) || 12 )
								}
							/>
						</label>
					</div>

					<label className="pf-field" style={ { marginTop: 12 } }>
						<span>{ __( 'Receipt / Slip Language', 'orderspool-for-woocommerce' ) }</span>
						<select
							value={ cfg.receipt_locale || 'auto' }
							onChange={ ( e ) => updateField( 'receipt_locale', e.target.value ) }
						>
							{ Object.entries( supportedLocales ).map( ( [ code, label ] ) => (
								<option key={ code } value={ code }>
									{ label }
								</option>
							) ) }
						</select>
					</label>
				</div>

				<div className="pf-section">
					<h3>{ __( 'Visible Fields', 'orderspool-for-woocommerce' ) }</h3>
					<div className="pf-toggle-grid">
						{(
							[
								[ 'show_store_name', __( 'Store Name', 'orderspool-for-woocommerce' ) ],
								[ 'show_store_address', __( 'Store Address', 'orderspool-for-woocommerce' ) ],
								[ 'show_order_number', __( 'Order Number', 'orderspool-for-woocommerce' ) ],
								[ 'show_order_status', __( 'Order Status', 'orderspool-for-woocommerce' ) ],
								[ 'show_order_date', __( 'Order Date', 'orderspool-for-woocommerce' ) ],
								[ 'show_shipping_method', __( 'Shipping / Pickup Method', 'orderspool-for-woocommerce' ) ],
								[ 'show_payment_method', __( 'Payment Method', 'orderspool-for-woocommerce' ) ],
								[ 'show_customer_details', __( 'Customer Details', 'orderspool-for-woocommerce' ) ],
								[ 'show_customer_email', __( 'Customer Email', 'orderspool-for-woocommerce' ) ],
								[ 'show_sku', __( 'Product SKU', 'orderspool-for-woocommerce' ) ],
								[ 'show_item_meta', __( 'Variation / Item Meta', 'orderspool-for-woocommerce' ) ],
								[ 'show_prices', __( 'Line Prices', 'orderspool-for-woocommerce' ) ],
								[ 'show_unit_price', __( 'Item Unit Price', 'orderspool-for-woocommerce' ) ],
								[ 'show_totals', __( 'Order Totals', 'orderspool-for-woocommerce' ) ],
								[ 'show_discount', __( 'Order Discount', 'orderspool-for-woocommerce' ) ],
								[ 'show_customer_note', __( 'Customer Note', 'orderspool-for-woocommerce' ) ],
								[ 'highlight_note', __( 'Highlight Note Box', 'orderspool-for-woocommerce' ) ],
								[ 'show_barcode', __( 'Order Barcode / QR', 'orderspool-for-woocommerce' ) ],
							] as Array<[ keyof TemplateConfig, string ]>
						).map( ( [ key, label ] ) => (
							<label key={ key } className="pf-checkbox">
								<input
									type="checkbox"
									checked={ Boolean( cfg[ key ] ) }
									onChange={ ( e ) =>
										updateField( key, e.target.checked as never )
									}
								/>
								<span>{ label }</span>
							</label>
						) ) }
					</div>
				</div>

				<div className="pf-section">
					<div className="pf-section-header">
						<h3>{ __( 'Custom Order Meta (Third-Party Plugins)', 'orderspool-for-woocommerce' ) }</h3>
						<button
							type="button"
							className="button button-small"
							disabled={ customMetaFields.length >= 20 }
							onClick={ () => addMetaField() }
						>
							+ { __( 'Add Field', 'orderspool-for-woocommerce' ) }
						</button>
					</div>
					<p className="pf-help">
						{ __(
							'Print order-level custom fields from delivery time slot, table number, VAT/ABN, or checkout field plugins. Empty fields are automatically skipped on print.',
							'orderspool-for-woocommerce'
						) }
					</p>

					<datalist id="pf-discovered-meta-keys">
						{ availableSuggestions.map( ( s ) => (
							<option key={ s.key } value={ s.key }>
								{ s.sample_value ? `${ s.key } (${ s.sample_value })` : s.key }
							</option>
						) ) }
					</datalist>

					{ customMetaFields.length > 0 && (
						<div className="pf-meta-rows">
							{ customMetaFields.map( ( field, idx ) => (
								<div key={ idx } className="pf-meta-row">
									<input
										type="text"
										list="pf-discovered-meta-keys"
										placeholder={ __( 'Meta key (e.g. delivery_time_slot)', 'orderspool-for-woocommerce' ) }
										aria-label={ __( 'Order meta key', 'orderspool-for-woocommerce' ) }
										value={ field.key }
										onChange={ ( e ) => updateMetaField( idx, { key: e.target.value } ) }
									/>
									<input
										type="text"
										placeholder={ __( 'Display label (optional)', 'orderspool-for-woocommerce' ) }
										aria-label={ __( 'Display label', 'orderspool-for-woocommerce' ) }
										value={ field.label }
										onChange={ ( e ) => updateMetaField( idx, { label: e.target.value } ) }
									/>
									<select
										aria-label={ __( 'Section placement', 'orderspool-for-woocommerce' ) }
										value={ field.position || 'order_meta' }
										onChange={ ( e ) =>
											updateMetaField( idx, {
												position: e.target.value as CustomMetaPosition,
											} )
										}
									>
										<option value="order_meta">
											{ __( 'Order Header', 'orderspool-for-woocommerce' ) }
										</option>
										<option value="customer">
											{ __( 'Customer Block', 'orderspool-for-woocommerce' ) }
										</option>
										<option value="footer">
											{ __( 'Above Footer', 'orderspool-for-woocommerce' ) }
										</option>
									</select>
									<button
										type="button"
										className="button button-small pf-meta-remove"
										title={ __( 'Remove field', 'orderspool-for-woocommerce' ) }
										onClick={ () => removeMetaField( idx ) }
									>
										&times;
									</button>
								</div>
							) ) }
						</div>
					) }

					{ quickAddSuggestions.length > 0 && customMetaFields.length < 20 && (
						<div className="pf-meta-suggestions">
							<span className="pf-meta-suggestions__label">
								{ __( 'Detected from recent orders:', 'orderspool-for-woocommerce' ) }
							</span>
							{ quickAddSuggestions.slice( 0, 8 ).map( ( item ) => (
								<button
									key={ item.key }
									type="button"
									className="pf-meta-chip"
									title={ item.sample_value ? `${ item.key }: ${ item.sample_value }` : item.key }
									onClick={ () => addMetaField( item.key, humanizeMetaKey( item.key ) ) }
								>
									+ { item.key }
								</button>
							) ) }
						</div>
					) }
				</div>

				<div className="pf-section">
					<h3>{ __( 'Branding & Custom Text', 'orderspool-for-woocommerce' ) }</h3>
					<label className="pf-field">
						<span>{ __( 'Logo Image URL', 'orderspool-for-woocommerce' ) }</span>
						<input
							type="url"
							placeholder="https://yourstore.com/logo.png"
							value={ cfg.logo_url }
							onChange={ ( e ) => updateField( 'logo_url', e.target.value ) }
						/>
					</label>
					<label className="pf-field">
						<span>{ __( 'Header Banner', 'orderspool-for-woocommerce' ) }</span>
						<input
							type="text"
							placeholder={ __( 'e.g. PACKING SLIP or KITCHEN TICKET', 'orderspool-for-woocommerce' ) }
							value={ cfg.header_text }
							onChange={ ( e ) => updateField( 'header_text', e.target.value ) }
						/>
					</label>
					<label className="pf-field">
						<span>{ __( 'Barcode Type', 'orderspool-for-woocommerce' ) }</span>
						<select
							value={ cfg.barcode_type }
							onChange={ ( e ) =>
								updateField(
									'barcode_type',
									e.target.value === 'code128' ? 'code128' : 'qr'
								)
							}
						>
							<option value="qr">{ __( 'QR Code', 'orderspool-for-woocommerce' ) }</option>
							<option value="code128">{ __( 'Code 128 Barcode', 'orderspool-for-woocommerce' ) }</option>
						</select>
					</label>
					<label className="pf-field">
						<span>{ __( 'Footer Message', 'orderspool-for-woocommerce' ) }</span>
						<textarea
							rows={ 2 }
							value={ cfg.footer_text }
							onChange={ ( e ) => updateField( 'footer_text', e.target.value ) }
						/>
					</label>
				</div>

				<div className="pf-actions">
					<button
						type="button"
						className="button button-primary"
						disabled={ saving }
						onClick={ handleSave }
					>
						{ saving
							? __( 'Saving…', 'orderspool-for-woocommerce' )
							: __( 'Save Template', 'orderspool-for-woocommerce' ) }
					</button>
					{ window.printflowAdmin?.printActionUrl &&
						window.printflowAdmin?.printNonce &&
						activeOrder && (
							<a
								className="button"
								target="_blank"
								rel="noopener noreferrer"
								href={ `${ window.printflowAdmin.printActionUrl }?action=printflow_print&order_ids=${ activeOrder.id }&template_id=${ activeTemplate.id }&preview=1&no_autoprint=1&_wpnonce=${ encodeURIComponent(
									window.printflowAdmin.printNonce
								) }` }
							>
								{ __( 'Test Print Preview', 'orderspool-for-woocommerce' ) }
							</a>
						) }
					{ orders.length > 1 && (
						<select
							aria-label={ __( 'Preview Order', 'orderspool-for-woocommerce' ) }
							value={ sampleIdx }
							onChange={ ( e ) => setSampleIdx( Number( e.target.value ) ) }
						>
							{ orders.map( ( ord, i ) => (
								<option key={ ord.id } value={ i }>
									{ sprintf(
										/* translators: 1: Order number, 2: Customer name. */
										__( 'Preview Order #%1$s (%2$s)', 'orderspool-for-woocommerce' ),
										ord.order_number,
										ord.customer.name
									) }
								</option>
							) ) }
						</select>
					) }
					{ notice && <span className="pf-notice-inline">{ notice }</span> }
				</div>
			</div>

			<div className="pf-editor-preview pf-card">
				<ReceiptPreview template={ activeTemplate } order={ activeOrder } />
			</div>
		</div>
	);
}
