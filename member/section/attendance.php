<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get filter parameters
$filter_month = $_GET['month'] ?? date('Y-m');
$filter_type = $_GET['type'] ?? 'all'; // all, checkin, checkout

// Get attendance statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN DATE(scan_time) END) as total_days,
        COUNT(CASE WHEN check_type = 'checkin' THEN 1 END) as total_checkins,
        COUNT(CASE WHEN check_type = 'checkout' THEN 1 END) as total_checkouts,
        MIN(scan_time) as first_visit,
        MAX(scan_time) as last_visit
    FROM attendance
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get this month's statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN DATE(scan_time) END) as month_days,
        COUNT(CASE WHEN check_type = 'checkin' THEN 1 END) as month_checkins
    FROM attendance
    WHERE user_id = ? 
    AND DATE_FORMAT(scan_time, '%Y-%m') = ?
");
$stmt->execute([$user_id, date('Y-m')]);
$month_stats = $stmt->fetch();

// Get attendance records with filter
$query = "
    SELECT 
        id,
        check_type,
        scan_time,
        qr_code_value,
        created_at
    FROM attendance
    WHERE user_id = ?
";

$params = [$user_id];

// Apply month filter
if ($filter_month) {
    $query .= " AND DATE_FORMAT(scan_time, '%Y-%m') = ?";
    $params[] = $filter_month;
}

// Apply type filter
if ($filter_type !== 'all') {
    $query .= " AND check_type = ?";
    $params[] = $filter_type;
}

$query .= " ORDER BY scan_time DESC LIMIT 100";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$attendance_records = $stmt->fetchAll();

// Get calendar data for current month
$stmt = $conn->prepare("
    SELECT 
        DATE(scan_time) as visit_date,
        COUNT(CASE WHEN check_type = 'checkin' THEN 1 END) as checkins,
        COUNT(CASE WHEN check_type = 'checkout' THEN 1 END) as checkouts
    FROM attendance
    WHERE user_id = ? 
    AND DATE_FORMAT(scan_time, '%Y-%m') = ?
    GROUP BY DATE(scan_time)
    ORDER BY visit_date ASC
");
$stmt->execute([$user_id, date('Y-m')]);
$calendar_data = $stmt->fetchAll();

// Calculate streak
$stmt = $conn->prepare("
    SELECT DISTINCT DATE(scan_time) as visit_date
    FROM attendance
    WHERE user_id = ? AND check_type = 'checkin'
    ORDER BY visit_date DESC
    LIMIT 30
");
$stmt->execute([$user_id]);
$recent_visits = $stmt->fetchAll(PDO::FETCH_COLUMN);

$current_streak = 0;
$yesterday = new DateTime('yesterday');

foreach ($recent_visits as $visit) {
    $visit_date = new DateTime($visit);
    $diff = $yesterday->diff($visit_date)->days;
    
    if ($diff === 0) {
        $current_streak++;
        $yesterday->modify('-1 day');
    } else {
        break;
    }
}

// Get today's visits
$stmt = $conn->prepare("
    SELECT check_type, scan_time
    FROM attendance
    WHERE user_id = ? AND DATE(scan_time) = CURDATE()
    ORDER BY scan_time DESC
");
$stmt->execute([$user_id]);
$today_visits = $stmt->fetchAll();
?>

<div class="attendance-container">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div>
                <h1 class="page-title">
                    <i class="bi bi-clock-history"></i>
                    Attendance History
                </h1>
                <p class="page-subtitle">Track your gym visits and attendance records</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" data-section="scanqr">
                    <i class="bi bi-qr-code-scan"></i> Scan QR
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-purple">
                    <i class="bi bi-calendar-check stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Total Days</div>
                        <div class="stat-value"><?php echo $stats['total_days']; ?></div>
                        <div class="stat-subtitle">Unique visit days</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-green">
                    <i class="bi bi-box-arrow-in-right stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Check-ins</div>
                        <div class="stat-value"><?php echo $stats['total_checkins']; ?></div>
                        <div class="stat-subtitle">Total entries</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-blue">
                    <i class="bi bi-box-arrow-right stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Check-outs</div>
                        <div class="stat-value"><?php echo $stats['total_checkouts']; ?></div>
                        <div class="stat-subtitle">Total exits</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-orange">
                    <i class="bi bi-fire stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Current Streak</div>
                        <div class="stat-value"><?php echo $current_streak; ?></div>
                        <div class="stat-subtitle">Consecutive days</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Activity & Monthly Summary -->
        <div class="row g-4 mb-4">
            <!-- Today's Activity -->
            <div class="col-12 col-lg-6">
                <div class="attendance-card">
                    <div class="attendance-card-header">
                        <h4><i class="bi bi-calendar-day"></i> Today's Activity</h4>
                        <span class="badge bg-primary"><?php echo date('F d, Y'); ?></span>
                    </div>
                    <div class="attendance-card-body">
                        <?php if (count($today_visits) > 0): ?>
                            <div class="today-timeline">
                                <?php foreach ($today_visits as $visit): ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon <?php echo $visit['check_type'] === 'checkin' ? 'icon-checkin' : 'icon-checkout'; ?>">
                                        <i class="bi bi-<?php echo $visit['check_type'] === 'checkin' ? 'box-arrow-in-right' : 'box-arrow-right'; ?>"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <div class="timeline-type">
                                            <?php echo ucfirst($visit['check_type']); ?>
                                        </div>
                                        <div class="timeline-time">
                                            <?php echo date('h:i A', strtotime($visit['scan_time'])); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-today">
                                <i class="bi bi-calendar-x"></i>
                                <p>No visits recorded today</p>
                                <button class="btn btn-primary btn-sm mt-2" data-section="scanqr">
                                    <i class="bi bi-qr-code-scan"></i> Check In Now
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- This Month Summary -->
            <div class="col-12 col-lg-6">
                <div class="attendance-card">
                    <div class="attendance-card-header">
                        <h4><i class="bi bi-calendar-month"></i> This Month</h4>
                        <span class="badge bg-success"><?php echo date('F Y'); ?></span>
                    </div>
                    <div class="attendance-card-body">
                        <div class="month-summary">
                            <div class="summary-item">
                                <div class="summary-icon">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <div class="summary-info">
                                    <div class="summary-value"><?php echo $month_stats['month_days']; ?></div>
                                    <div class="summary-label">Days Visited</div>
                                </div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-icon">
                                    <i class="bi bi-graph-up"></i>
                                </div>
                                <div class="summary-info">
                                    <div class="summary-value"><?php echo $month_stats['month_checkins']; ?></div>
                                    <div class="summary-label">Total Check-ins</div>
                                </div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-icon">
                                    <i class="bi bi-trophy"></i>
                                </div>
                                <div class="summary-info">
                                    <div class="summary-value"><?php echo $current_streak; ?></div>
                                    <div class="summary-label">Day Streak</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Progress bar -->
                        <div class="month-progress mt-3">
                            <div class="progress-label-row">
                                <span>Monthly Goal Progress</span>
                                <span><?php echo min(100, ($month_stats['month_days'] / 20) * 100); ?>%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: <?php echo min(100, ($month_stats['month_days'] / 20) * 100); ?>%"></div>
                            </div>
                            <small class="text-muted">Goal: Visit 20 days per month</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="row g-4">
            <div class="col-12">
                <div class="attendance-card">
                    <div class="attendance-card-header">
                        <h4><i class="bi bi-list-ul"></i> Attendance Records</h4>
                        <div class="header-filters">
                            <select class="form-select form-select-sm" id="filterMonth">
                                <?php
                                $current = new DateTime();
                                for ($i = 0; $i < 6; $i++) {
                                    $value = $current->format('Y-m');
                                    $label = $current->format('F Y');
                                    $selected = ($value === $filter_month) ? 'selected' : '';
                                    echo "<option value='$value' $selected>$label</option>";
                                    $current->modify('-1 month');
                                }
                                ?>
                            </select>
                            <select class="form-select form-select-sm ms-2" id="filterType">
                                <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Types</option>
                                <option value="checkin" <?php echo $filter_type === 'checkin' ? 'selected' : ''; ?>>Check-in Only</option>
                                <option value="checkout" <?php echo $filter_type === 'checkout' ? 'selected' : ''; ?>>Check-out Only</option>
                            </select>
                            <button class="btn btn-sm btn-export ms-2" onclick="exportAttendance()">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="attendance-card-body p-0">
                        <?php if (count($attendance_records) > 0): ?>
                        <div class="table-responsive">
                            <table class="table attendance-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Time</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $grouped = [];
                                    foreach ($attendance_records as $record) {
                                        $date = date('Y-m-d', strtotime($record['scan_time']));
                                        if (!isset($grouped[$date])) {
                                            $grouped[$date] = [];
                                        }
                                        $grouped[$date][] = $record;
                                    }
                                    
                                    foreach ($grouped as $date => $records):
                                        $checkin = null;
                                        $checkout = null;
                                        
                                        foreach ($records as $r) {
                                            if ($r['check_type'] === 'checkin') $checkin = $r;
                                            if ($r['check_type'] === 'checkout') $checkout = $r;
                                        }
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo date('M d, Y', strtotime($date)); ?></td>
                                        <td>
                                            <?php if ($checkin): ?>
                                                <span class="type-badge badge-checkin">
                                                    <i class="bi bi-box-arrow-in-right"></i> Check-in
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($checkout): ?>
                                                <span class="type-badge badge-checkout">
                                                    <i class="bi bi-box-arrow-right"></i> Check-out
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($checkin): ?>
                                                <div class="time-entry">
                                                    <small class="text-muted">In:</small>
                                                    <span><?php echo date('h:i A', strtotime($checkin['scan_time'])); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($checkout): ?>
                                                <div class="time-entry">
                                                    <small class="text-muted">Out:</small>
                                                    <span><?php echo date('h:i A', strtotime($checkout['scan_time'])); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($checkin && $checkout):
                                                $in = new DateTime($checkin['scan_time']);
                                                $out = new DateTime($checkout['scan_time']);
                                                $duration = $in->diff($out);
                                                $hours = $duration->h;
                                                $minutes = $duration->i;
                                            ?>
                                                <span class="duration-badge">
                                                    <i class="bi bi-clock"></i>
                                                    <?php echo $hours > 0 ? $hours . 'h ' : ''; ?><?php echo $minutes; ?>m
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($checkin && $checkout): ?>
                                                <span class="badge bg-success">Complete</span>
                                            <?php elseif ($checkin): ?>
                                                <span class="badge bg-warning">In Progress</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Incomplete</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h4>No Attendance Records</h4>
                            <p>No attendance records found for the selected period</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>