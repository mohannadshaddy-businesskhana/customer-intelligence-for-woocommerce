import { Card, CardBody, CardHeader, Spinner } from '@wordpress/components';
import { useApi, formatCurrency } from '../hooks/useApi';
import CohortHeatmap from '../components/CohortHeatmap';

export default function CohortAnalysis() {
    const { data, loading, error } = useApi('/cohorts');

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const { cohorts, retention_rate } = data;

    return (
        <div className="cintel-cohort-page">
            <h1>Cohort Analysis</h1>
            <p className="cintel-subtitle">
                Track customer retention by first-purchase month. Overall retention rate: <strong>{retention_rate}%</strong>
            </p>

            <Card>
                <CardHeader><h3>Retention Heatmap</h3></CardHeader>
                <CardBody>
                    {cohorts.length === 0 ? (
                        <p className="cintel-empty">No cohort data available yet. Run a recalculation first.</p>
                    ) : (
                        <CohortHeatmap cohorts={cohorts} />
                    )}
                </CardBody>
            </Card>
        </div>
    );
}
