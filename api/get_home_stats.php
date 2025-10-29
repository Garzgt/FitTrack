<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

try {
    // Get comprehensive stats
    $stats = [
        'totalMembers' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn(),
        'activeMembers' => $conn->query("SELECT COUNT(*) FROM memberships WHERE status = 'active'")->fetchColumn(),
        'todayAttendance' => $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn(),
        'totalPlans' => $conn->query("SELECT COUNT(*) FROM membership_plans")->fetchColumn(),
        'totalRevenue' => $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'confirmed'")->fetchColumn(),
        'thisMonthJoiners' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn()
    ];
    
    // Recent members
    $recentMembers = $conn->query("
        SELECT u.full_name, u.created_at, mp.name as plan_name
        FROM users u
        LEFT JOIN memberships m ON u.id = m.user_id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE u.role = 'member'
        ORDER BY u.created_at DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'recentMembers' => $recentMembers
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}