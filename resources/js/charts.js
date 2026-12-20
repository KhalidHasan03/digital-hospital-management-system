import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const palette = {
    brand: '#0f766e',
    brandSoft: 'rgba(15, 118, 110, 0.12)',
    success: '#15803d',
    successSoft: 'rgba(21, 128, 61, 0.10)',
    warning: '#b45309',
    warningSoft: 'rgba(180, 83, 9, 0.10)',
    danger: '#be123c',
    dangerSoft: 'rgba(190, 18, 60, 0.08)',
    info: '#0369a1',
    slate: '#64748b',
    grid: 'rgba(226, 232, 240, 0.9)',
    series: ['#0f766e', '#14b8a6', '#0ea5e9', '#64748b', '#f59e0b', '#e11d48', '#84cc16', '#6366f1'],
};

const numberValue = (value) => {
    const n = Number(value ?? 0);
    return Number.isFinite(n) ? n : 0;
};

const hasData = (rows) => Array.isArray(rows) && rows.length > 0;

function renderIncomeExpenseChart() {
    const el = document.getElementById('hms-income-expense-chart');
    const rows = window.hmsCharts?.monthlyIncomeExpense;
    if (!(el instanceof HTMLCanvasElement) || !hasData(rows) || el.dataset.chartReady === '1') return;

    new Chart(el, {
        type: 'line',
        data: {
            labels: rows.map((r) => r.month ?? ''),
            datasets: [
                { label: 'Income', data: rows.map((r) => numberValue(r.income)), borderColor: palette.success, backgroundColor: palette.successSoft, tension: 0.3, borderWidth: 2, pointRadius: 2, pointHoverRadius: 4, fill: true },
                { label: 'Expense', data: rows.map((r) => numberValue(r.expense)), borderColor: palette.warning, backgroundColor: palette.warningSoft, borderDash: [5, 4], tension: 0.3, borderWidth: 2, pointRadius: 2, pointHoverRadius: 4, fill: false },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { position: 'bottom', labels: { color: palette.slate, usePointStyle: true, boxWidth: 8, padding: 18 } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: palette.slate, maxTicksLimit: 12 } },
                y: { beginAtZero: true, grid: { color: palette.grid }, ticks: { color: palette.slate } },
            },
        },
    });
    el.dataset.chartReady = '1';
}

function renderIncomeByModuleChart() {
    const el = document.getElementById('hms-income-module-chart');
    const rows = window.hmsCharts?.incomeByModule;
    if (!(el instanceof HTMLCanvasElement) || !hasData(rows) || el.dataset.chartReady === '1') return;

    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: rows.map((r) => r.label ?? 'Module'),
            datasets: [{
                data: rows.map((r) => numberValue(r.total)),
                backgroundColor: rows.map((_, i) => palette.series[i % palette.series.length]),
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 4,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: { legend: { display: false } },
        },
    });
    el.dataset.chartReady = '1';
}

function initHmsCharts() {
    renderIncomeExpenseChart();
    renderIncomeByModuleChart();
}

document.addEventListener('DOMContentLoaded', initHmsCharts);
document.addEventListener('livewire:navigated', initHmsCharts);
