<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$plan_id = $_POST['plan_id'] ?? null;

if (!$plan_id) {
    echo json_encode(['success' => false, 'message' => 'Plan ID is required']);
    exit;
}

try {
    // Check if user already has an active or pending membership
    $stmt = $conn->prepare("
        SELECT id FROM memberships 
        WHERE user_id = ? AND (status = 'active' OR status = 'pending')
    ");
    $stmt->execute([$user_id]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You already have an active or pending membership. Please wait for it to expire or contact admin.']);
        exit;
    }

    // Get plan details
    $stmt = $conn->prepare("SELECT * FROM membership_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        echo json_encode(['success' => false, 'message' => 'Invalid plan selected']);
        exit;
    }

    // Calculate start and end dates
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+{$plan['duration_days']} days"));

    // Create membership (pending status)
    $stmt = $conn->prepare("
        INSERT INTO memberships (user_id, plan_id, start_date, end_date, status, payment_status, created_at)
        VALUES (?, ?, ?, ?, 'pending', 'pending', NOW())
    ");
    $stmt->execute([$user_id, $plan_id, $start_date, $end_date]);
    $membership_id = $conn->lastInsertId();

    // Create payment record (pending)
    $stmt = $conn->prepare("
        INSERT INTO payments (user_id, membership_id, amount, status, created_at)
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$user_id, $membership_id, $plan['price']]);

    echo json_encode([
        'success' => true, 
        'message' => 'Membership plan selected successfully! Please visit the gym counter to complete payment.',
        'membership_id' => $membership_id
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>