// ====================================
// HOME PAGE JAVASCRIPT
// Database Connection & Animations
// ====================================

(function() {
    'use strict';
    
    console.log('🏠 Home.js initializing...');
    
    // Global statistics data
    let statsData = {
        totalMembers: 0,
        activeMembers: 0,
        totalPlans: 0,
        todayAttendance: 0
    };
    
    // Load statistics from API
    function loadHomeStatistics() {
        console.log('📊 Fetching statistics from API...');
        
        fetch('api/get_home_stats.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('✅ API Response:', data);
            
            if (data.success && data.stats) {
                statsData = data.stats;
                updateStatistics();
            } else {
                console.error('❌ Invalid data structure:', data);
                showError('Failed to load statistics');
            }
        })
        .catch(error => {
            console.error('❌ API Error:', error);
            showError('Connection error. Please check your connection.');
        });
    }
    
    // Update all statistics in the DOM
    function updateStatistics() {
        console.log('🔄 Updating statistics in DOM...');
        
        // Update hero section
        animateValue('hero-total-members', 0, statsData.totalMembers, 1500);
        animateValue('hero-active-members', 0, statsData.activeMembers, 1500);
        animateValue('hero-total-plans', 0, statsData.totalPlans, 1500);
        
        // Update statistics section
        animateValue('stat-total-members', 0, statsData.totalMembers, 2000);
        animateValue('stat-active-members', 0, statsData.activeMembers, 2000);
        animateValue('stat-total-plans', 0, statsData.totalPlans, 2000);
        animateValue('stat-today-attendance', 0, statsData.todayAttendance, 2000);
        
        console.log('✅ Statistics updated successfully');
    }
    
    // Animate number counting
    function animateValue(elementId, start, end, duration) {
        const element = document.getElementById(elementId);
        if (!element) {
            console.warn(`Element not found: ${elementId}`);
            return;
        }
        
        const range = end - start;
        const increment = range / (duration / 16);
        let current = start;
        
        const timer = setInterval(() => {
            current += increment;
            if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
                clearInterval(timer);
                element.textContent = Math.floor(end);
            } else {
                element.textContent = Math.floor(current);
            }
        }, 16);
    }
    
    // Show error message
    function showError(message) {
        console.error('🔴 Error:', message);
        // You can integrate with your notification system here
    }
    
    // Initialize animations on scroll
    function initScrollAnimations() {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        // Observe all animatable elements
        document.querySelectorAll('.stat-box, .feature-card').forEach(el => {
            observer.observe(el);
        });
    }
    
    // Initialize parallax effect
    function initParallax() {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const parallax = document.querySelector('.hero-overlay');
            if (parallax) {
                parallax.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });
    }
    
    // Auto-refresh statistics every 30 seconds
    function startAutoRefresh() {
        setInterval(() => {
            console.log('🔄 Auto-refreshing statistics...');
            loadHomeStatistics();
        }, 30000); // 30 seconds
    }
    
    // Initialize everything when DOM is ready
    function initialize() {
        console.log('🚀 Initializing home page...');
        
        // Load statistics immediately
        loadHomeStatistics();
        
        // Initialize animations
        initScrollAnimations();
        initParallax();
        
        // Start auto-refresh
        startAutoRefresh();
        
        console.log('✅ Home page initialized successfully');
    }
    
    // Export functions to global scope
    window.loadHomeStats = loadHomeStatistics;
    window.updateHomeStats = updateStatistics;
    
    // Initialize when DOM is loaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
    
})();