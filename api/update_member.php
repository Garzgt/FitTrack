<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$full_name = $_POST['full_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';

if (!$id || !$full_name || !$email || !$phone) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

// Only update full_name, email, phone
$stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
$success = $stmt->execute([$full_name, $email, $phone, $id]);

echo json_encode(['success' => $success]);