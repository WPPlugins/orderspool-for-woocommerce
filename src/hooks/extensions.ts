import { applyFilters } from '@wordpress/hooks';
import type { ComponentType } from 'react';

export interface AdminTabDefinition {
	id: string;
	label: string;
	badge?: string;
	component: ComponentType;
}

/**
 * Resolve admin navigation tabs.
 * PrintFlow Pro hooks into `printflow.admin.tabs` to replace the Upgrade tab
 * and inject Printers, Auto-Print Rules, and Print Queue tabs seamlessly.
 */
export function getAdminTabs( defaultTabs: AdminTabDefinition[] ): AdminTabDefinition[] {
	const isProActive = Boolean( window.printflowAdmin?.isProActive );
	const filtered = applyFilters(
		'printflow.admin.tabs',
		defaultTabs,
		{ isProActive }
	) as AdminTabDefinition[];

	return Array.isArray( filtered ) && filtered.length > 0 ? filtered : defaultTabs;
}
