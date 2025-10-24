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

    // Confirmation code form submit (attach after modal is in DOM)
    const verifyForm = document.getElementById('ft-verify-form');
    if (verifyForm) {
        verifyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const email = document.getElementById('ft-verify-email').value;
            const code = document.getElementById('ft-verify-code').value;
            fetch('api/verify_code.php', {
                method: 'POST',
                body: new URLSearchParams({ email, code })
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.success ? 'Success' : 'Error',
                    text: data.message,
                    confirmButtonColor: '#ff6600',
                    background: '#181818',
                    color: '#fff'
                }).then(() => {
                    if (data.success) {
                        document.getElementById('ft-verify-modal').style.display = 'none';
                        // Optionally reload or redirect
                        // window.location.reload();
                    }
                });
            });
        });
    }
}

// Load membership plans into the select dropdown (only if element exists)
function loadPlansDropdown() {
    fetch('api/get_plans.php')
        .then(res => res.json())
        .then(data => {
            const select = document.getElementById('ft-register-plan');
            if (select && data.success && Array.isArray(data.plans)) {
                select.innerHTML = '<option value="">Select a plan...</option>'; // Reset options
                data.plans.forEach(plan => {
                    const opt = document.createElement('option');
                    opt.value = plan.id;
                    opt.textContent = `${plan.name} - ₱${plan.price} (${plan.duration_days} days)`;
                    select.appendChild(opt);
                });
            }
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

// If loaded directly (not via AJAX), run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function () {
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
                            location.reload(); // or redirect to member dashboard if you have one
                        }
                    }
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

        // Add action manually
        formData.append('action', 'register');

        // Add fields not in formData (if needed)
        formData.set('username', document.getElementById('ft-register-username').value.trim());
        formData.set('email', document.getElementById('ft-register-email').value.trim());
        formData.set('full_name', document.getElementById('ft-register-fullname').value.trim());
        formData.set('phone', document.getElementById('ft-register-phone').value.trim());
        formData.set('address', document.getElementById('ft-register-address').value.trim());
        formData.set('password', document.getElementById('ft-register-password').value);
        formData.set('confirm', document.getElementById('ft-register-confirm').value);
        formData.set('plan_id', document.getElementById('ft-register-plan').value);

        fetch('api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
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
                    document.getElementById('ft-register-modal').classList.remove('active');
                    console.log('Showing verify modal for email:', data.email); // <-- Debug log
                    document.getElementById('ft-verify-modal').style.display = 'flex';
                    document.getElementById('ft-verify-email').value = data.email;
                } else {
                    console.log('Not showing verify modal. data:', data);
                }
            });
        });
    }
});

// CONFIRMATION CODE FORM SUBMIT
document.addEventListener('DOMContentLoaded', function () {
    const verifyForm = document.getElementById('ft-verify-form');
    if (verifyForm) {
        verifyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const email = document.getElementById('ft-verify-email').value;
            const code = document.getElementById('ft-verify-code').value;
            fetch('api/verify_code.php', {
                method: 'POST',
                body: new URLSearchParams({ email, code })
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.success ? 'Success' : 'Error',
                    text: data.message,
                    confirmButtonColor: '#ff6600',
                    background: '#181818',
                    color: '#fff'
                }).then(() => {
                    if (data.success) {
                        document.getElementById('ft-verify-modal').style.display = 'none';
                        // Optionally, redirect to login or auto-fill login form:
                        // window.location.reload();
                    }
                });
            });
        });
    }
});