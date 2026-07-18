import { useState } from '@wordpress/element';
import { Card, CardBody, CardHeader, Spinner, SelectControl, Button } from '@wordpress/components';
import { useApi, formatCurrency, formatNumber } from '../hooks/useApi';
import ChurnRiskBadge from '../components/ChurnRiskBadge';

export default function ChurnRisk({ onViewCustomer }) {
    const [riskFilter, setRiskFilter] = useState('');
    const { data, loading, error } = useApi(`/churn?risk=${riskFilter}`);

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const { customers, summary } = data;

    return (
        <div className="cintel-churn-page">
            <h1>Churn Risk Analysis</h1>

            {/* Summary Cards */}
            <div className="cintel-kpi-grid">
                {summary.map(s => (
                    <div key={s.churn_risk} className={`cintel-kpi-card cintel-kpi-${s.churn_risk === 'churned' || s.churn_risk === 'high' ? 'warning' : ''}`}>
                        <div className="cintel-kpi-label"><ChurnRiskBadge risk={s.churn_risk} /></div>
                        <div className="cintel-kpi-value">{formatNumber(s.count)}</div>
                        <div className="cintel-kpi-subtitle">CLV at risk: {formatCurrency(s.total_clv_at_risk)}</div>
                    </div>
                ))}
            </div>

            {/* Filter */}
            <Card>
                <CardHeader>
                    <div className="cintel-filter-row">
                        <h3>At-Risk Customers</h3>
                        <SelectControl
                            value={riskFilter}
                            options={[
                                { label: 'All Risk Levels', value: '' },
                                { label: 'Churned', value: 'churned' },
                                { label: 'High Risk', value: 'high' },
                                { label: 'Medium Risk', value: 'medium' },
                            ]}
                            onChange={setRiskFilter}
                        />
                    </div>
                </CardHeader>
                <CardBody>
                    {customers.length === 0 ? (
                        <p className="cintel-empty">No customers matching this filter.</p>
                    ) : (
                        <table className="cintel-table">
                            <thead>
                                <tr>
                                    <th>Email</th>
                                    <th>Risk</th>
                                    <th>CLV</th>
                                    <th>Total Spent</th>
                                    <th>Orders</th>
                                    <th>Days Inactive</th>
                                    <th>Expected Next Order</th>
                                    <th>Segment</th>
                                </tr>
                            </thead>
                            <tbody>
                                {customers.map(c => (
                                    <tr key={c.customer_id} onClick={() => onViewCustomer?.(c.customer_id)} className="cintel-clickable">
                                        <td>{c.email}</td>
                                        <td><ChurnRiskBadge risk={c.churn_risk} /></td>
                                        <td>{formatCurrency(c.predicted_clv)}</td>
                                        <td>{formatCurrency(c.total_spent)}</td>
                                        <td>{c.total_orders}</td>
                                        <td>{c.days_since_last_order}d</td>
                                        <td>{c.expected_next_order_date || '—'}</td>
                                        <td>{c.rfm_segment}</td>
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
