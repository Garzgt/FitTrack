<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $memberId = $_GET['id'] ?? 0;
    
    $stmt = $conn->prepare("
        SELECT 
            id,
            check_type,
            scan_time,
            qr_code_value
        FROM attendance
        WHERE user_id = ?
        ORDER BY scan_time DESC
        LIMIT 20
    ");
    
    $stmt->execute([$memberId]);
    $activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'activity' => $activity
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}