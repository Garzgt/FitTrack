// Refresh members page
window.refreshMembers = function() {
    console.log('🔄 Refreshing members page...');
    
    // ✅ Update expired memberships before refresh
    fetch('../../api/update_expired_memberships.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('✅ Checked for expired memberships');
            }
            
            // Then reload the section
            if (typeof loadAdminSection === 'function') {
                loadAdminSection('members');
            } else {
                location.reload();
            }
        })
        .catch(error => {
            console.error('❌ Error:', error);
            // Still refresh even if check fails
            if (typeof loadAdminSection === 'function') {
                loadAdminSection('members');
            } else {
                location.reload();
            }
        });
};

// Filter members
window.filterMembers = function(filter) {
    console.log('🔍 Filtering members:', filter);
    
    // Update active filter button
    document.querySelectorAll('.btn-filter').forEach(btn => {
        btn.classList.remove('active');
        if (btn.getAttribute('data-filter') === filter) {
            btn.classList.add('active');
        }
    });

    // Show/hide member cards based on filter
    const memberCards = document.querySelectorAll('.member-card');
    
    memberCards.forEach(card => {
        const status = card.getAttribute('data-status');
        const membershipStatus = card.querySelector('.value.status-expired, .value.status-active, .value.status-pending');
        
        let shouldShow = false;
        
        switch(filter) {
            case 'all':
                shouldShow = true;
                break;
            case 'active':
                shouldShow = status === 'active';
                break;
            case 'pending':
                shouldShow = status === 'pending';
                break;
            case 'inactive':
                shouldShow = status === 'inactive';
                break;
            case 'expired':
                shouldShow = membershipStatus && membershipStatus.classList.contains('status-expired');
                break;
        }
        
        if (shouldShow) {
            card.style.display = '';
            setTimeout(() => card.style.opacity = '1', 10);
        } else {
            card.style.opacity = '0';
            setTimeout(() => card.style.display = 'none', 300);
        }
    });
};

// View member details
window.viewMember = function(memberId) {
    console.log('👁️ Viewing member:', memberId);
    
    const modal = new bootstrap.Modal(document.getElementById('memberDetailsModal'));
    const content = document.getElementById('memberDetailsContent');
    
    // Show loading
    content.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    // Fetch member details
    fetch(`../api/get_member_details.php?id=${memberId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const member = data.member;
                content.innerHTML = `
                    <div class="detail-section">
                        <h6><i class="bi bi-person me-2"></i>Personal Information</h6>
                        <div class="detail-row">
                            <span class="detail-label">Full Name:</span>
                            <span class="detail-value">${member.full_name}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Username:</span>
                            <span class="detail-value">${member.username}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value">${member.email}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value">${member.phone}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Address:</span>
                            <span class="detail-value">${member.address}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value status-${member.status}">${member.status.toUpperCase()}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Joined:</span>
                            <span class="detail-value">${new Date(member.created_at).toLocaleDateString()}</span>
                        </div>
                    </div>
                    
                    ${member.membership ? `
                        <div class="detail-section">
                            <h6><i class="bi bi-card-checklist me-2"></i>Membership Information</h6>
                            <div class="detail-row">
                                <span class="detail-label">Plan:</span>
                                <span class="detail-value">${member.membership.plan_name}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Duration:</span>
                                <span class="detail-value">${member.membership.duration_days} days</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value status-${member.membership.status}">${member.membership.status.toUpperCase()}</span>
                            </div>
                            ${member.membership.start_date ? `
                                <div class="detail-row">
                                    <span class="detail-label">Start Date:</span>
                                    <span class="detail-value">${new Date(member.membership.start_date).toLocaleDateString()}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">End Date:</span>
                                    <span class="detail-value">${new Date(member.membership.end_date).toLocaleDateString()}</span>
                                </div>
                                ${member.membership.days_remaining !== null ? `
                                    <div class="detail-row">
                                        <span class="detail-label">Days Remaining:</span>
                                        <span class="detail-value ${member.membership.days_remaining <= 7 ? 'text-danger' : ''}">${member.membership.days_remaining} days</span>
                                    </div>
                                ` : ''}
                            ` : ''}
                        </div>
                    ` : '<p class="text-muted text-center">No membership information</p>'}
                    
                    ${member.payments && member.payments.length > 0 ? `
                        <div class="detail-section">
                            <h6><i class="bi bi-cash-stack me-2"></i>Payment History</h6>
                            ${member.payments.map(payment => `
                                <div class="detail-row">
                                    <span class="detail-label">${new Date(payment.payment_date).toLocaleDateString()}</span>
                                    <span class="detail-value">₱${parseFloat(payment.amount).toFixed(2)} - ${payment.status.toUpperCase()}</span>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}
                `;
            } else {
                content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = `<div class="alert alert-danger">Failed to load member details</div>`;
        });
};

// Edit member
window.editMember = function(memberId) {
    console.log('✏️ Editing member:', memberId);
    
    const modal = new bootstrap.Modal(document.getElementById('editMemberModal'));
    const content = document.getElementById('editMemberContent');
    
    // Show loading
    content.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    // Fetch member data
    fetch(`../api/get_member_details.php?id=${memberId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const member = data.member;
                content.innerHTML = `
                    <form id="editMemberForm">
                        <input type="hidden" name="member_id" value="${member.id}">
                        
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" class="form-control" name="full_name" value="${member.full_name}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" value="${member.email}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" class="form-control" name="phone" value="${member.phone}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Address</label>
                            <textarea class="form-control" name="address" required>${member.address}</textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Status</label>
                            <select class="form-control" name="status" required>
                                <option value="active" ${member.status === 'active' ? 'selected' : ''}>Active</option>
                                <option value="pending" ${member.status === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="inactive" ${member.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                `;
                
                // Handle form submission
                document.getElementById('editMemberForm').addEventListener('submit', function(e) {
                    e.preventDefault();
                    saveMemberChanges(new FormData(this), modal);
                });
            } else {
                content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = `<div class="alert alert-danger">Failed to load member data</div>`;
        });
};

// Save member changes
function saveMemberChanges(formData, modal) {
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
    
    fetch('../api/update_member.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'Member updated successfully',
                icon: 'success',
                confirmButtonColor: '#27ae60',
                background: '#18191c',
                color: '#fff'
            }).then(() => {
                modal.hide();
                refreshMembers();
            });
        } else {
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to update member',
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

// Toggle member status
window.toggleMemberStatus = function(memberId, newStatus) {
    const statusText = newStatus === 'active' ? 'activate' : 'deactivate';
    
    Swal.fire({
        title: `${statusText.charAt(0).toUpperCase() + statusText.slice(1)} Member?`,
        text: `This will ${statusText} the member's account`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: newStatus === 'active' ? '#27ae60' : '#95a5a6',
        cancelButtonColor: '#23252a',
        confirmButtonText: `Yes, ${statusText}`,
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('../api/toggle_member_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    member_id: memberId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: `Member ${statusText}d successfully`,
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        refreshMembers();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || `Failed to ${statusText} member`,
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

// Delete member
window.deleteMember = function(memberId, memberName) {
    Swal.fire({
        title: 'Delete Member?',
        html: `
            <p>Member: <strong>${memberName}</strong></p>
            <p class="text-danger">This action cannot be undone!</p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, delete member',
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
            
            fetch('../api/delete_member.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    member_id: memberId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Member has been deleted',
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        refreshMembers();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to delete member',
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

// Initialize members page
window.initMembersPage = function() {
    console.log('👥 Initializing members page...');
    

    // ✅ CHECK AND UPDATE EXPIRED MEMBERSHIPS FIRST
fetch('../../api/update_expired_memberships.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('✅ Membership status updated:', {
                expired_memberships: data.expired_memberships
            });
            
            // Show notification if memberships were expired
            if (data.expired_memberships > 0) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: `${data.expired_memberships} membership(s) expired`,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: '#18191c',
                    color: '#fff'
                });
                
                // Refresh the page to show updated statuses
                setTimeout(() => refreshMembers(), 500);
            }
        }
    })
    .catch(error => {
        console.error('❌ Error updating membership status:', error);
    });
    
    // Search functionality
    const searchInput = document.getElementById('searchMembers');
    if (searchInput) {
        const newSearchInput = searchInput.cloneNode(true);
        searchInput.parentNode.replaceChild(newSearchInput, searchInput);
        
        newSearchInput.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase().trim();
            const memberCards = document.querySelectorAll('.member-card');
            
            let visibleCount = 0;
            memberCards.forEach(card => {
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
            
            console.log(`🔍 Search results: ${visibleCount} members found`);
        });
        
        console.log('✅ Search functionality initialized');
    }
    
    // Filter buttons
    const filterButtons = document.querySelectorAll('.btn-filter');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            filterMembers(filter);
        });
    });
    
    console.log('✅ Members page initialized successfully');
};

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initMembersPage);
} else {
    window.initMembersPage();
}