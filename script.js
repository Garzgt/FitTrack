// Helper to load section via AJAX
function loadSection(section) {
    let sectionFile = '';
    switch (section) {
        case 'home': sectionFile = 'section/home.php'; break;
        case 'features': sectionFile = 'section/features.php'; break;
        case 'howitworks': sectionFile = 'section/howitworks.php'; break;
        case 'pricing': sectionFile = 'section/pricing.php'; break;
        case 'login': sectionFile = 'section/login.php'; break;
        case 'aboutus': sectionFile = 'section/aboutus.php'; break;
        default: sectionFile = 'section/home.php';
    }

    fetch(sectionFile)
        .then(response => response.text())
        .then(html => {
            document.getElementById('main-content').innerHTML = html;

            // Animation handler for features section
            if (section === 'features' && typeof initFeaturesAnimation === 'function') {
                initFeaturesAnimation();
            }

            // Animation handler for howitworks section
            if (section === 'howitworks' && typeof initHowItWorksAnimation === 'function') {
                initHowItWorksAnimation();
            }

            if (section === 'pricing' && typeof initPricingAnimation === 'function') {
                initPricingAnimation();
            }

            if (section === 'aboutus' && typeof initAboutUsAnimation === 'function') {
                initAboutUsAnimation();
            }

            // Login section: initialize scripts and load plans dropdown
            if (section === 'login' && typeof initLoginScripts === 'function') {
                initLoginScripts();
                loadPlansDropdown(); // <-- Ensures dropdown is filled after AJAX load
            }
        });
}

// Function to load membership plans into the register dropdown
function loadPlansDropdown() {
    fetch('api/get_plans.php')
        .then(res => res.json())
        .then(data => {
            if (data.success && Array.isArray(data.plans)) {
                const select = document.getElementById('ft-register-plan');
                if (select) {
                    select.innerHTML = '<option value="">Select a plan...</option>'; // Reset options
                    data.plans.forEach(plan => {
                        const opt = document.createElement('option');
                        opt.value = plan.id;
                        opt.textContent = `${plan.name} - ₱${plan.price} (${plan.duration_days} days)`;
                        select.appendChild(opt);
                    });
                }
            }
        });
}

// Set active nav link (only for navbar)
function setActiveNav(section) {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-section') === section) {
            link.classList.add('active');
        }
    });
}

// Initial load and event listeners
document.addEventListener('DOMContentLoaded', function () {
    loadSection('home');
    setActiveNav('home');

    // Event delegation for all [data-section] links/buttons
    document.addEventListener('click', function (e) {
        const target = e.target.closest('[data-section]');
        if (target) {
            e.preventDefault();
            const section = target.getAttribute('data-section');
            loadSection(section);
            setActiveNav(section);
        }
    });

    // Logo click as Home
    const navHome = document.getElementById('nav-home');
    if (navHome) {
        navHome.addEventListener('click', function (e) {
            e.preventDefault();
            loadSection('home');
            setActiveNav('home');
        });
    }


        // Auto-close mobile navbar on nav-link click (Bootstrap 5)
    document.querySelectorAll('.navbar-nav .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                const collapse = bootstrap.Collapse.getOrCreateInstance(navbarCollapse);
                collapse.hide();
            }
        });
    });
});

// Auto-login check (optional, for session/remember me)
fetch('api/auth.php', {
    method: 'POST',
    body: new URLSearchParams({ action: 'autologin' })
})
.then(res => res.json())
.then(data => {
    if (data.success) {
        if (data.role === 'admin') {
            window.location.href = 'admin/index_admin.php';
        } else if (data.role === 'member') {
            window.location.href = 'member/index_member.php';
        }
        // You can add more roles if needed
    }
});