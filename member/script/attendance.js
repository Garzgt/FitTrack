// Initialize Attendance Page
window.initAttendancePage = function() {
    console.log('✅ Member Attendance initialized');

    // Initialize filter change handlers
    initFilterHandlers();
    
    // Animate statistics
    animateStats();
    
    // Initialize scan QR buttons
    initScanQRButtons();
};

// Initialize filter handlers
function initFilterHandlers() {
    const monthFilter = document.getElementById('filterMonth');
    const typeFilter = document.getElementById('filterType');

    if (monthFilter) {
        monthFilter.addEventListener('change', function() {
            applyFilters();
        });
    }

    if (typeFilter) {
        typeFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
}

// Apply filters and reload section
function applyFilters() {
    const month = document.getElementById('filterMonth').value;
    const type = document.getElementById('filterType').value;

    // Show loading
    Swal.fire({
        title: 'Loading...',
        text: 'Applying filters',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Reload section with filters
    const params = new URLSearchParams({
        month: month,
        type: type
    });

    fetch(`section/attendance.php?${params.toString()}`)
        .then(response => response.text())
        .then(html => {
            const mainContent = document.getElementById('member-main-content');
            mainContent.innerHTML = html;

            // Re-initialize
            if (typeof window.initAttendancePage === 'function') {
                window.initAttendancePage();
            }

            Swal.close();
        })
        .catch(error => {
            console.error('Filter error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to apply filters',
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50'
            });
        });
}

// Export attendance data
function exportAttendance() {
    const month = document.getElementById('filterMonth').value;
    const type = document.getElementById('filterType').value;

    Swal.fire({
        title: 'Export Attendance?',
        text: 'Download your attendance records as CSV',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff7f50',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Export',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                background: '#18191c',
                color: '#fff'
            });

            Toast.fire({
                icon: 'info',
                title: 'Exporting attendance...'
            });

            // Trigger download
            const params = new URLSearchParams({ month, type });
            const downloadUrl = `../api/member_export_attendance.php?${params.toString()}`;
            window.open(downloadUrl, '_blank');

            setTimeout(() => {
                Toast.fire({
                    icon: 'success',
                    title: 'Attendance exported!'
                });
            }, 1500);
        }
    });
}

// Initialize scan QR buttons
function initScanQRButtons() {
    const scanQRButtons = document.querySelectorAll('[data-section="scanqr"]');

    scanQRButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof loadMemberSection === 'function') {
                loadMemberSection('scanqr');
                if (typeof setActiveMemberNav === 'function') {
                    setActiveMemberNav('scanqr');
                }
            }
        });
    });
}

// Animate statistics
function animateStats() {
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(stat => {
        const text = stat.textContent.trim();
        
        if (!isNaN(text)) {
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
    
    // Animate summary values
    const summaryValues = document.querySelectorAll('.summary-value');
    summaryValues.forEach(value => {
        const text = value.textContent.trim();
        if (!isNaN(text)) {
            const target = parseInt(text);
            let current = 0;
            const increment = target / 30;
            
            value.textContent = '0';
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    value.textContent = target;
                    clearInterval(timer);
                } else {
                    value.textContent = Math.floor(current);
                }
            }, 30);
        }
    });
}

// Auto-refresh today's activity every 5 minutes
setInterval(() => {
    const currentSection = document.querySelector('.nav-link.active');
    if (currentSection && currentSection.getAttribute('data-section') === 'attendance') {
        console.log('🔄 Auto-refreshing attendance...');
        if (typeof loadMemberSection === 'function') {
            loadMemberSection('attendance');
        }
    }
}, 300000); // 5 minutes