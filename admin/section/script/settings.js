// Initialize settings page
window.initSettingsPage = function() {
    console.log('⚙️ Initializing settings page...');
    
    // Tab switching
    initTabSwitching();
    
    // Profile picture upload
    initProfilePictureUpload();
    
    // Password toggle
    initPasswordToggle();
    
    // Password strength checker
    initPasswordStrength();
    
    // Form submissions
    initFormHandlers();
    
    console.log('✅ Settings page initialized');
};

// Tab switching functionality
function initTabSwitching() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            // Remove active from all
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active to clicked
            button.classList.add('active');
            const tabId = button.getAttribute('data-tab') + '-tab';
            const targetTab = document.getElementById(tabId);
            if (targetTab) {
                targetTab.classList.add('active');
            }
        });
    });
    
    console.log('✅ Tab switching initialized');
}

// Profile picture upload
function initProfilePictureUpload() {
    const fileInput = document.getElementById('profilePictureInput');
    if (!fileInput) return;
    
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        // Validate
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
        
        // Preview
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('profilePreview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'profile-picture';
                img.id = 'profilePreview';
                preview.parentNode.replaceChild(img, preview);
            }
            
            // Upload to server
            uploadProfilePicture(file);
        };
        reader.readAsDataURL(file);
    });
}

// Upload profile picture
function uploadProfilePicture(file) {
    const formData = new FormData();
    formData.append('profile_picture', file);
    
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
    
    fetch('../api/update_profile_picture.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'Profile picture updated',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to upload',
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

// Password toggle visibility
function initPasswordToggle() {
    const toggleButtons = document.querySelectorAll('.toggle-password');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('bi-eye-slash');
                this.classList.add('bi-eye');
            } else {
                input.type = 'password';
                this.classList.remove('bi-eye');
                this.classList.add('bi-eye-slash');
            }
        });
    });
}

// Password strength checker
function initPasswordStrength() {
    const newPasswordInput = document.getElementById('newPassword');
    if (!newPasswordInput) return;
    
    newPasswordInput.addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text');
        
        let strength = 0;
        let feedback = '';
        
        // Length
        const lengthReq = document.getElementById('req-length');
        if (password.length >= 8) {
            strength += 25;
            lengthReq.classList.add('valid');
        } else {
            lengthReq.classList.remove('valid');
        }
        
        // Uppercase
        const uppercaseReq = document.getElementById('req-uppercase');
        if (/[A-Z]/.test(password)) {
            strength += 25;
            uppercaseReq.classList.add('valid');
        } else {
            uppercaseReq.classList.remove('valid');
        }
        
        // Lowercase
        const lowercaseReq = document.getElementById('req-lowercase');
        if (/[a-z]/.test(password)) {
            strength += 25;
            lowercaseReq.classList.add('valid');
        } else {
            lowercaseReq.classList.remove('valid');
        }
        
        // Number
        const numberReq = document.getElementById('req-number');
        if (/[0-9]/.test(password)) {
            strength += 25;
            numberReq.classList.add('valid');
        } else {
            numberReq.classList.remove('valid');
        }
        
        // Update UI
        strengthBar.style.width = strength + '%';
        
        if (strength === 0) {
            strengthBar.className = 'strength-bar';
            feedback = 'Password strength';
        } else if (strength <= 25) {
            strengthBar.className = 'strength-bar strength-weak';
            feedback = 'Weak';
        } else if (strength <= 50) {
            strengthBar.className = 'strength-bar strength-fair';
            feedback = 'Fair';
        } else if (strength <= 75) {
            strengthBar.className = 'strength-bar strength-good';
            feedback = 'Good';
        } else {
            strengthBar.className = 'strength-bar strength-strong';
            feedback = 'Strong';
        }
        
        strengthText.textContent = feedback;
    });
}

// Form handlers
function initFormHandlers() {
    // Profile form
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            updateProfile();
        });
    }
    
    // Password form
    const passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            updatePassword();
        });
    }
    
    // Gym info form
    const gymInfoForm = document.getElementById('gymInfoForm');
    if (gymInfoForm) {
        gymInfoForm.addEventListener('submit', function(e) {
            e.preventDefault();
            updateGymInfo();
        });
    }
}

// Update profile
function updateProfile() {
    const formData = {
        full_name: document.getElementById('fullName').value,
        username: document.getElementById('username').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        address: document.getElementById('address').value
    };
    
    Swal.fire({
        title: 'Updating...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('../api/update_profile.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'Profile updated successfully',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to update profile',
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

// Update password
function updatePassword() {
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Validate
    if (newPassword !== confirmPassword) {
        Swal.fire({
            title: 'Passwords Do Not Match',
            text: 'New password and confirm password must match',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    if (newPassword.length < 8) {
        Swal.fire({
            title: 'Password Too Short',
            text: 'Password must be at least 8 characters',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
        return;
    }
    
    Swal.fire({
        title: 'Updating Password...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('../api/update_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            current_password: currentPassword,
            new_password: newPassword
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('passwordForm').reset();
            Swal.fire({
                title: 'Success!',
                text: 'Password updated successfully',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to update password',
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

// Update gym info
function updateGymInfo() {
    Swal.fire({
        title: 'Success!',
        text: 'Gym information updated (Demo)',
        icon: 'success',
        confirmButtonColor: '#27ae60',
        background: '#18191c',
        color: '#fff'
    });
}

// Reset profile form
window.resetProfileForm = function() {
    document.getElementById('profileForm').reset();
    window.location.reload();
};

// Confirm delete account
window.confirmDeleteAccount = function() {
    Swal.fire({
        title: 'Delete Account?',
        html: '<p class="text-danger">This action cannot be undone!</p><p>All your data will be permanently deleted.</p>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, delete my account',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Feature Disabled',
                text: 'Account deletion is disabled in demo mode',
                icon: 'info',
                confirmButtonColor: '#3498db',
                background: '#18191c',
                color: '#fff'
            });
        }
    });
};

// System actions
// Update these functions in settings.js

window.refreshSystem = function() {
    Swal.fire({
        title: 'Refreshing System...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('../api/refresh_system.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: 'Success!',
                    html: `
                        <p>${data.message}</p>
                        <hr>
                        <p class="text-start mb-1"><small><i class="bi bi-check-circle text-success"></i> Active Members: ${data.stats.active_members}</small></p>
                        <p class="text-start mb-1"><small><i class="bi bi-clock text-warning"></i> Updated: ${data.timestamp}</small></p>
                    `,
                    icon: 'success',
                    confirmButtonColor: '#27ae60',
                    background: '#18191c',
                    color: '#fff'
                }).then(() => {
                    if (typeof loadAdminSection === 'function') {
                        loadAdminSection('settings');
                    }
                });
            } else {
                Swal.fire({
                    title: 'Error!',
                    text: data.message,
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
                text: 'Failed to refresh system',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

window.backupDatabase = function() {
    Swal.fire({
        title: 'Backup Database?',
        text: 'This will create a backup file of all data',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Create Backup',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Creating Backup...',
                text: 'Please wait, this may take a moment',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Download backup file
            window.location.href = '../api/backup_database.php';
            
            // Show success after a delay
            setTimeout(() => {
                Swal.fire({
                    title: 'Backup Started!',
                    text: 'Your backup file will download shortly',
                    icon: 'success',
                    confirmButtonColor: '#27ae60',
                    background: '#18191c',
                    color: '#fff'
                });
            }, 2000);
        }
    });
};

window.clearOldRecords = function() {
    Swal.fire({
        title: 'Clear Old Records?',
        html: '<p class="text-warning">This will delete all attendance records older than 1 year.</p><p>This action cannot be undone!</p>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, clear them',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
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
            
            fetch('../api/clear_old_records.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: 'Success!',
                            html: `
                                <p>${data.message}</p>
                                ${data.deleted_count > 0 ? `<p class="text-muted"><small>Deleted ${data.deleted_count} record(s) from before ${new Date(data.cutoff_date).toLocaleDateString()}</small></p>` : ''}
                            `,
                            icon: 'success',
                            confirmButtonColor: '#27ae60',
                            background: '#18191c',
                            color: '#fff'
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: data.message,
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
                        text: 'Failed to clear old records',
                        icon: 'error',
                        confirmButtonColor: '#e74c3c',
                        background: '#18191c',
                        color: '#fff'
                    });
                });
        }
    });
};

window.refreshActivity = function() {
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
        title: 'Activity log refreshed'
    });
    
    setTimeout(() => {
        if (typeof loadAdminSection === 'function') {
            loadAdminSection('settings');
        }
    }, 500);
};

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initSettingsPage);
} else {
    window.initSettingsPage();
}