<?php
// api/clear_old_records.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'Access denied'
    ]);
    exit;
}

try {
    // Calculate date 1 year ago
    $oneYearAgo = date('Y-m-d H:i:s', strtotime('-1 year'));
    
    // Count records to be deleted
    $countQuery = "SELECT COUNT(*) as total FROM attendance WHERE created_at < ?";
    $stmt = $conn->prepare($countQuery);
    $stmt->execute([$oneYearAgo]);
    $recordCount = $stmt->fetchColumn();
    
    if ($recordCount == 0) {
        echo json_encode([
            'success' => true,
            'message' => 'No old records found to delete',
            'deleted_count' => 0
        ]);
        exit;
    }
    
    // Delete old attendance records
    $deleteQuery = "DELETE FROM attendance WHERE created_at < ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->execute([$oneYearAgo]);
    
    $deletedCount = $stmt->rowCount();
    
    // Log the action
    error_log("Admin #{$_SESSION['user_id']} deleted $deletedCount old attendance records");
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully deleted $deletedCount old attendance record(s)",
        'deleted_count' => $deletedCount,
        'cutoff_date' => $oneYearAgo
    ]);
    
} catch (Exception $e) {
    error_log("Clear old records error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to clear old records: ' . $e->getMessage()
    ]);
}
?>