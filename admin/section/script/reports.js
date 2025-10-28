// Initialize reports page
window.initReportsPage = function() {
    console.log('📊 Initializing reports page...');
    
    // Initialize all charts
    initAttendanceChart();
    initRevenueChart();
    initPeakHoursChart();
    initPlanDistributionChart();
    
    console.log('✅ Reports page initialized');
};

// Initialize Attendance Trend Chart
function initAttendanceChart() {
    const chartData = document.getElementById('reports-chart-data');
    if (!chartData) return;
    
    const labels = JSON.parse(chartData.getAttribute('data-attendance-labels') || '[]');
    const values = JSON.parse(chartData.getAttribute('data-attendance-values') || '[]');
    
    const ctx = document.getElementById('attendanceChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels.map(date => {
                const d = new Date(date);
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }),
            datasets: [{
                label: 'Daily Check-ins',
                data: values,
                borderColor: '#3498db',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#3498db',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#fff',
                        font: { size: 12 }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#3498db',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#888',
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: '#888'
                    },
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    }
                }
            }
        }
    });
    
    console.log('✅ Attendance chart initialized');
}

// Initialize Revenue Trend Chart
function initRevenueChart() {
    const chartData = document.getElementById('reports-chart-data');
    if (!chartData) return;
    
    const labels = JSON.parse(chartData.getAttribute('data-revenue-labels') || '[]');
    const values = JSON.parse(chartData.getAttribute('data-revenue-values') || '[]');
    
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels.map(date => {
                const d = new Date(date);
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }),
            datasets: [{
                label: 'Daily Revenue (₱)',
                data: values,
                backgroundColor: 'rgba(46, 204, 113, 0.8)',
                borderColor: '#27ae60',
                borderWidth: 2,
                borderRadius: 8,
                hoverBackgroundColor: 'rgba(46, 204, 113, 1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#fff',
                        font: { size: 12 }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#27ae60',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: ₱' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#888',
                        callback: function(value) {
                            return '₱' + value;
                        }
                    },
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: '#888'
                    },
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    }
                }
            }
        }
    });
    
    console.log('✅ Revenue chart initialized');
}

// Initialize Peak Hours Chart
function initPeakHoursChart() {
    const chartData = document.getElementById('reports-chart-data');
    if (!chartData) return;
    
    const peakHours = JSON.parse(chartData.getAttribute('data-peak-hours') || '[]');
    
    const ctx = document.getElementById('peakHoursChart');
    if (!ctx) return;
    
    const labels = peakHours.map(item => {
        const hour = parseInt(item.hour);
        return (hour % 12 || 12) + ' ' + (hour < 12 ? 'AM' : 'PM');
    });
    const values = peakHours.map(item => item.visits);
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#ff7f50', '#3498db', '#2ecc71', '#f39c12',
                    '#9b59b6', '#e74c3c', '#1abc9c', '#34495e',
                    '#16a085', '#27ae60', '#2980b9', '#8e44ad'
                ],
                borderWidth: 2,
                borderColor: '#23252a'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        color: '#fff',
                        font: { size: 10 },
                        padding: 10
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#ff7f50',
                    borderWidth: 1
                }
            }
        }
    });
    
    console.log('✅ Peak hours chart initialized');
}

// Initialize Plan Distribution Chart
function initPlanDistributionChart() {
    const chartData = document.getElementById('reports-chart-data');
    if (!chartData) return;
    
    const planData = JSON.parse(chartData.getAttribute('data-plan-distribution') || '[]');
    
    const ctx = document.getElementById('planChart');
    if (!ctx) return;
    
    const labels = planData.map(item => item.plan_name);
    const values = planData.map(item => item.member_count);
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#ff7f50', '#3498db', '#2ecc71', '#f39c12',
                    '#9b59b6', '#e74c3c', '#1abc9c', '#34495e'
                ],
                borderWidth: 2,
                borderColor: '#23252a'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        color: '#fff',
                        font: { size: 10 },
                        padding: 10
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#ff7f50',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed + ' members';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✅ Plan distribution chart initialized');
}

// Apply date filter
window.applyDateFilter = function() {
    const startDate = document.getElementById('reportStartDate').value;
    const endDate = document.getElementById('reportEndDate').value;
    
    if (!startDate || !endDate) {
        Swal.fire({
            title: 'Invalid Date Range',
            text: 'Please select both start and end dates',
            icon: 'warning',
            confirmButtonColor: '#ff7f50',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    if (new Date(startDate) > new Date(endDate)) {
        Swal.fire({
            title: 'Invalid Date Range',
            text: 'Start date must be before end date',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    // Reload reports with new date range
    Swal.fire({
        title: 'Loading Reports...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch(`section/reports.php?start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('admin-main-content').innerHTML = html;
            Swal.close();
            
            // Reinitialize
            if (typeof window.initReportsPage === 'function') {
                window.initReportsPage();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Failed to load reports',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

// Download chart as image
window.downloadChart = function(chartId, filename) {
    const canvas = document.getElementById(chartId);
    if (!canvas) return;
    
    const url = canvas.toDataURL('image/png');
    const link = document.createElement('a');
    link.download = `${filename}_${new Date().toISOString().split('T')[0]}.png`;
    link.href = url;
    link.click();
    
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        background: '#23252a',
        color: '#fff'
    });
    
    Toast.fire({
        icon: 'success',
        title: 'Chart downloaded'
    });
};

// Export table to CSV
window.exportTable = function(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => {
            // Get text content, clean it
            let text = col.textContent.trim();
            // Remove extra whitespace
            text = text.replace(/\s+/g, ' ');
            // Escape quotes
            text = text.replace(/"/g, '""');
            // Wrap in quotes
            rowData.push('"' + text + '"');
        });
        csv.push(rowData.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `${filename}_${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
    window.URL.revokeObjectURL(url);
    
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        background: '#23252a',
        color: '#fff'
    });
    
    Toast.fire({
        icon: 'success',
        title: 'CSV exported successfully'
    });
};

// Export report to PDF (using browser print)
window.exportReport = function(format) {
    Swal.fire({
        title: 'Export to PDF?',
        html: `
            <p>This will open the print dialog.</p>
            <p><strong>Instructions:</strong></p>
            <ol style="text-align: left; padding-left: 20px;">
                <li>Choose "Save as PDF" as printer</li>
                <li>Adjust page settings if needed</li>
                <li>Click "Save"</li>
            </ol>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#ff7f50',
        confirmButtonText: 'Continue',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.print();
        }
    });
};
// Print report
window.printReport = function() {
    window.print();
};

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initReportsPage);
} else {
    window.initReportsPage();
}