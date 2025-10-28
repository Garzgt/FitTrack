<?php
require_once '../../config/db.php';

error_log("=== REPORTS PAGE LOADED ===");

try {
    // Get date range from query params or default to this month
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');

    // ATTENDANCE REPORTS
    $attendanceStatsQuery = "
        SELECT 
            COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN id END) as total_checkins,
            COUNT(DISTINCT CASE WHEN check_type = 'checkout' THEN id END) as total_checkouts,
            COUNT(DISTINCT user_id) as unique_members,
            COUNT(DISTINCT DATE(scan_time)) as active_days
        FROM attendance
        WHERE DATE(scan_time) BETWEEN :start_date AND :end_date
    ";

    $stmt = $conn->prepare($attendanceStatsQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // MEMBERSHIP REPORTS
    $membershipStatsQuery = "
        SELECT 
            COUNT(*) as total_members,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_members,
            COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_members,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_members
        FROM users
        WHERE role = 'member'
    ";

    $membershipStats = $conn->query($membershipStatsQuery)->fetch(PDO::FETCH_ASSOC);

    // REVENUE REPORTS
    $revenueStatsQuery = "
        SELECT 
            COALESCE(SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END), 0) as total_revenue,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_revenue,
            COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_payments,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_payments
        FROM payments
        WHERE DATE(payment_date) BETWEEN :start_date AND :end_date
    ";

    $stmt = $conn->prepare($revenueStatsQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $revenueStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // DAILY ATTENDANCE TREND
    $dailyTrendQuery = "
        SELECT 
            DATE(scan_time) as date,
            COUNT(DISTINCT CASE WHEN check_type = 'checkin' THEN user_id END) as checkins
        FROM attendance
        WHERE DATE(scan_time) BETWEEN :start_date AND :end_date
        GROUP BY DATE(scan_time)
        ORDER BY date ASC
    ";

    $stmt = $conn->prepare($dailyTrendQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $dailyTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // REVENUE TREND
    $revenueTrendQuery = "
        SELECT 
            DATE(payment_date) as date,
            SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END) as revenue
        FROM payments
        WHERE DATE(payment_date) BETWEEN :start_date AND :end_date
        GROUP BY DATE(payment_date)
        ORDER BY date ASC
    ";

    $stmt = $conn->prepare($revenueTrendQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $revenueTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // TOP MEMBERS BY ATTENDANCE
    $topMembersQuery = "
        SELECT 
            u.full_name,
            COUNT(*) as visit_count,
            MAX(DATE(a.scan_time)) as last_visit
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE a.check_type = 'checkin'
        AND DATE(a.scan_time) BETWEEN :start_date AND :end_date
        GROUP BY u.id, u.full_name
        ORDER BY visit_count DESC
        LIMIT 10
    ";

    $stmt = $conn->prepare($topMembersQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $topMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // MEMBERSHIP PLAN DISTRIBUTION
    $planDistributionQuery = "
        SELECT 
            mp.name as plan_name,
            COUNT(m.id) as member_count,
            SUM(mp.price) as total_value
        FROM membership_plans mp
        LEFT JOIN memberships m ON mp.id = m.plan_id AND m.status = 'active'
        GROUP BY mp.id, mp.name
        ORDER BY member_count DESC
    ";

    $planDistribution = $conn->query($planDistributionQuery)->fetchAll(PDO::FETCH_ASSOC);

    // PEAK HOURS ANALYSIS
    $peakHoursQuery = "
        SELECT 
            HOUR(scan_time) as hour,
            COUNT(*) as visits
        FROM attendance
        WHERE check_type = 'checkin'
        AND DATE(scan_time) BETWEEN :start_date AND :end_date
        GROUP BY HOUR(scan_time)
        ORDER BY hour ASC
    ";

    $stmt = $conn->prepare($peakHoursQuery);
    $stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
    $peakHours = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("✅ Reports generated successfully");
} catch (Exception $e) {
    error_log("❌ ERROR in reports.php: " . $e->getMessage());
    $attendanceStats = ['total_checkins' => 0, 'total_checkouts' => 0, 'unique_members' => 0, 'active_days' => 0];
    $membershipStats = ['total_members' => 0, 'active_members' => 0, 'inactive_members' => 0, 'pending_members' => 0];
    $revenueStats = ['total_revenue' => 0, 'pending_revenue' => 0, 'confirmed_payments' => 0, 'pending_payments' => 0];
    $dailyTrend = [];
    $revenueTrend = [];
    $topMembers = [];
    $planDistribution = [];
    $peakHours = [];
}
?>
<link rel="stylesheet" href="section/style/reports.css">

<!-- Hidden data for charts -->
<div id="reports-chart-data"
    data-attendance-labels='<?= json_encode(array_column($dailyTrend, 'date')) ?>'
    data-attendance-values='<?= json_encode(array_column($dailyTrend, 'checkins')) ?>'
    data-revenue-labels='<?= json_encode(array_column($revenueTrend, 'date')) ?>'
    data-revenue-values='<?= json_encode(array_column($revenueTrend, 'revenue')) ?>'
    data-peak-hours='<?= json_encode($peakHours) ?>'
    data-plan-distribution='<?= json_encode($planDistribution) ?>'
    style="display:none;">
</div>

<div class="reports-container px-4 px-md-5">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="reports-header">
                <div class="header-content">
                    <h2 class="header-title">
                        <i class="bi bi-file-earmark-bar-graph me-2"></i>
                        Reports & Analytics
                    </h2>
                    <p class="header-subtitle">Comprehensive insights and data analysis</p>
                </div>
                <div class="header-actions">
                    <div class="date-range-picker">
                        <label>From:</label>
                        <input type="date" id="reportStartDate" class="form-control" value="<?= $startDate ?>">
                        <label>To:</label>
                        <input type="date" id="reportEndDate" class="form-control" value="<?= $endDate ?>">
                        <button class="btn btn-apply" onclick="applyDateFilter()">
                            <i class="bi bi-check-circle"></i> Apply
                        </button>
                    </div>
                    <button class="btn btn-print" onclick="printReport()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="summary-card card-blue">
                    <div class="card-icon"><i class="bi bi-calendar-check"></i></div>
                    <div class="card-content">
                        <h6 class="card-label">Total Check-ins</h6>
                        <h3 class="card-value"><?= number_format($attendanceStats['total_checkins']) ?></h3>
                        <p class="card-info">In selected period</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="summary-card card-green">
                    <div class="card-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="card-content">
                        <h6 class="card-label">Total Revenue</h6>
                        <h3 class="card-value">₱<?= number_format($revenueStats['total_revenue'], 2) ?></h3>
                        <p class="card-info">Confirmed payments</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="summary-card card-purple">
                    <div class="card-icon"><i class="bi bi-people"></i></div>
                    <div class="card-content">
                        <h6 class="card-label">Active Members</h6>
                        <h3 class="card-value"><?= number_format($membershipStats['active_members']) ?></h3>
                        <p class="card-info">Current active</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="summary-card card-orange">
                    <div class="card-icon"><i class="bi bi-graph-up"></i></div>
                    <div class="card-content">
                        <h6 class="card-label">Avg Daily Visits</h6>
                        <h3 class="card-value">
                            <?= $attendanceStats['active_days'] > 0 ? round($attendanceStats['total_checkins'] / $attendanceStats['active_days']) : 0 ?>
                        </h3>
                        <p class="card-info">Per active day</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="row g-3 mb-4">
            <!-- Attendance Trend Chart -->
            <div class="col-12 col-lg-8">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-graph-up-arrow me-2"></i>Attendance Trend
                        </h5>
                        <div class="panel-actions">
                            <button class="btn-icon" onclick="downloadChart('attendanceChart', 'attendance-trend')">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="attendanceChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Peak Hours Chart -->
            <div class="col-12 col-lg-4">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-clock-history me-2"></i>Peak Hours
                        </h5>
                        <div class="panel-actions">
                            <button class="btn-icon" onclick="downloadChart('peakHoursChart', 'peak-hours')">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="peakHoursChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue & Plan Distribution -->
        <div class="row g-3 mb-4">
            <!-- Revenue Trend Chart -->
            <div class="col-12 col-lg-8">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-currency-dollar me-2"></i>Revenue Trend
                        </h5>
                        <div class="panel-actions">
                            <button class="btn-icon" onclick="downloadChart('revenueChart', 'revenue-trend')">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Plan Distribution Chart -->
            <div class="col-12 col-lg-4">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-pie-chart me-2"></i>Plan Distribution
                        </h5>
                        <div class="panel-actions">
                            <button class="btn-icon" onclick="downloadChart('planChart', 'plan-distribution')">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="planChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Members Table -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-6">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-trophy me-2"></i>Top 10 Most Active Members
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($topMembers)): ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p>No member data available</p>
                            </div>
                        <?php else: ?>
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Member Name</th>
                                        <th>Visits</th>
                                        <th>Last Visit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topMembers as $index => $member): ?>
                                        <tr>
                                            <td>
                                                <span class="rank-badge rank-<?= $index + 1 ?>">
                                                    <?= $index + 1 ?>
                                                </span>
                                            </td>
                                            <td class="member-name"><?= htmlspecialchars($member['full_name']) ?></td>
                                            <td><strong><?= $member['visit_count'] ?></strong> visits</td>
                                            <td><?= date('M d, Y', strtotime($member['last_visit'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Membership Summary -->
            <div class="col-12 col-lg-6">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-card-checklist me-2"></i>Membership Summary
                        </h5>
                    </div>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div class="summary-icon bg-success">
                                <i class="bi bi-check-circle"></i>
                            </div>
                            <div class="summary-details">
                                <h4><?= $membershipStats['active_members'] ?></h4>
                                <p>Active Members</p>
                            </div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-icon bg-secondary">
                                <i class="bi bi-x-circle"></i>
                            </div>
                            <div class="summary-details">
                                <h4><?= $membershipStats['inactive_members'] ?></h4>
                                <p>Inactive Members</p>
                            </div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-icon bg-warning">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <div class="summary-details">
                                <h4><?= $membershipStats['pending_members'] ?></h4>
                                <p>Pending Members</p>
                            </div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-icon bg-primary">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div class="summary-details">
                                <h4><?= $membershipStats['total_members'] ?></h4>
                                <p>Total Members</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Revenue Summary -->
                <div class="report-panel mt-3">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-wallet2 me-2"></i>Revenue Summary
                        </h5>
                    </div>
                    <div class="revenue-summary">
                        <div class="revenue-item">
                            <div class="revenue-label">Total Revenue</div>
                            <div class="revenue-value text-success">
                                ₱<?= number_format($revenueStats['total_revenue'], 2) ?>
                            </div>
                        </div>
                        <div class="revenue-item">
                            <div class="revenue-label">Pending Revenue</div>
                            <div class="revenue-value text-warning">
                                ₱<?= number_format($revenueStats['pending_revenue'], 2) ?>
                            </div>
                        </div>
                        <div class="revenue-divider"></div>
                        <div class="revenue-item">
                            <div class="revenue-label">Confirmed Payments</div>
                            <div class="revenue-count"><?= $revenueStats['confirmed_payments'] ?> payments</div>
                        </div>
                        <div class="revenue-item">
                            <div class="revenue-label">Pending Payments</div>
                            <div class="revenue-count"><?= $revenueStats['pending_payments'] ?> payments</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Plan Distribution Table -->
        <div class="row g-3">
            <div class="col-12">
                <div class="report-panel">
                    <div class="panel-header">
                        <h5 class="panel-title">
                            <i class="bi bi-bar-chart me-2"></i>Membership Plan Analysis
                        </h5>
                        <div class="panel-actions">
                            <button class="btn btn-export-small" onclick="exportTable('planAnalysisTable', 'plan-analysis')">
                                <i class="bi bi-download"></i> Export CSV
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($planDistribution)): ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p>No plan data available</p>
                            </div>
                        <?php else: ?>
                            <table class="report-table" id="planAnalysisTable">
                                <thead>
                                    <tr>
                                        <th>Plan Name</th>
                                        <th>Active Members</th>
                                        <th>Total Value</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $totalMembers = array_sum(array_column($planDistribution, 'member_count'));
                                    foreach ($planDistribution as $plan):
                                        $percentage = $totalMembers > 0 ? ($plan['member_count'] / $totalMembers) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td class="plan-name"><?= htmlspecialchars($plan['plan_name']) ?></td>
                                            <td><strong><?= $plan['member_count'] ?></strong> members</td>
                                            <td>₱<?= number_format($plan['total_value'], 2) ?></td>
                                            <td>
                                                <div class="percentage-bar">
                                                    <div class="percentage-fill" style="width: <?= $percentage ?>%"></div>
                                                    <span class="percentage-text"><?= round($percentage, 1) ?>%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize reports page
        if (typeof window.initReportsPage === 'function') {
            window.initReportsPage();
        }
    </script>