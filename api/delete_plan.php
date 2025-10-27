<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $planId = $_POST['plan_id'] ?? null;
    
    if (!$planId) {
        echo json_encode(['success' => false, 'message' => 'Plan ID required']);
        exit;
    }
    
    try {
        // Check if plan has active members
        $stmt = $conn->prepare("
            SELECT COUNT(*) 
            FROM memberships 
            WHERE plan_id = ? AND status = 'active'
        ");
        $stmt->execute([$planId]);
        $activeCount = $stmt->fetchColumn();
        
        if ($activeCount > 0) {
            echo json_encode([
                'success' => false, 
                'message' => "Cannot delete plan: $activeCount active member(s) are using this plan"
            ]);
            exit;
        }
        
        // Delete the plan (cascading will handle related records if set up)
        $stmt = $conn->prepare("DELETE FROM membership_plans WHERE id = ?");
        $stmt->execute([$planId]);
        
        echo json_encode(['success' => true, 'message' => 'Plan deleted successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}