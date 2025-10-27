// Global variables - Use window object to avoid redeclaration errors
if (!window.attendanceCharts) {
    window.attendanceCharts = {};
}

// Refresh attendance page
window.refreshAttendance = function() {
    console.log('🔄 Refreshing attendance page...');
    if (typeof loadAdminSection === 'function') {
        loadAdminSection('attendance');
    } else {
        location.reload();
    }
};

// Show QR Codes Modal
window.showQRCodes = function() {
    console.log('📱 Opening QR codes modal...');
    const modal = new bootstrap.Modal(document.getElementById('qrModal'));
    modal.show();
};

// Upload QR Code
window.uploadQRCode = function(type, input) {
    const file = input.files[0];
    if (!file) return;
    
    // Validate file type
    const allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
    if (!allowedTypes.includes(file.type)) {
        Swal.fire({
            title: 'Invalid File!',
            text: 'Please upload an image file (PNG, JPG, JPEG)',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        input.value = '';
        return;
    }
    
    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        Swal.fire({
            title: 'File Too Large!',
            text: 'Please upload an image smaller than 5MB',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        input.value = '';
        return;
    }
    
    // Show loading
    Swal.fire({
        title: 'Uploading...',
        html: `Uploading <strong>${type.toUpperCase()}</strong> QR code`,
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Create form data
    const formData = new FormData();
    formData.append('qr_image', file);
    formData.append('type', type);
    
    // Upload via AJAX
    fetch('../api/upload_qr.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                html: `<strong>${type.toUpperCase()}</strong> QR code uploaded successfully!`,
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            }).then(() => {
                // Reload to show new QR
                refreshAttendance();
            });
        } else {
            Swal.fire({
                title: 'Upload Failed!',
                text: data.message || 'Failed to upload QR code',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        Swal.fire({
            title: 'Error!',
            text: 'Network error occurred',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
    })
    .finally(() => {
        input.value = '';
    });
};

// Download QR Image
window.downloadQRImage = function(type) {
    console.log('📥 Downloading', type, 'QR code...');
    
    const img = document.getElementById(type + 'QRImage');
    if (!img) {
        Swal.fire({
            title: 'Error!',
            text: `${type.toUpperCase()} QR code not found. Please upload it first.`,
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    // Create download link
    const link = document.createElement('a');
    link.href = img.src;
    link.download = `fittrack-${type}-qr-code.png`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    Swal.fire({
        title: 'Downloaded!',
        text: `${type.toUpperCase()} QR code downloaded successfully`,
        icon: 'success',
        timer: 2000,
        showConfirmButton: false,
        background: '#18191c',
        color: '#fff'
    });
};

// Print QR Code
window.printQR = function(type) {
    console.log('🖨️ Printing', type, 'QR code...');
    
    const img = document.getElementById(type + 'QRImage');
    if (!img) {
        Swal.fire({
            title: 'Error!',
            text: `${type.toUpperCase()} QR code not found`,
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    // Create print window
    const printWindow = window.open('', '', 'width=800,height=600');
    const bgColor = type === 'checkin' ? '#27ae60' : '#ff7f50';
    const title = type === 'checkin' ? 'CHECK-IN' : 'CHECK-OUT';
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
            <head>
                <title>FitTrack - ${title} QR Code</title>
                <style>
                    * {
                        margin: 0;
                        padding: 0;
                        box-sizing: border-box;
                    }
                    body {
                        font-family: Arial, sans-serif;
                        padding: 40px;
                        text-align: center;
                        background: #f8f9fa;
                    }
                    .container {
                        max-width: 600px;
                        margin: 0 auto;
                        background: white;
                        padding: 40px;
                        border-radius: 20px;
                        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
                    }
                    h1 {
                        color: ${bgColor};
                        margin-bottom: 10px;
                        font-size: 2.5rem;
                        text-transform: uppercase;
                        letter-spacing: 2px;
                    }
                    .subtitle {
                        color: #666;
                        margin-bottom: 30px;
                        font-size: 1.2rem;
                    }
                    .qr-wrapper {
                        display: inline-block;
                        padding: 30px;
                        background: white;
                        border: 8px solid ${bgColor};
                        border-radius: 20px;
                        margin: 20px 0;
                    }
                    img {
                        display: block;
                        width: 400px;
                        height: 400px;
                    }
                    .instructions {
                        margin-top: 30px;
                        font-size: 1.1rem;
                        color: #666;
                        line-height: 1.6;
                    }
                    .footer {
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 2px solid #eee;
                        color: #999;
                        font-size: 0.9rem;
                    }
                    @media print {
                        body { 
                            background: white;
                            padding: 20px;
                        }
                        .container {
                            box-shadow: none;
                        }
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>🏋️ ${title}</h1>
                    <div class="subtitle">FitTrack Gym Attendance</div>
                    <div class="qr-wrapper">
                        <img src="${img.src}" alt="${title} QR Code">
                    </div>
                    <div class="instructions">
                        📱 Scan this QR code to <strong>${type === 'checkin' ? 'check in when entering' : 'check out when leaving'}</strong> the gym
                    </div>
                    <div class="footer">
                        FitTrack Gym Management System<br>
                        Printed on ${new Date().toLocaleDateString()}
                    </div>
                </div>
            </body>
        </html>
    `);
    printWindow.document.close();
    
    // Auto print after load
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
            setTimeout(() => printWindow.close(), 500);
        }, 500);
    };
};

// Delete QR Code
window.deleteQR = function(type) {
    console.log('🗑️ Deleting', type, 'QR code...');
    
    Swal.fire({
        title: 'Delete QR Code?',
        html: `Are you sure you want to delete the <strong>${type.toUpperCase()}</strong> QR code?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Deleting...',
                text: 'Please wait',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Delete via AJAX
            fetch('../api/delete_qr.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    type: type
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Deleted!',
                        text: `${type.toUpperCase()} QR code has been deleted`,
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        refreshAttendance();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to delete QR code',
                        icon: 'error',
                        confirmButtonColor: '#e74c3c',
                        background: '#18191c',
                        color: '#fff'
                    });
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Network error occurred',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            });
        }
    });
};

// Export Attendance
window.exportAttendance = function() {
    console.log('📥 Exporting attendance...');
    
    Swal.fire({
        title: 'Export Attendance',
        html: `
            <div class="text-start">
                <p class="mb-3">Select export format:</p>
                <button class="btn btn-outline-light w-100 mb-2" onclick="exportAs('csv')">
                    <i class="bi bi-file-earmark-spreadsheet me-2"></i>Export as CSV
                </button>
                <button class="btn btn-outline-light w-100 mb-2" onclick="exportAs('excel')">
                    <i class="bi bi-file-earmark-excel me-2"></i>Export as Excel
                </button>
                <button class="btn btn-outline-light w-100" onclick="exportAs('pdf')">
                    <i class="bi bi-file-earmark-pdf me-2"></i>Export as PDF
                </button>
            </div>
        `,
        showConfirmButton: false,
        showCloseButton: true,
        background: '#18191c',
        color: '#fff'
    });
};

// Export as format
window.exportAs = function(format) {
    console.log('📤 Exporting as:', format);
    
    Swal.fire({
        title: 'Processing...',
        text: `Exporting attendance as ${format.toUpperCase()}`,
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Create download link
    const link = document.createElement('a');
    link.href = `../api/export_attendance.php?format=${format}`;
    link.download = `attendance-report-${Date.now()}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    setTimeout(() => {
        Swal.fire({
            title: 'Exported!',
            text: `Attendance exported as ${format.toUpperCase()}`,
            icon: 'success',
            confirmButtonColor: '#27ae60',
            background: '#18191c',
            color: '#fff'
        });
    }, 1000);
};

// Initialize attendance page
window.initAttendancePage = function() {
    console.log('📋 Initializing attendance page...');
    
    // Get chart data
    const chartDataEl = document.getElementById('attendance-chart-data');
    if (chartDataEl) {
        const hourlyValues = JSON.parse(chartDataEl.getAttribute('data-hourly-values') || '[]');
        const hourlyLabels = JSON.parse(chartDataEl.getAttribute('data-hourly-labels') || '[]');
        
        initHourlyAttendanceChart(hourlyValues, hourlyLabels);
    }
    
    // Search functionality
    const searchInput = document.getElementById('searchAttendance');
    if (searchInput) {
        const newSearchInput = searchInput.cloneNode(true);
        searchInput.parentNode.replaceChild(newSearchInput, searchInput);
        
        newSearchInput.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase().trim();
            const tableRows = document.querySelectorAll('#attendanceTable tbody tr');
            
            let visibleCount = 0;
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            console.log(`🔍 Search results: ${visibleCount} records found`);
        });
        
        console.log('✅ Search functionality initialized');
    }
    
    // Filter buttons
    const filterButtons = document.querySelectorAll('.btn-filter');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('date', filter);
            window.history.pushState({}, '', currentUrl);
            refreshAttendance();
        });
    });
    
    console.log('✅ Attendance page initialized successfully');
};

// Initialize Hourly Attendance Chart
function initHourlyAttendanceChart(data, labels) {
    const ctx = document.getElementById('hourlyAttendanceChart');
    if (!ctx) return;
    
    // Destroy existing chart if it exists
    if (window.attendanceCharts.hourly) {
        window.attendanceCharts.hourly.destroy();
    }
    
    window.attendanceCharts.hourly = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Attendance',
                data: data,
                backgroundColor: function(context) {
                    const gradient = context.chart.ctx.createLinearGradient(0, 0, 0, 400);
                    gradient.addColorStop(0, 'rgba(52, 152, 219, 0.3)');
                    gradient.addColorStop(1, 'rgba(52, 152, 219, 0.05)');
                    return gradient;
                },
                borderColor: '#3498db',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#3498db',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointHoverRadius: 6,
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
                            return context.parsed.y + ' scans';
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
                        color: '#888',
                        maxRotation: 45,
                        minRotation: 45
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
    
    console.log('✅ Hourly attendance chart initialized');
}

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initAttendancePage);
} else {
    // Small delay to ensure DOM is fully ready
    setTimeout(() => {
        if (typeof window.initAttendancePage === 'function') {
            window.initAttendancePage();
        }
    }, 100);
}