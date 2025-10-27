<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$memberId = $_GET['id'] ?? null;

if (!$memberId) {
    echo json_encode(['success' => false, 'message' => 'Member ID required']);
    exit;
}

try {
    // Get member details
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.full_name,
            u.phone,
            u.address,
            u.status,
            u.created_at,
            m.id as membership_id,
            m.status as membership_status,
            m.start_date,
            m.end_date,
            mp.name as plan_name,
            mp.duration_days,
            mp.price,
            DATEDIFF(m.end_date, CURDATE()) as days_remaining
        FROM users u
        LEFT JOIN memberships m ON u.id = m.user_id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE u.id = ?
    ");
    $stmt->execute([$memberId]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }
    
    // Get payment history
    $stmt = $conn->prepare("
        SELECT 
            p.id,
            p.amount,
            p.payment_date,
            p.status
        FROM payments p
        WHERE p.user_id = ?
        ORDER BY p.payment_date DESC
    ");
    $stmt->execute([$memberId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare membership data
    $membership = null;
    if ($member['membership_id']) {
        $membership = [
            'id' => $member['membership_id'],
            'status' => $member['membership_status'],
            'plan_name' => $member['plan_name'],
            'duration_days' => $member['duration_days'],
            'price' => $member['price'],
            'start_date' => $member['start_date'],
            'end_date' => $member['end_date'],
            'days_remaining' => $member['days_remaining']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'member' => [
            'id' => $member['id'],
            'username' => $member['username'],
            'email' => $member['email'],
            'full_name' => $member['full_name'],
            'phone' => $member['phone'],
            'address' => $member['address'],
            'status' => $member['status'],
            'created_at' => $member['created_at'],
            'membership' => $membership,
            'payments' => $payments
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}