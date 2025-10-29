// Initialize Scan QR Page
window.initScanQRPage = function() {
    console.log('✅ Scan QR Page initialized');

    // Initialize scanner
    initQRScanner();
    
    // Load week count
    loadWeekCount();
    
    // Check if membership is active
    checkMembershipStatus();
};

let html5QrCode = null;
let isScanning = false;
let currentCamera = 'environment'; // 'environment' for back camera, 'user' for front

// Initialize QR Scanner
function initQRScanner() {
    const btnStart = document.getElementById('btnStartScanner');
    const btnStop = document.getElementById('btnStopScanner');
    const btnSwitch = document.getElementById('btnSwitchCamera');
    const scannerStatus = document.getElementById('scannerStatus');

    if (!btnStart) return;

    // Start Scanner
    btnStart.addEventListener('click', function() {
        startScanner();
    });

    // Stop Scanner
    if (btnStop) {
        btnStop.addEventListener('click', function() {
            stopScanner();
        });
    }

    // Switch Camera
    if (btnSwitch) {
        btnSwitch.addEventListener('click', function() {
            switchCamera();
        });
    }
}

// Start QR Scanner
function startScanner() {
    const isActive = document.getElementById('isActive')?.value === '1';
    
    if (!isActive) {
        Swal.fire({
            icon: 'warning',
            title: 'Inactive Membership',
            text: 'Please activate your membership to use the scanner',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
        return;
    }

    const btnStart = document.getElementById('btnStartScanner');
    const btnStop = document.getElementById('btnStopScanner');
    const btnSwitch = document.getElementById('btnSwitchCamera');
    const scannerStatus = document.getElementById('scannerStatus');

    html5QrCode = new Html5Qrcode("qr-reader");

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    html5QrCode.start(
        { facingMode: currentCamera },
        config,
        onScanSuccess,
        onScanFailure
    ).then(() => {
        isScanning = true;
        btnStart.style.display = 'none';
        btnStop.style.display = 'inline-flex';
        btnSwitch.style.display = 'inline-flex';
        
        // Update status
        scannerStatus.innerHTML = `
            <span class="status-indicator status-active"></span>
            <span>Scanning...</span>
        `;
    }).catch(err => {
        console.error('Scanner start error:', err);
        Swal.fire({
            icon: 'error',
            title: 'Camera Error',
            text: 'Failed to access camera. Please allow camera permissions.',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
    });
}

// Stop QR Scanner
function stopScanner() {
    if (html5QrCode && isScanning) {
        html5QrCode.stop().then(() => {
            isScanning = false;
            const btnStart = document.getElementById('btnStartScanner');
            const btnStop = document.getElementById('btnStopScanner');
            const btnSwitch = document.getElementById('btnSwitchCamera');
            const scannerStatus = document.getElementById('scannerStatus');

            btnStart.style.display = 'inline-flex';
            btnStop.style.display = 'none';
            btnSwitch.style.display = 'none';

            scannerStatus.innerHTML = `
                <span class="status-indicator status-inactive"></span>
                <span>Scanner Stopped</span>
            `;
        }).catch(err => {
            console.error('Scanner stop error:', err);
        });
    }
}

// Switch Camera
function switchCamera() {
    if (html5QrCode && isScanning) {
        stopScanner();
        setTimeout(() => {
            currentCamera = currentCamera === 'environment' ? 'user' : 'environment';
            startScanner();
        }, 500);
    }
}

// On QR Scan Success
function onScanSuccess(decodedText, decodedResult) {
    console.log('QR Decoded:', decodedText);
    
    // Stop scanner immediately
    stopScanner();

    // Validate QR code value
    const qrValue = decodedText.toLowerCase().trim();
    
    if (qrValue !== 'checkin' && qrValue !== 'checkout') {
        Swal.fire({
            icon: 'error',
            title: 'Invalid QR Code',
            text: 'This is not a valid gym QR code. Please scan the correct check-in or check-out QR code.',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
        return;
    }

    // Show loading
    Swal.fire({
        title: 'Processing...',
        text: 'Recording your attendance',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        background: '#18191c',
        color: '#fff',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Send to server
    const userId = document.getElementById('userId').value;
    const formData = new FormData();
    formData.append('user_id', userId);
    formData.append('check_type', qrValue);
    formData.append('qr_code_value', decodedText);

    fetch('../api/member_record_attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success animation
            Swal.fire({
                icon: 'success',
                title: qrValue === 'checkin' ? 'Checked In!' : 'Checked Out!',
                html: `
                    <div class="scan-success">
                        <p><strong>Time:</strong> ${data.time}</p>
                        <p><strong>Date:</strong> ${data.date}</p>
                        ${data.message ? `<p class="mt-2">${data.message}</p>` : ''}
                    </div>
                `,
                background: '#18191c',
                color: '#fff',
                confirmButtonColor: '#ff7f50',
                timer: 3000,
                timerProgressBar: true
            }).then(() => {
                // Reload the page to show updated status
                if (typeof loadMemberSection === 'function') {
                    loadMemberSection('scanqr');
                } else {
                    location.reload();
                }
            });
        } else {
            throw new Error(data.message || 'Failed to record attendance');
        }
    })
    .catch(error => {
        console.error('Attendance error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Recording Failed',
            text: error.message || 'Failed to record attendance. Please try again.',
            background: '#18191c',
            color: '#fff',
            confirmButtonColor: '#ff7f50'
        });
    });
}

// On QR Scan Failure
function onScanFailure(error) {
    // Silent - don't log every scan failure
}

// Load week count
function loadWeekCount() {
    fetch('../api/member_get_week_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('weekCount').textContent = data.count;
            }
        })
        .catch(error => {
            console.error('Week count error:', error);
        });
}

// Check membership status
function checkMembershipStatus() {
    const isActive = document.getElementById('isActive')?.value === '1';
    
    if (!isActive) {
        const btnStart = document.getElementById('btnStartScanner');
        if (btnStart) {
            btnStart.disabled = true;
            btnStart.innerHTML = '<i class="bi bi-lock-fill"></i> Membership Required';
        }
    }
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (html5QrCode && isScanning) {
        stopScanner();
    }
});