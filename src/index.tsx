import { createRoot, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { getAdminTabs, type AdminTabDefinition } from './hooks/extensions';
import { LogsPage } from './pages/LogsPage';
import { TemplatesPage } from './pages/TemplatesPage';
import { UpgradeProPage } from './pages/UpgradeProPage';
import './styles.css';

function AdminApp() {
	const defaultTabs: AdminTabDefinition[] = [
		{ id: 'templates', label: __( 'Templates', 'orderspool-for-woocommerce' ), component: TemplatesPage },
		{ id: 'logs', label: __( 'Print History', 'orderspool-for-woocommerce' ), component: LogsPage },
		{
			id: 'upgrade',
			label: __( 'Auto-Print & Cloud Printers', 'orderspool-for-woocommerce' ),
			badge: 'Pro',
			component: UpgradeProPage,
		},
	];

	const tabs = getAdminTabs( defaultTabs );
	const [ activeTabId, setActiveTabId ] = useState<string>( tabs[ 0 ]?.id ?? 'templates' );
	const activeTab = tabs.find( ( t ) => t.id === activeTabId ) ?? tabs[ 0 ];
	const ActiveComponent = activeTab.component;

	return (
		<div className="pf-app">
			<div className="pf-header">
				<h1>{ __( 'OrderSpool for WooCommerce', 'orderspool-for-woocommerce' ) }</h1>
				<span className="pf-version">
					v{ window.printflowAdmin?.version || '1.0.1' }
				</span>
			</div>

			<nav className="pf-tabs" aria-label={ __( 'OrderSpool sections', 'orderspool-for-woocommerce' ) }>
				{ tabs.map( ( tab ) => (
					<button
						key={ tab.id }
						type="button"
						className={ `pf-tab ${
							tab.id === activeTab.id ? 'pf-tab--active' : ''
						}` }
						onClick={ () => setActiveTabId( tab.id ) }
					>
						<span>{ tab.label }</span>
						{ tab.badge && <span className="pf-tab-badge">{ tab.badge }</span> }
					</button>
				) ) }
			</nav>

			<ActiveComponent />
		</div>
	);
}

const mountEl = document.getElementById( 'printflow-admin-root' );
if ( mountEl ) {
	createRoot( mountEl ).render( <AdminApp /> );
}
