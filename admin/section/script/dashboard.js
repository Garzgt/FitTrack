
let attendanceTrendChart = null;
let membershipStatusChart = null;
let revenueTrendChart = null;

// Refresh dashboard
window.refreshDashboard = function() {
    console.log('🔄 Refreshing dashboard...');
    if (typeof loadAdminSection === 'function') {
        loadAdminSection('dashboard');
    } else {
        location.reload();
    }
};

// Export chart (placeholder function)
window.exportChart = function(chartType) {
    console.log('📊 Exporting chart:', chartType);
    Swal.fire({
        title: 'Export Chart',
        text: `Export ${chartType} chart as image`,
        icon: 'info',
        confirmButtonColor: '#ff7f50',
        background: '#18191c',
        color: '#fff'
    });
};

// Initialize dashboard
window.initDashboard = function() {
    console.log('📊 Initializing dashboard...');
    
    // Get chart data from hidden div
    const chartDataEl = document.getElementById('chart-data');
    if (!chartDataEl) {
        console.error('Chart data element not found');
        return;
    }
    
    const attendanceValues = JSON.parse(chartDataEl.getAttribute('data-attendance-values') || '[]');
    const attendanceLabels = JSON.parse(chartDataEl.getAttribute('data-attendance-labels') || '[]');
    const statusData = JSON.parse(chartDataEl.getAttribute('data-status-data') || '[]');
    const statusLabels = JSON.parse(chartDataEl.getAttribute('data-status-labels') || '[]');
    const revenueValues = JSON.parse(chartDataEl.getAttribute('data-revenue-values') || '[]');
    const revenueLabels = JSON.parse(chartDataEl.getAttribute('data-revenue-labels') || '[]');
    
    console.log('📈 Chart data loaded:', {
        attendance: attendanceValues,
        status: statusData,
        revenue: revenueValues
    });
    
    // Initialize charts
    initAttendanceTrendChart(attendanceValues, attendanceLabels);
    initMembershipStatusChart(statusData, statusLabels);
    initRevenueTrendChart(revenueValues, revenueLabels);
    
    // Animate stat cards
    animateStatCards();
    
    console.log('✅ Dashboard initialized successfully');
};

// Attendance Trend Chart
function initAttendanceTrendChart(data, labels) {
    const ctx = document.getElementById('attendanceTrendChart');
    if (!ctx) return;
    
    if (attendanceTrendChart) {
        attendanceTrendChart.destroy();
    }
    
    attendanceTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Daily Attendance',
                data: data,
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderColor: '#3498db',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#3498db',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#3498db',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#18191c',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#3498db',
                    borderWidth: 2,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' members';
                        }
                    }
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
                        color: '#2a2c30',
                        borderColor: '#44474b'
                    }
                },
                x: {
                    ticks: {
                        color: '#888'
                    },
                    grid: {
                        color: '#2a2c30',
                        borderColor: '#44474b'
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
    
    console.log('✅ Attendance trend chart initialized');
}

// Membership Status Chart (Doughnut)
function initMembershipStatusChart(data, labels) {
    const ctx = document.getElementById('membershipStatusChart');
    if (!ctx) return;
    
    if (membershipStatusChart) {
        membershipStatusChart.destroy();
    }
    
    membershipStatusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
            datasets: [{
                data: data,
                backgroundColor: [
                    '#27ae60',
                    '#f39c12',
                    '#e74c3c'
                ],
                borderColor: '#23252a',
                borderWidth: 4,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#18191c',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#ff7f50',
                    borderWidth: 2,
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
    
    console.log('✅ Membership status chart initialized');
}

// Revenue Trend Chart
function initRevenueTrendChart(data, labels) {
    const ctx = document.getElementById('revenueTrendChart');
    if (!ctx) return;
    
    if (revenueTrendChart) {
        revenueTrendChart.destroy();
    }
    
    revenueTrendChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Monthly Revenue',
                data: data,
                backgroundColor: function(context) {
                    const gradient = context.chart.ctx.createLinearGradient(0, 0, 0, 400);
                    gradient.addColorStop(0, '#27ae60');
                    gradient.addColorStop(1, '#229954');
                    return gradient;
                },
                borderColor: '#27ae60',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#18191c',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#27ae60',
                    borderWidth: 2,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return '₱' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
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
                            return '₱' + value.toLocaleString();
                        }
                    },
                    grid: {
                        color: '#2a2c30',
                        borderColor: '#44474b'
                    }
                },
                x: {
                    ticks: {
                        color: '#888'
                    },
                    grid: {
                        display: false,
                        borderColor: '#44474b'
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
    
    console.log('✅ Revenue trend chart initialized');
}

// Animate stat cards with counting effect
function animateStatCards() {
    const statCards = document.querySelectorAll('.stat-card[data-stat]');
    
    statCards.forEach(card => {
        const valueEl = card.querySelector('.stat-value[data-value]');
        if (!valueEl) return;
        
        const targetValue = parseInt(valueEl.getAttribute('data-value')) || 0;
        const duration = 2000;
        const frameRate = 60;
        const totalFrames = (duration / 1000) * frameRate;
        const increment = targetValue / totalFrames;
        
        let currentValue = 0;
        let frame = 0;
        
        const counter = setInterval(() => {
            frame++;
            currentValue += increment;
            
            if (frame >= totalFrames) {
                currentValue = targetValue;
                clearInterval(counter);
            }
            
            // Format based on value type
            const statType = card.getAttribute('data-stat');
            if (statType === 'revenue') {
                valueEl.textContent = '₱' + Math.floor(currentValue).toLocaleString();
            } else {
                valueEl.textContent = Math.floor(currentValue);
            }
        }, 1000 / frameRate);
    });
    
    console.log('✅ Stat card animations started');
}

// Auto-initialize when script loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initDashboard);
} else {
    window.initDashboard();
}