import { Card, CardBody, CardHeader, Spinner, Button } from '@wordpress/components';
import { useApi, formatCurrency, formatNumber } from '../hooks/useApi';
import ChurnRiskBadge from '../components/ChurnRiskBadge';

export default function CustomerDetail({ customerId, onBack }) {
    const { data, loading, error } = useApi(`/customers/${customerId}`);

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const { clv_data: c, orders, wc_customer: wc } = data;

    return (
        <div className="cintel-customer-detail">
            <div className="cintel-header">
                <Button variant="secondary" onClick={onBack}>&larr; Back</Button>
                <h1>{wc?.name || c.email}</h1>
            </div>

            {/* Customer Info */}
            <div className="cintel-detail-grid">
                <Card>
                    <CardHeader><h3>Customer Info</h3></CardHeader>
                    <CardBody>
                        <dl className="cintel-dl">
                            <dt>Email</dt><dd>{c.email}</dd>
                            {wc?.country && <><dt>Location</dt><dd>{wc.city}, {wc.country}</dd></>}
                            <dt>Customer Since</dt><dd>{c.first_order_date}</dd>
                            <dt>Acquisition</dt><dd>{c.acquisition_source || 'Direct'}</dd>
                        </dl>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader><h3>CLV Metrics</h3></CardHeader>
                    <CardBody>
                        <dl className="cintel-dl">
                            <dt>Predicted CLV</dt><dd className="cintel-big-value">{formatCurrency(c.predicted_clv)}</dd>
                            <dt>Total Spent</dt><dd>{formatCurrency(c.total_spent)}</dd>
                            <dt>Total Orders</dt><dd>{c.total_orders}</dd>
                            <dt>Avg Order Value</dt><dd>{formatCurrency(c.avg_order_value)}</dd>
                            <dt>Avg Days Between Orders</dt><dd>{formatNumber(c.avg_days_between_orders, 1)}</dd>
                        </dl>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader><h3>RFM Scores</h3></CardHeader>
                    <CardBody>
                        <div className="cintel-rfm-scores">
                            <div className="cintel-rfm-score-item">
                                <div className="cintel-rfm-score-value">{c.recency_score}</div>
                                <div className="cintel-rfm-score-label">Recency</div>
                            </div>
                            <div className="cintel-rfm-score-item">
                                <div className="cintel-rfm-score-value">{c.frequency_score}</div>
                                <div className="cintel-rfm-score-label">Frequency</div>
                            </div>
                            <div className="cintel-rfm-score-item">
                                <div className="cintel-rfm-score-value">{c.monetary_score}</div>
                                <div className="cintel-rfm-score-label">Monetary</div>
                            </div>
                        </div>
                        <div className="cintel-segment-badge" style={{ marginTop: '12px' }}>
                            Segment: <strong>{c.rfm_segment}</strong>
                        </div>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader><h3>Churn Risk</h3></CardHeader>
                    <CardBody>
                        <dl className="cintel-dl">
                            <dt>Risk Level</dt><dd><ChurnRiskBadge risk={c.churn_risk} /></dd>
                            <dt>Days Since Last Order</dt><dd>{c.days_since_last_order}</dd>
                            <dt>Last Order</dt><dd>{c.last_order_date}</dd>
                            <dt>Expected Next Order</dt><dd>{c.expected_next_order_date || 'N/A'}</dd>
                        </dl>
                    </CardBody>
                </Card>
            </div>

            {/* Order History */}
            <Card>
                <CardHeader><h3>Order History ({orders.length})</h3></CardHeader>
                <CardBody>
                    {orders.length === 0 ? (
                        <p className="cintel-empty">No orders found.</p>
                    ) : (
                        <table className="cintel-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {orders.map(o => (
                                    <tr key={o.id}>
                                        <td>
                                            <a href={`${window.wciData?.adminUrl}post.php?post=${o.id}&action=edit`} target="_blank" rel="noopener noreferrer">
                                                #{o.id}
                                            </a>
                                        </td>
                                        <td>{new Date(o.date).toLocaleDateString()}</td>
                                        <td>{formatCurrency(o.total)}</td>
                                        <td>
                                            <span className={`cintel-status cintel-status-${o.status.replace('wc-', '')}`}>
                                                {o.status.replace('wc-', '')}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </CardBody>
            </Card>
        </div>
    );
}
