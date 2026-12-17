/* ============================================================
   SuluSU Voice — Analytics Charts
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

    /* ---------- Helper: build palette ---------- */
    const palette = [
        '#4F46E5','#14B8A6','#8B5CF6','#3B82F6',
        '#F59E0B','#10B981','#EF4444','#64748B',
        '#0EA5E9','#D946EF','#22C55E','#EAB308'
    ];

    /* ============================================================
       1. MONTHLY TREND (12 months, line)
       ============================================================ */
    const trendEl = document.getElementById('monthlyTrendChart');
    const trendData = parseData('monthlyTrendData');
    if (trendEl && trendData) {
        const ctx = trendEl.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, 260);
        grad.addColorStop(0, 'rgba(79,70,229,.28)');
        grad.addColorStop(1, 'rgba(79,70,229,.02)');
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [{
                    label: 'Complaints',
                    data: trendData.values,
                    borderColor: '#4F46E5',
                    backgroundColor: grad,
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
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#94A3B8' },
                         grid: { color: '#F1F5F9' }, border: { display: false } },
                    x: { ticks: { color: '#94A3B8' }, grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    /* ============================================================
       2. STATUS DISTRIBUTION (doughnut)
       ============================================================ */
    const statusEl = document.getElementById('statusDonutChart');
    const statusData = parseData('statusDonutData');
    if (statusEl && statusData) {
        new Chart(statusEl, {
            type: 'doughnut',
            data: {
                labels: statusData.labels,
                datasets: [{
                    data: statusData.values,
                    backgroundColor: statusData.colors || palette,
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
                    tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 }
                }
            }
        });
    }

    /* ============================================================
       3. DEPARTMENT WORKLOAD (horizontal bar)
       ============================================================ */
    const deptEl = document.getElementById('deptBarChart');
    const deptData = parseData('deptBarData');
    if (deptEl && deptData) {
        new Chart(deptEl, {
            type: 'bar',
            data: {
                labels: deptData.labels,
                datasets: [{
                    label: 'Complaints',
                    data: deptData.values,
                    backgroundColor: palette,
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 20
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8, displayColors: false }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0, color: '#94A3B8' },
                         grid: { color: '#F1F5F9' }, border: { display: false } },
                    y: { ticks: { color: '#64748B', font: { size: 11 } },
                         grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    /* ============================================================
       4. PRIORITY SPLIT (pie)
       ============================================================ */
    const prioEl = document.getElementById('priorityPieChart');
    const prioData = parseData('priorityPieData');
    if (prioEl && prioData) {
        new Chart(prioEl, {
            type: 'pie',
            data: {
                labels: prioData.labels,
                datasets: [{
                    data: prioData.values,
                    backgroundColor: ['#64748B', '#3B82F6', '#F59E0B', '#EF4444'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } },
                    tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 }
                }
            }
        });
    }

    /* ============================================================
       5. SATISFACTION DISTRIBUTION (bar)
       ============================================================ */
    const satEl = document.getElementById('satisfactionBarChart');
    const satData = parseData('satisfactionBarData');
    if (satEl && satData) {
        new Chart(satEl, {
            type: 'bar',
            data: {
                labels: satData.labels,
                datasets: [{
                    label: 'Ratings',
                    data: satData.values,
                    backgroundColor: ['#EF4444','#F59E0B','#EAB308','#22C55E','#10B981'],
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8, displayColors: false }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#94A3B8' },
                         grid: { color: '#F1F5F9' }, border: { display: false } },
                    x: { ticks: { color: '#64748B' }, grid: { display: false }, border: { display: false } }
                }
            }
        });
    }
});