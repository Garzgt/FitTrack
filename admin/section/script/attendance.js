// Initialize attendance page
window.initAttendancePage = function() {
    console.log('📊 Initializing attendance page...');
    
    // Initialize chart
    initAttendanceChart();
    
    // Search functionality
    const searchInput = document.getElementById('searchAttendance');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            filterAttendanceTable();
        });
    }
    
    // Filter type change
    const filterType = document.getElementById('filterType');
    if (filterType) {
        filterType.addEventListener('change', function() {
            filterAttendanceTable();
        });
    }
    
    // Upload area click handler
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('qr_image');
    
    if (uploadArea && fileInput) {
        uploadArea.addEventListener('click', () => fileInput.click());
        
        fileInput.addEventListener('change', function(e) {
            handleFileSelect(e);
        });
        
        // Drag and drop
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#ff7f50';
        });
        
        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#44474b';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#44474b';
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect({ target: fileInput });
            }
        });
    }
    
    // Form submission
    const uploadForm = document.getElementById('uploadQRForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitQRUpload(new FormData(this));
        });
    }
    
    console.log('✅ Attendance page initialized');
};

// Initialize attendance trend chart
function initAttendanceChart() {
    const trendDiv = document.getElementById('attendance-trend-data');
    if (!trendDiv) return;
    
    const labels = JSON.parse(trendDiv.getAttribute('data-labels') || '[]');
    const values = JSON.parse(trendDiv.getAttribute('data-values') || '[]');
    
    const ctx = document.getElementById('attendanceTrendChart');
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
                borderColor: '#ff7f50',
                backgroundColor: 'rgba(255, 127, 80, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#ff7f50',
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
                    borderColor: '#ff7f50',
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

// Filter attendance table
function filterAttendanceTable() {
    const searchValue = document.getElementById('searchAttendance').value.toLowerCase();
    const filterType = document.getElementById('filterType').value;
    const rows = document.querySelectorAll('#attendanceTable tbody tr');
    
    let visibleCount = 0;
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const type = row.getAttribute('data-type');
        
        const matchesSearch = text.includes(searchValue);
        const matchesType = !filterType || type === filterType;
        
        if (matchesSearch && matchesType) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update count
    const countEl = document.getElementById('recordCount');
    if (countEl) {
        countEl.textContent = visibleCount;
    }
    
    console.log(`🔍 Filtered: ${visibleCount} records shown`);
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

// Upload QR Code
window.uploadQRCode = function(type) {
    console.log('📤 Opening upload modal for:', type);
    
    document.getElementById('uploadQRForm').reset();
    document.getElementById('qr_type').value = type;
    document.getElementById('qr_type_display').value = type === 'checkin' ? 'Check-in' : 'Check-out';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('uploadArea').style.display = 'block';
    
    const modal = new bootstrap.Modal(document.getElementById('uploadQRModal'));
    modal.show();
};

// Handle file select
function handleFileSelect(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    // Validate file type
    if (!file.type.match('image.*')) {
        Swal.fire({
            title: 'Invalid File',
            text: 'Please select an image file',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    // Validate file size (2MB)
    if (file.size > 2 * 1024 * 1024) {
        Swal.fire({
            title: 'File Too Large',
            text: 'Please select an image smaller than 2MB',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    // Show preview
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('previewImg').src = e.target.result;
        document.getElementById('imagePreview').style.display = 'block';
        document.getElementById('uploadArea').style.display = 'none';
    };
    reader.readAsDataURL(file);
}

// Remove image
window.removeImage = function() {
    document.getElementById('qr_image').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('uploadArea').style.display = 'block';
};

// Submit QR upload
function submitQRUpload(formData) {
    Swal.fire({
        title: 'Uploading...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('../api/upload_qr.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'QR code uploaded successfully',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            }).then(() => {
                bootstrap.Modal.getInstance(document.getElementById('uploadQRModal')).hide();
                refreshAttendance();
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to upload QR code',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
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

// Download QR
window.downloadQR = function(qrId, type) {
    window.location.href = `../api/get_qr.php?id=${qrId}&download=1`;
};

// Delete QR
window.deleteQR = function(qrId, type) {
    Swal.fire({
        title: 'Delete QR Code?',
        text: `This will remove the ${type} QR code. Members won't be able to scan it anymore.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, delete it',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('../api/delete_qr.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ qr_id: qrId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'QR code has been deleted',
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
                console.error('Error:', error);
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

// View attendance details
window.viewAttendanceDetails = function(attendanceId) {
    const modal = new bootstrap.Modal(document.getElementById('attendanceDetailsModal'));
    const content = document.getElementById('attendanceDetailsContent');
    
    content.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    fetch(`../api/get_attendance_details.php?id=${attendanceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const att = data.attendance;
                content.innerHTML = `
                    <div class="detail-section">
                        <h6><i class="bi bi-person-circle"></i> Member Information</h6>
                        <div class="detail-row">
                            <span class="detail-label">Name:</span>
                            <span class="detail-value">${att.full_name}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value">${att.email}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value">${att.phone || 'N/A'}</span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h6><i class="bi bi-clock-history"></i> Attendance Information</h6>
                        <div class="detail-row">
                            <span class="detail-label">Type:</span>
                            <span class="detail-value">
                                <span class="badge-type badge-${att.check_type === 'checkin' ? 'checkin' : 'checkout'}">
                                    ${att.check_type === 'checkin' ? 'Check-in' : 'Check-out'}
                                </span>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Date:</span>
                            <span class="detail-value">${new Date(att.scan_time).toLocaleDateString()}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Time:</span>
                            <span class="detail-value">${new Date(att.scan_time).toLocaleTimeString()}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">QR Value:</span>
                            <span class="detail-value">${att.qr_code_value}</span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h6><i class="bi bi-card-checklist"></i> Membership Status</h6>
                        <div class="detail-row">
                            <span class="detail-label">Plan:</span>
                            <span class="detail-value">${att.plan_name || 'No Active Plan'}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value">
                                <span class="badge bg-${att.membership_status === 'active' ? 'success' : 'secondary'}">
                                    ${att.membership_status || 'Inactive'}
                                </span>
                            </span>
                        </div>
                    </div>
                `;
            } else {
                content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = `<div class="alert alert-danger">Failed to load attendance details</div>`;
        });
};

// Export attendance
window.exportAttendance = function() {
    Swal.fire({
        title: 'Export Attendance',
        text: 'This will download all attendance records as CSV',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="bi bi-file-earmark-excel"></i> Export CSV',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#27ae60',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `../api/export_attendance.php`;
        }
    });
};

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initAttendancePage);
} else {
    window.initAttendancePage();
}

// Refresh live members section
window.refreshLiveMembers = function() {
    console.log('🔄 Refreshing live members...');
    
    const liveSection = document.getElementById('liveGymSection');
    if (!liveSection) return;
    
    // Add loading state
    const refreshBtn = document.querySelector('.btn-refresh-live');
    if (refreshBtn) {
        refreshBtn.disabled = true;
        refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';
    }
    
    fetch('section/attendance.php')
        .then(response => response.text())
        .then(html => {
            // Parse the HTML to extract just the live section
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newLiveSection = doc.getElementById('liveGymSection');
            
            if (newLiveSection) {
                liveSection.innerHTML = newLiveSection.innerHTML;
                
                // Show success message
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    background: '#23252a',
                    color: '#fff'
                });
                
                Toast.fire({
                    icon: 'success',
                    title: 'Live members updated'
                });
            }
        })
        .catch(error => {
            console.error('Error refreshing live members:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Failed to refresh live members',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

// View member activity
window.viewMemberActivity = function(memberId) {
    console.log('📊 Viewing activity for member:', memberId);
    
    Swal.fire({
        title: 'Loading Activity...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch(`../api/get_member_activity.php?id=${memberId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const activity = data.activity;
                
                let activityHtml = '<div class="activity-list">';
                
                if (activity.length > 0) {
                    activity.forEach(record => {
                        const icon = record.check_type === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-right';
                        const badgeClass = record.check_type === 'checkin' ? 'badge-checkin' : 'badge-checkout';
                        
                        activityHtml += `
                            <div class="activity-item">
                                <i class="bi bi-${icon}"></i>
                                <div class="activity-details">
                                    <span class="badge-type ${badgeClass}">${record.check_type === 'checkin' ? 'Check-in' : 'Check-out'}</span>
                                    <span class="activity-time">${new Date(record.scan_time).toLocaleString()}</span>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    activityHtml += '<p class="text-muted text-center">No activity found</p>';
                }
                
                activityHtml += '</div>';
                
                Swal.fire({
                    title: `<i class="bi bi-activity me-2"></i>Member Activity`,
                    html: activityHtml,
                    confirmButtonColor: '#ff7f50',
                    background: '#18191c',
                    color: '#fff',
                    width: '600px',
                    customClass: {
                        popup: 'activity-modal'
                    }
                });
            } else {
                Swal.fire({
                    title: 'Error!',
                    text: data.message || 'Failed to load activity',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Network error occurred',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

// View member profile
window.viewMemberProfile = function(memberId) {
    console.log('👤 Viewing profile for member:', memberId);
    
    Swal.fire({
        title: 'Loading Profile...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch(`../api/get_member.php?id=${memberId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const member = data.member;
                
                const profileHtml = `
                    <div class="profile-details">
                        <div class="detail-section">
                            <h6><i class="bi bi-person-circle"></i> Personal Information</h6>
                            <div class="detail-row">
                                <span class="detail-label">Full Name:</span>
                                <span class="detail-value">${member.full_name}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Email:</span>
                                <span class="detail-value">${member.email}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Phone:</span>
                                <span class="detail-value">${member.phone || 'N/A'}</span>
                            </div>
                        </div>
                        
                        <div class="detail-section">
                            <h6><i class="bi bi-card-checklist"></i> Membership</h6>
                            <div class="detail-row">
                                <span class="detail-label">Plan:</span>
                                <span class="detail-value">${member.plan_name || 'No Active Plan'}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">
                                    <span class="badge bg-${member.status === 'active' ? 'success' : 'secondary'}">
                                         ${member.membership_status ? member.membership_status.charAt(0).toUpperCase() + member.membership_status.slice(1) : 'Inactive'}
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>
                `;
                
                Swal.fire({
                    title: `<i class="bi bi-person me-2"></i>${member.full_name}`,
                    html: profileHtml,
                    confirmButtonColor: '#ff7f50',
                    background: '#18191c',
                    color: '#fff',
                    width: '600px'
                });
            } else {
                Swal.fire({
                    title: 'Error!',
                    text: data.message || 'Failed to load profile',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Network error occurred',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

// Auto-refresh live members every 30 seconds
let liveRefreshInterval;

function startLiveRefresh() {
    // Clear any existing interval
    if (liveRefreshInterval) {
        clearInterval(liveRefreshInterval);
    }
    
    // Refresh every 30 seconds
    liveRefreshInterval = setInterval(() => {
        refreshLiveMembers();
    }, 30000); // 30 seconds
    
    console.log('✅ Auto-refresh started (every 30 seconds)');
}

// Stop auto-refresh when leaving page
function stopLiveRefresh() {
    if (liveRefreshInterval) {
        clearInterval(liveRefreshInterval);
        console.log('⏹️ Auto-refresh stopped');
    }
}

// Update initAttendancePage to start auto-refresh
const originalInitAttendancePage = window.initAttendancePage;
window.initAttendancePage = function() {
    // Call original function
    if (originalInitAttendancePage) {
        originalInitAttendancePage();
    }
    
    // Start auto-refresh
    startLiveRefresh();
};