import { formatCurrency, formatNumber } from '../hooks/useApi';

export default function SegmentCard({ segment, totalCustomers, isSelected, onClick }) {
    const pct = totalCustomers > 0 ? ((segment.customer_count / totalCustomers) * 100).toFixed(1) : 0;

    return (
        <div
            className={`cintel-segment-card ${isSelected ? 'cintel-segment-card-selected' : ''}`}
            style={{ borderLeftColor: segment.color }}
            onClick={onClick}
        >
            <div className="cintel-segment-card-header">
                <h4 style={{ color: segment.color }}>{segment.name}</h4>
                <span className="cintel-segment-pct">{pct}%</span>
            </div>
            <div className="cintel-segment-card-count">
                {formatNumber(segment.customer_count)} customers
            </div>
            <div className="cintel-segment-card-stats">
                <div>
                    <span className="cintel-stat-label">Avg CLV</span>
                    <span className="cintel-stat-value">{formatCurrency(segment.avg_clv)}</span>
                </div>
                <div>
                    <span className="cintel-stat-label">Total CLV</span>
                    <span className="cintel-stat-value">{formatCurrency(segment.total_clv)}</span>
                </div>
                <div>
                    <span className="cintel-stat-label">Avg Orders</span>
                    <span className="cintel-stat-value">{formatNumber(segment.avg_orders, 1)}</span>
                </div>
            </div>
            <p className="cintel-segment-card-desc">{segment.description}</p>
            <p className="cintel-segment-card-action"><strong>Action:</strong> {segment.action}</p>
        </div>
    );
}
