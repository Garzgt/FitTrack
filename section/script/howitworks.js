function initHowItWorksAnimation() {
    const steps = document.querySelectorAll('.ft-timeline-step');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                }
            });
        }, { threshold: 0.2 });

        steps.forEach(step => observer.observe(step));
    } else {
        steps.forEach(step => step.classList.add('in-view'));
    }
}

// If loaded directly (not via AJAX), run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.ft-timeline-step')) {
        initHowItWorksAnimation();
    }
});