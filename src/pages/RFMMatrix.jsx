import { Card, CardBody, CardHeader, Spinner } from '@wordpress/components';
import { useApi, formatCurrency, formatNumber } from '../hooks/useApi';
import RFMGrid from '../components/RFMGrid';

export default function RFMMatrix({ onViewCustomer }) {
    const { data, loading, error } = useApi('/rfm-matrix');

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;
    if (!data) return null;

    const { matrix, segments } = data;

    return (
        <div className="cintel-rfm-page">
            <h1>RFM Segmentation Matrix</h1>
            <p className="cintel-subtitle">
                Recency (vertical) vs Frequency (horizontal). Color intensity shows customer density.
            </p>

            <Card>
                <CardBody>
                    <RFMGrid matrix={matrix} segments={segments} />
                </CardBody>
            </Card>

            {/* Segment Legend */}
            <Card>
                <CardHeader><h3>Segment Legend</h3></CardHeader>
                <CardBody>
                    <div className="cintel-segment-legend">
                        {Object.entries(segments).map(([name, info]) => (
                            <div key={name} className="cintel-legend-item">
                                <span className="cintel-legend-dot" style={{ backgroundColor: info.color }} />
                                <strong>{name}</strong>
                                <span className="cintel-legend-desc">{info.description}</span>
                            </div>
                        ))}
                    </div>
                </CardBody>
            </Card>
        </div>
    );
}
