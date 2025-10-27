<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$planId = $_GET['id'] ?? null;

if (!$planId) {
    echo json_encode(['success' => false, 'message' => 'Plan ID required']);
    exit;
}

try {
    // Get plan details
    $stmt = $conn->prepare("
        SELECT 
            mp.*,
            COUNT(DISTINCT m.user_id) as total_members,
            COUNT(DISTINCT CASE WHEN m.status = 'active' THEN m.user_id END) as active_members,
            COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0) as total_revenue
        FROM membership_plans mp
        LEFT JOIN memberships m ON mp.id = m.plan_id
        LEFT JOIN payments p ON m.id = p.membership_id
        WHERE mp.id = ?
        GROUP BY mp.id
    ");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        echo json_encode(['success' => false, 'message' => 'Plan not found']);
        exit;
    }
    
    // Get members with this plan
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.full_name,
            u.email,
            u.status,
            m.status as membership_status
        FROM users u
        INNER JOIN memberships m ON u.id = m.user_id
        WHERE m.plan_id = ?
        ORDER BY u.full_name ASC
    ");
    $stmt->execute([$planId]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'plan' => array_merge($plan, ['members' => $members])
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}