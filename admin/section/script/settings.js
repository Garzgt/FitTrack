window.initSettingsPage = function() {
    console.log('Settings page initialized');

    // Profile Picture Upload
    const uploadBtn = document.getElementById('uploadPictureBtn');
    const fileInput = document.getElementById('profilePictureInput');
    const preview = document.getElementById('profilePicturePreview');
    const pictureWrapper = document.querySelector('.profile-picture-wrapper');

    if (uploadBtn && fileInput) {
        uploadBtn.addEventListener('click', () => {
            fileInput.click();
        });

        // Also allow clicking on the picture itself
        if (pictureWrapper) {
            pictureWrapper.addEventListener('click', () => {
                fileInput.click();
            });
        }

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validate file type
                if (!file.type.match('image.*')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid File',
                        text: 'Please select an image file',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                    return;
                }

                // Validate file size (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        text: 'Image must be less than 2MB',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                    return;
                }

                // Preview image
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);

                // Upload image
                uploadProfilePicture(file);
            }
        });
    }

    // Remove Profile Picture
    const removeBtn = document.getElementById('removePictureBtn');
    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            Swal.fire({
                title: 'Remove Profile Picture?',
                text: "Your profile picture will be removed",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff7f50',
                cancelButtonColor: '#23252a',
                confirmButtonText: 'Yes, remove it',
                background: '#18191c',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    removeProfilePicture();
                }
            });
        });
    }

    // Update Information Form
    const updateInfoForm = document.getElementById('updateInfoForm');
    if (updateInfoForm) {
        updateInfoForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_profile');

            fetch('../api/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: data.message,
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update information',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
            });
        });
    }

    // Change Password Form
    const changePasswordForm = document.getElementById('changePasswordForm');
    if (changePasswordForm) {
        changePasswordForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Validate password length
            if (newPassword.length < 6) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Password',
                    text: 'Password must be at least 6 characters',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            // Check if passwords match
            if (newPassword !== confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'New passwords do not match',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
                return;
            }

            const formData = new FormData(this);

            fetch('../api/update_password.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Changed!',
                        text: data.message,
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                    changePasswordForm.reset();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to change password',
                    background: '#18191c',
                    color: '#fff',
                    confirmButtonColor: '#ff7f50'
                });
            });
        });
    }
};

// Upload Profile Picture Function
function uploadProfilePicture(file) {
    const formData = new FormData();
    formData.append('profile_picture', file);

    fetch('../api/update_profile_picture.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Uploaded!',
                text: 'Profile picture updated successfully',
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50'
            }).then(() => {
                // Reload the settings page to show remove button
                loadAdminSection('settings');
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Upload Failed',
                text: data.message,
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to upload profile picture',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
    });
}

// Remove Profile Picture Function
function removeProfilePicture() {
    fetch('../api/update_profile_picture.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'remove' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Removed!',
                text: 'Profile picture removed successfully',
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50'
            }).then(() => {
                // Reload the settings page
                loadAdminSection('settings');
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to remove profile picture',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
    });
}