<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $memberId = $_POST['member_id'] ?? null;
    
    if (!$memberId) {
        echo json_encode(['success' => false, 'message' => 'Member ID required']);
        exit;
    }
    
    try {
        $conn->beginTransaction();
        
        // Delete payments
        $stmt = $conn->prepare("DELETE FROM payments WHERE user_id = ?");
        $stmt->execute([$memberId]);
        
        // Delete memberships
        $stmt = $conn->prepare("DELETE FROM memberships WHERE user_id = ?");
        $stmt->execute([$memberId]);
        
        // Delete attendance
        $stmt = $conn->prepare("DELETE FROM attendance WHERE user_id = ?");
        $stmt->execute([$memberId]);
        
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'member'");
        $stmt->execute([$memberId]);
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Member deleted successfully']);
        
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}