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
    // ✅ FIXED: Only check for active or pending (allow expired members to renew)
    $stmt = $conn->prepare("
        SELECT id, status FROM memberships 
        WHERE user_id = ? AND (status = 'active' OR status = 'pending')
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['status'] === 'active') {
            echo json_encode(['success' => false, 'message' => 'You already have an active membership. Please wait for it to expire before renewing.']);
            exit;
        }
        if ($existing['status'] === 'pending') {
            echo json_encode(['success' => false, 'message' => 'You have a pending membership. Please complete the payment at the counter or cancel it first.']);
            exit;
        }
    }

    // Get plan details
    $stmt = $conn->prepare("SELECT * FROM membership_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        echo json_encode(['success' => false, 'message' => 'Invalid plan selected']);
        exit;
    }

    // ✅ For renewals, start date should be from today
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+{$plan['duration_days']} days"));

    // Create NEW membership record (this is correct for tracking history)
    $stmt = $conn->prepare("
        INSERT INTO memberships (user_id, plan_id, start_date, end_date, status, payment_status, created_at)
        VALUES (?, ?, ?, ?, 'pending', 'pending', NOW())
    ");
    $stmt->execute([$user_id, $plan_id, $start_date, $end_date]);
    $membership_id = $conn->lastInsertId();

    // Create NEW payment record (this is correct for tracking history)
    $stmt = $conn->prepare("
        INSERT INTO payments (user_id, membership_id, amount, status, created_at)
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$user_id, $membership_id, $plan['price']]);
    $payment_id = $conn->lastInsertId();

    echo json_encode([
        'success' => true, 
        'message' => 'Membership plan selected successfully! Please visit the gym counter to complete payment.',
        'membership_id' => $membership_id,
        'payment_id' => $payment_id,
        'is_renewal' => $existing !== false
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>