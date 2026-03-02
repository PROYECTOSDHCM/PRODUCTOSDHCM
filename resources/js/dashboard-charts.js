import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);

const { equityData, monthlyStats, pairDistribution } = window.dashboardCharts;

// 1. Curva de equity (línea)
new Chart(document.getElementById('equityChart'), {
    type: 'line',
    data: {
        labels: equityData.map(d => d.date),
        datasets: [{
            label: 'Equity',
            data: equityData.map(d => d.equity),
            borderColor: '#16a34a',
            backgroundColor: 'rgba(22,163,74,0.08)',
            fill: true,
            tension: 0.3,
            pointRadius: equityData.length > 50 ? 0 : 3,
        }],
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { grid: { color: '#f3f4f6' } } },
    },
});

// 2. Wins vs losses por mes (barras agrupadas)
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: monthlyStats.map(d => d.month),
        datasets: [
            { label: 'Wins',   data: monthlyStats.map(d => d.wins),   backgroundColor: '#16a34a' },
            { label: 'Losses', data: monthlyStats.map(d => d.losses), backgroundColor: '#dc2626' },
        ],
    },
    options: {
        plugins: { legend: { position: 'bottom' } },
        scales: { x: { stacked: false } },
    },
});

// 3. Distribución de pares (pie)
const palette = ['#6366f1', '#0ea5e9', '#f59e0b', '#10b981', '#f43f5e', '#8b5cf6', '#14b8a6', '#f97316'];
new Chart(document.getElementById('pairChart'), {
    type: 'pie',
    data: {
        labels: pairDistribution.map(d => d.pair),
        datasets: [{
            data: pairDistribution.map(d => d.count),
            backgroundColor: palette.slice(0, pairDistribution.length),
        }],
    },
    options: {
        plugins: { legend: { position: 'bottom' } },
    },
});
