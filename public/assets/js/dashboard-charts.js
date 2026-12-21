document.addEventListener('DOMContentLoaded', () => {
    const statusData = window.BCMS_DASHBOARD_STATUS || {};
    const statusLabels = window.BCMS_DASHBOARD_STATUS_LABELS || {};
    const statusColors = {
        planning: '#94a3b8',
        ongoing: '#087ac4',
        completed: '#16845b',
        on_hold: '#b66b18',
        cancelled: '#991b1b',
    };
    const statusChart = document.querySelector('[data-status-chart]');
    const statusLegend = document.querySelector('[data-status-legend]');

    if (statusChart && statusLegend) {
        const entries = Object.entries(statusData);
        const total = entries.reduce((sum, [, value]) => sum + Number(value || 0), 0);

        if (total === 0) {
            statusChart.classList.add('dashboard-chart-empty');
            statusChart.textContent = window.BCMS_DASHBOARD_NO_DATA || '';
        } else {
            let current = 0;
            const segments = entries.map(([status, value]) => {
                const start = current;
                const size = (Number(value) / total) * 100;
                current += size;
                return `${statusColors[status] || '#64748b'} ${start}% ${current}%`;
            });
            statusChart.style.background = `conic-gradient(${segments.join(',')})`;

            entries.forEach(([status, value]) => {
                const item = document.createElement('div');
                item.className = 'dashboard-chart-legend-item';
                item.innerHTML =
                    `<span style="background:${statusColors[status] || '#64748b'}"></span>` +
                    `<b>${statusLabels[status] || status}</b>` +
                    `<strong>${Number(value)}</strong>`;
                statusLegend.appendChild(item);
            });
        }
    }

    const trendChart = document.querySelector('[data-trend-chart]');
    const trendLabels = window.BCMS_DASHBOARD_TREND_LABELS || [];
    const trendValues = window.BCMS_DASHBOARD_TREND_VALUES || [];

    if (!trendChart) {
        return;
    }

    if (!trendLabels.length || !trendValues.some((value) => Number(value) > 0)) {
        trendChart.textContent = window.BCMS_DASHBOARD_NO_DATA || '';
        trendChart.classList.add('dashboard-chart-empty');
        return;
    }

    const width = 620;
    const height = 220;
    const padding = 28;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const points = trendValues.map((value, index) => {
        const x = padding + (index * chartWidth / Math.max(1, trendValues.length - 1));
        const y = padding + ((100 - Number(value)) * chartHeight / 100);
        return [x, y];
    });
    const pointString = points.map(([x, y]) => `${x},${y}`).join(' ');
    const circles = points.map(([x, y], index) =>
        `<circle cx="${x}" cy="${y}" r="4"><title>${trendLabels[index]}: ${Number(trendValues[index]).toFixed(2)}%</title></circle>`
    ).join('');
    const grid = [0, 25, 50, 75, 100].map((value) => {
        const y = padding + ((100 - value) * chartHeight / 100);
        return `<line x1="${padding}" y1="${y}" x2="${width - padding}" y2="${y}" /><text x="2" y="${y + 4}">${value}%</text>`;
    }).join('');
    const labels = trendLabels.map((label, index) => {
        const x = padding + (index * chartWidth / Math.max(1, trendLabels.length - 1));
        return `<text class="dashboard-chart-month" x="${x}" y="${height - 8}" text-anchor="middle">${label.slice(5)}</text>`;
    }).join('');

    trendChart.innerHTML =
        `<svg viewBox="0 0 ${width} ${height}" role="img" aria-label="${window.BCMS_DASHBOARD_TREND_LABELS.join(', ')}">` +
        `<g class="dashboard-chart-grid">${grid}</g>` +
        `<polyline points="${pointString}" />${circles}<g class="dashboard-chart-labels">${labels}</g>` +
        `</svg>`;
});
