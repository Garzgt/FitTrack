<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $qrId = $_POST['qr_id'] ?? 0;
    
    $stmt = $conn->prepare("DELETE FROM qr_codes WHERE id = ?");
    $stmt->execute([$qrId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'QR code deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'QR code not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}