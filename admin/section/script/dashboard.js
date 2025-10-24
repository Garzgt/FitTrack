function renderAttendanceTrend() {
    const ctx = document.getElementById('attendanceTrendChart');
    if (!ctx) {
        console.error('Chart canvas not found!');
        return;
    }

    // Debug: Show the data and labels in the console
    console.log('dashboardTrendData:', window.dashboardTrendData);
    console.log('dashboardTrendLabels:', window.dashboardTrendLabels);

    const data = window.dashboardTrendData || [];
    const labels = window.dashboardTrendLabels || [];

    // Debug: Check if data and labels are arrays and have values
    if (!Array.isArray(data) || !Array.isArray(labels)) {
        console.error('dashboardTrendData or dashboardTrendLabels is not an array!');
        return;
    }
    if (data.length === 0 || labels.length === 0) {
        console.warn('dashboardTrendData or dashboardTrendLabels is empty!');
    }

    // Destroy previous chart instance if it exists (important for AJAX reloads)
    if (window.attendanceChart) {
        window.attendanceChart.destroy();
    }

    try {
        window.attendanceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Attendance',
                    data: data,
                    borderColor: '#ff7f50',
                    backgroundColor: 'rgba(255,127,80,0.08)',
                    tension: 0.4,
                    pointBackgroundColor: '#ff7f50',
                    pointRadius: 4,
                    fill: true
                }]
            },
            options: {
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { color: '#333' },
                        ticks: { color: '#fff' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#333' },
                        ticks: { color: '#fff', stepSize: 1 }
                    }
                }
            }
        });
        console.log('Chart rendered successfully!');
    } catch (err) {
        console.error('Chart.js error:', err);
    }
}

// Always call the function after the dashboard section is loaded
renderAttendanceTrend();