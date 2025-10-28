<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $type = $_POST['qr_type'] ?? '';
    $value = trim($_POST['qr_value'] ?? '');
    
    if (empty($type) || empty($value)) {
        throw new Exception('QR type and value are required');
    }
    
    if (!in_array($type, ['checkin', 'checkout'])) {
        throw new Exception('Invalid QR type');
    }
    
    if (!isset($_FILES['qr_image']) || $_FILES['qr_image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Please select a valid image file');
    }
    
    $file = $_FILES['qr_image'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed');
    }
    
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('File size exceeds 2MB limit');
    }
    
    // Read file content
    $imageData = file_get_contents($file['tmp_name']);
    
    // Check if QR with this type already exists
    $checkStmt = $conn->prepare("SELECT id FROM qr_codes WHERE type = ?");
    $checkStmt->execute([$type]);
    $existing = $checkStmt->fetch();
    
    if ($existing) {
        // Update existing
        $stmt = $conn->prepare("
            UPDATE qr_codes 
            SET qr_image = ?, qr_value = ?, image_name = ?, file_size = ?, 
                mime_type = ?, updated_at = CURRENT_TIMESTAMP
            WHERE type = ?
        ");
        $stmt->execute([
            $imageData,
            $value,
            $file['name'],
            $file['size'],
            $file['type'],
            $type
        ]);
    } else {
        // Insert new
        $stmt = $conn->prepare("
            INSERT INTO qr_codes (type, qr_image, qr_value, image_name, file_size, mime_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $type,
            $imageData,
            $value,
            $file['name'],
            $file['size'],
            $file['type']
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'QR code uploaded successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}