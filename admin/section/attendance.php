<?php
require_once '../../config/db.php';

error_log("=== ATTENDANCE PAGE LOADED ===");

try {
    // Get date filter (default: today)
    $filterDate = $_GET['date'] ?? 'today';
    $dateCondition = "DATE(scan_time) = CURDATE()";
    $dateLabel = "Today";
    
    switch ($filterDate) {
        case 'yesterday':
            $dateCondition = "DATE(scan_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            $dateLabel = "Yesterday";
            break;
        case 'week':
            $dateCondition = "scan_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $dateLabel = "Last 7 Days";
            break;
        case 'month':
            $dateCondition = "MONTH(scan_time) = MONTH(CURDATE()) AND YEAR(scan_time) = YEAR(CURDATE())";
            $dateLabel = "This Month";
            break;
        case 'all':
            $dateCondition = "1=1";
            $dateLabel = "All Time";
            break;
    }

    // === STATISTICS ===
    $todaysAttendance = $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();
    $todaysCheckIns = $conn->query("SELECT COUNT(*) FROM attendance WHERE check_type='checkin' AND DATE(scan_time) = CURDATE()")->fetchColumn();
    $todaysCheckOuts = $conn->query("SELECT COUNT(*) FROM attendance WHERE check_type='checkout' AND DATE(scan_time) = CURDATE()")->fetchColumn();
    $currentlyInGym = max(0, $todaysCheckIns - $todaysCheckOuts);
    
    $totalAttendanceToday = $conn->query("SELECT COUNT(*) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();
    $thisWeekAttendance = $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE scan_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    $thisMonthAttendance = $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE MONTH(scan_time) = MONTH(CURDATE()) AND YEAR(scan_time) = YEAR(CURDATE())")->fetchColumn();
    
    // Average daily attendance (last 30 days)
    $avgDaily = $conn->query("
        SELECT AVG(daily_count) as avg_attendance
        FROM (
            SELECT DATE(scan_time) as date, COUNT(DISTINCT user_id) as daily_count
            FROM attendance
            WHERE scan_time >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(scan_time)
        ) as daily_stats
    ")->fetchColumn();
    $avgDaily = round($avgDaily, 1);

    // === ATTENDANCE RECORDS ===
    $attendanceRecords = $conn->query("
        SELECT 
            a.id,
            a.user_id,
            a.check_type,
            a.scan_time,
            u.full_name,
            u.email,
            u.phone,
            u.profile_picture,
            m.status as membership_status,
            mp.name as plan_name
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE $dateCondition
        ORDER BY a.scan_time DESC
        LIMIT 200
    ")->fetchAll(PDO::FETCH_ASSOC);

    error_log("✅ Found " . count($attendanceRecords) . " attendance records");

    // === PEAK HOURS (Today) ===
    $peakHours = $conn->query("
        SELECT 
            HOUR(scan_time) as hour,
            COUNT(*) as count
        FROM attendance
        WHERE DATE(scan_time) = CURDATE()
        GROUP BY HOUR(scan_time)
        ORDER BY count DESC
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === CURRENTLY IN GYM ===
    $currentlyInMembers = $conn->query("
        SELECT 
            u.id,
            u.full_name,
            u.profile_picture,
            MAX(a.scan_time) as last_scan
        FROM users u
        JOIN attendance a ON u.id = a.user_id
        WHERE DATE(a.scan_time) = CURDATE()
        GROUP BY u.id
        HAVING (
            SELECT COUNT(*) FROM attendance 
            WHERE user_id = u.id 
            AND check_type = 'checkin' 
            AND DATE(scan_time) = CURDATE()
        ) > (
            SELECT COUNT(*) FROM attendance 
            WHERE user_id = u.id 
            AND check_type = 'checkout' 
            AND DATE(scan_time) = CURDATE()
        )
        ORDER BY last_scan DESC
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === HOURLY ATTENDANCE CHART DATA (Last 24 hours) ===
    $hourlyData = [];
    $hourlyLabels = [];
    for ($i = 23; $i >= 0; $i--) {
        $hour = date('H:00', strtotime("-$i hours"));
        $hourlyLabels[] = $hour;
        
        $count = $conn->query("
            SELECT COUNT(*) 
            FROM attendance 
            WHERE scan_time >= DATE_SUB(NOW(), INTERVAL " . ($i + 1) . " HOUR)
            AND scan_time < DATE_SUB(NOW(), INTERVAL $i HOUR)
        ")->fetchColumn();
        
        $hourlyData[] = (int)$count;
    }

    // Check if QR codes exist
    $checkinQRExists = file_exists('../admin/qr_codes/checkin.png');
    $checkoutQRExists = file_exists('../admin/qr_codes/checkout.png');

} catch (Exception $e) {
    error_log("❌ ERROR in attendance.php: " . $e->getMessage());
    $todaysAttendance = $todaysCheckIns = $todaysCheckOuts = $currentlyInGym = 0;
    $totalAttendanceToday = $thisWeekAttendance = $thisMonthAttendance = $avgDaily = 0;
    $attendanceRecords = $peakHours = $currentlyInMembers = [];
    $hourlyData = $hourlyLabels = [];
    $checkinQRExists = $checkoutQRExists = false;
}
?>
<link rel="stylesheet" href="section/style/attendance.css">

<div class="attendance-container px-4 px-md-5">
    
    <!-- Header Section -->
    <div class="attendance-header mb-4">
        <div class="header-content">
            <h2 class="header-title">
                <i class="bi bi-calendar-check"></i>
                Attendance Tracking
            </h2>
            <p class="header-subtitle">Monitor member check-ins and check-outs in real-time</p>
        </div>
        <div class="header-actions">
            <button class="btn-action btn-qr" onclick="showQRCodes()">
                <i class="bi bi-qr-code-scan"></i> QR Codes
            </button>
            <button class="btn-action btn-export" onclick="exportAttendance()">
                <i class="bi bi-download"></i> Export
            </button>
            <button class="btn-action btn-refresh" onclick="refreshAttendance()">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
    </div>

    <!-- QR Status Alert -->
    <?php if (!$checkinQRExists || !$checkoutQRExists): ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>QR Codes Not Uploaded!</strong>
        <?php if (!$checkinQRExists && !$checkoutQRExists): ?>
            Please upload both Check-In and Check-Out QR codes.
        <?php elseif (!$checkinQRExists): ?>
            Please upload Check-In QR code.
        <?php else: ?>
            Please upload Check-Out QR code.
        <?php endif; ?>
        <button class="btn btn-sm btn-light ms-2" onclick="showQRCodes()">
            Upload Now
        </button>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Today's Attendance</div>
                    <div class="stat-value"><?= $todaysAttendance ?></div>
                    <div class="stat-subtitle"><?= $totalAttendanceToday ?> total scans</div>
                </div>
                <div class="stat-pulse"></div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Check-ins</div>
                    <div class="stat-value"><?= $todaysCheckIns ?></div>
                    <div class="stat-subtitle">Today</div>
                </div>
                <div class="stat-badge badge-green">
                    <i class="bi bi-arrow-up"></i>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="bi bi-box-arrow-left"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Check-outs</div>
                    <div class="stat-value"><?= $todaysCheckOuts ?></div>
                    <div class="stat-subtitle">Today</div>
                </div>
                <div class="stat-badge badge-orange">
                    <i class="bi bi-arrow-down"></i>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="bi bi-person-workspace"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Currently In Gym</div>
                    <div class="stat-value"><?= $currentlyInGym ?></div>
                    <div class="stat-subtitle">Active now</div>
                </div>
                <div class="stat-live-indicator">
                    <span class="pulse-dot"></span> LIVE
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="bi bi-calendar-week"></i></div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $thisWeekAttendance ?></div>
                    <div class="mini-stat-label">This Week</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="bi bi-calendar-month"></i></div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $thisMonthAttendance ?></div>
                    <div class="mini-stat-label">This Month</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="bi bi-graph-up"></i></div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $avgDaily ?></div>
                    <div class="mini-stat-label">Daily Average</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="bi bi-clock-history"></i></div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value">
                        <?php 
                        if (!empty($peakHours)) {
                            $peakHour = $peakHours[0]['hour'];
                            echo date('g A', strtotime($peakHour . ':00'));
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                    <div class="mini-stat-label">Peak Hour</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Live Feed Row -->
    <div class="row g-3 mb-4">
        <!-- Hourly Attendance Chart -->
        <div class="col-12 col-lg-8">
            <div class="attendance-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-graph-up-arrow"></i>
                        Hourly Attendance (Last 24 Hours)
                    </div>
                    <div class="panel-subtitle">
                        Total: <?= array_sum($hourlyData) ?> scans
                    </div>
                </div>
                <div class="panel-body">
                    <canvas id="hourlyAttendanceChart" height="80"></canvas>
                </div>
            </div>
        </div>

        <!-- Currently in Gym -->
        <div class="col-12 col-lg-4">
            <div class="attendance-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-person-workspace"></i>
                        In Gym Now
                    </div>
                    <span class="live-badge">
                        <span class="pulse-dot"></span> LIVE
                    </span>
                </div>
                <div class="panel-body p-0">
                    <?php if (empty($currentlyInMembers)): ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No members in gym</p>
                            <small>All checked out</small>
                        </div>
                    <?php else: ?>
                        <div class="currently-in-list">
                            <?php foreach ($currentlyInMembers as $member): ?>
                                <div class="member-in-gym">
                                    <div class="member-avatar">
                                        <?php if (!empty($member['profile_picture'])): ?>
                                            <img src="data:image/jpeg;base64,<?= base64_encode($member['profile_picture']) ?>" alt="">
                                        <?php else: ?>
                                            <?= strtoupper(substr($member['full_name'], 0, 1)) ?>
                                        <?php endif; ?>
                                        <span class="status-dot status-active"></span>
                                    </div>
                                    <div class="member-info">
                                        <div class="member-name"><?= htmlspecialchars($member['full_name']) ?></div>
                                        <div class="member-time">
                                            <i class="bi bi-clock"></i>
                                            <?= date('g:i A', strtotime($member['last_scan'])) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Records -->
    <div class="row g-3">
        <div class="col-12">
            <div class="attendance-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-list-check"></i>
                        Attendance Records - <?= $dateLabel ?>
                    </div>
                    <div class="panel-controls">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchAttendance" placeholder="Search member..." autocomplete="off">
                        </div>
                        <div class="filter-buttons">
                            <button class="btn-filter <?= $filterDate === 'today' ? 'active' : '' ?>" data-filter="today">Today</button>
                            <button class="btn-filter <?= $filterDate === 'yesterday' ? 'active' : '' ?>" data-filter="yesterday">Yesterday</button>
                            <button class="btn-filter <?= $filterDate === 'week' ? 'active' : '' ?>" data-filter="week">Week</button>
                            <button class="btn-filter <?= $filterDate === 'month' ? 'active' : '' ?>" data-filter="month">Month</button>
                            <button class="btn-filter <?= $filterDate === 'all' ? 'active' : '' ?>" data-filter="all">All</button>
                        </div>
                    </div>
                </div>

                <div class="panel-body p-0">
                    <?php if (empty($attendanceRecords)): ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No attendance records found</p>
                            <small>Try changing the date filter</small>
                        </div>
                    <?php else: ?>
                        <div class="records-info">
                            Showing <?= count($attendanceRecords) ?> records
                        </div>
                        <div class="attendance-table-wrapper">
                            <table class="attendance-table" id="attendanceTable">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Plan</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceRecords as $record): ?>
                                        <tr class="attendance-row" data-type="<?= $record['check_type'] ?>">
                                            <td>
                                                <div class="member-cell">
                                                    <div class="member-avatar-small">
                                                        <?php if (!empty($record['profile_picture'])): ?>
                                                            <img src="data:image/jpeg;base64,<?= base64_encode($record['profile_picture']) ?>" alt="">
                                                        <?php else: ?>
                                                            <?= strtoupper(substr($record['full_name'], 0, 1)) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="member-details">
                                                        <div class="member-name"><?= htmlspecialchars($record['full_name']) ?></div>
                                                        <div class="member-email"><?= htmlspecialchars($record['email']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="plan-badge">
                                                    <?= htmlspecialchars($record['plan_name'] ?? 'No Plan') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="type-badge type-<?= $record['check_type'] ?>">
                                                    <i class="bi bi-<?= $record['check_type'] === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-left' ?>"></i>
                                                    <?= ucfirst($record['check_type']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($record['scan_time'])) ?></td>
                                            <td>
                                                <strong><?= date('g:i A', strtotime($record['scan_time'])) ?></strong>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?= $record['membership_status'] ?? 'none' ?>">
                                                    <?= ucfirst($record['membership_status'] ?? 'No Membership') ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- QR Codes Management Modal -->
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-qr-code-scan me-2"></i>Gym Attendance QR Codes
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <!-- Check-In QR Code -->
                    <div class="col-12 col-lg-6">
                        <div class="qr-card qr-card-checkin">
                            <div class="qr-card-header">
                                <div class="qr-badge badge-checkin">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                    CHECK-IN
                                </div>
                            </div>
                            <div class="qr-card-body">
                                <div class="qr-image-wrapper">
                                    <?php if ($checkinQRExists): ?>
                                        <img src="../admin/qr_codes/checkin.png?v=<?= time() ?>" alt="Check-in QR Code" class="qr-image" id="checkinQRImage">
                                    <?php else: ?>
                                        <div class="qr-placeholder">
                                            <i class="bi bi-qr-code"></i>
                                            <p>No QR Code Uploaded</p>
                                            <small>Click upload below</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="qr-instructions">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Scan this code when entering the gym
                                </div>
                                <div class="qr-actions">
                                    <?php if ($checkinQRExists): ?>
                                        <button class="btn btn-success" onclick="downloadQRImage('checkin')">
                                            <i class="bi bi-download me-1"></i>Download
                                        </button>
                                        <button class="btn btn-outline-light" onclick="printQR('checkin')">
                                            <i class="bi bi-printer me-1"></i>Print
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteQR('checkin')">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="upload-section mt-3">
                                    <input type="file" id="checkinUpload" accept="image/png,image/jpeg,image/jpg" onchange="uploadQRCode('checkin', this)" hidden>
                                    <button class="btn btn-primary w-100" onclick="document.getElementById('checkinUpload').click()">
                                        <i class="bi bi-upload me-2"></i>Upload Check-In QR
                                    </button>
                                    <small class="text-muted d-block mt-2">PNG, JPG (Max 5MB)</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Check-Out QR Code -->
                    <div class="col-12 col-lg-6">
                        <div class="qr-card qr-card-checkout">
                            <div class="qr-card-header">
                                <div class="qr-badge badge-checkout">
                                    <i class="bi bi-box-arrow-left"></i>
                                    CHECK-OUT
                                </div>
                            </div>
                            <div class="qr-card-body">
                                <div class="qr-image-wrapper">
                                    <?php if ($checkoutQRExists): ?>
                                        <img src="../admin/qr_codes/checkout.png?v=<?= time() ?>" alt="Check-out QR Code" class="qr-image" id="checkoutQRImage">
                                    <?php else: ?>
                                        <div class="qr-placeholder">
                                            <i class="bi bi-qr-code"></i>
                                            <p>No QR Code Uploaded</p>
                                            <small>Click upload below</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="qr-instructions">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Scan this code when leaving the gym
                                </div>
                                <div class="qr-actions">
                                    <?php if ($checkoutQRExists): ?>
                                        <button class="btn btn-warning" onclick="downloadQRImage('checkout')">
                                            <i class="bi bi-download me-1"></i>Download
                                        </button>
                                        <button class="btn btn-outline-light" onclick="printQR('checkout')">
                                            <i class="bi bi-printer me-1"></i>Print
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteQR('checkout')">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="upload-section mt-3">
                                    <input type="file" id="checkoutUpload" accept="image/png,image/jpeg,image/jpg" onchange="uploadQRCode('checkout', this)" hidden>
                                    <button class="btn btn-primary w-100" onclick="document.getElementById('checkoutUpload').click()">
                                        <i class="bi bi-upload me-2"></i>Upload Check-Out QR
                                    </button>
                                    <small class="text-muted d-block mt-2">PNG, JPG (Max 5MB)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Instructions -->
                <div class="qr-info-section mt-4">
                    <div class="alert alert-info">
                        <h6 class="alert-heading">
                            <i class="bi bi-lightbulb me-2"></i>How to Use QR Codes:
                        </h6>
                        <ul class="mb-0">
                            <li>Upload your custom QR codes (one for check-in, one for check-out)</li>
                            <li>Download or print the QR codes</li>
                            <li>Place the Check-In QR code at the gym entrance</li>
                            <li>Place the Check-Out QR code at the gym exit</li>
                            <li>Members scan the appropriate code with their phones</li>
                            <li>All scans are automatically recorded in real-time</li>
                        </ul>
                    </div>
                    <div class="alert alert-warning">
                        <h6 class="alert-heading">
                            <i class="bi bi-exclamation-triangle me-2"></i>Tips for Best Results:
                        </h6>
                        <ul class="mb-0">
                            <li>Use high-contrast QR codes (black on white background)</li>
                            <li>Generate QR codes at least 256x256 pixels</li>
                            <li>Test scanning before printing</li>
                            <li>Print on high-quality paper for durability</li>
                            <li>Laminate printed QR codes for protection</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden chart data -->
<div id="attendance-chart-data" style="display: none;"
     data-hourly-values='<?= json_encode($hourlyData) ?>'
     data-hourly-labels='<?= json_encode($hourlyLabels) ?>'>
</div>

<script>
// Initialize attendance page
if (typeof window.initAttendancePage === 'function') {
    window.initAttendancePage();
}
</script>