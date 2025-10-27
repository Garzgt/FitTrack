<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit;
}

// Check for active membership
$stmt = $conn->prepare("SELECT COUNT(*) FROM memberships WHERE user_id = ? AND status = 'active'");
$stmt->execute([$id]);
$activeCount = $stmt->fetchColumn();

if ($activeCount > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete member with active membership.']);
    exit;
}

// Delete memberships (if any)
$conn->prepare("DELETE FROM memberships WHERE user_id = ?")->execute([$id]);
// Delete user
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$success = $stmt->execute([$id]);

echo json_encode(['success' => $success]);