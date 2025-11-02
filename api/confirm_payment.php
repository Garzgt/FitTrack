<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentId = $_POST['payment_id'] ?? null;
    $userId = $_POST['user_id'] ?? null;
    $membershipId = $_POST['membership_id'] ?? null;
    $adminId = $_SESSION['user_id'];

    if (!$paymentId || !$userId || !$membershipId) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    try {
        // Check if admin user exists
        $adminCheck = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
        $adminCheck->execute([$adminId]);
        if (!$adminCheck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Admin user not found. Please re-login.']);
            exit;
        }

        // Check if payment exists and is pending
        $paymentCheck = $conn->prepare("SELECT status FROM payments WHERE id = ?");
        $paymentCheck->execute([$paymentId]);
        $payment = $paymentCheck->fetch();
        
        if (!$payment) {
            echo json_encode(['success' => false, 'message' => 'Payment not found']);
            exit;
        }
        
        if ($payment['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Payment already processed']);
            exit;
        }

        $conn->beginTransaction();

        // ✅ NEW: Delete old expired memberships for this user (keep only the new one)
        $oldMembershipsStmt = $conn->prepare("
            SELECT id FROM memberships 
            WHERE user_id = ? 
            AND id != ? 
            AND status = 'expired'
        ");
        $oldMembershipsStmt->execute([$userId, $membershipId]);
        $oldMembershipIds = $oldMembershipsStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($oldMembershipIds)) {
            $placeholders = implode(',', array_fill(0, count($oldMembershipIds), '?'));
            
            // Delete payments for old memberships
            $deletePaymentsStmt = $conn->prepare("DELETE FROM payments WHERE membership_id IN ($placeholders)");
            $deletePaymentsStmt->execute($oldMembershipIds);
            
            // Delete old memberships
            $deleteMembershipsStmt = $conn->prepare("DELETE FROM memberships WHERE user_id = ? AND id != ? AND status = 'expired'");
            $deleteMembershipsStmt->execute([$userId, $membershipId]);
            
            $deletedCount = $deleteMembershipsStmt->rowCount();
        } else {
            $deletedCount = 0;
        }

        // Update payment status
        $stmt = $conn->prepare("
            UPDATE payments 
            SET status = 'confirmed', 
                confirmed_by = ?, 
                payment_date = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $paymentId]);

        // Update membership status and dates
        $stmt = $conn->prepare("
            UPDATE memberships m
            JOIN membership_plans mp ON m.plan_id = mp.id
            SET 
                m.status = 'active',
                m.payment_status = 'paid',
                m.start_date = CURDATE(),
                m.end_date = DATE_ADD(CURDATE(), INTERVAL mp.duration_days DAY)
            WHERE m.id = ?
        ");
        $stmt->execute([$membershipId]);

        // Update user status to active
        $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->execute([$userId]);

        $conn->commit();

        echo json_encode([
            'success' => true, 
            'message' => 'Payment confirmed successfully',
            'deleted_old_memberships' => $deletedCount,
            'debug' => [
                'admin_id' => $adminId,
                'payment_id' => $paymentId,
                'user_id' => $userId,
                'membership_id' => $membershipId
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage(),
            'code' => $e->getCode()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>