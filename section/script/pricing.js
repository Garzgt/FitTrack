function initPricingAnimation() {
    const cards = document.querySelectorAll('.ft-pricing-card');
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
        cards.forEach(card => card.classList.add('in-view'));
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.ft-pricing-card')) {
        initPricingAnimation();
    }
});