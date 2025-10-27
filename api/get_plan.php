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
    $stmt = $conn->prepare("SELECT * FROM membership_plans WHERE id = ?");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        echo json_encode(['success' => false, 'message' => 'Plan not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'plan' => $plan
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}