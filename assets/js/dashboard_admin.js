/* ============================================================
   SuluSU Voice — Admin Dashboard Charts
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.warn('Chart.js not loaded.');
        return;
    }

    Chart.defaults.font.family = "'Inter', 'Poppins', sans-serif";
    Chart.defaults.font.size   = 12;
    Chart.defaults.color       = '#64748B';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth     = 10;

    function parseData(id) {
        const el = document.getElementById(id);
        if (!el) return null;
        try { return JSON.parse(el.dataset.chart); } catch (e) { return null; }
    }

    /* ---------- Status doughnut ---------- */
    const statusCanvas = document.getElementById('statusChart');
    const statusData   = parseData('statusChartData');
    if (statusCanvas && statusData) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusData.labels,
                datasets: [{
                    data: statusData.values,
                    backgroundColor: [
                        '#3B82F6','#64748B','#4F46E5','#8B5CF6',
                        '#F59E0B','#10B981','#EF4444','#0F172A'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } },
                    tooltip: {
                        backgroundColor: '#0F172A', padding: 10,
                        cornerRadius: 8, titleFont: { weight: '600' }
                    }
                }
            }
        });
    }

    /* ---------- Monthly trend line ---------- */
    const trendCanvas = document.getElementById('trendChart');
    const trendData   = parseData('trendChartData');
    if (trendCanvas && trendData) {
        const ctx = trendCanvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 260);
        gradient.addColorStop(0, 'rgba(79,70,229,.28)');
        gradient.addColorStop(1, 'rgba(79,70,229,.02)');

        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [{
                    label: 'Complaints',
                    data: trendData.values,
                    borderColor: '#4F46E5',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.38,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4F46E5',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A', padding: 10,
                        cornerRadius: 8, displayColors: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: '#94A3B8' },
                        grid: { color: '#F1F5F9' },
                        border: { display: false }
                    },
                    x: {
                        ticks: { color: '#94A3B8' },
                        grid: { display: false },
                        border: { display: false }
                    }
                }
            }
        });
    }

    /* ---------- Category bar ---------- */
    const catCanvas = document.getElementById('categoryChart');
    const catData   = parseData('categoryChartData');
    if (catCanvas && catData) {
        new Chart(catCanvas, {
            type: 'bar',
            data: {
                labels: catData.labels,
                datasets: [{
                    label: 'Complaints',
                    data: catData.values,
                    backgroundColor: [
                        '#4F46E5','#14B8A6','#8B5CF6','#3B82F6',
                        '#F59E0B','#10B981','#EF4444','#64748B'
                    ],
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A', padding: 10,
                        cornerRadius: 8, displayColors: false
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: '#94A3B8' },
                        grid: { color: '#F1F5F9' },
                        border: { display: false }
                    },
                    y: {
                        ticks: { color: '#64748B', font: { size: 11 } },
                        grid: { display: false },
                        border: { display: false }
                    }
                }
            }
        });
    }
});