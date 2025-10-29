/* ===========================
   FITTRACK - DEBUGGED VERSION
=========================== */

console.log('🚀 FitTrack script.js loaded');

// Global State
const FitTrack = {
    currentSection: 'home',
    isLoading: false,
    cache: {}
};

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ DOM Ready');
    
    // Check if main-content exists
    const mainContent = document.getElementById('main-content');
    console.log('Main content div:', mainContent);
    
    if (!mainContent) {
        console.error('❌ main-content div NOT FOUND!');
        return;
    }
    
    // Initialize
    initializeApp();
    initializeEventListeners();
    initializeScrollEffects();
    
    // Initialize AOS if available
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    }
    
    // Auto-login check
    setTimeout(() => {
        checkAutoLogin();
    }, 500);
});

// Initialize Application
function initializeApp() {
    console.log('🏠 Initializing app...');
    
    // Hide loading screen
    const loadingScreen = document.getElementById('loading-screen');
    if (loadingScreen) {
        setTimeout(() => {
            loadingScreen.classList.add('hidden');
            console.log('✅ Loading screen hidden');
        }, 800);
    }
    
    // Load home section
    loadSection('home');
    setActiveNav('home');
}

// Load Section with Enhanced Debugging
function loadSection(section) {
    console.log(`📂 Loading section: ${section}`);
    
    if (FitTrack.isLoading) {
        console.log('⏳ Already loading, skipping...');
        return;
    }
    
    FitTrack.isLoading = true;
    const mainContent = document.getElementById('main-content');
    
    if (!mainContent) {
        console.error('❌ main-content div not found!');
        FitTrack.isLoading = false;
        return;
    }
    
    // Show loading indicator
    mainContent.innerHTML = `
        <div class="d-flex justify-content-center align-items-center" style="min-height: 60vh; background: #18191c;">
            <div class="text-center">
                <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-light">Loading ${section}...</p>
            </div>
        </div>
    `;
    
    // Determine file path
    let sectionFile = '';
    switch(section) {
        case 'home': sectionFile = 'section/home.php'; break;
        case 'features': sectionFile = 'section/features.php'; break;
        case 'howitworks': sectionFile = 'section/howitworks.php'; break;
        case 'pricing': sectionFile = 'section/pricing.php'; break;
        case 'login': sectionFile = 'section/login.php'; break;
        case 'aboutus': sectionFile = 'section/aboutus.php'; break;
        default: sectionFile = 'section/home.php';
    }
    
    console.log(`📄 Fetching: ${sectionFile}`);
    
    fetch(sectionFile)
        .then(response => {
            console.log(`📡 Response status: ${response.status}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(html => {
            console.log(`✅ Content loaded (${html.length} characters)`);
            console.log('First 100 chars:', html.substring(0, 100));
            
            if (html.trim().length === 0) {
                throw new Error('Empty response from server');
            }
            
            renderSection(section, html);
        })
        .catch(error => {
            console.error('❌ Error loading section:', error);
            mainContent.innerHTML = `
                <div class="container py-5" style="min-height: 60vh; display: flex; align-items: center; justify-content: center;">
                    <div class="alert alert-danger text-center" style="max-width: 600px;">
                        <i class="bi bi-exclamation-triangle fs-1 d-block mb-3"></i>
                        <h4>Oops! Something went wrong</h4>
                        <p>Unable to load ${section}</p>
                        <p class="small text-muted">Error: ${error.message}</p>
                        <button class="btn btn-primary mt-3" onclick="loadSection('${section}')">
                            <i class="bi bi-arrow-clockwise me-2"></i>Retry
                        </button>
                        <button class="btn btn-secondary mt-3 ms-2" onclick="loadSection('home')">
                            <i class="bi bi-house me-2"></i>Go Home
                        </button>
                    </div>
                </div>
            `;
        })
        .finally(() => {
            FitTrack.isLoading = false;
            console.log('✅ Loading complete');
        });
}

// Render Section
function renderSection(section, html) {
    console.log(`🎨 Rendering section: ${section}`);
    
    const mainContent = document.getElementById('main-content');
    if (!mainContent) {
        console.error('❌ main-content div not found during render!');
        return;
    }
    
    mainContent.innerHTML = html;
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Re-initialize AOS
    if (typeof AOS !== 'undefined') {
        setTimeout(() => {
            AOS.refresh();
        }, 100);
    }
    
    // Initialize section-specific scripts
    console.log(`🔧 Initializing ${section} scripts...`);
    
    try {
        switch(section) {
            case 'home':
                if (typeof initHomeSection === 'function') {
                    initHomeSection();
                    console.log('✅ Home section initialized');
                }
                break;
            case 'features':
                if (typeof initFeaturesAnimation === 'function') {
                    initFeaturesAnimation();
                    console.log('✅ Features initialized');
                }
                break;
            case 'howitworks':
                if (typeof initHowItWorksAnimation === 'function') {
                    initHowItWorksAnimation();
                    console.log('✅ How it works initialized');
                }
                break;
            case 'pricing':
                if (typeof initPricingAnimation === 'function') {
                    initPricingAnimation();
                    console.log('✅ Pricing initialized');
                }
                loadPlansDropdown();
                break;
            case 'aboutus':
                if (typeof initAboutUsAnimation === 'function') {
                    initAboutUsAnimation();
                    console.log('✅ About us initialized');
                }
                break;
            case 'login':
                if (typeof initLoginScripts === 'function') {
                    initLoginScripts();
                    console.log('✅ Login initialized');
                }
                loadPlansDropdown();
                break;
        }
    } catch (error) {
        console.error('❌ Error initializing section scripts:', error);
    }
    
    FitTrack.currentSection = section;
    console.log(`✅ Section ${section} fully loaded`);
}

// Load Plans Dropdown
function loadPlansDropdown() {
    console.log('📋 Loading plans dropdown...');
    
    fetch('api/get_plans.php')
        .then(res => res.json())
        .then(data => {
            console.log('Plans data:', data);
            if (data.success && Array.isArray(data.plans)) {
                const select = document.getElementById('ft-register-plan');
                if (select) {
                    select.innerHTML = '<option value="">Select a plan...</option>';
                    data.plans.forEach(plan => {
                        const opt = document.createElement('option');
                        opt.value = plan.id;
                        opt.textContent = `${plan.name} - ₱${parseFloat(plan.price).toLocaleString()} (${plan.duration_days} days)`;
                        select.appendChild(opt);
                    });
                    console.log('✅ Plans loaded');
                }
            }
        })
        .catch(error => console.error('❌ Error loading plans:', error));
}

// Set Active Nav
function setActiveNav(section) {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-section') === section) {
            link.classList.add('active');
        }
    });
}

// Initialize Event Listeners
function initializeEventListeners() {
    console.log('🎯 Setting up event listeners...');
    
    // Event delegation for [data-section] links
    document.addEventListener('click', function(e) {
        const target = e.target.closest('[data-section]');
        if (target) {
            e.preventDefault();
            const section = target.getAttribute('data-section');
            console.log(`🖱️ Clicked: ${section}`);
            loadSection(section);
            setActiveNav(section);
            closeMobileNavbar();
        }
    });
    
    // Logo click
    const navHome = document.getElementById('nav-home');
    if (navHome) {
        navHome.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🏠 Logo clicked');
            loadSection('home');
            setActiveNav('home');
            closeMobileNavbar();
        });
    }
    
    console.log('✅ Event listeners ready');
}

// Close Mobile Navbar
function closeMobileNavbar() {
    const navbarCollapse = document.querySelector('.navbar-collapse');
    if (navbarCollapse && navbarCollapse.classList.contains('show')) {
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(navbarCollapse);
        bsCollapse.hide();
    }
}

// Auto Login Check
function checkAutoLogin() {
    console.log('🔐 Checking auto-login...');
    
    fetch('api/auth.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({ action: 'autologin' })
    })
    .then(res => res.json())
    .then(data => {
        console.log('Auto-login response:', data);
        if (data.success) {
            if (data.role === 'admin') {
                console.log('✅ Redirecting to admin...');
                window.location.href = 'admin/index_admin.php';
            } else if (data.role === 'member') {
                console.log('✅ Redirecting to member...');
                window.location.href = 'member/index_member.php';
            }
        }
    })
    .catch(error => console.log('Auto-login check failed:', error));
}

// Initialize Scroll Effects
function initializeScrollEffects() {
    const navbar = document.getElementById('mainNavbar');
    const scrollTopBtn = document.getElementById('scrollToTop');
    
    if (!navbar || !scrollTopBtn) {
        console.log('⚠️ Navbar or scroll button not found');
        return;
    }
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
        
        if (window.scrollY > 300) {
            scrollTopBtn.classList.add('show');
        } else {
            scrollTopBtn.classList.remove('show');
        }
    });
    
    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    
    console.log('✅ Scroll effects initialized');
}

// Utility Functions
function showToast(icon, title, text) {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: title,
        text: text,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
}

function showConfirm(title, text, confirmText = 'Yes', cancelText = 'No') {
    return Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: true
    });
}

// Export globals
window.FitTrack = FitTrack;
window.loadSection = loadSection;
window.showToast = showToast;
window.showConfirm = showConfirm;

console.log('✅ FitTrack script.js initialized');