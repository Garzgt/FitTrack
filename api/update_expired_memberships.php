<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Update expired memberships based on end_date
    // ✅ ONLY update membership status, NOT user status
    $stmt = $conn->prepare("
        UPDATE memberships 
        SET status = 'expired' 
        WHERE end_date < CURDATE() 
        AND status = 'active'
    ");
    $stmt->execute();
    $expired_count = $stmt->rowCount();
    
    // Log the update
    error_log("✅ Expired memberships check: {$expired_count} memberships expired");
    
    echo json_encode([
        'success' => true,
        'expired_memberships' => $expired_count
    ]);
    
} catch (Exception $e) {
    error_log("❌ Error updating expired memberships: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}
?>