function initLoginScripts() {
    // Show/hide password for login
    document.getElementById('ft-login-showpass')?.addEventListener('click', function() {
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
    document.getElementById('ft-register-showpass')?.addEventListener('click', function() {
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
    document.getElementById('ft-register-showpass2')?.addEventListener('click', function() {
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

    if (regBtn && regModal) {
        regBtn.addEventListener('click', function() {
            regModal.classList.add('active');
        });
    }
    if (regClose && regModal) {
        regClose.addEventListener('click', function() {
            regModal.classList.remove('active');
        });
    }
    // Close modal on outside click
    window.addEventListener('click', function(e) {
        if (e.target === regModal) {
            regModal.classList.remove('active');
        }
    });
}

// If loaded directly (not via AJAX), run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('ft-login-register-btn')) {
        initLoginScripts();
    }
});