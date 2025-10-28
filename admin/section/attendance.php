<?php
require_once '../../config/db.php';

error_log("=== ATTENDANCE PAGE LOADED ===");

try {
    // Get date range - default to today
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d');
    
    // Fetch attendance records with user details
    $attendanceQuery = "
        SELECT 
            a.id,
            a.user_id,
            a.check_type,
            a.scan_time,
            a.qr_code_value,
            u.full_name,
            u.email,
            u.phone,
            m.status as membership_status,
            mp.name as plan_name
        FROM attendance a
        INNER JOIN users u ON a.user_id = u.id
        LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        ORDER BY a.scan_time DESC
        LIMIT 1000
    ";
    
    $stmt = $conn->prepare($attendanceQuery);
    $stmt->execute();
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    




 $liveQuery = "
        SELECT 
            u.id,
            u.full_name,
            u.email,
            u.phone,
            u.profile_picture,
            mp.name as plan_name,
            m.end_date as membership_expiry,
            MAX(CASE WHEN a.check_type = 'checkin' THEN a.scan_time END) as checkin_time,
            TIMESTAMPDIFF(MINUTE, MAX(CASE WHEN a.check_type = 'checkin' THEN a.scan_time END), NOW()) as minutes_in_gym
        FROM users u
        JOIN attendance a ON u.id = a.user_id
        LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE DATE(a.scan_time) = CURDATE()
        GROUP BY u.id, u.full_name, u.email, u.phone, u.profile_picture, mp.name, m.end_date
        HAVING MAX(CASE WHEN a.check_type = 'checkin' THEN a.scan_time END) > 
               COALESCE(MAX(CASE WHEN a.check_type = 'checkout' THEN a.scan_time END), '2000-01-01')
        ORDER BY checkin_time DESC
    ";
    
    $liveMembers = $conn->query($liveQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("✅ Live members in gym: " . count($liveMembers));











    // Get statistics for today
    $statsQuery = "
        SELECT 
            COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN id END) as total_checkins,
            COUNT(DISTINCT CASE WHEN check_type = 'checkout' THEN id END) as total_checkouts,
            COUNT(DISTINCT user_id) as unique_members
        FROM attendance
        WHERE DATE(scan_time) = CURDATE()
    ";
    
    $stats = $conn->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Get today's active members (checked in but not checked out)
    $activeMembersQuery = "
        SELECT COUNT(DISTINCT a1.user_id) as active_now
        FROM attendance a1
        WHERE a1.check_type = 'checkin'
        AND DATE(a1.scan_time) = CURDATE()
        AND NOT EXISTS (
            SELECT 1 FROM attendance a2
            WHERE a2.user_id = a1.user_id
            AND a2.check_type = 'checkout'
            AND a2.scan_time > a1.scan_time
            AND DATE(a2.scan_time) = CURDATE()
        )
    ";
    $activeNow = $conn->query($activeMembersQuery)->fetchColumn();
    
    // Get attendance trend for last 7 days
    $trendQuery = "
        SELECT 
            DATE(scan_time) as date,
            COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN user_id END) as checkins
        FROM attendance
        WHERE scan_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(scan_time)
        ORDER BY date ASC
    ";
    $trendData = $conn->query($trendQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get QR codes
    $qrCodesQuery = "
        SELECT id, type, qr_value, image_name, file_size, is_active, created_at
        FROM qr_codes
        WHERE is_active = 1
        ORDER BY type, created_at DESC
    ";
    $qrCodes = $conn->query($qrCodesQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Peak hour analysis
    $peakHourQuery = "
        SELECT 
            HOUR(scan_time) as hour,
            COUNT(*) as visits
        FROM attendance
        WHERE DATE(scan_time) = CURDATE()
        AND check_type = 'checkin'
        GROUP BY HOUR(scan_time)
        ORDER BY visits DESC
        LIMIT 1
    ";
    $peakHourResult = $conn->query($peakHourQuery)->fetch(PDO::FETCH_ASSOC);
    $peakHour = $peakHourResult['hour'] ?? null;
    
    error_log("✅ Attendance records loaded: " . count($attendanceRecords));

} catch (Exception $e) {
    error_log("❌ ERROR in attendance.php: " . $e->getMessage());
    $attendanceRecords = [];
    $stats = ['total_checkins' => 0, 'total_checkouts' => 0, 'unique_members' => 0];
    $activeNow = 0;
    $trendData = [];
    $qrCodes = [];
    $peakHour = null;
}
?>
<link rel="stylesheet" href="section/style/attendance.css">

<!-- Hidden data for chart -->
<div id="attendance-trend-data" 
     data-labels='<?= json_encode(array_column($trendData, 'date')) ?>'
     data-values='<?= json_encode(array_column($trendData, 'checkins')) ?>'
     style="display:none;">
</div>

<div class="attendance-container px-4 px-md-5">
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                <div class="stat-label">Check-ins Today</div>
                <div class="stat-value"><?= number_format($stats['total_checkins']) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="bi bi-box-arrow-right"></i></div>
                <div class="stat-label">Check-outs Today</div>
                <div class="stat-value"><?= number_format($stats['total_checkouts']) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-label">Active Now</div>
                <div class="stat-value"><?= number_format($activeNow) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-label">Unique Members</div>
                <div class="stat-value"><?= number_format($stats['unique_members']) ?></div>
            </div>
        </div>
    </div>


    <!-- Live Gym Members Section -->
    <div class="row g-3 mb-4" id="liveGymSection">
        <div class="col-12">
            <div class="live-panel">
                <div class="panel-header">
                    <div class="live-title-group">
                        <h5 class="panel-title">
                            <i class="bi bi-broadcast me-2"></i>Live - Members in Gym
                        </h5>
                        <span class="live-indicator">
                            <span class="pulse"></span>
                            <span class="live-text">LIVE</span>
                        </span>
                        <span class="live-count"><?= count($liveMembers) ?> inside</span>
                    </div>
                    <div class="header-actions">
                        <button class="btn btn-refresh-live" onclick="refreshLiveMembers()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                </div>

                <?php if (empty($liveMembers)): ?>
                    <div class="empty-live-state">
                        <i class="bi bi-people"></i>
                        <p>No members currently in the gym</p>
                        <small>Members will appear here when they check in</small>
                    </div>
                <?php else: ?>
                    <div class="live-members-grid">
                        <?php foreach ($liveMembers as $member): 
                            $hours = floor($member['minutes_in_gym'] / 60);
                            $mins = $member['minutes_in_gym'] % 60;
                            $duration = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
                        ?>
                            <div class="live-member-card" data-member-id="<?= $member['id'] ?>">
                                <div class="live-member-header">
                                    <div class="member-avatar">
                                        <?php if (!empty($member['profile_picture'])): ?>
                                            <img src="data:image/jpeg;base64,<?= base64_encode($member['profile_picture']) ?>" alt="<?= htmlspecialchars($member['full_name']) ?>">
                                        <?php else: ?>
                                            <div class="avatar-placeholder">
                                                <?= strtoupper(substr($member['full_name'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <span class="online-badge"></span>
                                    </div>
                                    <div class="member-main-info">
                                        <h6 class="member-name"><?= htmlspecialchars($member['full_name']) ?></h6>
                                        <p class="member-plan"><?= htmlspecialchars($member['plan_name'] ?? 'No Plan') ?></p>
                                    </div>
                                </div>

                                <div class="live-member-stats">
                                    <div class="stat-item-small">
                                        <i class="bi bi-clock-history text-info"></i>
                                        <div class="stat-details">
                                            <span class="stat-label-small">Check-in</span>
                                            <span class="stat-value-small"><?= date('g:i A', strtotime($member['checkin_time'])) ?></span>
                                        </div>
                                    </div>
                                    <div class="stat-item-small">
                                        <i class="bi bi-hourglass-split text-warning"></i>
                                        <div class="stat-details">
                                            <span class="stat-label-small">Duration</span>
                                            <span class="stat-value-small"><?= $duration ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="live-member-footer">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewMemberActivity(<?= $member['id'] ?>)">
                                        <i class="bi bi-activity"></i> Activity
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewMemberProfile(<?= $member['id'] ?>)">
                                        <i class="bi bi-person"></i> Profile
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>




    <!-- Attendance Trend Chart -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="chart-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-graph-up me-2"></i>7-Day Attendance Trend
                    </h5>
                </div>
                <div class="chart-body">
                    <canvas id="attendanceTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="info-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-info-circle me-2"></i>Quick Stats
                    </h5>
                </div>
                <div class="info-body">
                    <div class="info-item">
                        <i class="bi bi-calendar-check text-success"></i>
                        <div class="info-content">
                            <span class="info-label">Active Days</span>
                            <span class="info-value"><?= count($trendData) ?></span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-clock-history text-warning"></i>
                        <div class="info-content">
                            <span class="info-label">Peak Hour</span>
                            <span class="info-value">
                                <?= $peakHour !== null ? date('g:00 A', mktime($peakHour)) : 'N/A' ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-graph-up text-info"></i>
                        <div class="info-content">
                            <span class="info-label">Avg Daily</span>
                            <span class="info-value">
                                <?= count($trendData) > 0 ? round(array_sum(array_column($trendData, 'checkins')) / count($trendData)) : 0 ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-percent text-primary"></i>
                        <div class="info-content">
                            <span class="info-label">Completion Rate</span>
                            <span class="info-value">
                                <?= $stats['total_checkins'] > 0 ? round(($stats['total_checkouts'] / $stats['total_checkins']) * 100) : 0 ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Code Management -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="qr-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-qr-code me-2"></i>QR Code Management
                    </h5>
                    <div class="header-actions">
                        <button class="btn btn-add" onclick="uploadQRCode('checkin')">
                            <i class="bi bi-upload me-1"></i>Upload Check-in QR
                        </button>
                        <button class="btn btn-add" onclick="uploadQRCode('checkout')">
                            <i class="bi bi-upload me-1"></i>Upload Check-out QR
                        </button>
                    </div>
                </div>
                <div class="qr-grid">
                    <?php 
                    $checkinQR = array_values(array_filter($qrCodes, fn($q) => $q['type'] === 'checkin'));
                    $checkoutQR = array_values(array_filter($qrCodes, fn($q) => $q['type'] === 'checkout'));
                    ?>
                    
                    <div class="qr-card">
                        <div class="qr-header bg-success">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <h6>Check-in QR Code</h6>
                        </div>
                        <div class="qr-body">
                            <?php if (!empty($checkinQR)): 
                                $qr = $checkinQR[0];
                            ?>
                                <div class="qr-image-wrapper">
                                    <img src="../api/get_qr.php?id=<?= $qr['id'] ?>" alt="Check-in QR" class="qr-image">
                                </div>
                                <div class="qr-info">
                                    <p><strong>Value:</strong> <?= htmlspecialchars($qr['qr_value']) ?></p>
                                    <p><strong>File:</strong> <?= htmlspecialchars($qr['image_name']) ?></p>
                                    <p><strong>Size:</strong> <?= round($qr['file_size']/1024, 2) ?> KB</p>
                                    <p><strong>Uploaded:</strong> <?= date('M d, Y', strtotime($qr['created_at'])) ?></p>
                                </div>
                                <div class="qr-actions">
                                    <button class="btn btn-sm btn-primary" onclick="downloadQR(<?= $qr['id'] ?>, 'checkin')">
                                        <i class="bi bi-download"></i> Download
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteQR(<?= $qr['id'] ?>, 'checkin')">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="qr-empty">
                                    <i class="bi bi-qr-code"></i>
                                    <p>No Check-in QR code uploaded</p>
                                    <button class="btn btn-sm btn-success" onclick="uploadQRCode('checkin')">
                                        <i class="bi bi-upload"></i> Upload Now
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="qr-card">
                        <div class="qr-header bg-warning">
                            <i class="bi bi-box-arrow-right"></i>
                            <h6>Check-out QR Code</h6>
                        </div>
                        <div class="qr-body">
                            <?php if (!empty($checkoutQR)): 
                                $qr = $checkoutQR[0];
                            ?>
                                <div class="qr-image-wrapper">
                                    <img src="../api/get_qr.php?id=<?= $qr['id'] ?>" alt="Check-out QR" class="qr-image">
                                </div>
                                <div class="qr-info">
                                    <p><strong>Value:</strong> <?= htmlspecialchars($qr['qr_value']) ?></p>
                                    <p><strong>File:</strong> <?= htmlspecialchars($qr['image_name']) ?></p>
                                    <p><strong>Size:</strong> <?= round($qr['file_size']/1024, 2) ?> KB</p>
                                    <p><strong>Uploaded:</strong> <?= date('M d, Y', strtotime($qr['created_at'])) ?></p>
                                </div>
                                <div class="qr-actions">
                                    <button class="btn btn-sm btn-primary" onclick="downloadQR(<?= $qr['id'] ?>, 'checkout')">
                                        <i class="bi bi-download"></i> Download
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteQR(<?= $qr['id'] ?>, 'checkout')">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="qr-empty">
                                    <i class="bi bi-qr-code"></i>
                                    <p>No Check-out QR code uploaded</p>
                                    <button class="btn btn-sm btn-warning text-dark" onclick="uploadQRCode('checkout')">
                                        <i class="bi bi-upload"></i> Upload Now
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Records Table -->
    <div class="row g-3">
        <div class="col-12">
            <div class="attendance-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-list-check me-2"></i>Attendance Records
                    </h5>
                    <div class="header-actions">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchAttendance" placeholder="Search member..." autocomplete="off">
                        </div>
                        <select class="form-select filter-select" id="filterType">
                            <option value="">All Types</option>
                            <option value="checkin">Check-in Only</option>
                            <option value="checkout">Check-out Only</option>
                        </select>
                        <button class="btn btn-export" onclick="exportAttendance()">
                            <i class="bi bi-download me-1"></i>Export
                        </button>
                        <button class="btn btn-refresh" onclick="refreshAttendance()">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                <?php if (empty($attendanceRecords)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>No attendance records found</p>
                        <small>Attendance records will appear here when members check in/out</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table attendance-table" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Member</th>
                                    <th>Contact</th>
                                    <th>Plan</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceRecords as $index => $record): ?>
                                    <tr data-type="<?= $record['check_type'] ?>">
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <div class="member-info">
                                                <strong><?= htmlspecialchars($record['full_name']) ?></strong>
                                                <small class="text-muted"><?= htmlspecialchars($record['email']) ?></small>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($record['phone'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($record['plan_name'] ?? 'No Plan') ?></td>
                                        <td>
                                            <?php if ($record['check_type'] === 'checkin'): ?>
                                                <span class="badge-type badge-checkin">
                                                    <i class="bi bi-box-arrow-in-right"></i> Check-in
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-type badge-checkout">
                                                    <i class="bi bi-box-arrow-right"></i> Check-out
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($record['scan_time'])) ?></td>
                                        <td><?= date('g:i A', strtotime($record['scan_time'])) ?></td>
                                        <td>
                                            <?php if ($record['membership_status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn-action btn-view" onclick="viewAttendanceDetails(<?= $record['id'] ?>)" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="table-footer">
                        <div class="showing-info">
                            Showing <strong id="recordCount"><?= count($attendanceRecords) ?></strong> records
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Upload QR Code Modal -->
<div class="modal fade" id="uploadQRModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadQRModalTitle">
                    <i class="bi bi-upload me-2"></i>Upload QR Code
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="uploadQRForm" enctype="multipart/form-data">
                    <input type="hidden" name="qr_type" id="qr_type">
                    
                    <div class="form-group">
                        <label>QR Code Type</label>
                        <input type="text" class="form-control" id="qr_type_display" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>QR Code Value <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="qr_value" id="qr_value" 
                               placeholder="e.g., FITTRACK_CHECKIN_2024" required>
                        <small class="text-muted">This is the value encoded in the QR code</small>
                    </div>
                    
                    <div class="form-group">
                        <label>QR Code Image <span class="text-danger">*</span></label>
                        <div class="upload-area" id="uploadArea">
                            <i class="bi bi-cloud-upload"></i>
                            <p>Click to browse or drag and drop</p>
                            <small>PNG, JPG, or GIF (Max 2MB)</small>
                            <input type="file" name="qr_image" id="qr_image" accept="image/*" required hidden>
                        </div>
                        <div id="imagePreview" class="image-preview" style="display:none;">
                            <img id="previewImg" src="" alt="Preview">
                            <button type="button" class="btn-remove" onclick="removeImage()">
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload me-1"></i>Upload QR Code
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Details Modal -->
<div class="modal fade" id="attendanceDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Attendance Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="attendanceDetailsContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize attendance page
if (typeof window.initAttendancePage === 'function') {
    window.initAttendancePage();
}
</script>