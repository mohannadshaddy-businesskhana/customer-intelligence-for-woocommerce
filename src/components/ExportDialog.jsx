import { useState } from '@wordpress/element';
import { Modal, Button, SelectControl, RadioControl } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';

export default function ExportDialog({ segments, onClose }) {
    const [segment, setSegment] = useState('');
    const [format, setFormat] = useState('csv');
    const [loading, setLoading] = useState(false);

    const segmentOptions = [
        { label: 'All Segments', value: '' },
        ...segments.map(s => ({ label: `${s.name} (${s.customer_count})`, value: s.name })),
    ];

    const handleExport = async () => {
        setLoading(true);
        try {
            const result = await apiFetch({
                path: `/wci/v1/export?segment=${encodeURIComponent(segment)}&format=${format}`,
            });
            if (result.download_url) {
                window.location.href = result.download_url;
            }
        } catch (err) {
            alert('Export failed: ' + err.message);
        } finally {
            setLoading(false);
        }
    };

    return (
        <Modal title="Export Customers" onRequestClose={onClose}>
            <SelectControl
                label="Segment"
                value={segment}
                options={segmentOptions}
                onChange={setSegment}
            />
            <RadioControl
                label="Format"
                selected={format}
                options={[
                    { label: 'CSV (General)', value: 'csv' },
                    { label: 'Mailchimp CSV (Email + Merge Fields)', value: 'mailchimp' },
                ]}
                onChange={setFormat}
            />
            <div style={{ marginTop: '16px', display: 'flex', gap: '8px', justifyContent: 'flex-end' }}>
                <Button variant="secondary" onClick={onClose}>Cancel</Button>
                <Button variant="primary" onClick={handleExport} disabled={loading} isBusy={loading}>
                    Download
                </Button>
            </div>
        </Modal>
    );
}
