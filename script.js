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
            if (section === 'login' && typeof initLoginScripts === 'function') {
    initLoginScripts();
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
});