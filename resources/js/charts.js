import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

document.addEventListener('DOMContentLoaded', () => {
    const chartText = '#5f7075';
    const chartGrid = 'rgba(217, 227, 225, 0.75)';

    const line = document.getElementById('hms-income-expense-chart');
    if (line && window.hmsCharts?.monthlyIncomeExpense) {
        const rows = window.hmsCharts.monthlyIncomeExpense;
        new Chart(line, {
            type: 'line',
            data: {
                labels: rows.map((r) => r.month),
                datasets: [
                    { label: 'Income', data: rows.map((r) => Number(r.income)), borderColor: '#2f7d66', backgroundColor: 'rgba(47,125,102,0.10)', tension: 0.25, borderWidth: 2, pointRadius: 2, pointHoverRadius: 4, fill: true },
                    { label: 'Expense', data: rows.map((r) => Number(r.expense)), borderColor: '#b7791f', backgroundColor: 'rgba(183,121,31,0.08)', tension: 0.25, borderWidth: 2, pointRadius: 2, pointHoverRadius: 4, fill: true },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: { legend: { position: 'bottom', labels: { color: chartText, usePointStyle: true, boxWidth: 8, padding: 18 } } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: chartText } },
                    y: { beginAtZero: true, grid: { color: chartGrid }, ticks: { color: chartText } },
                },
            },
        });
    }

    const donut = document.getElementById('hms-income-module-chart');
    if (donut && window.hmsCharts?.incomeByModule) {
        const rows = window.hmsCharts.incomeByModule;
        new Chart(donut, {
            type: 'doughnut',
            data: {
                labels: rows.map((r) => r.label),
                datasets: [{ data: rows.map((r) => Number(r.total)), backgroundColor: ['#124b56','#2f7d66','#b7791f','#4c7d8a','#5a929c','#8ab6bd','#8ea3a5','#b45454'], borderColor: '#ffffff', borderWidth: 2, hoverOffset: 5 }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: chartText, usePointStyle: true, boxWidth: 8, padding: 16 } } } },
        });
    }
});
