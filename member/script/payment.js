// Initialize Payment Page
window.initPaymentPage = function() {
    console.log('✅ Member Payment initialized');

    // Initialize QR code for pending payment
    initPaymentQR();
    
    // Initialize tooltips
    initTooltips();
    
    // Add animation to stat cards
    animateStats();
};

// Generate QR Code for Payment ID
function initPaymentQR() {
    const paymentId = document.getElementById('pendingPaymentId');
    const qrContainer = document.getElementById('paymentQR');
    
    if (paymentId && qrContainer) {
        const paymentIdValue = paymentId.value;
        const qrText = `PAYMENT_ID:${paymentIdValue.padStart(6, '0')}`;
        
        // Create QR code using a simple div pattern (you can use QRCode.js library for better QR)
        qrContainer.innerHTML = `
            <div class="qr-placeholder">
                <i class="bi bi-qr-code"></i>
                <div class="qr-data">${qrText}</div>
            </div>
        `;
    }
}

// View Payment Details
function viewPaymentDetails(paymentId) {
    const modal = new bootstrap.Modal(document.getElementById('paymentDetailsModal'));
    const modalContent = document.getElementById('paymentDetailsContent');
    
    // Show loading
    modalContent.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    // Fetch payment details
    fetch(`../api/member_get_payment_details.php?payment_id=${paymentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const payment = data.payment;
                modalContent.innerHTML = `
                    <div class="payment-details">
                        <div class="detail-row">
                            <span class="detail-label">Payment ID:</span>
                            <span class="detail-value">#${String(payment.id).padStart(6, '0')}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Plan Name:</span>
                            <span class="detail-value">${payment.plan_name}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Amount:</span>
                            <span class="detail-value fw-bold">₱${parseFloat(payment.amount).toLocaleString('en-PH', {minimumFractionDigits: 2})}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value">
                                ${payment.status === 'confirmed' 
                                    ? '<span class="badge bg-success">Confirmed</span>' 
                                    : payment.status === 'pending'
                                    ? '<span class="badge bg-warning">Pending</span>'
                                    : '<span class="badge bg-danger">Cancelled</span>'}
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Created Date:</span>
                            <span class="detail-value">${formatDate(payment.created_at)}</span>
                        </div>
                        ${payment.payment_date ? `
                        <div class="detail-row">
                            <span class="detail-label">Payment Date:</span>
                            <span class="detail-value">${formatDate(payment.payment_date)}</span>
                        </div>
                        ` : ''}
                        ${payment.payment_method ? `
                        <div class="detail-row">
                            <span class="detail-label">Payment Method:</span>
                            <span class="detail-value">${payment.payment_method}</span>
                        </div>
                        ` : ''}
                        ${payment.confirmed_by_name ? `
                        <div class="detail-row">
                            <span class="detail-label">Confirmed By:</span>
                            <span class="detail-value">${payment.confirmed_by_name}</span>
                        </div>
                        ` : ''}
                        <div class="detail-row">
                            <span class="detail-label">Membership Period:</span>
                            <span class="detail-value">${formatDate(payment.start_date)} - ${formatDate(payment.end_date)}</span>
                        </div>
                    </div>
                `;
            } else {
                throw new Error(data.message || 'Failed to load payment details');
            }
        })
        .catch(error => {
            console.error('Error loading payment details:', error);
            modalContent.innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    ${error.message || 'Failed to load payment details'}
                </div>
            `;
        });
}

// Download Receipt
function downloadReceipt(paymentId) {
    Swal.fire({
        title: 'Download Receipt?',
        text: 'Generate and download payment receipt PDF',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff7f50',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Download',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Generating Receipt...',
                text: 'Please wait',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Download receipt
            fetch(`../api/member_download_receipt.php?payment_id=${paymentId}`)
                .then(response => {
                    if (!response.ok) throw new Error('Failed to generate receipt');
                    return response.blob();
                })
                .then(blob => {
                    // Create download link
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `receipt_${paymentId}.pdf`;
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    Swal.fire({
                        icon: 'success',
                        title: 'Receipt Downloaded!',
                        text: 'Your payment receipt has been downloaded',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50',
                        timer: 2000
                    });
                })
                .catch(error => {
                    console.error('Download error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Download Failed',
                        text: 'Failed to download receipt. Please try again.',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                });
        }
    });
}

// Export Payment History
function exportPaymentHistory() {
    Swal.fire({
        title: 'Export Payment History?',
        text: 'Download your payment history as CSV file',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff7f50',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Export',
        cancelButtonText: 'Cancel',
        background: '#18191c',
        color: '#fff'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Exporting...',
                text: 'Please wait',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                background: '#18191c',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Export data
            fetch('../api/member_export_payments.php')
                .then(response => {
                    if (!response.ok) throw new Error('Failed to export data');
                    return response.blob();
                })
                .then(blob => {
                    // Create download link
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `payment_history_${new Date().toISOString().split('T')[0]}.csv`;
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    Swal.fire({
                        icon: 'success',
                        title: 'Export Complete!',
                        text: 'Your payment history has been exported',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50',
                        timer: 2000
                    });
                })
                .catch(error => {
                    console.error('Export error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Export Failed',
                        text: 'Failed to export payment history. Please try again.',
                        background: '#18191c',
                        color: '#fff',
                        confirmButtonColor: '#ff7f50'
                    });
                });
        }
    });
}

// Format date helper
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

// Initialize tooltips
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Animate statistics
function animateStats() {
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(stat => {
        const text = stat.textContent.trim();
        
        // Check if it's a number (not currency)
        if (!text.includes('₱') && !isNaN(text)) {
            const target = parseInt(text);
            let current = 0;
            const increment = target / 50;
            const duration = 1000;
            const stepTime = duration / 50;
            
            stat.textContent = '0';
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    stat.textContent = target;
                    clearInterval(timer);
                } else {
                    stat.textContent = Math.floor(current);
                }
            }, stepTime);
        }
    });
}

// Copy payment ID to clipboard
function copyPaymentId(paymentId) {
    const formattedId = `#${String(paymentId).padStart(6, '0')}`;
    
    if (navigator.clipboard) {
        navigator.clipboard.writeText(formattedId).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: `Payment ID ${formattedId} copied to clipboard`,
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50',
                timer: 1500,
                toast: true,
                position: 'top-end'
            });
        });
    }
}