import { useMemo } from '@wordpress/element';

export default function CohortHeatmap({ cohorts }) {
    const { months, maxMonthNumber, data } = useMemo(() => {
        const monthSet = new Set();
        let maxMN = 0;
        const dataMap = {};

        cohorts.forEach(c => {
            monthSet.add(c.cohort_month);
            maxMN = Math.max(maxMN, c.month_number);
            dataMap[`${c.cohort_month}-${c.month_number}`] = c;
        });

        const sortedMonths = [...monthSet].sort().reverse();
        return { months: sortedMonths, maxMonthNumber: Math.min(maxMN, 12), data: dataMap };
    }, [cohorts]);

    const columnHeaders = Array.from({ length: maxMonthNumber + 1 }, (_, i) =>
        i === 0 ? 'M0' : `M${i}`
    );

    const getColor = (pct) => {
        if (pct >= 80) return '#166534';
        if (pct >= 60) return '#15803d';
        if (pct >= 40) return '#22c55e';
        if (pct >= 20) return '#86efac';
        if (pct > 0)   return '#dcfce7';
        return '#f9fafb';
    };

    return (
        <div className="cintel-cohort-heatmap-wrapper">
            <table className="cintel-cohort-heatmap">
                <thead>
                    <tr>
                        <th>Cohort</th>
                        <th>Size</th>
                        {columnHeaders.map(h => <th key={h}>{h}</th>)}
                    </tr>
                </thead>
                <tbody>
                    {months.map(month => {
                        const m0 = data[`${month}-0`];
                        const size = m0?.active_customers || 0;

                        return (
                            <tr key={month}>
                                <td className="cintel-cohort-month">{month}</td>
                                <td className="cintel-cohort-size">{size}</td>
                                {columnHeaders.map((_, i) => {
                                    const cell = data[`${month}-${i}`];
                                    const pct = cell ? parseFloat(cell.retained_pct) : 0;

                                    return (
                                        <td
                                            key={i}
                                            className="cintel-cohort-cell"
                                            style={{
                                                backgroundColor: getColor(pct),
                                                color: pct >= 40 ? '#fff' : '#374151',
                                            }}
                                            title={`${month} M${i}: ${pct.toFixed(1)}% retention (${cell?.active_customers || 0} customers)`}
                                        >
                                            {pct > 0 ? `${pct.toFixed(0)}%` : ''}
                                        </td>
                                    );
                                })}
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}
