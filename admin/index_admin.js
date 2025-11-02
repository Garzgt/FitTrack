// Helper to load admin sections via AJAX
function loadAdminSection(section) {
    let sectionFile = '';
    switch (section) {
        case 'dashboard': sectionFile = 'section/dashboard.php'; break;
        case 'members': sectionFile = 'section/members.php'; break;
        case 'payments': sectionFile = 'section/payments.php'; break;
        case 'plans': sectionFile = 'section/plans.php'; break;
        case 'attendance': sectionFile = 'section/attendance.php'; break;
        case 'reports': sectionFile = 'section/reports.php'; break;
        case 'settings': sectionFile = 'section/settings.php'; break;
        default: sectionFile = 'section/dashboard.php';
    }

    // ✅ CHECK AND UPDATE EXPIRED MEMBERSHIPS FIRST (BEFORE LOADING SECTION)
    fetch('../api/update_expired_memberships.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('✅ Membership status check:', {
                    expired: data.expired_memberships,
                    users_updated: data.users_updated
                });
            }
        })
        .catch(error => {
            console.error('❌ Error checking expired memberships:', error);
        });

    fetch(sectionFile)
        .then(response => response.text())
        .then(html => {
            const mainContent = document.getElementById('admin-main-content');
            mainContent.innerHTML = html;

            // REMOVE aria-hidden to fix accessibility warning
            mainContent.removeAttribute('aria-hidden');

            // DASHBOARD
            if (section === 'dashboard') {
                const oldScript = document.getElementById('dashboard-js');
                if (oldScript) oldScript.remove();

                const trendDiv = document.getElementById('trend-data');
                if (trendDiv) {
                    window.dashboardTrendData = JSON.parse(trendDiv.getAttribute('data-values'));
                    window.dashboardTrendLabels = JSON.parse(trendDiv.getAttribute('data-labels'));
                }

                const script = document.createElement('script');
                script.src = 'section/script/dashboard.js';
                script.id = 'dashboard-js';
                document.body.appendChild(script);
            }

            // MEMBERS
            if (section === 'members') {
                const oldScript = document.getElementById('members-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/members.js';
                script.id = 'members-js';
                script.onload = function () {
                    if (typeof window.initMembersEvents === 'function') {
                        window.initMembersEvents();
                    }
                };
                document.body.appendChild(script);
            }

            // PAYMENTS
            if (section === 'payments') {
                const oldScript = document.getElementById('payments-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/payments.js';
                script.id = 'payments-js';
                script.onload = function () {
                    if (typeof window.initPaymentsPage === 'function') {
                        window.initPaymentsPage();
                    }
                };
                document.body.appendChild(script);
            }

            // PLANS
            if (section === 'plans') {
                const oldScript = document.getElementById('plans-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/plans.js';
                script.id = 'plans-js';
                script.onload = function () {
                    if (typeof window.initPlansPage === 'function') {
                        window.initPlansPage();
                    }
                };
                document.body.appendChild(script);
            }

            // ATTENDANCE
            if (section === 'attendance') {
                const oldScript = document.getElementById('attendance-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/attendance.js';
                script.id = 'attendance-js';
                script.onload = function () {
                    if (typeof window.initAttendancePage === 'function') {
                        window.initAttendancePage();
                    }
                };
                document.body.appendChild(script);
            }

            // REPORTS
            if (section === 'reports') {
                const oldScript = document.getElementById('reports-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/reports.js';
                script.id = 'reports-js';
                script.onload = function () {
                    if (typeof window.initReportsPage === 'function') {
                        window.initReportsPage();
                    }
                };
                document.body.appendChild(script);
            }

            // SETTINGS
            if (section === 'settings') {
                const oldScript = document.getElementById('settings-js');
                if (oldScript) oldScript.remove();

                const script = document.createElement('script');
                script.src = 'section/script/settings.js';
                script.id = 'settings-js';
                script.onload = function () {
                    if (typeof window.initSettingsPage === 'function') {
                        window.initSettingsPage();
                    }
                };
                document.body.appendChild(script);
            }
        })
        .catch(error => {
            console.error('Error loading section:', error);
            const mainContent = document.getElementById('admin-main-content');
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
function setActiveAdminNav(section) {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-section') === section) {
            link.classList.add('active');
        }
    });
}

// Initial load and event listeners
document.addEventListener('DOMContentLoaded', function () {
    loadAdminSection('dashboard');
    setActiveAdminNav('dashboard');

    // Event delegation for all [data-section] links/buttons
    document.addEventListener('click', function (e) {
        const target = e.target.closest('[data-section]');
        if (target) {
            e.preventDefault();
            const section = target.getAttribute('data-section');
            loadAdminSection(section);
            setActiveAdminNav(section);

            // Auto-close mobile navbar on nav-link click (Bootstrap 5)
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                const collapse = bootstrap.Collapse.getOrCreateInstance(navbarCollapse);
                collapse.hide();
            }
        }
    });

    // Logo click as Home
    const navHome = document.getElementById('admin-nav-home');
    if (navHome) {
        navHome.addEventListener('click', function (e) {
            e.preventDefault();
            loadAdminSection('dashboard');
            setActiveAdminNav('dashboard');
        });
    }

    // Logout with SweetAlert2 confirmation
    const logoutBtn = document.getElementById('admin-logout');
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