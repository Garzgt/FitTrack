<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info and membership status
$stmt = $conn->prepare("
    SELECT u.*, 
           m.status as membership_status,
           m.end_date
    FROM users u
    LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
    WHERE u.id = ?
    ORDER BY m.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$member = $stmt->fetch();

$is_active = ($member && $member['membership_status'] === 'active');

// Get today's last scan
$stmt = $conn->prepare("
    SELECT check_type, scan_time
    FROM attendance
    WHERE user_id = ? AND DATE(scan_time) = CURDATE()
    ORDER BY scan_time DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$last_scan = $stmt->fetch();

// Get recent scans (last 5)
$stmt = $conn->prepare("
    SELECT check_type, scan_time
    FROM attendance
    WHERE user_id = ?
    ORDER BY scan_time DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_scans = $stmt->fetchAll();
?>

<div class="scanqr-container">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div>
                <h1 class="page-title">
                    <i class="bi bi-qr-code-scan"></i>
                    Scan QR Code
                </h1>
                <p class="page-subtitle">Scan the gym's QR code to check-in or check-out</p>
            </div>
        </div>

        <!-- Membership Status Alert -->
        <?php if (!$is_active): ?>
        <div class="alert alert-warning mb-4">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <strong>Inactive Membership:</strong> Your membership is not active. Please renew to use gym facilities.
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- QR Scanner Section -->
            <div class="col-12 col-lg-7">
                <div class="scanner-card">
                    <div class="scanner-card-header">
                        <h4><i class="bi bi-camera-video"></i> QR Code Scanner</h4>
                        <div class="scanner-status" id="scannerStatus">
                            <span class="status-indicator status-inactive"></span>
                            <span>Ready to Scan</span>
                        </div>
                    </div>
                    <div class="scanner-card-body">
                        <!-- Scanner Container -->
                        <div id="qr-reader" class="qr-reader"></div>
                        
                        <!-- Scanner Controls -->
                        <div class="scanner-controls">
                            <button class="btn btn-start" id="btnStartScanner" <?php echo !$is_active ? 'disabled' : ''; ?>>
                                <i class="bi bi-camera-fill"></i> Start Scanner
                            </button>
                            <button class="btn btn-stop" id="btnStopScanner" style="display: none;">
                                <i class="bi bi-stop-circle"></i> Stop Scanner
                            </button>
                            <button class="btn btn-switch" id="btnSwitchCamera" style="display: none;">
                                <i class="bi bi-arrow-repeat"></i> Switch Camera
                            </button>
                        </div>

                        <!-- Scanner Info -->
                        <div class="scanner-info">
                            <div class="info-item">
                                <i class="bi bi-info-circle"></i>
                                <p>Position the QR code within the frame to scan</p>
                            </div>
                            <div class="info-item">
                                <i class="bi bi-lightbulb"></i>
                                <p>Ensure good lighting for better scanning</p>
                            </div>
                            <div class="info-item">
                                <i class="bi bi-check-circle"></i>
                                <p>Scanner will automatically detect and process the QR code</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QR Code Types Info -->
                <div class="qr-types-card mt-4">
                    <h5><i class="bi bi-question-circle"></i> QR Code Types</h5>
                    <div class="qr-types-grid">
                        <div class="qr-type-item">
                            <div class="qr-type-icon checkin-icon">
                                <i class="bi bi-box-arrow-in-right"></i>
                            </div>
                            <div class="qr-type-info">
                                <h6>Check-In QR</h6>
                                <p>Scan this when entering the gym</p>
                            </div>
                        </div>
                        <div class="qr-type-item">
                            <div class="qr-type-icon checkout-icon">
                                <i class="bi bi-box-arrow-right"></i>
                            </div>
                            <div class="qr-type-info">
                                <h6>Check-Out QR</h6>
                                <p>Scan this when leaving the gym</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Section -->
            <div class="col-12 col-lg-5">
                <!-- Current Status -->
                <div class="status-card">
                    <div class="status-card-header">
                        <h4><i class="bi bi-activity"></i> Current Status</h4>
                    </div>
                    <div class="status-card-body">
                        <?php if ($last_scan): ?>
                            <div class="current-status">
                                <div class="status-icon-large <?php echo $last_scan['check_type'] === 'checkin' ? 'status-in' : 'status-out'; ?>">
                                    <i class="bi bi-<?php echo $last_scan['check_type'] === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-right'; ?>"></i>
                                </div>
                                <h3 class="status-title">
                                    <?php echo $last_scan['check_type'] === 'checkin' ? 'Checked In' : 'Checked Out'; ?>
                                </h3>
                                <p class="status-time"><?php echo date('h:i A', strtotime($last_scan['scan_time'])); ?></p>
                                <p class="status-date">Today, <?php echo date('M d, Y'); ?></p>
                                
                                <?php if ($last_scan['check_type'] === 'checkin'): ?>
                                    <?php
                                    $checkin_time = new DateTime($last_scan['scan_time']);
                                    $now = new DateTime();
                                    $duration = $checkin_time->diff($now);
                                    ?>
                                    <div class="workout-duration">
                                        <i class="bi bi-clock"></i>
                                        <span>Workout Duration: <?php echo $duration->h; ?>h <?php echo $duration->i; ?>m</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-status">
                                <i class="bi bi-dash-circle"></i>
                                <p>No activity today</p>
                                <small>Scan the check-in QR to start</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Scans -->
                <div class="status-card mt-4">
                    <div class="status-card-header">
                        <h4><i class="bi bi-clock-history"></i> Recent Activity</h4>
                    </div>
                    <div class="status-card-body p-0">
                        <?php if (count($recent_scans) > 0): ?>
                            <div class="recent-scans-list">
                                <?php foreach ($recent_scans as $scan): ?>
                                <div class="scan-item">
                                    <div class="scan-icon <?php echo $scan['check_type'] === 'checkin' ? 'icon-in' : 'icon-out'; ?>">
                                        <i class="bi bi-<?php echo $scan['check_type'] === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-right'; ?>"></i>
                                    </div>
                                    <div class="scan-info">
                                        <div class="scan-type"><?php echo ucfirst($scan['check_type']); ?></div>
                                        <div class="scan-time"><?php echo date('M d, Y h:i A', strtotime($scan['scan_time'])); ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-recent">
                                <i class="bi bi-inbox"></i>
                                <p>No recent activity</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="quick-stats mt-4">
                    <div class="stat-box">
                        <i class="bi bi-calendar-day"></i>
                        <div class="stat-info">
                            <span class="stat-label">Today</span>
                            <span class="stat-value"><?php echo $last_scan ? '1' : '0'; ?></span>
                        </div>
                    </div>
                    <div class="stat-box">
                        <i class="bi bi-calendar-week"></i>
                        <div class="stat-info">
                            <span class="stat-label">This Week</span>
                            <span class="stat-value" id="weekCount">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Hidden data -->
<input type="hidden" id="userId" value="<?php echo $user_id; ?>">
<input type="hidden" id="isActive" value="<?php echo $is_active ? '1' : '0'; ?>">