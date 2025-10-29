<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT DATE(scan_time)) as week_count
        FROM attendance
        WHERE user_id = ? 
        AND check_type = 'checkin'
        AND scan_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'count' => $result['week_count'] ?? 0
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>