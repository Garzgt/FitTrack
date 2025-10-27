<?php
require_once '../../config/db.php';

error_log("=== DASHBOARD PAGE LOADED ===");

try {
    // === MAIN STATISTICS ===
    $activeMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'")->fetchColumn();
    $totalMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role='member'")->fetchColumn();
    $pendingMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role='member' AND status='pending'")->fetchColumn();
    
    $todaysAttendance = $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();
    $totalCheckIns = $conn->query("SELECT COUNT(*) FROM attendance WHERE check_type='checkin' AND DATE(scan_time) = CURDATE()")->fetchColumn();
    
    $pendingPayments = $conn->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();
    $pendingPaymentsAmount = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='pending'")->fetchColumn();
    
    $expiredMemberships = $conn->query("SELECT COUNT(*) FROM memberships WHERE status='expired'")->fetchColumn();
    $expiringIn7Days = $conn->query("SELECT COUNT(*) FROM memberships WHERE status='active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    
    // === REVENUE STATISTICS ===
    $todaysRevenue = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='confirmed' AND DATE(payment_date) = CURDATE()")->fetchColumn();
    $monthlyRevenue = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='confirmed' AND MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")->fetchColumn();
    $totalRevenue = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='confirmed'")->fetchColumn();
    
    // === RECENT ATTENDANCE (Last 10) ===
    $recentAttendance = $conn->query("
        SELECT 
            u.full_name, 
            a.check_type, 
            TIME_FORMAT(a.scan_time, '%h:%i %p') as time,
            a.scan_time
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE DATE(a.scan_time) = CURDATE()
        ORDER BY a.scan_time DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === RECENT PAYMENTS (Last 8) ===
    $recentPayments = $conn->query("
        SELECT 
            u.full_name, 
            p.amount, 
            DATE_FORMAT(p.payment_date, '%b %d, %Y') as date, 
            p.status,
            mp.name as plan_name
        FROM payments p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN memberships m ON p.membership_id = m.id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        ORDER BY p.payment_date DESC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === ATTENDANCE TREND (Last 14 days) ===
    $trendData = [];
    $trendLabels = [];
    for ($i = 13; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $trendLabels[] = date('D', strtotime($date));
        
        $count = $conn->query("
            SELECT COUNT(DISTINCT user_id) 
            FROM attendance 
            WHERE DATE(scan_time) = '$date'
        ")->fetchColumn();
        
        $trendData[] = (int)$count;
    }

    // === MEMBERSHIP STATUS BREAKDOWN ===
    $membershipBreakdown = $conn->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM memberships
        GROUP BY status
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $statusData = ['active' => 0, 'pending' => 0, 'expired' => 0];
    foreach ($membershipBreakdown as $row) {
        $statusData[$row['status']] = (int)$row['count'];
    }

    // === REVENUE TREND (Last 12 months) ===
    $revenueData = [];
    $revenueLabels = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $revenueLabels[] = date('M', strtotime($month));
        
        $revenue = $conn->query("
            SELECT COALESCE(SUM(amount), 0) 
            FROM payments 
            WHERE status='confirmed' 
            AND DATE_FORMAT(payment_date, '%Y-%m') = '$month'
        ")->fetchColumn();
        
        $revenueData[] = (float)$revenue;
    }

    // === TOP MEMBERS (Most Active) ===
    $topMembers = $conn->query("
        SELECT 
            u.full_name,
            COUNT(*) as visit_count,
            MAX(a.scan_time) as last_visit
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE a.check_type = 'checkin'
        AND a.scan_time >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY u.id
        ORDER BY visit_count DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === MEMBERSHIP PLANS DISTRIBUTION ===
    $planDistribution = $conn->query("
        SELECT 
            mp.name,
            COUNT(m.id) as count,
            mp.price
        FROM membership_plans mp
        LEFT JOIN memberships m ON mp.id = m.plan_id AND m.status = 'active'
        GROUP BY mp.id
        ORDER BY count DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // === ALERTS & NOTIFICATIONS ===
    $alerts = [];
    
    if ($expiringIn7Days > 0) {
        $alerts[] = [
            'type' => 'warning',
            'icon' => 'exclamation-triangle',
            'message' => "$expiringIn7Days membership(s) expiring within 7 days"
        ];
    }
    
    if ($pendingPayments > 0) {
        $alerts[] = [
            'type' => 'info',
            'icon' => 'cash-stack',
            'message' => "$pendingPayments pending payment(s) awaiting confirmation"
        ];
    }
    
    if ($expiredMemberships > 0) {
        $alerts[] = [
            'type' => 'danger',
            'icon' => 'person-x',
            'message' => "$expiredMemberships expired membership(s) need renewal"
        ];
    }

    error_log("✅ Dashboard stats loaded successfully");

} catch (Exception $e) {
    error_log("❌ ERROR in dashboard.php: " . $e->getMessage());
    // Initialize empty values on error
    $activeMembers = $totalMembers = $pendingMembers = 0;
    $todaysAttendance = $totalCheckIns = 0;
    $pendingPayments = $pendingPaymentsAmount = 0;
    $expiredMemberships = $expiringIn7Days = 0;
    $todaysRevenue = $monthlyRevenue = $totalRevenue = 0;
    $recentAttendance = $recentPayments = $topMembers = $planDistribution = [];
    $trendData = $trendLabels = $revenueData = $revenueLabels = [];
    $statusData = ['active' => 0, 'pending' => 0, 'expired' => 0];
    $alerts = [];
}
?>
<link rel="stylesheet" href="section/style/dashboard.css">

<div class="dashboard-container px-4 px-md-5">
    
    <!-- Welcome Section -->
    <div class="welcome-section mb-4">
        <div class="welcome-content">
            <h2 class="welcome-title">
                <i class="bi bi-speedometer2"></i>
                Dashboard Overview
            </h2>
            <p class="welcome-subtitle">Welcome back, Admin! Here's what's happening today.</p>
        </div>
        <div class="welcome-actions">
            <button class="btn-quick-action" onclick="loadAdminSection('members')">
                <i class="bi bi-people"></i> Members
            </button>
            <button class="btn-quick-action" onclick="loadAdminSection('payments')">
                <i class="bi bi-cash-coin"></i> Payments
            </button>
            <button class="btn-refresh-dashboard" onclick="refreshDashboard()">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
    </div>

    <!-- Alerts Section -->
    <?php if (!empty($alerts)): ?>
    <div class="alerts-section mb-4">
        <?php foreach ($alerts as $alert): ?>
        <div class="alert-item alert-<?= $alert['type'] ?>">
            <i class="bi bi-<?= $alert['icon'] ?>"></i>
            <span><?= $alert['message'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Main Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-green" data-stat="members">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Active Members</div>
                    <div class="stat-value" data-value="<?= $activeMembers ?>"><?= $activeMembers ?></div>
                    <div class="stat-subtitle">of <?= $totalMembers ?> total</div>
                </div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?= $totalMembers > 0 ? ($activeMembers / $totalMembers * 100) : 0 ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-blue" data-stat="attendance">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Today's Attendance</div>
                    <div class="stat-value" data-value="<?= $todaysAttendance ?>"><?= $todaysAttendance ?></div>
                    <div class="stat-subtitle"><?= $totalCheckIns ?> check-ins</div>
                </div>
                <div class="stat-trend">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-yellow" data-stat="payments">
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Pending Payments</div>
                    <div class="stat-value" data-value="<?= $pendingPayments ?>"><?= $pendingPayments ?></div>
                    <div class="stat-subtitle">₱<?= number_format($pendingPaymentsAmount, 0) ?></div>
                </div>
                <div class="stat-badge">
                    <i class="bi bi-bell"></i>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-lg-3">
            <div class="stat-card stat-purple" data-stat="revenue">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Today's Revenue</div>
                    <div class="stat-value stat-value-small">₱<?= number_format($todaysRevenue, 0) ?></div>
                    <div class="stat-subtitle">This month: ₱<?= number_format($monthlyRevenue, 0) ?></div>
                </div>
                <div class="stat-trend">
                    <i class="bi bi-arrow-up-right"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="mini-stat-card">
                <div class="mini-stat-icon bg-info">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $pendingMembers ?></div>
                    <div class="mini-stat-label">Pending Members</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat-card">
                <div class="mini-stat-icon bg-danger">
                    <i class="bi bi-person-x"></i>
                </div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $expiredMemberships ?></div>
                    <div class="mini-stat-label">Expired</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat-card">
                <div class="mini-stat-icon bg-warning">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value"><?= $expiringIn7Days ?></div>
                    <div class="mini-stat-label">Expiring Soon</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="mini-stat-card">
                <div class="mini-stat-icon bg-success">
                    <i class="bi bi-trophy"></i>
                </div>
                <div class="mini-stat-info">
                    <div class="mini-stat-value">₱<?= number_format($totalRevenue, 0) ?></div>
                    <div class="mini-stat-label">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-3 mb-4">
        <!-- Attendance Trend Chart -->
        <div class="col-12 col-lg-8">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-graph-up"></i>
                        Attendance Trend (Last 14 Days)
                    </div>
                    <div class="panel-actions">
                        <button class="btn-panel-action" onclick="exportChart('attendance')">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <canvas id="attendanceTrendChart" height="80"></canvas>
                </div>
            </div>
        </div>

        <!-- Membership Status Breakdown -->
        <div class="col-12 col-lg-4">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-pie-chart"></i>
                        Membership Status
                    </div>
                </div>
                <div class="panel-body">
                    <canvas id="membershipStatusChart" height="200"></canvas>
                    <div class="status-legend">
                        <div class="legend-item">
                            <span class="legend-color bg-success"></span>
                            <span class="legend-label">Active</span>
                            <span class="legend-value"><?= $statusData['active'] ?></span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color bg-warning"></span>
                            <span class="legend-label">Pending</span>
                            <span class="legend-value"><?= $statusData['pending'] ?></span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color bg-danger"></span>
                            <span class="legend-label">Expired</span>
                            <span class="legend-value"><?= $statusData['expired'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Trend Chart -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-currency-dollar"></i>
                        Revenue Trend (Last 12 Months)
                    </div>
                    <div class="panel-subtitle">Total: ₱<?= number_format($totalRevenue, 2) ?></div>
                </div>
                <div class="panel-body">
                    <canvas id="revenueTrendChart" height="60"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Section -->
    <div class="row g-3 mb-4">
        <!-- Recent Attendance -->
        <div class="col-12 col-lg-6">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-clock-history"></i>
                        Recent Attendance
                    </div>
                    <button class="btn-view-all" onclick="loadAdminSection('attendance')">
                        View All <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                <div class="panel-body p-0">
                    <?php if (empty($recentAttendance)): ?>
                        <div class="empty-activity">
                            <i class="bi bi-inbox"></i>
                            <p>No attendance today</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recentAttendance as $row): ?>
                            <div class="activity-item">
                                <div class="activity-avatar">
                                    <i class="bi bi-person-circle"></i>
                                </div>
                                <div class="activity-info">
                                    <div class="activity-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                    <div class="activity-meta">
                                        <span class="activity-type type-<?= $row['check_type'] ?>">
                                            <i class="bi bi-<?= $row['check_type'] == 'checkin' ? 'box-arrow-in-right' : 'box-arrow-left' ?>"></i>
                                            <?= ucfirst($row['check_type']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="activity-time"><?= $row['time'] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="col-12 col-lg-6">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-credit-card"></i>
                        Recent Payments
                    </div>
                    <button class="btn-view-all" onclick="loadAdminSection('payments')">
                        View All <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                <div class="panel-body p-0">
                    <?php if (empty($recentPayments)): ?>
                        <div class="empty-activity">
                            <i class="bi bi-inbox"></i>
                            <p>No recent payments</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recentPayments as $row): ?>
                            <div class="activity-item">
                                <div class="activity-avatar">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                                <div class="activity-info">
                                    <div class="activity-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                    <div class="activity-meta">
                                        <span><?= htmlspecialchars($row['plan_name'] ?? 'N/A') ?></span>
                                        <span class="payment-status status-<?= $row['status'] ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="activity-amount">₱<?= number_format($row['amount'], 0) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Section -->
    <div class="row g-3">
        <!-- Top Members -->
        <div class="col-12 col-lg-6">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-trophy-fill"></i>
                        Top Active Members (Last 30 Days)
                    </div>
                </div>
                <div class="panel-body p-0">
                    <?php if (empty($topMembers)): ?>
                        <div class="empty-activity">
                            <i class="bi bi-inbox"></i>
                            <p>No member activity</p>
                        </div>
                    <?php else: ?>
                        <div class="top-members-list">
                            <?php foreach ($topMembers as $index => $member): ?>
                            <div class="top-member-item">
                                <div class="member-rank rank-<?= $index + 1 ?>">
                                    <?php if ($index < 3): ?>
                                        <i class="bi bi-trophy-fill"></i>
                                    <?php else: ?>
                                        #<?= $index + 1 ?>
                                    <?php endif; ?>
                                </div>
                                <div class="member-info">
                                    <div class="member-name"><?= htmlspecialchars($member['full_name']) ?></div>
                                    <div class="member-visits"><?= $member['visit_count'] ?> visits</div>
                                </div>
                                <div class="member-last-visit">
                                    <small><?= date('M d', strtotime($member['last_visit'])) ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Membership Plans Distribution -->
        <div class="col-12 col-lg-6">
            <div class="dashboard-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="bi bi-card-list"></i>
                        Active Plans Distribution
                    </div>
                </div>
                <div class="panel-body p-0">
                    <?php if (empty($planDistribution)): ?>
                        <div class="empty-activity">
                            <i class="bi bi-inbox"></i>
                            <p>No membership plans</p>
                        </div>
                    <?php else: ?>
                        <div class="plans-distribution-list">
                            <?php 
                            $maxCount = max(array_column($planDistribution, 'count')) ?: 1;
                            foreach ($planDistribution as $plan): 
                                $percentage = ($plan['count'] / $maxCount) * 100;
                            ?>
                            <div class="plan-distribution-item">
                                <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
                                <div class="plan-bar">
                                    <div class="plan-bar-fill" style="width: <?= $percentage ?>%"></div>
                                    <span class="plan-count"><?= $plan['count'] ?> members</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Hidden data for charts -->
<div id="chart-data" style="display: none;"
     data-attendance-values='<?= json_encode($trendData) ?>'
     data-attendance-labels='<?= json_encode($trendLabels) ?>'
     data-status-data='<?= json_encode(array_values($statusData)) ?>'
     data-status-labels='<?= json_encode(array_keys($statusData)) ?>'
     data-revenue-values='<?= json_encode($revenueData) ?>'
     data-revenue-labels='<?= json_encode($revenueLabels) ?>'>
</div>

<script>
// Initialize dashboard
if (typeof window.initDashboard === 'function') {
    window.initDashboard();
}
</script>