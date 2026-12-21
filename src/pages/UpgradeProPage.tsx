import { __ } from '@wordpress/i18n';

export function UpgradeProPage() {
	const upgradeUrl = window.printflowAdmin?.upgradeUrl || 'https://wpflow.app/#pricing';

	return (
		<div className="pf-card pf-pro-hero">
			<div className="pf-pro-badge">{ __( 'OrderSpool Pro Add-on', 'orderspool-for-woocommerce' ) }</div>
			<h2>
				{ __( 'Auto-Print Every New Order Silently — Unlimited Prints, Flat Yearly Price', 'orderspool-for-woocommerce' ) }
			</h2>
			<p className="pf-pro-lead">
				{ __(
					'Keep all your free templates and settings with zero migration. Install the OrderSpool Pro add-on to connect kitchen, counter, and warehouse printers directly to your store with zero per-print fees.',
					'orderspool-for-woocommerce'
				) }
			</p>

			<div className="pf-pro-grid">
				<div className="pf-pro-feature">
					<h3>{ __( 'Direct Cloud Printers (No PC Needed)', 'orderspool-for-woocommerce' ) }</h3>
					<p>
						{ __(
							'Native Star CloudPRNT & Epson Server Direct Print straight from your WooCommerce database.',
							'orderspool-for-woocommerce'
						) }
					</p>
				</div>
				<div className="pf-pro-feature">
					<h3>{ __( 'OrderSpool Local Agent (USB & LAN 9100)', 'orderspool-for-woocommerce' ) }</h3>
					<p>
						{ __(
							'Lightweight Go app for Rollo, Munbyn, Xprinter, and standard thermal printers.',
							'orderspool-for-woocommerce'
						) }
					</p>
				</div>
				<div className="pf-pro-feature">
					<h3>{ __( 'Multi-Printer Smart Routing & WPML', 'orderspool-for-woocommerce' ) }</h3>
					<p>
						{ __(
							'Route orders by category, shipping, or language — print customer receipts in their language while keeping kitchen tickets fixed.',
							'orderspool-for-woocommerce'
						) }
					</p>
				</div>
				<div className="pf-pro-feature">
					<h3>{ __( 'Zero-Missed-Order Safeguards', 'orderspool-for-woocommerce' ) }</h3>
					<p>
						{ __(
							'Lease-based retry queue, offline heartbeat alerts (Email / Webhook), and automatic catch-up printing.',
							'orderspool-for-woocommerce'
						) }
					</p>
				</div>
			</div>

			<div className="pf-pro-cta">
				<a
					href={ upgradeUrl }
					target="_blank"
					rel="noopener noreferrer"
					className="button button-primary button-hero"
				>
					{ __( 'Explore OrderSpool Pro ($79/year — Unlimited Prints)', 'orderspool-for-woocommerce' ) }
				</a>
			</div>
		</div>
	);
}
