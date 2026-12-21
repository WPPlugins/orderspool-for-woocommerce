import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { fetchPrintLogs } from '../api/client';
import type { PrintLogEntry } from '../types';

export function LogsPage() {
	const [ items, setItems ] = useState<PrintLogEntry[]>( [] );
	const [ loading, setLoading ] = useState( true );

	useEffect( () => {
		let cancelled = false;
		fetchPrintLogs( 1 )
			.then( ( res ) => {
				if ( ! cancelled ) {
					setItems( res.items || [] );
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

	return (
		<div className="pf-card">
			<h2>{ __( 'Manual Print History', 'orderspool-for-woocommerce' ) }</h2>
			<p className="description">
				{ __( 'Every single or batch browser print triggered from WooCommerce Orders is logged here.', 'orderspool-for-woocommerce' ) }
			</p>
			{ loading ? (
				<p>{ __( 'Loading logs…', 'orderspool-for-woocommerce' ) }</p>
			) : items.length === 0 ? (
				<p>{ __( 'No print logs yet. Print an order from WooCommerce → Orders to see history here.', 'orderspool-for-woocommerce' ) }</p>
			) : (
				<table className="widefat striped">
					<thead>
						<tr>
							<th>{ __( 'ID', 'orderspool-for-woocommerce' ) }</th>
							<th>{ __( 'Order', 'orderspool-for-woocommerce' ) }</th>
							<th>{ __( 'Template', 'orderspool-for-woocommerce' ) }</th>
							<th>{ __( 'Channel', 'orderspool-for-woocommerce' ) }</th>
							<th>{ __( 'Printed By', 'orderspool-for-woocommerce' ) }</th>
							<th>{ __( 'Time (UTC)', 'orderspool-for-woocommerce' ) }</th>
						</tr>
					</thead>
					<tbody>
						{ items.map( ( row ) => (
							<tr key={ row.id }>
								<td>#{ row.id }</td>
								<td>
									{ sprintf(
										/* translators: %d: Order ID. */
										__( 'Order #%d', 'orderspool-for-woocommerce' ),
										row.order_id
									) }
								</td>
								<td>{ row.template_name }</td>
								<td>{ row.channel }</td>
								<td>{ row.printed_by }</td>
								<td>{ row.created_at }</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }
		</div>
	);
}
