const riskConfig = {
    low:     { label: 'Low',     color: '#22c55e', bg: '#f0fdf4' },
    medium:  { label: 'Medium',  color: '#f59e0b', bg: '#fffbeb' },
    high:    { label: 'High',    color: '#f97316', bg: '#fff7ed' },
    churned: { label: 'Churned', color: '#ef4444', bg: '#fef2f2' },
};

export default function ChurnRiskBadge({ risk }) {
    const config = riskConfig[risk] || riskConfig.low;

    return (
        <span
            className="cintel-risk-badge"
            style={{
                color: config.color,
                backgroundColor: config.bg,
                border: `1px solid ${config.color}30`,
            }}
        >
            {config.label}
        </span>
    );
}
