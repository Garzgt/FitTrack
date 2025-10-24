<?php
require_once '../../config/db.php';

// Fetch stats
$activeMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'")->fetchColumn();
$expiredMemberships = $conn->query("SELECT COUNT(*) FROM memberships WHERE status='expired'")->fetchColumn();
$pendingPayments = $conn->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();
$todaysAttendance = $conn->query("SELECT COUNT(*) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();

// Fetch recent attendance (last 5)
$recentAttendance = $conn->query("
    SELECT u.full_name, a.check_type, TIME_FORMAT(a.scan_time, '%h:%i %p') as time
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    WHERE DATE(a.scan_time) = CURDATE()
    ORDER BY a.scan_time DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent payments (last 5)
$recentPayments = $conn->query("
    SELECT u.full_name, p.amount, DATE(p.payment_date) as date, p.status
    FROM payments p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.payment_date DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Attendance trend (last 7 days)
$trend = $conn->query("
    SELECT DATE(scan_time) as day, COUNT(*) as count
    FROM attendance
    WHERE scan_time >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY day
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);

$trendData = [];
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $days[] = date('D', strtotime($date));
    $found = false;
    foreach ($trend as $row) {
        if ($row['day'] == $date) {
            $trendData[] = (int)$row['count'];
            $found = true;
            break;
        }
    }
    if (!$found) $trendData[] = 0;
}
?>
<link rel="stylesheet" href="section/style/dashboard.css">
<div class="dashboard-container  px-4 px-md-5">
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-label">Active Members</div>
                <div class="stat-value"><?= $activeMembers ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-label">Today's Attendance</div>
                <div class="stat-value"><?= $todaysAttendance ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-yellow">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-label">Pending Payments</div>
                <div class="stat-value"><?= $pendingPayments ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-red">
                <div class="stat-icon"><i class="bi bi-person-x"></i></div>
                <div class="stat-label">Expired Memberships</div>
                <div class="stat-value"><?= $expiredMemberships ?></div>
            </div>
        </div>
    </div>
   <div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="dashboard-panel h-100">
                <div class="panel-title">Recent Attendance</div>
                <table class="table table-dark table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Type</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttendance as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= ucfirst($row['check_type']) ?></td>
                            <td><?= $row['time'] ?></td>
                        </tr>
                        <?php endforeach; if (empty($recentAttendance)): ?>
                        <tr><td colspan="3" class="text-center text-muted">No attendance today.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-12 col-md-6">
        <div class="dashboard-panel h-100">
                <div class="panel-title">Recent Payments</div>
                <table class="table table-dark table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPayments as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td>₱<?= number_format($row['amount'], 2) ?></td>
                            <td><?= $row['date'] ?></td>
                            <td><?= ucfirst($row['status']) ?></td>
                        </tr>
                        <?php endforeach; if (empty($recentPayments)): ?>
                        <tr><td colspan="4" class="text-center text-muted">No recent payments.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-12">
            <div class="dashboard-panel">
                <div class="panel-title">Attendance Trend</div>
                <canvas id="attendanceTrendChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>
<div id="trend-data" data-values='<?= json_encode($trendData) ?>' data-labels='<?= json_encode($days) ?>'></div>