<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    
    if (!in_array($type, ['checkin', 'checkout'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid type']);
        exit;
    }
    
    $filepath = '../admin/qr_codes/' . $type . '.png';
    
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            echo json_encode(['success' => true, 'message' => 'QR code deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'QR code file not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}