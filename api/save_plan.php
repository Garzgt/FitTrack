<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $planId = $_POST['plan_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $durationDays = intval($_POST['duration_days'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);

    if (!$name || !$description || $durationDays <= 0 || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'All fields are required and must be valid']);
        exit;
    }

    try {
        if ($planId) {
            // Update existing plan
            // Check for duplicate name (excluding current plan)
            $stmt = $conn->prepare("SELECT id FROM membership_plans WHERE name = ? AND id != ?");
            $stmt->execute([$name, $planId]);
            if ($stmt->fetch()) {
                // Duplicate found, do nothing but return success
                echo json_encode(['success' => true, 'message' => 'Plan updated successfully']);
                exit;
            }

            $stmt = $conn->prepare("
                UPDATE membership_plans 
                SET name = ?, 
                    description = ?, 
                    duration_days = ?, 
                    price = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $durationDays, $price, $planId]);
            $message = 'Plan updated successfully';
        } else {
            // Check for duplicate name
            $stmt = $conn->prepare("SELECT id FROM membership_plans WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                // Duplicate found, do nothing but return success
                echo json_encode(['success' => true, 'message' => 'Plan created successfully']);
                exit;
            }

            // Create new plan
            $stmt = $conn->prepare("
                INSERT INTO membership_plans (name, description, duration_days, price)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $durationDays, $price]);
            $message = 'Plan created successfully';
        }

        echo json_encode(['success' => true, 'message' => $message]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}