// Initialize Profile Page
window.initProfilePage = function() {
    console.log('✅ Member Profile initialized');

    // Initialize all event handlers
    initProfilePictureUpload();
    initPersonalInfoForm();
    initChangePasswordForm();
    initPasswordToggle();
    initPasswordStrength();
};

// Profile Picture Upload
function initProfilePictureUpload() {
    const btnEditPicture = document.getElementById('btnEditPicture');
    const profilePictureInput = document.getElementById('profilePictureInput');
    const profilePicturePreview = document.getElementById('profilePicturePreview');

    if (btnEditPicture && profilePictureInput) {
        btnEditPicture.addEventListener('click', function() {
            profilePictureInput.click();
        });

        profilePictureInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (!file) return;

            // Validate file type
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!validTypes.includes(file.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid File Type',
                    text: 'Please upload a JPG, JPEG, or PNG image.',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                Swal.fire({
                    icon: 'error',
                    title: 'File Too Large',
                    text: 'Please upload an image smaller than 5MB.',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            // Preview image
            const reader = new FileReader();
            reader.onload = function(event) {
                if (profilePicturePreview.tagName === 'IMG') {
                    profilePicturePreview.src = event.target.result;
                } else {
                    // Replace placeholder with image
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    img.alt = 'Profile Picture';
                    img.className = 'profile-picture';
                    img.id = 'profilePicturePreview';
                    profilePicturePreview.parentNode.replaceChild(img, profilePicturePreview);
                }
            };
            reader.readAsDataURL(file);

            // Upload to server
            uploadProfilePicture(file);
        });
    }
}

function uploadProfilePicture(file) {
    const formData = new FormData();
    formData.append('profile_picture', file);

    Swal.fire({
        title: 'Uploading...',
        text: 'Please wait while we upload your profile picture',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('../api/member_update_profile_picture.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Profile picture updated successfully',
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50',
                timer: 2000
            });
        } else {
            throw new Error(data.message || 'Upload failed');
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Upload Failed',
            text: error.message || 'Failed to upload profile picture',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
    });
}

// Personal Info Form
function initPersonalInfoForm() {
    const form = document.getElementById('personalInfoForm');
    const cancelBtn = document.getElementById('btnCancelPersonalInfo');

    if (form) {
        // Store original values
        const originalValues = new FormData(form);

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(form);

            Swal.fire({
                title: 'Updating...',
                text: 'Please wait',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../api/member_update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Profile updated successfully',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50',
                        timer: 2000
                    }).then(() => {
                        // Reload section to show updated data
                        if (typeof loadMemberSection === 'function') {
                            loadMemberSection('profile');
                        }
                    });
                } else {
                    throw new Error(data.message || 'Update failed');
                }
            })
            .catch(error => {
                console.error('Update error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: error.message || 'Failed to update profile',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
            });
        });

        // Cancel button
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                // Reset form to original values
                for (let [key, value] of originalValues.entries()) {
                    const input = form.elements[key];
                    if (input) {
                        input.value = value;
                    }
                }
            });
        }
    }
}

// Change Password Form
function initChangePasswordForm() {
    const form = document.getElementById('changePasswordForm');
    const cancelBtn = document.getElementById('btnCancelPassword');

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Validate passwords match
            if (newPassword !== confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Passwords Don\'t Match',
                    text: 'New password and confirmation password must match',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            // Validate password length
            if (newPassword.length < 6) {
                Swal.fire({
                    icon: 'error',
                    title: 'Password Too Short',
                    text: 'Password must be at least 6 characters long',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            const formData = new FormData(form);

            Swal.fire({
                title: 'Updating Password...',
                text: 'Please wait',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../api/member_update_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Password updated successfully',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50',
                        timer: 2000
                    }).then(() => {
                        form.reset();
                        document.getElementById('passwordStrength').style.display = 'none';
                    });
                } else {
                    throw new Error(data.message || 'Update failed');
                }
            })
            .catch(error => {
                console.error('Update error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: error.message || 'Failed to update password',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
            });
        });

        // Cancel button
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                form.reset();
                document.getElementById('passwordStrength').style.display = 'none';
            });
        }
    }
}

// Password Toggle (Show/Hide)
function initPasswordToggle() {
    const toggleButtons = document.querySelectorAll('.btn-toggle-password');

    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
}

// Password Strength Indicator
function initPasswordStrength() {
    const newPasswordInput = document.getElementById('newPassword');
    const strengthContainer = document.getElementById('passwordStrength');
    const strengthBar = document.getElementById('strengthBarFill');
    const strengthText = document.getElementById('strengthText');

    if (newPasswordInput && strengthContainer) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;

            if (password.length === 0) {
                strengthContainer.style.display = 'none';
                return;
            }

            strengthContainer.style.display = 'block';

            // Calculate strength
            let strength = 0;
            
            if (password.length >= 6) strength += 20;
            if (password.length >= 10) strength += 20;
            if (/[a-z]/.test(password)) strength += 20;
            if (/[A-Z]/.test(password)) strength += 20;
            if (/[0-9]/.test(password)) strength += 10;
            if (/[^a-zA-Z0-9]/.test(password)) strength += 10;

            // Update bar
            strengthBar.style.width = strength + '%';

            // Update color and text
            if (strength < 40) {
                strengthBar.style.background = '#e74c3c';
                strengthText.textContent = 'Weak password';
                strengthText.style.color = '#e74c3c';
            } else if (strength < 70) {
                strengthBar.style.background = '#f39c12';
                strengthText.textContent = 'Medium password';
                strengthText.style.color = '#f39c12';
            } else {
                strengthBar.style.background = '#27ae60';
                strengthText.textContent = 'Strong password';
                strengthText.style.color = '#27ae60';
            }
        });
    }
}