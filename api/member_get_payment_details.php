<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$payment_id = $_GET['payment_id'] ?? null;

if (!$payment_id) {
    echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT p.*, 
               m.start_date, 
               m.end_date,
               mp.name as plan_name,
               mp.duration_days,
               u.full_name as confirmed_by_name
        FROM payments p
        JOIN memberships m ON p.membership_id = m.id
        JOIN membership_plans mp ON m.plan_id = mp.id
        LEFT JOIN users u ON p.confirmed_by = u.id
        WHERE p.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$payment_id, $user_id]);
    $payment = $stmt->fetch();

    if ($payment) {
        echo json_encode(['success' => true, 'payment' => $payment]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>