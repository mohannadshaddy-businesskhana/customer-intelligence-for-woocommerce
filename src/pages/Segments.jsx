import { useState } from '@wordpress/element';
import { Card, CardBody, CardHeader, Spinner, Button } from '@wordpress/components';
import { useApi, formatCurrency, formatNumber } from '../hooks/useApi';
import SegmentCard from '../components/SegmentCard';
import ExportDialog from '../components/ExportDialog';

export default function Segments({ onViewCustomer }) {
    const { data, loading, error } = useApi('/segments');
    const [selectedSegment, setSelectedSegment] = useState(null);
    const [showExport, setShowExport] = useState(false);

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const totalCustomers = data.reduce((sum, s) => sum + s.customer_count, 0);

    return (
        <div className="cintel-segments-page">
            <div className="cintel-header">
                <h1>Customer Segments</h1>
                <Button variant="primary" onClick={() => setShowExport(true)}>Export Segment</Button>
            </div>

            <div className="cintel-segment-grid">
                {data.map(segment => (
                    <SegmentCard
                        key={segment.name}
                        segment={segment}
                        totalCustomers={totalCustomers}
                        isSelected={selectedSegment === segment.name}
                        onClick={() => setSelectedSegment(
                            selectedSegment === segment.name ? null : segment.name
                        )}
                    />
                ))}
            </div>

            {selectedSegment && (
                <SegmentCustomerList
                    segment={selectedSegment}
                    onViewCustomer={onViewCustomer}
                />
            )}

            {showExport && (
                <ExportDialog
                    segments={data}
                    onClose={() => setShowExport(false)}
                />
            )}
        </div>
    );
}

function SegmentCustomerList({ segment, onViewCustomer }) {
    const { data, loading } = useApi(`/segments/${encodeURIComponent(segment)}/customers`);

    if (loading) return <Spinner />;
    if (!data?.customers?.length) return <p className="cintel-empty">No customers in this segment.</p>;

    return (
        <Card>
            <CardHeader><h3>{segment} Customers ({data.total})</h3></CardHeader>
            <CardBody>
                <table className="cintel-table">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>CLV</th>
                            <th>Total Spent</th>
                            <th>Orders</th>
                            <th>Last Order</th>
                        </tr>
                    </thead>
                    <tbody>
                        {data.customers.map(c => (
                            <tr key={c.customer_id} onClick={() => onViewCustomer?.(c.customer_id)} className="cintel-clickable">
                                <td>{c.email}</td>
                                <td>{formatCurrency(c.predicted_clv)}</td>
                                <td>{formatCurrency(c.total_spent)}</td>
                                <td>{c.total_orders}</td>
                                <td>{c.last_order_date}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </CardBody>
        </Card>
    );
}
