document.addEventListener('DOMContentLoaded', () => {
    const chart = document.querySelector('[data-history-trend]');
    const labels = window.BCMS_HISTORY_TREND_LABELS || [];
    const values = window.BCMS_HISTORY_TREND_VALUES || [];

    if (!chart) {
        return;
    }

    if (!labels.length) {
        chart.textContent = window.BCMS_HISTORY_NO_DATA || '';
        return;
    }

    const width = 700;
    const height = 260;
    const padding = 32;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const points = values.map((value, index) => {
        const x = padding + (
            index * chartWidth / Math.max(1, values.length - 1)
        );
        const y = padding + (
            (100 - Math.max(0, Math.min(100, Number(value))))
            * chartHeight / 100
        );
        return [x, y];
    });

    const grid = [0, 25, 50, 75, 100].map((value) => {
        const y = padding + (
            (100 - value) * chartHeight / 100
        );
        return `<line x1="${padding}" y1="${y}" x2="${width - padding}" y2="${y}" />`
            + `<text x="2" y="${y + 4}">${value}%</text>`;
    }).join('');
    const pointString = points
        .map(([x, y]) => `${x},${y}`)
        .join(' ');
    const circles = points.map(([x, y], index) =>
        `<circle cx="${x}" cy="${y}" r="4">`
        + `<title>${labels[index]}: ${Number(values[index]).toFixed(2)}%</title>`
        + `</circle>`
    ).join('');
    const step = labels.length > 8 ? Math.ceil(labels.length / 8) : 1;
    const dateLabels = labels.map((label, index) => {
        if (index % step !== 0 && index !== labels.length - 1) {
            return '';
        }
        const x = padding + (
            index * chartWidth / Math.max(1, labels.length - 1)
        );
        return `<text x="${x}" y="${height - 8}" text-anchor="middle">${label}</text>`;
    }).join('');

    chart.innerHTML =
        `<svg viewBox="0 0 ${width} ${height}" role="img">`
        + `<g>${grid}</g>`
        + `<polyline points="${pointString}" />`
        + circles
        + `<g>${dateLabels}</g>`
        + `</svg>`;
});
