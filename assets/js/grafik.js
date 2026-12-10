document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
    if (typeof Chart === 'undefined') return;

    var type = canvas.dataset.chart;
    var style = type === 'line'
        ? {
            borderColor: '#F59E0B',
            backgroundColor: 'rgba(245, 158, 11, 0.08)',
            borderWidth: 2.5,
            pointBackgroundColor: '#F59E0B',
            pointRadius: 4,
            fill: true,
            tension: 0.3
        }
        : { backgroundColor: '#F59E0B', borderRadius: 6, borderWidth: 0 };

    new Chart(canvas, {
        type: type,
        data: {
            labels: JSON.parse(canvas.dataset.labels),
            datasets: [Object.assign({
                label: 'Omset',
                data: JSON.parse(canvas.dataset.values)
            }, style)]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (item) {
                            return 'Rp ' + item.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    ticks: {
                        color: '#64748B',
                        callback: function (value) { return 'Rp ' + (value / 1000).toFixed(0) + 'rb'; }
                    },
                    grid: { color: '#F1F5F9' }
                },
                x: { ticks: { color: '#64748B' }, grid: { display: type === 'line' } }
            }
        }
    });
});
