import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

document.addEventListener('DOMContentLoaded', () => {
    const line = document.getElementById('hms-income-expense-chart');
    if (line && window.hmsCharts?.monthlyIncomeExpense) {
        const rows = window.hmsCharts.monthlyIncomeExpense;
        new Chart(line, {
            type: 'line',
            data: {
                labels: rows.map((r) => r.month),
                datasets: [
                    { label: 'Income', data: rows.map((r) => Number(r.income)), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.1)', tension: 0.2, fill: true },
                    { label: 'Expense', data: rows.map((r) => Number(r.expense)), borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.1)', tension: 0.2, fill: true },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
        });
    }

    const donut = document.getElementById('hms-income-module-chart');
    if (donut && window.hmsCharts?.incomeByModule) {
        const rows = window.hmsCharts.incomeByModule;
        new Chart(donut, {
            type: 'doughnut',
            data: {
                labels: rows.map((r) => r.label),
                datasets: [{ data: rows.map((r) => Number(r.total)), backgroundColor: ['#4f46e5','#059669','#d97706','#dc2626','#7c3aed','#0891b2','#65a30d','#be123c'] }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
        });
    }
});
