import { useState, useEffect } from '@wordpress/element';
import { Card, CardBody, CardHeader, Spinner, Button, TextControl, SelectControl, ToggleControl } from '@wordpress/components';
import { useApi, apiPost } from '../hooks/useApi';

export default function Settings() {
    const { data, loading, error } = useApi('/settings');
    const [settings, setSettings] = useState({});
    const [saving, setSaving] = useState(false);
    const [saved, setSaved] = useState(false);

    useEffect(() => {
        if (data) setSettings(data);
    }, [data]);

    const handleSave = async () => {
        setSaving(true);
        try {
            await apiPost('/settings', settings);
            setSaved(true);
            setTimeout(() => setSaved(false), 3000);
        } catch (err) {
            alert('Failed to save: ' + err.message);
        } finally {
            setSaving(false);
        }
    };

    const update = (key, value) => setSettings(prev => ({ ...prev, [key]: value }));

    if (loading) return <div className="cintel-loading"><Spinner /></div>;
    if (error) return <div className="cintel-error">Error: {error}</div>;

    return (
        <div className="cintel-settings-page">
            <h1>Settings</h1>

            <Card>
                <CardHeader><h3>Calculation Settings</h3></CardHeader>
                <CardBody>
                    <TextControl
                        label="Batch Size"
                        help="Number of customers to process per cron run."
                        type="number"
                        value={settings.batch_size || 100}
                        onChange={(v) => update('batch_size', parseInt(v))}
                    />
                    <SelectControl
                        label="Recalculation Frequency"
                        value={settings.recalc_frequency || 'daily'}
                        options={[
                            { label: 'Daily', value: 'daily' },
                            { label: 'Twice Daily', value: 'twicedaily' },
                            { label: 'Weekly', value: 'weekly' },
                        ]}
                        onChange={(v) => update('recalc_frequency', v)}
                    />
                    <TextControl
                        label="Min Orders for Prediction"
                        help="Minimum number of orders before using interval-based churn prediction."
                        type="number"
                        value={settings.min_orders_for_prediction || 2}
                        onChange={(v) => update('min_orders_for_prediction', parseInt(v))}
                    />
                </CardBody>
            </Card>

            <Card>
                <CardHeader><h3>Churn Thresholds</h3></CardHeader>
                <CardBody>
                    <TextControl
                        label="High Risk Multiplier"
                        help="Customer is 'high risk' when days since last order > this × avg interval."
                        type="number"
                        step="0.5"
                        value={settings.churn_multiplier_high || 2}
                        onChange={(v) => update('churn_multiplier_high', parseFloat(v))}
                    />
                    <TextControl
                        label="Churned Multiplier"
                        help="Customer is 'churned' when days since last order > this × avg interval."
                        type="number"
                        step="0.5"
                        value={settings.churn_multiplier_churned || 3}
                        onChange={(v) => update('churn_multiplier_churned', parseFloat(v))}
                    />
                </CardBody>
            </Card>

            <Card>
                <CardHeader><h3>Email Digest</h3></CardHeader>
                <CardBody>
                    <ToggleControl
                        label="Enable Weekly Churn Digest"
                        checked={settings.digest_enabled === 'yes'}
                        onChange={(v) => update('digest_enabled', v ? 'yes' : 'no')}
                    />
                    <TextControl
                        label="Digest Email"
                        type="email"
                        value={settings.digest_email || ''}
                        onChange={(v) => update('digest_email', v)}
                    />
                </CardBody>
            </Card>

            <div className="cintel-settings-actions">
                <Button
                    variant="primary"
                    onClick={handleSave}
                    disabled={saving}
                    isBusy={saving}
                >
                    {saved ? 'Saved!' : 'Save Settings'}
                </Button>
            </div>
        </div>
    );
}
