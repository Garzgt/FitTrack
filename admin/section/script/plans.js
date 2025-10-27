// Refresh plans page
window.refreshPlans = function() {
    console.log('🔄 Refreshing plans page...');
    if (typeof loadAdminSection === 'function') {
        loadAdminSection('plans');
    } else {
        location.reload();
    }
};

// Add new plan
window.addNewPlan = function() {
    console.log('➕ Opening add plan modal...');
    
    // Reset form
    document.getElementById('planForm').reset();
    document.getElementById('plan_id').value = '';
    document.getElementById('planModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Add New Plan';
    
    const modal = new bootstrap.Modal(document.getElementById('planModal'));
    modal.show();
};

// Edit plan
window.editPlan = function(planId) {
    console.log('✏️ Editing plan:', planId);
    
    Swal.fire({
        title: 'Loading...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch(`../api/get_plan.php?id=${planId}`)
        .then(response => response.json())
        .then(data => {
            Swal.close();
            
            if (data.success) {
                const plan = data.plan;
                
                // Fill form
                document.getElementById('plan_id').value = plan.id;
                document.getElementById('plan_name').value = plan.name;
                document.getElementById('plan_description').value = plan.description;
                document.getElementById('plan_duration').value = plan.duration_days;
                document.getElementById('plan_price').value = plan.price;
                
                // Update modal title
                document.getElementById('planModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Plan';
                
                const modal = new bootstrap.Modal(document.getElementById('planModal'));
                modal.show();
            } else {
                Swal.fire({
                    title: 'Error!',
                    text: data.message || 'Failed to load plan',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            }
        })
        .catch(error => {
            Swal.close();
            console.error('Error:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Network error occurred',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        });
};

// View plan details
window.viewPlanDetails = function(planId) {
    console.log('👁️ Viewing plan details:', planId);
    
    const modal = new bootstrap.Modal(document.getElementById('planDetailsModal'));
    const content = document.getElementById('planDetailsContent');
    
    content.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    fetch(`../api/get_plan_details.php?id=${planId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const plan = data.plan;
                content.innerHTML = `
                    <div class="detail-section">
                        <h6><i class="bi bi-card-checklist"></i> Plan Information</h6>
                        <div class="detail-row">
                            <span class="detail-label">Plan Name:</span>
                            <span class="detail-value">${plan.name}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Description:</span>
                            <span class="detail-value">${plan.description}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Duration:</span>
                            <span class="detail-value">${plan.duration_days} days</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Price:</span>
                            <span class="detail-value">₱${parseFloat(plan.price).toFixed(2)}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Created:</span>
                            <span class="detail-value">${new Date(plan.created_at).toLocaleDateString()}</span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h6><i class="bi bi-bar-chart"></i> Statistics</h6>
                        <div class="detail-row">
                            <span class="detail-label">Total Members:</span>
                            <span class="detail-value">${plan.total_members}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Active Members:</span>
                            <span class="detail-value">${plan.active_members}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Total Revenue:</span>
                            <span class="detail-value">₱${parseFloat(plan.total_revenue).toFixed(2)}</span>
                        </div>
                    </div>
                    
                    ${plan.members && plan.members.length > 0 ? `
                        <div class="detail-section">
                            <h6><i class="bi bi-people"></i> Current Members (${plan.members.length})</h6>
                            <div class="members-list">
                                ${plan.members.map(member => `
                                    <div class="member-item">
                                        <span>${member.full_name}</span>
                                        <span class="badge bg-${member.status === 'active' ? 'success' : 'secondary'}">${member.status}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    ` : '<p class="text-muted text-center">No members enrolled in this plan yet</p>'}
                `;
            } else {
                content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = `<div class="alert alert-danger">Failed to load plan details</div>`;
        });
};

// Duplicate plan
window.duplicatePlan = function(planId) {
    console.log('📋 Duplicating plan:', planId);
    
    Swal.fire({
        title: 'Duplicate Plan?',
        text: 'This will create a copy of this plan',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#9b59b6',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, duplicate it',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Duplicating...',
                text: 'Please wait',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('../api/duplicate_plan.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    plan_id: planId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Duplicated!',
                        text: 'Plan has been duplicated successfully',
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        refreshPlans();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to duplicate plan',
                        icon: 'error',
                        confirmButtonColor: '#e74c3c',
                        background: '#18191c',
                        color: '#fff'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Network error occurred',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            });
        }
    });
};

// Delete plan
window.deletePlan = function(planId, planName) {
    console.log('🗑️ Deleting plan:', planId);
    
    Swal.fire({
        title: 'Delete Plan?',
        html: `
            <p>Plan: <strong>${planName}</strong></p>
            <p class="text-warning">⚠️ This will affect existing members with this plan!</p>
            <p class="text-danger">This action cannot be undone!</p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, delete it',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Deleting...',
                text: 'Please wait',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('../api/delete_plan.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    plan_id: planId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Plan has been deleted',
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        refreshPlans();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to delete plan',
                        icon: 'error',
                        confirmButtonColor: '#e74c3c',
                        background: '#18191c',
                        color: '#fff'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Network error occurred',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    background: '#18191c',
                    color: '#fff'
                });
            });
        }
    });
};

// Initialize plans page
window.initPlansPage = function() {
    console.log('💳 Initializing plans page...');
    
    // Search functionality
    const searchInput = document.getElementById('searchPlans');
    if (searchInput) {
        const newSearchInput = searchInput.cloneNode(true);
        searchInput.parentNode.replaceChild(newSearchInput, searchInput);
        
        newSearchInput.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase().trim();
            const planCards = document.querySelectorAll('.plan-card');
            
            let visibleCount = 0;
            planCards.forEach(card => {
                const text = card.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    card.style.display = '';
                    card.style.opacity = '1';
                    visibleCount++;
                } else {
                    card.style.opacity = '0';
                    setTimeout(() => card.style.display = 'none', 300);
                }
            });
            
            console.log(`🔍 Search results: ${visibleCount} plans found`);
        });
        
        console.log('✅ Search functionality initialized');
    }
    
    // Form submission
    const planForm = document.getElementById('planForm');
    if (planForm) {
        planForm.addEventListener('submit', function(e) {
            e.preventDefault();
            savePlan(new FormData(this));
        });
        console.log('✅ Form handler initialized');
    }
    
    console.log('✅ Plans page initialized successfully');
};

// Save plan (add or edit)
function savePlan(formData) {
    const planId = formData.get('plan_id');
    const isEdit = planId && planId !== '';
    
    Swal.fire({
        title: 'Saving...',
        text: 'Please wait',
        allowOutsideClick: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('../api/save_plan.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: isEdit ? 'Plan updated successfully' : 'Plan created successfully',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            }).then(() => {
                bootstrap.Modal.getInstance(document.getElementById('planModal')).hide();
                refreshPlans();
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to save plan',
                icon: 'error',
                confirmButtonColor: '#e74c3c',
                background: '#18191c',
                color: '#fff'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            title: 'Error!',
            text: 'Network error occurred',
            icon: 'error',
            confirmButtonColor: '#e74c3c',
            background: '#18191c',
            color: '#fff'
        });
    });
}

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initPlansPage);
} else {
    window.initPlansPage();
}