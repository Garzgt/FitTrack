<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

// Include database connection
$db_path = dirname(__DIR__) . '/config/db.php';
if (!file_exists($db_path)) {
    die(json_encode(['success' => false, 'error' => 'Database config not found']));
}
require_once $db_path;

try {
    // Check connection
    if (!isset($conn)) {
        throw new Exception("Database connection not found");
    }
    
    // Fetch statistics
    $stats = array();
    
    // Total Members
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'member'");
    $stats['totalMembers'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Active Members
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'member' AND status = 'active'");
    $stats['activeMembers'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total Plans
    $stmt = $conn->query("SELECT COUNT(*) as count FROM membership_plans");
    $stats['totalPlans'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Today's Attendance
    $stmt = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM attendance WHERE DATE(scan_time) = CURDATE()");
    $stats['todayAttendance'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Additional stats
    $stmt = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE scan_time >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND check_type = 'checkin'");
    $stats['weeklyCheckIns'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'confirmed' AND MONTH(payment_date) = MONTH(CURRENT_DATE())");
    $stats['monthlyRevenue'] = (float)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Send success response
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    // Error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch statistics',
        'message' => $e->getMessage()
    ]);
}
?>