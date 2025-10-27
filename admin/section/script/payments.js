// Global payment functions
window.confirmPayment = function(paymentId, userId, membershipId) {
    Swal.fire({
        title: 'Confirm Payment?',
        text: "This will activate the member's membership",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, confirm payment',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../api/confirm_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    payment_id: paymentId,
                    user_id: userId,
                    membership_id: membershipId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Payment Confirmed!',
                        text: 'Membership has been activated',
                        icon: 'success',
                        confirmButtonColor: '#27ae60',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        // Reload payments section
                        if (typeof loadAdminSection === 'function') {
                            loadAdminSection('payments');
                        } else {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to confirm payment',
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

window.cancelPayment = function(paymentId) {
    Swal.fire({
        title: 'Cancel Payment?',
        text: "This action can be reversed later",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#23252a',
        confirmButtonText: 'Yes, cancel payment',
        cancelButtonText: 'Go back',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait',
                allowOutsideClick: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../api/cancel_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    payment_id: paymentId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Payment Cancelled',
                        text: 'Payment has been cancelled',
                        icon: 'success',
                        confirmButtonColor: '#ff7f50',
                        background: '#18191c',
                        color: '#fff'
                    }).then(() => {
                        // Reload payments section
                        if (typeof loadAdminSection === 'function') {
                            loadAdminSection('payments');
                        } else {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Failed to cancel payment',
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

// Initialize payments page
window.initPaymentsPage = function() {
    console.log('Initializing payments page...');

    // Event delegation for confirm/cancel buttons
    document.addEventListener('click', function(e) {
        const target = e.target.closest('[data-action]');
        if (!target) return;

        const action = target.getAttribute('data-action');
        const paymentId = target.getAttribute('data-payment-id');

        if (action === 'confirm') {
            const userId = target.getAttribute('data-user-id');
            const membershipId = target.getAttribute('data-membership-id');
            window.confirmPayment(paymentId, userId, membershipId);
        } else if (action === 'cancel') {
            window.cancelPayment(paymentId);
        }
    });

    // Search functionality
    const searchInput = document.getElementById('searchHistory');
    if (searchInput) {
        // Remove old event listeners by cloning
        const newSearchInput = searchInput.cloneNode(true);
        searchInput.parentNode.replaceChild(newSearchInput, searchInput);

        // Add new event listener
        newSearchInput.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase().trim();
            const tableRows = document.querySelectorAll('#historyTable tbody tr');
            
            let visibleCount = 0;
            tableRows.forEach(row => {
                // Skip empty state row
                if (row.cells.length === 1) {
                    row.style.display = 'none';
                    return;
                }

                const text = row.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Show "no results" message if needed
            const tbody = document.querySelector('#historyTable tbody');
            let noResultsRow = tbody.querySelector('.no-results-row');
            
            if (visibleCount === 0 && searchValue !== '') {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-results-row';
                    noResultsRow.innerHTML = '<td colspan="8" class="text-center text-muted py-4">No results found for "' + searchValue + '"</td>';
                    tbody.appendChild(noResultsRow);
                }
                noResultsRow.style.display = '';
            } else if (noResultsRow) {
                noResultsRow.style.display = 'none';
            }
        });

        console.log('Search functionality initialized');
    }

    console.log('Payments page initialized successfully');
};

// Auto-initialize when script loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initPaymentsPage);
} else {
    window.initPaymentsPage();
} 