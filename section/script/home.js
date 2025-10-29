/* ===========================
   FITTRACK HOME PAGE SCRIPTS
   Counter Animation, Scroll Effects & Interactions
=========================== */

console.log('🏠 home.js loaded');

// Initialize Home Section
function initHomeSection() {
    console.log('✅ Initializing home section...');
    
    // Initialize counter animation
    initCounterAnimation();
    
    // Initialize scroll effects
    initScrollAnimations();
    
    // Initialize click handlers
    initHomeClickHandlers();
    
    console.log('✅ Home section fully initialized');
}

// Animated Counter with Intersection Observer
function initCounterAnimation() {
    const counters = document.querySelectorAll('.stat-number[data-target]');
    
    if (counters.length === 0) {
        console.log('⚠️ No counters found');
        return;
    }
    
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    counters.forEach(counter => {
        observer.observe(counter);
        console.log(`📊 Observing counter: ${counter.getAttribute('data-target')}`);
    });
}

// Animate Individual Counter
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60fps
    let current = 0;
    
    console.log(`🎯 Animating counter to: ${target}`);
    
    const updateCounter = () => {
        current += increment;
        if (current < target) {
            element.textContent = Math.floor(current).toLocaleString();
            requestAnimationFrame(updateCounter);
        } else {
            element.textContent = target.toLocaleString();
            console.log(`✅ Counter reached: ${target}`);
        }
    };
    
    updateCounter();
}

// Scroll Animations & Parallax
function initScrollAnimations() {
    console.log('🎬 Initializing scroll animations...');
    
    // Parallax effect for hero background
    let ticking = false;
    
    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(() => {
                handleScrollEffects();
                ticking = false;
            });
            ticking = true;
        }
    });
    
    // Scroll indicator click
    const scrollIndicator = document.querySelector('.scroll-indicator');
    if (scrollIndicator) {
        scrollIndicator.addEventListener('click', () => {
            const statsSection = document.querySelector('.stats-section');
            if (statsSection) {
                statsSection.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
    
    console.log('✅ Scroll animations ready');
}

// Handle Scroll Effects
function handleScrollEffects() {
    const scrolled = window.pageYOffset;
    
    // Parallax hero background
    const hero = document.querySelector('.fittrack-hero');
    if (hero && scrolled < window.innerHeight) {
        hero.style.transform = `translateY(${scrolled * 0.5}px)`;
    }
    
    // Fade out scroll indicator
    const scrollIndicator = document.querySelector('.scroll-indicator');
    if (scrollIndicator) {
        const opacity = 1 - (scrolled / 300);
        scrollIndicator.style.opacity = Math.max(0, opacity);
    }
}

// Initialize Click Handlers
function initHomeClickHandlers() {
    console.log('🖱️ Setting up home click handlers...');
    
    // Stat cards click effect
    const statCards = document.querySelectorAll('.stat-card-home');
    statCards.forEach(card => {
        card.addEventListener('click', function() {
            // Pulse animation on click
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 200);
        });
    });
    
    // Feature cards hover sound (optional - can add audio)
    const featureCards = document.querySelectorAll('.feature-card-home');
    featureCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            console.log('🎯 Hovered feature:', this.querySelector('.feature-title')?.textContent);
        });
    });
    
    // Member cards interactive
    const memberCards = document.querySelectorAll('.member-card');
    memberCards.forEach(card => {
        card.addEventListener('click', function() {
            const memberName = this.querySelector('.member-name')?.textContent;
            console.log('👤 Clicked member:', memberName);
            
            // Optional: Show member details
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Welcome!',
                    text: `${memberName} joined our gym family!`,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        });
    });
    
    console.log('✅ Click handlers ready');
}

// Copy email/phone on click
function initContactCopy() {
    const contactItems = document.querySelectorAll('.contact-item');
    
    contactItems.forEach(item => {
        item.addEventListener('click', function() {
            const text = this.querySelector('p')?.textContent;
            if (text && navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    if (typeof showToast === 'function') {
                        showToast('success', 'Copied!', `${text} copied to clipboard`);
                    }
                });
            }
        });
    });
}

// Stats refresh animation
function refreshStats() {
    const statNumbers = document.querySelectorAll('.stat-number');
    statNumbers.forEach(stat => {
        stat.style.transform = 'scale(0)';
        setTimeout(() => {
            stat.style.transition = 'transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
            stat.style.transform = 'scale(1)';
        }, 100);
    });
}

// Reveal elements on scroll
function initRevealOnScroll() {
    const revealElements = document.querySelectorAll('[data-aos]');
    
    if (revealElements.length === 0 || typeof AOS === 'undefined') {
        return;
    }
    
    AOS.refresh();
    console.log('✅ AOS animations refreshed');
}

// Lazy load images
function initLazyLoad() {
    const images = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        images.forEach(img => {
            img.src = img.dataset.src;
        });
    }
}

// Typing effect for hero title (optional enhancement)
function initTypingEffect() {
    const titleElement = document.querySelector('.hero-title');
    if (!titleElement) return;
    
    const originalText = titleElement.textContent;
    const hasGradient = titleElement.querySelector('.text-gradient');
    
    if (hasGradient) return; // Skip if already has gradient span
    
    // You can enable this if you want typing effect
    // titleElement.textContent = '';
    // let i = 0;
    // const typeWriter = () => {
    //     if (i < originalText.length) {
    //         titleElement.textContent += originalText.charAt(i);
    //         i++;
    //         setTimeout(typeWriter, 50);
    //     }
    // };
    // typeWriter();
}

// Performance monitoring
function logPerformance() {
    if (window.performance && window.performance.timing) {
        const loadTime = window.performance.timing.domContentLoadedEventEnd - 
                        window.performance.timing.navigationStart;
        console.log(`⚡ Home page loaded in ${loadTime}ms`);
    }
}

// Initialize everything when section loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        if (window.location.hash === '' || window.location.hash === '#home') {
            initHomeSection();
        }
    });
} else {
    // DOM already loaded
    if (typeof initHomeSection === 'function') {
        // Wait a bit for dynamic content
        setTimeout(() => {
            const hero = document.querySelector('.fittrack-hero');
            if (hero) {
                console.log('🏠 Home section detected, initializing...');
                initHomeSection();
                logPerformance();
            }
        }, 100);
    }
}

// Export for global access
window.initHomeSection = initHomeSection;
window.refreshStats = refreshStats;

console.log('✅ home.js ready');