/* Springs of Life — finance dashboard charts (Chart.js) */
(function () {
    'use strict';
    const data = window.__FIN_CHARTS__;
    if (!data || typeof Chart === 'undefined') return;

    const NAVY = '#10245C', ROYAL = '#173B89', BLUE = '#2866C9',
          PERI = '#91A9E7', GOLD = '#D5B33F', GREEN = '#269A68',
          ORANGE = '#E5A12A', RED = '#D94B54', GRID = 'rgba(145,169,231,.25)';
    const palette = [NAVY, BLUE, GOLD, GREEN, ORANGE, PERI, ROYAL, RED];

    Chart.defaults.font.family = "'Segoe UI', 'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#5A6B8C';
    Chart.defaults.borderColor = 'rgba(145,169,231,.18)';
    const tooltipBase = { backgroundColor: '#0E1E4E', titleColor: '#fff', bodyColor: '#C7D2F2', borderColor: GOLD, borderWidth: 1, padding: 10, cornerRadius: 6 };
    const fmt = n => 'NAD ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function mk(id, cfg) { const el = document.getElementById(id); if (el) new Chart(el, cfg); }

    /* 1 — Monthly income vs expense (grouped bars) */
    mk('finMonthly', {
        type: 'bar',
        data: {
            labels: (data.monthly || []).slice().reverse().map(d => d.label),
            datasets: [
                { label: 'Income', data: (data.monthly || []).slice().reverse().map(d => +d.income), backgroundColor: GREEN, borderRadius: 5, maxBarThickness: 20 },
                { label: 'Expenditure', data: (data.monthly || []).slice().reverse().map(d => +d.expense), backgroundColor: RED, borderRadius: 5, maxBarThickness: 20 },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, boxHeight: 11, usePointStyle: true, font: { size: 11, weight: '600' } } }, tooltip: { ...tooltipBase, callbacks: { label: c => ` ${c.dataset.label}: ${fmt(c.parsed.y)}` } } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10.5, weight: '600' } } },
                y: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, callback: v => 'N$' + v.toLocaleString() } },
            },
        },
    });

    /* doughnut helper */
    function donut(id, rows, centerFn) {
        const labels = (rows || []).map(r => r.label), values = (rows || []).map(r => +r.total);
        const el = document.getElementById(id);
        if (!el || !values.length) { if (el) el.parentElement.innerHTML = '<p class="empty-state" style="padding:36px;text-align:center">No data yet.</p>'; return; }
        const total = values.reduce((a, b) => a + b, 0);
        new Chart(el, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: palette, borderColor: '#fff', borderWidth: 3, hoverOffset: 8 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', animation: { animateRotate: true, duration: 1000 }, plugins: { legend: { display: false }, tooltip: { ...tooltipBase, callbacks: { label: c => ` ${c.label}: ${fmt(c.parsed)} (${total ? Math.round(c.parsed / total * 100) : 0}%)` } } } } },
            plugins: [{
                id: 'ct', afterDraw(c) {
                    const { ctx, chartArea } = c.chart;
                    const x = (chartArea.left + chartArea.right) / 2, y = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                    ctx.fillStyle = NAVY; ctx.font = '800 17px "Segoe UI",sans-serif';
                    ctx.fillText(centerFn ? centerFn(total) : fmt(total), x, y - 4);
                    ctx.fillStyle = '#71809B'; ctx.font = '600 9px "Segoe UI",sans-serif';
                    ctx.fillText('TOTAL', x, y + 14); ctx.restore();
                },
            }],
        });
        const leg = document.getElementById(id + 'Legend');
        if (leg) leg.innerHTML = labels.map((l, i) => `<span><i style="background:${palette[i % palette.length]}"></i>${l}</span>`).join('');
    }

    /* 2 — Income by account */
    donut('finIncomeAcct', data.income_acct, t => 'N$' + (t >= 1000 ? (t / 1000).toFixed(1) + 'k' : t.toFixed(0)));

    /* 3 — Expenditure by account */
    donut('finExpenseAcct', data.expense_acct, t => 'N$' + (t >= 1000 ? (t / 1000).toFixed(1) + 'k' : t.toFixed(0)));

    /* 4 — Budget vs actual (horizontal bars) */
    (function () {
        const el = document.getElementById('finBudget');
        if (!el || typeof Chart === 'undefined') return;
        const rows = data.budget || [];
        if (!rows.length) { el.parentElement.innerHTML = '<p class="empty-state" style="padding:36px;text-align:center">No budgets set for this month.</p>'; return; }
        new Chart(el, {
            type: 'bar',
            data: {
                labels: rows.map(r => r.category),
                datasets: [
                    { label: 'Budget', data: rows.map(r => +r.budget), backgroundColor: PERI, borderRadius: 4, maxBarThickness: 18 },
                    { label: 'Actual', data: rows.map(r => +r.actual), backgroundColor: rows.map(r => +r.actual > +r.budget ? RED : NAVY), borderRadius: 4, maxBarThickness: 18 },
                ],
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, boxHeight: 11, usePointStyle: true, font: { size: 11, weight: '600' } } }, tooltip: { ...tooltipBase, callbacks: { label: c => ` ${c.dataset.label}: ${fmt(c.parsed.x)}` } } },
                scales: {
                    x: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, callback: v => 'N$' + v.toLocaleString() } },
                    y: { grid: { display: false }, ticks: { font: { size: 10.5, weight: '600' } } },
                },
            },
        });
    })();

    /* 5 — Net position line (cumulative monthly net) */
    (function () {
        const el = document.getElementById('finNet');
        if (!el || typeof Chart === 'undefined') return;
        const rows = (data.monthly || []).slice().reverse();
        if (!rows.length) { el.parentElement.innerHTML = '<p class="empty-state" style="padding:36px;text-align:center">No transactions yet.</p>'; return; }
        let run = 0;
        const cum = rows.map(r => (run += (+r.income - +r.expense)));
        new Chart(el, {
            type: 'line',
            data: { labels: rows.map(r => r.label), datasets: [{ data: cum, borderColor: GOLD, borderWidth: 3, tension: .4, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderColor: GOLD, pointBorderWidth: 2, fill: true,
                backgroundColor: (c) => { const { ctx, chartArea } = c.chart; if (!chartArea) return 'rgba(213,179,63,0)'; const g = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom); g.addColorStop(0, 'rgba(213,179,63,.25)'); g.addColorStop(1, 'rgba(213,179,63,0)'); return g; } }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { ...tooltipBase, callbacks: { label: c => ` Cumulative net: ${fmt(c.parsed.y)}` } } },
                scales: { x: { grid: { display: false }, ticks: { font: { size: 10.5, weight: '600' } } }, y: { grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, callback: v => 'N$' + v.toLocaleString() } } } },
        });
    })();
})();
