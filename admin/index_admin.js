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

    fetch(sectionFile)
        .then(response => response.text())
        .then(html => {
            document.getElementById('admin-main-content').innerHTML = html;

            // Dynamically load dashboard.js only for dashboard section
            if (section === 'dashboard') {
                // Remove old script if exists
                const oldScript = document.getElementById('dashboard-js');
                if (oldScript) oldScript.remove();

                // Get the data from the hidden div
                const trendDiv = document.getElementById('trend-data');
                if (trendDiv) {
                    window.dashboardTrendData = JSON.parse(trendDiv.getAttribute('data-values'));
                    window.dashboardTrendLabels = JSON.parse(trendDiv.getAttribute('data-labels'));
                }

                // Now load the dashboard.js script
                const script = document.createElement('script');
                script.src = 'section/script/dashboard.js';
                script.id = 'dashboard-js';
                document.body.appendChild(script);
            }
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