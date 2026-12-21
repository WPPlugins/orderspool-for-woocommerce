export type CustomMetaPosition = 'order_meta' | 'customer' | 'footer';

export interface CustomMetaField {
	key: string;
	label: string;
	position: CustomMetaPosition;
}

export interface DiscoveredMetaKey {
	key: string;
	sample_value: string;
}

export interface TemplateConfig {
	paper_width_mm: number;
	margin_mm: number;
	font_size_px: number;
	receipt_locale: string;
	logo_url: string;
	show_store_name: boolean;
	show_store_address: boolean;
	show_order_number: boolean;
	show_order_status: boolean;
	show_order_date: boolean;
	show_shipping_method: boolean;
	show_payment_method: boolean;
	show_customer_details: boolean;
	show_customer_email: boolean;
	show_sku: boolean;
	show_item_meta: boolean;
	show_prices: boolean;
	show_unit_price: boolean;
	show_totals: boolean;
	show_discount: boolean;
	show_customer_note: boolean;
	highlight_note: boolean;
	show_barcode: boolean;
	barcode_type: 'qr' | 'code128';
	header_text: string;
	footer_text: string;
	custom_meta_fields: CustomMetaField[];
}

export interface PrintTemplate {
	id: number;
	name: string;
	doc_type: 'receipt' | 'kitchen' | 'packing_slip';
	paper_size: '80mm' | '58mm' | '4x6in';
	is_default: boolean;
	config: TemplateConfig;
	created_at: string;
	updated_at: string;
}

export interface SampleOrderItem {
	name: string;
	sku: string;
	quantity: number;
	unit_price: string;
	line_total: string;
	meta: Array<{ label: string; value: string }>;
}

export interface SampleOrder {
	id: number;
	order_number: string;
	status: string;
	date_created: string;
	payment_method: string;
	shipping_method: string;
	store: {
		name: string;
		address: string;
	};
	customer: {
		name: string;
		company?: string;
		phone: string;
		email: string;
		address: string;
	};
	customer_note: string;
	order_meta?: Record<string, string>;
	items: SampleOrderItem[];
	totals: {
		subtotal: string;
		shipping: string;
		tax: string;
		discount: string;
		discount_raw?: number;
		fees?: Array<{ name: string; total: string }>;
		total: string;
	};
	printed_count: number;
	last_printed_at: string;
}

export interface PrintLogEntry {
	id: number;
	order_id: number;
	template_id: number;
	template_name: string;
	printed_by: string;
	channel: string;
	created_at: string;
}

export interface PrintFlowAdminGlobals {
	version: string;
	restUrl: string;
	nonce: string;
	isProActive: boolean;
	storeName: string;
	printActionUrl?: string;
	printNonce?: string;
	upgradeUrl: string;
	resolvedSiteLocale?: string;
	supportedLocales?: Record<string, string>;
	receiptLabels?: Record<string, Record<string, string>>;
}

declare global {
	interface Window {
		printflowAdmin?: PrintFlowAdminGlobals;
	}
}
