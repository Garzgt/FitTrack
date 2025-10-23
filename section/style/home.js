document.addEventListener('DOMContentLoaded', function() {
    const homeSection = document.querySelector('.home-section');
    if (homeSection) {
        homeSection.style.opacity = 0;
        homeSection.style.transform = 'translateY(40px)';
        setTimeout(() => {
            homeSection.style.transition = 'opacity 0.7s cubic-bezier(.4,0,.2,1), transform 0.7s cubic-bezier(.4,0,.2,1)';
            homeSection.style.opacity = 1;
            homeSection.style.transform = 'translateY(0)';
        }, 100);
    }
});