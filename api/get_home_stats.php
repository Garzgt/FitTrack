<?php
header('Content-Type: application/json');
require_once '../config/db.php';

try {
    // Fetch real-time statistics
    $stats = [
        'totalMembers' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn(),
        'activeMembers' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'")->fetchColumn(),
        'totalPlans' => $conn->query("SELECT COUNT(*) FROM membership_plans")->fetchColumn(),
        'todayAttendance' => $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn(),
        'weeklyCheckIns' => $conn->query("SELECT COUNT(*) FROM attendance WHERE scan_time >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND check_type = 'checkin'")->fetchColumn(),
        'monthlyRevenue' => $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'confirmed' AND MONTH(payment_date) = MONTH(CURRENT_DATE())")->fetchColumn(),
        'pendingPayments' => $conn->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn(),
        'expiringMemberships' => $conn->query("SELECT COUNT(*) FROM memberships WHERE status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn()
    ];

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    error_log("Error in get_home_stats.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch statistics',
        'message' => $e->getMessage()
    ]);
}
?>