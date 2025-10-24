// Helper to load admin sections via AJAX
function loadAdminSection(section) {
    let sectionFile = '';
    switch (section) {
        case 'dashboard': sectionFile = 'sections/dashboard.php'; break;
        case 'members': sectionFile = 'sections/members.php'; break;
        case 'payments': sectionFile = 'sections/payments.php'; break;
        case 'plans': sectionFile = 'sections/plans.php'; break;
        case 'attendance': sectionFile = 'sections/attendance.php'; break;
        case 'reports': sectionFile = 'sections/reports.php'; break;
        case 'settings': sectionFile = 'sections/settings.php'; break;
        default: sectionFile = 'sections/dashboard.php';
    }

    fetch('admin/' + sectionFile)
        .then(response => response.text())
        .then(html => {
            document.getElementById('admin-main-content').innerHTML = html;
        });
}

// Set active nav link
function setActiveAdminNav(section) {
    document.querySelectorAll('.admin-sidebar-nav .nav-link').forEach(link => {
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

    // Sidebar nav click
    document.querySelectorAll('.admin-sidebar-nav .nav-link[data-section]').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const section = this.getAttribute('data-section');
            loadAdminSection(section);
            setActiveAdminNav(section);

            // Close sidebar on mobile
            const sidebar = document.getElementById('adminSidebar');
            if (window.innerWidth < 992 && sidebar.classList.contains('show')) {
                const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(sidebar);
                offcanvas.hide();
            }
        });
    });

    // Logo click = dashboard
    document.getElementById('admin-nav-home').addEventListener('click', function (e) {
        e.preventDefault();
        loadAdminSection('dashboard');
        setActiveAdminNav('dashboard');
    });

    // Logout
    document.getElementById('admin-logout').addEventListener('click', function (e) {
        e.preventDefault();
        fetch('api/auth.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'logout' })
        })
        .then(res => res.json())
        .then(data => {
            window.location.href = '../index.php';
        });
    });
});