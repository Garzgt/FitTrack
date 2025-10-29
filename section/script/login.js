function initLoginScripts() {
    // Show/hide password for login
    document.getElementById('ft-login-showpass')?.addEventListener('click', function () {
        const passInput = document.getElementById('ft-login-password');
        const icon = this.querySelector('i');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });

    // Show/hide password for register modal
    document.getElementById('ft-register-showpass')?.addEventListener('click', function () {
        const passInput = document.getElementById('ft-register-password');
        const icon = this.querySelector('i');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
    
    document.getElementById('ft-register-showpass2')?.addEventListener('click', function () {
        const passInput = document.getElementById('ft-register-confirm');
        const icon = this.querySelector('i');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });

    // Register modal open/close
    const regBtn = document.getElementById('ft-login-register-btn');
    const regModal = document.getElementById('ft-register-modal');
    const regClose = document.getElementById('ft-register-modal-close');

    // Load plans and file input handler when modal opens
    if (regBtn && regModal) {
        regBtn.addEventListener('click', function () {
            regModal.classList.add('active');
            loadPlansDropdown();
            initFileInputHandler();
        });
    }
    if (regClose && regModal) {
        regClose.addEventListener('click', function () {
            regModal.classList.remove('active');
        });
    }
    // Close modal on outside click
    window.addEventListener('click', function (e) {
        if (e.target === regModal) {
            regModal.classList.remove('active');
        }
    });



 const forgotLink = document.querySelector('.ft-login-forgot');
    if (forgotLink) {
        forgotLink.addEventListener('click', function(e) {
            e.preventDefault();
            showForgotPasswordModal();
        });
    }

    // Initialize forgot password handlers
    initForgotPasswordHandlers();






    // ATTACH VERIFY FORM HANDLER HERE
    attachVerifyFormHandler();
}


// FORGOT PASSWORD HANDLERS
function initForgotPasswordHandlers() {
    // Step 1: Email submission
    const forgotEmailForm = document.getElementById('ft-forgot-email-form');
    if (forgotEmailForm) {
        forgotEmailForm.addEventListener('submit', handleForgotEmailSubmit);
    }

    // Step 2: Code verification
    const forgotVerifyForm = document.getElementById('ft-forgot-verify-form');
    if (forgotVerifyForm) {
        forgotVerifyForm.addEventListener('submit', handleForgotVerifySubmit);
    }

    // Step 3: Password reset
    const forgotResetForm = document.getElementById('ft-forgot-reset-form');
    if (forgotResetForm) {
        forgotResetForm.addEventListener('submit', handleForgotResetSubmit);
    }

    // Resend code button
    const resendBtn = document.getElementById('ft-resend-code');
    if (resendBtn) {
        resendBtn.addEventListener('click', handleResendCode);
    }

    // Show/hide password toggles
    document.getElementById('ft-forgot-showpass1')?.addEventListener('click', function() {
        togglePasswordVisibility('ft-forgot-new-password', this);
    });

    document.getElementById('ft-forgot-showpass2')?.addEventListener('click', function() {
        togglePasswordVisibility('ft-forgot-confirm-password', this);
    });

    // Close button handlers
    document.getElementById('ft-forgot-modal-close')?.addEventListener('click', function() {
        closeForgotModals();
    });

    document.getElementById('ft-forgot-verify-close')?.addEventListener('click', function() {
        closeForgotModals();
    });

    document.getElementById('ft-forgot-reset-close')?.addEventListener('click', function() {
        closeForgotModals();
    });

    // Close on outside click
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('ft-forgot-modal') || 
            e.target.classList.contains('ft-forgot-verify-modal') || 
            e.target.classList.contains('ft-forgot-reset-modal')) {
            closeForgotModals();
        }
    });
}

// Show forgot password modal
function showForgotPasswordModal() {
    document.getElementById('ft-forgot-modal').style.display = 'flex';
    document.getElementById('ft-forgot-email').value = '';
    document.getElementById('ft-forgot-email').focus();
}

// Close all forgot password modals
function closeForgotModals() {
    document.getElementById('ft-forgot-modal').style.display = 'none';
    document.getElementById('ft-forgot-verify-modal').style.display = 'none';
    document.getElementById('ft-forgot-reset-modal').style.display = 'none';
}

// Toggle password visibility helper
function togglePasswordVisibility(inputId, button) {
    const input = document.getElementById(inputId);
    const icon = button.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

// Step 1: Send reset code to email
function handleForgotEmailSubmit(e) {
    e.preventDefault();
    
    const email = document.getElementById('ft-forgot-email').value.trim();
    
    if (!email) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Please enter your email address.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
        return;
    }

    // Show loading
    Swal.fire({
        title: 'Sending Code...',
        text: 'Please wait',
        allowOutsideClick: false,
        showConfirmButton: false,
        background: '#181818',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('api/forgot_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ email: email })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        
        if (data.success) {
            // Close email modal and show verify modal
            document.getElementById('ft-forgot-modal').style.display = 'none';
            document.getElementById('ft-forgot-verify-modal').style.display = 'flex';
            document.getElementById('ft-forgot-verify-email').value = email;
            document.getElementById('ft-forgot-email-display').textContent = email;
            document.getElementById('ft-forgot-code').focus();
            
            Swal.fire({
                icon: 'success',
                title: 'Code Sent!',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff',
                timer: 3000
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Forgot password error:', error);
        Swal.close();
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'A network error occurred. Please try again.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    });
}

// Step 2: Verify code
function handleForgotVerifySubmit(e) {
    e.preventDefault();
    
    const email = document.getElementById('ft-forgot-verify-email').value;
    const code = document.getElementById('ft-forgot-code').value.trim();
    
    if (!code) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Please enter the verification code.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
        return;
    }

    // Show loading
    Swal.fire({
        title: 'Verifying Code...',
        text: 'Please wait',
        allowOutsideClick: false,
        showConfirmButton: false,
        background: '#181818',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('api/verify_reset_code.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ 
            email: email, 
            code: code 
        })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        
        if (data.success) {
            // Close verify modal and show reset password modal
            document.getElementById('ft-forgot-verify-modal').style.display = 'none';
            document.getElementById('ft-forgot-reset-modal').style.display = 'flex';
            document.getElementById('ft-forgot-reset-email').value = email;
            document.getElementById('ft-forgot-reset-code').value = code;
            document.getElementById('ft-forgot-new-password').focus();
            
            Swal.fire({
                icon: 'success',
                title: 'Code Verified!',
                text: 'You can now reset your password.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff',
                timer: 2000
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Verify code error:', error);
        Swal.close();
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'A network error occurred. Please try again.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    });
}

// Step 3: Reset password
function handleForgotResetSubmit(e) {
    e.preventDefault();
    
    const email = document.getElementById('ft-forgot-reset-email').value;
    const code = document.getElementById('ft-forgot-reset-code').value;
    const newPassword = document.getElementById('ft-forgot-new-password').value;
    const confirmPassword = document.getElementById('ft-forgot-confirm-password').value;
    
    if (newPassword !== confirmPassword) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Passwords do not match.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
        return;
    }

    if (newPassword.length < 6) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Password must be at least 6 characters long.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
        return;
    }

    // Show loading
    Swal.fire({
        title: 'Resetting Password...',
        text: 'Please wait',
        allowOutsideClick: false,
        showConfirmButton: false,
        background: '#181818',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('api/reset_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ 
            email: email, 
            code: code,
            new_password: newPassword,
            confirm_password: confirmPassword
        })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        
        if (data.success) {
            closeForgotModals();
            
            Swal.fire({
                icon: 'success',
                title: 'Password Reset!',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            }).then(() => {
                // Clear forms
                document.getElementById('ft-forgot-reset-form').reset();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Reset password error:', error);
        Swal.close();
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'A network error occurred. Please try again.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    });
}

// Resend code
function handleResendCode() {
    const email = document.getElementById('ft-forgot-verify-email').value;
    
    Swal.fire({
        title: 'Resending Code...',
        text: 'Please wait',
        allowOutsideClick: false,
        showConfirmButton: false,
        background: '#181818',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('api/forgot_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ email: email })
    })
    .then(res => res.json())
    .then(data => {
        Swal.close();
        
        Swal.fire({
            icon: data.success ? 'success' : 'error',
            title: data.success ? 'Code Sent!' : 'Error',
            text: data.message,
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    })
    .catch(error => {
        console.error('Resend error:', error);
        Swal.close();
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to resend code.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    });
}

















// Load membership plans into the select dropdown
function loadPlansDropdown() {
    console.log('Loading membership plans...');
    fetch('api/get_plans.php')
        .then(res => res.json())
        .then(data => {
            console.log('Plans loaded:', data);
            const select = document.getElementById('ft-register-plan');
            if (select && data.success && Array.isArray(data.plans)) {
                select.innerHTML = '<option value="">Select a plan...</option>'; // Reset options
                data.plans.forEach(plan => {
                    const opt = document.createElement('option');
                    opt.value = plan.id;
                    opt.textContent = `${plan.name} - ₱${plan.price} (${plan.duration_days} days)`;
                    select.appendChild(opt);
                });
            } else {
                console.error('Failed to load plans:', data);
            }
        })
        .catch(error => {
            console.error('Error loading plans:', error);
        });
}

// File input handler for custom file upload label
function initFileInputHandler() {
    const fileInput = document.getElementById('ft-register-profile');
    const fileNameSpan = document.getElementById('ft-register-profile-filename');
    if (fileInput && fileNameSpan) {
        fileInput.addEventListener('change', function () {
            fileNameSpan.textContent = fileInput.files.length > 0 ? fileInput.files[0].name : 'No file chosen';
        });
    }
}

// VERIFICATION FORM HANDLER - Separate function to ensure it's only attached once
let verifyFormAttached = false;
function attachVerifyFormHandler() {
    if (verifyFormAttached) {
        console.log('Verify form handler already attached, skipping...');
        return;
    }

    const verifyForm = document.getElementById('ft-verify-form');
    if (verifyForm) {
        console.log('Attaching verify form handler...');
        verifyForm.addEventListener('submit', handleVerifySubmit);
        verifyFormAttached = true;
        console.log('Verify form handler attached successfully');
    } else {
        console.error('Verify form not found in DOM');
    }
}

// Handle verification form submit
function handleVerifySubmit(e) {
    e.preventDefault();
    e.stopPropagation();
    
    console.log('=== VERIFICATION FORM SUBMITTED ===');
    
    const email = document.getElementById('ft-verify-email').value;
    const code = document.getElementById('ft-verify-code').value;

    console.log('Email:', email);
    console.log('Code:', code);

    if (!email || !code) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Please enter the verification code.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
        return false;
    }

    console.log('Sending verification request...');

    fetch('api/verify_code.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ 
            email: email, 
            code: code 
        })
    })
    .then(res => {
        console.log('Response status:', res.status);
        console.log('Response headers:', res.headers);
        return res.text();
    })
    .then(text => {
        console.log('Raw response:', text);
        try {
            const data = JSON.parse(text);
            console.log('Parsed response:', data);
            
            Swal.fire({
                icon: data.success ? 'success' : 'error',
                title: data.success ? 'Success' : 'Error',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            }).then(() => {
                if (data.success) {
                    // Close verify modal
                    document.getElementById('ft-verify-modal').style.display = 'none';
                    document.getElementById('ft-verify-code').value = '';
                    
                    // Show additional info
                    Swal.fire({
                        icon: 'info',
                        title: 'Account Created Successfully',
                        html: `
                            <p>Your account has been created!</p>
                            <p><strong>Status:</strong> Pending Approval</p>
                            <p>Please visit the gym to make your payment. Once the admin confirms your payment, your account will be activated.</p>
                        `,
                        confirmButtonColor: '#ff6600',
                        background: '#181818',
                        color: '#fff'
                    });
                }
            });
        } catch (e) {
            console.error('JSON parse error:', e);
            console.error('Received text was:', text);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Server returned an invalid response. Check console for details.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Verification error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'A network error occurred. Please try again.',
            confirmButtonColor: '#ff6600',
            background: '#181818',
            color: '#fff'
        });
    });

    return false; // Prevent any default behavior
}

// If loaded directly (not via AJAX), run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM Content Loaded');
    if (document.getElementById('ft-login-register-btn')) {
        initLoginScripts();
    }
});

// LOGIN FORM SUBMIT
document.addEventListener('submit', function (e) {
    if (e.target && e.target.id === 'ft-login-form') {
        e.preventDefault();
        const username = document.getElementById('ft-login-username').value.trim();
        const password = document.getElementById('ft-login-password').value;
        const remember = document.getElementById('ft-login-remember').checked;

        console.log('=== LOGIN DEBUG ===');
        console.log('Username:', username);
        console.log('Remember:', remember);

        fetch('api/auth.php', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'login',
                username,
                password,
                remember
            })
        })
        .then(res => res.json())
        .then(data => {
            console.log('Login response:', data);
            Swal.fire({
                icon: data.success ? 'success' : 'error',
                title: data.success ? 'Success' : 'Error',
                text: data.message,
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            }).then(() => {
                if (data.success) {
                    // Redirect to admin dashboard if admin, else reload or redirect to member dashboard
                    if (data.role === 'admin') {
                        window.location.href = 'admin/index_admin.php';
                    } else {
                        window.location.href = 'member/index_member.php';
                    }
                }
            });
        })
        .catch(error => {
            console.error('Login error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'A network error occurred. Please try again.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        });
    }
});

// REGISTER FORM SUBMIT
document.addEventListener('submit', function (e) {
    if (e.target && e.target.id === 'ft-register-form') {
        e.preventDefault();

        const form = document.getElementById('ft-register-form');
        const formData = new FormData(form);

        // Get values
        const username = document.getElementById('ft-register-username').value.trim();
        const email = document.getElementById('ft-register-email').value.trim();
        const fullName = document.getElementById('ft-register-fullname').value.trim();
        const phone = document.getElementById('ft-register-phone').value.trim();
        const address = document.getElementById('ft-register-address').value.trim();
        const password = document.getElementById('ft-register-password').value;
        const confirm = document.getElementById('ft-register-confirm').value;
        const planId = document.getElementById('ft-register-plan').value;

        // DEBUG: Log form data
        console.log('=== REGISTRATION DEBUG ===');
        console.log('Username:', username);
        console.log('Email:', email);
        console.log('Full Name:', fullName);
        console.log('Phone:', phone);
        console.log('Address:', address);
        console.log('Plan ID:', planId);
        console.log('Profile Picture:', document.getElementById('ft-register-profile').files[0]?.name || 'None');

        // Validate plan_id before sending
        if (!planId || planId === '') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Please select a membership plan.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
            return;
        }

        // Validate passwords match
        if (password !== confirm) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Passwords do not match.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
            return;
        }

        // Add action manually
        formData.append('action', 'register');

        // Ensure all fields are set
        formData.set('username', username);
        formData.set('email', email);
        formData.set('full_name', fullName);
        formData.set('phone', phone);
        formData.set('address', address);
        formData.set('password', password);
        formData.set('confirm', confirm);
        formData.set('plan_id', planId);

        console.log('Sending registration request...');

        fetch('api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(res => {
            console.log('Response status:', res.status);
            return res.text();
        })
        .then(text => {
            console.log('Raw response:', text);
            try {
                const data = JSON.parse(text);
                console.log('Registration response:', data);
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.success ? 'Success' : 'Error',
                    text: data.message,
                    confirmButtonColor: '#ff6600',
                    background: '#181818',
                    color: '#fff'
                }).then(() => {
                    // Only show the verify modal here, do NOT reload!
                    if (data.success && data.email) {
                        form.reset();
                        document.getElementById('ft-register-profile-filename').textContent = 'No file chosen';
                        document.getElementById('ft-register-modal').classList.remove('active');
                        console.log('Showing verify modal for email:', data.email);
                        document.getElementById('ft-verify-modal').style.display = 'flex';
                        document.getElementById('ft-verify-email').value = data.email;
                        
                        // Ensure verify handler is attached
                        attachVerifyFormHandler();
                    } else {
                        console.log('Not showing verify modal. data:', data);
                    }
                });
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Received text was:', text);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Server returned an invalid response. Check console for details.',
                    confirmButtonColor: '#ff6600',
                    background: '#181818',
                    color: '#fff'
                });
            }
        })
        .catch(error => {
            console.error('Registration error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'A network error occurred. Please try again.',
                confirmButtonColor: '#ff6600',
                background: '#181818',
                color: '#fff'
            });
        });
    }
});