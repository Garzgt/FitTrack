<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get member info
$stmt = $conn->prepare("
    SELECT u.*, 
           m.id as membership_id,
           m.start_date, 
           m.end_date, 
           m.status as membership_status,
           m.payment_status,
           mp.name as plan_name,
           mp.duration_days,
           mp.price as plan_price
    FROM users u
    LEFT JOIN memberships m ON u.id = m.user_id AND m.status != 'expired'
    LEFT JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE u.id = ?
    ORDER BY m.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$member = $stmt->fetch();

// Calculate days remaining
$days_remaining = 0;
$is_active = false;
if ($member && $member['end_date']) {
    $end = new DateTime($member['end_date']);
    $now = new DateTime();
    $diff = $now->diff($end);
    $days_remaining = ($end > $now) ? $diff->days : 0;
    $is_active = ($member['membership_status'] === 'active');
}

// Get total visits (attendance count)
$stmt = $conn->prepare("
    SELECT COUNT(*) as total_visits
    FROM attendance
    WHERE user_id = ? AND check_type = 'checkin'
");
$stmt->execute([$user_id]);
$visits = $stmt->fetch();
$total_visits = $visits['total_visits'] ?? 0;

// Get visits this month
$stmt = $conn->prepare("
    SELECT COUNT(*) as month_visits
    FROM attendance
    WHERE user_id = ? 
    AND check_type = 'checkin'
    AND MONTH(scan_time) = MONTH(CURRENT_DATE())
    AND YEAR(scan_time) = YEAR(CURRENT_DATE())
");
$stmt->execute([$user_id]);
$month_data = $stmt->fetch();
$month_visits = $month_data['month_visits'] ?? 0;

// Get last check-in
$stmt = $conn->prepare("
    SELECT scan_time, check_type
    FROM attendance
    WHERE user_id = ?
    ORDER BY scan_time DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$last_activity = $stmt->fetch();

// Get recent attendance (last 7 days for chart)
$stmt = $conn->prepare("
    SELECT DATE(scan_time) as visit_date, COUNT(*) as count
    FROM attendance
    WHERE user_id = ? 
    AND check_type = 'checkin'
    AND scan_time >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)
    GROUP BY DATE(scan_time)
    ORDER BY visit_date ASC
");
$stmt->execute([$user_id]);
$chart_data = $stmt->fetchAll();

// Prepare chart data for JS
$chart_labels = [];
$chart_values = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('M d', strtotime($date));
    
    $found = false;
    foreach ($chart_data as $row) {
        if ($row['visit_date'] === $date) {
            $chart_values[] = $row['count'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $chart_values[] = 0;
    }
}

// Get recent check-ins (last 5)
$stmt = $conn->prepare("
    SELECT scan_time, check_type
    FROM attendance
    WHERE user_id = ?
    ORDER BY scan_time DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_checkins = $stmt->fetchAll();

// Get pending payment
$stmt = $conn->prepare("
    SELECT p.*, mp.name as plan_name
    FROM payments p
    JOIN memberships m ON p.membership_id = m.id
    JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE p.user_id = ? AND p.status = 'pending'
    ORDER BY p.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$pending_payment = $stmt->fetch();
?>

<div class="dashboard-container">
    <div class="container-fluid">
        
        <!-- Welcome Section -->
        <div class="welcome-section mb-4">
            <div>
                <h1 class="welcome-title">
                    <i class="bi bi-hand-thumbs-up-fill"></i>
                    Welcome back, <?php echo htmlspecialchars($member['full_name'] ?? 'Member'); ?>!
                </h1>
                <p class="welcome-subtitle">
                    <i class="bi bi-calendar-check me-2"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
            <div class="welcome-actions">
                <button class="btn-quick-action" data-section="scanqr">
                    <i class="bi bi-qr-code-scan"></i>
                    Scan QR Code
                </button>
                <button class="btn-refresh-dashboard" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>

        <!-- Alerts Section -->
        <?php if (!$is_active || $days_remaining <= 7 || $pending_payment): ?>
        <div class="alerts-section mb-4">
            <?php if ($pending_payment): ?>
            <div class="alert-item alert-warning">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>You have a pending payment of <strong>₱<?php echo number_format($pending_payment['amount'], 2); ?></strong>. Please visit the counter to complete your payment.</span>
            </div>
            <?php endif; ?>

            <?php if (!$is_active && !$pending_payment): ?>
            <div class="alert-item alert-danger">
                <i class="bi bi-x-circle-fill"></i>
                <span>Your membership is not active. Please renew your membership to continue using gym facilities.</span>
            </div>
            <?php endif; ?>

            <?php if ($is_active && $days_remaining <= 7 && $days_remaining > 0): ?>
            <div class="alert-item alert-info">
                <i class="bi bi-info-circle-fill"></i>
                <span>Your membership expires in <strong><?php echo $days_remaining; ?> day(s)</strong>. Consider renewing soon!</span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <!-- Membership Status -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-<?php echo $is_active ? 'green' : 'red'; ?>">
                    <i class="bi bi-card-checklist stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Membership Status</div>
                        <div class="stat-value stat-value-small">
                            <?php echo $is_active ? 'Active' : 'Inactive'; ?>
                        </div>
                        <div class="stat-subtitle">
                            <?php if ($member['plan_name']): ?>
                                <?php echo htmlspecialchars($member['plan_name']); ?>
                            <?php else: ?>
                                No active plan
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Days Remaining -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-blue">
                    <i class="bi bi-calendar-range stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Days Remaining</div>
                        <div class="stat-value"><?php echo $days_remaining; ?></div>
                        <div class="stat-subtitle">
                            <?php if ($member['end_date']): ?>
                                Expires: <?php echo date('M d, Y', strtotime($member['end_date'])); ?>
                            <?php else: ?>
                                No expiry date
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($is_active): ?>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: <?php echo min(100, ($days_remaining / $member['duration_days']) * 100); ?>%"></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Total Visits -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-purple">
                    <i class="bi bi-graph-up-arrow stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Total Visits</div>
                        <div class="stat-value"><?php echo $total_visits; ?></div>
                        <div class="stat-subtitle">All-time check-ins</div>
                    </div>
                </div>
            </div>

            <!-- This Month -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-yellow">
                    <i class="bi bi-calendar-month stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">This Month</div>
                        <div class="stat-value"><?php echo $month_visits; ?></div>
                        <div class="stat-subtitle"><?php echo date('F'); ?> visits</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="row g-3 mb-4">
            <!-- Attendance Trend Chart -->
            <div class="col-12 col-lg-8">
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <i class="bi bi-activity"></i>
                            Your Activity (Last 7 Days)
                        </div>
                    </div>
                    <div class="panel-body">
                        <canvas id="attendanceTrendChart"></canvas>
                        <div id="chart-data" 
                             data-labels='<?php echo json_encode($chart_labels); ?>'
                             data-values='<?php echo json_encode($chart_values); ?>'
                             style="display:none;"></div>
                    </div>
                </div>
            </div>

            <!-- Quick Info -->
            <div class="col-12 col-lg-4">
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <i class="bi bi-info-circle"></i>
                            Quick Info
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="quick-info-list">
                            <div class="quick-info-item">
                                <span class="info-label">Member Since</span>
                                <span class="info-value"><?php echo date('M d, Y', strtotime($member['created_at'])); ?></span>
                            </div>
                            <div class="quick-info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($member['email']); ?></span>
                            </div>
                            <div class="quick-info-item">
                                <span class="info-label">Phone</span>
                                <span class="info-value"><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></span>
                            </div>
                            <?php if ($last_activity): ?>
                            <div class="quick-info-item">
                                <span class="info-label">Last Activity</span>
                                <span class="info-value">
                                    <span class="badge bg-<?php echo $last_activity['check_type'] === 'checkin' ? 'success' : 'info'; ?>">
                                        <?php echo ucfirst($last_activity['check_type']); ?>
                                    </span>
                                    <br>
                                    <small><?php echo date('M d, Y g:i A', strtotime($last_activity['scan_time'])); ?></small>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Check-ins -->
        <div class="row g-3">
            <div class="col-12">
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <i class="bi bi-clock-history"></i>
                            Recent Check-ins
                        </div>
                        <button class="btn-view-all" data-section="attendance">
                            View All <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                    <div class="panel-body p-0">
                        <?php if (count($recent_checkins) > 0): ?>
                        <div class="activity-list">
                            <?php foreach ($recent_checkins as $checkin): ?>
                            <div class="activity-item">
                                <div class="activity-avatar">
                                    <i class="bi bi-<?php echo $checkin['check_type'] === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-right'; ?>"></i>
                                </div>
                                <div class="activity-info">
                                    <div class="activity-name">
                                        <?php echo ucfirst($checkin['check_type']); ?>
                                    </div>
                                    <div class="activity-meta">
                                        <span class="activity-type type-<?php echo $checkin['check_type']; ?>">
                                            <i class="bi bi-circle-fill"></i>
                                            <?php echo ucfirst($checkin['check_type']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="activity-time">
                                    <?php echo date('M d, Y', strtotime($checkin['scan_time'])); ?>
                                    <br>
                                    <small><?php echo date('g:i A', strtotime($checkin['scan_time'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-activity">
                            <i class="bi bi-inbox"></i>
                            <p>No check-in history yet</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>