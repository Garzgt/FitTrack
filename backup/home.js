// Initialize AOS (Animate On Scroll)
document.addEventListener('DOMContentLoaded', function() {
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 1000,
            easing: 'ease-out-cubic',
            once: true,
            offset: 100,
            delay: 100
        });
    }
});

// Counter Animation for Statistics
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60fps
    let current = 0;

    const updateCounter = () => {
        current += increment;
        if (current < target) {
            element.textContent = Math.floor(current);
            requestAnimationFrame(updateCounter);
        } else {
            element.textContent = target;
        }
    };

    updateCounter();
}

// Intersection Observer for Counter Animation
const observerOptions = {
    threshold: 0.5,
    rootMargin: '0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const counters = entry.target.querySelectorAll('.stat-number[data-target]');
            counters.forEach(counter => {
                if (!counter.classList.contains('animated')) {
                    counter.classList.add('animated');
                    animateCounter(counter);
                }
            });
        }
    });
}, observerOptions);

// Observe stats section when it loads
setTimeout(() => {
    const statsSection = document.querySelector('.stats-section');
    if (statsSection) {
        observer.observe(statsSection);
    }
}, 100);

// Parallax Effect for Hero Section
window.addEventListener('scroll', () => {
    const scrolled = window.pageYOffset;
    const heroContent = document.querySelector('.hero-content');
    const heroOverlay = document.querySelector('.hero-overlay');
    
    if (heroContent) {
        heroContent.style.transform = `translateY(${scrolled * 0.5}px)`;
        heroContent.style.opacity = 1 - (scrolled / 600);
    }
    
    if (heroOverlay) {
        heroOverlay.style.transform = `translateY(${scrolled * 0.3}px)`;
    }
});

// Smooth Scroll for Navigation
document.addEventListener('click', function(e) {
    const target = e.target.closest('[data-section]');
    if (target) {
        e.preventDefault();
        const section = target.getAttribute('data-section');
        
        // Scroll to top smoothly
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
        
        // Let the main script.js handle section loading
    }
});

// Auto-refresh stats every 30 seconds
setInterval(() => {
    fetch('api/get_home_stats.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateStat('totalMembers', data.stats.totalMembers);
                updateStat('activeMembers', data.stats.activeMembers);
                updateStat('totalPlans', data.stats.totalPlans);
                updateStat('todayAttendance', data.stats.todayAttendance);
            }
        })
        .catch(err => console.error('Stats update failed:', err));
}, 30000);

function updateStat(key, value) {
    const statElements = document.querySelectorAll(`[data-stat="${key}"]`);
    statElements.forEach(el => {
        const current = parseInt(el.textContent);
        if (current !== value) {
            animateCounterUpdate(el, current, value);
        }
    });
}

function animateCounterUpdate(element, from, to) {
    const duration = 1000;
    const increment = (to - from) / (duration / 16);
    let current = from;

    const update = () => {
        current += increment;
        if ((increment > 0 && current < to) || (increment < 0 && current > to)) {
            element.textContent = Math.floor(current);
            requestAnimationFrame(update);
        } else {
            element.textContent = to;
        }
    };

    update();
}

// Add hover sound effect (optional - subtle feedback)
const buttons = document.querySelectorAll('.btn-primary-hero, .btn-secondary-hero, .btn-cta-primary, .btn-cta-secondary');
buttons.forEach(btn => {
    btn.addEventListener('mouseenter', function() {
        this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    });
});

// Typing Effect for Hero Title (Optional Enhancement)
function typeWriter(element, text, speed = 100) {
    let i = 0;
    element.textContent = '';
    
    function type() {
        if (i < text.length) {
            element.textContent += text.charAt(i);
            i++;
            setTimeout(type, speed);
        }
    }
    
    type();
}

// Lazy Load Background Images
document.addEventListener('DOMContentLoaded', () => {
    const lazyBackgrounds = document.querySelectorAll('.lazy-bg');
    
    const lazyLoad = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const element = entry.target;
                element.classList.add('loaded');
                observer.unobserve(element);
            }
        });
    };
    
    const bgObserver = new IntersectionObserver(lazyLoad, {
        rootMargin: '50px'
    });
    
    lazyBackgrounds.forEach(bg => bgObserver.observe(bg));
});

// Refresh stats on page visibility change
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        // Page is visible again, refresh stats
        fetch('api/get_home_stats.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Update stats silently
                    console.log('Stats refreshed:', data.stats);
                }
            });
    }
});

console.log('✅ FitTrack Home Page Loaded Successfully');