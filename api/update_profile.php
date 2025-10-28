<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("
        UPDATE users 
        SET full_name = ?, username = ?, email = ?, phone = ?, address = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $data['full_name'],
        $data['username'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $userId
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}