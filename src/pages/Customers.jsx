import { useState } from '@wordpress/element';
import { Card, CardBody, CardHeader, Spinner, SearchControl, Button } from '@wordpress/components';
import { useApi, formatCurrency } from '../hooks/useApi';
import ChurnRiskBadge from '../components/ChurnRiskBadge';

export default function Customers({ onViewCustomer }) {
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [orderby, setOrderby] = useState('predicted_clv');
    const [order, setOrder] = useState('DESC');

    const { data, loading, error } = useApi(
        `/customers?search=${encodeURIComponent(search)}&page=${page}&orderby=${orderby}&order=${order}`
    );

    const handleSort = (field) => {
        if (orderby === field) {
            setOrder(order === 'DESC' ? 'ASC' : 'DESC');
        } else {
            setOrderby(field);
            setOrder('DESC');
        }
    };

    const SortHeader = ({ field, children }) => (
        <th onClick={() => handleSort(field)} className="cintel-sortable">
            {children}
            {orderby === field && <span>{order === 'DESC' ? ' \u25BC' : ' \u25B2'}</span>}
        </th>
    );

    return (
        <div className="cintel-customers-page">
            <h1>All Customers</h1>

            <Card>
                <CardHeader>
                    <div className="cintel-filter-row">
                        <SearchControl
                            value={search}
                            onChange={(val) => { setSearch(val); setPage(1); }}
                            placeholder="Search by email..."
                        />
                    </div>
                </CardHeader>
                <CardBody>
                    {loading ? <Spinner /> : error ? (
                        <div className="cintel-error">{error}</div>
                    ) : (
                        <>
                            <table className="cintel-table">
                                <thead>
                                    <tr>
                                        <SortHeader field="email">Email</SortHeader>
                                        <SortHeader field="predicted_clv">CLV</SortHeader>
                                        <SortHeader field="total_spent">Total Spent</SortHeader>
                                        <SortHeader field="total_orders">Orders</SortHeader>
                                        <SortHeader field="days_since_last_order">Days Inactive</SortHeader>
                                        <th>Segment</th>
                                        <th>Churn Risk</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {data?.customers?.map(c => (
                                        <tr key={c.customer_id} onClick={() => onViewCustomer?.(c.customer_id)} className="cintel-clickable">
                                            <td>{c.email}</td>
                                            <td>{formatCurrency(c.predicted_clv)}</td>
                                            <td>{formatCurrency(c.total_spent)}</td>
                                            <td>{c.total_orders}</td>
                                            <td>{c.days_since_last_order}d</td>
                                            <td>{c.rfm_segment}</td>
                                            <td><ChurnRiskBadge risk={c.churn_risk} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            {data && (
                                <div className="cintel-pagination">
                                    <Button
                                        variant="secondary"
                                        disabled={page <= 1}
                                        onClick={() => setPage(p => p - 1)}
                                    >Previous</Button>
                                    <span>Page {data.page} of {data.total_pages} ({data.total} customers)</span>
                                    <Button
                                        variant="secondary"
                                        disabled={page >= data.total_pages}
                                        onClick={() => setPage(p => p + 1)}
                                    >Next</Button>
                                </div>
                            )}
                        </>
                    )}
                </CardBody>
            </Card>
        </div>
    );
}
