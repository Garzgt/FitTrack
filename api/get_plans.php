<?php
include '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $conn->query("SELECT id, name, duration_days, price FROM membership_plans");
    $plans = $stmt->fetchAll();
    echo json_encode(['success' => true, 'plans' => $plans]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'plans' => [], 'message' => $e->getMessage()]);
}