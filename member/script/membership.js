// Initialize Membership Page
window.initMembershipPage = function() {
    console.log('✅ Member Membership initialized');

    // Initialize event handlers
    initPlanSelection();
    initScrollToPlan();
    initPlanCardHover();
};

// Plan Selection
function initPlanSelection() {
    const planButtons = document.querySelectorAll('.btn-select-plan');

    planButtons.forEach(button => {
        button.addEventListener('click', function() {
            const planId = this.getAttribute('data-plan-id');
            const planName = this.getAttribute('data-plan-name');
            const planPrice = this.getAttribute('data-plan-price');
            const planDuration = this.getAttribute('data-plan-duration');

            // Show confirmation dialog
            Swal.fire({
                title: 'Select Membership Plan?',
                html: `
                    <div class="plan-confirmation">
                        <h4>${planName}</h4>
                        <p class="mb-2"><strong>Duration:</strong> ${planDuration} days</p>
                        <p class="mb-3"><strong>Price:</strong> ₱${parseFloat(planPrice).toLocaleString('en-PH', {minimumFractionDigits: 2})}</p>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i>
                            You will need to complete payment at the gym counter to activate this membership.
                        </div>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ff7f50',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Select Plan',
                cancelButtonText: 'Cancel',
                background: '#18191c',
                color: '#fff',
                customClass: {
                    popup: 'swal-membership-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    selectMembershipPlan(planId, planName, planPrice, planDuration);
                }
            });
        });
    });
}

// Select Membership Plan (AJAX)
function selectMembershipPlan(planId, planName, planPrice, planDuration) {
    Swal.fire({
        title: 'Processing...',
        text: 'Please wait while we process your request',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const formData = new FormData();
    formData.append('plan_id', planId);

    fetch('../api/member_select_plan.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Plan Selected!',
                html: `
                    <div class="success-message">
                        <p class="mb-3">${data.message}</p>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <strong>Next Step:</strong> Please visit the gym counter to complete your payment of 
                            <strong>₱${parseFloat(planPrice).toLocaleString('en-PH', {minimumFractionDigits: 2})}</strong>
                        </div>
                    </div>
                `,
                confirmButtonColor: '#ff7f50',
                background: '#18191c',
                color: '#fff',
                confirmButtonText: 'Got it!'
            }).then(() => {
                // Reload membership section to show new status
                if (typeof loadMemberSection === 'function') {
                    loadMemberSection('membership');
                }
            });
        } else {
            throw new Error(data.message || 'Failed to select plan');
        }
    })
    .catch(error => {
        console.error('Plan selection error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Selection Failed',
            text: error.message || 'Failed to select membership plan. Please try again.',
            confirmButtonColor: '#ff7f50',
            background: '#18191c',
            color: '#fff'
        });
    });
}

// Scroll to Plans Section
function initScrollToPlan() {
    const viewPlansBtn = document.getElementById('btnViewPlans');
    const browsePlansBtn = document.getElementById('btnBrowsePlans');
    const plansSection = document.getElementById('availablePlansSection');

    if (viewPlansBtn && plansSection) {
        viewPlansBtn.addEventListener('click', function() {
            plansSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (browsePlansBtn && plansSection) {
        browsePlansBtn.addEventListener('click', function() {
            plansSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
}

// Plan Card Hover Effects
function initPlanCardHover() {
    const planCards = document.querySelectorAll('.plan-card');

    planCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

// Animate progress bar on load
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-bar-fill');
    
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.width = width;
        }, 300);
    });
});