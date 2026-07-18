import { useMemo } from '@wordpress/element';

const segmentColors = {
    'Champions': '#22c55e',
    'Loyal': '#3b82f6',
    'Potential Loyalists': '#a855f7',
    'Need Attention': '#f59e0b',
    'At Risk': '#f97316',
    'Hibernating': '#6366f1',
    'Lost': '#ef4444',
};

export default function RFMGrid({ matrix }) {
    const maxCount = useMemo(() => Math.max(1, ...matrix.map(c => c.count)), [matrix]);

    // Build a lookup for quick access.
    const lookup = useMemo(() => {
        const map = {};
        matrix.forEach(cell => {
            map[`${cell.r}-${cell.f}`] = cell;
        });
        return map;
    }, [matrix]);

    return (
        <div className="cintel-rfm-grid-container">
            <div className="cintel-rfm-grid-ylabel">Recency</div>
            <div className="cintel-rfm-grid">
                {/* Column headers */}
                <div className="cintel-rfm-grid-corner" />
                {[1, 2, 3, 4, 5].map(f => (
                    <div key={`h-${f}`} className="cintel-rfm-grid-header">{f}</div>
                ))}

                {/* Rows (Recency 5 → 1) */}
                {[5, 4, 3, 2, 1].map(r => (
                    <>
                        <div key={`r-${r}`} className="cintel-rfm-grid-rlabel">{r}</div>
                        {[1, 2, 3, 4, 5].map(f => {
                            const cell = lookup[`${r}-${f}`] || { count: 0, segment: '', avg_clv: 0 };
                            const opacity = cell.count > 0 ? Math.max(0.15, cell.count / maxCount) : 0.05;
                            const color = segmentColors[cell.segment] || '#94a3b8';

                            return (
                                <div
                                    key={`${r}-${f}`}
                                    className="cintel-rfm-grid-cell"
                                    style={{
                                        backgroundColor: color,
                                        opacity: opacity,
                                    }}
                                    title={`R:${r} F:${f} — ${cell.segment || 'N/A'}\n${cell.count} customers\nAvg CLV: $${cell.avg_clv}`}
                                >
                                    <span className="cintel-rfm-grid-count">{cell.count || ''}</span>
                                    {cell.segment && <span className="cintel-rfm-grid-seg">{cell.segment}</span>}
                                </div>
                            );
                        })}
                    </>
                ))}
            </div>
            <div className="cintel-rfm-grid-xlabel">Frequency</div>
        </div>
    );
}
