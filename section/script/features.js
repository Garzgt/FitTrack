function initFeaturesAnimation() {
    const cards = document.querySelectorAll('.ft-feature-card');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                }
            });
        }, { threshold: 0.2 });

        cards.forEach(card => observer.observe(card));
    } else {
        // Fallback for old browsers
        cards.forEach(card => card.classList.add('in-view'));
    }
}

// If features section is loaded directly (not via AJAX), run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.ft-feature-card')) {
        initFeaturesAnimation();
    }
});