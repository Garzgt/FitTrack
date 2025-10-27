<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentId = $_POST['payment_id'] ?? null;

    if (!$paymentId) {
        echo json_encode(['success' => false, 'message' => 'Missing payment ID']);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$paymentId]);

        echo json_encode(['success' => true, 'message' => 'Payment cancelled successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}