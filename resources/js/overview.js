import Chart from 'chart.js/auto';

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const data = JSON.parse(canvas.dataset.chart);
    new Chart(canvas, {
        type: 'bar',
        data: { labels: Object.keys(data), datasets: [{ label: 'Records', data: Object.values(data), backgroundColor: '#6c3483', borderRadius: 6 }] },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } },
        },
    });
});
