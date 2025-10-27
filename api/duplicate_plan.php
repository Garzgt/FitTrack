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
        // Get original plan
        $stmt = $conn->prepare("SELECT * FROM membership_plans WHERE id = ?");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            echo json_encode(['success' => false, 'message' => 'Plan not found']);
            exit;
        }
        
        // Create duplicate with "Copy" suffix
        $newName = $plan['name'] . ' (Copy)';
        $stmt = $conn->prepare("
            INSERT INTO membership_plans (name, description, duration_days, price)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $newName,
            $plan['description'],
            $plan['duration_days'],
            $plan['price']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Plan duplicated successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}