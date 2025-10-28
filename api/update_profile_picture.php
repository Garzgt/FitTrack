<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    if (!isset($_FILES['profile_picture'])) {
        throw new Exception('No file uploaded');
    }
    
    $file = $_FILES['profile_picture'];
    
    // Validate
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type');
    }
    
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('File too large');
    }
    
    // Read image
    $imageData = file_get_contents($file['tmp_name']);
    
    // Update database
    $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
    $stmt->execute([$imageData, $_SESSION['user_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Profile picture updated']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}