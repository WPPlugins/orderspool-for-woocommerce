import apiFetch from '@wordpress/api-fetch';
import type { DiscoveredMetaKey, PrintLogEntry, PrintTemplate, SampleOrder } from '../types';

let initialized = false;

function ensureNonce(): void {
	if ( initialized ) {
		return;
	}
	const nonce = window.printflowAdmin?.nonce;
	if ( nonce ) {
		apiFetch.use( apiFetch.createNonceMiddleware( nonce ) );
	}
	initialized = true;
}

export async function fetchTemplates(): Promise<PrintTemplate[]> {
	ensureNonce();
	const res = await apiFetch<{ templates: PrintTemplate[] }>( {
		path: '/printflow/v1/admin/templates',
	} );
	return res.templates || [];
}

export async function updateTemplate(
	id: number,
	payload: Pick<PrintTemplate, 'name' | 'doc_type' | 'paper_size' | 'config'>
): Promise<PrintTemplate> {
	ensureNonce();
	const res = await apiFetch<{ template: PrintTemplate }>( {
		path: `/printflow/v1/admin/templates/${ id }`,
		method: 'PUT',
		data: payload,
	} );
	return res.template;
}

export async function fetchSampleOrders(): Promise<SampleOrder[]> {
	ensureNonce();
	const res = await apiFetch<{ orders: SampleOrder[] }>( {
		path: '/printflow/v1/admin/orders/sample',
	} );
	return res.orders || [];
}

export async function fetchOrderMetaKeys(): Promise<DiscoveredMetaKey[]> {
	ensureNonce();
	const res = await apiFetch<{ meta_keys: DiscoveredMetaKey[] }>( {
		path: '/printflow/v1/admin/orders/meta-keys',
	} );
	return res.meta_keys || [];
}

export async function fetchPrintLogs( page = 1 ): Promise<{
	items: PrintLogEntry[];
	total: number;
	page: number;
	per_page: number;
}> {
	ensureNonce();
	return apiFetch( {
		path: `/printflow/v1/admin/logs?page=${ page }&per_page=20`,
	} );
}
