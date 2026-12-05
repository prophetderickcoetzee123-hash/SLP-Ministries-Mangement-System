/* Springs of Life — executive dashboard charts (Chart.js) */
(function () {
    'use strict';

    const data = window.__CHARTS__;
    if (!data) return;

    const NAVY = '#10245C', ROYAL = '#173B89', BLUE = '#2866C9',
          PERI = '#91A9E7', PALE = '#EAF0FC', GOLD = '#D5B33F',
          GREEN = '#269A68', ORANGE = '#E5A12A', RED = '#D94B54',
          GRID = 'rgba(145,169,231,.25)';

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'Segoe UI', 'Inter', system-ui, sans-serif";
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#5A6B8C';
        Chart.defaults.borderColor = 'rgba(145,169,231,.18)';
        Chart.defaults.elements.line.borderWidth = 2;
        Chart.defaults.elements.point.radius = 0;
        Chart.defaults.elements.point.hoverRadius = 4;
        Chart.defaults.plugins.legend.labels.boxWidth = 10;
        Chart.defaults.plugins.legend.labels.boxHeight = 10;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.titleFont = { weight: '700', size: 12 };
        Chart.defaults.plugins.tooltip.bodyFont = { size: 11 };
    }

    const tooltipBase = {
        backgroundColor: '#0E1E4E', titleColor: '#fff', bodyColor: '#C7D2F2',
        borderColor: GOLD, borderWidth: 1, padding: 10, cornerRadius: 6,
    };
    const baseScales = {
        x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
        y: { beginAtZero: true, grid: { color: GRID }, ticks: { font: { size: 11 }, precision: 0 }, border: { display: false } },
    };
    const areaFill = (c, top, bottom) => {
        const { ctx, chartArea } = c.chart;
        if (!chartArea) return bottom;
        const g = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
        g.addColorStop(0, top); g.addColorStop(1, bottom);
        return g;
    };

    function lineChart(id, labels, values, color, fillTop) {
        const el = document.getElementById(id);
        if (!el || typeof Chart === 'undefined') return;
        new Chart(el, {
            type: 'line',
            data: { labels, datasets: [{
                data: values, borderColor: color, borderWidth: 3, tension: .42,
                // Single-point datasets (e.g. "This month" filter) need a visible marker.
                pointRadius: values.length === 1 ? 9 : 4,
                pointHoverRadius: values.length === 1 ? 12 : 7,
                pointBackgroundColor: '#fff', pointBorderColor: GOLD, pointBorderWidth: 2.5,
                fill: true,
                backgroundColor: (c) => areaFill(c, fillTop || 'rgba(40,102,201,.14)', 'rgba(40,102,201,0)'),
            }]},
            options: {
                responsive: true, maintainAspectRatio: false,
                animation: { duration: 1100, easing: 'easeOutQuart' },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: tooltipBase },
                scales: baseScales,
            },
        });
    }

    function doughnut(id, labels, values, colors, centerLabel, legendId) {
        const el = document.getElementById(id);
        if (!el || typeof Chart === 'undefined' || !values.length) return;
        const total = values.reduce((a, b) => a + b, 0);
        new Chart(el, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: colors, borderColor: '#fff', borderWidth: 3, hoverOffset: 8 }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '60%',
                animation: { animateRotate: true, duration: 1000 },
                plugins: { legend: { display: false }, tooltip: tooltipBase },
            },
            plugins: [{
                id: 'centerText',
                afterDraw(chart) {
                    const { ctx, chartArea } = chart;
                    const x = (chartArea.left + chartArea.right) / 2, y = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                    ctx.fillStyle = NAVY; ctx.font = '800 22px "Segoe UI", sans-serif';
                    ctx.fillText(centerLabel(total), x, y - 6);
                    ctx.fillStyle = '#71809B'; ctx.font = '600 10px "Segoe UI", sans-serif';
                    ctx.fillText('TOTAL', x, y + 14);
                    ctx.restore();
                },
            }],
        });
        if (legendId) {
            document.getElementById(legendId).innerHTML = labels.map((l, i) =>
                `<span><i style="background:${colors[i % colors.length]}"></i>${l} · ${total ? Math.round(values[i] / total * 100) : 0}%</span>`).join('');
        }
    }

    /* 1 — Membership growth */
    if (data.growth && data.growth.length) {
        lineChart('growthChart', data.growth.map(d => d.label), data.growth.map(d => +d.joined), ROYAL);
    } else {
        const el = document.getElementById('growthChart');
        if (el) el.parentElement.innerHTML = '<p class="empty-state" style="padding:40px;text-align:center">No new members in this period.</p>';
    }

    /* 2 — Visitors vs returning (grouped bars) */
    const vEl = document.getElementById('visitorsChart');
    if (vEl && typeof Chart !== 'undefined' && data.visitors && data.visitors.length) {
        new Chart(vEl, {
            type: 'bar',
            data: {
                labels: data.visitors.map(d => d.label),
                datasets: [
                    { label: 'First-time', data: data.visitors.map(d => +d.first_time), backgroundColor: ROYAL, borderRadius: 5, maxBarThickness: 22 },
                    { label: 'Returning',  data: data.visitors.map(d => +d.returning_visitors),  backgroundColor: PERI, borderRadius: 5, maxBarThickness: 22 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, boxHeight: 11, usePointStyle: true, font: { size: 11, weight: '600' } } }, tooltip: tooltipBase },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
                    y: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, precision: 0 } },
                },
            },
        });
    }

    /* 3 — Church attendance trend */
    if (data.attendance && data.attendance.length) {
        lineChart('attendanceChart',
            data.attendance.map(d => d.label),
            data.attendance.map(d => +d.present),
            BLUE, 'rgba(40,102,201,.22)');
    }

    /* 4 — GEN12 doughnut */
    if (data.gen12 && data.gen12.length) {
        const palette = [ROYAL, BLUE, PERI, GOLD, '#5476C5', GREEN];
        doughnut('gen12Chart',
            data.gen12.map(g => g.group_name),
            data.gen12.map(g => +g.present),
            palette,
            t => t,
            'gen12Legend');
    }

    /* 5 — Academy status doughnut */
    if (data.academyStatus && data.academyStatus.length) {
        const labelMap = { enrolled: 'Enrolled', in_progress: 'In Progress', completed: 'Completed', paused: 'Paused' };
        const colorMap = { enrolled: PERI, in_progress: BLUE, completed: GREEN, paused: ORANGE };
        const order = ['in_progress', 'enrolled', 'completed', 'paused'];
        const rows = order.map(k => data.academyStatus.find(r => r.status === k)).filter(Boolean);
        doughnut('academyChart',
            rows.map(r => labelMap[r.status] || r.status),
            rows.map(r => +r.total),
            rows.map(r => colorMap[r.status] || PERI),
            t => t,
            'academyLegend');
    }

    /* 6 — Training progress by level (horizontal bars) */
    const lEl = document.getElementById('levelChart');
    if (lEl && typeof Chart !== 'undefined' && data.byLevel && data.byLevel.length) {
        new Chart(lEl, {
            type: 'bar',
            data: {
                labels: data.byLevel.map(d => 'L' + d.level),
                datasets: [{
                    label: 'Avg progress %',
                    data: data.byLevel.map(d => +d.avg_progress),
                    backgroundColor: (c) => { const stops = [ROYAL, BLUE, PERI, GOLD, GREEN]; return stops[c.dataIndex % stops.length]; },
                    borderRadius: 3, borderSkipped: false, maxBarThickness: 38,
                }],
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { ...tooltipBase, callbacks: { label: c => ` ${c.parsed.x}% avg progress · ${data.byLevel[c.dataIndex].learners} learners` } } },
                scales: {
                    x: { beginAtZero: true, max: 100, grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, callback: v => v + '%' } },
                    y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
                },
            },
        });
    }

    /* 7 — Follow-up doughnut */
    if (data.followStatus && data.followStatus.length) {
        const labelMap = { completed: 'Completed', pending: 'Pending', scheduled: 'Scheduled', cancelled: 'Cancelled' };
        const colorMap = { completed: GREEN, pending: ORANGE, scheduled: BLUE, cancelled: '#C3CBDB' };
        const order = ['completed', 'scheduled', 'pending', 'cancelled'];
        const rows = order.map(k => data.followStatus.find(r => r.status === k)).filter(Boolean);
        doughnut('followChart',
            rows.map(r => labelMap[r.status] || r.status),
            rows.map(r => +r.total),
            rows.map(r => colorMap[r.status] || PERI),
            t => t,
            'followLegend');
    }

    /* 8 — Department performance (horizontal progress bars as bar chart) */
    const dEl = document.getElementById('lanesChart');
    if (dEl && typeof Chart !== 'undefined' && data.lanes && data.lanes.length) {
        const laneColors = { on_track: GREEN, attention: ORANGE, intervention: RED, completed: BLUE, pending: PERI };
        new Chart(dEl, {
            type: 'bar',
            data: {
                labels: data.lanes.map(l => l.name),
                datasets: [{
                    label: 'Progress %',
                    data: data.lanes.map(l => +l.current_pct),
                    backgroundColor: data.lanes.map(l => laneColors[l.status] || PERI),
                    borderRadius: 3, borderSkipped: false, maxBarThickness: 26,
                }],
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltipBase, callbacks: {
                        label: c => ` ${c.parsed.x}% complete · ${data.lanes[c.dataIndex].pending_issues} pending issue(s)`,
                        afterLabel: c => ' ' + (data.lanes[c.dataIndex].status || '').replace('_', ' '),
                    } },
                },
                scales: {
                    x: { beginAtZero: true, max: 100, grid: { color: GRID }, border: { display: false }, ticks: { font: { size: 11 }, callback: v => v + '%' } },
                    y: { grid: { display: false }, ticks: { font: { size: 10.5, weight: '600' } } },
                },
            },
        });
    }

    /* 9 — Engagement heatmap (weekday activity, last 12 weeks) */
    renderHeatmap(data.heatmap || []);

    /* 10 — KPI sparklines */
    const spark = (id, color, values) => {
        const el = document.getElementById(id);
        if (!el || typeof Chart === 'undefined' || !values.length) return;
        new Chart(el, {
            type: 'line',
            data: { labels: values.map((_, i) => i), datasets: [{ data: values, borderColor: color, borderWidth: 2, tension: .45, pointRadius: 0, fill: true,
                backgroundColor: (c) => areaFill(c, color + '2E', color + '00') }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false } }, animation: { duration: 800 } },
        });
    };
    const growthVals = (data.growth || []).map(d => +d.joined);
    spark('sparkMembers', ROYAL, growthVals.length ? growthVals : [1, 2, 1, 3, 2, 4]);
    const attVals = (data.attendance || []).map(d => +d.present);
    spark('sparkAttendance', BLUE, attVals.length ? attVals.slice(-8) : [100, 120, 140, 160, 180, 200]);

    /* 11 — Department radar */
    (function(){
        const el=document.getElementById('radarChart'); if(!el||typeof Chart==='undefined')return;
        const rows=data.radar||[]; if(!rows.length)return;
        new Chart(el,{type:'radar',data:{labels:rows.map(r=>r.name),datasets:[{label:'Completion %',data:rows.map(r=>+r.pct),borderColor:GOLD,backgroundColor:'rgba(201,162,39,.18)',pointBackgroundColor:GOLD,borderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{r:{min:0,max:100,ticks:{display:false},grid:{color:GRID}}}}});
    })();

    /* 12 — Level test score trend */
    lineChart('testTrendChart',(data.testTrend||[]).map(d=>d.label),(data.testTrend||[]).map(d=>+d.avg_pct),GOLD,true);

    /* 13 — Member categories doughnut */
    doughnut('categoryChart',(data.categories||[]).map(d=>d.cat),(data.categories||[]).map(d=>+d.total),[ROYAL,BLUE,GREEN,GOLD,ORANGE],'Members','categoryLegend');

    /* 14 — Topic completion funnel (bar) */
    (function(){
        const el=document.getElementById('funnelChart'); if(!el||typeof Chart==='undefined')return;
        const rows=data.funnel||[]; if(!rows.length)return;
        new Chart(el,{type:'bar',data:{labels:rows.map(r=>'L'+r.level_id),datasets:[{label:'Completed',data:rows.map(r=>+r.done),backgroundColor:GREEN,borderRadius:4},{label:'Remaining',data:rows.map(r=>Math.max(0,+r.total_lessons-+r.done)),backgroundColor:'rgba(145,169,231,.25)',borderRadius:4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{labels:{color:'#71809B'}}},scales:{x:{stacked:true,grid:{display:false}},y:{stacked:true,grid:{color:GRID},beginAtZero:true}}}});
    })();

    function renderHeatmap(rows) {
        const el = document.getElementById('heatmap');
        if (!el) return;
        // DAYOFWEEK: 1=Sun..7=Sat → display Mon..Sun order.
        const order = [2, 3, 4, 5, 6, 7, 1];
        const names = { 1: 'Sun', 2: 'Mon', 3: 'Tue', 4: 'Wed', 5: 'Thu', 6: 'Fri', 7: 'Sat' };
        const byDay = {};
        let max = 0;
        rows.forEach(r => { byDay[+r.wd] = +r.activity; if (+r.activity > max) max = +r.activity; });
        el.innerHTML = order.map(wd => {
            const v = byDay[wd] || 0;
            const level = max ? Math.min(4, Math.floor(v / max * 4.999)) : 0;
            return `<div class="hm-cell hm-l${level}" title="${names[wd]}: ${v} activities"><span class="hm-label">${names[wd]}</span></div>`;
        }).join('');
    }
})();
