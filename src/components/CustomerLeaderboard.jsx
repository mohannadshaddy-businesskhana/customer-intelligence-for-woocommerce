import { formatCurrency } from '../hooks/useApi';
import ChurnRiskBadge from './ChurnRiskBadge';

export default function CustomerLeaderboard({ customers, onViewCustomer }) {
    if (!customers?.length) {
        return <p className="cintel-empty">No customer data available.</p>;
    }

    return (
        <table className="cintel-table cintel-leaderboard">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Email</th>
                    <th>CLV</th>
                    <th>Total Spent</th>
                    <th>Orders</th>
                    <th>Segment</th>
                    <th>Risk</th>
                </tr>
            </thead>
            <tbody>
                {customers.map((c, i) => (
                    <tr
                        key={c.customer_id}
                        onClick={() => onViewCustomer?.(c.customer_id)}
                        className="cintel-clickable"
                    >
                        <td className="cintel-rank">
                            {i < 3 ? ['🥇', '🥈', '🥉'][i] : i + 1}
                        </td>
                        <td>{c.email}</td>
                        <td className="cintel-money">{formatCurrency(c.predicted_clv)}</td>
                        <td>{formatCurrency(c.total_spent)}</td>
                        <td>{c.total_orders}</td>
                        <td>{c.rfm_segment}</td>
                        <td><ChurnRiskBadge risk={c.churn_risk} /></td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}
