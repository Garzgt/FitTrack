// Smooth scroll for "Learn More" button
document.addEventListener('DOMContentLoaded', function() {
    const learnMoreBtn = document.querySelector('.fittrack-hero-content .btn-outline-light');
    if (learnMoreBtn) {
        learnMoreBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const featuresSection = document.querySelector('.fittrack-features-section');
            if (featuresSection) {
                featuresSection.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
});