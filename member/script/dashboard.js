// Initialize Member Dashboard
window.initMemberDashboard = function() {
    console.log('✅ Member Dashboard initialized');

    // Get chart data
    const chartDataDiv = document.getElementById('chart-data');
    if (chartDataDiv) {
        const labels = JSON.parse(chartDataDiv.getAttribute('data-labels'));
        const values = JSON.parse(chartDataDiv.getAttribute('data-values'));

        // Create Attendance Trend Chart
        const ctx = document.getElementById('attendanceTrendChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Check-ins',
                        data: values,
                        borderColor: '#ff7f50',
                        backgroundColor: 'rgba(255, 127, 80, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#ff7f50',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: true,
                            labels: {
                                color: '#e0e0e0',
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#23252a',
                            titleColor: '#fff',
                            bodyColor: '#e0e0e0',
                            borderColor: '#ff7f50',
                            borderWidth: 1,
                            padding: 12,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    return 'Check-ins: ' + context.parsed.y;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#aaa',
                                stepSize: 1,
                                callback: function(value) {
                                    if (Number.isInteger(value)) {
                                        return value;
                                    }
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)',
                                drawBorder: false
                            }
                        },
                        x: {
                            ticks: {
                                color: '#aaa',
                                maxRotation: 45,
                                minRotation: 0
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)',
                                drawBorder: false
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        }
    }

    // Animate stat values on load
    animateStatValues();

    // Add click handlers for quick actions
    initQuickActions();
};

// Animate counting numbers
function animateStatValues() {
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(stat => {
        const text = stat.textContent.trim();
        const isNumber = !isNaN(text);
        
        if (isNumber) {
            const target = parseInt(text);
            let current = 0;
            const increment = target / 50;
            const duration = 1000;
            const stepTime = duration / 50;
            
            stat.textContent = '0';
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    stat.textContent = target;
                    clearInterval(timer);
                } else {
                    stat.textContent = Math.floor(current);
                }
            }, stepTime);
        }
    });
}

// Initialize quick action buttons
function initQuickActions() {
    // Scan QR button
    const scanQRBtn = document.querySelector('[data-section="scanqr"]');
    if (scanQRBtn) {
        scanQRBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof loadMemberSection === 'function') {
                loadMemberSection('scanqr');
                if (typeof setActiveMemberNav === 'function') {
                    setActiveMemberNav('scanqr');
                }
            }
        });
    }

    // View all attendance button
    const viewAllBtn = document.querySelector('.btn-view-all[data-section="attendance"]');
    if (viewAllBtn) {
        viewAllBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof loadMemberSection === 'function') {
                loadMemberSection('attendance');
                if (typeof setActiveMemberNav === 'function') {
                    setActiveMemberNav('attendance');
                }
            }
        });
    }

    // Add hover effect to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
}

// Auto-refresh dashboard every 5 minutes
setInterval(() => {
    const currentSection = document.querySelector('.nav-link.active');
    if (currentSection && currentSection.getAttribute('data-section') === 'dashboard') {
        console.log('🔄 Auto-refreshing dashboard...');
        if (typeof loadMemberSection === 'function') {
            loadMemberSection('dashboard');
        }
    }
}, 300000); // 5 minutes