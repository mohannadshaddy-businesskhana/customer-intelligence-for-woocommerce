import { useState } from '@wordpress/element';
import { Card, CardBody, CardHeader, Spinner, Button } from '@wordpress/components';
import { useApi, apiPost, formatCurrency, formatNumber } from '../hooks/useApi';
import CustomerLeaderboard from '../components/CustomerLeaderboard';
import ChurnRiskBadge from '../components/ChurnRiskBadge';

export default function Dashboard({ onViewCustomer }) {
    const { data, loading, error, refetch } = useApi('/dashboard');
    const [recalculating, setRecalculating] = useState(false);

    const handleRecalculate = async () => {
        setRecalculating(true);
        try {
            await apiPost('/recalculate');
            setTimeout(() => {
                refetch();
                setRecalculating(false);
            }, 3000);
        } catch {
            setRecalculating(false);
        }
    };

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const { kpis, churn_summary, top_customers, at_risk, status } = data;

    return (
        <div className="cintel-dashboard">
            <div className="cintel-header">
                <h1>Customer Intelligence Dashboard</h1>
                <div className="cintel-header-actions">
                    {status.last_calculation && (
                        <span className="cintel-last-calc">Last updated: {status.last_calculation}</span>
                    )}
                    <Button
                        variant="secondary"
                        onClick={handleRecalculate}
                        disabled={recalculating || status.is_processing}
                        isBusy={recalculating}
                    >
                        {status.is_processing ? `Processing... ${status.progress_percent}%` : 'Recalculate'}
                    </Button>
                </div>
            </div>

            {/* KPI Cards */}
            <div className="cintel-kpi-grid">
                <KPICard label="Total Customers" value={formatNumber(kpis.total_customers)} />
                <KPICard label="Average CLV" value={formatCurrency(kpis.avg_clv)} />
                <KPICard label="Average AOV" value={formatCurrency(kpis.avg_aov)} />
                <KPICard label="Retention Rate" value={`${kpis.retention_rate}%`} />
                <KPICard
                    label="At-Risk Customers"
                    value={formatNumber(
                        churn_summary
                            .filter(s => s.churn_risk === 'high' || s.churn_risk === 'churned')
                            .reduce((sum, s) => sum + parseInt(s.count), 0)
                    )}
                    variant="warning"
                />
                <KPICard
                    label="Revenue Concentration"
                    value={`Top 20% = ${kpis.revenue_concentration}%`}
                    subtitle="of total revenue"
                />
            </div>

            {/* Churn Summary */}
            <div className="cintel-two-col">
                <Card>
                    <CardHeader><h3>Churn Risk Distribution</h3></CardHeader>
                    <CardBody>
                        <div className="cintel-churn-bars">
                            {churn_summary.map(s => (
                                <div key={s.churn_risk} className="cintel-churn-bar-row">
                                    <ChurnRiskBadge risk={s.churn_risk} />
                                    <div className="cintel-churn-bar-track">
                                        <div
                                            className={`cintel-churn-bar cintel-churn-${s.churn_risk}`}
                                            style={{ width: `${Math.min(100, (s.count / Math.max(1, kpis.total_customers)) * 100)}%` }}
                                        />
                                    </div>
                                    <span className="cintel-churn-count">{s.count}</span>
                                    <span className="cintel-churn-clv">{formatCurrency(s.total_clv_at_risk)} CLV</span>
                                </div>
                            ))}
                        </div>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader><h3>At-Risk Customers (Top CLV)</h3></CardHeader>
                    <CardBody>
                        {at_risk.length === 0 ? (
                            <p className="cintel-empty">No at-risk customers found.</p>
                        ) : (
                            <table className="cintel-table">
                                <thead>
                                    <tr>
                                        <th>Email</th>
                                        <th>CLV</th>
                                        <th>Days Inactive</th>
                                        <th>Risk</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {at_risk.map(c => (
                                        <tr key={c.customer_id} onClick={() => onViewCustomer?.(c.customer_id)} className="cintel-clickable">
                                            <td>{c.email}</td>
                                            <td>{formatCurrency(c.predicted_clv)}</td>
                                            <td>{c.days_since_last_order}d</td>
                                            <td><ChurnRiskBadge risk={c.churn_risk} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </CardBody>
                </Card>
            </div>

            {/* Top Customers */}
            <Card>
                <CardHeader><h3>Top 10 Customers by CLV</h3></CardHeader>
                <CardBody>
                    <CustomerLeaderboard customers={top_customers} onViewCustomer={onViewCustomer} />
                </CardBody>
            </Card>
        </div>
    );
}

function KPICard({ label, value, subtitle, variant }) {
    return (
        <div className={`cintel-kpi-card ${variant ? `cintel-kpi-${variant}` : ''}`}>
            <div className="cintel-kpi-label">{label}</div>
            <div className="cintel-kpi-value">{value}</div>
            {subtitle && <div className="cintel-kpi-subtitle">{subtitle}</div>}
        </div>
    );
}
