// ================================================
// FITTRACK - MAIN JAVASCRIPT
// Navigation, Section Loading & Global Functions
// ================================================

console.log('🚀 FitTrack Loading...');

// ===================================
// GLOBAL VARIABLES
// ===================================
let currentSection = 'home';
let isLoading = false;

// ===================================
// LOADING SCREEN HANDLER
// ===================================
window.addEventListener('load', function() {
    const loadingScreen = document.getElementById('loading-screen');
    
    setTimeout(() => {
        loadingScreen.classList.add('loaded');
        console.log('✅ FitTrack Loaded Successfully');
    }, 800);
});

// ===================================
// SECTION LOADING FUNCTION
// ===================================
function loadSection(section) {
    if (isLoading || section === currentSection) {
        return;
    }

    isLoading = true;
    const mainContent = document.getElementById('main-content');
    
    // Show loading state
    mainContent.style.opacity = '0';
    mainContent.style.transform = 'translateY(20px)';
    
    // Determine section file
    let sectionFile = '';
    switch (section) {
        case 'home':
            sectionFile = 'section/home.php';
            break;
        case 'features':
            sectionFile = 'section/features.php';
            break;
        case 'howitworks':
            sectionFile = 'section/howitworks.php';
            break;
        case 'pricing':
            sectionFile = 'section/pricing.php';
            break;
        case 'aboutus':
            sectionFile = 'section/aboutus.php';
            break;
        case 'login':
            sectionFile = 'section/login.php';
            break;
        default:
            sectionFile = 'section/home.php';
            section = 'home';
    }

    console.log(`📄 Loading section: ${section}`);

    // Fetch and load section
    fetch(sectionFile)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(html => {
            // Update content
            mainContent.innerHTML = html;
            
            // Smooth transition in
            setTimeout(() => {
                mainContent.style.opacity = '1';
                mainContent.style.transform = 'translateY(0)';
            }, 50);

            // Update current section
            currentSection = section;

            // Initialize section-specific scripts
            initializeSectionScripts(section);

            // Update navbar active state
            setActiveNav(section);

            // Scroll to top smoothly
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            // Update page title
            updatePageTitle(section);

            isLoading = false;
            console.log(`✅ Section loaded: ${section}`);
        })
        .catch(error => {
            console.error('❌ Error loading section:', error);
            mainContent.innerHTML = `
                <div class="error-container text-center py-5">
                    <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 4rem;"></i>
                    <h3 class="mt-3 text-white">Oops! Something went wrong</h3>
                    <p class="text-muted">Failed to load section: ${section}</p>
                    <button class="btn btn-primary-custom mt-3" onclick="loadSection('home')">
                        <i class="bi bi-house-fill me-2"></i>Go Home
                    </button>
                </div>
            `;
            mainContent.style.opacity = '1';
            mainContent.style.transform = 'translateY(0)';
            isLoading = false;
        });
}

// ===================================
// INITIALIZE SECTION-SPECIFIC SCRIPTS
// ===================================
function initializeSectionScripts(section) {
    try {
        switch(section) {
            case 'home':
                if (typeof AOS !== 'undefined') {
                    AOS.refresh();
                }
                break;
                
            case 'features':
                if (typeof initFeaturesAnimation === 'function') {
                    initFeaturesAnimation();
                }
                break;
                
            case 'howitworks':
                if (typeof initHowItWorksAnimation === 'function') {
                    initHowItWorksAnimation();
                }
                break;
                
            case 'pricing':
                if (typeof initPricingAnimation === 'function') {
                    initPricingAnimation();
                }
                if (typeof loadPlansDropdown === 'function') {
                    loadPlansDropdown();
                }
                break;
                
            case 'aboutus':
                if (typeof initAboutUsAnimation === 'function') {
                    initAboutUsAnimation();
                }
                break;
                
            case 'login':
                if (typeof initLoginScripts === 'function') {
                    initLoginScripts();
                }
                if (typeof loadPlansDropdown === 'function') {
                    loadPlansDropdown();
                }
                break;
        }
        
        // Re-initialize AOS if available
        if (typeof AOS !== 'undefined') {
            AOS.refresh();
        }
        
    } catch (error) {
        console.warn('⚠️ Section script initialization warning:', error);
    }
}

// ===================================
// UPDATE PAGE TITLE
// ===================================
function updatePageTitle(section) {
    const titles = {
        home: 'FitTrack - Gym Membership & Attendance Management',
        features: 'Features - FitTrack',
        howitworks: 'How It Works - FitTrack',
        pricing: 'Pricing Plans - FitTrack',
        aboutus: 'About Us - FitTrack',
        login: 'Login - FitTrack'
    };
    
    document.title = titles[section] || titles.home;
}

// ===================================
// SET ACTIVE NAVBAR LINK
// ===================================
function setActiveNav(section) {
    // Remove active class from all links
    document.querySelectorAll('.nav-link-custom').forEach(link => {
        link.classList.remove('active');
    });
    
    // Add active class to current section link
    const activeLink = document.querySelector(`.nav-link-custom[data-section="${section}"]`);
    if (activeLink) {
        activeLink.classList.add('active');
    }
}

// ===================================
// LOAD MEMBERSHIP PLANS DROPDOWN
// ===================================
function loadPlansDropdown() {
    fetch('api/get_plans.php')
        .then(res => res.json())
        .then(data => {
            if (data.success && Array.isArray(data.plans)) {
                const select = document.getElementById('ft-register-plan');
                if (select) {
                    select.innerHTML = '<option value="">Select a membership plan...</option>';
                    data.plans.forEach(plan => {
                        const opt = document.createElement('option');
                        opt.value = plan.id;
                        opt.textContent = `${plan.name} - ₱${Number(plan.price).toLocaleString()} (${plan.duration_days} days)`;
                        select.appendChild(opt);
                    });
                    console.log('✅ Plans loaded:', data.plans.length);
                }
            }
        })
        .catch(err => console.error('❌ Error loading plans:', err));
}

// ===================================
// NAVBAR SCROLL EFFECT
// ===================================
let lastScroll = 0;
const navbar = document.getElementById('mainNavbar');

window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;
    
    // Add scrolled class for styling
    if (currentScroll > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
    
    // Hide/show navbar on scroll (optional)
    // Uncomment if you want auto-hide navbar
    /*
    if (currentScroll > lastScroll && currentScroll > 100) {
        navbar.style.transform = 'translateY(-100%)';
    } else {
        navbar.style.transform = 'translateY(0)';
    }
    */
    
    lastScroll = currentScroll;
});

// ===================================
// SCROLL TO TOP BUTTON
// ===================================
const scrollTopBtn = document.getElementById('scrollTopBtn');

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        scrollTopBtn.classList.add('show');
    } else {
        scrollTopBtn.classList.remove('show');
    }
});

scrollTopBtn.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});

// ===================================
// EVENT DELEGATION FOR NAVIGATION
// ===================================
document.addEventListener('click', function(e) {
    const target = e.target.closest('[data-section]');
    
    if (target) {
        e.preventDefault();
        const section = target.getAttribute('data-section');
        loadSection(section);
        
        // Close mobile menu if open
        const navbarCollapse = document.querySelector('.navbar-collapse');
        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
            if (bsCollapse) {
                bsCollapse.hide();
            }
        }
    }
});

// ===================================
// LOGO CLICK TO HOME
// ===================================
const navHome = document.getElementById('nav-home');
if (navHome) {
    navHome.addEventListener('click', function(e) {
        e.preventDefault();
        loadSection('home');
    });
}

// ===================================
// AUTO-CLOSE MOBILE MENU ON LINK CLICK
// ===================================
document.querySelectorAll('.navbar-nav .nav-link').forEach(function(link) {
    link.addEventListener('click', function() {
        const navbarCollapse = document.querySelector('.navbar-collapse');
        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
            if (bsCollapse) {
                bsCollapse.hide();
            } else {
                const newCollapse = new bootstrap.Collapse(navbarCollapse);
                newCollapse.hide();
            }
        }
    });
});

// ===================================
// AUTO-LOGIN CHECK (SESSION/REMEMBER ME)
// ===================================
fetch('api/auth.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: new URLSearchParams({ action: 'autologin' })
})
.then(res => res.json())
.then(data => {
    if (data.success) {
        console.log('🔐 Auto-login successful:', data.role);
        
        // Redirect based on role
        if (data.role === 'admin') {
            window.location.href = 'admin/index_admin.php';
        } else if (data.role === 'member') {
            window.location.href = 'member/index_member.php';
        }
    }
})
.catch(err => console.log('ℹ️ No active session'));

// ===================================
// INITIAL PAGE LOAD
// ===================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('📱 DOM Content Loaded');
    
    // Load home section by default
    loadSection('home');
    
    // Add smooth transition to main content
    const mainContent = document.getElementById('main-content');
    mainContent.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    
    // Initialize Bootstrap components
    initBootstrapComponents();
    
    console.log('✅ FitTrack Initialized');
});

// ===================================
// INITIALIZE BOOTSTRAP COMPONENTS
// ===================================
function initBootstrapComponents() {
    // Initialize all tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize all popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

// ===================================
// KEYBOARD NAVIGATION
// ===================================
document.addEventListener('keydown', function(e) {
    // ESC key to close modals or return home
    if (e.key === 'Escape') {
        const openModals = document.querySelectorAll('.modal.show');
        if (openModals.length === 0 && currentSection !== 'home') {
            loadSection('home');
        }
    }
});

// ===================================
// HANDLE PAGE VISIBILITY CHANGE
// ===================================
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        console.log('👀 Page is visible again');
        // Refresh current section if needed
        if (typeof AOS !== 'undefined') {
            AOS.refresh();
        }
    }
});

// ===================================
// HANDLE ONLINE/OFFLINE STATUS
// ===================================
window.addEventListener('online', function() {
    console.log('🌐 Connection restored');
    
    Swal.fire({
        icon: 'success',
        title: 'Back Online',
        text: 'Your internet connection has been restored.',
        timer: 2000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    });
});

window.addEventListener('offline', function() {
    console.log('📡 Connection lost');
    
    Swal.fire({
        icon: 'warning',
        title: 'No Internet',
        text: 'Please check your internet connection.',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    });
});

// ===================================
// PREVENT CONTEXT MENU (OPTIONAL)
// ===================================
// Uncomment if you want to disable right-click
/*
document.addEventListener('contextmenu', function(e) {
    e.preventDefault();
    return false;
});
*/

// ===================================
// CONSOLE WELCOME MESSAGE
// ===================================
console.log('%c🏋️ Welcome to FitTrack! 💪', 'color: #ff7f50; font-size: 20px; font-weight: bold;');
console.log('%cGym Membership & Attendance Management System', 'color: #3498db; font-size: 14px;');
console.log('%c⚠️ Warning: Do not paste any code here unless you know what you\'re doing!', 'color: #e74c3c; font-size: 12px; font-weight: bold;');

// ===================================
// EXPORT FUNCTIONS FOR GLOBAL ACCESS
// ===================================
window.loadSection = loadSection;
window.loadPlansDropdown = loadPlansDropdown;
window.setActiveNav = setActiveNav;

console.log('✅ script.js loaded successfully');