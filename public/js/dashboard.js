document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    const palette = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1', '#20c997', '#fd7e14'];

    function read(id) {
        const el = document.getElementById(id);
        if (!el) {
            return null;
        }
        return {
            el: el,
            labels: JSON.parse(el.dataset.labels || '[]'),
            values: JSON.parse(el.dataset.values || '[]'),
        };
    }

    const months = read('chartMonths');
    if (months) {
        new Chart(months.el, {
            type: 'bar',
            data: {
                labels: months.labels,
                datasets: [{ label: 'Rendez-vous', data: months.values, backgroundColor: '#0d6efd' }],
            },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    }

    ['chartSpecialties', 'chartStatus'].forEach(function (id) {
        const d = read(id);
        if (!d) {
            return;
        }
        new Chart(d.el, {
            type: 'doughnut',
            data: {
                labels: d.labels,
                datasets: [{ data: d.values, backgroundColor: palette }],
            },
            options: { plugins: { legend: { position: 'bottom' } } },
        });
    });
});