// Helper to load member sections via AJAX
function loadMemberSection(section) {
    let sectionFile = '';
    switch (section) {
        case 'dashboard': sectionFile = 'section/dashboard.php'; break;
        case 'profile': sectionFile = 'section/profile.php'; break;
        case 'membership': sectionFile = 'section/membership.php'; break;
        case 'payment': sectionFile = 'section/payment.php'; break;
        case 'attendance': sectionFile = 'section/attendance.php'; break;
        case 'scanqr': sectionFile = 'section/scanqr.php'; break;
        default: sectionFile = 'section/dashboard.php';
    }

    fetch(sectionFile)
        .then(response => response.text())
        .then(html => {
            const mainContent = document.getElementById('member-main-content');
            mainContent.innerHTML = html;
            
            // Remove aria-hidden to fix accessibility warning
            mainContent.removeAttribute('aria-hidden');

            // DASHBOARD
            if (section === 'dashboard') {
                const oldScript = document.getElementById('dashboard-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/dashboard.js';
                script.id = 'dashboard-js';
                script.onload = function() {
                    if (typeof window.initMemberDashboard === 'function') {
                        window.initMemberDashboard();
                    }
                };
                document.body.appendChild(script);
            }

            // PROFILE
            if (section === 'profile') {
                const oldScript = document.getElementById('profile-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/profile.js';
                script.id = 'profile-js';
                script.onload = function() {
                    if (typeof window.initProfilePage === 'function') {
                        window.initProfilePage();
                    }
                };
                document.body.appendChild(script);
            }

            // MEMBERSHIP
            if (section === 'membership') {
                const oldScript = document.getElementById('membership-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/membership.js';
                script.id = 'membership-js';
                script.onload = function() {
                    if (typeof window.initMembershipPage === 'function') {
                        window.initMembershipPage();
                    }
                };
                document.body.appendChild(script);
            }

            // PAYMENT
            if (section === 'payment') {
                const oldScript = document.getElementById('payment-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/payment.js';
                script.id = 'payment-js';
                script.onload = function() {
                    if (typeof window.initPaymentPage === 'function') {
                        window.initPaymentPage();
                    }
                };
                document.body.appendChild(script);
            }

            // ATTENDANCE
            if (section === 'attendance') {
                const oldScript = document.getElementById('attendance-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/attendance.js';
                script.id = 'attendance-js';
                script.onload = function() {
                    if (typeof window.initAttendancePage === 'function') {
                        window.initAttendancePage();
                    }
                };
                document.body.appendChild(script);
            }

            // SCAN QR
            if (section === 'scanqr') {
                const oldScript = document.getElementById('scanqr-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'script/scanqr.js';
                script.id = 'scanqr-js';
                script.onload = function() {
                    if (typeof window.initScanQRPage === 'function') {
                        window.initScanQRPage();
                    }
                };
                document.body.appendChild(script);
            }
        })
        .catch(error => {
            console.error('Error loading section:', error);
            const mainContent = document.getElementById('member-main-content');
            mainContent.innerHTML = `
                <div class="container mt-5">
                    <div class="alert alert-danger">
                        <h4><i class="bi bi-exclamation-triangle"></i> Error Loading Section</h4>
                        <p>Failed to load the requested page. Please try again.</p>
                        <button class="btn btn-primary" onclick="location.reload()">
                            <i class="bi bi-arrow-clockwise"></i> Reload Page
                        </button>
                    </div>
                </div>
            `;
        });
}

// Set active nav link
function setActiveMemberNav(section) {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-section') === section) {
            link.classList.add('active');
        }
    });
}

// Initial load and event listeners
document.addEventListener('DOMContentLoaded', function () {
    loadMemberSection('dashboard');
    setActiveMemberNav('dashboard');

    // Event delegation for all [data-section] links/buttons
    document.addEventListener('click', function (e) {
        const target = e.target.closest('[data-section]');
        if (target) {
            e.preventDefault();
            const section = target.getAttribute('data-section');
            loadMemberSection(section);
            setActiveMemberNav(section);

            // Auto-close mobile navbar on nav-link click (Bootstrap 5)
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                const collapse = bootstrap.Collapse.getOrCreateInstance(navbarCollapse);
                collapse.hide();
            }
        }
    });

    // Logo click as Home
    const navHome = document.getElementById('member-nav-home');
    if (navHome) {
        navHome.addEventListener('click', function (e) {
            e.preventDefault();
            loadMemberSection('dashboard');
            setActiveMemberNav('dashboard');
        });
    }

    // Logout with SweetAlert2 confirmation
    const logoutBtn = document.getElementById('member-logout');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Logout?',
                text: "Are you sure you want to log out?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff7f50',
                cancelButtonColor: '#23252a',
                confirmButtonText: 'Yes, logout',
                background: '#18191c',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('../api/auth.php', {
                        method: 'POST',
                        body: new URLSearchParams({ action: 'logout' })
                    })
                        .then(res => res.json())
                        .then(data => {
                            window.location.href = '../index.php';
                        });
                }
            });
        });
    }
});