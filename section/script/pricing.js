// Choose Plan Function
function choosePlan(planId, planName, planPrice) {
    // Check if user is logged in
    fetch('api/check_session.php')
        .then(response => response.json())
        .then(data => {
            if (data.logged_in) {
                // User is logged in - show confirmation
                Swal.fire({
                    title: 'Select Membership Plan?',
                    html: `
                        <div class="plan-confirmation">
                            <h4>${planName}</h4>
                            <p class="mb-2"><strong>Price:</strong> ₱${planPrice.toLocaleString('en-PH', {minimumFractionDigits: 2})}</p>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle"></i>
                                You will be redirected to complete your membership registration.
                            </div>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#ff7f50',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Select Plan',
                    cancelButtonText: 'Cancel',
                    background: '#18191c',
                    color: '#fff'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Redirect based on role
                        if (data.role === 'member') {
                            window.location.href = 'member/index_member.php?section=membership&plan=' + planId;
                        } else if (data.role === 'admin') {
                            window.location.href = 'admin/index_admin.php?section=plans';
                        }
                    }
                });
            } else {
                // User not logged in - prompt to login/register
                Swal.fire({
                    title: 'Login Required',
                    html: `
                        <div class="login-prompt">
                            <p>Please login or register to select a membership plan.</p>
                            <div class="d-grid gap-2 mt-3">
                                <button class="btn btn-primary" onclick="showLogin()">Login</button>
                                <button class="btn btn-outline-secondary" onclick="showRegister()">Register</button>
                            </div>
                        </div>
                    `,
                    icon: 'info',
                    showConfirmButton: false,
                    showCancelButton: true,
                    cancelButtonText: 'Close',
                    background: '#18191c',
                    color: '#fff',
                    cancelButtonColor: '#6c757d'
                });
            }
        })
        .catch(error => {
            console.error('Session check error:', error);
            // Assume not logged in
            Swal.fire({
                title: 'Login Required',
                text: 'Please login to select a membership plan.',
                icon: 'info',
                confirmButtonColor: '#ff7f50',
                confirmButtonText: 'Go to Login',
                background: '#18191c',
                color: '#fff'
            }).then(() => {
                if (typeof loadSection === 'function') {
                    loadSection('login');
                }
            });
        });
}

// Show login section
function showLogin() {
    Swal.close();
    if (typeof loadSection === 'function') {
        loadSection('login');
    } else {
        window.location.href = 'index.php#login';
    }
}

// Show register (open login modal and switch to register tab)
function showRegister() {
    Swal.close();
    if (typeof loadSection === 'function') {
        loadSection('login');
        // Wait for modal to load, then switch to register tab
        setTimeout(() => {
            const registerTab = document.querySelector('[data-bs-target="#register"]');
            if (registerTab) {
                registerTab.click();
            }
        }, 500);
    } else {
        window.location.href = 'index.php#login';
    }
}

// Pricing animation
function initPricingAnimation() {
    const cards = document.querySelectorAll('.ft-pricing-card');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                }
            });
        }, { threshold: 0.2 });

        cards.forEach(card => observer.observe(card));
    } else {
        cards.forEach(card => card.classList.add('in-view'));
    }
}

// Animate price on hover
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.ft-pricing-card')) {
        initPricingAnimation();

        // Add hover effects
        const pricingCards = document.querySelectorAll('.ft-pricing-card');
        pricingCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                const price = this.querySelector('.ft-pricing-price');
                if (price) {
                    price.style.transform = 'scale(1.1)';
                }
            });

            card.addEventListener('mouseleave', function() {
                const price = this.querySelector('.ft-pricing-price');
                if (price) {
                    price.style.transform = 'scale(1)';
                }
            });
        });
    }
});